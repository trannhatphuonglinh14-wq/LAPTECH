<?php

declare(strict_types=1);

// Chạy qua PHP CLI, không cần kết nối MySQL. Các kiểm thử DB nằm trong kịch bản WAMP.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    echo "PASS: {$message}\n";
}

check(normalize_phone(' 090-123 4567 ') === '0901234567', 'Chuẩn hóa SĐT');
check(valid_phone('0901234567'), 'SĐT hợp lệ');
check(!valid_phone('090123456'), 'SĐT thiếu số bị từ chối');
check(normalize_email(' DEMO@GMAIL.COM ') === 'demo@gmail.com', 'Chuẩn hóa email');
check(order_status_label(0) === 'Chờ xác nhận', 'Trạng thái đơn chờ');
check(order_status_label(2) === 'Đã hoàn thành', 'Trạng thái đơn kết thúc');
check(review_status_label(0) === 'Chờ duyệt', 'Trạng thái đánh giá chờ');
check(review_status_label(1) === 'Đang hiển thị', 'Đánh giá đã duyệt');
check(promotion_target_label('KHACH_VIP') === 'Khách VIP', 'Tên hạng VIP');
check(promotion_discount_amount('PHAN_TRAM', 5, 2000000) === 100000.0, 'Giảm 5%');
check(promotion_discount_amount('SO_TIEN', 300000, 2000000) === 300000.0, 'Giảm cố định');
check(promotion_discount_amount('SO_TIEN', 999999, 100000) === 100000.0, 'Không giảm quá giá bán');
check(promotion_discount_amount('PHAN_TRAM', 120, 100000) === 100000.0, 'Giới hạn giảm phần trăm');
check(promotion_discount_amount('BAD', 10, 100000) === 0.0, 'Loại giảm lạ không được áp dụng');

$otp = issue_otp('test_flow', 'demo', '0901234567');
check((bool)preg_match('/^\d{6}$/', $otp), 'OTP có sáu chữ số');
check(otp_demo_code('test_flow') === $otp, 'OTP demo có trên màn hình');
check(!verify_otp_code('test_flow', '0000001'), 'OTP sai bị từ chối');
check(verify_otp_code('test_flow', $otp), 'OTP đúng được xác minh');
$flow = consume_otp_flow('test_flow');
check($flow !== null && otp_flow('test_flow') === null, 'OTP sau khi sử dụng bị xóa');

echo "\nCác kiểm thử hàm thuần PHP đã đạt.\n";
