<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart_repository.php';

require_customer();

if (empty($_SESSION['cart_choice_pending'])) {
    redirect('pages/cart.php');
}

$accountLines = account_cart_lines(db(), (int) current_user()['id']);
$accountQuantity = array_sum(array_column($accountLines, 'quantity'));
$pageTitle = 'Chọn giỏ hàng sau đăng nhập - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap cart-choice-page">
    <div class="container">
        <div class="auth-card cart-choice-card">
            <span class="badge">Tài khoản đã đăng nhập</span>
            <h1>Chọn cách sử dụng giỏ hàng</h1>
            <p class="sub">
                Chào <b><?= e(current_user()['name']) ?></b>. LAPTECH lưu giỏ của tài khoản
                riêng trên MySQL và không tự chuyển giỏ khách vãng lai vào tài khoản.
            </p>

            <div class="cart-choice-grid">
                <div class="cart-choice-box">
                    <span>🛒</span>
                    <strong>Giỏ khách vãng lai</strong>
                    <b id="guest-cart-count">Đang kiểm tra...</b>
                    <small>Giỏ đã chọn trước khi đăng nhập trên trình duyệt này.</small>
                </div>
                <div class="cart-choice-box">
                    <span>👤</span>
                    <strong>Giỏ tài khoản</strong>
                    <b><?= (int) $accountQuantity ?> sản phẩm</b>
                    <small>Giỏ được lưu từ các lần sử dụng tài khoản trước.</small>
                </div>
            </div>

            <div id="choice-loading" class="note">Đang kiểm tra giỏ khách trên trình duyệt...</div>
            <div id="choice-error" class="alert error" style="display:none;" role="alert"></div>

            <div class="cart-choice-actions" id="choice-actions" hidden>
                <button class="btn btn-primary" id="choice-merge" type="button">
                    Có, gộp giỏ khách vào giỏ tài khoản
                </button>
                <button class="btn btn-outline" id="choice-saved" type="button">
                    Không, dùng giỏ đã lưu của tài khoản
                </button>
            </div>

            <p class="meta cart-choice-help" id="choice-help">
                Chọn <b>Có</b> sẽ cộng số lượng những quy cách trùng nhau.
                Nếu tổng vượt tồn kho, giỏ sẽ hiển thị cảnh báo và yêu cầu chỉnh lại trước khi đặt.
                Chọn <b>Không</b> sẽ giữ nguyên giỏ tài khoản; giỏ khách vẫn được giữ riêng
                để sử dụng lại sau khi đăng xuất.
            </p>
        </div>
    </div>
</section>
<script>
    (function () {
        const GUEST_KEY = 'laptop_store_cart_v1';
        const guestCount = document.getElementById('guest-cart-count');
        const loading = document.getElementById('choice-loading');
        const actions = document.getElementById('choice-actions');
        const errorBox = document.getElementById('choice-error');
        const mergeButton = document.getElementById('choice-merge');
        const savedButton = document.getElementById('choice-saved');
        let guestItems = [];
        let busy = false;

        try {
            const stored = JSON.parse(localStorage.getItem(GUEST_KEY) || '[]');
            guestItems = Array.isArray(stored) ? stored : [];
        } catch (error) {
            guestItems = [];
        }

        const quantity = guestItems.reduce((sum, item) =>
            sum + (Number(item.quantity) > 0 ? Number(item.quantity) : 0), 0);
        guestCount.textContent = `${quantity} sản phẩm`;

        function showError(message) {
            errorBox.textContent = message;
            errorBox.style.display = 'block';
            loading.style.display = 'none';
        }

        async function makeChoice(merge) {
            if (busy) return;
            busy = true;
            mergeButton.disabled = true;
            savedButton.disabled = true;
            errorBox.style.display = 'none';
            loading.style.display = 'block';
            loading.textContent = merge
                ? 'Đang gộp giỏ khách vào tài khoản...'
                : 'Đang khôi phục giỏ đã lưu trong tài khoản...';

            try {
                const response = await fetch('<?= e(url('api/account_cart.php')) ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: merge ? 'merge' : 'use_saved',
                        guestItems: merge ? guestItems : [],
                        csrf: <?= json_encode(csrf_token()) ?>
                    })
                });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    throw new Error(result.error || 'Không thể xử lý lựa chọn giỏ.');
                }

                // Sau khi GỘP thành công mới xóa giỏ khách, tránh cộng lặp lần sau.
                // Chọn KHÔNG: giữ nguyên giỏ khách để phân biệt khi đăng xuất.
                if (merge) {
                    localStorage.removeItem(GUEST_KEY);
                }
                const skipped = Number(result.skipped || 0);
                const suffix = skipped > 0 ? `?skipped=${skipped}` : '';
                window.location.replace('<?= e(url('pages/cart.php')) ?>' + suffix);
            } catch (error) {
                busy = false;
                mergeButton.disabled = false;
                savedButton.disabled = false;
                showError(error.message);
            }
        }

        mergeButton.addEventListener('click', () => makeChoice(true));
        savedButton.addEventListener('click', () => makeChoice(false));

        if (!guestItems.length) {
            // Không có giỏ khách: tự nạp giỏ tài khoản, không yêu cầu chọn vô nghĩa.
            makeChoice(false);
        } else {
            loading.style.display = 'none';
            actions.hidden = false;
        }
    })();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
