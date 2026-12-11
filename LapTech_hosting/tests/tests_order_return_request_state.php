<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/order_workflow.php';
require_once __DIR__ . '/../includes/functions.php';

$count = 0;
function state_expect(mixed $expected, mixed $actual, string $message): void {
    global $count;
    if ($expected !== $actual) throw new RuntimeException($message . ': ' . var_export($actual, true));
    ++$count;
    echo "PASS: $message\n";
}

state_expect([1,3], order_next_statuses(0, 'admin'), 'Admin xác nhận hoặc hủy đơn chờ');
state_expect([2,3], order_next_statuses(1, 'admin'), 'Admin hoàn thành hoặc hủy đơn đã xác nhận');
state_expect([], order_next_statuses(2, 'admin'), 'Admin không tự hoàn đơn đã hoàn thành khi chưa có yêu cầu khách');
state_expect([4], order_next_statuses(5, 'admin'), 'Admin chỉ xác nhận hoàn khi khách đã yêu cầu');
state_expect([3], order_next_statuses(0, 'customer'), 'Khách được hủy đơn chờ');
state_expect([3], order_next_statuses(1, 'customer'), 'Khách được hủy đơn đã xác nhận');
state_expect([5], order_next_statuses(2, 'customer'), 'Khách chỉ gửi yêu cầu hoàn sau khi hoàn thành');
state_expect([], order_next_statuses(5, 'customer'), 'Khách không tự xác nhận yêu cầu hoàn của mình');
state_expect('Chờ xác nhận hoàn', order_status_label(5), 'Nhãn trạng thái hoàn chờ Admin');

echo "All $count return-request state checks passed.\n";
