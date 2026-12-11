<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/orders.php');
}
if (!is_string($_POST['csrf'] ?? null)) {
    http_response_code(419);
    exit('Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.');
}
verify_csrf();

$orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$newStatus = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
$returnTo = $orderId !== false && ($_POST['return_to'] ?? '') === 'detail'
    ? 'admin/order_detail.php?id=' . $orderId
    : 'admin/orders.php';

try {
    if ($orderId === false || $newStatus === false || !is_string($_POST['reason'] ?? '')) {
        throw new OrderWorkflowException('Mã đơn, trạng thái hoặc lý do không hợp lệ.');
    }
    $result = order_change_status(db(), $orderId, $newStatus, 'admin', null, '', $_POST['reason'] ?? '');
    if ($result['changed']) {
        flash('success', 'Đã cập nhật đơn #' . $orderId . ': ' . order_status_label($result['status']) . '.');
    } else {
        flash('info', 'Đơn #' . $orderId . ' đã ở trạng thái này. Tồn kho không thay đổi thêm.');
    }
} catch (OrderWorkflowException $exception) {
    flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    error_log('LAPTECH admin order transition failed: ' . $exception->getMessage());
    flash('error', 'Chưa thể xác nhận kết quả cập nhật. Vui lòng tải lại chi tiết đơn để kiểm tra trước khi thử lại.');
}

redirect($returnTo);
