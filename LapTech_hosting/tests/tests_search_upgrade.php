<?php

declare(strict_types=1);

/** Regression checks for search + real catalogue filtering/sorting functions. */
require_once __DIR__ . '/../includes/catalog_browse.php';

error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$checks = 0;
function upgrade_same(mixed $expected, mixed $actual, string $name): void
{
    global $checks;
    if ($expected !== $actual) {
        throw new RuntimeException($name . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
    ++$checks;
    echo "PASS: $name\n";
}

function upgrade_ids(array $products): array
{
    return array_column($products, 'MaSanPham');
}

function upgrade_score(string $name, string $q): array
{
    $cache = [];
    $normalized = laptech_search_normalize($q);
    return laptech_search_score($name, $normalized, laptech_search_tokens($normalized), $cache);
}

upgrade_same('do hoa den led ban phim', laptech_search_normalize('ĐỒ HỌA ĐÈN LED BÀN PHÍM'), 'Uppercase Vietnamese and both D variants');
upgrade_same('chuot khong day', laptech_search_normalize("CHUO\u{0323}\u{0302}T KHO\u{0302}NG DA\u{0302}Y"), 'Decomposed Unicode');
upgrade_same(['d', 'do'], laptech_search_tokens(laptech_search_normalize('Đ d Đỏ DO')), 'Deduplicate case/accent variants');
foreach ([['phmi', 'phim'], ['dya', 'day'], ['abdc', 'abcd'], ['abca', 'abac'], ['baac', 'abac']] as [$q, $name]) {
    upgrade_same(['kind' => 'fuzzy', 'distance' => 2], laptech_search_token_match($q, $name), "Short adjacent swap: $q -> $name");
}
upgrade_same(null, laptech_search_token_match('abc', 'axz'), 'Reject unrelated two edits in a short word');
upgrade_same(null, laptech_search_token_match('ab', 'ba'), 'Reject fuzzy on very short tokens');
upgrade_same(null, laptech_search_token_match('g102', 'g120'), 'Do not transpose product codes');
upgrade_same(null, laptech_search_token_match('i5', 'i7'), 'Do not confuse CPUs');
upgrade_same(['kind' => 'fuzzy', 'distance' => 1], laptech_search_token_match('chuott', 'chuot'), 'One edit accepted');
upgrade_same(['kind' => 'fuzzy', 'distance' => 2], laptech_search_token_match('logitehc', 'logitech'), 'Two edits accepted');
upgrade_same(null, laptech_search_token_match('zzzzzz', 'laptop'), 'Unrelated words rejected');
upgrade_same(0, upgrade_score('ASUS Vivobook', 'book')['phrase'], 'Substring is not a whole phrase');
upgrade_same(1, upgrade_score('Chuột không dây Logitech', 'chuot khong day')['phrase'], 'Whole phrase bonus');
upgrade_same(3, upgrade_score('Chuột gaming Logitech không dây', 'CHUOT KHONG DYA')['matched'], 'Separated words and short typo together');
upgrade_same(2, upgrade_score('Bàn phím', 'BAN PHMI')['matched'], 'Short typo in Vietnamese product name');
upgrade_same(1, upgrade_score('Laptop', 'lap laptop laptop')['matched'], 'No double-counting name tokens');

$categories = [
    ['MaDanhMuc' => 1, 'TenDanhMuc' => 'Laptop', 'NhomDanhMuc' => 'LAPTOP'],
    ['MaDanhMuc' => 2, 'TenDanhMuc' => 'Chuột', 'NhomDanhMuc' => 'PHU_KIEN'],
    ['MaDanhMuc' => 3, 'TenDanhMuc' => 'Bàn phím', 'NhomDanhMuc' => 'PHU_KIEN'],
];
$products = [];
$variantsByProduct = [];
foreach ([
    [1, 2, 'Chuột Logitech', 'Logitech', 500, 200000, 8],
    [2, 3, 'Bàn phím không dây', 'AKKO', 100, 500000, 3],
    [3, 2, 'Chuột gaming Logitech không dây', 'Logitech', 1, 1200000, 0],
    [4, 2, 'Chuột Razer gaming không dây', 'Razer', 5, 800000, 5],
    [5, 1, 'Laptop ASUS', 'ASUS', 200, 17000000, 1],
] as [$id, $category, $name, $brand, $sold, $price, $stock]) {
    $products[] = $categories[$category - 1] + [
        'MaSanPham' => $id,
        'TenSanPham' => $name,
        'ThuongHieu' => $brand,
        'SoLuongDaBan' => (string) $sold,
        'NhuCau' => '',
        'HinhAnh' => null,
        'MoTa' => 'Original PDO row',
    ];
    $variantsByProduct[$id] = [[
        'MaQuyCach' => $id * 10,
        'GiaBan' => $price,
        'SoLuongTon' => $stock,
        'TrangThai' => 1,
    ]];
}
$promosByProduct = [
    1 => [['LoaiGiam' => 'PHAN_TRAM', 'GiaTriGiam' => 20]],
    3 => [['LoaiGiam' => 'PHAN_TRAM', 'GiaTriGiam' => 10]],
];
$options = laptech_filter_catalog_options($products, $categories);
$options['price_ceiling'] = laptech_filter_price_ceilings($products, $variantsByProduct, $promosByProduct);
$snapshot = $products;

/** Same search -> state -> filter/sort pipeline as index.php, without DB. */
function upgrade_pipeline(string $q, array $input = [], ?bool $preserve = null): array
{
    global $products, $variantsByProduct, $promosByProduct, $options, $categories;
    $q = laptech_search_clean_query($q);
    $filters = laptech_filter_state(laptech_browse_input($input, $q), $options, $categories);
    $candidates = laptech_search_rank_products($products, $q);
    return laptech_filter_products($candidates, $variantsByProduct, $promosByProduct, $filters, $preserve ?? ($q !== ''));
}

function upgrade_result_ids(array $results): array
{
    return upgrade_ids(array_column($results, 'product'));
}

$q = 'chuột không dây';
upgrade_same([4, 3, 2, 1], upgrade_ids(laptech_search_rank_products($products, $q)), 'Coverage first, popularity only breaks equal relevance');
upgrade_same([4, 3, 2, 1], upgrade_result_ids(upgrade_pipeline($q)), 'Default catalogue sort preserves search relevance');
upgrade_same([4, 3, 2, 1], upgrade_result_ids(upgrade_pipeline('CHUOT KHONG DAY')), 'Accent and case insensitive pipeline');
upgrade_same([4, 3, 2, 1], upgrade_result_ids(upgrade_pipeline('day chuot khong')), 'Unordered query words');
upgrade_same([4, 3, 2, 1], upgrade_result_ids(upgrade_pipeline('chout khong dya')), 'Multiple lightly misspelled tokens');
upgrade_same([1, 2, 4, 3], upgrade_result_ids(upgrade_pipeline($q, [], false)), 'Legacy sales-first ordering remains available');
upgrade_same([3, 1], upgrade_result_ids(upgrade_pipeline($q, ['kind' => 'accessory', 'brand' => ['logitech']])), 'Brand filter combines with relevance');
upgrade_same([3, 2, 1], upgrade_result_ids(upgrade_pipeline($q, ['kind' => 'accessory', 'accessory' => ['2', '3'], 'accessory_brand' => ['mouse:logitech']])), 'Scoped mouse brand does not remove keyboards');
upgrade_same([4, 2, 1], upgrade_result_ids(upgrade_pipeline($q, ['price_max' => '1000000'])), 'Custom price filter preserves relevance');
upgrade_same([4, 2, 1], upgrade_result_ids(upgrade_pipeline($q, ['in_stock' => '1'])), 'Stock filter preserves relevance');
upgrade_same([4, 3, 1], upgrade_result_ids(upgrade_pipeline($q, ['category' => '2'])), 'Category constraint remains active');
upgrade_same([], upgrade_result_ids(upgrade_pipeline($q, ['kind' => 'laptop'])), 'Search never bypasses selected category');
upgrade_same([1, 2, 4, 3], upgrade_result_ids(upgrade_pipeline($q, ['sort' => 'price_asc'])), 'Explicit ascending price overrides relevance');
upgrade_same([3, 4, 2, 1], upgrade_result_ids(upgrade_pipeline($q, ['sort' => 'price_desc'])), 'Explicit descending price overrides relevance');
upgrade_same([1, 3, 4, 2], upgrade_result_ids(upgrade_pipeline($q, ['sort' => 'hot'])), 'Explicit HOT sorting overrides relevance, equal discounts use relevance');
upgrade_same([1, 2, 4, 3], upgrade_result_ids(upgrade_pipeline('', ['kind' => 'accessory'])), 'No keyword: old popularity order');
upgrade_same([5], upgrade_result_ids(upgrade_pipeline('')), 'Homepage still opens laptop tab');
upgrade_same([], upgrade_result_ids(upgrade_pipeline('zzzzzz')), 'Unrelated search remains empty');
upgrade_same([], upgrade_result_ids(upgrade_pipeline('!!!')), 'Punctuation does not match all');
upgrade_same($snapshot, $products, 'Input rows remain unchanged');
$results = upgrade_pipeline($q);
foreach ($results as $row) {
    upgrade_same(['product', 'offer', 'stock', 'inStock', 'price', 'discountPercent', 'popularity', 'position'], array_keys($row), 'Result keys unchanged');
    $id = $row['product']['MaSanPham'];
    upgrade_same($snapshot[$id - 1], $row['product'], 'Original PDO-style fields and types preserved');
}

// Equal explicit prices should retain relevance instead of jumping to the popular result.
$variantsByProduct[1][0]['GiaBan'] = 1000000;
upgrade_same([2, 4, 1, 3], upgrade_result_ids(upgrade_pipeline($q, ['sort' => 'price_asc'])), 'Equal effective price breaks ties by relevance');

restore_error_handler();
echo "All $checks search upgrade checks passed.\n";
