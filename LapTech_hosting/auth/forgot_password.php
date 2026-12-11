<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $user = account_by_identifier(db(), $identifier);

    if (!$user || (int) $user['TrangThai'] !== 1) {
        $error = 'Không tìm thấy tài khoản hoạt động phù hợp.';
    } else {
        $phone = normalize_phone($identifier);
        $isPhone = valid_phone($phone) && $phone === $user['SoDienThoai'];
        $channel = $isPhone ? 'SMS' : 'EMAIL';
        $destination = $isPhone ? $user['SoDienThoai'] : (string) $user['Email'];

        if ($destination === '') {
            $error = 'Tài khoản chưa có email. Vui lòng dùng số điện thoại để đặt lại mật khẩu.';
        } else {
            issue_otp(
                'reset_password',
                $channel,
                $destination,
                ['account_id' => (int) $user['MaTaiKhoan']]
            );

            redirect('auth/reset_password.php');
        }
    }
}

$pageTitle = 'Quên mật khẩu - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Quên mật khẩu</h1>
            <p class="sub">
                Nhập số điện thoại hoặc email. Hệ thống sẽ gửi mã xác nhận theo kênh tương ứng.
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

                <button class="btn btn-primary" style="width: 100%;">
                    Gửi mã xác nhận
                </button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
