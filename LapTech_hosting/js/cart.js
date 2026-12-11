'use strict';

// Giỏ khách vãng lai: tồn tại trên cùng trình duyệt và tách khỏi mọi tài khoản.
const CART_KEY = 'laptop_store_cart_v1';
const ACCOUNT_CART = Boolean(window.CART_CONTEXT?.loggedIn && !window.CART_CONTEXT?.admin);
let temporaryGuestCart = [];
let accountCartItems = [];
let accountCartError = false;
let accountOperationQueue = Promise.resolve();

function readGuestCart() {
    try {
        const stored = localStorage.getItem(CART_KEY);
        if (stored === null) {
            return temporaryGuestCart;
        }
        const data = JSON.parse(stored);
        return Array.isArray(data) ? data : [];
    } catch (error) {
        return temporaryGuestCart;
    }
}

function writeGuestCart(items) {
    temporaryGuestCart = items;
    try {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
    } catch (error) {
        toast('Trình duyệt không cho lưu. Giỏ khách chỉ còn trong phiên trang này.');
    }
}

function readCart() {
    return ACCOUNT_CART ? accountCartItems : readGuestCart();
}

function updateCartBadge() {
    const badge = document.getElementById('cart-count');
    if (!badge) {
        return;
    }

    badge.textContent = String(readCart().reduce(
        (sum, item) => sum + Math.max(0, Number(item.quantity) || 0),
        0
    ));
}

let toastTimeout = null;
function toast(message) {
    const element = document.getElementById('toast');
    if (!element) {
        return;
    }

    element.textContent = String(message);
    element.classList.add('show');
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => element.classList.remove('show'), 3500);
}

function formatMoney(number) {
    return `${new Intl.NumberFormat('vi-VN').format(Number(number) || 0)}₫`;
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        "'": '&#039;',
        '"': '&quot;'
    })[character]);
}

async function getAccountCart() {
    const response = await fetch(
        `${window.BASE_URL}/api/account_cart.php?action=get`,
        {
            credentials: 'same-origin',
            cache: 'no-store'
        }
    );
    const data = await response.json();

    if (!response.ok || !data.ok || !Array.isArray(data.items)) {
        throw new Error(data.error || 'Không tải được giỏ hàng đã lưu của tài khoản.');
    }

    accountCartItems = data.items;
    accountCartError = false;
    updateCartBadge();
    return accountCartItems;
}

// Đây là nguồn dữ liệu DUY NHẤT cho giỏ đã đăng nhập.
// Không lưu giỏ tài khoản vào khóa localStorage dành cho khách vãng lai.
const cartReady = ACCOUNT_CART
    ? getAccountCart().catch((error) => {
        accountCartError = true;
        toast(`${error.message} Hãy kiểm tra MySQL và thử tải lại trang.`);
        return [];
    })
    : Promise.resolve(readGuestCart());

function ensureAccountReady() {
    if (accountCartError) {
        throw new Error('Giỏ tài khoản chưa tải được. Vui lòng thử tải lại trang.');
    }
}

function performAccountCartAction(action, fields = {}) {
    // Tuần tự hóa thao tác để click liên tiếp không bị ghi đè lẫn nhau.
    const operation = accountOperationQueue.then(async () => {
        await cartReady;
        ensureAccountReady();

        if (window.CART_CONTEXT?.pending) {
            window.location.href = `${window.BASE_URL}/auth/cart_choice.php`;
            throw new Error('Hãy chọn giỏ hàng sau khi đăng nhập.');
        }

        const response = await fetch(`${window.BASE_URL}/api/account_cart.php`, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action,
                csrf: window.CART_CONTEXT.csrf,
                ...fields
            })
        });
        const result = await response.json();

        if (!response.ok || !result.ok) {
            throw new Error(result.error || 'Không thể lưu thay đổi của giỏ tài khoản.');
        }

        accountCartItems = result.items;
        updateCartBadge();
        return result.items;
    });

    accountOperationQueue = operation.catch(() => {});
    return operation;
}

async function addToCart(item) {
    const variantId = Number(item.variantId);
    const quantity = Number(item.quantity);
    const stock = Number(item.stock);

    if (!Number.isInteger(variantId) || variantId <= 0 ||
        !Number.isInteger(quantity) || quantity <= 0 || stock < quantity) {
        toast('Quy cách hoặc số lượng không hợp lệ.');
        return;
    }

    if (ACCOUNT_CART) {
        try {
            await performAccountCartAction('add', { variantId, quantity });
            toast('Đã thêm sản phẩm vào giỏ của tài khoản.');
        } catch (error) {
            toast(error.message);
        }
        return;
    }

    const cart = [...readGuestCart()];
    const index = cart.findIndex((line) => Number(line.variantId) === variantId);

    if (index >= 0) {
        const combined = Number(cart[index].quantity) + quantity;
        if (combined > stock) {
            toast(`Chỉ còn ${stock} sản phẩm. Vui lòng giảm số lượng trong giỏ.`);
            return;
        }
        cart[index] = { ...item, quantity: combined, available: true };
    } else {
        cart.push({ ...item, available: true });
    }

    writeGuestCart(cart);
    updateCartBadge();
    toast('Đã thêm sản phẩm vào giỏ khách vãng lai.');
}

function bindAddToCart() {
    document.querySelectorAll('[data-add-cart]').forEach((button) => {
        button.addEventListener('click', async () => {
            const selected = document.querySelector('input[name="variant_pick"]:checked');

            if (!selected) {
                toast('Vui lòng chọn quy cách sản phẩm.');
                return;
            }

            const stock = Number(selected.dataset.stock);
            if (stock <= 0) {
                toast('Quy cách này đang hết hàng.');
                return;
            }

            button.disabled = true;
            try {
                await addToCart({
                    variantId: Number(selected.value),
                    productId: Number(selected.dataset.product),
                    name: selected.dataset.name,
                    variantName: selected.dataset.variant,
                    color: selected.dataset.color,
                    image: selected.dataset.image || 'images/default/hub.svg',
                    basePrice: Number(selected.dataset.price),
                    salePrice: Number(selected.dataset.sale),
                    stock,
                    quantity: 1
                });
            } finally {
                button.disabled = false;
            }
        });
    });
}

async function syncGuestCartWithServer(cart) {
    const snapshot = JSON.stringify(cart);
    const ids = cart.map((item) => Number(item.variantId))
        .filter((id) => Number.isInteger(id) && id > 0);

    if (!ids.length) {
        return cart;
    }

    try {
        const response = await fetch(`${window.BASE_URL}/api/cart_sync.php`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ variantIds: ids })
        });
        const data = await response.json();

        if (!response.ok || !data.ok) {
            throw new Error('Máy chủ chưa thể kiểm tra giỏ hàng.');
        }

        let changed = false;
        const synced = cart.map((item) => {
            const current = data.items[String(item.variantId)];
            if (!current) {
                changed = true;
                return {
                    ...item,
                    available: false,
                    message: 'Quy cách không còn tồn tại.'
                };
            }

            if (Number(item.basePrice) !== Number(current.basePrice) ||
                Number(item.salePrice) !== Number(current.salePrice) ||
                Number(item.stock) !== Number(current.stock) ||
                item.available !== current.available) {
                changed = true;
            }

            return { ...item, ...current, quantity: Number(item.quantity) };
        });

        // Không được ghi đè thay đổi mới của khách trong lúc request đang chạy.
        if (JSON.stringify(readGuestCart()) !== snapshot) {
            return readGuestCart();
        }

        writeGuestCart(synced);
        updateCartBadge();

        if (changed) {
            toast('Đã cập nhật giá, tồn kho và trạng thái giỏ khách từ MySQL.');
        }

        return synced;
    } catch (error) {
        toast('Chưa đối chiếu được giỏ khách với máy chủ. Khi đặt hàng sẽ kiểm tra lại.');
        return cart;
    }
}

function drawCart(cart) {
    const container = document.getElementById('cart-items');
    if (!container) {
        return;
    }

    const totalElement = document.getElementById('cart-total');
    const countElement = document.getElementById('cart-lines');
    const checkoutButton = document.getElementById('checkout-button');

    if (!cart.length) {
        container.innerHTML = `
            <div class="empty">
                <h3>Giỏ hàng đang trống</h3>
                <p>Hãy chọn một sản phẩm để bắt đầu mua sắm.</p>
            </div>
        `;
    } else {
        container.innerHTML = cart.map((item, index) => {
            const variantText = item.color
                ? `${escapeHtml(item.variantName)} • ${escapeHtml(item.color)}`
                : escapeHtml(item.variantName);
            const unavailable = item.available === false || Number(item.stock) <= 0;
            const exceeded = Number(item.quantity) > Number(item.stock);
            const warning = unavailable
                ? escapeHtml(item.message || 'Quy cách hiện không khả dụng.')
                : exceeded ? 'Số lượng lớn hơn tồn kho hiện tại. Vui lòng chỉnh lại.' : '';
            const oldPrice = Number(item.salePrice) < Number(item.basePrice)
                ? `<div class="meta"><s>${formatMoney(item.basePrice * item.quantity)}</s></div>`
                : '';

            return `
                <div class="cart-item ${unavailable ? 'cart-item-disabled' : ''}">
                    <img src="${window.BASE_URL}/${escapeHtml(item.image)}" alt="">
                    <div>
                        <b>${escapeHtml(item.name)}</b>
                        <div class="meta">${variantText}</div>
                        <div class="meta">Tồn hiện tại: ${Number(item.stock)}</div>
                        ${warning ? `<div class="cart-warning">${warning}</div>` : ''}
                    </div>
                    <input
                        class="form-control qty"
                        data-qty="${index}"
                        type="number"
                        min="1"
                        max="${Math.max(1, Number(item.stock))}"
                        value="${Number(item.quantity)}"
                        ${unavailable ? 'disabled' : ''}
                    >
                    <div class="item-price">
                        <b>${formatMoney(item.salePrice * item.quantity)}</b>
                        ${oldPrice}
                    </div>
                    <button
                        class="btn btn-danger btn-sm remove-btn"
                        data-remove="${index}"
                        type="button"
                        aria-label="Xóa sản phẩm khỏi giỏ"
                    >×</button>
                </div>
            `;
        }).join('');
    }

    container.querySelectorAll('[data-qty]').forEach((input) => {
        input.addEventListener('change', async () => {
            const index = Number(input.dataset.qty);
            const item = cart[index];
            const newQty = Number(input.value);

            if (!Number.isInteger(newQty) || newQty < 1 ||
                newQty > Number(item.stock) || newQty > 999) {
                toast('Số lượng phải là số nguyên dương và không vượt tồn kho.');
                input.value = String(item.quantity);
                return;
            }

            if (ACCOUNT_CART) {
                input.disabled = true;
                try {
                    await performAccountCartAction('set', {
                        variantId: Number(item.variantId),
                        quantity: newQty
                    });
                    toast('Đã lưu số lượng mới vào giỏ tài khoản.');
                } catch (error) {
                    toast(error.message);
                }
                drawCart(readCart());
            } else {
                cart[index].quantity = newQty;
                writeGuestCart(cart);
                updateCartBadge();
                drawCart(cart);
                toast('Đã cập nhật số lượng giỏ khách.');
            }
        });
    });

    container.querySelectorAll('[data-remove]').forEach((button) => {
        button.addEventListener('click', async () => {
            const index = Number(button.dataset.remove);
            const item = cart[index];
            button.disabled = true;

            if (ACCOUNT_CART) {
                try {
                    await performAccountCartAction('remove', {
                        variantId: Number(item.variantId)
                    });
                    toast(`${item.name} đã được xóa khỏi giỏ tài khoản.`);
                } catch (error) {
                    toast(error.message);
                }
                drawCart(readCart());
            } else {
                cart.splice(index, 1);
                writeGuestCart(cart);
                updateCartBadge();
                drawCart(cart);
                toast(`${item.name} đã được xóa khỏi giỏ khách.`);
            }
        });
    });

    const total = cart.reduce(
        (sum, item) => sum + Number(item.salePrice || 0) * Number(item.quantity || 0),
        0
    );
    const quantity = cart.reduce(
        (sum, item) => sum + Number(item.quantity || 0),
        0
    );
    const canCheckout = cart.length > 0 && !accountCartError && cart.every(
        (item) => item.available !== false &&
            Number(item.stock) > 0 &&
            Number(item.quantity) > 0 &&
            Number(item.quantity) <= Number(item.stock)
    );

    if (totalElement) totalElement.textContent = formatMoney(total);
    if (countElement) countElement.textContent = `${quantity} sản phẩm`;

    if (checkoutButton) {
        checkoutButton.classList.toggle('disabled', !canCheckout);
        checkoutButton.setAttribute('aria-disabled', canCheckout ? 'false' : 'true');
    }
}

async function renderCartPage() {
    const container = document.getElementById('cart-items');
    if (!container) {
        return;
    }

    container.innerHTML = '<div class="empty">Đang tải giỏ hàng...</div>';
    await cartReady;

    if (accountCartError) {
        container.innerHTML = '<div class="alert error">Không thể tải giỏ tài khoản. Kiểm tra kết nối database hoặc file migration.</div>';
        const checkout = document.getElementById('checkout-button');
        checkout?.classList.add('disabled');
        checkout?.setAttribute('aria-disabled', 'true');
        return;
    }

    if (!ACCOUNT_CART) {
        const synced = await syncGuestCartWithServer(readGuestCart());
        drawCart(synced);
    } else {
        drawCart(readCart());
    }
}

// API dùng bởi trang checkout để đợi giỏ MySQL khởi tạo xong.
window.LapTechCart = {
    whenReady: () => cartReady,
    getCart: readCart,
    isAccountCart: ACCOUNT_CART
};

document.addEventListener('DOMContentLoaded', () => {
    updateCartBadge();
    bindAddToCart();
    renderCartPage();
});

// Giỏ khách đồng bộ giữa các tab cùng trình duyệt.
window.addEventListener('storage', (event) => {
    if (!ACCOUNT_CART && event.key === CART_KEY) {
        updateCartBadge();
        if (document.getElementById('cart-items')) {
            drawCart(readGuestCart());
        }
    }
});

// Giỏ tài khoản lưu tại MySQL, cập nhật khi chuyển qua tab khác.
window.addEventListener('focus', async () => {
    if (!ACCOUNT_CART || window.CART_CONTEXT?.pending) {
        return;
    }

    try {
        await accountOperationQueue;
        await getAccountCart();
        if (document.getElementById('cart-items')) {
            drawCart(readCart());
        }
    } catch (error) {
        toast(error.message);
    }
});
