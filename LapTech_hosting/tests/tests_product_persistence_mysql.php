<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/product_repository.php';

// Optional integration test. Uses an isolated random database, never touches the demo DB.
// Run with PHP CLI on WAMP with PDO MySQL and an account permitted to create/drop databases.
if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "SKIP: PDO MySQL is unavailable.\n");
    exit(77);
}
function persistence_connection(): PDO {
    return new PDO(getenv('LAPTECH_TEST_DSN') ?: 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4',
        getenv('LAPTECH_TEST_USER') ?: 'root', getenv('LAPTECH_TEST_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_PERSISTENT => false,
        ]);
}
function persistence_expect(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS: $label\n";
}
$schema = 'laptech_test_products_' . bin2hex(random_bytes(8));
$writer = persistence_connection();
$created = false;
try {
    $writer->exec("CREATE DATABASE `$schema` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $writer->exec("USE `$schema`");
    $source = file_get_contents(__DIR__ . '/../database/database.sql');
    // Extract CREATE TABLE only, including foreign keys; never execute DROP/USE/INSERT from demo file.
    preg_match_all('/^CREATE TABLE [A-Z_]+\s*\(.*?\) ENGINE\s*=\s*InnoDB;/ms', $source, $matches);
    if (count($matches[0]) !== 13) throw new RuntimeException('Expected 13 CREATE TABLE statements.');
    foreach ($matches[0] as $ddl) $writer->exec($ddl);
    $writer->exec("INSERT INTO DANH_MUC (NhomDanhMuc,TenDanhMuc) VALUES ('LAPTOP','Laptop'), ('PHU_KIEN','Chuot')");
    $writer->exec("INSERT INTO SAN_PHAM (MaDanhMuc,TenSanPham,ThuongHieu) VALUES (1,'Existing MSI','MSI')");
    $p = ['category'=>1,'brand'=>' msi ','name'=>'Persistence test laptop','image'=>'images/laptop.svg','description'=>null,'status'=>1,'needs'=>'office'];
    $v = ['name'=>'Standard','color'=>'Black','price'=>12345000,'stock'=>6,'CPU'=>'core_i5','RAMGB'=>16,'OCungGB'=>512];
    $id = laptech_save_product($writer, 0, $p, $v);
    $reader = persistence_connection();
    $reader->exec("USE `$schema`");
    $data = laptech_product_verify_committed($reader, laptech_product_database_identity($writer), $id, true);
    persistence_expect($data !== null && (int)$data['product']['MaSanPham'] === $id, 'Fresh MySQL connection sees product after COMMIT');
    persistence_expect($data['product']['ThuongHieu'] === 'MSI', 'Existing brand normalized');
    persistence_expect(count($data['variants']) === 1 && (int)$data['variants'][0]['SoLuongTon'] === 6, 'First variant committed with product');
    persistence_expect((float)$data['variants'][0]['GiaBan'] === 12345000.0, 'Correct price committed');
    $id2 = laptech_save_product($writer, 0, array_replace($p,['category'=>2,'name'=>'New brand mouse','brand'=>' New   Brand ']), $v);
    $data2 = laptech_product_readback($reader, $id2);
    persistence_expect($data2 !== null && $data2['product']['ThuongHieu'] === 'New Brand', 'New brand persisted in SAN_PHAM');
    // Force a constraint error in variant insertion. Product INSERT must roll back.
    $failed = false;
    try { laptech_save_product($writer, 0, array_replace($p,['name'=>'Must roll back']), array_replace($v,['stock'=>-1])); }
    catch (Throwable $e) { $failed = true; }
    persistence_expect($failed && (int)$reader->query("SELECT COUNT(*) FROM SAN_PHAM WHERE TenSanPham='Must roll back'")->fetchColumn() === 0, 'Failed variant rolls back product');
    persistence_expect((int)$reader->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE BINARY TABLE_SCHEMA = BINARY DATABASE() AND TABLE_TYPE = \'BASE TABLE\'')->fetchColumn() === 13, 'Schema still has exactly 13 tables');
} finally {
    if ($created) $writer->exec("DROP DATABASE `$schema`");
}
