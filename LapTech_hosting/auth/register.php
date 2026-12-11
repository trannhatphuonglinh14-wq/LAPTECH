<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (current_user()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$data = [
    'name' => '',
    'phone' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $data['name'] = trim($_POST['name'] ?? '');
    $data['phone'] = normalize_phone($_POST['phone'] ?? '');
    $data['email'] = normalize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($data['name'] === '') {
        $errors[] = 'Vui lòng nhập họ tên.';
    }

    if (!valid_phone($data['phone'])) {
        $errors[] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu cần ít nhất 6 ký tự.';
    }

    if ($password !== $password2) {
        $errors[] = 'Mật khẩu xác nhận chưa khớp.';
    }

    if (!$errors) {
        $pdo = db();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM TAI_KHOAN WHERE SoDienThoai = ?');
        $stmt->execute([$data['phone']]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Số điện thoại đã được đăng ký.';
        }

        if ($data['email'] !== '') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM TAI_KHOAN WHERE Email = ?');
            $stmt->execute([$data['email']]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'Email đã được sử dụng.';
            }
        }
    }

    if (!$errors) {
        issue_otp(
            'register',
            'SMS',
            $data['phone'],
            [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]
        );

        redirect('auth/verify_register.php');
    }
}

$pageTitle = 'Đăng ký - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card">
            <h1>Tạo tài khoản</h1>
            <p class="sub">
                Đăng ký bằng số điện thoại. Email không bắt buộc và có thể bổ sung sau.
                Khách vãng lai vẫn có thể đặt COD mà không cần tài khoản.
            </p>

            <?php foreach ($errors as $error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endforeach; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Họ tên</label>
                    <input
                        class="form-control"
                        name="name"
                        value="<?= e($data['name']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input
                        class="form-control"
                        name="phone"
                        inputmode="numeric"
                        maxlength="10"
                        placeholder="0901234567"
                        value="<?= e($data['phone']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email (không bắt buộc)</label>
                    <input
                        class="form-control"
                        type="email"
                        name="email"
                        placeholder="ban@example.com"
                        value="<?= e($data['email']) ?>"
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Mật khẩu</label>
                        <input
                            class="form-control"
                            type="password"
                            name="password"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Xác nhận mật khẩu</label>
                        <input
                            class="form-control"
                            type="password"
                            name="password2"
                            required
                        >
                    </div>
                </div>

                <button class="btn btn-primary" style="width: 100%;">
                    Gửi mã OTP
                </button>
            </form>

            <p class="meta" style="text-align: center; margin-top: 16px;">
                Đã có tài khoản?
                <a class="link-red" href="<?= e(url('auth/login.php')) ?>">
                    Đăng nhập
                </a>
            </p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
