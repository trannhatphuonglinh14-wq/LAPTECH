<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

/**
 * Mỗi tài khoản có một giỏ lưu trên MySQL; giỏ vãng lai không lưu ở đây.
 */
function account_cart_id(PDO $pdo, int $accountId): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO GIO_HANG (MaTaiKhoan)
         VALUES (?)
         ON DUPLICATE KEY UPDATE MaGioHang = LAST_INSERT_ID(MaGioHang)'
    );
    $stmt->execute([$accountId]);

    return (int) $pdo->lastInsertId();
}

function account_cart_lines(PDO $pdo, int $accountId): array
{
    $stmt = $pdo->prepare(
        'SELECT ct.MaQuyCach AS variantId, ct.SoLuong AS quantity
         FROM CHI_TIET_GIO_HANG ct
         JOIN GIO_HANG gh ON gh.MaGioHang = ct.MaGioHang
         WHERE gh.MaTaiKhoan = ?
         ORDER BY ct.MaQuyCach'
    );
    $stmt->execute([$accountId]);

    return array_map(
        static fn (array $row): array => [
            'variantId' => (int) $row['variantId'],
            'quantity' => (int) $row['quantity'],
        ],
        $stmt->fetchAll()
    );
}

/**
 * Giá và tồn được lấy lại từ MySQL, không bao giờ tin giá trong localStorage.
 * Giữ những quy cách bị ẩn trong kết quả để giao diện có thể báo lỗi.
 */
function cart_variant_details(PDO $pdo, array $variantIds, string $role): array
{
    $ids = array_values(array_unique(array_filter(
        array_map('intval', $variantIds),
        static fn (int $id): bool => $id > 0
    )));

    if (!$ids) {
        return [];
    }

    if (count($ids) > 100) {
        throw new RuntimeException('Giỏ hàng vượt quá 100 quy cách.');
    }

    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT qc.MaQuyCach, qc.MaSanPham, qc.TenQuyCach, qc.MauSac,
                qc.GiaBan, qc.SoLuongTon, qc.TrangThai,
                sp.TenSanPham, sp.HinhAnh, sp.TrangThai AS SPTrangThai,
                dm.TrangThai AS DMTrangThai, dm.TenDanhMuc, dm.NhomDanhMuc
         FROM QUY_CACH_SAN_PHAM qc
         JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
         JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
         WHERE qc.MaQuyCach IN ($placeholders)"
    );
    $stmt->execute($ids);

    $details = [];

    foreach ($stmt->fetchAll() as $row) {
        $available =
            (int) $row['TrangThai'] === 1 &&
            (int) $row['SPTrangThai'] === 1 &&
            (int) $row['DMTrangThai'] === 1;

        $basePrice = (float) $row['GiaBan'];
        $promo = $available
            ? best_promotion($pdo, (int) $row['MaSanPham'], $basePrice, $role)
            : null;

        $details[(int) $row['MaQuyCach']] = [
            'variantId' => (int) $row['MaQuyCach'],
            'productId' => (int) $row['MaSanPham'],
            'name' => $row['TenSanPham'],
            'variantName' => $row['TenQuyCach'],
            'color' => $row['MauSac'],
            'image' => laptech_product_image($row),
            'basePrice' => $basePrice,
            'salePrice' => (float) ($promo['GiaSauGiam'] ?? $basePrice),
            'stock' => (int) $row['SoLuongTon'],
            'available' => $available,
            'message' => $available
                ? ''
                : 'Sản phẩm hoặc quy cách hiện không còn được bán.',
        ];
    }

    return $details;
}

function account_cart_hydrated(PDO $pdo, int $accountId, string $role): array
{
    $lines = account_cart_lines($pdo, $accountId);
    $details = cart_variant_details(
        $pdo,
        array_column($lines, 'variantId'),
        $role
    );

    $result = [];

    foreach ($lines as $line) {
        $id = $line['variantId'];

        if (!isset($details[$id])) {
            continue;
        }

        $result[] = array_merge($details[$id], [
            'quantity' => $line['quantity'],
        ]);
    }

    return $result;
}

function account_cart_check_variant(PDO $pdo, int $variantId, int $quantity): void
{
    if ($variantId <= 0 || $quantity < 1 || $quantity > 999) {
        throw new RuntimeException('Mã quy cách hoặc số lượng không hợp lệ.');
    }

    $stmt = $pdo->prepare(
        'SELECT qc.SoLuongTon, qc.TrangThai, sp.TrangThai AS SPTrangThai,
                dm.TrangThai AS DMTrangThai
         FROM QUY_CACH_SAN_PHAM qc
         JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
         JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
         WHERE qc.MaQuyCach = ?
         FOR UPDATE'
    );
    $stmt->execute([$variantId]);
    $row = $stmt->fetch();

    if (!$row ||
        (int) $row['TrangThai'] !== 1 ||
        (int) $row['SPTrangThai'] !== 1 ||
        (int) $row['DMTrangThai'] !== 1) {
        throw new RuntimeException('Quy cách này đã ngừng bán.');
    }

    if ($quantity > (int) $row['SoLuongTon']) {
        throw new RuntimeException(
            'Số lượng yêu cầu vượt quá tồn kho hiện tại (' . $row['SoLuongTon'] . ').'
        );
    }
}

/**
 * Trình tự khóa thống nhất: GIO_HANG rồi đến QUY_CACH_SAN_PHAM.
 * Giỏ tài khoản không nhận MaTaiKhoan từ client; chỉ sử dụng ID trong PHP session.
 */
function account_cart_mutate(
    PDO $pdo,
    int $accountId,
    string $action,
    int $variantId = 0,
    int $quantity = 0,
    array $guestItems = []
): array {
    $skipped = 0;
    $pdo->beginTransaction();

    try {
        $cartId = account_cart_id($pdo, $accountId);

        $lock = $pdo->prepare(
            'SELECT MaGioHang FROM GIO_HANG WHERE MaGioHang = ? FOR UPDATE'
        );
        $lock->execute([$cartId]);

        if ($action === 'add') {
            if ($quantity < 1 || $quantity > 999) {
                throw new RuntimeException('Số lượng thêm không hợp lệ.');
            }

            $stmt = $pdo->prepare(
                'SELECT SoLuong FROM CHI_TIET_GIO_HANG
                 WHERE MaGioHang = ? AND MaQuyCach = ?'
            );
            $stmt->execute([$cartId, $variantId]);
            $current = (int) ($stmt->fetchColumn() ?: 0);
            $newQuantity = $current + $quantity;

            if ($current === 0) {
                $countStmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ?'
                );
                $countStmt->execute([$cartId]);
                if ((int) $countStmt->fetchColumn() >= 100) {
                    throw new RuntimeException('Giỏ tài khoản đã có 100 quy cách.');
                }
            }

            account_cart_check_variant($pdo, $variantId, $newQuantity);

            $stmt = $pdo->prepare(
                'INSERT INTO CHI_TIET_GIO_HANG (MaGioHang, MaQuyCach, SoLuong)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE SoLuong = VALUES(SoLuong)'
            );
            $stmt->execute([$cartId, $variantId, $newQuantity]);
        } elseif ($action === 'set') {
            account_cart_check_variant($pdo, $variantId, $quantity);
            $stmt = $pdo->prepare(
                'UPDATE CHI_TIET_GIO_HANG
                 SET SoLuong = ?
                 WHERE MaGioHang = ? AND MaQuyCach = ?'
            );
            $stmt->execute([$quantity, $cartId, $variantId]);

            if ($stmt->rowCount() === 0) {
                // Giữ hành vi idempotent khi người dùng nhập lại đúng số lượng.
                $exists = $pdo->prepare(
                    'SELECT 1 FROM CHI_TIET_GIO_HANG
                     WHERE MaGioHang = ? AND MaQuyCach = ?'
                );
                $exists->execute([$cartId, $variantId]);

                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('Quy cách không có trong giỏ tài khoản.');
                }
            }
        } elseif ($action === 'remove') {
            if ($variantId <= 0) {
                throw new RuntimeException('Mã quy cách không hợp lệ.');
            }

            $stmt = $pdo->prepare(
                'DELETE FROM CHI_TIET_GIO_HANG
                 WHERE MaGioHang = ? AND MaQuyCach = ?'
            );
            $stmt->execute([$cartId, $variantId]);
        } elseif ($action === 'merge') {
            if (count($guestItems) > 100) {
                throw new RuntimeException('Giỏ vãng lai vượt quá 100 quy cách.');
            }

            $incoming = [];
            foreach ($guestItems as $item) {
                if (!is_array($item)) {
                    $skipped++;
                    continue;
                }

                $id = filter_var($item['variantId'] ?? null, FILTER_VALIDATE_INT);
                $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

                if (!$id || $id <= 0 || !$qty || $qty < 1 || $qty > 999) {
                    $skipped++;
                    continue;
                }

                $incoming[$id] = ($incoming[$id] ?? 0) + $qty;
                if ($incoming[$id] > 999) {
                    throw new RuntimeException('Số lượng giỏ khách vượt mức 999. Vui lòng giảm trước khi gộp.');
                }
            }

            $details = cart_variant_details(
                $pdo,
                array_keys($incoming),
                current_role()
            );

            $existing = $pdo->prepare(
                'SELECT MaQuyCach, SoLuong FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ?'
            );
            $existing->execute([$cartId]);
            $existingMap = [];
            foreach ($existing->fetchAll() as $row) {
                $existingMap[(int) $row['MaQuyCach']] = (int) $row['SoLuong'];
            }
            $validIncomingIds = array_keys($details);
            $uniqueIds = array_unique(array_merge(array_keys($existingMap), $validIncomingIds));
            if (count($uniqueIds) > 100) {
                throw new RuntimeException('Sau khi gộp giỏ sẽ vượt quá 100 quy cách.');
            }

            foreach ($incoming as $id => $qty) {
                if (!isset($details[$id])) {
                    $skipped++;
                    continue;
                }

                if (($existingMap[$id] ?? 0) + $qty > 999) {
                    throw new RuntimeException(
                        'Tổng số lượng một quy cách vượt 999. Hãy giảm trước khi gộp.'
                    );
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO CHI_TIET_GIO_HANG (MaGioHang, MaQuyCach, SoLuong)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        SoLuong = SoLuong + VALUES(SoLuong)'
                );
                $stmt->execute([$cartId, $id, $qty]);
            }
        } elseif ($action !== 'use_saved') {
            throw new RuntimeException('Thao tác giỏ hàng không được hỗ trợ.');
        }

        $pdo->prepare('UPDATE GIO_HANG SET NgayCapNhat = NOW() WHERE MaGioHang = ?')
            ->execute([$cartId]);

        // Tạo dữ liệu trả về trước COMMIT để lỗi truy vấn có thể rollback.
        $resultItems = account_cart_hydrated($pdo, $accountId, current_role());
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }

    return [
        'items' => $resultItems,
        'skipped' => $skipped,
    ];
}
