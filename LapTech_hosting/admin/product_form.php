<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product_filter.php';
require_once __DIR__ . '/../includes/brand_repository.php';
require_once __DIR__ . '/../includes/product_repository.php';

require_admin();

$pdo = db();
$databaseIdentity = laptech_product_database_identity($pdo);
$id = (int) ($_GET['id'] ?? 0);
$errors = [];
$filterOptions = laptech_filter_options();
$firstSpecs = ['CPU' => null, 'RAMGB' => null, 'OCungGB' => null];
$product = [
    'MaDanhMuc' => '',
    'ThuongHieu' => '',
    'NhuCau' => '',
    'TenSanPham' => '',
    'HinhAnh' => '',
    'MoTa' => '',
    'TrangThai' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM SAN_PHAM WHERE MaSanPham = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        flash('error', 'Sản phẩm không tồn tại.');
        redirect('admin/products.php');
    }

    $product = array_merge($product, $found);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!is_string($_POST['id'] ?? null) || (int) $_POST['id'] !== $id) {
        http_response_code(400);
        exit('Mã sản phẩm không hợp lệ.');
    }
    $categoryId = filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $brand = is_string($_POST['brand'] ?? null) ? laptech_brand_clean_name($_POST['brand']) : '';
    try {
        $brand = laptech_brand_validate_name($_POST['brand'] ?? null);
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
    $existingImage = (string) ($product['HinhAnh'] ?? '');
    $needs = laptech_filter_selection($_POST['need'] ?? [], $filterOptions['need']);
    $firstSpecs = laptech_filter_admin_specs($_POST, $errors);

    if ($name === '') {
        $errors[] = 'Tên sản phẩm không được để trống.';
    }
    if (text_length($name) > 255 || text_length($description) > 500) {
        $errors[] = 'Tên hoặc mô tả sản phẩm vượt quá độ dài cho phép.';
    }
    if ($categoryId === false) {
        $errors[] = 'Danh mục không hợp lệ.';
        $categoryId = 0;
    }
    if (!in_array($status, [0, 1], true)) {
        $errors[] = 'Trạng thái sản phẩm không hợp lệ.';
        $status = 1;
    }

    $categoryKind = false;
    $categoryRow = [];
    if ($categoryId > 0) {
        $stmt = $pdo->prepare('SELECT NhomDanhMuc, TenDanhMuc FROM DANH_MUC WHERE MaDanhMuc = ?');
        $stmt->execute([$categoryId]);
        $categoryRow = $stmt->fetch() ?: [];
        $categoryKind = $categoryRow['NhomDanhMuc'] ?? false;
        if ($categoryKind === false) {
            $errors[] = 'Danh mục không tồn tại.';
        }
    }
    if ($categoryKind !== 'LAPTOP') {
        $needs = [];
        $firstSpecs = ['CPU' => null, 'RAMGB' => null, 'OCungGB' => null];
    }

    // Preserve real photos on edit, but derive placeholders from the newly selected category.
    $image = laptech_product_image(array_merge($categoryRow, ['HinhAnh' => $id > 0 ? $existingImage : '']));
    $variantName = '';
    $color = '';
    $price = 0.0;
    $stock = false;
    if (!$errors && $id === 0) {
        $variantName = is_string($_POST['variant_name'] ?? null) ? trim($_POST['variant_name']) : '';
        $color = is_string($_POST['color'] ?? null) ? trim($_POST['color']) : '';
        $priceRaw = $_POST['price'] ?? null;
        $price = is_scalar($priceRaw) && is_numeric($priceRaw) ? (float) $priceRaw : 0.0;
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
        if ($variantName === '' || text_length($variantName) > 255) $errors[] = 'Tên quy cách đầu tiên phải từ 1 đến 255 ký tự.';
        if (text_length($color) > 100) $errors[] = 'Màu sắc tối đa 100 ký tự.';
        if (!is_finite($price) || $price <= 0 || $price > 9999999999999.99) $errors[] = 'Giá bán không hợp lệ.';
        if ($stock === false) $errors[] = 'Tồn kho phải là số nguyên không âm.';
    }

    if (!$errors) {
        try {
            $image = save_product_image($_FILES['image_file'] ?? null, $image);
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }

    if (!$errors) {
        try {
            $databaseName = (string) $databaseIdentity['db_name'];
            $savedId = laptech_save_product($pdo, $id, [
                'category' => $categoryId, 'brand' => $brand,
                'name' => $name, 'image' => $image,
                'description' => $description !== '' ? $description : null,
                'status' => $status, 'needs' => $needs ? implode(',', $needs) : null,
            ], $id > 0 ? null : [
                'name' => $variantName, 'color' => $color !== '' ? $color : null,
                'price' => $price, 'stock' => $stock,
                'CPU' => $firstSpecs['CPU'], 'RAMGB' => $firstSpecs['RAMGB'], 'OCungGB' => $firstSpecs['OCungGB'],
            ]);
            // COMMIT already succeeded. A failed readback must not invite a duplicate INSERT.
            try {
                $verified = laptech_product_verify_committed(db_new_connection(), $databaseIdentity, $savedId, $id === 0);
            } catch (Throwable $readError) {
                error_log('LAPTECH product readback after commit: ' . $readError->getMessage());
                $verified = null;
            }
            if ($verified !== null) {
                flash('success', ($id > 0 ? 'Đã sửa' : 'Đã thêm') . ' sản phẩm #' . $savedId
                    . ' vào ' . $databaseName . '.SAN_PHAM. Đã COMMIT và đọc lại từ kết nối MySQL mới.');
            } else {
                flash('info', 'Đã COMMIT sản phẩm #' . $savedId . ' nhưng chưa xác minh được từ kết nối mới. Kiểm tra mã này trước khi thêm lại để tránh trùng.');
            }
            // Relative redirect stays in the same installation, including WAMP aliases.
            header('Location: products.php?check_id=' . $savedId, true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('LAPTECH save product failed: ' . $exception->getMessage());
            $errors[] = 'Chưa lưu được sản phẩm vào database. ' . ($exception instanceof PDOException ? 'MySQL: ' . ($exception->errorInfo[2] ?? $exception->getMessage()) . ' (SQLSTATE: ' . $exception->getCode() . ', mã lỗi: ' . ($exception->errorInfo[1] ?? 'không rõ') . ').' : ($exception instanceof RuntimeException ? $exception->getMessage() : 'Vui lòng kiểm tra migration và thử lại.'));
        }
    }

    $product = [
        'MaDanhMuc' => $categoryId,
        'ThuongHieu' => $brand,
        'NhuCau' => implode(',', $needs),
        'TenSanPham' => $name,
        'HinhAnh' => $image,
        'MoTa' => $description,
        'TrangThai' => $status,
    ];
}

$categories = $pdo->query('SELECT * FROM DANH_MUC ORDER BY TenDanhMuc, MaDanhMuc')->fetchAll();

// Find the selected category for the initial preview (also after validation errors).
$previewCategory = [];
foreach ($categories as $category) {
    if ((int) $category['MaDanhMuc'] === (int) $product['MaDanhMuc']) {
        $previewCategory = $category;
        break;
    }
}
$previewImage = laptech_product_image(array_merge($previewCategory, ['HinhAnh' => $product['HinhAnh']]));
$keepPhoto = $id > 0 && !laptech_is_default_product_image($previewImage);

$pageTitle = $id > 0 ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
$active = 'products';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1><?= $id > 0 ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h1>
        <p class="meta">Sản phẩm lưu ở SAN_PHAM; giá và tồn kho lưu theo quy cách ở QUY_CACH_SAN_PHAM.</p>
        <p class="meta">CSDL đang ghi: <b><?= e($databaseIdentity['db_name']) ?></b> · <?= e($databaseIdentity['server_name']) ?>:<?= (int) $databaseIdentity['server_port'] ?> · <?= e($databaseIdentity['server_version']) ?></p>
    </div>
</div>

<form method="post" enctype="multipart/form-data" class="admin-grid" action="<?= e('product_form.php' . ($id > 0 ? '?id=' . $id : '')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="existing_image" value="<?= e($product['HinhAnh']) ?>">

    <div class="admin-card">
        <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>

        <div class="form-group">
            <label>Tên sản phẩm</label>
            <input class="form-control" name="name" value="<?= e($product['TenSanPham']) ?>" required>
        </div>

        <div class="form-group">
            <label for="product-category">Danh mục</label>
            <select id="product-category" class="form-select" name="category" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['MaDanhMuc'] ?>" data-kind="<?= e($category['NhomDanhMuc']) ?>" data-default-image="<?= e(url(laptech_default_product_image($category))) ?>"
                        <?= (int) $product['MaDanhMuc'] === (int) $category['MaDanhMuc'] ? 'selected' : '' ?>>
                        <?= e($category['TenDanhMuc']) ?><?= $category['TrangThai'] ? '' : ' (đang ẩn)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="product-brand">Thương hiệu</label>
            <input id="product-brand" class="form-control" type="text" name="brand" maxlength="100"
                value="<?= e($product['ThuongHieu']) ?>" placeholder="Ví dụ: MSI, Logitech" required>
            <div id="brand-help" class="meta">Nhập tên hãng. Hệ thống tự dùng lại cách viết đã có (ví dụ msi → MSI); hãng mới được lưu cùng sản phẩm.</div>
        </div>

        <fieldset data-admin-laptop class="form-group" style="border:0;padding:0">
            <legend>Nhu cầu sử dụng (có thể chọn nhiều)</legend>
            <?php foreach ($filterOptions['need'] as $value => $label): ?>
                <label class="filter-choice"><input type="checkbox" name="need[]" value="<?= e($value) ?>" <?= in_array($value, explode(',', (string) ($product['NhuCau'] ?? '')), true) ? 'checked' : '' ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
        </fieldset>

        <div class="form-group">
            <label>Ảnh sản phẩm</label>
            <input class="form-control" type="file" id="product-image-file" name="image_file" accept="image/jpeg,image/png,image/webp">
            <div class="meta">JPG/PNG/WEBP, tối đa 2 MB. Không chọn ảnh: tự dùng ảnh mặc định theo danh mục. Khi sửa, ảnh đã tải lên được giữ nguyên nếu không chọn ảnh mới.</div>
            <img id="product-image-preview" class="product-form-preview" src="<?= e(url($previewImage)) ?>" data-existing="<?= $keepPhoto ? e(url($previewImage)) : '' ?>" alt="Ảnh sản phẩm" <?= !$previewCategory && !$keepPhoto ? 'hidden' : '' ?>>
        </div>

        <div class="form-group">
            <label>Mô tả</label>
            <textarea class="form-textarea" name="description"><?= e($product['MoTa']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Trạng thái</label>
            <select class="form-select" name="status">
                <option value="1" <?= $product['TrangThai'] ? 'selected' : '' ?>>Hiển thị</option>
                <option value="0" <?= !$product['TrangThai'] ? 'selected' : '' ?>>Ẩn</option>
            </select>
        </div>

        <?php if (!$id): ?>
            <hr class="form-separator">
            <h3>Quy cách đầu tiên</h3>
            <fieldset data-admin-laptop class="form-group" style="border:0;padding:0">
                <legend>Cấu hình laptop</legend>
                <?php $specValues = $firstSpecs; require __DIR__ . '/_filter_specs.php'; ?>
            </fieldset>
            <div class="form-row">
                <div class="form-group"><label>Tên quy cách</label><input class="form-control" name="variant_name" value="<?= e(is_string($_POST['variant_name'] ?? null) ? $_POST['variant_name'] : 'Bản tiêu chuẩn') ?>" required></div>
                <div class="form-group"><label>Màu sắc</label><input class="form-control" name="color" value="<?= e(is_string($_POST['color'] ?? null) ? $_POST['color'] : 'Đen') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Giá bán</label><input class="form-control" type="number" name="price" min="1" value="<?= e(is_string($_POST['price'] ?? null) ? $_POST['price'] : '1000000') ?>" required></div>
                <div class="form-group"><label>Tồn kho</label><input class="form-control" type="number" name="stock" min="0" value="<?= e(is_string($_POST['stock'] ?? null) ? $_POST['stock'] : '5') ?>" required></div>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary">Lưu sản phẩm</button>
            <a class="btn btn-outline" href="<?= e(url('admin/products.php')) ?>">Hủy</a>
        </div>
    </div>

    <aside class="admin-card">
        <h3>Quy tắc dữ liệu</h3>
        <p class="meta">Sản phẩm mới được ghi vào SAN_PHAM. Quy cách đầu tiên được ghi vào QUY_CACH_SAN_PHAM trong cùng một transaction; nếu một bước lỗi thì cả hai bước rollback để không tạo dữ liệu dở dang.</p>
        <?php if ($id): ?><a class="btn btn-outline" href="<?= e(url('admin/variants.php?product_id=' . $id)) ?>">Quản lý quy cách</a><?php endif; ?>
    </aside>
</form>
<script>
(() => {
    const category = document.getElementById('product-category');
    if (!category) return;
    const imageFile = document.getElementById('product-image-file');
    const preview = document.getElementById('product-image-preview');
    let objectUrl = null;
    const update = () => {
        const laptop = category.selectedOptions[0]?.dataset.kind === 'LAPTOP';
        document.querySelectorAll('[data-admin-laptop]').forEach(group => {
            group.hidden = !laptop;
            group.disabled = !laptop;
        });
        if (preview && imageFile) {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = imageFile.files[0] ? URL.createObjectURL(imageFile.files[0]) : null;
            const path = objectUrl || preview.dataset.existing || category.selectedOptions[0]?.dataset.defaultImage || '';
            preview.hidden = !path;
            if (path) preview.src = path;
        }
    };
    category.addEventListener('change', update);
    imageFile?.addEventListener('change', update);
    update();
})();
</script>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
