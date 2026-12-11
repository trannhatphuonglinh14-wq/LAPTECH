<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = $pageTitle ?? 'Quản trị LAPTECH';
$active = $active ?? '';
$flashes = pull_flashes();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-side">
            <a class="brand" href="<?= e(url('admin/index.php')) ?>">
                <span class="brand-mark">L</span>
                <span>LAPTECH</span>
            </a>

            <nav>
                <a
                    class="<?= $active === 'dashboard' ? 'active' : '' ?>"
                    href="<?= e(url('admin/index.php')) ?>"
                >
                    ▦ Tổng quan
                </a>

                <a
                    class="<?= $active === 'categories' ? 'active' : '' ?>"
                    href="<?= e(url('admin/categories.php')) ?>"
                >
                    ◫ Danh mục
                </a>

                <a
                    class="<?= $active === 'products' ? 'active' : '' ?>"
                    href="<?= e(url('admin/products.php')) ?>"
                >
                    ▣ Sản phẩm & quy cách
                </a>

                <a
                    class="<?= $active === 'promotions' ? 'active' : '' ?>"
                    href="<?= e(url('admin/promotions.php')) ?>"
                >
                    ◈ Khuyến mãi
                </a>

                <a
                    class="<?= $active === 'reviews' ? 'active' : '' ?>"
                    href="<?= e(url('admin/reviews.php')) ?>"
                >
                    ★ Duyệt đánh giá
                </a>

                <a
                    class="<?= $active === 'customers' ? 'active' : '' ?>"
                    href="<?= e(url('admin/customers.php')) ?>"
                >
                    ◉ Tài khoản khách
                </a>

                <a
                    class="<?= $active === 'orders' ? 'active' : '' ?>"
                    href="<?= e(url('admin/orders.php')) ?>"
                >
                    ▤ Đơn hàng
                </a>

                <a href="<?= e(url('index.php')) ?>">↗ Xem website</a>
                <a href="<?= e(url('auth/logout.php')) ?>">↪ Đăng xuất</a>
            </nav>
        </aside>

        <main class="admin-main">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert <?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>
