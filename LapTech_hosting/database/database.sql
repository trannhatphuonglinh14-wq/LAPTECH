SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS laptop_store_demo;
CREATE DATABASE laptop_store_demo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE laptop_store_demo;

CREATE TABLE VAI_TRO (
    MaVaiTro INT AUTO_INCREMENT PRIMARY KEY,
    TenVaiTro VARCHAR(50) NOT NULL UNIQUE,
    MoTa VARCHAR(255) NULL
) ENGINE = InnoDB;

CREATE TABLE TAI_KHOAN (
    MaTaiKhoan INT AUTO_INCREMENT PRIMARY KEY,
    MaVaiTro INT NOT NULL,
    HoTen VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NULL UNIQUE,
    MatKhau VARCHAR(255) NOT NULL,
    SoDienThoai VARCHAR(15) NOT NULL UNIQUE,
    DaXacMinhSDT TINYINT NOT NULL DEFAULT 0,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT fk_tk_role
        FOREIGN KEY (MaVaiTro)
        REFERENCES VAI_TRO(MaVaiTro)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_tk_verified
        CHECK (DaXacMinhSDT IN (0, 1)),
    CONSTRAINT chk_tk_status
        CHECK (TrangThai IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE DIA_CHI_TAI_KHOAN (
    MaDiaChi INT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan INT NOT NULL,
    TenNguoiNhan VARCHAR(255) NOT NULL,
    SoDienThoai VARCHAR(15) NOT NULL,
    DiaChi VARCHAR(500) NOT NULL,
    MacDinh TINYINT NOT NULL DEFAULT 0,
    CONSTRAINT fk_dc_tk
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAI_KHOAN(MaTaiKhoan)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_dc_default
        CHECK (MacDinh IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE DANH_MUC (
    MaDanhMuc INT AUTO_INCREMENT PRIMARY KEY,
    NhomDanhMuc VARCHAR(20) NOT NULL DEFAULT 'PHU_KIEN',
    TenDanhMuc VARCHAR(255) NOT NULL,
    MoTa VARCHAR(255) NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT chk_dm_status
        CHECK (TrangThai IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE SAN_PHAM (
    MaSanPham INT AUTO_INCREMENT PRIMARY KEY,
    ThuongHieu VARCHAR(100) NULL,
    NhuCau VARCHAR(100) NULL,
    MaDanhMuc INT NOT NULL,
    TenSanPham VARCHAR(255) NOT NULL,
    HinhAnh VARCHAR(255) NULL,
    MoTa VARCHAR(500) NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT fk_sp_dm
        FOREIGN KEY (MaDanhMuc)
        REFERENCES DANH_MUC(MaDanhMuc)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_sp_status
        CHECK (TrangThai IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE QUY_CACH_SAN_PHAM (
    MaQuyCach INT AUTO_INCREMENT PRIMARY KEY,
    CPU VARCHAR(30) NULL,
    RAMGB INT NULL,
    OCungGB INT NULL,
    MaSanPham INT NOT NULL,
    TenQuyCach VARCHAR(255) NOT NULL,
    MauSac VARCHAR(100) NULL,
    GiaBan DECIMAL(15, 2) NOT NULL,
    SoLuongTon INT NOT NULL DEFAULT 0,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT fk_qc_sp
        FOREIGN KEY (MaSanPham)
        REFERENCES SAN_PHAM(MaSanPham)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_qc_gia
        CHECK (GiaBan > 0),
    CONSTRAINT chk_qc_ton
        CHECK (SoLuongTon >= 0),
    CONSTRAINT chk_qc_status
        CHECK (TrangThai IN (0, 1))
) ENGINE = InnoDB;

-- Giỏ hàng của tài khoản được lưu trên MySQL để sử dụng qua nhiều phiên đăng nhập.
-- Khách vãng lai vẫn giữ giỏ riêng trong localStorage.
CREATE TABLE GIO_HANG (
    MaGioHang INT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan INT NOT NULL UNIQUE,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_gh_tk
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAI_KHOAN(MaTaiKhoan)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE CHI_TIET_GIO_HANG (
    MaGioHang INT NOT NULL,
    MaQuyCach INT NOT NULL,
    SoLuong INT NOT NULL,
    PRIMARY KEY (MaGioHang, MaQuyCach),
    CONSTRAINT fk_ctgh_gh
        FOREIGN KEY (MaGioHang)
        REFERENCES GIO_HANG(MaGioHang)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_ctgh_qc
        FOREIGN KEY (MaQuyCach)
        REFERENCES QUY_CACH_SAN_PHAM(MaQuyCach)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_ctgh_so_luong
        CHECK (SoLuong BETWEEN 1 AND 999)
) ENGINE = InnoDB;

CREATE TABLE KHUYEN_MAI (
    MaKhuyenMai INT AUTO_INCREMENT PRIMARY KEY,
    TenKhuyenMai VARCHAR(255) NOT NULL,
    LoaiGiam VARCHAR(20) NOT NULL,
    GiaTriGiam DECIMAL(15, 2) NOT NULL,
    DoiTuongApDung VARCHAR(30) NOT NULL,
    NgayBatDau DATETIME NOT NULL,
    NgayKetThuc DATETIME NOT NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    CONSTRAINT chk_km_loai
        CHECK (LoaiGiam IN ('PHAN_TRAM', 'SO_TIEN')),
    CONSTRAINT chk_km_dt
        CHECK (DoiTuongApDung IN ('TAT_CA', 'VANG_LAI', 'KHACH_THUONG', 'KHACH_VIP')),
    CONSTRAINT chk_km_status
        CHECK (TrangThai IN (0, 1)),
    CONSTRAINT chk_km_time
        CHECK (NgayKetThuc > NgayBatDau),
    CONSTRAINT chk_km_value
        CHECK (GiaTriGiam > 0 AND (LoaiGiam <> 'PHAN_TRAM' OR GiaTriGiam <= 100))
) ENGINE = InnoDB;

CREATE TABLE SAN_PHAM_KHUYEN_MAI (
    MaSanPham INT NOT NULL,
    MaKhuyenMai INT NOT NULL,
    PRIMARY KEY (MaSanPham, MaKhuyenMai),
    CONSTRAINT fk_spkm_sp
        FOREIGN KEY (MaSanPham)
        REFERENCES SAN_PHAM(MaSanPham)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_spkm_km
        FOREIGN KEY (MaKhuyenMai)
        REFERENCES KHUYEN_MAI(MaKhuyenMai)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE DON_HANG (
    MaDonHang INT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan INT NULL,
    HoTenNguoiNhan VARCHAR(255) NOT NULL,
    SoDienThoai VARCHAR(15) NOT NULL,
    DiaChiGiao VARCHAR(500) NOT NULL,
    NgayDat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TongTienGoc DECIMAL(15, 2) NOT NULL DEFAULT 0,
    TongGiam DECIMAL(15, 2) NOT NULL DEFAULT 0,
    TongTien DECIMAL(15, 2) NOT NULL DEFAULT 0,
    TrangThai TINYINT NOT NULL DEFAULT 0,
    -- 0: chờ admin, 1: đã xác nhận, 2: hoàn thành, 3: hủy, 4: hoàn hàng, 5: chờ xác nhận hoàn.
    -- Cờ phản ánh lượng hàng đang được trừ cho đơn, không phải lịch sử thao tác.
    DaTruKho TINYINT NOT NULL DEFAULT 0,
    NgayXacNhan DATETIME NULL,
    NgayHuyHoan DATETIME NULL,
    NgayYeuCauHoan DATETIME NULL,
    LyDoHuyHoan VARCHAR(500) NULL,
    NguoiHuyHoan VARCHAR(20) NULL,
    MaTraCuuHash CHAR(64) NULL,
    GhiChu VARCHAR(255) NULL,
    UNIQUE KEY uq_dh_guest_token (MaTraCuuHash),
    CONSTRAINT fk_dh_tk
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAI_KHOAN(MaTaiKhoan)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_dh_status
        CHECK (TrangThai IN (0, 1, 2, 3, 4, 5)),
    CONSTRAINT chk_dh_stock
        CHECK (DaTruKho IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE CHI_TIET_DON_HANG (
    MaChiTiet INT AUTO_INCREMENT PRIMARY KEY,
    MaDonHang INT NOT NULL,
    MaQuyCach INT NOT NULL,
    MaKhuyenMai INT NULL,
    SoLuong INT NOT NULL,
    DonGiaGoc DECIMAL(15, 2) NOT NULL,
    SoTienGiam DECIMAL(15, 2) NOT NULL DEFAULT 0,
    DonGia DECIMAL(15, 2) NOT NULL,
    ThanhTien DECIMAL(15, 2) NOT NULL,
    UNIQUE KEY uq_order_variant (MaDonHang, MaQuyCach),
    CONSTRAINT fk_ct_dh
        FOREIGN KEY (MaDonHang)
        REFERENCES DON_HANG(MaDonHang)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_ct_qc
        FOREIGN KEY (MaQuyCach)
        REFERENCES QUY_CACH_SAN_PHAM(MaQuyCach)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_ct_km
        FOREIGN KEY (MaKhuyenMai)
        REFERENCES KHUYEN_MAI(MaKhuyenMai)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_ct_qty
        CHECK (SoLuong > 0)
) ENGINE = InnoDB;

CREATE TABLE DANH_GIA (
    MaDanhGia INT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan INT NOT NULL,
    MaChiTiet INT NOT NULL UNIQUE,
    SoSao INT NOT NULL,
    NoiDung VARCHAR(1000) NULL,
    NgayDanhGia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai TINYINT NOT NULL DEFAULT 0,
    CONSTRAINT fk_dg_tk
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAI_KHOAN(MaTaiKhoan)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_dg_ct
        FOREIGN KEY (MaChiTiet)
        REFERENCES CHI_TIET_DON_HANG(MaChiTiet)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_dg_star
        CHECK (SoSao BETWEEN 1 AND 5),
    CONSTRAINT chk_dg_status
        CHECK (TrangThai IN (0, 1, 2))
) ENGINE = InnoDB;

INSERT INTO VAI_TRO (TenVaiTro, MoTa) VALUES
    ('ADMIN', 'Quản trị viên duy nhất của khu vực quản trị'),
    ('KHACH_THUONG', 'Tài khoản khách hàng mặc định'),
    ('KHACH_VIP', 'Khách hàng VIP, có thể nhận ưu đãi riêng');

INSERT INTO TAI_KHOAN
    (MaVaiTro, HoTen, Email, MatKhau, SoDienThoai, DaXacMinhSDT, TrangThai)
VALUES
    (
        1,
        'Quản trị viên Demo',
        'admin@laptech.local',
        '$2y$12$relg73Cgcn8ak/NpuJQH6eOIAvIp.82pHSWfxYNeCRPov8Rdgazg.',
        '0900000001',
        1,
        1
    ),
    (
        2,
        'Khách thường Demo',
        'khach@laptech.local',
        '$2y$12$3BFeHwVI53c3zBJunCXsXOBA6sY7WJV9IBLiIXG.FHuISQNC6JaLy',
        '0900000002',
        1,
        1
    ),
    (
        3,
        'Khách VIP Demo',
        'vip@laptech.local',
        '$2y$12$EyKZYyr7.zhWlm6.XiPAFerwzldZVR.snSpaPINR2e3hDc3uW3vUC',
        '0900000003',
        1,
        1
    );

INSERT INTO DIA_CHI_TAI_KHOAN
    (MaTaiKhoan, TenNguoiNhan, SoDienThoai, DiaChi, MacDinh)
VALUES
    (2, 'Khách thường Demo', '0900000002', '123 Đường Demo, Quận 1, TP.HCM', 1),
    (3, 'Khách VIP Demo', '0900000003', '456 Đường VIP, Quận 3, TP.HCM', 1);

INSERT INTO DANH_MUC (TenDanhMuc, MoTa) VALUES
    ('Laptop', 'Laptop học tập, văn phòng và giải trí'),
    ('Chuột', 'Chuột máy tính có dây và không dây'),
    ('Bàn phím', 'Bàn phím cơ và bàn phím văn phòng'),
    ('Tai nghe', 'Tai nghe học tập, làm việc và gaming'),
    ('Phụ kiện', 'Hub, cáp và phụ kiện máy tính khác');

INSERT INTO SAN_PHAM (MaSanPham, MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau, TrangThai) VALUES
(1, 1, 'ASUS Vivobook 15 OLED A1505VA', 'images/laptop/asus-vivobook-15-oled-a1505va.webp', 'ASUS Vivobook 15 OLED A1505VA. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'ASUS', 'office,portable', 1),
(2, 2, 'Logitech G102 LIGHTSYNC RGB', 'images/chuot/logitech-g102-lightsync.webp', 'Logitech G102 LIGHTSYNC RGB. Chuột máy tính.', 'Logitech', NULL, 1),
(3, 3, 'AKKO 5075B Plus Black & Gold', 'images/banphim/akko-5075b-plus-black-gold.webp', 'AKKO 5075B Plus Black & Gold. Bàn phím máy tính.', 'AKKO', NULL, 1),
(4, 4, 'HyperX Cloud Stinger 2', 'images/tainghe/hyperx-cloud-stinger-2.webp', 'HyperX Cloud Stinger 2. Tai nghe máy tính.', 'HyperX', NULL, 1),
(5, 5, 'Baseus USB-C 6-in-1 Hub', 'images/phukien/baseus-usb-c-6-in-1-hub.webp', 'Baseus USB-C 6-in-1 Hub. Hub USB-C đa cổng.', 'Baseus', NULL, 1);

INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, MauSac, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB, TrangThai) VALUES
(1, '16GB / 512GB - Đen', 'Đen', 16990000, 8, 'core_i5', 16, 512, 1),
(1, '16GB / 512GB - Trắng', 'Trắng', 16990000, 5, 'core_i5', 16, 512, 1),
(2, 'Bản tiêu chuẩn - Đen', 'Đen', 400000, 20, NULL, NULL, NULL, 1),
(2, 'Bản tiêu chuẩn - Trắng', 'Trắng', 400000, 12, NULL, NULL, NULL, 1),
(3, 'Creamy Yellow Pro', 'Đen/Vàng', 1290000, 7, NULL, NULL, NULL, 1),
(4, 'Bản tiêu chuẩn - Đen', 'Đen', 1289000, 9, NULL, NULL, NULL, 1),
(5, 'Space Gray', 'Xám', 359000, 14, NULL, NULL, NULL, 1);

-- Giỏ đã lưu mẫu, để demo ngay lựa chọn KHÔNG khi đăng nhập.
-- Tài khoản thường: laptop đen; tài khoản VIP: chuột đen.
-- Giỏ không giữ chỗ, do đó không trừ tồn khi seed.
INSERT INTO GIO_HANG (MaTaiKhoan) VALUES (2), (3);
INSERT INTO CHI_TIET_GIO_HANG (MaGioHang, MaQuyCach, SoLuong) VALUES
    (1, 1, 1),
    (2, 3, 2);

INSERT INTO KHUYEN_MAI
    (TenKhuyenMai, LoaiGiam, GiaTriGiam, DoiTuongApDung, NgayBatDau, NgayKetThuc, TrangThai)
VALUES
    (
        'Giảm 5% Laptop Demo',
        'PHAN_TRAM',
        5,
        'TAT_CA',
        '2026-01-01 00:00:00',
        '2027-12-31 23:59:59',
        1
    ),
    (
        'VIP giảm thêm 300K',
        'SO_TIEN',
        300000,
        'KHACH_VIP',
        '2026-01-01 00:00:00',
        '2027-12-31 23:59:59',
        1
    ),
    (
        'Phụ kiện giảm 10%',
        'PHAN_TRAM',
        10,
        'TAT_CA',
        '2026-01-01 00:00:00',
        '2027-12-31 23:59:59',
        1
    );

INSERT INTO SAN_PHAM_KHUYEN_MAI (MaSanPham, MaKhuyenMai) VALUES
    (1, 1),
    (1, 2),
    (2, 3),
    (3, 3),
    (4, 3),
    (5, 3);

UPDATE DANH_MUC SET NhomDanhMuc = 'LAPTOP' WHERE LOWER(TRIM(TenDanhMuc)) = 'laptop';

-- Danh muc san pham co anh, gia tham khao 11/12/2026 (ton kho mau).
INSERT INTO SAN_PHAM (MaSanPham, MaDanhMuc, TenSanPham, HinhAnh, MoTa, ThuongHieu, NhuCau, TrangThai) VALUES
(6, 1, 'ASUS TUF Gaming A15', 'images/laptop/asus-tuf-gaming-a15.webp', 'ASUS TUF Gaming A15. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'ASUS', 'gaming,graphics', 1),
(7, 1, 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN', 'images/laptop/lenovo-ideapad-slim-3-83rr00a8vn.webp', 'Lenovo IdeaPad Slim 3 15IWC11 83RR00A8VN. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'Lenovo', 'office,portable', 1),
(8, 1, 'Lenovo Legion 5 16IRX9 83DG004YVN', 'images/laptop/lenovo-legion-5-83dg004yvn.webp', 'Lenovo Legion 5 16IRX9 83DG004YVN. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'Lenovo', 'gaming,graphics', 1),
(9, 1, 'Dell Laptop 14 inch văn phòng', 'images/laptop/dell-office-14.webp', 'Dell Laptop 14 inch văn phòng. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'Dell', 'office,portable', 1),
(10, 1, 'Dell Laptop 16 inch đồ họa', 'images/laptop/dell-creator-16.webp', 'Dell Laptop 16 inch đồ họa. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'Dell', 'graphics', 1),
(11, 1, 'HP Pavilion 14-dv0071cl', 'images/laptop/hp-pavilion-14-dv0071cl.webp', 'HP Pavilion 14-dv0071cl. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'HP', 'office', 1),
(12, 1, 'HP Envy 16', 'images/laptop/hp-envy-16.webp', 'HP Envy 16. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'HP', 'portable,graphics', 1),
(13, 2, 'Logitech G304 LIGHTSPEED', 'images/chuot/logitech-g304.webp', 'Logitech G304 LIGHTSPEED. Chuột máy tính.', 'Logitech', NULL, 1),
(14, 2, 'MCHOSE G3 V2 Wireless', 'images/chuot/mchose-g3-v2.webp', 'MCHOSE G3 V2 Wireless. Chuột máy tính.', 'MCHOSE', NULL, 1),
(15, 2, 'MCHOSE G3 V2 Pro Wireless', 'images/chuot/mchose-g3-v2-pro.webp', 'MCHOSE G3 V2 Pro Wireless. Chuột máy tính.', 'MCHOSE', NULL, 1),
(16, 2, 'Razer Gaming có dây', 'images/chuot/razer-gaming-wired.webp', 'Razer Gaming có dây. Chuột máy tính.', 'Razer', NULL, 1),
(17, 2, 'Razer Viper V3 Pro SE', 'images/chuot/razer-viper-v3-pro-se.webp', 'Razer Viper V3 Pro SE. Chuột máy tính.', 'Razer', NULL, 1),
(18, 2, 'Rapoo Wireless Office', 'images/chuot/rapoo-wireless-office.webp', 'Rapoo Wireless Office. Chuột máy tính.', 'Rapoo', NULL, 1),
(19, 2, 'Rapoo Silent', 'images/chuot/rapoo-silent.webp', 'Rapoo Silent. Chuột máy tính.', 'Rapoo', NULL, 1),
(20, 3, 'AKKO 5075 V3 IceFlow', 'images/banphim/akko-5075-v3-iceflow.webp', 'AKKO 5075 V3 IceFlow. Bàn phím máy tính.', 'AKKO', NULL, 1),
(21, 3, 'AULA F75', 'images/banphim/aula-f75.webp', 'AULA F75. Bàn phím máy tính.', 'AULA', NULL, 1),
(22, 3, 'AULA Tri-Mode Pink', 'images/banphim/aula-tri-mode-pink.webp', 'AULA Tri-Mode Pink. Bàn phím máy tính.', 'AULA', NULL, 1),
(23, 3, 'Logitech K250 Bluetooth', 'images/banphim/logitech-k250.webp', 'Logitech K250 Bluetooth. Bàn phím máy tính.', 'Logitech', NULL, 1),
(24, 3, 'Logitech MX Mechanical Mini', 'images/banphim/logitech-mx-mechanical-mini.webp', 'Logitech MX Mechanical Mini. Bàn phím máy tính.', 'Logitech', NULL, 1),
(25, 3, 'MCHOSE ACE68 HE Rapid Trigger White', 'images/banphim/mchose-ace68-he-white.webp', 'MCHOSE ACE68 HE Rapid Trigger White. Bàn phím máy tính.', 'MCHOSE', NULL, 1),
(26, 3, 'MCHOSE G75 Pro', 'images/banphim/mchose-g75-pro.webp', 'MCHOSE G75 Pro. Bàn phím máy tính.', 'MCHOSE', NULL, 1),
(27, 4, 'HyperX Cloud Jet Wireless', 'images/tainghe/hyperx-cloud-jet.webp', 'HyperX Cloud Jet Wireless. Tai nghe máy tính.', 'HyperX', NULL, 1),
(28, 4, 'Logitech H111 Stereo', 'images/tainghe/logitech-h111.webp', 'Logitech H111 Stereo. Tai nghe máy tính.', 'Logitech', NULL, 1),
(29, 4, 'Logitech G PRO X 2 LIGHTSPEED', 'images/tainghe/logitech-g-pro-x2-lightspeed.webp', 'Logitech G PRO X 2 LIGHTSPEED. Tai nghe máy tính.', 'Logitech', NULL, 1),
(30, 4, 'Razer Kraken V3 X', 'images/tainghe/razer-kraken-v3-x.webp', 'Razer Kraken V3 X. Tai nghe máy tính.', 'Razer', NULL, 1),
(31, 4, 'Razer Barracuda X Chroma', 'images/tainghe/razer-barracuda-x-chroma.webp', 'Razer Barracuda X Chroma. Tai nghe máy tính.', 'Razer', NULL, 1),
(32, 4, 'JBL Wireless On-ear', 'images/tainghe/jbl-wireless-on-ear.webp', 'JBL Wireless On-ear. Tai nghe máy tính.', 'JBL', NULL, 1),
(33, 4, 'JBL Quantum 610 Wireless', 'images/tainghe/jbl-quantum-610-wireless.webp', 'JBL Quantum 610 Wireless. Tai nghe máy tính.', 'JBL', NULL, 1),
(34, 1, 'ASUS Vivobook Go 15 OLED E1504', 'images/laptop/asus-vivobook-go-15-oled.webp', 'ASUS Vivobook Go 15 OLED E1504. Laptop dành cho nhu cầu sử dụng tương ứng với cấu hình quy cách.', 'ASUS', 'office,portable', 1);

INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, MauSac, GiaBan, SoLuongTon, CPU, RAMGB, OCungGB, TrangThai) VALUES
(6, 'Ryzen 7 7435HS / 16GB / 512GB', NULL, 22490000, 8, 'ryzen_7', 16, 512, 1),
(7, 'Core 3 304 / 8GB / 512GB', NULL, 18990000, 12, 'other', 8, 512, 1),
(8, 'Core i7-14650HX / 16GB / 512GB', NULL, 37299000, 4, 'core_i7', 16, 512, 1),
(9, 'Core i5 / 16GB / 512GB', NULL, 19499000, 8, 'core_i5', 16, 512, 1),
(10, 'Core Ultra 7 / 32GB / 1TB', NULL, 24790000, 3, 'core_ultra_7', 32, 1024, 1),
(11, 'Core i7-1165G7 / 16GB / 512GB', NULL, 16990000, 0, 'core_i7', 16, 512, 1),
(12, 'Core Ultra 5 / 16GB / 1TB', NULL, 14800000, 6, 'core_ultra_5', 16, 1024, 1),
(13, 'Bản tiêu chuẩn', NULL, 725000, 18, NULL, NULL, NULL, 1),
(14, 'Bản tiêu chuẩn', NULL, 449000, 15, NULL, NULL, NULL, 1),
(15, 'Bản tiêu chuẩn', NULL, 649000, 7, NULL, NULL, NULL, 1),
(16, 'Bản tiêu chuẩn', NULL, 375000, 10, NULL, NULL, NULL, 1),
(17, 'Bản tiêu chuẩn', NULL, 2240000, 4, NULL, NULL, NULL, 1),
(18, 'Bản tiêu chuẩn', NULL, 189000, 30, NULL, NULL, NULL, 1),
(19, 'Bản tiêu chuẩn', NULL, 169000, 0, NULL, NULL, NULL, 1),
(20, 'Bản tiêu chuẩn', NULL, 1290000, 8, NULL, NULL, NULL, 1),
(21, 'Bản tiêu chuẩn', NULL, 1239000, 16, NULL, NULL, NULL, 1),
(22, 'Bản tiêu chuẩn', NULL, 1349000, 5, NULL, NULL, NULL, 1),
(23, 'Bản tiêu chuẩn', NULL, 424000, 12, NULL, NULL, NULL, 1),
(24, 'Bản tiêu chuẩn', NULL, 3435000, 5, NULL, NULL, NULL, 1),
(25, 'Bản tiêu chuẩn', NULL, 990000, 9, NULL, NULL, NULL, 1),
(26, 'Bản tiêu chuẩn', NULL, 1199000, 0, NULL, NULL, NULL, 1),
(27, 'Bản tiêu chuẩn', NULL, 1490000, 8, NULL, NULL, NULL, 1),
(28, 'Bản tiêu chuẩn', NULL, 200000, 15, NULL, NULL, NULL, 1),
(29, 'Bản tiêu chuẩn', NULL, 4899000, 4, NULL, NULL, NULL, 1),
(30, 'Bản tiêu chuẩn', NULL, 1099000, 7, NULL, NULL, NULL, 1),
(31, 'Bản tiêu chuẩn', NULL, 3250000, 0, NULL, NULL, NULL, 1),
(32, 'Bản tiêu chuẩn', NULL, 1364000, 10, NULL, NULL, NULL, 1),
(33, 'Bản tiêu chuẩn', NULL, 4790000, 6, NULL, NULL, NULL, 1),
(34, 'Ryzen 5 7520U / 16GB / 512GB', 'Bạc', 13990000, 5, 'ryzen_5', 16, 512, 1);

SET FOREIGN_KEY_CHECKS = 1;
