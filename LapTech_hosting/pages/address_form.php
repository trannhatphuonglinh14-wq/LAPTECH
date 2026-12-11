<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_customer();

$pdo = db();
$accountId = (int) current_user()['id'];
$id = (int) ($_GET['id'] ?? 0);
$errors = [];

$address = [
    'TenNguoiNhan' => current_user()['name'],
    'SoDienThoai' => current_user()['phone'],
    'DiaChi' => '',
    'MacDinh' => 0,
];

if ($id > 0) {
    $stmt = $pdo->prepare(
        'SELECT *
         FROM DIA_CHI_TAI_KHOAN
         WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
    );
    $stmt->execute([$id, $accountId]);
    $found = $stmt->fetch();

    if (!$found) {
        flash('error', 'Không tìm thấy địa chỉ cần sửa.');
        redirect('pages/account.php');
    }

    $address = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $phone = normalize_phone($_POST['phone'] ?? '');
    $text = trim($_POST['address'] ?? '');
    $default = isset($_POST['default']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'Vui lòng nhập tên người nhận.';
    }

    if (!valid_phone($phone)) {
        $errors[] = 'Số điện thoại nhận hàng không hợp lệ.';
    }

    if ($text === '') {
        $errors[] = 'Vui lòng nhập địa chỉ.';
    }

    if (!$errors) {
        $pdo->beginTransaction();

        try {
            if ($default) {
                $stmt = $pdo->prepare(
                    'UPDATE DIA_CHI_TAI_KHOAN
                     SET MacDinh = 0
                     WHERE MaTaiKhoan = ?'
                );
                $stmt->execute([$accountId]);
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE DIA_CHI_TAI_KHOAN
                     SET TenNguoiNhan = ?, SoDienThoai = ?, DiaChi = ?, MacDinh = ?
                     WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
                );
                $stmt->execute([$name, $phone, $text, $default, $id, $accountId]);
            } else {
                $hasAddressStmt = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM DIA_CHI_TAI_KHOAN
                     WHERE MaTaiKhoan = ?'
                );
                $hasAddressStmt->execute([$accountId]);
                $hasAddress = (int) $hasAddressStmt->fetchColumn() > 0;

                if (!$hasAddress) {
                    $default = 1;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO DIA_CHI_TAI_KHOAN
                        (MaTaiKhoan, TenNguoiNhan, SoDienThoai, DiaChi, MacDinh)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$accountId, $name, $phone, $text, $default]);
            }

            $pdo->commit();
            flash('success', $id > 0 ? 'Đã cập nhật địa chỉ.' : 'Đã thêm địa chỉ mới.');
            redirect('pages/account.php');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    $address = [
        'TenNguoiNhan' => $name,
        'SoDienThoai' => $phone,
        'DiaChi' => $text,
        'MacDinh' => $default,
    ];
}

$pageTitle = $id > 0 ? 'Sửa địa chỉ - LAPTECH' : 'Thêm địa chỉ - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card profile-card">
            <h1><?= $id > 0 ? 'Sửa địa chỉ' : 'Thêm địa chỉ' ?></h1>

            <?php foreach ($errors as $error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="form-group">
                    <label>Tên người nhận</label>
                    <input
                        class="form-control"
                        name="name"
                        value="<?= e($address['TenNguoiNhan']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Số điện thoại nhận hàng</label>
                    <input
                        class="form-control"
                        name="phone"
                        maxlength="10"
                        value="<?= e($address['SoDienThoai']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Địa chỉ</label>
                    <textarea
                        class="form-textarea"
                        name="address"
                        required
                    ><?= e($address['DiaChi']) ?></textarea>
                </div>

                <label class="checkbox-row">
                    <input
                        type="checkbox"
                        name="default"
                        value="1"
                        <?= $address['MacDinh'] ? 'checked' : '' ?>
                    >
                    Đặt làm địa chỉ mặc định
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary">Lưu địa chỉ</button>
                    <a class="btn btn-outline" href="<?= e(url('pages/account.php')) ?>">Hủy</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
