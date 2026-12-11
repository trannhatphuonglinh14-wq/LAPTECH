<?php

declare(strict_types=1);

/**
 * Bộ kiểm thử độc lập cho tìm kiếm LAPTECH.
 * Chạy từ thư mục dự án:
 *   php tests/tests_search.php
 *   php -n tests/tests_search.php
 * Không kết nối hoặc thay đổi cơ sở dữ liệu; không cần Composer.
 */

require_once __DIR__ . '/../includes/search.php';

error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$searchTestCases = [];
$searchTestAssertions = 0;

function search_test_case(string $name, callable $test): void
{
    global $searchTestCases;
    $searchTestCases[$name] = $test;
}

function search_test_same(mixed $expected, mixed $actual, string $message = ''): void
{
    global $searchTestAssertions;
    $searchTestAssertions++;
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message . "\nExpected: " . var_export($expected, true)
            . "\nActual:   " . var_export($actual, true)
        );
    }
}

function search_test_true(bool $condition, string $message): void
{
    search_test_same(true, $condition, $message);
}

/** Bản ghi có đúng kiểu dữ liệu mà PDO cũ có thể trả về, kèm giá trị null. */
function search_test_product(int $id, string $name, string $category = 'Chuột', int $categoryId = 2): array
{
    return [
        'MaSanPham' => (string) $id,
        'MaDanhMuc' => (string) $categoryId,
        'TenSanPham' => $name,
        'HinhAnh' => null,
        'MoTa' => 'Giữ nguyên mô tả và kiểu dữ liệu ' . $id,
        'TrangThai' => '1',
        'TenDanhMuc' => $category,
    ];
}

function search_test_ids(array $products): array
{
    return array_map(static fn (array $product): int => (int) $product['MaSanPham'], $products);
}

function search_test_score(string $name, string $query): array
{
    $normalized = laptech_search_normalize($query);
    $cache = [];
    return laptech_search_score($name, $normalized, laptech_search_tokens($normalized), $cache);
}

/** Oracle vét cạn độc lập: mỗi hàng được bỏ qua hoặc ghép với một cột chưa dùng. */
function search_test_assignment_oracle(array $weights, int $columnCount, int $row = 0, array $used = []): int
{
    if ($row === count($weights)) {
        return 0;
    }

    $best = search_test_assignment_oracle($weights, $columnCount, $row + 1, $used);
    for ($column = 0; $column < $columnCount; $column++) {
        if (isset($used[$column])) {
            continue;
        }
        $nextUsed = $used;
        $nextUsed[$column] = true;
        $candidate = ($weights[$row][$column] ?? 0)
            + search_test_assignment_oracle($weights, $columnCount, $row + 1, $nextUsed);
        $best = max($best, $candidate);
    }

    return $best;
}

search_test_case('Vietnamese accents and uppercase including Đ', static function (): void {
    search_test_same('den led ban phim do', laptech_search_normalize('ĐÈN LED BÀN PHÍM ĐỎ'));
    search_test_same('chuot khong day', laptech_search_normalize('Chuột Không Dây'));
    search_test_same('d d d d', laptech_search_normalize('đ Đ d D'));
});

search_test_case('Every Vietnamese precomposed vowel family', static function (): void {
    $families = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ',
        'e' => 'èéẹẻẽêềếệểễÈÉẸẺẼÊỀẾỆỂỄ',
        'i' => 'ìíịỉĩÌÍỊỈĨ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ',
        'u' => 'ùúụủũưừứựửữÙÚỤỦŨƯỪỨỰỬỮ',
        'y' => 'ỳýỵỷỹỲÝỴỶỸ',
    ];
    foreach ($families as $expected => $characters) {
        foreach (preg_split('//u', $characters, -1, PREG_SPLIT_NO_EMPTY) as $character) {
            search_test_same($expected, laptech_search_normalize($character), 'Vowel ' . $character);
        }
    }
});

search_test_case('NFD combining marks normalize like NFC', static function (): void {
    $decomposed = "CHUO\u{0323}\u{0302}T KHO\u{0302}NG DA\u{0302}Y ĐO\u{0309}";
    search_test_same('chuot khong day do', laptech_search_normalize($decomposed));
    search_test_same(laptech_search_normalize('ChUộT'), laptech_search_normalize("ChUo\u{0302}\u{0323}T"));
});

search_test_case('Whitespace and punctuation form token boundaries', static function (): void {
    search_test_same('chuot khong day usb c', laptech_search_normalize("  Chuột\tKHÔNG\nDÂY -- USB_C  "));
    search_test_same('chuot khong day', laptech_search_normalize("chuột\u{00A0}không\u{3000}dây"));
});

search_test_case('Query tokens are distinct after normalization', static function (): void {
    search_test_same(['chuot', 'day'], laptech_search_tokens(laptech_search_normalize('CHUỘT chuot CHUỘT dây')));
    search_test_same([], laptech_search_tokens(''));
});

search_test_case('Clean query retains display accents and case', static function (): void {
    search_test_same('ĐÈN Bàn Phím', laptech_search_clean_query(" \tĐÈN\n Bàn\u{00A0}Phím \n"));
});

search_test_case('Clean query rejects non-string and malformed UTF-8', static function (): void {
    foreach ([null, [], ['chuot'], 12, true, false, new stdClass(), "bad\xFFtext", "\xC3"] as $input) {
        search_test_same('', laptech_search_clean_query($input));
    }
});

search_test_case('Control characters become spaces', static function (): void {
    search_test_same('chuột không dây', laptech_search_clean_query("chuột\0không\x01dây\x7F"));
});

search_test_case('Query limit is 100 visible graphemes', static function (): void {
    search_test_same(str_repeat('Đ', 100), laptech_search_clean_query(str_repeat('Đ', 101)));
    $letter = "a\u{0302}\u{0323}";
    search_test_same(str_repeat($letter, 100), laptech_search_clean_query(str_repeat($letter, 101)));
    $emoji = "\u{1F469}\u{200D}\u{1F4BB}";
    search_test_same(str_repeat($emoji, 100), laptech_search_clean_query(str_repeat($emoji, 101)));
});

search_test_case('Clean whitespace-only query is empty', static function (): void {
    search_test_same('', laptech_search_clean_query(" \n\t\u{00A0}\u{3000}"));
});

search_test_case('Valid category values preserve integer meanings', static function (): void {
    foreach ([0 => 0, 1 => 1, 42 => 42] as $input => $expected) {
        search_test_same($expected, laptech_search_category_id($input));
    }
    search_test_same(0, laptech_search_category_id(''));
    search_test_same(0, laptech_search_category_id(' 000 '));
    search_test_same(12, laptech_search_category_id('0012'));
    search_test_same(PHP_INT_MAX, laptech_search_category_id((string) PHP_INT_MAX));
});

search_test_case('Invalid categories do not become all categories', static function (): void {
    foreach ([-1, '-1', '+1', '1.0', '1e2', 'abc', '1x', '1 OR 1=1', [], null, true, false, 1.5, str_repeat('9', 40)] as $input) {
        search_test_same(-1, laptech_search_category_id($input));
    }
});

search_test_case('Exact whole token beats partial matching mode', static function (): void {
    search_test_same(['kind' => 'exact', 'distance' => 0], laptech_search_token_match('chuot', 'chuot'));
    search_test_same(['kind' => 'partial', 'distance' => 0], laptech_search_token_match('book', 'vivobook'));
});

search_test_case('One inserted deleted or replaced character is accepted', static function (): void {
    foreach ([['chuott', 'chuot'], ['cuot', 'chuot'], ['chuot', 'chuon']] as [$query, $name]) {
        search_test_same(['kind' => 'fuzzy', 'distance' => 1], laptech_search_token_match($query, $name));
    }
});

search_test_case('Two edits and swapped adjacent characters are accepted', static function (): void {
    search_test_same(['kind' => 'fuzzy', 'distance' => 2], laptech_search_token_match('chout', 'chuot'));
    search_test_same(['kind' => 'fuzzy', 'distance' => 2], laptech_search_token_match('logitehc', 'logitech'));
    search_test_same(['kind' => 'fuzzy', 'distance' => 2], laptech_search_token_match('lxptxp', 'laptop'));
});

search_test_case('Excessive spelling differences are rejected', static function (): void {
    search_test_same(null, laptech_search_token_match('lxxxxp', 'laptop'));
    search_test_same(null, laptech_search_token_match('chuot', 'keyboard'));
    search_test_same(null, laptech_search_token_match('abc', 'axz'));
});

search_test_case('Short tokens have no fuzzy matching', static function (): void {
    search_test_same(null, laptech_search_token_match('a', 'b'));
    search_test_same(null, laptech_search_token_match('hp', 'hq'));
    search_test_same(null, laptech_search_token_match('ram', 'ra'));
    search_test_same(['kind' => 'partial', 'distance' => 0], laptech_search_token_match('hp', 'hpro'));
});

search_test_case('Digit-bearing models are not fuzzy matched', static function (): void {
    search_test_same(null, laptech_search_token_match('i5', 'i7'));
    search_test_same(null, laptech_search_token_match('g102', 'g103'));
    search_test_same(null, laptech_search_token_match('rtx4060', 'rtx4070'));
    search_test_same(['kind' => 'partial', 'distance' => 0], laptech_search_token_match('g10', 'g102'));
});

search_test_case('Non-ASCII alphabetic tokens do not use byte-distance fuzzy', static function (): void {
    search_test_same(null, laptech_search_token_match('東京', '京都'));
    search_test_same(['kind' => 'exact', 'distance' => 0], laptech_search_token_match('東京', '東京'));
});

search_test_case('Nonadjacent query terms match the user example', static function (): void {
    $score = search_test_score('Chuột gaming Logitech không dây', 'chuột không dây');
    search_test_same(3, $score['matched']);
    search_test_same(3, $score['exact']);
    search_test_same(0, $score['distance']);
});

search_test_case('Word order does not prevent matches', static function (): void {
    $score = search_test_score('Chuột gaming Logitech không dây', 'dây chuột không');
    search_test_same(3, $score['matched']);
    search_test_same(3, $score['exact']);
});

search_test_case('Duplicate query words do not inflate score', static function (): void {
    $single = search_test_score('Chuột Logitech', 'chuột');
    $duplicate = search_test_score('Chuột Logitech', 'chuột CHUOT chuột');
    search_test_same(1, $duplicate['matched']);
    search_test_same($single['exact'], $duplicate['exact']);
});

search_test_case('One name token cannot satisfy two query tokens', static function (): void {
    $score = search_test_score('laptop', 'lap laptop');
    search_test_same(1, $score['matched']);
    search_test_same(1, $score['exact']);
    search_test_same(0, $score['partial']);
});

search_test_case('Assignment prioritizes coverage over a tempting exact match', static function (): void {
    $score = search_test_score('abc abx', 'abc abcd');
    search_test_same(2, $score['matched']);
    search_test_same(0, $score['exact']);
    search_test_same(2, $score['distance']);
});

search_test_case('Assignment maximizes exact matches after coverage', static function (): void {
    $score = search_test_score('abd abx', 'abc abd');
    search_test_same(2, $score['matched']);
    search_test_same(1, $score['exact']);
    search_test_same(1, $score['distance']);
});

search_test_case('Phrase bonus distinguishes full name and contained phrase', static function (): void {
    search_test_same(2, search_test_score('Chuột không dây', 'chuot khong day')['phrase']);
    search_test_same(1, search_test_score('Chuột không dây Logitech', 'chuot khong day')['phrase']);
    search_test_same(0, search_test_score('Chuột gaming không dây', 'chuot khong day')['phrase']);
});

search_test_case('Empty names and no matches produce zero score', static function (): void {
    $zero = ['matched' => 0, 'exact' => 0, 'partial' => 0, 'distance' => 0, 'phrase' => 0];
    search_test_same($zero, search_test_score('', 'chuot'));
    search_test_same($zero, search_test_score('keyboard', 'zzzzzz'));
    search_test_same($zero, search_test_score('chuot', ''));
});

search_test_case('Ranking prioritizes more terms across categories', static function (): void {
    $products = [
        search_test_product(1, 'Chuột Logitech', 'Chuột', 2),
        search_test_product(2, 'Bàn phím không dây', 'Bàn phím', 3),
        search_test_product(3, 'Chuột gaming Logitech không dây', 'Chuột', 2),
        search_test_product(4, 'zzzzzz', 'Laptop', 1),
    ];
    search_test_same([3, 2, 1], search_test_ids(laptech_search_rank_products($products, 'chuột không dây')));
});

search_test_case('Exact whole word ranks before substring and fuzzy', static function (): void {
    $products = [
        search_test_product(1, 'lxptop'),
        search_test_product(2, 'superlaptop'),
        search_test_product(3, 'Laptop'),
    ];
    search_test_same([3, 2, 1], search_test_ids(laptech_search_rank_products($products, 'laptop')));
});

search_test_case('Smaller edit distance ranks before larger edit distance', static function (): void {
    $products = [search_test_product(1, 'lxptxp'), search_test_product(2, 'lxptop')];
    search_test_same([2, 1], search_test_ids(laptech_search_rank_products($products, 'laptop')));
});

search_test_case('Higher coverage wins even over a one-word exact phrase', static function (): void {
    $products = [search_test_product(1, 'Laptop'), search_test_product(2, 'lxptop Logitech')];
    search_test_same([2, 1], search_test_ids(laptech_search_rank_products($products, 'laptop logitech')));
});

search_test_case('Equal scores retain original row order', static function (): void {
    $products = [search_test_product(8, 'Chuột'), search_test_product(2, 'Chuột'), search_test_product(6, 'Chuột')];
    search_test_same([8, 2, 6], search_test_ids(laptech_search_rank_products($products, 'chuot')));
});

search_test_case('Ranking preserves original rows and leaves input untouched', static function (): void {
    $products = [search_test_product(1, 'Logitech'), search_test_product(2, 'Chuột Logitech')];
    $snapshot = $products;
    $ranked = laptech_search_rank_products($products, 'chuot logitech');
    search_test_same([$snapshot[1], $snapshot[0]], $ranked);
    search_test_same($snapshot, $products);
    foreach ($ranked as $row) {
        search_test_same(array_keys($snapshot[0]), array_keys($row));
        search_test_true(!array_key_exists('score', $row), 'No internal score field may leak into a product');
    }
});

search_test_case('Empty query preserves the browsing data and array keys', static function (): void {
    $products = [7 => search_test_product(7, 'Laptop'), 19 => search_test_product(19, 'Chuột')];
    search_test_same($products, laptech_search_rank_products($products, ''));
    search_test_same($products, laptech_search_rank_products($products, " \t\n"));
    search_test_same($products, laptech_search_rank_products($products, "\u{3000}\u{00A0}"));
    search_test_same($products, laptech_search_rank_products($products, laptech_search_clean_query("\u{3000}\u{00A0}")));
});

search_test_case('Punctuation-only and malformed UTF-8 are not match-all', static function (): void {
    $products = [search_test_product(1, 'Laptop'), search_test_product(2, 'Chuột')];
    foreach (['%', '_', '!!!', '---', "\xFF"] as $query) {
        search_test_same([], laptech_search_rank_products($products, $query));
    }
});

search_test_case('Unrelated product names are excluded', static function (): void {
    search_test_same([], laptech_search_rank_products([search_test_product(1, 'Laptop ASUS')], 'zzzzzz'));
});

search_test_case('Search stays name-only and does not silently use category or description', static function (): void {
    $product = search_test_product(2, 'Logitech G102 Lightsync', 'Chuột', 2);
    $product['MoTa'] = 'Chuột không dây';
    search_test_same([], laptech_search_rank_products([$product], 'chuột không dây'));
});

search_test_case('Vietnamese case and accent variants rank identically', static function (): void {
    $products = [search_test_product(1, 'Đèn LED bàn phím'), search_test_product(2, 'Đèn'), search_test_product(3, 'Logitech G102')];
    $expected = laptech_search_rank_products($products, 'đèn led');
    search_test_same($expected, laptech_search_rank_products($products, 'DEN LED'));
    search_test_same($expected, laptech_search_rank_products($products, "ĐE\u{0300}N LED"));
});

search_test_case('Substring lookups still find product model fragments', static function (): void {
    $products = [search_test_product(1, 'Logitech G102'), search_test_product(2, 'ASUS Vivobook 15')];
    search_test_same([1], search_test_ids(laptech_search_rank_products($products, 'G10')));
    search_test_same([2], search_test_ids(laptech_search_rank_products($products, 'book')));
});

search_test_case('An empty product list remains empty', static function (): void {
    search_test_same([], laptech_search_rank_products([], 'chuột'));
    search_test_same([], laptech_search_rank_products([], ''));
});

search_test_case('Assignment handles empty rows and absent columns', static function (): void {
    search_test_same([], laptech_search_assignment([], 0));
    search_test_same([-1, -1], laptech_search_assignment([[], []], 0));
    search_test_same([-1, -1], laptech_search_assignment([[0, 0], [0, 0]], 2));
    search_test_same([1, 0], laptech_search_assignment([[9, 8], [8, 0]], 2));
});

search_test_case('Hungarian assignment agrees with a brute-force oracle', static function (): void {
    mt_srand(20261130);
    for ($case = 0; $case < 240; $case++) {
        $rowCount = mt_rand(0, 4);
        $columnCount = mt_rand(0, 4);
        $weights = [];
        for ($row = 0; $row < $rowCount; $row++) {
            $weights[$row] = [];
            for ($column = 0; $column < $columnCount; $column++) {
                if (mt_rand(0, 3) !== 0) {
                    $weights[$row][$column] = mt_rand(-2, 30);
                }
            }
        }

        $assignment = laptech_search_assignment($weights, $columnCount);
        search_test_same($rowCount, count($assignment), 'Assignment row count case ' . $case);
        $used = [];
        $actual = 0;
        foreach ($assignment as $row => $column) {
            if ($column === -1) {
                continue;
            }
            search_test_true($column >= 0 && $column < $columnCount, 'Column range case ' . $case);
            search_test_true(!isset($used[$column]), 'Unique column case ' . $case);
            search_test_true(($weights[$row][$column] ?? 0) > 0, 'Assigned weight positive case ' . $case);
            $used[$column] = true;
            $actual += $weights[$row][$column];
        }
        search_test_same(search_test_assignment_oracle($weights, $columnCount), $actual, 'Maximum total weight case ' . $case);
    }
});

$searchTestFailed = 0;
$searchTestStarted = microtime(true);
foreach ($searchTestCases as $name => $test) {
    try {
        $test();
        echo '[PASS] ' . $name . PHP_EOL;
    } catch (Throwable $exception) {
        $searchTestFailed++;
        fwrite(STDERR, '[FAIL] ' . $name . ': ' . $exception->getMessage() . PHP_EOL);
    }
}

$searchTestDuration = (microtime(true) - $searchTestStarted) * 1000;
echo sprintf(
    "%d tests; %d assertions; %d failures; %.1f ms; PHP %s; mbstring=%s; intl=%s\n",
    count($searchTestCases),
    $searchTestAssertions,
    $searchTestFailed,
    $searchTestDuration,
    PHP_VERSION,
    extension_loaded('mbstring') ? 'yes' : 'no',
    extension_loaded('intl') ? 'yes' : 'no'
);

restore_error_handler();
exit($searchTestFailed === 0 ? 0 : 1);
