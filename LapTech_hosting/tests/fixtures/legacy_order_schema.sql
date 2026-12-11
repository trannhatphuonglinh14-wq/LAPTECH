-- Exact schema-only fixture from uploaded LapTech_hosting(4).zip before this upgrade.
-- This file contains no DROP DATABASE, USE, or demo data.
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
    GhiChu VARCHAR(255) NULL,
    CONSTRAINT fk_dh_tk
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAI_KHOAN(MaTaiKhoan)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_dh_status
        CHECK (TrangThai IN (0, 1, 2, 3))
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

