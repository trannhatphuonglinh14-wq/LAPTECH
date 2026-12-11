-- LAPTECH / 01-12-2026: xác nhận thủ công, hủy và hoàn toàn bộ đơn.
-- Áp dụng cho database của LapTech_hosting(4).zip hoặc chạy lại bản migration này.
-- Dừng thao tác đặt/cập nhật đơn trong lúc nâng cấp và sao lưu trước khi import.
-- Chọn ĐÚNG database trong phpMyAdmin rồi import; không tự đổi database.
-- File này KHÔNG tạo bảng, KHÔNG đổi tên bảng, KHÔNG DROP database/bảng.
-- Kiểm tra schema trong procedure TRƯỚC mọi ALTER/cập nhật tồn kho.
-- Nếu chọn database rỗng/sai cấu trúc, SIGNAL dừng toàn bộ phần nâng cấp.
-- Có thể chạy lại: chỉ các đơn có DaTruKho IS NULL mới là dữ liệu cũ cần chuyển.
-- MySQL 8.0.16+ / MariaDB 10.2.1+; dùng cùng tên CHECK như source gốc.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

SELECT DATABASE() AS DatabaseDangChon, @@lower_case_table_names AS CheDoTenBang;

-- Chỉ dọn routine tạm của lần chạy trước; không xóa bảng hoặc dữ liệu.
DROP PROCEDURE IF EXISTS laptech_migrate_manual_order_stock;
DELIMITER $$
CREATE PROCEDURE laptech_migrate_manual_order_stock()
BEGIN
    DECLARE laptech_database VARCHAR(64);
    DECLARE laptech_missing TEXT;
    DECLARE laptech_message VARCHAR(128);
    DECLARE laptech_invalid_engines INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET laptech_database = DATABASE();
    IF laptech_database IS NULL OR laptech_database = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'LAPTECH: Chua chon database. Hay chon database dang chua du lieu LAPTECH roi import lai.';
    END IF;

    -- Linux/case=0 yêu cầu đúng tên bảng in hoa như source PHP.
    -- Windows/case=1,2 chấp nhận tên bảng được lưu ở dạng chữ thường.
    SELECT GROUP_CONCAT(required_tables.table_name ORDER BY required_tables.table_name SEPARATOR ', ')
    INTO laptech_missing
    FROM (
        SELECT 'DON_HANG' AS table_name
        UNION ALL SELECT 'CHI_TIET_DON_HANG'
        UNION ALL SELECT 'QUY_CACH_SAN_PHAM'
    ) required_tables
    WHERE NOT EXISTS (
        SELECT 1 FROM information_schema.TABLES existing_table
        WHERE BINARY existing_table.TABLE_SCHEMA = BINARY laptech_database
          AND existing_table.TABLE_TYPE = 'BASE TABLE'
          AND (
              (@@lower_case_table_names = 0
                  AND BINARY existing_table.TABLE_NAME = BINARY required_tables.table_name)
              OR (@@lower_case_table_names <> 0
                  AND BINARY LOWER(existing_table.TABLE_NAME) = BINARY LOWER(required_tables.table_name))
          )
    );

    IF laptech_missing IS NOT NULL THEN
        SELECT laptech_database AS DatabaseDangChon,
               laptech_missing AS BangBatBuocConThieu,
               @@lower_case_table_names AS CheDoTenBang;
        -- Chỉ gợi ý bằng metadata; không USE hoặc tự chọn một database khác.
        SELECT TABLE_SCHEMA AS DatabaseCoCacBangTuongUng,
               GROUP_CONCAT(TABLE_NAME ORDER BY TABLE_NAME SEPARATOR ', ') AS TenBangThucTe
        FROM information_schema.TABLES
        WHERE TABLE_TYPE = 'BASE TABLE'
          AND LOWER(TABLE_NAME) IN ('don_hang', 'chi_tiet_don_hang', 'quy_cach_san_pham')
          AND TABLE_SCHEMA NOT IN ('information_schema', 'mysql', 'performance_schema', 'sys')
        GROUP BY TABLE_SCHEMA
        HAVING COUNT(DISTINCT LOWER(TABLE_NAME)) = 3
        ORDER BY TABLE_SCHEMA;
        SET laptech_message = CONCAT('LAPTECH: Thieu/sai HOA-thuong bang ', laptech_missing,
            '. Chon dung DB; chua sua du lieu.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = laptech_message;
    END IF;

    -- Các cột được sử dụng để chuyển tồn kho và xác định chủ đơn.
    -- Chỉ kiểm tra, không đoán tên cột hoặc tự sửa schema khác với source.
    SELECT GROUP_CONCAT(
        CONCAT(required_columns.table_name, '.', required_columns.column_name)
        ORDER BY required_columns.table_name, required_columns.column_name SEPARATOR ', '
    )
    INTO laptech_missing
    FROM (
        SELECT 'DON_HANG' AS table_name, 'MaDonHang' AS column_name
        UNION ALL SELECT 'DON_HANG', 'MaTaiKhoan'
        UNION ALL SELECT 'DON_HANG', 'TrangThai'
        UNION ALL SELECT 'CHI_TIET_DON_HANG', 'MaDonHang'
        UNION ALL SELECT 'CHI_TIET_DON_HANG', 'MaQuyCach'
        UNION ALL SELECT 'CHI_TIET_DON_HANG', 'SoLuong'
        UNION ALL SELECT 'QUY_CACH_SAN_PHAM', 'MaQuyCach'
        UNION ALL SELECT 'QUY_CACH_SAN_PHAM', 'SoLuongTon'
    ) required_columns
    WHERE NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS existing_column
        WHERE BINARY existing_column.TABLE_SCHEMA = BINARY laptech_database
          AND BINARY LOWER(existing_column.COLUMN_NAME) = BINARY LOWER(required_columns.column_name)
          AND (
              (@@lower_case_table_names = 0
                  AND BINARY existing_column.TABLE_NAME = BINARY required_columns.table_name)
              OR (@@lower_case_table_names <> 0
                  AND BINARY LOWER(existing_column.TABLE_NAME) = BINARY LOWER(required_columns.table_name))
          )
    );

    IF laptech_missing IS NOT NULL THEN
        SELECT laptech_database AS DatabaseDangChon, laptech_missing AS CotBatBuocConThieu;
        SET laptech_message = CONCAT('LAPTECH: DB thieu cot bat buoc: ', LEFT(laptech_missing, 72), '. Chua sua du lieu.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = laptech_message;
    END IF;

    -- Giao dịch hoàn tồn cần cả ba bảng là InnoDB.
    SELECT COUNT(*) INTO laptech_invalid_engines
    FROM information_schema.TABLES existing_table
    WHERE BINARY existing_table.TABLE_SCHEMA = BINARY laptech_database
      AND (
          (@@lower_case_table_names = 0 AND BINARY existing_table.TABLE_NAME IN (
              BINARY 'DON_HANG', BINARY 'CHI_TIET_DON_HANG', BINARY 'QUY_CACH_SAN_PHAM'
          ))
          OR (@@lower_case_table_names <> 0 AND LOWER(existing_table.TABLE_NAME) IN (
              'don_hang', 'chi_tiet_don_hang', 'quy_cach_san_pham'
          ))
      )
      AND UPPER(COALESCE(existing_table.ENGINE, '')) <> 'INNODB';
    IF laptech_invalid_engines > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'LAPTECH: Cac bang don hang/kho phai la InnoDB de chuyen ton an toan. Chua sua du lieu.';
    END IF;

    -- Tất cả ALTER nằm sau preflight và trong cùng lần CALL có handler dừng.
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'DaTruKho'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN DaTruKho TINYINT NULL DEFAULT NULL AFTER TrangThai;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'NgayXacNhan'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN NgayXacNhan DATETIME NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'NgayHuyHoan'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN NgayHuyHoan DATETIME NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'NgayYeuCauHoan'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN NgayYeuCauHoan DATETIME NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'LyDoHuyHoan'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN LyDoHuyHoan VARCHAR(500) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'NguoiHuyHoan'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN NguoiHuyHoan VARCHAR(20) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND COLUMN_NAME = 'MaTraCuuHash'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD COLUMN MaTraCuuHash CHAR(64) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE BINARY TABLE_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND INDEX_NAME = 'uq_dh_guest_token'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD UNIQUE KEY uq_dh_guest_token (MaTraCuuHash);
    END IF;

    -- Dynamic SQL chỉ dùng cho cú pháp DROP CHECK khác nhau giữa hai server.
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE BINARY CONSTRAINT_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND CONSTRAINT_NAME = 'chk_dh_status' AND CONSTRAINT_TYPE = 'CHECK'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        SET @laptech_sql = IF(LOCATE('MariaDB', VERSION()) > 0,
            'ALTER TABLE DON_HANG DROP CONSTRAINT chk_dh_status',
            'ALTER TABLE DON_HANG DROP CHECK chk_dh_status');
        PREPARE laptech_stmt FROM @laptech_sql;
        EXECUTE laptech_stmt;
        DEALLOCATE PREPARE laptech_stmt;
    END IF;
    ALTER TABLE DON_HANG ADD CONSTRAINT chk_dh_status CHECK (TrangThai IN (0, 1, 2, 3, 4, 5));

    -- Bản cũ trừ kho cả khi TrangThai=0. Chuyển đúng một lần nhờ sentinel NULL.
    -- Hai UPDATE cùng transaction: lỗi/mất kết nối không cộng kho nửa chừng.
    START TRANSACTION;
    SELECT MaDonHang AS DonCuCanChuyen
    FROM DON_HANG WHERE DaTruKho IS NULL ORDER BY MaDonHang FOR UPDATE;

    UPDATE QUY_CACH_SAN_PHAM qc
    JOIN (
        SELECT ct.MaQuyCach, SUM(ct.SoLuong) AS SoLuongHoan
        FROM CHI_TIET_DON_HANG ct
        JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
        WHERE dh.DaTruKho IS NULL AND dh.TrangThai = 0
        GROUP BY ct.MaQuyCach
    ) pending ON pending.MaQuyCach = qc.MaQuyCach
    SET qc.SoLuongTon = qc.SoLuongTon + pending.SoLuongHoan;

    UPDATE DON_HANG
    SET DaTruKho = CASE WHEN TrangThai IN (1, 2, 5) THEN 1 ELSE 0 END
    WHERE DaTruKho IS NULL;
    COMMIT;

    -- Nếu phần chuyển dữ liệu lỗi, handler EXIT ngăn bước NOT NULL chạy,
    -- giữ sentinel để lần import sau còn nhận diện những đơn chưa chuyển.
    ALTER TABLE DON_HANG MODIFY COLUMN DaTruKho TINYINT NOT NULL DEFAULT 0;
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE BINARY CONSTRAINT_SCHEMA = BINARY laptech_database AND LOWER(TABLE_NAME) = 'don_hang'
          AND CONSTRAINT_NAME = 'chk_dh_stock' AND CONSTRAINT_TYPE = 'CHECK'
          AND (@@lower_case_table_names <> 0 OR BINARY TABLE_NAME = BINARY 'DON_HANG')
    ) THEN
        ALTER TABLE DON_HANG ADD CONSTRAINT chk_dh_stock CHECK (DaTruKho IN (0, 1));
    END IF;

    SELECT laptech_database AS DatabaseDaNangCap,
           'Da hoan tat xac nhan thu cong, huy va hoan don' AS KetQua;
    SELECT TrangThai, DaTruKho, COUNT(*) AS SoDon
    FROM DON_HANG GROUP BY TrangThai, DaTruKho ORDER BY TrangThai;
END$$
DELIMITER ;

-- Ngoài CALL chỉ còn dọn procedure. Khi preflight lỗi, không có ALTER/UPDATE
-- nào phía sau có thể tiếp tục chạy bởi phpMyAdmin.
CALL laptech_migrate_manual_order_stock();
DROP PROCEDURE IF EXISTS laptech_migrate_manual_order_stock;
