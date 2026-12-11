<?php

declare(strict_types=1);

/**
 * Tìm theo TenSanPham và TenDanhMuc, không thay đổi cấu trúc bản ghi từ PDO.
 * Không cần Composer, cột tên không dấu, mbstring hay intl.
 */

/** Giữ tiếng Việt để hiển thị; gộp khoảng trắng và giới hạn 100 ký tự nhìn thấy. */
function laptech_search_clean_query(mixed $value): string
{
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        return '';
    }

    $value = preg_replace('/[\s\p{Z}\x{0000}-\x{001F}\x{007F}]+/u', ' ', $value) ?? '';
    $value = trim($value);
    preg_match('/\A(?:\X){0,100}/u', $value, $matches);

    return rtrim($matches[0] ?? '');
}

/** 0 = tất cả; -1 = tham số không hợp lệ, tuyệt đối không đổi thành tìm tất cả. */
function laptech_search_category_id(mixed $value): int
{
    if (!is_string($value) && !is_int($value)) {
        return -1;
    }

    $value = trim((string) $value);
    if ($value === '') {
        return 0;
    }
    if (preg_match('/^[0-9]+$/D', $value) !== 1) {
        return -1;
    }

    $value = ltrim($value, '0');
    if ($value === '') {
        return 0;
    }
    $maximum = (string) PHP_INT_MAX;
    if (strlen($value) > strlen($maximum)
        || (strlen($value) === strlen($maximum) && strcmp($value, $maximum) > 0)) {
        return -1;
    }

    return (int) $value;
}

/**
 * Chuẩn hóa bản sao dùng để so khớp, không sửa tên sản phẩm hay dữ liệu lưu.
 * Bảng ký tự đầy đủ xử lý cả NFC và phần nguyên âm của chuỗi NFD;
 * dấu kết hợp còn lại được bỏ bằng \p{Mn}. Đ/đ phải được đổi riêng thành d.
 */
function laptech_search_normalize(string $value): string
{
    if (preg_match('//u', $value) !== 1) {
        return '';
    }

    static $map = null;
    if ($map === null) {
        $map = [];
        $groups = [
            'a' => 'àáạảãâầấậẩẫăằắặẳẵÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ',
            'e' => 'èéẹẻẽêềếệểễÈÉẸẺẼÊỀẾỆỂỄ',
            'i' => 'ìíịỉĩÌÍỊỈĨ',
            'o' => 'òóọỏõôồốộổỗơờớợởỡÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ',
            'u' => 'ùúụủũưừứựửữÙÚỤỦŨƯỪỨỰỬỮ',
            'y' => 'ỳýỵỷỹỲÝỴỶỸ',
            'd' => 'đĐ',
        ];
        foreach ($groups as $replacement => $characters) {
            foreach (preg_split('//u', $characters, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
                $map[$character] = $replacement;
            }
        }
    }

    $value = strtr($value, $map);
    $value = preg_replace('/\p{Mn}+/u', '', $value) ?? '';
    $value = strtolower($value);
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '';

    return trim($value);
}

/** Các từ khác nhau sau chuẩn hóa; từ lặp lại không làm tăng điểm. */
function laptech_search_tokens(string $normalized): array
{
    return $normalized === '' ? [] : array_values(array_unique(explode(' ', $normalized)));
}

/**
 * Trả về kiểu khớp và khoảng cách; null nếu không khớp.
 * 1-2 chữ: không fuzzy; 3-4 chữ: tối đa 1; từ 5 chữ: tối đa 2.
 * Không fuzzy mã có chữ số (i5, i7, G102...), hoặc chữ ngoài a-z.
 * Khoảng cách còn phải <= 40% độ dài từ dài hơn để giảm kết quả nhiễu.
 */
function laptech_search_token_match(string $queryToken, string $nameToken): ?array
{
    if ($queryToken === $nameToken) {
        return ['kind' => 'exact', 'distance' => 0];
    }
    if ($queryToken !== '' && str_contains($nameToken, $queryToken)) {
        return ['kind' => 'partial', 'distance' => 0];
    }
    if (preg_match('/^[a-z]+$/D', $queryToken) !== 1
        || preg_match('/^[a-z]+$/D', $nameToken) !== 1) {
        return null;
    }

    $queryLength = strlen($queryToken);
    $nameLength = strlen($nameToken);
    if (min($queryLength, $nameLength) < 3) {
        return null;
    }
    $limit = $queryLength >= 5 ? 2 : 1;
    if (abs($queryLength - $nameLength) > $limit) {
        return null;
    }

    // Tiếng Việt đã thành ASCII nên một byte tương ứng một chữ khi tính khoảng cách.
    $distance = levenshtein($queryToken, $nameToken);
    if ($distance > $limit || $distance * 5 > max($queryLength, $nameLength) * 2) {
        return null;
    }

    return ['kind' => 'fuzzy', 'distance' => $distance];
}

/**
 * Ghép một-một các từ bằng Hungarian để một từ tên không bị tính nhiều lần.
 * Mỗi hàng là một từ truy vấn, cột thật là từ tên; các cột giả có trọng số 0
 * cho phép bỏ qua từ không khớp. Trả về chỉ số cột cho từng hàng.
 * Chi phí O(Q^2 * (T + Q)), Q là số từ khóa khác nhau, T là số từ trong tên.
 */
function laptech_search_assignment(array $weights, int $nameCount): array
{
    $rowCount = count($weights);
    if ($rowCount === 0) {
        return [];
    }
    $columnCount = $nameCount + $rowCount;
    $u = array_fill(0, $rowCount + 1, 0);
    $v = array_fill(0, $columnCount + 1, 0);
    $p = array_fill(0, $columnCount + 1, 0);
    $way = array_fill(0, $columnCount + 1, 0);

    for ($i = 1; $i <= $rowCount; $i++) {
        $p[0] = $i;
        $j0 = 0;
        $minimum = array_fill(0, $columnCount + 1, PHP_INT_MAX);
        $used = array_fill(0, $columnCount + 1, false);
        do {
            $used[$j0] = true;
            $i0 = $p[$j0];
            $delta = PHP_INT_MAX;
            $j1 = 0;
            for ($j = 1; $j <= $columnCount; $j++) {
                if ($used[$j]) {
                    continue;
                }
                $weight = $j <= $nameCount ? ($weights[$i0 - 1][$j - 1] ?? 0) : 0;
                $cost = -$weight - $u[$i0] - $v[$j];
                if ($cost < $minimum[$j]) {
                    $minimum[$j] = $cost;
                    $way[$j] = $j0;
                }
                if ($minimum[$j] < $delta) {
                    $delta = $minimum[$j];
                    $j1 = $j;
                }
            }
            for ($j = 0; $j <= $columnCount; $j++) {
                if ($used[$j]) {
                    $u[$p[$j]] += $delta;
                    $v[$j] -= $delta;
                } else {
                    $minimum[$j] -= $delta;
                }
            }
            $j0 = $j1;
        } while ($p[$j0] !== 0);

        do {
            $j1 = $way[$j0];
            $p[$j0] = $p[$j1];
            $j0 = $j1;
        } while ($j0 !== 0);
    }

    $assignment = array_fill(0, $rowCount, -1);
    for ($j = 1; $j <= $nameCount; $j++) {
        if ($p[$j] !== 0 && ($weights[$p[$j] - 1][$j - 1] ?? 0) > 0) {
            $assignment[$p[$j] - 1] = $j - 1;
        }
    }

    return $assignment;
}

/**
 * Điểm chỉ dùng nội bộ, không thêm trường vào bản ghi sản phẩm.
 * Ghép từ trên cả tên và danh mục để truy vấn "bàn phím AKKO" có thể
 * khớp "bàn phím" ở danh mục và "AKKO" ở tên. Loại từ trùng giữa hai
 * trường trước khi ghép, không cộng hai điểm cho cùng một từ khóa.
 * Tham số danh mục tùy chọn giữ tương thích với các lời gọi bốn tham số.
 */
function laptech_search_score(string $name, string $query, array $queryTokens, array &$cache, string $category = ''): array
{
    $name = laptech_search_normalize($name);
    $category = laptech_search_normalize($category);
    $nameTokens = laptech_search_tokens(trim($name . ' ' . $category));
    $queryCount = count($queryTokens);
    $score = ['matched' => 0, 'exact' => 0, 'partial' => 0, 'distance' => 0, 'phrase' => 0];
    if ($nameTokens === [] || $queryTokens === []) {
        return $score;
    }

    // Mỗi bậc lớn hơn tổng tối đa mọi bậc thấp hơn trên cả truy vấn.
    $partialWeight = 2 * $queryCount + 1;
    $exactWeight = $queryCount * $partialWeight + 2 * $queryCount + 1;
    $matchedWeight = $queryCount * $exactWeight + $queryCount * $partialWeight + 2 * $queryCount + 1;
    $weights = [];
    $matches = [];
    $hasMatch = false;
    foreach ($queryTokens as $i => $queryToken) {
        $weights[$i] = [];
        foreach ($nameTokens as $j => $nameToken) {
            $key = $queryToken . "\0" . $nameToken;
            if (!array_key_exists($key, $cache)) {
                $cache[$key] = laptech_search_token_match($queryToken, $nameToken);
            }
            $match = $cache[$key];
            if ($match === null) {
                continue;
            }
            $hasMatch = true;
            $matches[$i][$j] = $match;
            $weights[$i][$j] = $matchedWeight
                + ($match['kind'] === 'exact' ? $exactWeight : 0)
                + ($match['kind'] === 'partial' ? $partialWeight : 0)
                - $match['distance'];
        }
    }

    if (!$hasMatch) {
        return $score;
    }
    foreach (laptech_search_assignment($weights, count($nameTokens)) as $i => $j) {
        if ($j < 0) {
            continue;
        }
        $match = $matches[$i][$j];
        $score['matched']++;
        $score['exact'] += $match['kind'] === 'exact' ? 1 : 0;
        $score['partial'] += $match['kind'] === 'partial' ? 1 : 0;
        $score['distance'] += $match['distance'];
    }
    // Chỉ xét cụm từ trong từng trường, không tạo cụm giả ở ranh giới hai trường.
    if ($name === $query || $category === $query) {
        $score['phrase'] = 2;
    } elseif ($query !== '' && (str_contains($name, $query) || str_contains($category, $query))) {
        $score['phrase'] = 1;
    }

    return $score;
}

/**
 * Nhận và trả danh sách sản phẩm như fetchAll(PDO::FETCH_ASSOC).
 * SQL phía gọi đã lọc sản phẩm/danh mục hoạt động và danh mục được chọn.
 * Trả sản phẩm khớp ít nhất một từ trong tên hoặc danh mục.
 * Không tự mở rộng sang mô tả hoặc từ đồng nghĩa ngoài dữ liệu đang có.
 */
function laptech_search_rank_products(array $products, string $q): array
{
    if (preg_match('//u', $q) !== 1) {
        return [];
    }
    $q = laptech_search_clean_query($q);
    if ($q === '') {
        return $products;
    }
    $query = laptech_search_normalize($q);
    $queryTokens = laptech_search_tokens($query);
    if ($queryTokens === []) {
        return [];
    }

    $ranked = [];
    $cache = [];
    foreach (array_values($products) as $position => $product) {
        $name = (string) ($product['TenSanPham'] ?? '');
        $category = (string) ($product['TenDanhMuc'] ?? '');
        $score = laptech_search_score($name, $query, $queryTokens, $cache, $category);
        if ($score['matched'] > 0) {
            // Cùng mức khớp tổng thì ưu tiên sản phẩm khớp nhiều từ ở tên hơn.
            // Tính riêng để không cộng điểm danh mục vào số từ khớp lần thứ hai.
            $nameScore = $category === ''
                ? $score
                : laptech_search_score($name, $query, $queryTokens, $cache);
            $score['nameMatched'] = $nameScore['matched'];
            $ranked[] = ['product' => $product, 'score' => $score, 'position' => $position];
        }
        // Giới hạn bộ nhớ cache của một request khi danh mục lớn và nhiều từ riêng.
        if (count($cache) > 20000) {
            $cache = [];
        }
    }

    usort($ranked, static function (array $a, array $b): int {
        foreach (['matched', 'exact', 'partial'] as $key) {
            if ($a['score'][$key] !== $b['score'][$key]) {
                return $b['score'][$key] <=> $a['score'][$key];
            }
        }
        if ($a['score']['distance'] !== $b['score']['distance']) {
            return $a['score']['distance'] <=> $b['score']['distance'];
        }
        if ($a['score']['nameMatched'] !== $b['score']['nameMatched']) {
            return $b['score']['nameMatched'] <=> $a['score']['nameMatched'];
        }
        if ($a['score']['phrase'] !== $b['score']['phrase']) {
            return $b['score']['phrase'] <=> $a['score']['phrase'];
        }

        return $a['position'] <=> $b['position'];
    });

    return array_column($ranked, 'product');
}
