<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_customer();

$pdo = db();
$accountId = (int) current_user()['id'];
$errors = [];

$stmt = $pdo->prepare('SELECT * FROM TAI_KHOAN WHERE MaTaiKhoan = ?');
$stmt->execute([$accountId]);
$account = $stmt->fetch();

if (!$account) {
    redirect('auth/logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = normalize_email($_POST['email'] ?? '');

    if ($name === '') {
        $errors[] = 'Họ tên không được để trống.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if (!$errors && $email !== '') {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM TAI_KHOAN
             WHERE Email = ? AND MaTaiKhoan <> ?'
        );
        $stmt->execute([$email, $accountId]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Email đã được tài khoản khác sử dụng.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE TAI_KHOAN
             SET HoTen = ?, Email = ?
             WHERE MaTaiKhoan = ?'
        );
        $stmt->execute([
            $name,
            $email !== '' ? $email : null,
            $accountId,
        ]);

        refresh_session_user($pdo, $accountId);
        flash('success', 'Đã cập nhật họ tên và email.');
        redirect('pages/account.php');
    }

    $account['HoTen'] = $name;
    $account['Email'] = $email;
}

$pageTitle = 'Sửa tài khoản - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card profile-card">
            <h1>Quản lý tài khoản</h1>
            <p class="sub">
                Có thể bổ sung/sửa email. Thay đổi số điện thoại cần xác minh OTP riêng.
            </p>

            <?php foreach ($errors as $error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Họ tên</label>
                    <input
                        class="form-control"
                        name="name"
                        value="<?= e($account['HoTen']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input
                        class="form-control"
                        type="email"
                        name="email"
                        value="<?= e($account['Email']) ?>"
                        placeholder="Có thể để trống"
                    >
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <div class="inline-control">
                        <input
                            class="form-control"
                            value="<?= e($account['SoDienThoai']) ?>"
                            disabled
                        >
                        <a class="btn btn-outline" href="<?= e(url('pages/change_phone.php')) ?>">
                            Đổi SĐT
                        </a>
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary">Lưu thay đổi</button>
                    <a class="btn btn-outline" href="<?= e(url('pages/account.php')) ?>">Hủy</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
