<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Chon dung may chu MySQL cua phpMyAdmin (WAMP co the chay ca MariaDB).
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'laptop_store_demo');
define('DB_USER', 'root');
define('DB_PASS', '');

// Chế độ demo: OTP được hiển thị trên màn hình để dễ trình diễn trên WAMP.
// Khi triển khai thật, đặt false và tích hợp nhà cung cấp SMS/email trong hàm issue_otp().
define('OTP_DEMO_MODE', true);
define('OTP_TTL_SECONDS', 300);

$projectRoot = realpath(__DIR__ . '/..');
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$baseUrl = '';

if ($projectRoot && $documentRoot) {
    $projectRootNormalized = str_replace('\\', '/', $projectRoot);
    $documentRootNormalized = rtrim(str_replace('\\', '/', $documentRoot), '/');

    if (str_starts_with($projectRootNormalized, $documentRootNormalized)) {
        $relative = trim(substr($projectRootNormalized, strlen($documentRootNormalized)), '/');
        $baseUrl = $relative === '' ? '' : '/' . $relative;
    }
}

define('BASE_URL', $baseUrl);

// Mot DSN duy nhat cho tat ca trang va API. Khong tu dong doi server/database.
function db_new_connection(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
        ]
    );

    // Đồng bộ NOW() của MySQL với thời gian địa phương trong form khuyến mãi.
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = db_new_connection();
    }
    return $pdo;
}
