<?php

declare(strict_types=1);
require_once __DIR__ . '/category_menu.php';

/** Homepage opens Laptop; keyword searches without an explicit category remain global. */
function laptech_browse_input(array $input, string $q): array
{
    if (!isset($input['kind']) && empty($input['category']) && $q === '') {
        $hasFilters = false;
        foreach (['brand', 'need', 'price', 'cpu', 'ram', 'storage', 'accessory', 'accessory_brand', 'price_min', 'price_max', 'in_stock'] as $group) {
            if (!empty($input[$group])) $hasFilters = true;
        }
        $input['kind'] = $hasFilters ? 'all' : 'laptop';
    }
    return $input;
}

/** Always include kind so clearing a global search filter does not switch to Laptop. */
function laptech_browse_query(array $state, string $q): array
{
    return ['kind' => $state['kind']] + laptech_filter_query($state, $q);
}

function laptech_browse_reset(string $kind, string $q = ''): array
{
    return ['kind' => $kind] + ($q !== '' ? ['q' => $q] : []);
}

/** Quick links toggle a single value; a type can contain several category IDs. */
function laptech_browse_toggle(array $state, string $group, array $values, string $q, array $options = []): array
{
    $values = array_values(array_unique(array_map('strval', $values)));
    $selected = $state[$group];
    $on = $values && !array_diff($values, $selected);
    $state[$group] = $on ? array_values(array_diff($selected, $values)) : array_values(array_unique(array_merge($selected, $values)));
    if ($group === 'accessory' && $options) {
        // Start scoped browsing without retaining a hidden legacy global brand filter.
        $state['brand'] = [];
        $state = laptech_filter_prune_accessory_brands($state, $options);
    } elseif ($group === 'accessory_brand') {
        $state['brand'] = [];
    }
    return laptech_browse_query($state, $q);
}

/** Display one brand row per selected accessory type. */
function laptech_browse_accessory_rows(array $catalog, array $menuTypes, array $state, ?array $managedBrands = null): array
{
    $rows = [];
    foreach ($menuTypes as $label => $ids) {
        $activeIds = array_intersect(array_map('strval', $ids), $state['accessory']);
        if (!$activeIds) continue;
        $brands = [];
        if ($managedBrands !== null) {
            foreach ($managedBrands as $row) {
                if (!in_array((string) ($row['MaDanhMuc'] ?? ''), $activeIds, true)) continue;
                $brand = trim((string) ($row['TenThuongHieu'] ?? ''));
                $key = laptech_filter_brand_key($brand);
                $type = null;
                foreach ($ids as $categoryId) {
                    if ((string) $categoryId === (string) ($row['MaDanhMuc'] ?? '')) {
                        $type = match (laptech_search_normalize((string) ($row['TenDanhMuc'] ?? $label))) {
                            'chuot' => 'mouse', 'ban phim' => 'keyboard', 'tai nghe' => 'headset', default => null,
                        };
                        break;
                    }
                }
                if ($type !== null && $key !== '') $brands[$type . ':' . $key] = $brand;
            }
        } else {
            foreach ($catalog as $product) {
                if (!in_array((string) $product['MaDanhMuc'], $activeIds, true)) continue;
                $type = laptech_accessory_type($product);
                $brand = trim((string) ($product['ThuongHieu'] ?? ''));
                $key = laptech_filter_brand_key($brand);
                if ($type !== null && $key !== '') $brands[$type . ':' . $key] = $brand;
            }
        }
        natcasesort($brands);
        $rows[$label] = $brands;
    }
    return $rows;
}

/** Only display brands in the current tab. */
function laptech_browse_brands(array $catalog, string $kind, ?array $managedBrands = null): array
{
    $brands = [];
    if ($managedBrands !== null) {
        foreach ($managedBrands as $row) {
            $rowKind = (($row['NhomDanhMuc'] ?? '') === 'LAPTOP') ? 'laptop' : 'accessory';
            if ($kind !== 'all' && $rowKind !== $kind) continue;
            $label = trim((string) ($row['TenThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($label);
            if ($key !== '' && !isset($brands[$key])) $brands[$key] = $key === 'macbook' ? 'MacBook' : $label;
        }
    } else {
        foreach ($catalog as $product) {
            if ($kind !== 'all' && laptech_filter_kind($product) !== $kind) continue;
            $label = trim((string) ($product['ThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($label);
            if ($key !== '' && !isset($brands[$key])) $brands[$key] = $key === 'macbook' ? 'MacBook' : $label;
        }
    }
    natcasesort($brands);
    return $brands;
}

/** Keep tags for actual conditions, not for the current category tab or sort selector. */
function laptech_browse_tags(array $state, array $options, string $q, array $categoryMap): array
{
    $tags = [];
    foreach (laptech_filter_tags($state, $options, $q, $categoryMap) as $tag) {
        if (str_starts_with($tag['label'], 'Danh mục: ') || str_starts_with($tag['label'], 'Sắp xếp: ')) continue;
        $tag['query'] = ['kind' => $state['kind']] + $tag['query'];
        $tags[] = $tag;
    }
    return $tags;
}

/** Output canonical hidden GET parameters. Native forms still work without JS. */
function laptech_browse_hidden(array $query, array $exclude = []): void
{
    foreach ($query as $key => $values) {
        if (in_array($key, $exclude, true)) continue;
        foreach ((array) $values as $value) {
            $name = $key . (is_array($values) ? '[]' : '');
            echo '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '">';
        }
    }
}
