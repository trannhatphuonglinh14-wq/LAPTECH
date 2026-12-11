<?php

declare(strict_types=1);

require_once __DIR__ . '/product_images.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float|int|string $value): string
{
    return number_format((float) $value, 0, ',', '.') . '₫';
}

function text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function current_user(): ?array
{
    // Kiểm tra trạng thái và vai trò lại từ MySQL một lần mỗi request.
    // Tài khoản bị Admin khóa mất quyền ngay, VIP vừa đổi hạng nhận ưu đãi đúng.
    static $checked = false;
    if (!$checked && !empty($_SESSION['user']['id'])) {
        $checked = true;
        $accountId = (int) $_SESSION['user']['id'];
        $stmt = db()->prepare(
            'SELECT tk.TrangThai, tk.HoTen, tk.Email, tk.SoDienThoai, vt.TenVaiTro
             FROM TAI_KHOAN tk
             JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
             WHERE tk.MaTaiKhoan = ?'
        );
        $stmt->execute([$accountId]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['TrangThai'] !== 1) {
            unset($_SESSION['user'], $_SESSION['cart_choice_pending']);
        } else {
            $_SESSION['user']['name'] = $row['HoTen'];
            $_SESSION['user']['email'] = $row['Email'];
            $_SESSION['user']['phone'] = $row['SoDienThoai'];
            $_SESSION['user']['role'] = $row['TenVaiTro'];
        }
    }
    return $_SESSION['user'] ?? null;
}

function current_role(): string
{
    $user = current_user();
    return $user['role'] ?? 'VANG_LAI';
}

function is_admin(): bool
{
    return current_role() === 'ADMIN';
}

function require_customer(): void
{
    if (!current_user() || is_admin()) {
        flash('error', 'Vui lòng đăng nhập tài khoản khách hàng để sử dụng chức năng này.');
        redirect('auth/login.php');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Bạn cần đăng nhập bằng tài khoản ADMIN để truy cập khu vực quản trị.');
        redirect('auth/login.php');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pull_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    $expectedToken = $_SESSION['csrf'] ?? '';

    if (!is_string($token) || !is_string($expectedToken) || $token === ''
        || $expectedToken === '' || !hash_equals($expectedToken, $token)) {
        http_response_code(419);
        exit('Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.');
    }
}

function normalize_phone(string $phone): string
{
    return preg_replace('/\D+/', '', trim($phone)) ?? '';
}

function valid_phone(string $phone): bool
{
    return preg_match('/^0\d{9}$/', normalize_phone($phone)) === 1;
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function account_by_identifier(PDO $pdo, string $identifier): ?array
{
    $identifier = trim($identifier);
    $phone = normalize_phone($identifier);
    $email = normalize_email($identifier);

    $stmt = $pdo->prepare(
        "SELECT tk.*, vt.TenVaiTro
         FROM TAI_KHOAN tk
         JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
         WHERE tk.SoDienThoai = ? OR tk.Email = ?
         LIMIT 1"
    );
    $stmt->execute([$phone, $email]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function refresh_session_user(PDO $pdo, int $accountId): void
{
    $stmt = $pdo->prepare(
        "SELECT tk.*, vt.TenVaiTro
         FROM TAI_KHOAN tk
         JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
         WHERE tk.MaTaiKhoan = ?
         LIMIT 1"
    );
    $stmt->execute([$accountId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user']);
        return;
    }

    $_SESSION['user'] = [
        'id' => (int) $user['MaTaiKhoan'],
        'name' => $user['HoTen'],
        'email' => $user['Email'],
        'phone' => $user['SoDienThoai'],
        'role' => $user['TenVaiTro'],
    ];
}

function issue_otp(string $purpose, string $channel, string $destination, array $payload = []): string
{
    $code = (string) random_int(100000, 999999);

    $_SESSION['otp_flows'][$purpose] = [
        'hash' => password_hash($code, PASSWORD_DEFAULT),
        'channel' => $channel,
        'destination' => $destination,
        'expires_at' => time() + OTP_TTL_SECONDS,
        'attempts' => 0,
        'payload' => $payload,
    ];

    if (OTP_DEMO_MODE) {
        $_SESSION['otp_demo'][$purpose] = $code;
    }

    // Bản demo WAMP chưa gọi dịch vụ SMS/email thật.
    // Khi triển khai thật, tích hợp API gửi mã tại đây.
    return $code;
}

function otp_flow(string $purpose): ?array
{
    return $_SESSION['otp_flows'][$purpose] ?? null;
}

function otp_demo_code(string $purpose): ?string
{
    if (!OTP_DEMO_MODE) {
        return null;
    }

    return $_SESSION['otp_demo'][$purpose] ?? null;
}

function verify_otp_code(string $purpose, string $code): bool
{
    $flow = $_SESSION['otp_flows'][$purpose] ?? null;

    if (!$flow) {
        return false;
    }

    if (($flow['expires_at'] ?? 0) < time()) {
        unset($_SESSION['otp_flows'][$purpose], $_SESSION['otp_demo'][$purpose]);
        return false;
    }

    $attempts = (int) ($flow['attempts'] ?? 0);

    if ($attempts >= 5) {
        unset($_SESSION['otp_flows'][$purpose], $_SESSION['otp_demo'][$purpose]);
        return false;
    }

    $_SESSION['otp_flows'][$purpose]['attempts'] = $attempts + 1;

    if (!password_verify(trim($code), $flow['hash'])) {
        return false;
    }

    return true;
}

function consume_otp_flow(string $purpose): ?array
{
    $flow = $_SESSION['otp_flows'][$purpose] ?? null;
    unset($_SESSION['otp_flows'][$purpose], $_SESSION['otp_demo'][$purpose]);
    return $flow;
}

function promotion_target_label(string $target): string
{
    return match ($target) {
        'TAT_CA' => 'Tất cả khách',
        'VANG_LAI' => 'Khách vãng lai',
        'KHACH_THUONG' => 'Khách thường',
        'KHACH_VIP' => 'Khách VIP',
        default => 'Không xác định',
    };
}

function review_status_label(int $status): string
{
    return match ($status) {
        0 => 'Chờ duyệt',
        1 => 'Đang hiển thị',
        2 => 'Đã ẩn',
        default => 'Không xác định',
    };
}

/**
 * Tính giảm giá cho một quy cách. Giá cuối cùng không âm và số tiền giảm
 * không được vượt giá gốc; một đơn chỉ lấy ưu đãi cao nhất, không cộng dồn.
 */
function promotion_discount_amount(string $type, float $value, float $basePrice): float
{
    if ($value <= 0 || $basePrice <= 0) {
        return 0.0;
    }
    $raw = match ($type) {
        'PHAN_TRAM' => $basePrice * min(100.0, $value) / 100,
        'SO_TIEN' => $value,
        default => 0.0,
    };
    return round(min($basePrice, max(0.0, $raw)), 2);
}

function best_promotion(PDO $pdo, int $productId, float $basePrice, string $role): ?array
{
    $targets = ['TAT_CA'];

    if ($role === 'VANG_LAI') {
        $targets[] = 'VANG_LAI';
    } elseif (in_array($role, ['KHACH_THUONG', 'KHACH_VIP'], true)) {
        $targets[] = $role;
    }

    $placeholders = implode(',', array_fill(0, count($targets), '?'));

    $sql = "SELECT km.*
            FROM KHUYEN_MAI km
            JOIN SAN_PHAM_KHUYEN_MAI spkm
              ON spkm.MaKhuyenMai = km.MaKhuyenMai
            WHERE spkm.MaSanPham = ?
              AND km.TrangThai = 1
              AND NOW() BETWEEN km.NgayBatDau AND km.NgayKetThuc
              AND km.DoiTuongApDung IN ($placeholders)
            ORDER BY km.MaKhuyenMai ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$productId], $targets));

    $best = null;
    $bestAmount = 0.0;

    foreach ($stmt->fetchAll() as $promo) {
        $amount = promotion_discount_amount(
            $promo['LoaiGiam'],
            (float)$promo['GiaTriGiam'],
            $basePrice
        );

        if ($amount > $bestAmount) {
            $bestAmount = $amount;
            $best = $promo;
            $best['SoTienGiam'] = $amount;
            $best['GiaSauGiam'] = $basePrice - $amount;
        }
    }

    return $best;
}

function product_min_price(PDO $pdo, int $productId): ?float
{
    $stmt = $pdo->prepare(
        'SELECT MIN(GiaBan)
         FROM QUY_CACH_SAN_PHAM
         WHERE MaSanPham = ? AND TrangThai = 1'
    );
    $stmt->execute([$productId]);
    $value = $stmt->fetchColumn();

    return $value !== false && $value !== null ? (float) $value : null;
}

function order_status_label(int $status): string
{
    return match ($status) {
        0 => 'Chờ xác nhận',
        1 => 'Đã xác nhận',
        2 => 'Đã hoàn thành',
        3 => 'Đã hủy',
        4 => 'Đã hoàn hàng',
        5 => 'Chờ xác nhận hoàn',
        default => 'Không xác định',
    };
}

function save_product_image(?array $file, string $existing = ''): string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên thất bại.');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ảnh sản phẩm không được vượt quá 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
    }

    $filename = 'product_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $relative = 'images/uploads/' . $filename;
    $destination = dirname(__DIR__) . '/' . $relative;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Không thể lưu ảnh sản phẩm.');
    }

    return $relative;
}
