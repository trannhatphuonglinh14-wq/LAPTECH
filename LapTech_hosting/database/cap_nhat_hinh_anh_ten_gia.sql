-- LAPTECH | cap nhat anh, ten va gia san pham | 2026-12-11
-- Sao luu DB truoc khi chay. Khong DROP/ALTER, khong thay doi 13 bang.
-- Chi doi cac mau cu theo ten + danh muc. Giu ma SP, ma quy cach, ton kho, trang thai, don hang, gio hang, khuyen mai.
-- Gia tham khao (khong phai bao gia truc tiep). Xem docs/BANG_GIA_THAM_KHAO_20261211.md.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laptop_store_demo;
START TRANSACTION;

-- ASUS Vivobook 15 OLED A1505VA
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 16990000, qc.TenQuyCach = '16GB / 512GB - Đen', qc.CPU = 'core_i5', qc.RAMGB = 16, qc.OCungGB = 512, qc.MauSac = 'Đen'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Vivobook 15 OLED', 'ASUS Vivobook 15 OLED Demo', 'ASUS Vivobook 15 OLED A1505VA')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('16GB / 512GB - Đen');
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 16990000, qc.TenQuyCach = '16GB / 512GB - Trắng', qc.CPU = 'core_i5', qc.RAMGB = 16, qc.OCungGB = 512, qc.MauSac = 'Trắng'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Vivobook 15 OLED', 'ASUS Vivobook 15 OLED Demo', 'ASUS Vivobook 15 OLED A1505VA')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('16GB / 512GB - Trắng');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'ASUS Vivobook 15 OLED A1505VA', sp.HinhAnh = 'images/laptop/asus-vivobook-15-oled-a1505va.webp', sp.ThuongHieu = 'ASUS', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'ASUS Vivobook 15 OLED A1505VA. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Vivobook 15 OLED', 'ASUS Vivobook 15 OLED Demo', 'ASUS Vivobook 15 OLED A1505VA');

-- Logitech G102 LIGHTSYNC RGB
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 400000, qc.TenQuyCach = 'Bản tiêu chuẩn - Đen', qc.MauSac = 'Đen'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech G102 Lightsync', 'Logitech G102 Lightsync Demo', 'Logitech G102 LIGHTSYNC RGB')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn - Đen');
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 400000, qc.TenQuyCach = 'Bản tiêu chuẩn - Trắng', qc.MauSac = 'Trắng'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech G102 Lightsync', 'Logitech G102 Lightsync Demo', 'Logitech G102 LIGHTSYNC RGB')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn - Trắng');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech G102 LIGHTSYNC RGB', sp.HinhAnh = 'images/chuot/logitech-g102-lightsync.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech G102 LIGHTSYNC RGB. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech G102 Lightsync', 'Logitech G102 Lightsync Demo', 'Logitech G102 LIGHTSYNC RGB');

-- AKKO 5075B Plus Black & Gold
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1290000, qc.TenQuyCach = 'Creamy Yellow Pro', qc.MauSac = 'Đen/Vàng'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AKKO 5075B Plus', 'AKKO 5075B Plus Demo', 'AKKO 5075B Plus Black & Gold')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Cream Yellow - V3 Cream Blue Pro', 'Creamy Yellow Pro');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'AKKO 5075B Plus Black & Gold', sp.HinhAnh = 'images/banphim/akko-5075b-plus-black-gold.webp', sp.ThuongHieu = 'AKKO', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'AKKO 5075B Plus Black & Gold. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AKKO 5075B Plus', 'AKKO 5075B Plus Demo', 'AKKO 5075B Plus Black & Gold');

-- HyperX Cloud Stinger 2
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1289000, qc.TenQuyCach = 'Bản tiêu chuẩn - Đen', qc.MauSac = 'Đen'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HyperX Cloud Stinger 2', 'HyperX Cloud Stinger 2 Demo')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn - Đen');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'HyperX Cloud Stinger 2', sp.HinhAnh = 'images/tainghe/hyperx-cloud-stinger-2.webp', sp.ThuongHieu = 'HyperX', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'HyperX Cloud Stinger 2. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HyperX Cloud Stinger 2', 'HyperX Cloud Stinger 2 Demo');

-- Baseus USB-C 6-in-1 Hub
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 359000, qc.TenQuyCach = 'Space Gray', qc.MauSac = 'Xám'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Phụ kiện') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Baseus USB-C 6-in-1 Hub', 'Baseus USB-C 6-in-1 Hub Demo')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Space Gray');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Baseus USB-C 6-in-1 Hub', sp.HinhAnh = 'images/phukien/baseus-usb-c-6-in-1-hub.webp', sp.ThuongHieu = 'Baseus', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Baseus USB-C 6-in-1 Hub. Hub USB-C đa cổng.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Phụ kiện') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Baseus USB-C 6-in-1 Hub', 'Baseus USB-C 6-in-1 Hub Demo');

-- ASUS TUF Gaming A15
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 22490000, qc.TenQuyCach = 'Ryzen 7 7435HS / 16GB / 512GB', qc.CPU = 'ryzen_7', qc.RAMGB = 16, qc.OCungGB = 512
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Gaming A15', 'ASUS Gaming A15 Demo', 'ASUS TUF Gaming A15')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Ryzen 7 / 16GB / 1TB', 'Ryzen 7 7435HS / 16GB / 512GB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'ASUS TUF Gaming A15', sp.HinhAnh = 'images/laptop/asus-tuf-gaming-a15.webp', sp.ThuongHieu = 'ASUS', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'ASUS TUF Gaming A15. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Gaming A15', 'ASUS Gaming A15 Demo', 'ASUS TUF Gaming A15');

-- Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 18990000, qc.TenQuyCach = 'Core 3 304 / 8GB / 512GB', qc.CPU = 'other', qc.RAMGB = 8, qc.OCungGB = 512
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Lenovo IdeaPad L14', 'Lenovo IdeaPad L14 Demo', 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Core i5 / 8GB / 512GB', 'Core 3 304 / 8GB / 512GB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN', sp.HinhAnh = 'images/laptop/lenovo-ideapad-slim-3-83rr00a8vn.webp', sp.ThuongHieu = 'Lenovo', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Lenovo IdeaPad L14', 'Lenovo IdeaPad L14 Demo', 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN');

-- Lenovo Legion 5 16IRX9 83DG004YVN
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 37299000, qc.TenQuyCach = 'Core i7-14650HX / 16GB / 512GB', qc.CPU = 'core_i7', qc.RAMGB = 16, qc.OCungGB = 512
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Lenovo Legion L16', 'Lenovo Legion L16 Demo', 'Lenovo Legion 5 16IRX9 83DG004YVN')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Core i7 / 32GB / 1TB', 'Core i7-14650HX / 16GB / 512GB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Lenovo Legion 5 16IRX9 83DG004YVN', sp.HinhAnh = 'images/laptop/lenovo-legion-5-83dg004yvn.webp', sp.ThuongHieu = 'Lenovo', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Lenovo Legion 5 16IRX9 83DG004YVN. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Lenovo Legion L16', 'Lenovo Legion L16 Demo', 'Lenovo Legion 5 16IRX9 83DG004YVN');

-- Dell Laptop 14 inch văn phòng
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 19499000, qc.TenQuyCach = 'Core i5 / 16GB / 512GB', qc.CPU = 'core_i5', qc.RAMGB = 16, qc.OCungGB = 512
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Dell Office D14', 'Dell Office D14 Demo', 'Dell Laptop 14 inch văn phòng')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Core i5 / 16GB / 512GB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Dell Laptop 14 inch văn phòng', sp.HinhAnh = 'images/laptop/dell-office-14.webp', sp.ThuongHieu = 'Dell', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Dell Laptop 14 inch văn phòng. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Dell Office D14', 'Dell Office D14 Demo', 'Dell Laptop 14 inch văn phòng');

-- Dell Laptop 16 inch đồ họa
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 24790000, qc.TenQuyCach = 'Core Ultra 7 / 32GB / 1TB', qc.CPU = 'core_ultra_7', qc.RAMGB = 32, qc.OCungGB = 1024
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Dell Creator D16', 'Dell Creator D16 Demo', 'Dell Laptop 16 inch đồ họa')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Core Ultra 7 / 32GB / 1TB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Dell Laptop 16 inch đồ họa', sp.HinhAnh = 'images/laptop/dell-creator-16.webp', sp.ThuongHieu = 'Dell', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Dell Laptop 16 inch đồ họa. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Dell Creator D16', 'Dell Creator D16 Demo', 'Dell Laptop 16 inch đồ họa');

-- HP Pavilion 14-dv0071cl
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 16990000, qc.TenQuyCach = 'Core i7-1165G7 / 16GB / 512GB', qc.CPU = 'core_i7', qc.RAMGB = 16, qc.OCungGB = 512
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HP Pavilion H14', 'HP Pavilion H14 Demo', 'HP Pavilion 14-dv0071cl')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Ryzen 5 / 8GB / 256GB', 'Core i7-1165G7 / 16GB / 512GB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'HP Pavilion 14-dv0071cl', sp.HinhAnh = 'images/laptop/hp-pavilion-14-dv0071cl.webp', sp.ThuongHieu = 'HP', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'HP Pavilion 14-dv0071cl. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HP Pavilion H14', 'HP Pavilion H14 Demo', 'HP Pavilion 14-dv0071cl');

-- HP Envy 16
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 14800000, qc.TenQuyCach = 'Core Ultra 5 / 16GB / 1TB', qc.CPU = 'core_ultra_5', qc.RAMGB = 16, qc.OCungGB = 1024
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HP Envy H16', 'HP Envy H16 Demo', 'HP Envy 16')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Core Ultra 5 / 16GB / 1TB');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'HP Envy 16', sp.HinhAnh = 'images/laptop/hp-envy-16.webp', sp.ThuongHieu = 'HP', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'HP Envy 16. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HP Envy H16', 'HP Envy H16 Demo', 'HP Envy 16');

-- Logitech G304 LIGHTSPEED
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 725000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Wireless L1', 'Logitech Wireless L1 Demo', 'Logitech G304 LIGHTSPEED')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech G304 LIGHTSPEED', sp.HinhAnh = 'images/chuot/logitech-g304.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech G304 LIGHTSPEED. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Wireless L1', 'Logitech Wireless L1 Demo', 'Logitech G304 LIGHTSPEED');

-- MCHOSE G3 V2 Wireless
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 449000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE M1', 'MCHOSE M1 Demo', 'MCHOSE G3 V2 Wireless')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'MCHOSE G3 V2 Wireless', sp.HinhAnh = 'images/chuot/mchose-g3-v2.webp', sp.ThuongHieu = 'MCHOSE', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'MCHOSE G3 V2 Wireless. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE M1', 'MCHOSE M1 Demo', 'MCHOSE G3 V2 Wireless');

-- MCHOSE G3 V2 Pro Wireless
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 649000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE M2 Pro', 'MCHOSE M2 Pro Demo', 'MCHOSE G3 V2 Pro Wireless')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'MCHOSE G3 V2 Pro Wireless', sp.HinhAnh = 'images/chuot/mchose-g3-v2-pro.webp', sp.ThuongHieu = 'MCHOSE', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'MCHOSE G3 V2 Pro Wireless. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE M2 Pro', 'MCHOSE M2 Pro Demo', 'MCHOSE G3 V2 Pro Wireless');

-- Razer Gaming có dây
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 375000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Gaming R1', 'Razer Gaming R1 Demo', 'Razer Gaming có dây')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Razer Gaming có dây', sp.HinhAnh = 'images/chuot/razer-gaming-wired.webp', sp.ThuongHieu = 'Razer', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Razer Gaming có dây. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Gaming R1', 'Razer Gaming R1 Demo', 'Razer Gaming có dây');

-- Razer Viper V3 Pro SE
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 2240000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Wireless R2', 'Razer Wireless R2 Demo', 'Razer Viper V3 Pro SE')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Razer Viper V3 Pro SE', sp.HinhAnh = 'images/chuot/razer-viper-v3-pro-se.webp', sp.ThuongHieu = 'Razer', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Razer Viper V3 Pro SE. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Wireless R2', 'Razer Wireless R2 Demo', 'Razer Viper V3 Pro SE');

-- Rapoo Wireless Office
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 189000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Rapoo Office R1', 'Rapoo Office R1 Demo', 'Rapoo Wireless Office')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Rapoo Wireless Office', sp.HinhAnh = 'images/chuot/rapoo-wireless-office.webp', sp.ThuongHieu = 'Rapoo', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Rapoo Wireless Office. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Rapoo Office R1', 'Rapoo Office R1 Demo', 'Rapoo Wireless Office');

-- Rapoo Silent
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 169000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Rapoo Silent R2', 'Rapoo Silent R2 Demo', 'Rapoo Silent')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Rapoo Silent', sp.HinhAnh = 'images/chuot/rapoo-silent.webp', sp.ThuongHieu = 'Rapoo', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Rapoo Silent. Chuột máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Chuột') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Rapoo Silent R2', 'Rapoo Silent R2 Demo', 'Rapoo Silent');

-- AKKO 5075 V3 IceFlow
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1290000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AKKO Compact K1', 'AKKO Compact K1 Demo', 'AKKO 5075 V3 IceFlow')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'AKKO 5075 V3 IceFlow', sp.HinhAnh = 'images/banphim/akko-5075-v3-iceflow.webp', sp.ThuongHieu = 'AKKO', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'AKKO 5075 V3 IceFlow. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AKKO Compact K1', 'AKKO Compact K1 Demo', 'AKKO 5075 V3 IceFlow');

-- AULA F75
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1239000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AULA Mechanical A1', 'AULA Mechanical A1 Demo', 'AULA F75')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'AULA F75', sp.HinhAnh = 'images/banphim/aula-f75.webp', sp.ThuongHieu = 'AULA', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'AULA F75. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AULA Mechanical A1', 'AULA Mechanical A1 Demo', 'AULA F75');

-- AULA Tri-Mode Pink
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1349000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AULA Wireless A2', 'AULA Wireless A2 Demo', 'AULA Tri-Mode Pink')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'AULA Tri-Mode Pink', sp.HinhAnh = 'images/banphim/aula-tri-mode-pink.webp', sp.ThuongHieu = 'AULA', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'AULA Tri-Mode Pink. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('AULA Wireless A2', 'AULA Wireless A2 Demo', 'AULA Tri-Mode Pink');

-- Logitech K250 Bluetooth
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 424000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Office K1', 'Logitech Office K1 Demo', 'Logitech K250 Bluetooth')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech K250 Bluetooth', sp.HinhAnh = 'images/banphim/logitech-k250.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech K250 Bluetooth. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Office K1', 'Logitech Office K1 Demo', 'Logitech K250 Bluetooth');

-- Logitech MX Mechanical Mini
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 3435000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Mechanical K2', 'Logitech Mechanical K2 Demo', 'Logitech MX Mechanical Mini')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech MX Mechanical Mini', sp.HinhAnh = 'images/banphim/logitech-mx-mechanical-mini.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech MX Mechanical Mini. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Mechanical K2', 'Logitech Mechanical K2 Demo', 'Logitech MX Mechanical Mini');

-- MCHOSE ACE68 HE Rapid Trigger White
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 990000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE Compact K1', 'MCHOSE Compact K1 Demo', 'MCHOSE ACE68 HE Rapid Trigger White')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'MCHOSE ACE68 HE Rapid Trigger White', sp.HinhAnh = 'images/banphim/mchose-ace68-he-white.webp', sp.ThuongHieu = 'MCHOSE', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'MCHOSE ACE68 HE Rapid Trigger White. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE Compact K1', 'MCHOSE Compact K1 Demo', 'MCHOSE ACE68 HE Rapid Trigger White');

-- MCHOSE G75 Pro
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1199000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE Pro K2', 'MCHOSE Pro K2 Demo', 'MCHOSE G75 Pro')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'MCHOSE G75 Pro', sp.HinhAnh = 'images/banphim/mchose-g75-pro.webp', sp.ThuongHieu = 'MCHOSE', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'MCHOSE G75 Pro. Bàn phím máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bàn phím') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('MCHOSE Pro K2', 'MCHOSE Pro K2 Demo', 'MCHOSE G75 Pro');

-- HyperX Cloud Jet Wireless
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1490000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HyperX Gaming H1', 'HyperX Gaming H1 Demo', 'HyperX Cloud Jet Wireless')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'HyperX Cloud Jet Wireless', sp.HinhAnh = 'images/tainghe/hyperx-cloud-jet.webp', sp.ThuongHieu = 'HyperX', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'HyperX Cloud Jet Wireless. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('HyperX Gaming H1', 'HyperX Gaming H1 Demo', 'HyperX Cloud Jet Wireless');

-- Logitech H111 Stereo
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 200000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Stereo H1', 'Logitech Stereo H1 Demo', 'Logitech H111 Stereo')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech H111 Stereo', sp.HinhAnh = 'images/tainghe/logitech-h111.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech H111 Stereo. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Stereo H1', 'Logitech Stereo H1 Demo', 'Logitech H111 Stereo');

-- Logitech G PRO X 2 LIGHTSPEED
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 4899000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Wireless H2', 'Logitech Wireless H2 Demo', 'Logitech G PRO X 2 LIGHTSPEED')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Logitech G PRO X 2 LIGHTSPEED', sp.HinhAnh = 'images/tainghe/logitech-g-pro-x2-lightspeed.webp', sp.ThuongHieu = 'Logitech', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Logitech G PRO X 2 LIGHTSPEED. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Logitech Wireless H2', 'Logitech Wireless H2 Demo', 'Logitech G PRO X 2 LIGHTSPEED');

-- Razer Kraken V3 X
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1099000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Gaming H1', 'Razer Gaming H1 Demo', 'Razer Kraken V3 X')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Razer Kraken V3 X', sp.HinhAnh = 'images/tainghe/razer-kraken-v3-x.webp', sp.ThuongHieu = 'Razer', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Razer Kraken V3 X. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Gaming H1', 'Razer Gaming H1 Demo', 'Razer Kraken V3 X');

-- Razer Barracuda X Chroma
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 3250000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Wireless H2', 'Razer Wireless H2 Demo', 'Razer Barracuda X Chroma')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'Razer Barracuda X Chroma', sp.HinhAnh = 'images/tainghe/razer-barracuda-x-chroma.webp', sp.ThuongHieu = 'Razer', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'Razer Barracuda X Chroma. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Razer Wireless H2', 'Razer Wireless H2 Demo', 'Razer Barracuda X Chroma');

-- JBL Wireless On-ear
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 1364000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('JBL Everyday H1', 'JBL Everyday H1 Demo', 'JBL Wireless On-ear')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'JBL Wireless On-ear', sp.HinhAnh = 'images/tainghe/jbl-wireless-on-ear.webp', sp.ThuongHieu = 'JBL', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'JBL Wireless On-ear. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('JBL Everyday H1', 'JBL Everyday H1 Demo', 'JBL Wireless On-ear');

-- JBL Quantum 610 Wireless
UPDATE QUY_CACH_SAN_PHAM qc JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET qc.GiaBan = 4790000, qc.TenQuyCach = 'Bản tiêu chuẩn'
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('JBL Wireless H2', 'JBL Wireless H2 Demo', 'JBL Quantum 610 Wireless')
AND CONVERT(TRIM(qc.TenQuyCach) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Bản tiêu chuẩn');
UPDATE SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
SET sp.TenSanPham = 'JBL Quantum 610 Wireless', sp.HinhAnh = 'images/tainghe/jbl-quantum-610-wireless.webp', sp.ThuongHieu = 'JBL', sp.MoTa = CASE WHEN sp.MoTa IS NULL OR TRIM(sp.MoTa) = '' OR sp.MoTa LIKE 'Sản phẩm, giá và tồn kho giả lập%' THEN 'JBL Quantum 610 Wireless. Tai nghe máy tính.' ELSE sp.MoTa END
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Tai nghe') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('JBL Wireless H2', 'JBL Wireless H2 Demo', 'JBL Quantum 610 Wireless');

-- Them anh laptop con du thanh mot san pham moi, chi them neu chua co.
INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau, TrangThai)
SELECT dm.MaDanhMuc, 'ASUS Vivobook Go 15 OLED E1504', 'images/laptop/asus-vivobook-go-15-oled.webp', 'ASUS Vivobook Go 15 OLED E1504. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'ASUS', 'office,portable', 1
FROM DANH_MUC dm WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND dm.TrangThai = 1
AND NOT EXISTS (SELECT 1 FROM SAN_PHAM sp JOIN DANH_MUC d2 ON d2.MaDanhMuc = sp.MaDanhMuc WHERE CONVERT(TRIM(d2.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Vivobook Go 15 OLED E1504'))
ORDER BY dm.MaDanhMuc LIMIT 1;
INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, MauSac, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB, TrangThai)
SELECT sp.MaSanPham, 'Ryzen 5 7520U / 16GB / 512GB', 'Bạc', 13990000, 5, 'ryzen_5', 16, 512, 1
FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
WHERE CONVERT(TRIM(dm.TenDanhMuc) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('Laptop') AND CONVERT(TRIM(sp.TenSanPham) USING utf8mb4) COLLATE utf8mb4_unicode_ci IN ('ASUS Vivobook Go 15 OLED E1504')
AND NOT EXISTS (SELECT 1 FROM QUY_CACH_SAN_PHAM qc WHERE qc.MaSanPham=sp.MaSanPham);
COMMIT;

SELECT sp.MaSanPham, dm.TenDanhMuc, sp.TenSanPham, sp.HinhAnh, MIN(qc.GiaBan) AS GiaBanThapNhat
FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc=sp.MaDanhMuc
LEFT JOIN QUY_CACH_SAN_PHAM qc ON qc.MaSanPham=sp.MaSanPham
GROUP BY sp.MaSanPham, dm.TenDanhMuc, sp.TenSanPham, sp.HinhAnh ORDER BY dm.TenDanhMuc, sp.MaSanPham;
