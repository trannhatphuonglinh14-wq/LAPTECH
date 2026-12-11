<?php

declare(strict_types=1);
require_once __DIR__ . '/product_filter.php';

/** Customer navigation: laptop brands and the three supported accessory types. */
function laptech_category_menu_data(array $categories, array $products, ?array $managedBrands = null): array
{
    $active = [];
    $accessories = [];
    $allowed = ['chuot' => 'Chuột', 'ban phim' => 'Bàn phím', 'tai nghe' => 'Tai nghe'];
    foreach ($categories as $category) {
        if ((int) ($category['TrangThai'] ?? 1) !== 1) continue;
        $id = (int) $category['MaDanhMuc'];
        $active[$id] = laptech_filter_kind($category);
        $key = laptech_search_normalize((string) $category['TenDanhMuc']);
        if ($active[$id] === 'accessory' && isset($allowed[$key])) {
            $accessories[$key][] = $id;
        }
    }
    $brands = [];
    if ($managedBrands !== null) {
        foreach ($managedBrands as $row) {
            $categoryId = (int) ($row['MaDanhMuc'] ?? 0);
            if (($active[$categoryId] ?? '') !== 'laptop') continue;
            $name = trim((string) ($row['TenThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($name);
            if ($key !== '' && !isset($brands[$key])) {
                $brands[$key] = $key === 'macbook' ? 'MacBook' : $name;
            }
        }
    } else {
        foreach ($products as $product) {
            if ((int) ($product['TrangThai'] ?? 1) !== 1 ||
                ($active[(int) $product['MaDanhMuc']] ?? '') !== 'laptop') continue;
            $name = trim((string) ($product['ThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($name);
            if ($key !== '' && !isset($brands[$key])) {
                $brands[$key] = $key === 'macbook' ? 'MacBook' : $name;
            }
        }
    }
    natcasesort($brands);
    $types = [];
    foreach ($allowed as $key => $label) {
        if (isset($accessories[$key])) {
            $types[$label] = $accessories[$key];
        }
    }
    return ['brands' => $brands, 'accessories' => $types];
}

/** Menu selections are new browsing actions, independent of stale keyword/filter state. */
function laptech_category_menu_url(array $params): string
{
    return url('index.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) . '#san-pham');
}
