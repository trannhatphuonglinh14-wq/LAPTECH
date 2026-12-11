<?php

declare(strict_types=1);
require_once __DIR__ . '/brand_repository.php';

/** Actual database, host, and port used for product writes. */
function laptech_product_database_identity(PDO $pdo): array
{
    return $pdo->query('SELECT DATABASE() AS db_name, @@hostname AS server_name, @@port AS server_port,
        @@version AS server_version, @@server_id AS server_id, @@lower_case_table_names AS table_case')->fetch();
}

/** Check the existing schema before changing product data. Never migrate automatically. */
function laptech_product_assert_schema(PDO $pdo): void
{
    $required = [
        'danh_muc' => ['madanhmuc', 'nhomdanhmuc', 'tendanhmuc'],
        'san_pham' => ['masanpham', 'madanhmuc', 'tensanpham', 'thuonghieu', 'hinhanh', 'mota', 'trangthai', 'nhucau'],
        'quy_cach_san_pham' => ['maquycach', 'masanpham', 'tenquycach', 'mausac', 'giaban', 'soluongton', 'trangthai', 'cpu', 'ramgb', 'ocunggb'],
    ];
    $stmt = $pdo->query("SELECT LOWER(t.TABLE_NAME) AS table_name, t.ENGINE AS engine,
        LOWER(c.COLUMN_NAME) AS column_name FROM information_schema.TABLES t
        JOIN information_schema.COLUMNS c ON BINARY c.TABLE_SCHEMA = BINARY t.TABLE_SCHEMA
          AND BINARY c.TABLE_NAME = BINARY t.TABLE_NAME
        WHERE BINARY t.TABLE_SCHEMA = BINARY DATABASE()
          AND LOWER(t.TABLE_NAME) IN ('danh_muc','san_pham','quy_cach_san_pham')
          AND t.TABLE_TYPE = 'BASE TABLE'");
    $columns = [];
    foreach ($stmt->fetchAll() as $row) {
        if (strcasecmp((string)$row['engine'], 'InnoDB') !== 0) {
            throw new RuntimeException('Bảng ' . $row['table_name'] . ' phải dùng InnoDB để lưu sản phẩm an toàn.');
        }
        $columns[$row['table_name']][] = $row['column_name'];
    }
    foreach ($required as $table => $names) {
        if (!isset($columns[$table])) throw new RuntimeException('Database đang kết nối thiếu bảng ' . $table . '.');
        $missing = array_diff($names, $columns[$table]);
        if ($missing) throw new RuntimeException('Bảng ' . $table . ' thiếu cột: ' . implode(', ', $missing) . '. Kiểm tra migration bộ lọc.');
    }
    if (in_array('mathuonghieu', $columns['san_pham'], true)) {
        throw new RuntimeException('Database còn cột MaThuongHieu của bản 14 bảng. Sao lưu rồi chạy migrate_back_to_13_tables.sql trước khi lưu.');
    }
}

/** Read committed data by exact primary key; no category/status filtering. */
function laptech_product_readback(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT MaSanPham, TenSanPham, ThuongHieu, MaDanhMuc, TrangThai FROM SAN_PHAM WHERE MaSanPham = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) return null;
    $stmt = $pdo->prepare('SELECT MaQuyCach, TenQuyCach, GiaBan, SoLuongTon FROM QUY_CACH_SAN_PHAM WHERE MaSanPham = ? ORDER BY MaQuyCach');
    $stmt->execute([$id]);
    return ['product' => $product, 'variants' => $stmt->fetchAll()];
}

/** Format a read-only phpMyAdmin query against the actual schema. */
function laptech_product_lookup_sql(array $identity, int $id): string
{
    $schema = '`' . str_replace('`', '``', (string)$identity['db_name']) . '`';
    $lower = (int)$identity['table_case'] === 1;
    $product = $lower ? 'san_pham' : 'SAN_PHAM';
    $variant = $lower ? 'quy_cach_san_pham' : 'QUY_CACH_SAN_PHAM';
    return "USE $schema;\nSELECT DATABASE(), @@hostname, @@port, @@version, @@server_id;\n"
        . "SELECT * FROM $schema.`$product` WHERE MaSanPham = $id;\n"
        . "SELECT * FROM $schema.`$variant` WHERE MaSanPham = $id;";
}

/** Verify after COMMIT using a separate connection (not the transaction's own reads). */
function laptech_product_verify_committed(PDO $reader, array $writerIdentity, int $id, bool $created): ?array
{
    $identity = laptech_product_database_identity($reader);
    foreach (['db_name', 'server_name', 'server_port', 'server_version', 'server_id'] as $key) {
        if ((string)$identity[$key] !== (string)$writerIdentity[$key]) return null;
    }
    $result = laptech_product_readback($reader, $id);
    if (!$result || ($created && !$result['variants'])) return null;
    return $result;
}

/** Save a product and its first variant using only the original 13-table schema. */
function laptech_save_product(PDO $pdo, int $id, array $product, ?array $variant): int
{
    if ($id < 0 || ($id === 0 && $variant === null) || $pdo->inTransaction()) {
        throw new RuntimeException('Thao tác lưu sản phẩm không hợp lệ.');
    }
    laptech_product_assert_schema($pdo);
    if (!$pdo->beginTransaction()) throw new RuntimeException('Không thể bắt đầu giao dịch lưu sản phẩm.');
    try {
        // Validate the category and resolve the brand on the connection that writes the product.
        $category = $pdo->prepare('SELECT NhomDanhMuc FROM DANH_MUC WHERE MaDanhMuc = ? FOR UPDATE');
        $category->execute([$product['category']]);
        $kind = $category->fetchColumn();
        if ($kind === false) throw new RuntimeException('Danh mục không tồn tại.');
        $brand = laptech_brand_resolve_name($pdo, $product['brand']);
        $isLaptop = $kind === 'LAPTOP';
        $values = [$product['category'], $brand, $product['name'], $product['image'],
            $product['description'], $product['status'], $isLaptop ? $product['needs'] : null];
        if ($id > 0) {
            $old = $pdo->prepare('SELECT MaSanPham FROM SAN_PHAM WHERE MaSanPham = ? FOR UPDATE');
            $old->execute([$id]);
            if ($old->fetchColumn() === false) throw new RuntimeException('Sản phẩm không tồn tại.');
            $stmt = $pdo->prepare('UPDATE SAN_PHAM SET MaDanhMuc = ?, ThuongHieu = ?,
                TenSanPham = ?, HinhAnh = ?, MoTa = ?, TrangThai = ?, NhuCau = ? WHERE MaSanPham = ?');
            $stmt->execute([...$values, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO SAN_PHAM
                (MaDanhMuc, ThuongHieu, TenSanPham, HinhAnh, MoTa, TrangThai, NhuCau)
                VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute($values);
            $id = (int) $pdo->lastInsertId();
            if ($id <= 0 || $stmt->rowCount() !== 1) throw new RuntimeException('Không tạo được SAN_PHAM.');
            $stmt = $pdo->prepare('INSERT INTO QUY_CACH_SAN_PHAM
                (MaSanPham, TenQuyCach, MauSac, GiaBan, SoLuongTon, TrangThai, CPU, RAMGB, OCungGB)
                VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)');
            $stmt->execute([$id, $variant['name'], $variant['color'], $variant['price'], $variant['stock'],
                $isLaptop ? $variant['CPU'] : null, $isLaptop ? $variant['RAMGB'] : null, $isLaptop ? $variant['OCungGB'] : null]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Không tạo được quy cách đầu tiên.');
            $check = $pdo->prepare('SELECT COUNT(*) FROM SAN_PHAM sp JOIN QUY_CACH_SAN_PHAM qc
                ON qc.MaSanPham = sp.MaSanPham WHERE sp.MaSanPham = ?');
            $check->execute([$id]);
            if ((int) $check->fetchColumn() !== 1) throw new RuntimeException('Không xác minh được sản phẩm và quy cách mới.');
        }
        $check = $pdo->prepare('SELECT COUNT(*) FROM SAN_PHAM WHERE MaSanPham = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() !== 1) throw new RuntimeException('Không xác minh được sản phẩm đã lưu.');
        if (!$pdo->commit()) throw new RuntimeException('Không xác nhận được giao dịch lưu sản phẩm.');
        return $id;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
}
