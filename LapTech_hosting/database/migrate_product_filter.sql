-- ONE-TIME migration for the previous 13-table LAPTECH database.
-- Back up first. This script does not DROP or recreate any table.
USE laptop_store_demo;
ALTER TABLE DANH_MUC ADD COLUMN NhomDanhMuc VARCHAR(20) NOT NULL DEFAULT 'PHU_KIEN';
ALTER TABLE SAN_PHAM ADD COLUMN ThuongHieu VARCHAR(100) NULL, ADD COLUMN NhuCau VARCHAR(100) NULL;
ALTER TABLE QUY_CACH_SAN_PHAM ADD COLUMN CPU VARCHAR(30) NULL, ADD COLUMN RAMGB INT NULL, ADD COLUMN OCungGB INT NULL;
UPDATE DANH_MUC SET NhomDanhMuc = 'LAPTOP' WHERE LOWER(TRIM(TenDanhMuc)) = 'laptop';
-- Known fields from the original sample records. No invented CPU model.
UPDATE SAN_PHAM SET ThuongHieu = 'ASUS', NhuCau = 'office,portable' WHERE TenSanPham = 'ASUS Vivobook 15 OLED';
UPDATE SAN_PHAM SET ThuongHieu = 'Logitech' WHERE TenSanPham = 'Logitech G102 Lightsync';
UPDATE SAN_PHAM SET ThuongHieu = 'AKKO' WHERE TenSanPham = 'AKKO 5075B Plus';
UPDATE SAN_PHAM SET ThuongHieu = 'HyperX' WHERE TenSanPham = 'HyperX Cloud Stinger 2';
UPDATE SAN_PHAM SET ThuongHieu = 'Baseus' WHERE TenSanPham = 'Baseus USB-C 6-in-1 Hub';
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
SET qc.RAMGB = 16, qc.OCungGB = 512
WHERE sp.TenSanPham = 'ASUS Vivobook 15 OLED' AND qc.TenQuyCach IN ('16GB / 512GB - Đen','16GB / 512GB - Trắng');
