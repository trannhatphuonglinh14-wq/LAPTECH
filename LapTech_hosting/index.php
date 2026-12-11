<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/filter_repository.php';
require_once __DIR__ . '/includes/catalog_browse.php';
require_once __DIR__ . '/includes/brand_repository.php';

$pdo = db();
$pageTitle = 'LAPTECH - Laptop & Phụ kiện máy tính';
// UC Tìm kiếm: chuẩn hóa khoảng trắng, lọc danh mục tồn tại/đang hiển thị.
$rawQ = $_GET['q'] ?? '';
$q = laptech_search_clean_query($rawQ);
$searchNotice = '';
$searchInputValid = is_string($rawQ) && preg_match('//u', $rawQ) === 1;

if (!$searchInputValid) {
    $searchNotice = 'Từ khóa tìm kiếm không hợp lệ. Vui lòng nhập lại.';
} elseif (preg_match_all('/\X/u', trim($rawQ)) > 100) {
    $searchNotice = 'Từ khóa quá dài đã được rút gọn còn 100 ký tự.';
}

$activeCategories = $pdo->query(
    'SELECT MaDanhMuc, TenDanhMuc, NhomDanhMuc FROM DANH_MUC
     WHERE TrangThai = 1 ORDER BY MaDanhMuc'
)->fetchAll();
$categoryMap = [];
foreach ($activeCategories as $category) {
    $categoryMap[(int) $category['MaDanhMuc']] = $category['TenDanhMuc'];
}

$rawCategory = $_GET['category'] ?? '0';
$requestedCategory = laptech_search_category_id($rawCategory);
$requestedCategory = $requestedCategory < 0 ? false : $requestedCategory;
$categoryId = 0;
$categoryInputValid = true;
if ($requestedCategory !== false && $requestedCategory > 0) {
    if (isset($categoryMap[$requestedCategory])) {
        $categoryId = $requestedCategory;
    } else {
        $categoryInputValid = false;
        $searchNotice = 'Danh mục không tồn tại hoặc đang bị ẩn. Vui lòng chọn lại danh mục.';
    }
} elseif ($rawCategory !== '0' && $rawCategory !== '' && $requestedCategory !== 0) {
    $categoryInputValid = false;
    $searchNotice = 'Mã danh mục không hợp lệ. Vui lòng chọn lại.';
}

// Đồng nhất giá trị trong thanh tìm kiếm với điều kiện truy vấn đã kiểm tra.
$_GET['q'] = $q;
$_GET['category'] = (string) $categoryId;

// Load products, variants, promotions and the brand list derived from SAN_PHAM.
[$catalog, $variantsByProduct, $promosByProduct] = laptech_filter_load_catalog($pdo, current_role());
$managedBrands = laptech_brand_active_catalog($pdo);
$options = laptech_filter_catalog_options($catalog, $activeCategories, $managedBrands);
$options['price_ceiling'] = laptech_filter_price_ceilings($catalog, $variantsByProduct, $promosByProduct);
$filters = laptech_filter_state(laptech_browse_input($_GET, $q), $options, $activeCategories);
$tags = laptech_browse_tags($filters, $options, $q, $categoryMap);
$resetQuery = laptech_browse_reset($filters['kind'], $q);

// Rank keyword matches globally before applying the existing multi-filter.
// With a nonempty keyword, the default sort preserves search relevance.
$candidates = $searchInputValid && $categoryInputValid
    ? laptech_search_rank_products($catalog, $q)
    : [];
$results = laptech_filter_products($candidates, $variantsByProduct, $promosByProduct, $filters, $q !== '');

function filter_url(array $query = []): string
{
    return url('index.php' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '') . '#san-pham');
}

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <div class="hero-box">
            <div>
                <div class="badge hero-badge">
                    DEMO ĐỒ ÁN CHUYÊN NGÀNH
                </div>
                <h1>Laptop & phụ kiện, chọn nhanh - mua gọn.</h1>
                <p>
                    Giao diện tham khảo cách tổ chức rõ ràng của GEARVN, HACOM và
                    An Phát Computer: thanh tìm kiếm nổi bật, danh mục dễ nhìn và
                    thẻ sản phẩm dạng lưới.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="#san-pham">Xem sản phẩm</a>
                    <a class="btn btn-light" href="<?= e(url('auth/login.php')) ?>">
                        Đăng nhập tùy chọn
                    </a>
                </div>
            </div>
            <div class="hero-art">
                <div class="device-stack"></div>
            </div>
        </div>

        <div class="feature-row">
            <div class="feature">
                <b>🚚 Thanh toán COD</b>
                <p>Khách vãng lai vẫn đặt hàng được, không bắt buộc đăng nhập.</p>
            </div>
            <div class="feature">
                <b>🛒 Giỏ tự lưu</b>
                <p>Khách lưu trên trình duyệt, tài khoản lưu MySQL. Chỉ gộp khi bạn đồng ý.</p>
            </div>
            <div class="feature">
                <b>📱 Tài khoản bằng SĐT</b>
                <p>Đăng ký OTP, quên mật khẩu và quản lý nhiều địa chỉ nhận hàng.</p>
            </div>
        </div>
    </div>
</section>

<section id="san-pham" class="section">
    <div class="container">
        <div class="catalog-surface">
        <?php if ($searchNotice): ?>
            <div class="alert error" role="alert"><?= e($searchNotice) ?></div>
        <?php endif; ?>

        <?php require __DIR__ . '/includes/filter_panel.php'; ?>

        <div class="catalog-results-head">
            <div class="results-summary" aria-live="polite">
                <?php if ($q !== ''): ?>Kết quả cho <b>“<?= e($q) ?>”</b> · <?php endif; ?>
                <b><?= count($results) ?></b> sản phẩm
            </div>
            <?php if ($q !== ''): ?><a class="catalog-clear" href="<?= e(filter_url(laptech_browse_query($filters, ''))) ?>">Xóa từ khóa</a><?php endif; ?>
        </div>
        <?php if ($tags): ?>
            <div class="active-filter-tags" aria-label="Bộ lọc đang chọn">
                <?php foreach ($tags as $tag): ?>
                    <a class="active-filter-tag" href="<?= e(filter_url($tag['query'])) ?>" aria-label="Bỏ <?= e($tag['label']) ?>">
                        <?= e($tag['label']) ?> <span aria-hidden="true">×</span>
                    </a>
                <?php endforeach; ?>
                <a class="catalog-clear" href="<?= e(filter_url($resetQuery)) ?>">Bỏ chọn tất cả</a>
            </div>
        <?php endif; ?>

        <?php if (!$results): ?>
            <div class="empty">
                <h3>Chưa tìm thấy sản phẩm phù hợp</h3>
                <p>Thử bỏ bớt một vài điều kiện, đổi khoảng giá hoặc tìm bằng từ khóa khác nhé.</p>
                <a class="btn btn-outline" href="<?= e(filter_url(laptech_browse_reset($filters['kind']))) ?>">Xem tất cả trong danh mục</a>
                <?php if ($filters['kind'] !== 'all' && $q !== ''): ?><a class="btn btn-light" href="<?= e(filter_url(laptech_browse_reset('all', $q))) ?>">Tìm trong mọi danh mục</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="product-grid" id="filtered-products">
                <?php foreach ($results as $result): ?>
                    <?php
                    $product = $result['product'];
                    $offer = $result['offer'];
                    $promo = $offer['promo'] ?? null;
                    $totalStock = $result['stock'];
                    $detailUrl = url('pages/product.php?id=' . (int) $product['MaSanPham'] . ($offer ? '&variant=' . (int) $offer['variant']['MaQuyCach'] : ''));
                    ?>
                    <article class="product-card catalog-product-card">
                        <a class="product-media" href="<?= e($detailUrl) ?>">
                            <?php if (!$result['inStock']): ?>
                                <span class="badge sold-out-badge">Hết hàng</span>
                            <?php elseif ($promo): ?>
                                <span class="badge">Giảm <?= e(rtrim(rtrim(number_format($result['discountPercent'], 1, '.', ''), '0'), '.')) ?>%</span>
                            <?php endif; ?>
                            <img src="<?= e(url(laptech_product_image($product))) ?>" alt="<?= e($product['TenSanPham']) ?>">
                        </a>
                        
                        <h3><a href="<?= e($detailUrl) ?>"><?= e($product['TenSanPham']) ?></a></h3>
                        <?php if ($offer && laptech_filter_kind($product) === 'laptop'): ?>
                            <?php
                            $v = $offer['variant'];
                            $specs = array_filter([$options['cpu'][$v['CPU'] ?? ''] ?? null, $options['ram'][$v['RAMGB'] ?? ''] ?? null, $options['storage'][$v['OCungGB'] ?? ''] ?? null]);
                            ?>
                            <?php if ($specs): ?><div class="catalog-specs"><?php foreach ($specs as $spec): ?><span><?= e($spec) ?></span><?php endforeach; ?></div><?php endif; ?>
                        <?php endif; ?>
                        <div class="price">
                            <?= $offer ? money($result['price']) : 'Liên hệ' ?>
                            <?php if ($promo): ?><br><small><s><?= money($offer['base']) ?></s> • <?= e($promo['TenKhuyenMai']) ?></small><?php endif; ?>
                        </div>
                        <div class="catalog-stock <?= $totalStock > 0 ? 'available' : 'unavailable' ?>"><?= $totalStock > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?></div>
                        <div class="card-actions"><a class="btn btn-outline" href="<?= e($detailUrl) ?>">Xem chi tiết</a></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>
<script src="<?= e(url('js/product-filter.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
