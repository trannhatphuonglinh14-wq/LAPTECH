<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Integration tests against real MySQL/MariaDB InnoDB, including concurrent PDO clients.
 * Run: php tests/tests_order_workflow.php
 * Optional: LAPTECH_TEST_DSN='mysql:host=127.0.0.1;port=3306;charset=utf8mb4'
 *           LAPTECH_TEST_USER=root LAPTECH_TEST_PASSWORD='...'
 * Requires CREATE/DROP DATABASE. Creates a RANDOM laptech_test_orders_* schema,
 * imports ONLY CREATE TABLE statements, and drops that schema in finally.
 * It never imports database.sql's DROP DATABASE or touches laptop_store_demo.
 */

require_once __DIR__ . '/../includes/order_workflow.php';

function workflowPdo(?string $database = null): PDO
{
    $dsn = getenv('LAPTECH_TEST_DSN') ?: 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4';
    $pdo = new PDO($dsn, getenv('LAPTECH_TEST_USER') ?: 'root', getenv('LAPTECH_TEST_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($database !== null) {
        if (preg_match('/\Alaptech_test_orders_[a-f0-9]+\z/', $database) !== 1) {
            throw new RuntimeException('Unsafe test database name.');
        }
        $pdo->exec('USE `' . $database . '`');
    }
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 10');
    return $pdo;
}

// Separate processes avoid inheriting active PDO connections during concurrency tests.
if (($argv[1] ?? '') === '--worker') {
    $task = json_decode((string) fgets(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $pdo = workflowPdo($task['database']);
    echo "READY\n";
    fflush(STDOUT);
    fgets(STDIN); // Parent releases all workers after all have connected.
    try {
        $result = order_change_status($pdo, ...$task['arguments']);
        echo json_encode(['ok' => true, 'result' => $result], JSON_UNESCAPED_UNICODE) . "\n";
    } catch (OrderWorkflowException $exception) {
        echo json_encode(['ok' => false, 'error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    }
    exit;
}

function expect(bool $ok, string $name): void
{
    global $assertions;
    ++$assertions;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    echo 'PASS: ' . $name . "\n";
}

function rejected(callable $operation, string $name): void
{
    $failed = false;
    try {
        $operation();
    } catch (OrderWorkflowException $exception) {
        $failed = true;
    }
    expect($failed, $name);
}

function orderFixture(PDO $pdo, array $stocks, array $quantities, ?int $accountId = 1, ?array $sharedVariants = null): array
{
    $variants = $sharedVariants ?? [];
    if ($sharedVariants === null) {
        $stmt = $pdo->prepare('INSERT INTO QUY_CACH_SAN_PHAM (MaSanPham, TenQuyCach, GiaBan, SoLuongTon) VALUES (1, ?, 100000, ?)');
        foreach ($stocks as $stock) {
            $stmt->execute(['Test ' . bin2hex(random_bytes(4)), $stock]);
            $variants[] = (int) $pdo->lastInsertId();
        }
    }
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('INSERT INTO DON_HANG (MaTaiKhoan, HoTenNguoiNhan, SoDienThoai, DiaChiGiao, MaTraCuuHash) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$accountId, 'Khách kiểm thử', '0900000001', 'Địa chỉ kiểm thử', $accountId === null ? hash('sha256', $token) : null]);
    $id = (int) $pdo->lastInsertId();
    $line = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (MaDonHang, MaQuyCach, SoLuong, DonGiaGoc, DonGia, ThanhTien) VALUES (?, ?, ?, 100000, 100000, ?)');
    foreach ($variants as $index => $variant) {
        $line->execute([$id, $variant, $quantities[$index], 100000 * $quantities[$index]]);
    }
    return ['id' => $id, 'variants' => $variants, 'token' => $token];
}

function inventory(PDO $pdo, array $fixture): array
{
    $stmt = $pdo->prepare('SELECT SoLuongTon FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ?');
    $values = [];
    foreach ($fixture['variants'] as $id) {
        $stmt->execute([$id]);
        $values[] = (int) $stmt->fetchColumn();
    }
    return $values;
}

function persistedOrder(PDO $pdo, array $fixture): array
{
    $stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ?');
    $stmt->execute([$fixture['id']]);
    return $stmt->fetch();
}

function concurrentChanges(string $database, array $argumentLists): array
{
    $workers = [];
    foreach ($argumentLists as $arguments) {
        $command = [PHP_BINARY];
        if (php_ini_loaded_file()) {
            array_push($command, '-c', php_ini_loaded_file());
        }
        array_push($command, __FILE__, '--worker');
        $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot create concurrent PHP worker.');
        }
        fwrite($pipes[0], json_encode(['database' => $database, 'arguments' => $arguments]) . "\n");
        fflush($pipes[0]);
        stream_set_timeout($pipes[1], 15);
        $workers[] = [$process, $pipes];
    }
    foreach ($workers as [$process, $pipes]) {
        $ready = trim((string) fgets($pipes[1]));
        if ($ready !== 'READY') {
            throw new RuntimeException('Worker did not start: ' . $ready . stream_get_contents($pipes[2]));
        }
    }
    foreach ($workers as [$process, $pipes]) {
        fwrite($pipes[0], "GO\n");
        fclose($pipes[0]);
    }
    $outcomes = [];
    foreach ($workers as [$process, $pipes]) {
        $json = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new RuntimeException('Concurrent worker failed: ' . $json . $stderr);
        }
        $outcomes[] = json_decode(trim($json), true, 512, JSON_THROW_ON_ERROR);
    }
    return $outcomes;
}

$database = 'laptech_test_orders_' . bin2hex(random_bytes(6));
$assertions = 0;
$server = null;
$created = false;

try {
    $server = workflowPdo();
    $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created = true;
    $pdo = workflowPdo($database);
    $source = file_get_contents(__DIR__ . '/../database/database.sql');
    $begin = strpos($source, 'CREATE TABLE VAI_TRO');
    $end = strpos($source, 'INSERT INTO VAI_TRO');
    if ($begin === false || $end === false || $begin >= $end) {
        throw new RuntimeException('Cannot identify safe schema-only region.');
    }
    foreach (preg_split('/;\s*(?:\r?\n|$)/', substr($source, $begin, $end - $begin)) as $ddl) {
        if (trim($ddl) !== '') {
            $pdo->exec($ddl);
        }
    }
    $pdo->exec("INSERT INTO VAI_TRO (TenVaiTro) VALUES ('KHACH_THUONG')");
    $pdo->exec("INSERT INTO TAI_KHOAN (MaVaiTro, HoTen, MatKhau, SoDienThoai) VALUES (1, 'Khách 1', 'test', '0900000001'), (1, 'Khách 2', 'test', '0900000002')");
    $pdo->exec("INSERT INTO DANH_MUC (TenDanhMuc) VALUES ('Danh mục kiểm thử')");
    $pdo->exec("INSERT INTO SAN_PHAM (MaDanhMuc, TenSanPham) VALUES (1, 'Sản phẩm kiểm thử')");

    $f = orderFixture($pdo, [10, 5], [2, 3]);
    expect(inventory($pdo, $f) === [10, 5] && (int) persistedOrder($pdo, $f)['DaTruKho'] === 0, 'Đơn chờ chưa làm giảm tồn kho');
    $r = order_change_status($pdo, $f['id'], 1, 'admin');
    expect($r['changed'] && $r['stock_changed'] && inventory($pdo, $f) === [8, 2], 'Admin xác nhận trừ đúng số lượng từng quy cách');
    $order = persistedOrder($pdo, $f);
    expect((int) $order['TrangThai'] === 1 && (int) $order['DaTruKho'] === 1 && $order['NgayXacNhan'] !== null, 'Lưu cờ trừ kho và thời điểm xác nhận cùng trạng thái');
    $r = order_change_status($pdo, $f['id'], 1, 'admin');
    expect(!$r['changed'] && !$r['stock_changed'] && inventory($pdo, $f) === [8, 2], 'Gửi lại xác nhận không trừ kho lần hai');
    order_change_status($pdo, $f['id'], 2, 'admin');
    expect(inventory($pdo, $f) === [8, 2], 'Hoàn thành không trừ kho thêm');
    order_change_status($pdo, $f['id'], 5, 'customer', 1, '', 'Không còn nhu cầu');
    expect(inventory($pdo, $f) === [8, 2], 'Khách gửi yêu cầu hoàn chưa làm tăng tồn kho');
    $requested = persistedOrder($pdo, $f);
    expect((int) $requested['TrangThai'] === 5 && (int) $requested['DaTruKho'] === 1 && $requested['NguoiHuyHoan'] === 'KHACH_HANG' && $requested['LyDoHuyHoan'] === 'Không còn nhu cầu' && $requested['NgayYeuCauHoan'] !== null, 'Lưu yêu cầu hoàn và giữ cờ tồn kho đang trừ');
    order_change_status($pdo, $f['id'], 5, 'customer', 1, '', 'Gửi lại');
    expect(inventory($pdo, $f) === [8, 2], 'Gửi lại yêu cầu hoàn không thay đổi tồn kho');
    order_change_status($pdo, $f['id'], 4, 'admin');
    expect(inventory($pdo, $f) === [10, 5], 'Admin xác nhận hoàn mới cộng lại tồn kho');
    $returned = persistedOrder($pdo, $f);
    expect((int) $returned['TrangThai'] === 4 && (int) $returned['DaTruKho'] === 0 && $returned['NgayHuyHoan'] !== null, 'Xác nhận hoàn lưu trạng thái cuối và thời điểm xử lý');
    order_change_status($pdo, $f['id'], 4, 'admin');
    expect(inventory($pdo, $f) === [10, 5], 'Gửi lại xác nhận hoàn không tăng kho lần hai');
    rejected(fn () => order_change_status($pdo, $f['id'], 1, 'admin'), 'Đơn đã hoàn không được mở lại');

    $f = orderFixture($pdo, [7], [4]);
    order_change_status($pdo, $f['id'], 3, 'customer', 1, '', 'Đặt nhầm');
    expect(inventory($pdo, $f) === [7], 'Hủy đơn chờ không cộng hàng chưa từng trừ');
    order_change_status($pdo, $f['id'], 3, 'customer', 1, '', 'Gửi lại');
    expect(inventory($pdo, $f) === [7], 'Hủy đơn chờ lặp lại giữ nguyên kho');
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'customer', 2, '', 'Giả mạo'), 'Khách khác không được thao tác kể cả yêu cầu cùng trạng thái');

    $f = orderFixture($pdo, [7], [4]);
    order_change_status($pdo, $f['id'], 1, 'admin');
    order_change_status($pdo, $f['id'], 3, 'customer', 1, '', 'Đổi nhu cầu');
    expect(inventory($pdo, $f) === [7], 'Hủy đơn đã xác nhận trả lại tồn kho');
    order_change_status($pdo, $f['id'], 3, 'admin', null, '', 'Gửi lại từ admin');
    expect(inventory($pdo, $f) === [7], 'Admin gửi lại hủy sau khách không hoàn kho thêm');
    rejected(fn () => order_change_status($pdo, $f['id'], 5, 'customer', 1, '', 'Hoàn lại'), 'Đơn đã hủy không thể yêu cầu hoàn hàng');

    $f = orderFixture($pdo, [10, 1], [2, 3]);
    rejected(fn () => order_change_status($pdo, $f['id'], 1, 'admin'), 'Một quy cách thiếu hàng làm toàn đơn xác nhận thất bại');
    expect(inventory($pdo, $f) === [10, 1] && (int) persistedOrder($pdo, $f)['TrangThai'] === 0 && (int) persistedOrder($pdo, $f)['DaTruKho'] === 0 && !$pdo->inTransaction(), 'Rollback khôi phục dòng đã trừ và giữ đơn chờ');
    $pdo->prepare('UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = 3 WHERE MaQuyCach = ?')->execute([$f['variants'][1]]);
    order_change_status($pdo, $f['id'], 1, 'admin');
    expect(inventory($pdo, $f) === [8, 0], 'Xác nhận lại thành công sau khi bổ sung đủ tồn');

    foreach (['QUY_CACH_SAN_PHAM', 'SAN_PHAM', 'DANH_MUC'] as $table) {
        $f = orderFixture($pdo, [6], [2]);
        $column = ['QUY_CACH_SAN_PHAM' => 'MaQuyCach', 'SAN_PHAM' => 'MaSanPham', 'DANH_MUC' => 'MaDanhMuc'][$table];
        $id = $table === 'QUY_CACH_SAN_PHAM' ? $f['variants'][0] : 1;
        $pdo->prepare("UPDATE $table SET TrangThai = 0 WHERE $column = ?")->execute([$id]);
        rejected(fn () => order_change_status($pdo, $f['id'], 1, 'admin'), 'Không xác nhận hàng bị ẩn ở ' . $table);
        expect(inventory($pdo, $f) === [6], 'Xác nhận bị từ chối không trừ kho ở ' . $table);
        $pdo->prepare("UPDATE $table SET TrangThai = 1 WHERE $column = ?")->execute([$id]);
    }
    $f = orderFixture($pdo, [8], [3]);
    order_change_status($pdo, $f['id'], 1, 'admin');
    $pdo->prepare('UPDATE QUY_CACH_SAN_PHAM SET TrangThai = 0 WHERE MaQuyCach = ?')->execute([$f['variants'][0]]);
    order_change_status($pdo, $f['id'], 3, 'admin', null, '', 'Ngừng bán');
    expect(inventory($pdo, $f) === [8], 'Hủy vẫn hoàn tồn cho quy cách đã ẩn');

    $f = orderFixture($pdo, [5], [1]);
    rejected(fn () => order_change_status($pdo, $f['id'], 1, 'customer', 1), 'Khách không tự xác nhận đơn');
    rejected(fn () => order_change_status($pdo, $f['id'], 2, 'admin'), 'Không bỏ qua xác nhận để hoàn thành đơn');
    rejected(fn () => order_change_status($pdo, $f['id'], 5, 'customer', 1, '', 'Hoàn sớm'), 'Khách chỉ yêu cầu hoàn sau khi hoàn thành');
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'customer', 2, '', 'Sai chủ'), 'Khách không hủy đơn của tài khoản khác');
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'customer', 1, '', ''), 'Lý do hủy rỗng bị từ chối');
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'customer', 1, '', str_repeat('ế', 501)), 'Lý do quá 500 ký tự bị từ chối');
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'visitor', 1, '', 'Sai vai trò'), 'Vai trò không hợp lệ bị từ chối');
    rejected(fn () => order_change_status($pdo, 0, 3, 'admin', null, '', 'Sai mã'), 'Mã đơn không hợp lệ bị từ chối');
    $pdo->beginTransaction();
    rejected(fn () => order_change_status($pdo, $f['id'], 1, 'admin'), 'Không lồng vào giao dịch bên ngoài');
    expect($pdo->inTransaction(), 'Không rollback giao dịch của người gọi khi từ chối lồng giao dịch');
    $pdo->rollBack();
    expect(inventory($pdo, $f) === [5] && (int) persistedOrder($pdo, $f)['TrangThai'] === 0, 'Yêu cầu không hợp lệ giữ nguyên đơn và kho');
    order_change_status($pdo, $f['id'], 3, 'customer', 1, '', str_repeat('ế', 500));
    expect(preg_match_all('/./us', persistedOrder($pdo, $f)['LyDoHuyHoan']) === 500, 'Nhận đúng 500 ký tự Unicode');

    $guest = orderFixture($pdo, [4], [2], null);
    expect(!order_customer_can_access(persistedOrder($pdo, $guest), null, ''), 'Mã đơn khách vãng lai không đủ để truy cập');
    rejected(fn () => order_change_status($pdo, $guest['id'], 3, 'customer', null, str_repeat('a', 64), 'Token sai'), 'Token khách vãng lai sai không được hủy');
    expect(order_customer_can_access(persistedOrder($pdo, $guest), null, $guest['token']), 'Token khách vãng lai hợp lệ được truy cập');
    order_change_status($pdo, $guest['id'], 1, 'admin');
    order_change_status($pdo, $guest['id'], 3, 'customer', null, $guest['token'], 'Hủy đơn khách');
    expect(inventory($pdo, $guest) === [4], 'Khách vãng lai hủy bằng token và hoàn tồn đúng');
    rejected(fn () => order_change_status($pdo, $guest['id'], 3, 'customer', null, '', 'Lặp không có token'), 'Đơn khách đã hủy vẫn yêu cầu đúng token');
    $f = orderFixture($pdo, [4], [1]);
    $pdo->prepare('UPDATE DON_HANG SET MaTraCuuHash = ? WHERE MaDonHang = ?')->execute([hash('sha256', $f['token']), $f['id']]);
    expect(!order_customer_can_access(persistedOrder($pdo, $f), 2, $f['token']), 'Token không vượt qua quyền chủ sở hữu của đơn tài khoản');

    $f = orderFixture($pdo, [9], [2]);
    $pdo->prepare('UPDATE DON_HANG SET DaTruKho = 1 WHERE MaDonHang = ?')->execute([$f['id']]);
    rejected(fn () => order_change_status($pdo, $f['id'], 1, 'admin'), 'Từ chối đơn chờ có cờ trừ kho chưa được migration đồng bộ');
    expect(inventory($pdo, $f) === [9], 'Dữ liệu bất nhất không gây trừ kho thêm');

    $f = orderFixture($pdo, [3, 3], [1, 1]);
    order_change_status($pdo, $f['id'], 1, 'admin');
    $pdo->prepare('UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = 2147483647 WHERE MaQuyCach = ?')->execute([$f['variants'][1]]);
    rejected(fn () => order_change_status($pdo, $f['id'], 3, 'admin', null, '', 'Kiểm tra tràn số'), 'Chặn hoàn tồn vượt giới hạn số nguyên');
    expect(inventory($pdo, $f) === [2, 2147483647] && (int) persistedOrder($pdo, $f)['TrangThai'] === 1, 'Hoàn tồn lỗi rollback cả các dòng đã cộng');

    $f = orderFixture($pdo, [6], [2]);
    $results = concurrentChanges($database, [[$f['id'], 1, 'admin'], [$f['id'], 1, 'admin']]);
    expect(count(array_filter($results, fn ($r) => $r['ok'] && $r['result']['changed'])) === 1 && inventory($pdo, $f) === [4], 'Hai admin xác nhận cùng lúc chỉ trừ một lần');
    $f = orderFixture($pdo, [1], [1]);
    $f2 = orderFixture($pdo, [], [1], 1, $f['variants']);
    $results = concurrentChanges($database, [[$f['id'], 1, 'admin'], [$f2['id'], 1, 'admin']]);
    expect(count(array_filter($results, fn ($r) => $r['ok'])) === 1 && inventory($pdo, $f) === [0], 'Hai đơn tranh sản phẩm cuối: chỉ một đơn được xác nhận, kho không âm');
    $f = orderFixture($pdo, [8], [3]);
    concurrentChanges($database, [[$f['id'], 1, 'admin'], [$f['id'], 3, 'customer', 1, '', 'Hủy đồng thời']]);
    expect((int) persistedOrder($pdo, $f)['TrangThai'] === 3 && (int) persistedOrder($pdo, $f)['DaTruKho'] === 0 && inventory($pdo, $f) === [8], 'Khách hủy đồng thời admin xác nhận không làm tăng/giảm sai tồn');
    $f = orderFixture($pdo, [5], [2]);
    order_change_status($pdo, $f['id'], 1, 'admin');
    order_change_status($pdo, $f['id'], 2, 'admin');
    order_change_status($pdo, $f['id'], 5, 'customer', 1, '', 'Yêu cầu hoàn');
    $results = concurrentChanges($database, [[$f['id'], 4, 'admin'], [$f['id'], 4, 'admin']]);
    expect(count(array_filter($results, fn ($r) => $r['ok'] && $r['result']['changed'])) === 1 && inventory($pdo, $f) === [5], 'Hai admin xác nhận hoàn đồng thời chỉ cộng kho một lần');

    echo "\nSUCCESS: $assertions integration assertions on " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ".\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    $failed = true;
} finally {
    if ($created && $server instanceof PDO) {
        $server->exec('DROP DATABASE `' . $database . '`');
    }
}

exit(empty($failed) ? 0 : 1);
