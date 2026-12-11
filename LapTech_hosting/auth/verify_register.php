<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (current_user()) {
    redirect('index.php');
}

$flow = otp_flow('register');

if (!$flow) {
    flash('error', 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại.');
    redirect('auth/register.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $payload = $flow['payload'];
        issue_otp('register', 'SMS', $payload['phone'], $payload);
        flash('success', 'Đã tạo mã OTP mới.');
        redirect('auth/verify_register.php');
    }

    $code = trim($_POST['otp'] ?? '');

    if (!verify_otp_code('register', $code)) {
        $error = 'Mã OTP không đúng, đã hết hạn hoặc đã nhập sai quá số lần cho phép.';
    } else {
        $flow = consume_otp_flow('register');
        $payload = $flow['payload'];
        $pdo = db();

        $roleId = (int) $pdo->query(
            "SELECT MaVaiTro
             FROM VAI_TRO
             WHERE TenVaiTro = 'KHACH_THUONG'"
        )->fetchColumn();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO TAI_KHOAN
                    (MaVaiTro, HoTen, Email, MatKhau, SoDienThoai, DaXacMinhSDT, TrangThai)
                 VALUES (?, ?, ?, ?, ?, 1, 1)'
            );
            $stmt->execute([
                $roleId,
                $payload['name'],
                $payload['email'] !== '' ? $payload['email'] : null,
                $payload['password_hash'],
                $payload['phone'],
            ]);

            flash('success', 'Xác minh thành công. Tài khoản đã được tạo.');
            redirect('auth/login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'Số điện thoại hoặc email đã được sử dụng. Vui lòng đăng ký lại.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Xác minh OTP - LAPTECH';
require __DIR__ . '/../includes/header.php';
$demoCode = otp_demo_code('register');
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Xác minh số điện thoại</h1>
            <p class="sub">
                Mã OTP đã được gửi đến số
                <b><?= e($flow['destination']) ?></b>.
                Mã có hiệu lực trong 5 phút.
            </p>

            <?php if ($demoCode): ?>
                <div class="demo-otp">
                    <b>OTP demo trên WAMP:</b>
                    <span><?= e($demoCode) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="verify">

                <div class="form-group">
                    <label>Mã OTP</label>
                    <input
                        class="form-control otp-input"
                        name="otp"
                        inputmode="numeric"
                        maxlength="6"
                        required
                    >
                </div>

                <button class="btn btn-primary" style="width: 100%;">
                    Xác nhận đăng ký
                </button>
            </form>

            <form method="post" style="margin-top: 10px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <button class="btn btn-outline" style="width: 100%;">
                    Gửi lại mã OTP
                </button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
