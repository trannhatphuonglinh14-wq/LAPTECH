<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (current_user()) {
    redirect(
        is_admin()
            ? 'admin/index.php'
            : (!empty($_SESSION['cart_choice_pending']) ? 'auth/cart_choice.php' : 'index.php')
    );
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = account_by_identifier(db(), $identifier);

    if (
        !$user ||
        !password_verify($password, $user['MatKhau']) ||
        (int) $user['TrangThai'] !== 1
    ) {
        $error = 'Số điện thoại/email hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
    } else {
        session_regenerate_id(true);
        refresh_session_user(db(), (int) $user['MaTaiKhoan']);
        if ($user['TenVaiTro'] === 'ADMIN') {
            unset($_SESSION['cart_choice_pending']);
            flash('success', 'Đăng nhập Admin thành công.');
            redirect('admin/index.php');
        }

        // Luôn xác nhận lựa chọn giữa giỏ khách và giỏ tài khoản sau đăng nhập.
        // Client tự bỏ qua màn hình này khi giỏ vãng lai trống.
        $_SESSION['cart_choice_pending'] = true;
        redirect('auth/cart_choice.php');
    }
}

$pageTitle = 'Đăng nhập - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Đăng nhập</h1>
            <p class="sub">
                Có thể dùng số điện thoại hoặc email đã bổ sung vào tài khoản.
            </p>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Số điện thoại hoặc email</label>
                    <input
                        class="form-control"
                        name="identifier"
                        value="<?= e($identifier) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <button class="btn btn-primary" style="width: 100%;">
                    Đăng nhập
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e(url('auth/forgot_password.php')) ?>">
                    Quên mật khẩu?
                </a>
                <a href="<?= e(url('auth/register.php')) ?>">
                    Tạo tài khoản
                </a>
            </div>

            <div class="note" style="margin-top: 18px;">
                <b>Tài khoản demo</b><br>
                Admin: 0900000001 / Admin@123<br>
                Khách: 0900000002 / Khach@123<br>
                VIP: 0900000003 / Vip@123
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
