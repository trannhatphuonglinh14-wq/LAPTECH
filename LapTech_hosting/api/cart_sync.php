<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/cart_repository.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$payload = json_decode(file_get_contents('php://input'), true);
$variantIds = $payload['variantIds'] ?? [];

if (!is_array($variantIds)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'items' => []]);
    exit;
}

try {
    $items = cart_variant_details(db(), $variantIds, current_role());
    echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('LapTech cart sync error: ' . $exception->getMessage());
    http_response_code(400);
    echo json_encode(['ok' => false, 'items' => []]);
}
