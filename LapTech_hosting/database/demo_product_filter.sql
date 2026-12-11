-- OPTIONAL: fictitious demo catalogue to test multiple criteria. Run once.
-- Original products/orders/accounts are not modified. No fixed product IDs.
USE laptop_store_demo;
START TRANSACTION;
SET @lap = (SELECT MIN(MaDanhMuc) FROM DANH_MUC WHERE NhomDanhMuc = 'LAPTOP' AND TrangThai = 1);
SET @mouse = (SELECT MIN(MaDanhMuc) FROM DANH_MUC WHERE TenDanhMuc = 'Chuột' AND NhomDanhMuc = 'PHU_KIEN' AND TrangThai = 1);
SET @keyboard = (SELECT MIN(MaDanhMuc) FROM DANH_MUC WHERE TenDanhMuc = 'Bàn phím' AND NhomDanhMuc = 'PHU_KIEN' AND TrangThai = 1);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau) VALUES
(@lap, 'ASUS Office A15 (Demo bộ lọc)', 'images/laptop.svg', 'Cấu hình và giá giả lập dùng cho kiểm thử.', 'ASUS', 'office,portable');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB) VALUES
(@p, 'Core i5 / 8GB / 256GB', 13990000, 6, 'core_i5', 8, 256),
(@p, 'Core i5 / 16GB / 512GB', 17990000, 3, 'core_i5', 16, 512);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau) VALUES
(@lap, 'Lenovo Office L16 (Demo bộ lọc)', 'images/laptop.svg', 'Cấu hình và giá giả lập dùng cho kiểm thử.', 'Lenovo', 'office,portable');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB) VALUES
(@p, 'Ryzen 5 / 16GB / 512GB', 18990000, 5, 'ryzen_5', 16, 512),
(@p, 'Ryzen 7 / 32GB / 1TB', 25990000, 0, 'ryzen_7', 32, 1024);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau) VALUES
(@lap, 'Dell Graphics D16 (Demo bộ lọc)', 'images/laptop.svg', 'Cấu hình và giá giả lập dùng cho kiểm thử.', 'Dell', 'graphics,gaming');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB) VALUES
(@p, 'Core i7 / 32GB / 1TB', 28990000, 4, 'core_i7', 32, 1024);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau) VALUES
(@lap, 'HP Study H14 (Demo bộ lọc)', 'images/laptop.svg', 'Cấu hình và giá giả lập dùng cho kiểm thử.', 'HP', 'office');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB) VALUES
(@p, 'Core i5 / 8GB / 512GB', 14990000, 0, 'core_i5', 8, 512);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau) VALUES
(@lap, 'MacBook Air M2 (Demo bộ lọc)', 'images/laptop.svg', 'Cấu hình và giá giả lập dùng cho kiểm thử.', 'MacBook', 'office,portable');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB) VALUES
(@p, 'Apple M2 / 16GB / 512GB', 23990000, 4, 'apple_m2', 16, 512);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu) VALUES
(@mouse, 'MCHOSE Mouse (Demo bộ lọc)', 'images/mouse.svg', 'Sản phẩm giả lập để kiểm thử.', 'MCHOSE');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon) VALUES (@p, 'Tiêu chuẩn', 899000, 7);
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu) VALUES
(@keyboard, 'MCHOSE Keyboard (Demo bộ lọc)', 'images/keyboard.svg', 'Sản phẩm giả lập để kiểm thử.', 'MCHOSE');
SET @p = LAST_INSERT_ID();
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon) VALUES (@p, 'Tiêu chuẩn', 1599000, 0);
COMMIT;
