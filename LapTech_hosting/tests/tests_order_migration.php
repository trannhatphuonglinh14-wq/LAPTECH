<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Real MySQL/MariaDB migration test. Run: php tests/tests_order_migration.php
 * Uses LAPTECH_TEST_DSN / LAPTECH_TEST_USER / LAPTECH_TEST_PASSWORD as documented
 * in tests_order_workflow.php. Needs CREATE/DROP DATABASE and CREATE ROUTINE.
 * Creates and drops only a random laptech_test_migration_* schema.
 */
require_once __DIR__ . '/../includes/order_workflow.php';

function migrationPdo(?string $database = null): PDO
{
    $pdo = new PDO(getenv('LAPTECH_TEST_DSN') ?: 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4', getenv('LAPTECH_TEST_USER') ?: 'root', getenv('LAPTECH_TEST_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($database !== null) {
        if (preg_match('/\Alaptech_test_migration_[a-f0-9]+\z/', $database) !== 1) {
            throw new RuntimeException('Unsafe test database.');
        }
        $pdo->exec('USE `' . $database . '`');
    }
    return $pdo;
}

/** Execute the actual SQL including DELIMITER and drain procedure result sets. */
function runMigrationSql(PDO $pdo, string $source): void
{
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\r?\n/', $source) as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $match)) {
            $delimiter = $match[1];
            continue;
        }
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $buffer .= $line . "\n";
        if (str_ends_with(rtrim($buffer), $delimiter)) {
            $statement = substr(rtrim($buffer), 0, -strlen($delimiter));
            $cursor = $pdo->query($statement);
            while ($cursor->nextRowset()) {
                // CALL may return a locked order list and additional status sets.
            }
            $cursor->closeCursor();
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        throw new RuntimeException('Unterminated migration SQL.');
    }
}

function migrationExpect(bool $condition, string $message): void
{
    global $count;
    ++$count;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    echo 'PASS: ' . $message . "\n";
}

function legacyFixture(PDO $pdo): void
{
    runMigrationSql($pdo, file_get_contents(__DIR__ . '/fixtures/legacy_order_schema.sql'));
    $pdo->exec("INSERT INTO DANH_MUC (TenDanhMuc) VALUES ('Test')");
    $pdo->exec("INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham) VALUES (1, 'Test')");
    $pdo->exec("INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon) VALUES (1, 'A', 100000, 10), (1, 'B', 100000, 4)");
    $insert = $pdo->prepare("INSERT INTO DON_HANG (HoTenNguoiNhan, SoDienThoai, DiaChiGiao, TrangThai) VALUES ('Test', '0900000000', 'Test', ?)");
    foreach ([0, 0, 1, 2, 3] as $status) {
        $insert->execute([$status]);
    }
    $line = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (MaDonHang, MaQuyCach, SoLuong, DonGiaGoc, DonGia, ThanhTien) VALUES (?, ?, ?, 100000, 100000, ?)');
    foreach ([[1, 1, 2], [1, 2, 1], [2, 1, 3], [3, 1, 3], [4, 2, 1], [5, 1, 2]] as [$order, $variant, $quantity]) {
        $line->execute([$order, $variant, $quantity, 100000 * $quantity]);
    }
}

function migrationStock(PDO $pdo): array
{
    return array_map('intval', $pdo->query('SELECT SoLuongTon FROM QUY_CACH_SAN_PHAM ORDER BY MaQuyCach')->fetchAll(PDO::FETCH_COLUMN));
}

/** Reset only the isolated schema allocated by this script. */
function resetMigrationDatabase(PDO $server, string $database): PDO
{
    if (preg_match('/\Alaptech_test_migration_[a-f0-9]+\z/', $database) !== 1) {
        throw new RuntimeException('Unsafe database reset.');
    }
    $server->exec('DROP DATABASE `' . $database . '`');
    $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    return migrationPdo($database);
}

function rejectedMigration(PDO $pdo, string $migration): ?PDOException
{
    try {
        runMigrationSql($pdo, $migration);
        return null;
    } catch (PDOException $exception) {
        return $exception;
    }
}

function orderTableDefinition(PDO $pdo, string $table = 'DON_HANG'): string
{
    if (!in_array($table, ['DON_HANG', 'don_hang'], true)) {
        throw new RuntimeException('Unexpected test table.');
    }
    return (string) $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM)[1];
}

$database = 'laptech_test_migration_' . bin2hex(random_bytes(6));
$server = null;
$created = false;
$failed = false;
$count = 0;
$migration = file_get_contents(__DIR__ . '/../database/migrate_manual_order_confirmation.sql');

try {
    $server = migrationPdo();
    $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created = true;
    $pdo = migrationPdo($database);
    legacyFixture($pdo);
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [15, 5], 'Giải phóng đúng tổng số lượng các đơn chờ cũ; không cộng đơn xác nhận/hoàn thành/hủy');
    $flags = array_map('intval', $pdo->query('SELECT DaTruKho FROM DON_HANG ORDER BY MaDonHang')->fetchAll(PDO::FETCH_COLUMN));
    migrationExpect($flags === [0, 0, 1, 1, 0], 'Gán cờ tồn kho tương ứng cho từng trạng thái cũ');
    migrationExpect((int) $pdo->query('SELECT COUNT(*) FROM DON_HANG')->fetchColumn() === 5 && (int) $pdo->query('SELECT COUNT(*) FROM CHI_TIET_DON_HANG')->fetchColumn() === 6, 'Giữ nguyên đơn và chi tiết lịch sử');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [15, 5], 'Chạy migration lần hai không cộng kho lần nữa');
    order_change_status($pdo, 1, 1, 'admin');
    migrationExpect(migrationStock($pdo) === [13, 4], 'Đơn chờ cũ xác nhận theo luồng mới được trừ đúng một lần');
    order_change_status($pdo, 3, 3, 'admin', null, '', 'Hủy đơn cũ đã xác nhận');
    migrationExpect(migrationStock($pdo) === [16, 4], 'Đơn xác nhận cũ hủy được hoàn tồn đúng');
    order_change_status($pdo, 4, 5, 'customer', 1, '', 'Yêu cầu hoàn đơn cũ đã hoàn thành');
    migrationExpect(migrationStock($pdo) === [16, 4], 'Yêu cầu hoàn đơn cũ chưa làm thay đổi tồn kho');
    order_change_status($pdo, 4, 4, 'admin');
    migrationExpect(migrationStock($pdo) === [16, 5], 'Admin xác nhận hoàn đơn cũ với CHECK trạng thái mới');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [16, 5], 'Chạy migration sau khi có thao tác mới vẫn giữ nguyên kho');
    $column = $pdo->query("SELECT IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DON_HANG' AND COLUMN_NAME = 'DaTruKho'")->fetch();
    migrationExpect($column['IS_NULLABLE'] === 'NO' && trim((string) $column['COLUMN_DEFAULT'], "'") === '0', 'Migration thành công áp dụng NOT NULL DEFAULT 0');

    // Fresh old schema to test failure BEFORE the NULL sentinel is consumed.
    $pdo = null;
    $server->exec('DROP DATABASE `' . $database . '`');
    $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = migrationPdo($database);
    legacyFixture($pdo);
    $pdo->exec('UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = 2147483647 WHERE MaQuyCach = 2');
    $rejected = false;
    try {
        runMigrationSql($pdo, $migration);
    } catch (PDOException $exception) {
        $rejected = true;
    }
    migrationExpect($rejected, 'Migration báo lỗi khi hoàn tồn gây tràn INT');
    migrationExpect(migrationStock($pdo) === [10, 2147483647], 'Lỗi migration rollback cả quy cách đã cập nhật trước đó');
    migrationExpect((int) $pdo->query('SELECT COUNT(*) FROM DON_HANG WHERE DaTruKho IS NULL')->fetchColumn() === 5, 'Lỗi giữ lại NULL để không mất dấu dữ liệu cũ');
    migrationExpect(!$pdo->inTransaction(), 'Handler kết thúc transaction sau lỗi migration');
    $pdo->exec('UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = 4 WHERE MaQuyCach = 2');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [15, 5], 'Sau khi sửa dữ liệu gây lỗi, chạy lại migration hoàn kho đúng');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [15, 5], 'Migration sau phục hồi cũng chạy lại an toàn');

    // phpMyAdmin #1146 scenario: a selected but empty/wrong database.
    $pdo = null;
    $pdo = resetMigrationDatabase($server, $database);
    $error = rejectedMigration($pdo, $migration);
    migrationExpect($error !== null && $error->getCode() === '45000'
        && str_contains($error->getMessage(), 'DON_HANG'),
        'Database trống nhận chẩn đoán chủ động về bảng DON_HANG thay vì lỗi ALTER #1146');
    migrationExpect((int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn() === 0,
        'Migration không tự tạo bảng trong database trống');

    // Missing dependencies must be diagnosed before any application-table DDL.
    foreach (['CHI_TIET_DON_HANG', 'QUY_CACH_SAN_PHAM'] as $missingTable) {
        $pdo = null;
        $pdo = resetMigrationDatabase($server, $database);
        legacyFixture($pdo);
        $pdo->exec('RENAME TABLE `' . $missingTable . '` TO `' . $missingTable . '_TAM`');
        $definition = orderTableDefinition($pdo);
        $ordersBefore = $pdo->query('SELECT * FROM DON_HANG ORDER BY MaDonHang')->fetchAll();
        $stockTable = $missingTable === 'QUY_CACH_SAN_PHAM' ? 'QUY_CACH_SAN_PHAM_TAM' : 'QUY_CACH_SAN_PHAM';
        $stockBefore = $pdo->query('SELECT MaQuyCach, SoLuongTon FROM `' . $stockTable . '` ORDER BY MaQuyCach')->fetchAll();
        $error = rejectedMigration($pdo, $migration);
        migrationExpect($error !== null && $error->getCode() === '45000'
            && str_contains($error->getMessage(), $missingTable),
            'Preflight nêu rõ bảng bắt buộc bị thiếu: ' . $missingTable);
        migrationExpect(orderTableDefinition($pdo) === $definition
            && $pdo->query('SELECT * FROM DON_HANG ORDER BY MaDonHang')->fetchAll() === $ordersBefore,
            'Thiếu ' . $missingTable . ' không thêm cột hoặc đổi dữ liệu DON_HANG');
        migrationExpect($pdo->query('SELECT MaQuyCach, SoLuongTon FROM `' . $stockTable . '` ORDER BY MaQuyCach')->fetchAll() === $stockBefore,
            'Thiếu ' . $missingTable . ' không làm đổi tồn kho');
    }

    // Linux table names are case-sensitive when lower_case_table_names=0.
    if ((int) $pdo->query('SELECT @@lower_case_table_names')->fetchColumn() === 0) {
        $pdo = null;
        $pdo = resetMigrationDatabase($server, $database);
        legacyFixture($pdo);
        $pdo->exec('RENAME TABLE DON_HANG TO don_hang');
        $definition = orderTableDefinition($pdo, 'don_hang');
        $stockBefore = migrationStock($pdo);
        $error = rejectedMigration($pdo, $migration);
        migrationExpect($error !== null && $error->getCode() === '45000'
            && str_contains($error->getMessage(), 'DON_HANG'),
            'Bảng don_hang sai hoa/thường trên Linux nhận chẩn đoán thay vì tự đổi tên');
        migrationExpect(orderTableDefinition($pdo, 'don_hang') === $definition
            && migrationStock($pdo) === $stockBefore,
            'Sai hoa/thường không đổi schema hoặc cộng/trừ tồn');
        migrationExpect((int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = 'DON_HANG'")->fetchColumn() === 0,
            'Migration không tự tạo bảng DON_HANG song song với don_hang');
    } else {
        echo "SKIP: Case-sensitive table-name fixture requires lower_case_table_names=0.\n";
    }

    // A clean install already has the new schema: migration remains harmless.
    $pdo = null;
    $pdo = resetMigrationDatabase($server, $database);
    $freshSource = file_get_contents(__DIR__ . '/../database/database.sql');
    $schemaBegin = strpos($freshSource, 'CREATE TABLE VAI_TRO');
    $schemaEnd = strpos($freshSource, 'INSERT INTO VAI_TRO');
    if ($schemaBegin === false || $schemaEnd === false || $schemaBegin >= $schemaEnd) {
        throw new RuntimeException('Cannot identify safe fresh schema-only region.');
    }
    runMigrationSql($pdo, substr($freshSource, $schemaBegin, $schemaEnd - $schemaBegin));
    $pdo->exec("INSERT INTO DANH_MUC (TenDanhMuc) VALUES ('Test')");
    $pdo->exec("INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham) VALUES (1, 'Test')");
    $pdo->exec("INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon) VALUES (1, 'Fresh', 100000, 10)");
    $pdo->exec("INSERT INTO DON_HANG (HoTenNguoiNhan, SoDienThoai, DiaChiGiao) VALUES ('Test', '0900000000', 'Test')");
    $pdo->exec('INSERT INTO CHI_TIET_DON_HANG (MaDonHang, MaQuyCach, SoLuong, DonGiaGoc, DonGia, ThanhTien) VALUES (1, 1, 2, 100000, 100000, 200000)');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [10]
        && (int) $pdo->query('SELECT DaTruKho FROM DON_HANG WHERE MaDonHang = 1')->fetchColumn() === 0,
        'Schema mới có đơn chờ không bị xem là đơn cũ để cộng kho');
    runMigrationSql($pdo, $migration);
    migrationExpect(migrationStock($pdo) === [10], 'Chạy migration hai lần trên schema mới không đổi tồn');
    order_change_status($pdo, 1, 1, 'admin');
    migrationExpect(migrationStock($pdo) === [8], 'Schema mới sau migration vẫn xác nhận đơn và trừ tồn đúng');

    echo "\nSUCCESS: $count migration assertions on " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ".\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    $failed = true;
} finally {
    if ($created && $server instanceof PDO) {
        $server->exec('DROP DATABASE `' . $database . '`');
    }
}
exit($failed ? 1 : 0);
