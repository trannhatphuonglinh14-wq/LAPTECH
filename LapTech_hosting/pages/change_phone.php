<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_customer();

$pdo = db();
$accountId = (int) current_user()['id'];
$errors = [];
$flow = otp_flow('change_phone');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'request';

    if ($action === 'request') {
        $phone = normalize_phone($_POST['phone'] ?? '');

        if (!valid_phone($phone)) {
            $errors[] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM TAI_KHOAN
                 WHERE SoDienThoai = ? AND MaTaiKhoan <> ?'
            );
            $stmt->execute([$phone, $accountId]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'Số điện thoại đã được tài khoản khác sử dụng.';
            }
        }

        if (!$errors) {
            issue_otp(
                'change_phone',
                'SMS',
                $phone,
                [
                    'account_id' => $accountId,
                    'new_phone' => $phone,
                ]
            );
            redirect('pages/change_phone.php?verify=1');
        }
    }

    if ($action === 'verify') {
        $flow = otp_flow('change_phone');

        if (!$flow || (int) $flow['payload']['account_id'] !== $accountId) {
            $errors[] = 'Phiên đổi số điện thoại đã hết hạn.';
        } elseif (!verify_otp_code('change_phone', trim($_POST['otp'] ?? ''))) {
            $errors[] = 'Mã OTP không đúng hoặc đã hết hạn.';
        } else {
            $flow = consume_otp_flow('change_phone');
            $newPhone = $flow['payload']['new_phone'];

            $stmt = $pdo->prepare(
                'UPDATE TAI_KHOAN
                 SET SoDienThoai = ?, DaXacMinhSDT = 1
                 WHERE MaTaiKhoan = ?'
            );
            $stmt->execute([$newPhone, $accountId]);

            refresh_session_user($pdo, $accountId);
            flash('success', 'Đã xác minh và cập nhật số điện thoại mới.');
            redirect('pages/account.php');
        }
    }
}

$flow = otp_flow('change_phone');
$pageTitle = 'Đổi số điện thoại - LAPTECH';
require __DIR__ . '/../includes/header.php';
$demoCode = $flow ? otp_demo_code('change_phone') : null;
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Đổi số điện thoại</h1>

            <?php foreach ($errors as $error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <?php if ($flow): ?>
                <p class="sub">
                    Nhập OTP đã gửi tới <b><?= e($flow['destination']) ?></b>.
                </p>

                <?php if ($demoCode): ?>
                    <div class="demo-otp">
                        <b>OTP demo trên WAMP:</b>
                        <span><?= e($demoCode) ?></span>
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
                            maxlength="6"
                            inputmode="numeric"
                            required
                        >
                    </div>

                    <button class="btn btn-primary" style="width: 100%;">
                        Xác minh và cập nhật
                    </button>
                </form>
            <?php else: ?>
                <p class="sub">Nhập số điện thoại mới để nhận mã OTP xác minh.</p>

                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="request">

                    <div class="form-group">
                        <label>Số điện thoại mới</label>
                        <input
                            class="form-control"
                            name="phone"
                            maxlength="10"
                            inputmode="numeric"
                            required
                        >
                    </div>

                    <button class="btn btn-primary" style="width: 100%;">
                        Gửi mã OTP
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
