<?php

declare(strict_types=1);

require_once __DIR__ . '/search.php';
require_once __DIR__ . '/functions.php';

/** Stable filter keys, independent of translated labels. Capacities are in GB. */
function laptech_filter_options(): array
{
    return [
        'kind' => ['all' => 'Tất cả', 'laptop' => 'Laptop', 'accessory' => 'Phụ kiện'],
        'price' => ['under15' => 'Dưới 15 triệu', '15to20' => '15 – dưới 20 triệu', '20to25' => '20 – 25 triệu', 'over25' => 'Trên 25 triệu'],
        'need' => ['office' => 'Văn phòng', 'gaming' => 'Gaming', 'portable' => 'Mỏng nhẹ', 'graphics' => 'Đồ họa'],
        'cpu' => ['core_i3' => 'Core i3', 'core_i5' => 'Core i5', 'core_i7' => 'Core i7', 'core_i9' => 'Core i9', 'core_ultra_5' => 'Core Ultra 5', 'core_ultra_7' => 'Core Ultra 7', 'core_ultra_9' => 'Core Ultra 9', 'ryzen_3' => 'Ryzen 3', 'ryzen_5' => 'Ryzen 5', 'ryzen_7' => 'Ryzen 7', 'ryzen_9' => 'Ryzen 9', 'apple_m1' => 'Apple M1', 'apple_m2' => 'Apple M2', 'apple_m3' => 'Apple M3', 'apple_m4' => 'Apple M4', 'apple_m5' => 'Apple M5', 'other' => 'Khác'],
        'ram' => [4 => '4GB', 8 => '8GB', 16 => '16GB', 24 => '24GB', 32 => '32GB', 48 => '48GB', 64 => '64GB', 96 => '96GB', 128 => '128GB'],
        'storage' => [128 => '128GB', 256 => '256GB', 512 => '512GB', 1024 => '1TB', 2048 => '2TB', 4096 => '4TB'],
        'sort' => ['popular' => 'Phổ biến', 'hot' => 'Khuyến mãi HOT', 'price_asc' => 'Giá Thấp - Cao', 'price_desc' => 'Giá Cao - Thấp'],
    ];
}

/** MacBook is the label requested by the UI; Apple is accepted as its alias. */
function laptech_filter_brand_key(string $brand): string
{
    $key = laptech_search_normalize($brand);
    return in_array($key, ['apple', 'macbook', 'apple macbook'], true) ? 'macbook' : $key;
}

function laptech_filter_kind(array $category): string
{
    return ($category['NhomDanhMuc'] ?? '') === 'LAPTOP' ? 'laptop' : 'accessory';
}

/** The three supported accessory types; legacy miscellaneous products stay browsable. */
function laptech_accessory_type(array $category): ?string
{
    if (laptech_filter_kind($category) !== 'accessory') return null;
    return match (laptech_search_normalize((string) ($category['TenDanhMuc'] ?? ''))) {
        'chuot' => 'mouse', 'ban phim' => 'keyboard', 'tai nghe' => 'headset', default => null,
    };
}

/** Whole VND; accept plain digits or Vietnamese thousands separators, reject malformed GET. */
function laptech_filter_price_input(mixed $value): ?int
{
    if (!is_string($value) && !is_int($value)) return null;
    $value = trim((string) $value);
    if (!preg_match('/^(?:[0-9]{1,13}|[0-9]{1,3}(?:\.[0-9]{3}){1,4})$/D', $value)) return null;
    $digits = str_replace('.', '', $value);
    if (strlen($digits) > 13) return null;
    return (int) $digits;
}

/** Remove brand choices belonging to accessory types that are no longer selected. */
function laptech_filter_prune_accessory_brands(array $state, array $options): array
{
    $types = [];
    if ($state['kind'] === 'accessory') {
        foreach ($state['accessory'] as $id) {
            if (isset($options['accessory_type_by_id'][$id])) $types[] = $options['accessory_type_by_id'][$id];
        }
    }
    $state['accessory_brand'] = array_values(array_filter($state['accessory_brand'] ?? [],
        static fn ($value) => in_array(explode(':', $value, 2)[0], $types, true)));
    return $state;
}

/** Price slider ceiling for the whole tab, not only the currently filtered results. */
function laptech_filter_price_ceilings(array $products, array $variants, array $promos): array
{
    $ceilings = ['all' => 0, 'laptop' => 0, 'accessory' => 0];
    foreach ($products as $product) {
        $id = (int) $product['MaSanPham'];
        $kind = laptech_filter_kind($product);
        foreach ($variants[$id] ?? [] as $variant) {
            if ((int) ($variant['TrangThai'] ?? 1) !== 1) continue;
            $price = (int) round(laptech_filter_variant_price($variant, $promos[$id] ?? [])['price']);
            $ceilings[$kind] = max($ceilings[$kind], $price);
            $ceilings['all'] = max($ceilings['all'], $price);
        }
    }
    return $ceilings;
}

/** Reject nested arrays and unknown keys. Empty selection means no restriction. */
function laptech_filter_selection(mixed $raw, array $options): array
{
    if (!is_array($raw)) {
        $raw = is_string($raw) || is_int($raw) ? [$raw] : [];
    }
    $selected = [];
    foreach ($raw as $value) {
        if ((!is_string($value) && !is_int($value)) || !array_key_exists((string) $value, $options)) {
            continue;
        }
        $selected[(string) $value] = (string) $value;
    }
    return array_values($selected);
}

/** Build allowed values from the live catalogue and product-derived brand list. */
function laptech_filter_catalog_options(array $products, array $categories, ?array $managedBrands = null): array
{
    $options = laptech_filter_options();
    $options['brand'] = [];
    $options['accessory'] = [];
    $options['accessory_brand'] = [];
    $options['accessory_type_by_id'] = [];
    $categoryById = [];
    $typeLabels = ['mouse' => 'Chuột', 'keyboard' => 'Bàn phím', 'headset' => 'Tai nghe'];
    foreach ($categories as $category) {
        $categoryById[(int) $category['MaDanhMuc']] = $category;
        $type = laptech_accessory_type($category);
        if ($type !== null) $options['accessory_type_by_id'][(int) $category['MaDanhMuc']] = $type;
    }

    // The optional brand list is derived from visible products; direct product rows are the fallback.
    if ($managedBrands !== null) {
        foreach ($managedBrands as $row) {
            $categoryId = (int) ($row['MaDanhMuc'] ?? 0);
            if (!isset($categoryById[$categoryId])) continue;
            $brand = trim((string) ($row['TenThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($brand);
            if ($key === '') continue;
            $options['brand'][$key] = $key === 'macbook' ? 'MacBook' : $brand;
            $type = $options['accessory_type_by_id'][$categoryId] ?? null;
            if ($type !== null) $options['accessory_brand'][$type . ':' . $key] = $typeLabels[$type] . ': ' . $brand;
        }
    } else {
        foreach ($products as $product) {
            $brand = trim((string) ($product['ThuongHieu'] ?? ''));
            $key = laptech_filter_brand_key($brand);
            if ($key !== '') {
                $options['brand'][$key] = $key === 'macbook' ? 'MacBook' : $brand;
                $type = $options['accessory_type_by_id'][(int) $product['MaDanhMuc']] ?? null;
                if ($type !== null) $options['accessory_brand'][$type . ':' . $key] = $typeLabels[$type] . ': ' . $brand;
            }
        }
    }
    natcasesort($options['brand']);
    foreach ($categories as $category) {
        if (laptech_filter_kind($category) === 'accessory') {
            $options['accessory'][(int) $category['MaDanhMuc']] = $category['TenDanhMuc'];
        }
    }
    return $options;
}

/** GET is the source of truth. Reset incompatible groups even if JS is disabled. */
function laptech_filter_state(array $input, array $options, array $categories): array
{
    $kind = $input['kind'] ?? 'all';
    $sort = $input['sort'] ?? 'popular';
    $state = [
        'kind' => is_string($kind) && isset($options['kind'][$kind]) ? $kind : 'all',
        'sort' => is_string($sort) && isset($options['sort'][$sort]) ? $sort : 'popular',
        'in_stock' => ($input['in_stock'] ?? null) === '1' || ($input['in_stock'] ?? null) === 1,
        'category' => 0,
    ];
    foreach (['price', 'brand', 'need', 'cpu', 'ram', 'storage', 'accessory', 'accessory_brand'] as $group) {
        $state[$group] = laptech_filter_selection($input[$group] ?? [], $options[$group]);
    }
    // Backwards compatibility with existing header links: ?category=2.
    // Explicit kind takes precedence over legacy category (e.g. user changes category).
    if (!array_key_exists('kind', $input)) {
        $categoryId = laptech_search_category_id($input['category'] ?? '0');
        foreach ($categories as $category) {
            if ((int) $category['MaDanhMuc'] !== $categoryId) {
                continue;
            }
            $state['kind'] = laptech_filter_kind($category);
            if ($state['kind'] === 'accessory') {
                $state['accessory'] = [(string) $categoryId];
            } else {
                // Preserve exact legacy category even if there are multiple laptop subcategories.
                $state['category'] = $categoryId;
            }
            break;
        }
    } elseif ($state['kind'] === 'laptop') {
        $categoryId = laptech_search_category_id($input['category'] ?? '0');
        foreach ($categories as $category) {
            if ((int) $category['MaDanhMuc'] === $categoryId && laptech_filter_kind($category) === 'laptop') {
                $state['category'] = $categoryId;
            }
        }
    }
    if ($state['kind'] === 'accessory') {
        foreach (['need', 'cpu', 'ram', 'storage'] as $group) {
            $state[$group] = [];
        }
    } else {
        $state['accessory'] = [];
    }
    $min = laptech_filter_price_input($input['price_min'] ?? null);
    $max = laptech_filter_price_input($input['price_max'] ?? null);
    if ($min !== null && $max !== null && $min > $max) [$min, $max] = [$max, $min];
    // Full slider extent is equivalent to no range restriction.
    $ceiling = isset($options['price_ceiling'][$state['kind']]) ? max(1, (int) $options['price_ceiling'][$state['kind']]) : null;
    $state['price_min'] = $min === 0 ? null : $min;
    $state['price_max'] = $max !== null && $max === $ceiling && $max > 0 ? null : $max;
    // Explicit custom bounds replace old named price ranges, including a full-range reset.
    if ($min !== null || $max !== null) $state['price'] = [];
    return laptech_filter_prune_accessory_brands($state, $options);
}

function laptech_filter_matches_custom_price(float $price, ?int $min, ?int $max): bool
{
    // Match the whole-dong price shown by money(). Both endpoints are inclusive.
    $shownPrice = (int) round($price);
    return ($min === null || $shownPrice >= $min) && ($max === null || $shownPrice <= $max);
}

function laptech_filter_matches_price(float $price, array $selected): bool
{
    if (!$selected) {
        return true;
    }
    foreach ($selected as $range) {
        $matches = match ($range) {
            'under15' => $price < 15000000,
            '15to20' => $price >= 15000000 && $price < 20000000,
            '20to25' => $price >= 20000000 && $price <= 25000000,
            'over25' => $price > 25000000,
            default => false,
        };
        if ($matches) {
            return true;
        }
    }
    return false;
}

/** Same discount rule as checkout, with promotions preloaded in one query. */
function laptech_filter_variant_price(array $variant, array $promotions): array
{
    $base = (float) $variant['GiaBan'];
    $best = null;
    $discount = 0.0;
    foreach ($promotions as $promo) {
        $amount = promotion_discount_amount($promo['LoaiGiam'], (float) $promo['GiaTriGiam'], $base);
        if ($amount > $discount) {
            $discount = $amount;
            $best = $promo;
            $best['SoTienGiam'] = $amount;
            $best['GiaSauGiam'] = round($base - $amount, 2);
        }
    }
    return [
        'variant' => $variant,
        'base' => $base,
        'price' => round($base - $discount, 2),
        'discountPercent' => $base > 0 ? $discount * 100 / $base : 0.0,
        'promo' => $best,
    ];
}

/**
 * Pure core: all groups AND, values inside a group OR.
 * Every variant-level criterion must match ONE SAME variant (never cross-variant).
 * Products/variants/promotions have already been checked for visibility/eligibility
 * by the catalogue repository; no database or session changes occur here.
 * When the input is already ranked by keyword, the optional flag preserves
 * its relevance order for the default sort; explicit price/HOT sorts still win.
 * Existing four-argument callers and the returned row structure are unchanged.
 */
function laptech_filter_products(array $products, array $variantsByProduct, array $promosByProduct, array $state, bool $prioritizeSearchRelevance = false): array
{
    $results = [];
    $specGroups = ['cpu' => 'CPU', 'ram' => 'RAMGB', 'storage' => 'OCungGB'];
    $requiresLaptop = (bool) ($state['need'] || $state['cpu'] || $state['ram'] || $state['storage']);
    $priceMin = $state['price_min'] ?? null;
    $priceMax = $state['price_max'] ?? null;
    $scopedBrands = [];
    foreach ($state['accessory_brand'] ?? [] as $token) {
        [$type, $brand] = explode(':', $token, 2);
        $scopedBrands[$type][] = $brand;
    }
    $requiresVariant = (bool) ($priceMin !== null || $priceMax !== null || $state['price'] || $state['in_stock'] || $state['cpu'] || $state['ram'] || $state['storage']);
    foreach (array_values($products) as $position => $product) {
        $id = (int) $product['MaSanPham'];
        $kind = laptech_filter_kind($product);
        if ($state['kind'] !== 'all' && $state['kind'] !== $kind) continue;
        if ($state['category'] && $state['category'] !== (int) $product['MaDanhMuc']) continue;
        if ($requiresLaptop && $kind !== 'laptop') continue;
        if ($state['accessory'] && !in_array((string) $product['MaDanhMuc'], $state['accessory'], true)) continue;
        if ($state['brand'] && !in_array(laptech_filter_brand_key((string) ($product['ThuongHieu'] ?? '')), $state['brand'], true)) continue;
        $type = laptech_accessory_type($product);
        if ($type !== null && isset($scopedBrands[$type]) &&
            !in_array(laptech_filter_brand_key((string) ($product['ThuongHieu'] ?? '')), $scopedBrands[$type], true)) continue;
        $needs = explode(',', (string) ($product['NhuCau'] ?? ''));
        if ($state['need'] && !array_intersect($state['need'], $needs)) continue;

        $best = null;
        $stock = 0;
        foreach ($variantsByProduct[$id] ?? [] as $variant) {
            if ((int) ($variant['TrangThai'] ?? 1) !== 1) continue;
            $inStock = (int) $variant['SoLuongTon'] > 0;
            if ($state['in_stock'] && $inStock !== true) continue;
            foreach ($specGroups as $group => $column) {
                if ($state[$group] && !in_array((string) ($variant[$column] ?? ''), $state[$group], true)) {
                    continue 2;
                }
            }
            $offer = laptech_filter_variant_price($variant, $promosByProduct[$id] ?? []);
            if (!laptech_filter_matches_price($offer['price'], $state['price']) ||
                !laptech_filter_matches_custom_price($offer['price'], $priceMin, $priceMax)) continue;
            $stock += max(0, (int) $variant['SoLuongTon']);
            // Representative: cheapest matching variant, same price shown and sorted.
            if ($best === null || $offer['price'] < $best['price'] ||
                ($offer['price'] === $best['price'] && (int) $variant['MaQuyCach'] < (int) $best['variant']['MaQuyCach'])) {
                $best = $offer;
            }
        }
        if ($requiresVariant && $best === null) continue;
        $results[] = [
            'product' => $product,
            'offer' => $best,
            'stock' => $stock,
            'inStock' => $stock > 0,
            'price' => $best['price'] ?? null,
            'discountPercent' => $best['discountPercent'] ?? 0.0,
            'popularity' => (int) ($product['SoLuongDaBan'] ?? 0),
            'position' => $position,
        ];
    }

    $sort = $state['sort'];
    usort($results, static function (array $a, array $b) use ($sort, $prioritizeSearchRelevance): int {
        if ($sort === 'price_asc' || $sort === 'price_desc') {
            // Missing prices always last, in either direction.
            if (($a['price'] === null) !== ($b['price'] === null)) return $a['price'] === null ? 1 : -1;
            $cmp = $sort === 'price_asc' ? $a['price'] <=> $b['price'] : $b['price'] <=> $a['price'];
        } elseif ($sort === 'hot') {
            $cmp = $b['discountPercent'] <=> $a['discountPercent'];
        } elseif ($prioritizeSearchRelevance) {
            // Search ranking already compares matched words, exactness, distance,
            // phrase and popularity. Do not overwrite it with sales quantity.
            return $a['position'] <=> $b['position'];
        } else {
            $cmp = $b['popularity'] <=> $a['popularity'];
        }
        if ($cmp !== 0) return $cmp;
        // Equal price/HOT: relevance when searching; otherwise popularity.
        if ($prioritizeSearchRelevance) return $a['position'] <=> $b['position'];
        return ($b['popularity'] <=> $a['popularity']) ?: ($a['position'] <=> $b['position']);
    });
    return $results;
}

/** Canonical URL parameters and removable tags. */
function laptech_filter_query(array $state, string $q): array
{
    $query = $q !== '' ? ['q' => $q] : [];
    if ($state['kind'] !== 'all') $query['kind'] = $state['kind'];
    if ($state['category']) $query['category'] = $state['category'];
    if ($state['sort'] !== 'popular') $query['sort'] = $state['sort'];
    if ($state['in_stock']) $query['in_stock'] = '1';
    foreach (['price', 'brand', 'need', 'cpu', 'ram', 'storage', 'accessory', 'accessory_brand'] as $key) {
        if (!empty($state[$key])) $query[$key] = $state[$key];
    }
    foreach (['price_min', 'price_max'] as $key) {
        if (($state[$key] ?? null) !== null) $query[$key] = $state[$key];
    }
    return $query;
}

function laptech_filter_tags(array $state, array $options, string $q, array $categoryMap = []): array
{
    $tags = [];
    $labels = ['kind' => 'Danh mục', 'category' => 'Danh mục chi tiết', 'in_stock' => 'Trạng thái', 'price' => 'Giá', 'brand' => 'Hãng', 'need' => 'Nhu cầu', 'cpu' => 'CPU', 'ram' => 'RAM', 'storage' => 'Ổ cứng', 'accessory' => 'Loại phụ kiện', 'accessory_brand' => 'Hãng', 'sort' => 'Sắp xếp'];
    $query = laptech_filter_query($state, $q);
    foreach ($labels as $group => $label) {
        if (!isset($query[$group])) continue;
        $values = is_array($query[$group]) ? $query[$group] : [$query[$group]];
        foreach ($values as $value) {
            $next = $state;
            if ($group === 'kind') {
                $next['kind'] = 'all';
                $next['category'] = 0;
                $next['accessory'] = [];
            } elseif ($group === 'category') {
                $next['category'] = 0;
            } elseif ($group === 'in_stock') {
                $next[$group] = false;
            } elseif ($group === 'sort') {
                $next[$group] = 'popular';
            } else {
                $next[$group] = array_values(array_diff($next[$group], [$value]));
            }
            $next = laptech_filter_prune_accessory_brands($next, $options);
            $display = match ($group) {
                'in_stock' => 'Sẵn hàng',
                'category' => $categoryMap[$value] ?? (string) $value,
                default => $options[$group][$value] ?? (string) $value,
            };
            $tags[] = ['label' => $label . ': ' . $display, 'query' => laptech_filter_query($next, $q)];
        }
    }
    if (isset($query['price_min']) || isset($query['price_max'])) {
        $min = $state['price_min']; $max = $state['price_max'];
        $display = $min === null ? 'Đến ' . money($max) : ($max === null ? 'Từ ' . money($min) : money($min) . ' – ' . money($max));
        $next = $state;
        $next['price_min'] = $next['price_max'] = null;
        $tags[] = ['label' => 'Giá: ' . $display, 'query' => laptech_filter_query($next, $q)];
    }
    return $tags;
}

/** Admin input helpers: unknown values are rejected, empty means not yet recorded. */
function laptech_filter_admin_specs(array $input, array &$errors): array
{
    $options = laptech_filter_options();
    $spec = [];
    foreach (['cpu' => 'CPU', 'ram' => 'RAMGB', 'storage' => 'OCungGB'] as $key => $column) {
        $value = $input[$key] ?? '';
        if ($value === '') {
            $spec[$column] = null;
        } elseif (is_string($value) && isset($options[$key][$value])) {
            $spec[$column] = $key === 'cpu' ? $value : (int) $value;
        } else {
            $errors[] = 'Thông số ' . $column . ' không hợp lệ.';
            $spec[$column] = null;
        }
    }
    return $spec;
}
