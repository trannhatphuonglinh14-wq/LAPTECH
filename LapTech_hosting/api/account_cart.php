<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/cart_repository.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function cart_json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!current_user() || is_admin()) {
    cart_json_response(['ok' => false, 'error' => 'Bạn cần đăng nhập tài khoản khách hàng.'], 401);
}

$accountId = (int) current_user()['id'];
$pdo = db();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (($_GET['action'] ?? '') !== 'get') {
            cart_json_response(['ok' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
        }

        cart_json_response([
            'ok' => true,
            'items' => account_cart_hydrated($pdo, $accountId, current_role()),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        cart_json_response(['ok' => false, 'error' => 'Chỉ hỗ trợ GET/POST.'], 405);
    }

    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        cart_json_response(['ok' => false, 'error' => 'Dữ liệu JSON không hợp lệ.'], 400);
    }

    $token = (string) ($payload['csrf'] ?? '');
    if ($token === '' || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        cart_json_response(['ok' => false, 'error' => 'Phiên bảo mật hết hạn, hãy tải lại trang.'], 419);
    }

    $action = (string) ($payload['action'] ?? '');
    $pending = !empty($_SESSION['cart_choice_pending']);

    if ($pending && !in_array($action, ['merge', 'use_saved'], true)) {
        cart_json_response([
            'ok' => false,
            'error' => 'Vui lòng chọn cách sử dụng giỏ hàng sau khi đăng nhập.',
            'choiceRequired' => true,
        ], 409);
    }

    if (!$pending && in_array($action, ['merge', 'use_saved'], true)) {
        cart_json_response(['ok' => false, 'error' => 'Lựa chọn giỏ đã được xử lý.'], 409);
    }

    if (!in_array($action, ['add', 'set', 'remove', 'merge', 'use_saved'], true)) {
        cart_json_response(['ok' => false, 'error' => 'Thao tác không hợp lệ.'], 400);
    }

    $variantId = filter_var($payload['variantId'] ?? 0, FILTER_VALIDATE_INT);
    $quantity = filter_var($payload['quantity'] ?? 0, FILTER_VALIDATE_INT);
    $guestItems = $payload['guestItems'] ?? [];

    if (!is_array($guestItems)) {
        cart_json_response(['ok' => false, 'error' => 'Giỏ vãng lai không hợp lệ.'], 400);
    }

    $result = account_cart_mutate(
        $pdo,
        $accountId,
        $action,
        $variantId === false ? 0 : (int) $variantId,
        $quantity === false ? 0 : (int) $quantity,
        $guestItems
    );

    if (in_array($action, ['merge', 'use_saved'], true)) {
        unset($_SESSION['cart_choice_pending']);
    }

    cart_json_response([
        'ok' => true,
        'items' => $result['items'],
        'skipped' => $result['skipped'],
    ]);
} catch (RuntimeException $exception) {
    cart_json_response(['ok' => false, 'error' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('LapTech account cart error: ' . $exception->getMessage());
    cart_json_response([
        'ok' => false,
        'error' => 'Không thể xử lý giỏ hàng. Kiểm tra đã import migrate_cart_tai_khoan.sql.',
    ], 500);
}
