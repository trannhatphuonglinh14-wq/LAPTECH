-- Chi doc. Sua ten database o dong USE neu DB_NAME trong config.php khac mac dinh.
USE laptop_store_demo;
SELECT DATABASE() AS DatabaseDangXem, @@hostname AS MayChu, @@port AS Cong, @@version AS PhienBan, @@server_id AS ServerID;
SELECT COUNT(*) AS SoBang FROM information_schema.TABLES
WHERE BINARY TABLE_SCHEMA = BINARY DATABASE() AND TABLE_TYPE = 'BASE TABLE';
SELECT sp.MaSanPham, sp.TenSanPham, dm.TenDanhMuc, sp.ThuongHieu,
       qc.MaQuyCach, qc.TenQuyCach, qc.GiaBan, qc.SoLuongTon, sp.TrangThai
FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
LEFT JOIN QUY_CACH_SAN_PHAM qc ON qc.MaSanPham = sp.MaSanPham
ORDER BY sp.MaSanPham DESC, qc.MaQuyCach DESC;
