<?php

declare(strict_types=1);

/** Trim and collapse whitespace without changing the spelling/case of a new brand. */
function laptech_brand_clean_name(string $name): string
{
    if (preg_match('//u', $name) !== 1) return '';
    return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $name) ?? '');
}

/** Validate against the existing VARCHAR(100) column; no additional PHP extension needed. */
function laptech_brand_validate_name(mixed $input): string
{
    if (!is_string($input) || preg_match('//u', $input) !== 1) {
        throw new RuntimeException('Thương hiệu không hợp lệ.');
    }
    $name = laptech_brand_clean_name($input);
    if ($name === '' || preg_match('/[\p{L}\p{N}]/u', $name) !== 1) {
        throw new RuntimeException('Vui lòng nhập tên thương hiệu.');
    }
    if (preg_match_all('/./us', $name) > 100 || preg_match('/[\p{Cc}\p{Cf}]/u', $name)) {
        throw new RuntimeException('Thương hiệu tối đa 100 ký tự và không chứa ký tự điều khiển.');
    }
    return $name;
}

/** Exact name match after whitespace cleanup, ignoring case (not a fuzzy match). */
function laptech_brand_same_name(string $left, string $right): bool
{
    $left = laptech_brand_clean_name($left);
    $right = laptech_brand_clean_name($right);
    return $left !== '' && $right !== '' && preg_match('~\A' . preg_quote($left, '~') . '\z~iu', $right) === 1;
}

/** Prefer the spelling of the earliest existing product across all categories. */
function laptech_brand_canonical_name(string $name, array $existingNames): string
{
    foreach ($existingNames as $existing) {
        if (is_string($existing) && laptech_brand_same_name($existing, $name)) {
            return laptech_brand_clean_name($existing);
        }
    }
    return laptech_brand_clean_name($name);
}

/** Resolve on the server when saving; names not yet present are allowed. */
function laptech_brand_resolve_name(PDO $pdo, mixed $input): string
{
    $name = laptech_brand_validate_name($input);
    $stmt = $pdo->prepare('SELECT ThuongHieu FROM SAN_PHAM WHERE ThuongHieu IS NOT NULL ORDER BY MaSanPham');
    $stmt->execute();
    return laptech_brand_canonical_name($name, array_column($stmt->fetchAll(), 'ThuongHieu'));
}

/** Read product data once, including hidden products for canonical spelling. */
function laptech_brand_product_rows(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT sp.MaSanPham, sp.MaDanhMuc, sp.ThuongHieu, sp.TrangThai,
        dm.TenDanhMuc, dm.NhomDanhMuc, dm.TrangThai AS DanhMucTrangThai
        FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
        WHERE sp.ThuongHieu IS NOT NULL ORDER BY sp.MaSanPham');
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Group names by category, with consistent spelling across the site. */
function laptech_brand_group_products(array $products, bool $visibleOnly = false, ?int $categoryId = null): array
{
    usort($products, static fn(array $a, array $b): int => (int)$a['MaSanPham'] <=> (int)$b['MaSanPham']);
    $canonical = [];
    $groups = [];
    foreach ($products as $product) {
        $name = laptech_brand_clean_name((string)($product['ThuongHieu'] ?? ''));
        if ($name === '') continue;
        $name = laptech_brand_canonical_name($name, $canonical);
        if (!in_array($name, $canonical, true)) $canonical[] = $name;
        $id = (int)$product['MaDanhMuc'];
        $visible = (int)$product['TrangThai'] === 1;
        if ($categoryId !== null && $categoryId !== $id) continue;
        if ($visibleOnly && (!$visible || (int)$product['DanhMucTrangThai'] !== 1)) continue;
        if (!isset($groups[$id][$name])) {
            $groups[$id][$name] = ['MaDanhMuc' => $id, 'TenThuongHieu' => $name,
                'TenDanhMuc' => $product['TenDanhMuc'], 'NhomDanhMuc' => $product['NhomDanhMuc'],
                'SoSanPham' => 0, 'SoDangHienThi' => 0];
        }
        $groups[$id][$name]['SoSanPham']++;
        if ($visible) $groups[$id][$name]['SoDangHienThi']++;
    }
    $rows = [];
    ksort($groups);
    foreach ($groups as $brands) {
        uksort($brands, static fn($a, $b): int => strnatcasecmp((string)$a, (string)$b));
        foreach ($brands as $brand) $rows[] = $brand;
    }
    return $rows;
}

function laptech_brand_active_catalog(PDO $pdo): array
{
    return laptech_brand_group_products(laptech_brand_product_rows($pdo), true);
}

function laptech_product_brand_options(PDO $pdo, ?int $categoryId = null): array
{
    return laptech_brand_group_products(laptech_brand_product_rows($pdo), false, $categoryId);
}
