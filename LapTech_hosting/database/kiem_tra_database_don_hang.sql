-- LAPTECH: chẩn đoán lỗi #1146 khi nâng cấp đơn hàng.
-- Chỉ đọc thông tin; chạy trong tab SQL của phpMyAdmin.
-- Kết quả giúp đối chiếu với DB_NAME trong includes/config.php.
SET NAMES utf8mb4;

SELECT DATABASE() AS DatabaseDangChon;

-- Những database có đủ ba bảng cần cho migration đơn hàng.
SELECT TABLE_SCHEMA AS DatabaseCoDuBang,
       GROUP_CONCAT(TABLE_NAME ORDER BY TABLE_NAME SEPARATOR ', ') AS CacBang
FROM information_schema.TABLES
WHERE TABLE_TYPE = 'BASE TABLE'
  AND LOWER(TABLE_NAME) IN ('don_hang', 'chi_tiet_don_hang', 'quy_cach_san_pham')
GROUP BY TABLE_SCHEMA
HAVING COUNT(DISTINCT LOWER(TABLE_NAME)) = 3
ORDER BY TABLE_SCHEMA;

-- Liệt kê bảng thực sự có trong database đang chọn.
SELECT TABLE_NAME AS BangTrongDatabaseDangChon
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;
