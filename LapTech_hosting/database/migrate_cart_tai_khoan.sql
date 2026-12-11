-- Nâng cấp giỏ hàng lưu theo tài khoản - chạy một lần khi database đã có dữ liệu.
-- Không DROP các bảng cũ; không xóa tài khoản, sản phẩm hoặc đơn hàng.
-- Có thể chạy lại vì cả hai bảng dùng IF NOT EXISTS.
USE laptop_store_demo;

CREATE TABLE IF NOT EXISTS GIO_HANG (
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

CREATE TABLE IF NOT EXISTS CHI_TIET_GIO_HANG (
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
