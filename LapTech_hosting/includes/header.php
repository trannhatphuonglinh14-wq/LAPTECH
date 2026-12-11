<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/category_menu.php';
require_once __DIR__ . '/brand_repository.php';

$pageTitle = $pageTitle ?? 'LAPTECH - Laptop & Phụ kiện';
$user = current_user();
$flashes = pull_flashes();
// Reuse the home-page catalogue when present; elsewhere fetch only the menu data.
$headerCategories = $activeCategories ?? [];
$headerProducts = $catalog ?? [];
$headerManagedBrands = $managedBrands ?? null;
if (!isset($activeCategories, $catalog)) {
    try {
        $headerCategories = db()->query(
            'SELECT MaDanhMuc, TenDanhMuc, NhomDanhMuc FROM DANH_MUC WHERE TrangThai = 1 ORDER BY MaDanhMuc'
        )->fetchAll();
        $headerProducts = db()->query(
            "SELECT DISTINCT sp.MaDanhMuc, sp.ThuongHieu FROM SAN_PHAM sp
             JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
             WHERE sp.TrangThai = 1 AND dm.TrangThai = 1 AND dm.NhomDanhMuc = 'LAPTOP'"
        )->fetchAll();
        $headerManagedBrands = laptech_brand_active_catalog(db());
    } catch (Throwable $exception) {
        $headerCategories = $headerProducts = [];
        $headerManagedBrands = null;
    }
}
$categoryMenu = laptech_category_menu_data($headerCategories, $headerProducts, $headerManagedBrands);
$currentQ = laptech_search_clean_query($_GET['q'] ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
    <script src="<?= e(url('js/category-menu.js')) ?>" defer></script>
</head>
<body>
    <div class="top-strip">
        Miễn phí tư vấn sản phẩm • Thanh toán COD • Demo Đồ án chuyên ngành
    </div>

    <header class="site-header">
        <div class="container header-main">
            <a class="brand" href="<?= e(url('index.php')) ?>">
                <span class="brand-mark">L</span>
                <span>LAPTECH</span>
            </a>

            <button id="category-trigger" class="category-trigger" type="button"
                aria-expanded="false" aria-controls="category-menu">
                <span aria-hidden="true">☰</span> Danh mục <span class="category-chevron" aria-hidden="true">⌄</span>
            </button>

            <nav id="category-menu" class="category-menu" aria-label="Danh mục sản phẩm" hidden>
                <div class="category-menu-groups" aria-label="Nhóm sản phẩm">
                    <button type="button" class="category-menu-group is-active" data-category-group="laptop"
                        aria-controls="category-laptop-panel" aria-expanded="true">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="12" rx="1.5"/><path d="M2 20h20M8 20l1-4m6 0 1 4"/></svg>
                        <span>Laptop</span><span class="category-arrow" aria-hidden="true">›</span>
                    </button>
                    <button type="button" class="category-menu-group" data-category-group="accessory"
                        aria-controls="category-accessory-panel" aria-expanded="false">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="3" width="10" height="18" rx="5"/><path d="M12 3v6m-5 1h10"/></svg>
                        <span>Phụ kiện</span><span class="category-arrow" aria-hidden="true">›</span>
                    </button>
                </div>
                <div class="category-menu-content">
                    <section id="category-laptop-panel" class="category-menu-panel" data-category-panel="laptop" aria-labelledby="category-laptop-heading">
                        <div class="category-menu-heading">
                            <h2 id="category-laptop-heading">Thương hiệu</h2>
                            <a class="category-view-all" href="<?= e(laptech_category_menu_url(['kind' => 'laptop'])) ?>">Xem tất cả laptop ›</a>
                        </div>
                        <div class="category-menu-options brand-options">
                            <?php foreach ($categoryMenu['brands'] as $key => $label): ?>
                                <a class="category-option" href="<?= e(laptech_category_menu_url(['kind' => 'laptop', 'brand' => [$key]])) ?>"><?= e($label) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$categoryMenu['brands']): ?><p class="category-menu-empty">Chưa có thương hiệu laptop. Bạn có thể xem tất cả laptop.</p><?php endif; ?>
                    </section>
                    <section id="category-accessory-panel" class="category-menu-panel" data-category-panel="accessory" aria-labelledby="category-accessory-heading" hidden>
                        <div class="category-menu-heading">
                            <h2 id="category-accessory-heading">Loại phụ kiện</h2>
                            <a class="category-view-all" href="<?= e(laptech_category_menu_url(['kind' => 'accessory'])) ?>">Xem tất cả phụ kiện ›</a>
                        </div>
                        <div class="category-menu-options accessory-options">
                            <?php foreach ($categoryMenu['accessories'] as $label => $ids): ?>
                                <a class="category-option" href="<?= e(laptech_category_menu_url(['kind' => 'accessory', 'accessory' => $ids])) ?>">
                                    <?= e($label) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$categoryMenu['accessories']): ?><p class="category-menu-empty">Chưa có loại phụ kiện đang hiển thị.</p><?php endif; ?>
                    </section>
                </div>
            </nav>

            <form class="search" method="get" action="<?= e(url('index.php#san-pham')) ?>">
                <input
                    type="search"
                    name="q"
                    maxlength="100"
                    value="<?= e($currentQ) ?>"
                    placeholder="Bạn cần tìm laptop, chuột, bàn phím...?"
                    aria-label="Tìm kiếm"
                >

                <button type="submit">Tìm</button>
            </form>

            <nav class="header-actions">
                <?php if ($user && is_admin()): ?>
                    <a href="<?= e(url('admin/index.php')) ?>" class="icon-link">
                        <span aria-hidden="true">👤</span>
                        <small>Quản trị</small>
                    </a>
                    <a href="<?= e(url('auth/logout.php')) ?>" class="icon-link">
                        <span aria-hidden="true">↪</span>
                        <small>Đăng xuất</small>
                    </a>
                <?php elseif ($user): ?>
                    <details class="account-dropdown">
                        <summary class="icon-link avatar-trigger" aria-label="Mở menu tài khoản">
                            <span class="avatar-circle" aria-hidden="true">👤</span>
                            <small>Tài khoản ▾</small>
                        </summary>
                        <div class="account-dropdown-menu">
                            <div class="account-dropdown-top">
                                <strong><?= e($user['name']) ?></strong>
                                <span><?= e($user['phone'] ?? '') ?></span>
                            </div>
                            <a href="<?= e(url('pages/account.php')) ?>">Thông tin tài khoản</a>
                            <a href="<?= e(url('pages/profile.php')) ?>">✎ Chỉnh sửa hồ sơ</a>
                            <a href="<?= e(url('pages/account.php#dia-chi')) ?>">Sổ địa chỉ</a>
                            <a href="<?= e(url('pages/account.php#don-hang')) ?>">Đơn hàng của tôi</a>
                            <a class="menu-logout" href="<?= e(url('auth/logout.php')) ?>">Đăng xuất</a>
                        </div>
                    </details>
                <?php else: ?>
                    <a href="<?= e(url('auth/login.php')) ?>" class="icon-link">
                        <span>👤</span>
                        <small>Đăng nhập</small>
                    </a>
                <?php endif; ?>

                <a href="<?= e(url('pages/cart.php')) ?>" class="icon-link cart-link">
                    <span>🛒</span>
                    <small>Giỏ hàng</small>
                    <b id="cart-count">0</b>
                </a>
            </nav>
        </div>
    </header>

    <?php foreach ($flashes as $flash): ?>
        <div class="container">
            <div class="alert <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        </div>
    <?php endforeach; ?>

    <main>
