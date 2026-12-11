<?php

declare(strict_types=1);

/** A business-rule failure that is safe to show to the customer or admin. */
final class OrderWorkflowException extends RuntimeException
{
}

/**
 * 0: waiting for admin, 1: confirmed, 2: completed, 3: cancelled, 4: returned,
 * 5: customer requested return and is waiting for admin approval.
 * Cancelled and returned orders cannot be reopened.
 */
function order_next_statuses(int $status, string $actor = 'admin'): array
{
    if ($actor === 'admin') {
        return match ($status) {
            0 => [1, 3],
            1 => [2, 3],
            5 => [4],
            default => [],
        };
    }

    if ($actor === 'customer') {
        return match ($status) {
            0, 1 => [3],
            2 => [5],
            default => [],
        };
    }

    return [];
}

/**
 * Account orders require their owner. Guest orders require the private token
 * issued at checkout; a numeric order ID or matching phone number is not proof.
 */
function order_customer_can_access(array $order, ?int $accountId, string $guestToken = ''): bool
{
    if (isset($order['MaTaiKhoan'])) {
        return $accountId !== null && $accountId > 0
            && (int) $order['MaTaiKhoan'] === $accountId;
    }

    $storedHash = $order['MaTraCuuHash'] ?? null;
    if (!is_string($storedHash) || preg_match('/\A[a-f0-9]{64}\z/D', $storedHash) !== 1
        || preg_match('/\A[a-f0-9]{64}\z/D', $guestToken) !== 1) {
        return false;
    }

    return hash_equals($storedHash, hash('sha256', $guestToken));
}

/**
 * The HTTP handler must authenticate an admin BEFORE passing actor='admin'.
 * Never pass a role or an account ID received from a browser to this function.
 *
 * Every transition locks its order, then variant rows in ascending ID order.
 * The status and DaTruKho flag are committed together with the inventory change.
 * A repeated POST therefore cannot deduct or restore the same stock twice.
 *
 * @return array{changed: bool, status: int, stock_changed: bool}
 */
function order_change_status(
    PDO $pdo,
    int $orderId,
    int $newStatus,
    string $actor,
    ?int $accountId = null,
    string $guestToken = '',
    string $reason = ''
): array {
    if (!in_array($actor, ['admin', 'customer'], true)) {
        throw new OrderWorkflowException('Người thực hiện không hợp lệ.');
    }
    $permittedTargets = $actor === 'admin' ? [1, 2, 3, 4] : [3, 5];
    if ($orderId <= 0 || !in_array($newStatus, $permittedTargets, true)) {
        throw new OrderWorkflowException('Mã đơn hoặc thao tác không hợp lệ.');
    }
    if ($pdo->inTransaction()) {
        throw new OrderWorkflowException('Không thể cập nhật đơn trong một giao dịch khác.');
    }

    $started = false;
    try {
        $pdo->beginTransaction();
        $started = true;

        $stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order || ($actor === 'customer'
            && !order_customer_can_access($order, $accountId, $guestToken))) {
            throw new OrderWorkflowException('Không tìm thấy đơn hàng hoặc bạn không có quyền thao tác.');
        }

        $oldStatus = (int) $order['TrangThai'];
        if (!array_key_exists('DaTruKho', $order) || $order['DaTruKho'] === null
            || !in_array((string) $order['DaTruKho'], ['0', '1'], true)) {
            throw new OrderWorkflowException('Dữ liệu đơn hàng cần được cập nhật trước khi xử lý. Vui lòng liên hệ quản trị viên.');
        }
        $wasDeducted = (int) $order['DaTruKho'] === 1;
        $expectedDeduction = in_array($oldStatus, [1, 2, 5], true);
        if (!in_array($oldStatus, [0, 1, 2, 3, 4, 5], true) || $wasDeducted !== $expectedDeduction) {
            throw new OrderWorkflowException('Trạng thái tồn kho của đơn chưa đồng bộ. Vui lòng liên hệ quản trị viên.');
        }

        // Check ownership and inventory invariants even when a POST is repeated.
        if ($newStatus === $oldStatus) {
            $pdo->commit();
            return ['changed' => false, 'status' => $oldStatus, 'stock_changed' => false];
        }
        if (!in_array($newStatus, order_next_statuses($oldStatus, $actor), true)) {
            throw new OrderWorkflowException('Đơn đã đổi trạng thái hoặc thao tác này không còn được phép. Vui lòng tải lại chi tiết đơn.');
        }

        $reason = trim($reason);
        if (in_array($newStatus, [3, 5], true)) {
            $length = preg_match_all('/./us', $reason);
            if ($reason === '' || $length === false || $length > 500) {
                throw new OrderWorkflowException($newStatus === 5
                    ? 'Vui lòng nhập lý do yêu cầu hoàn hàng, tối đa 500 ký tự.'
                    : 'Vui lòng nhập lý do hủy đơn, tối đa 500 ký tự.');
            }
        }
        if ($newStatus === 4 && $oldStatus === 5 && trim((string) ($order['LyDoHuyHoan'] ?? '')) === '') {
            throw new OrderWorkflowException('Yêu cầu hoàn hàng thiếu lý do của khách. Vui lòng kiểm tra dữ liệu đơn.');
        }

        $stmt = $pdo->prepare(
            'SELECT MaQuyCach, SoLuong FROM CHI_TIET_DON_HANG
             WHERE MaDonHang = ? ORDER BY MaQuyCach FOR UPDATE'
        );
        $stmt->execute([$orderId]);
        $lines = $stmt->fetchAll();
        if (!$lines) {
            throw new OrderWorkflowException('Đơn hàng không có sản phẩm hợp lệ để xử lý.');
        }
        $seen = [];
        foreach ($lines as $line) {
            $variantId = filter_var($line['MaQuyCach'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($line['SoLuong'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            if ($variantId === false || $quantity === false || isset($seen[$variantId])) {
                throw new OrderWorkflowException('Chi tiết đơn hàng không hợp lệ. Vui lòng liên hệ quản trị viên.');
            }
            $seen[$variantId] = true;
        }

        $stockChanged = false;
        $isDeducted = $wasDeducted;
        if ($newStatus === 1) {
            // A new order does not reserve inventory. Availability is checked
            // again here while the relevant variant rows are locked.
            $lock = $pdo->prepare(
                'SELECT qc.SoLuongTon, qc.TrangThai, sp.TenSanPham,
                        sp.TrangThai AS SPTrangThai, dm.TrangThai AS DMTrangThai
                 FROM QUY_CACH_SAN_PHAM qc
                 JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
                 JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
                 WHERE qc.MaQuyCach = ? FOR UPDATE'
            );
            $subtract = $pdo->prepare(
                'UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = SoLuongTon - ?
                 WHERE MaQuyCach = ? AND SoLuongTon >= ?'
            );
            foreach ($lines as $line) {
                $variantId = (int) $line['MaQuyCach'];
                $quantity = (int) $line['SoLuong'];
                $lock->execute([$variantId]);
                $variant = $lock->fetch();
                if (!$variant || (int) $variant['TrangThai'] !== 1
                    || (int) $variant['SPTrangThai'] !== 1 || (int) $variant['DMTrangThai'] !== 1) {
                    throw new OrderWorkflowException('Không thể xác nhận: có sản phẩm hoặc quy cách đã ngừng bán.');
                }
                if ((int) $variant['SoLuongTon'] < $quantity) {
                    throw new OrderWorkflowException('Không thể xác nhận: ' . $variant['TenSanPham']
                        . ' chỉ còn ' . (int) $variant['SoLuongTon'] . ', đơn yêu cầu ' . $quantity . '.');
                }
                $subtract->execute([$quantity, $variantId, $quantity]);
                if ($subtract->rowCount() !== 1) {
                    throw new OrderWorkflowException('Không đủ tồn kho để xác nhận đơn. Vui lòng kiểm tra lại.');
                }
            }
            $isDeducted = true;
            $stockChanged = true;
        } elseif (in_array($newStatus, [3, 4], true) && $wasDeducted) {
            // Hidden products/variants must still receive their stock back.
            $lock = $pdo->prepare('SELECT SoLuongTon FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ? FOR UPDATE');
            $restore = $pdo->prepare(
                'UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = SoLuongTon + ?
                 WHERE MaQuyCach = ? AND SoLuongTon <= ?'
            );
            foreach ($lines as $line) {
                $variantId = (int) $line['MaQuyCach'];
                $quantity = (int) $line['SoLuong'];
                $lock->execute([$variantId]);
                $variant = $lock->fetch();
                $largestCurrentStock = 2147483647 - $quantity;
                if (!$variant || (int) $variant['SoLuongTon'] < 0
                    || (int) $variant['SoLuongTon'] > $largestCurrentStock) {
                    throw new OrderWorkflowException('Không thể hoàn tồn kho cho đơn. Vui lòng liên hệ quản trị viên.');
                }
                $restore->execute([$quantity, $variantId, $largestCurrentStock]);
                if ($restore->rowCount() !== 1) {
                    throw new OrderWorkflowException('Không thể hoàn tồn kho cho đơn. Vui lòng thử lại.');
                }
            }
            $isDeducted = false;
            $stockChanged = true;
        }

        $fields = ['TrangThai = ?', 'DaTruKho = ?'];
        $values = [$newStatus, $isDeducted ? 1 : 0];
        if ($newStatus === 1) {
            $fields[] = 'NgayXacNhan = NOW()';
        }
        if ($newStatus === 3) {
            $fields[] = 'LyDoHuyHoan = ?';
            $fields[] = 'NguoiHuyHoan = ?';
            $fields[] = 'NgayHuyHoan = NOW()';
            $values[] = $reason;
            $values[] = $actor === 'admin' ? 'ADMIN' : 'KHACH_HANG';
        } elseif ($newStatus === 5) {
            // Customer requests a return. Inventory stays deducted until Admin approves.
            $fields[] = 'LyDoHuyHoan = ?';
            $fields[] = "NguoiHuyHoan = 'KHACH_HANG'";
            $fields[] = 'NgayYeuCauHoan = NOW()';
            $values[] = $reason;
        } elseif ($newStatus === 4) {
            // Only Admin can reach 4, and only from status 5. The customer's reason is preserved.
            $fields[] = 'NgayHuyHoan = NOW()';
        }
        $values[] = $orderId;
        $values[] = $oldStatus;
        $values[] = $wasDeducted ? 1 : 0;
        $stmt = $pdo->prepare(
            'UPDATE DON_HANG SET ' . implode(', ', $fields)
            . ' WHERE MaDonHang = ? AND TrangThai = ? AND DaTruKho = ?'
        );
        $stmt->execute($values);
        if ($stmt->rowCount() !== 1) {
            throw new OrderWorkflowException('Đơn hàng vừa thay đổi. Vui lòng tải lại và thử lại.');
        }
        $pdo->commit();

        return ['changed' => true, 'status' => $newStatus, 'stock_changed' => $stockChanged];
    } catch (Throwable $exception) {
        if ($started && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
