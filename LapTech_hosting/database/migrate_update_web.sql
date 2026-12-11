USE laptop_store_demo;

-- Dùng file này nếu bạn đã import database của bản LapTech trước.
-- Nếu chưa có dữ liệu cần giữ, cách đơn giản nhất là import lại database.sql mới.

ALTER TABLE TAI_KHOAN
    MODIFY Email VARCHAR(255) NULL;

UPDATE TAI_KHOAN
SET SoDienThoai = CONCAT('09', LPAD(MaTaiKhoan, 8, '0'))
WHERE SoDienThoai IS NULL OR TRIM(SoDienThoai) = '';

ALTER TABLE TAI_KHOAN
    MODIFY SoDienThoai VARCHAR(15) NOT NULL;

ALTER TABLE TAI_KHOAN
    ADD COLUMN DaXacMinhSDT TINYINT NOT NULL DEFAULT 1 AFTER SoDienThoai;

ALTER TABLE TAI_KHOAN
    ADD CONSTRAINT uq_tk_phone UNIQUE (SoDienThoai);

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
