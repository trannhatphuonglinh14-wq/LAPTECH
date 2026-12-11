<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product_filter.php';

$pdo = db();
$productId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT sp.*, dm.TenDanhMuc, dm.NhomDanhMuc
     FROM SAN_PHAM sp
     JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
     WHERE sp.MaSanPham = ? AND sp.TrangThai = 1 AND dm.TrangThai = 1'
);
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="empty">
                <h2>Sản phẩm không khả dụng</h2>
                <p>Sản phẩm có thể đã ngừng kinh doanh hoặc thuộc danh mục đang bị ẩn.</p>
                <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Về trang chủ</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT * FROM QUY_CACH_SAN_PHAM
     WHERE MaSanPham = ? AND TrangThai = 1
     ORDER BY GiaBan, MaQuyCach'
);
$stmt->execute([$productId]);
$variants = $stmt->fetchAll();
$requestedVariant = laptech_search_category_id($_GET['variant'] ?? '0');
$selectedVariant = (int) ($variants[0]['MaQuyCach'] ?? 0);
foreach ($variants as $variant) {
    if ((int) $variant['MaQuyCach'] === $requestedVariant) {
        $selectedVariant = $requestedVariant;
        break;
    }
}
$filterOptions = laptech_filter_options();

$preparedVariants = [];
foreach ($variants as $variant) {
    $promo = best_promotion($pdo, $productId, (float)$variant['GiaBan'], current_role());
    $preparedVariants[] = [
        'variant' => $variant,
        'promo' => $promo,
        'sale' => (float) ($promo['GiaSauGiam'] ?? $variant['GiaBan']),
    ];
}

$stmt = $pdo->prepare(
    'SELECT dg.SoSao, dg.NoiDung, dg.NgayDanhGia, tk.HoTen
     FROM DANH_GIA dg
     JOIN TAI_KHOAN tk ON tk.MaTaiKhoan = dg.MaTaiKhoan
     JOIN CHI_TIET_DON_HANG ct ON ct.MaChiTiet = dg.MaChiTiet
     JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
     WHERE qc.MaSanPham = ? AND dg.TrangThai = 1
     ORDER BY dg.NgayDanhGia DESC, dg.MaDanhGia DESC
     LIMIT 5'
);
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS SoDanhGia, ROUND(AVG(dg.SoSao), 1) AS DiemTrungBinh
     FROM DANH_GIA dg
     JOIN CHI_TIET_DON_HANG ct ON ct.MaChiTiet = dg.MaChiTiet
     JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
     WHERE qc.MaSanPham = ? AND dg.TrangThai = 1'
);
$stmt->execute([$productId]);
$ratingSummary = $stmt->fetch();

$pageTitle = $product['TenSanPham'] . ' - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="container product-detail">
    <div class="detail-media">
        <img
            src="<?= e(url(laptech_product_image($product))) ?>"
            alt="<?= e($product['TenSanPham']) ?>"
        >
    </div>

    <div class="detail-info">
        <div class="meta"><?= e($product['TenDanhMuc']) ?></div>
        <h1><?= e($product['TenSanPham']) ?></h1>
        <p><?= e($product['MoTa']) ?></p>

        <h3>Chọn quy cách</h3>
        <?php if (!$preparedVariants): ?>
            <div class="alert info">Sản phẩm hiện chưa có quy cách đang kinh doanh.</div>
        <?php else: ?>
            <div class="variant-list">
                <?php foreach ($preparedVariants as $index => $item): ?>
                    <?php
                    $variant = $item['variant'];
                    $promo = $item['promo'];
                    $sale = $item['sale'];
                    ?>
                    <label class="variant-option">
                        <input
                            type="radio"
                            name="variant_pick"
                            value="<?= (int)$variant['MaQuyCach'] ?>"
                            <?= (int) $variant['MaQuyCach'] === $selectedVariant ? 'checked' : '' ?>
                            data-product="<?= $productId ?>"
                            data-name="<?= e($product['TenSanPham']) ?>"
                            data-variant="<?= e($variant['TenQuyCach']) ?>"
                            data-color="<?= e($variant['MauSac']) ?>"
                            data-price="<?= (float)$variant['GiaBan'] ?>"
                            data-sale="<?= $sale ?>"
                            data-stock="<?= (int)$variant['SoLuongTon'] ?>"
                            data-image="<?= e(laptech_product_image($product)) ?>"
                        >
                        <span>
                            <b><?= e($variant['TenQuyCach']) ?></b>
                            <?php $variantSpecs = array_filter([$filterOptions['cpu'][$variant['CPU'] ?? ''] ?? null, $filterOptions['ram'][$variant['RAMGB'] ?? ''] ?? null, $filterOptions['storage'][$variant['OCungGB'] ?? ''] ?? null]); ?>
                            <?php if ($variantSpecs): ?><br><small><?= e(implode(' · ', $variantSpecs)) ?></small><?php endif; ?>
                            <br>
                            <small><?= e($variant['MauSac'] ?: 'Không ghi màu') ?> · Còn <?= (int)$variant['SoLuongTon'] ?></small>
                            <br>
                            <strong class="variant-sale-price"><?= money($sale) ?></strong>
                            <?php if ($promo): ?>
                                <br>
                                <small>
                                    <s><?= money($variant['GiaBan']) ?></s>
                                    · <?= e($promo['TenKhuyenMai']) ?>
                                </small>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="meta">Giá/khuyến mãi sẽ được kiểm tra lại từ MySQL khi xác nhận đơn.</p>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="button" data-add-cart <?= !$preparedVariants ? 'disabled' : '' ?>>🛒 Thêm vào giỏ</button>
            <a class="btn btn-outline" href="<?= e(url('pages/cart.php')) ?>">Xem giỏ</a>
        </div>

        <div class="reviews">
            <h3>Đánh giá đã duyệt</h3>
            <?php if ((int)$ratingSummary['SoDanhGia'] > 0): ?>
                <p class="rating-summary">
                    ★ <?= e((string)$ratingSummary['DiemTrungBinh']) ?>/5 ·
                    <?= (int)$ratingSummary['SoDanhGia'] ?> đánh giá công khai
                </p>
            <?php endif; ?>

            <?php if (!$reviews): ?>
                <p class="meta">
                    Chưa có đánh giá được duyệt. Khách có đơn hoàn thành có thể gửi đánh giá từ mục Đơn hàng của tôi.
                </p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review">
                        <b><?= e($review['HoTen']) ?></b>
                        <span class="review-stars" aria-label="<?= (int)$review['SoSao'] ?> trên 5 sao">
                            <?= str_repeat('★', (int)$review['SoSao']) ?>
                        </span>
                        <div class="meta"><?= e($review['NgayDanhGia']) ?></div>
                        <?php if ($review['NoiDung']): ?>
                            <p><?= nl2br(e($review['NoiDung'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
