<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$flow = otp_flow('reset_password');

if (!$flow) {
    flash('error', 'Yêu cầu đặt lại mật khẩu đã hết hạn.');
    redirect('auth/forgot_password.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu mới cần ít nhất 6 ký tự.';
    }

    if ($password !== $password2) {
        $errors[] = 'Mật khẩu xác nhận chưa khớp.';
    }

    if (!$errors && !verify_otp_code('reset_password', $otp)) {
        $errors[] = 'Mã xác nhận không đúng hoặc đã hết hạn.';
    }

    if (!$errors) {
        $flow = consume_otp_flow('reset_password');
        $accountId = (int) $flow['payload']['account_id'];

        $stmt = db()->prepare('UPDATE TAI_KHOAN SET MatKhau = ? WHERE MaTaiKhoan = ?');
        $stmt->execute([
            password_hash($password, PASSWORD_DEFAULT),
            $accountId,
        ]);

        flash('success', 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'Đặt lại mật khẩu - LAPTECH';
require __DIR__ . '/../includes/header.php';
$demoCode = otp_demo_code('reset_password');
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Đặt lại mật khẩu</h1>
            <p class="sub">
                Mã xác nhận đã gửi qua <?= e($flow['channel']) ?> đến
                <b><?= e($flow['destination']) ?></b>.
            </p>

            <?php if ($demoCode): ?>
                <div class="demo-otp">
                    <b>OTP demo trên WAMP:</b>
                    <span><?= e($demoCode) ?></span>
                </div>
            <?php endif; ?>

            <?php foreach ($errors as $error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endforeach; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Mã xác nhận</label>
                    <input
                        class="form-control otp-input"
                        name="otp"
                        inputmode="numeric"
                        maxlength="6"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Mật khẩu mới</label>
                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Xác nhận mật khẩu mới</label>
                    <input
                        class="form-control"
                        type="password"
                        name="password2"
                        required
                    >
                </div>

                <button class="btn btn-primary" style="width: 100%;">
                    Đặt lại mật khẩu
                </button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
