<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';

header('Referrer-Policy: same-origin');
header('Cache-Control: private, no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Vui lòng sử dụng nút hủy hoặc hoàn trên trang chi tiết đơn hàng.');
}

// Chặn các trường dạng mảng trước khi gọi các hàm xử lý chuỗi/CSRF.
foreach (['id', 'action', 'reason', 'token', 'csrf'] as $field) {
    if (isset($_POST[$field]) && !is_string($_POST[$field])) {
        http_response_code(400);
        exit('Thông tin thao tác không hợp lệ. Vui lòng tải lại trang đơn hàng.');
    }
}
verify_csrf();

$user = current_user();
if (is_admin()) {
    http_response_code(403);
    exit('Vui lòng xử lý đơn hàng trong trang quản trị.');
}
$accountId = $user ? (int) $user['id'] : null;
$orderId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$tokenInput = $_POST['token'] ?? '';
$guestToken = preg_match('/\A[a-f0-9]{64}\z/', $tokenInput) ? $tokenInput : '';
$action = $_POST['action'] ?? '';
$newStatus = match ($action) {
    'cancel' => 3,
    'return' => 5,
    default => null,
};

if (!$orderId || $newStatus === null || ($tokenInput !== '' && $guestToken === '')) {
    http_response_code(400);
    exit('Mã đơn hoặc thao tác không hợp lệ. Vui lòng tải lại trang đơn hàng.');
}

$back = 'pages/order_detail.php?id=' . $orderId;
if ($guestToken !== '') {
    $back .= '&token=' . rawurlencode($guestToken);
}

try {
    // Vai trò và tài khoản được lấy từ phiên, không nhận quyền từ biểu mẫu.
    // Hàm lõi kiểm tra chủ đơn và trạng thái lại bên trong transaction có khóa.
    $result = order_change_status(
        db(), $orderId, $newStatus, 'customer', $accountId, $guestToken,
        trim($_POST['reason'] ?? '')
    );
    if (!$result['changed']) {
        flash('info', 'Đơn hàng đã ở trạng thái này; không có thay đổi thêm.');
    } else {
        flash('success', $newStatus === 3
            ? 'Đã hủy đơn #' . $orderId . '.'
            : 'Đã gửi yêu cầu hoàn hàng cho đơn #' . $orderId . '. Vui lòng chờ Admin xác nhận.');
    }
} catch (PDOException $exception) {
    error_log('LAPTECH customer order action: ' . $exception->getMessage());
    flash('error', 'Chưa thể cập nhật đơn hàng. Vui lòng tải lại trang và thử lại.');
} catch (OrderWorkflowException $exception) {
    flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    error_log('LAPTECH customer order action: ' . $exception->getMessage());
    flash('error', 'Chưa thể cập nhật đơn hàng. Vui lòng thử lại sau.');
}

redirect($back);
