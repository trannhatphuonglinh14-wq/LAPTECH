<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$id = max(0, (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
$promotion = [
    'TenKhuyenMai' => '',
    'LoaiGiam' => 'PHAN_TRAM',
    'GiaTriGiam' => '5',
    'DoiTuongApDung' => 'TAT_CA',
    'NgayBatDau' => date('Y-m-d\TH:i'),
    'NgayKetThuc' => date('Y-m-d\TH:i', strtotime('+30 days')),
    'TrangThai' => 1,
];
$selected = [];
$errors = [];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM KHUYEN_MAI WHERE MaKhuyenMai = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('error', 'Không tìm thấy chương trình khuyến mãi.');
        redirect('admin/promotions.php');
    }
    $promotion = $found;
    $promotion['NgayBatDau'] = date('Y-m-d\TH:i', strtotime($found['NgayBatDau']));
    $promotion['NgayKetThuc'] = date('Y-m-d\TH:i', strtotime($found['NgayKetThuc']));
    $stmt = $pdo->prepare('SELECT MaSanPham FROM SAN_PHAM_KHUYEN_MAI WHERE MaKhuyenMai = ?');
    $stmt->execute([$id]);
    $selected = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$products = $pdo->query(
    'SELECT sp.MaSanPham, sp.TenSanPham, dm.TenDanhMuc
     FROM SAN_PHAM sp
     JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
     ORDER BY dm.MaDanhMuc, sp.TenSanPham'
)->fetchAll();
$existingProductIds = array_map(static fn ($p): int => (int) $p['MaSanPham'], $products);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $promotion = [
        'TenKhuyenMai' => trim((string) ($_POST['name'] ?? '')),
        'LoaiGiam' => (string) ($_POST['type'] ?? ''),
        'GiaTriGiam' => trim((string) ($_POST['value'] ?? '')),
        'DoiTuongApDung' => (string) ($_POST['target'] ?? ''),
        'NgayBatDau' => (string) ($_POST['start'] ?? ''),
        'NgayKetThuc' => (string) ($_POST['end'] ?? ''),
        'TrangThai' => (string) ($_POST['status'] ?? '0'),
    ];
    $rawSelected = $_POST['products'] ?? [];
    if (!is_array($rawSelected)) {
        $rawSelected = [];
    }
    $selected = array_values(array_unique(array_map('intval', $rawSelected)));

    if ($promotion['TenKhuyenMai'] === '' || text_length($promotion['TenKhuyenMai']) > 255) {
        $errors[] = 'Tên khuyến mãi phải có từ 1 đến 255 ký tự.';
    }
    if (!in_array($promotion['LoaiGiam'], ['PHAN_TRAM', 'SO_TIEN'], true)) {
        $errors[] = 'Loại giảm giá không hợp lệ.';
    }
    if (!in_array($promotion['DoiTuongApDung'], ['TAT_CA', 'VANG_LAI', 'KHACH_THUONG', 'KHACH_VIP'], true)) {
        $errors[] = 'Đối tượng áp dụng không hợp lệ.';
    }
    if (!in_array($promotion['TrangThai'], ['0', '1'], true)) {
        $errors[] = 'Trạng thái không hợp lệ.';
    }
    $amount = filter_var($promotion['GiaTriGiam'], FILTER_VALIDATE_FLOAT);
    if ($amount === false || $amount <= 0 || $amount > 999999999999.99) {
        $errors[] = 'Giá trị giảm phải là số dương hợp lệ.';
    } elseif ($promotion['LoaiGiam'] === 'PHAN_TRAM' && $amount > 100) {
        $errors[] = 'Giảm theo phần trăm không được vượt quá 100%.';
    }
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $promotion['NgayBatDau']);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $promotion['NgayKetThuc']);
    if (!$start || !$end || $start->format('Y-m-d\TH:i') !== $promotion['NgayBatDau'] ||
        $end->format('Y-m-d\TH:i') !== $promotion['NgayKetThuc'] || $end <= $start) {
        $errors[] = 'Thời gian bắt đầu/kết thúc không hợp lệ; kết thúc phải sau bắt đầu.';
    }
    if (!$selected || array_diff($selected, $existingProductIds)) {
        $errors[] = 'Hãy chọn ít nhất một sản phẩm hợp lệ.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $values = [
                $promotion['TenKhuyenMai'],
                $promotion['LoaiGiam'],
                round((float) $amount, 2),
                $promotion['DoiTuongApDung'],
                $start->format('Y-m-d H:i:s'),
                $end->format('Y-m-d H:i:s'),
                (int) $promotion['TrangThai'],
            ];
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE KHUYEN_MAI SET TenKhuyenMai = ?, LoaiGiam = ?, GiaTriGiam = ?,
                     DoiTuongApDung = ?, NgayBatDau = ?, NgayKetThuc = ?, TrangThai = ?
                     WHERE MaKhuyenMai = ?'
                );
                $stmt->execute([...$values, $id]);
                $pdo->prepare('DELETE FROM SAN_PHAM_KHUYEN_MAI WHERE MaKhuyenMai = ?')->execute([$id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO KHUYEN_MAI
                     (TenKhuyenMai, LoaiGiam, GiaTriGiam, DoiTuongApDung, NgayBatDau, NgayKetThuc, TrangThai)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute($values);
                $id = (int) $pdo->lastInsertId();
            }
            $add = $pdo->prepare('INSERT INTO SAN_PHAM_KHUYEN_MAI (MaSanPham, MaKhuyenMai) VALUES (?, ?)');
            foreach ($selected as $productId) {
                $add->execute([$productId, $id]);
            }
            $pdo->commit();
            flash('success', 'Đã lưu chương trình và danh sách sản phẩm áp dụng.');
            redirect('admin/promotions.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Không thể lưu khuyến mãi: ' . $exception->getMessage();
        }
    }
}

$pageTitle = $id ? 'Sửa khuyến mãi' : 'Tạo khuyến mãi';
$active = 'promotions';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1><?= $id ? 'Sửa khuyến mãi' : 'Tạo chương trình khuyến mãi' ?></h1>
        <p class="meta">Khuyến mãi có thời hạn; hệ thống tự áp dụng ưu đãi lớn nhất, không cộng dồn.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('admin/promotions.php')) ?>">← Danh sách</a>
</div>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="admin-card form-large">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-group">
        <label for="promo-name">Tên chương trình</label>
        <input id="promo-name" class="form-control" name="name" maxlength="255" required value="<?= e($promotion['TenKhuyenMai']) ?>">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Loại giảm</label>
            <select class="form-select" name="type">
                <option value="PHAN_TRAM" <?= $promotion['LoaiGiam'] === 'PHAN_TRAM' ? 'selected' : '' ?>>Giảm %</option>
                <option value="SO_TIEN" <?= $promotion['LoaiGiam'] === 'SO_TIEN' ? 'selected' : '' ?>>Giảm số tiền (VNĐ)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Giá trị giảm</label>
            <input class="form-control" type="number" step="0.01" min="0.01" name="value" required value="<?= e((string) $promotion['GiaTriGiam']) ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Đối tượng</label>
            <select class="form-select" name="target">
                <?php foreach (['TAT_CA', 'VANG_LAI', 'KHACH_THUONG', 'KHACH_VIP'] as $target): ?>
                    <option value="<?= $target ?>" <?= $promotion['DoiTuongApDung'] === $target ? 'selected' : '' ?>><?= e(promotion_target_label($target)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Trạng thái</label>
            <select class="form-select" name="status">
                <option value="1" <?= $promotion['TrangThai'] == 1 ? 'selected' : '' ?>>Bật</option>
                <option value="0" <?= $promotion['TrangThai'] == 0 ? 'selected' : '' ?>>Tắt</option>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Bắt đầu</label>
            <input class="form-control" type="datetime-local" name="start" required value="<?= e($promotion['NgayBatDau']) ?>">
        </div>
        <div class="form-group">
            <label>Kết thúc</label>
            <input class="form-control" type="datetime-local" name="end" required value="<?= e($promotion['NgayKetThuc']) ?>">
        </div>
    </div>
    <div class="form-group">
        <label>Sản phẩm được áp dụng</label>
        <p class="meta">Có thể chọn nhiều sản phẩm; tất cả quy cách đang bán của sản phẩm đều được xét khuyến mãi.</p>
        <div class="selection-grid">
            <?php foreach ($products as $product): ?>
                <label class="check-item">
                    <input type="checkbox" name="products[]" value="<?= (int) $product['MaSanPham'] ?>" <?= in_array((int)$product['MaSanPham'], $selected, true) ? 'checked' : '' ?>>
                    <span><b><?= e($product['TenSanPham']) ?></b><small><?= e($product['TenDanhMuc']) ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary">Lưu khuyến mãi</button>
        <a class="btn btn-outline" href="<?= e(url('admin/promotions.php')) ?>">Hủy</a>
    </div>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
