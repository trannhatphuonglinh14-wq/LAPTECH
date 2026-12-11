<?php

declare(strict_types=1);

require_once __DIR__ . '/search.php';

/** The five default images belong to categories, not individual products. */
function laptech_default_product_image(array $category): string
{
    $name = laptech_search_normalize((string) ($category['TenDanhMuc'] ?? ''));
    $group = strtoupper(trim((string) ($category['NhomDanhMuc'] ?? '')));
    $file = match (true) {
        $group === 'LAPTOP', str_contains($name, 'laptop') => 'laptop',
        str_contains($name, 'chuot') => 'mouse',
        str_contains($name, 'ban phim') => 'keyboard',
        str_contains($name, 'tai nghe') => 'headset',
        default => 'hub',
    };
    return 'images/default/' . $file . '.svg';
}

/** Recognize legacy placeholders and the new category defaults. */
function laptech_is_default_product_image(string $path): bool
{
    return preg_match('~^images/(?:default/)?(?:laptop|mouse|keyboard|headset|hub)\.(?:svg|jpg|jpeg|png|webp)$~iD', trim(str_replace('\\', '/', $path))) === 1;
}

/** Resolve a local product photo safely. Broken or absent images use the correct default. */
function laptech_product_image(array $product): string
{
    $path = trim(str_replace('\\', '/', (string) ($product['HinhAnh'] ?? '')));
    $fallback = laptech_default_product_image($product);
    if ($path === '' || laptech_is_default_product_image($path)) {
        return $fallback;
    }
    if (!str_starts_with($path, 'images/') || preg_match('~(?:^|/)\.\.(?:/|$)|[\x00-\x1f?#]~', $path)
        || !preg_match('~\.(?:jpg|jpeg|png|webp|gif|svg)$~iD', $path)) {
        return $fallback;
    }
    $base = realpath(dirname(__DIR__) . '/images');
    $file = realpath(dirname(__DIR__) . '/' . $path);
    if ($base === false || $file === false || !is_file($file)) {
        return $fallback;
    }
    $prefix = rtrim(str_replace('\\', '/', $base), '/') . '/';
    $resolved = str_replace('\\', '/', $file);
    if (DIRECTORY_SEPARATOR === '\\') {
        $prefix = strtolower($prefix);
        $resolved = strtolower($resolved);
    }
    return str_starts_with($resolved, $prefix) ? $path : $fallback;
}
