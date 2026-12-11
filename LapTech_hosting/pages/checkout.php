<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart_repository.php';

if (is_admin()) {
    flash('info', 'Tài khoản quản trị xử lý đơn tại đây. Hãy đăng xuất hoặc dùng tài khoản khách để đặt hàng.');
    redirect('admin/orders.php');
}

if (current_user() && !is_admin() && !empty($_SESSION['cart_choice_pending'])) {
    redirect('auth/cart_choice.php');
}

$isAccountCustomer = current_user() && !is_admin();

$pdo = db();
$errors = [];
$successOrder = null;
$successGuestToken = '';
$clearGuestCart = false;
$receipt = $_SESSION['last_checkout'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'GET' && is_array($receipt)
    && filter_var($_GET['success'] ?? null, FILTER_VALIDATE_INT) === ($receipt['id'] ?? null)
    && ($receipt['account_id'] ?? null) === ($isAccountCustomer ? (int) current_user()['id'] : null)) {
    $successOrder = $receipt['id'];
    $successGuestToken = $receipt['guest_token'] ?? '';
    $clearGuestCart = !$isAccountCustomer && empty($receipt['cart_cleared']);
    if ($clearGuestCart) {
        $_SESSION['last_checkout']['cart_cleared'] = true;
    }
}
if (empty($_SESSION['checkout_nonce']) || !is_string($_SESSION['checkout_nonce'])) {
    $_SESSION['checkout_nonce'] = bin2hex(random_bytes(32));
}
$addresses = [];
$data = [
    'name' => current_user()['name'] ?? '',
    'phone' => current_user()['phone'] ?? '',
    'address' => '',
    'note' => '',
];

if (current_user() && !is_admin()) {
    $stmt = $pdo->prepare(
        'SELECT *
         FROM DIA_CHI_TAI_KHOAN
         WHERE MaTaiKhoan = ?
         ORDER BY MacDinh DESC, MaDiaChi DESC'
    );
    $stmt->execute([current_user()['id']]);
    $addresses = $stmt->fetchAll();

    if ($addresses) {
        $defaultAddress = $addresses[0];
        $data['name'] = $defaultAddress['TenNguoiNhan'];
        $data['phone'] = $defaultAddress['SoDienThoai'];
        $data['address'] = $defaultAddress['DiaChi'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $submittedNonce = $_POST['checkout_nonce'] ?? '';
    // PHP khóa phiên trong request: double-click cùng biểu mẫu chỉ tạo một đơn.
    // POST lặp lại sau COMMIT trả về đúng biên nhận cũ, không ghi thêm đơn khách.
    if (is_string($submittedNonce) && $submittedNonce !== '' && is_array($receipt)
        && ($receipt['account_id'] ?? null) === ($isAccountCustomer ? (int) current_user()['id'] : null)
        && hash_equals((string) ($receipt['nonce'] ?? ''), $submittedNonce)) {
        redirect('pages/checkout.php?success=' . (int) $receipt['id']);
    }
    if (!is_string($submittedNonce) || !hash_equals($_SESSION['checkout_nonce'], $submittedNonce)) {
        $errors[] = 'Biểu mẫu đặt hàng đã hết hiệu lực. Vui lòng kiểm tra thông tin rồi gửi lại.';
    }

    foreach (['name', 'phone', 'address', 'note'] as $key) {
        $data[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    $data['phone'] = normalize_phone($data['phone']);
    // Khách vãng lai gửi giỏ localStorage; tài khoản đọc giỏ MySQL từ phiên.
    $cart = $isAccountCustomer
        ? []
        : json_decode(is_string($_POST['cart_json'] ?? null) ? $_POST['cart_json'] : '[]', true);

    if ($data['name'] === '' || $data['phone'] === '' || $data['address'] === '') {
        $errors[] = 'Vui lòng nhập đủ họ tên, số điện thoại và địa chỉ.';
    }

    if (!valid_phone($data['phone'])) {
        $errors[] = 'Số điện thoại nhận hàng không hợp lệ.';
    }

    if (text_length($data['name']) > 255 || text_length($data['address']) > 500 ||
        text_length($data['note']) > 255) {
        $errors[] = 'Tên người nhận, địa chỉ hoặc ghi chú vượt quá độ dài cho phép.';
    }

    if (!$isAccountCustomer && (!is_array($cart) || count($cart) === 0)) {
        $errors[] = 'Giỏ hàng khách vãng lai đang trống.';
    }

    if (!$isAccountCustomer && is_array($cart) && count($cart) > 100) {
        $errors[] = 'Giỏ hàng không được vượt quá 100 quy cách.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $accountId = current_user() && !is_admin()
                ? (int) current_user()['id']
                : null;
            $role = $accountId ? current_role() : 'VANG_LAI';
            $cartId = null;

            if ($accountId !== null) {
                // Khóa giỏ trước, rồi đọc các dòng từ MySQL (nguồn tin cậy).
                // Một tab khác không thể sửa giỏ trong khi đang tạo đơn.
                $cartId = account_cart_id($pdo, $accountId);
                $lock = $pdo->prepare(
                    'SELECT MaGioHang FROM GIO_HANG WHERE MaGioHang = ? FOR UPDATE'
                );
                $lock->execute([$cartId]);
                $cart = account_cart_lines($pdo, $accountId);
            } else {
                // Gộp mã trùng trong JSON từ trình duyệt, tránh lưu hai dòng đơn trùng nhau.
                $guestMap = [];
                foreach ($cart as $item) {
                    if (!is_array($item)) {
                        throw new RuntimeException('Giỏ khách có dòng sai định dạng.');
                    }
                    $id = filter_var($item['variantId'] ?? null, FILTER_VALIDATE_INT);
                    $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
                    if (!$id || $id <= 0 || !$qty || $qty <= 0 || $qty > 999) {
                        throw new RuntimeException('Quy cách hoặc số lượng trong giỏ không hợp lệ.');
                    }
                    $guestMap[$id] = ($guestMap[$id] ?? 0) + $qty;
                    if ($guestMap[$id] > 999) {
                        throw new RuntimeException('Số lượng trong giỏ vượt mức cho phép.');
                    }
                }
                $cart = [];
                foreach ($guestMap as $id => $qty) {
                    $cart[] = ['variantId' => $id, 'quantity' => $qty];
                }
            }

            if (!$cart) {
                throw new RuntimeException('Giỏ hàng đang trống, vui lòng chọn sản phẩm.');
            }

            // Đọc/khóa theo mã tăng dần để kiểm tra giỏ nhất quán với admin.
            // Chỉ kiểm tra số lượng ở bước này, KHÔNG giữ hoặc trừ tồn kho.
            // Admin sẽ kiểm tra lại tồn kho thực tế trước khi xác nhận.
            usort($cart, static fn (array $a, array $b): int =>
                (int)$a['variantId'] <=> (int)$b['variantId']
            );

            $lines = [];
            $sumBase = 0.0;
            $sumDiscount = 0.0;
            $sumFinal = 0.0;

            foreach ($cart as $item) {
                $variantId = (int) ($item['variantId'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);

                if ($variantId <= 0 || $quantity <= 0) {
                    throw new RuntimeException('Dữ liệu giỏ hàng không hợp lệ.');
                }

                $stmt = $pdo->prepare(
                    "SELECT
                        qc.*,
                        sp.MaSanPham,
                        sp.TenSanPham,
                        sp.TrangThai AS SPTrangThai,
                        dm.TrangThai AS DMTrangThai
                     FROM QUY_CACH_SAN_PHAM qc
                     JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
                     JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
                     WHERE qc.MaQuyCach = ?
                     FOR UPDATE"
                );
                $stmt->execute([$variantId]);
                $variant = $stmt->fetch();

                if (
                    !$variant ||
                    (int) $variant['TrangThai'] !== 1 ||
                    (int) $variant['SPTrangThai'] !== 1 ||
                    (int) $variant['DMTrangThai'] !== 1
                ) {
                    throw new RuntimeException('Có sản phẩm không còn được bán.');
                }

                if ((int) $variant['SoLuongTon'] < $quantity) {
                    throw new RuntimeException(
                        'Sản phẩm ' . $variant['TenSanPham'] . ' không đủ tồn kho.'
                    );
                }

                $basePrice = (float) $variant['GiaBan'];
                $promo = best_promotion(
                    $pdo,
                    (int) $variant['MaSanPham'],
                    $basePrice,
                    $role
                );
                $discount = (float) ($promo['SoTienGiam'] ?? 0);
                $finalPrice = max(0, $basePrice - $discount);
                $lineTotal = $finalPrice * $quantity;

                $sumBase += $basePrice * $quantity;
                $sumDiscount += $discount * $quantity;
                $sumFinal += $lineTotal;

                $lines[] = [
                    'variant' => $variant,
                    'quantity' => $quantity,
                    'base' => $basePrice,
                    'discount' => $discount,
                    'final' => $finalPrice,
                    'total' => $lineTotal,
                    'promo' => $promo,
                ];
            }

            $guestToken = $accountId === null ? bin2hex(random_bytes(32)) : '';
            $stmt = $pdo->prepare(
                'INSERT INTO DON_HANG
                    (MaTaiKhoan, HoTenNguoiNhan, SoDienThoai, DiaChiGiao,
                     TongTienGoc, TongGiam, TongTien, TrangThai, DaTruKho, GhiChu, MaTraCuuHash)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)'
            );
            $stmt->execute([
                $accountId,
                $data['name'],
                $data['phone'],
                $data['address'],
                $sumBase,
                $sumDiscount,
                $sumFinal,
                $data['note'] ?: null,
                $guestToken !== '' ? hash('sha256', $guestToken) : null,
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $detail = $pdo->prepare(
                'INSERT INTO CHI_TIET_DON_HANG
                    (MaDonHang, MaQuyCach, MaKhuyenMai, SoLuong,
                     DonGiaGoc, SoTienGiam, DonGia, ThanhTien)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($lines as $line) {
                $detail->execute([
                    $orderId,
                    $line['variant']['MaQuyCach'],
                    $line['promo']['MaKhuyenMai'] ?? null,
                    $line['quantity'],
                    $line['base'],
                    $line['discount'],
                    $line['final'],
                    $line['total'],
                ]);

            }

            if ($cartId !== null) {
                // Xóa giỏ tài khoản CÙNG giao dịch tạo đơn: lỗi sẽ rollback cả hai.
                $pdo->prepare(
                    'DELETE FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ?'
                )->execute([$cartId]);
                $pdo->prepare(
                    'UPDATE GIO_HANG SET NgayCapNhat = NOW() WHERE MaGioHang = ?'
                )->execute([$cartId]);
            }

            $pdo->commit();
            $_SESSION['last_checkout'] = [
                'id' => $orderId,
                'account_id' => $accountId,
                'guest_token' => $guestToken,
                'nonce' => $submittedNonce,
                'guest_cart' => $accountId === null ? $cart : [],
                'cart_cleared' => false,
            ];
            unset($_SESSION['checkout_nonce']);
            // Post/Redirect/Get: tải lại trang thành công không gửi lại đơn.
            redirect('pages/checkout.php?success=' . $orderId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception instanceof PDOException) {
                error_log('LAPTECH checkout: ' . $exception->getMessage());
                $errors[] = 'Chưa thể ghi nhận đơn hàng. Vui lòng thử lại sau.';
            } else {
                $errors[] = $exception->getMessage();
            }
        }
    }
}

$pageTitle = 'Đặt hàng COD - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <?php if ($successOrder): ?>
            <div class="auth-card order-success">
                <div class="success-icon">✅</div>
                <h1>Đặt hàng thành công</h1>
                <p>
                    Mã đơn của bạn là <b>#<?= $successOrder ?></b>.
                    Đơn đang ở trạng thái <b>Chờ xác nhận</b>.
                </p>
                <p class="meta">
                    Cửa hàng sẽ kiểm tra và xác nhận đơn của bạn. Sản phẩm chỉ được giữ cho đơn
                    sau khi admin xác nhận còn đủ hàng.
                </p>
                <p>
                    <a class="btn btn-primary" href="<?= e(url('pages/order_detail.php?id=' . $successOrder
                        . ($successGuestToken !== '' ? '&token=' . rawurlencode($successGuestToken) : ''))) ?>">
                        Xem và quản lý đơn hàng
                    </a>
                </p>
                <?php if ($successGuestToken !== ''): ?>
                    <p class="meta">Bạn chưa đăng nhập. Hãy mở và lưu đường dẫn quản lý đơn để xem lại, hủy hoặc hoàn hàng khi cần.</p>
                <?php endif; ?>
                <a class="btn btn-outline" href="<?= e(url('index.php')) ?>">
                    Về trang chủ
                </a>
            </div>
            <?php if ($clearGuestCart): ?>
                <script>
                    // Chỉ xử lý giỏ một lần sau COMMIT; không xóa giỏ mới khi xem lại biên nhận.
                    // Nếu tab khác vừa sửa giỏ, giữ lại để khách kiểm tra thay vì xóa nhầm.
                    (() => {
                        try {
                            const key = 'laptop_store_cart_v1';
                            const submitted = <?= json_encode($receipt['guest_cart'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            const current = JSON.parse(localStorage.getItem(key) || '[]');
                            const canonical = items => {
                                if (!Array.isArray(items)) return null;
                                const quantities = new Map();
                                for (const item of items) {
                                    const id = Number(item?.variantId), qty = Number(item?.quantity);
                                    if (!Number.isInteger(id) || id <= 0 || !Number.isInteger(qty) || qty <= 0) return null;
                                    quantities.set(id, (quantities.get(id) || 0) + qty);
                                }
                                return JSON.stringify([...quantities].sort((a, b) => a[0] - b[0]));
                            };
                            if (canonical(current) === canonical(submitted)) localStorage.removeItem(key);
                        } catch (error) {
                            // Trình duyệt chặn localStorage: vẫn giữ kết quả đơn đã ghi thành công.
                        }
                    })();
                </script>
            <?php endif; ?>
        <?php else: ?>
            <div class="admin-grid checkout-grid">
                <div class="auth-card checkout-card">
                    <h1>Thông tin nhận hàng</h1>
                    <p class="sub">
                        Khách vãng lai vẫn có thể đặt COD. Đăng nhập chỉ là lựa chọn hỗ trợ.
                    </p>

                    <?php foreach ($errors as $error): ?>
                        <div class="alert error"><?= e($error) ?></div>
                    <?php endforeach; ?>

                    <form method="post" id="checkout-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="checkout_nonce" value="<?= e($_SESSION['checkout_nonce']) ?>">
                        <?php if (!$isAccountCustomer): ?>
                            <input type="hidden" name="cart_json" id="cart-json" value="[]">
                        <?php else: ?>
                            <div class="note" style="margin-bottom:16px;">
                                Đơn sẽ sử dụng giỏ lưu trong tài khoản trên MySQL.
                                Không lấy giỏ khách vãng lai hoặc giá do trình duyệt gửi.
                            </div>
                        <?php endif; ?>

                        <?php if ($addresses): ?>
                            <div class="form-group">
                                <label>Chọn địa chỉ đã lưu</label>
                                <select class="form-select" id="saved-address">
                                    <option value="">Tự nhập thông tin khác</option>
                                    <?php foreach ($addresses as $address): ?>
                                        <option
                                            value="<?= (int) $address['MaDiaChi'] ?>"
                                            data-name="<?= e($address['TenNguoiNhan']) ?>"
                                            data-phone="<?= e($address['SoDienThoai']) ?>"
                                            data-address="<?= e($address['DiaChi']) ?>"
                                            <?= $address['MacDinh'] ? 'selected' : '' ?>
                                        >
                                            <?= e($address['DiaChi']) ?>
                                            <?= $address['MacDinh'] ? ' (Mặc định)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Họ tên người nhận</label>
                            <input
                                class="form-control"
                                id="receiver-name"
                                name="name"
                                maxlength="255"
                                value="<?= e($data['name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input
                                class="form-control"
                                id="receiver-phone"
                                name="phone"
                                maxlength="10"
                                value="<?= e($data['phone']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Địa chỉ giao hàng</label>
                            <textarea
                                class="form-textarea"
                                id="receiver-address"
                                name="address"
                                maxlength="500"
                                required
                            ><?= e($data['address']) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Ghi chú</label>
                            <textarea class="form-textarea" name="note" maxlength="255"><?= e($data['note']) ?></textarea>
                        </div>

                        <button class="btn btn-primary" style="width: 100%;">
                            Đặt hàng COD
                        </button>
                    </form>
                </div>

                <aside class="admin-card">
                    <h3>Đơn hàng chờ xác nhận</h3>
                    <p class="meta">
                        Sau khi bạn đặt hàng, cửa hàng sẽ kiểm tra số lượng còn lại và xác nhận đơn.
                        Bạn có thể hủy đơn trong lúc chờ xác nhận hoặc trước khi đơn hoàn thành.
                    </p>

                    <?php if (!current_user()): ?>
                        <a class="btn btn-outline" href="<?= e(url('auth/login.php')) ?>">
                            Đăng nhập nếu muốn
                        </a>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!$successOrder && !$isAccountCustomer): ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const cartInput = document.getElementById('cart-json');
        const checkoutForm = document.getElementById('checkout-form');

        function syncCheckoutCart() {
            if (!cartInput) {
                return;
            }

            try {
                const cart = JSON.parse(
                    localStorage.getItem('laptop_store_cart_v1') || '[]'
                );
                cartInput.value = JSON.stringify(Array.isArray(cart) ? cart : []);
            } catch (error) {
                cartInput.value = '[]';
            }
        }

        syncCheckoutCart();

        if (checkoutForm) {
            checkoutForm.addEventListener('submit', syncCheckoutCart);
        }
    });
</script>
<?php endif; ?>

<?php if ($addresses && !$successOrder): ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const select = document.getElementById('saved-address');
        const nameInput = document.getElementById('receiver-name');
        const phoneInput = document.getElementById('receiver-phone');
        const addressInput = document.getElementById('receiver-address');

        function applySavedAddress() {
            const option = select.options[select.selectedIndex];

            if (!option || !option.value) {
                return;
            }

            nameInput.value = option.dataset.name || '';
            phoneInput.value = option.dataset.phone || '';
            addressInput.value = option.dataset.address || '';
        }

        select.addEventListener('change', applySavedAddress);
        applySavedAddress();
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
