<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';
require_customer();

$pdo = db();
$lineId = (int) ($_POST['line_id'] ?? $_GET['line_id'] ?? 0);
$accountId = (int) current_user()['id'];
$stmt = $pdo->prepare(
    "SELECT ct.MaChiTiet, ct.MaDonHang, dh.TrangThai AS TrangThaiDon,
            sp.MaSanPham, sp.TenSanPham, qc.TenQuyCach, qc.MauSac,
            dg.MaDanhGia
     FROM CHI_TIET_DON_HANG ct
     JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
     JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
     JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
     LEFT JOIN DANH_GIA dg ON dg.MaChiTiet = ct.MaChiTiet
     WHERE ct.MaChiTiet = ? AND dh.MaTaiKhoan = ?"
);
$stmt->execute([$lineId, $accountId]);
$line = $stmt->fetch();

if (!$line || (int) $line['TrangThaiDon'] !== 2) {
    flash('error', 'Chỉ được đánh giá sản phẩm từ đơn đã hoàn thành của chính bạn.');
    redirect('pages/account.php');
}
if ($line['MaDanhGia'] !== null) {
    flash('info', 'Dòng sản phẩm này đã có đánh giá; không gửi trùng lần thứ hai.');
    redirect('pages/order_detail.php?id=' . (int) $line['MaDonHang']);
}

$errors = [];
$stars = 5;
$comment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stars = filter_var($_POST['stars'] ?? null, FILTER_VALIDATE_INT);
    $comment = trim((string) ($_POST['comment'] ?? ''));

    if ($stars === false || $stars < 1 || $stars > 5) {
        $errors[] = 'Số sao phải là số nguyên từ 1 đến 5.';
    }
    if (text_length($comment) > 1000) {
        $errors[] = 'Nội dung đánh giá không được vượt quá 1000 ký tự.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Khóa đơn trước chi tiết, cùng thứ tự với hủy/hoàn đơn.
            // Trang có thể đã mở từ trước khi khách hoàn hàng ở một tab khác.
            $lockedOrder = $pdo->prepare(
                'SELECT MaTaiKhoan, TrangThai FROM DON_HANG WHERE MaDonHang = ? FOR UPDATE'
            );
            $lockedOrder->execute([(int) $line['MaDonHang']]);
            $orderNow = $lockedOrder->fetch();
            if (!$orderNow || (int) $orderNow['MaTaiKhoan'] !== $accountId
                || (int) $orderNow['TrangThai'] !== 2) {
                throw new OrderWorkflowException('Đơn không còn ở trạng thái đã hoàn thành. Không thể gửi đánh giá từ biểu mẫu cũ.');
            }

            $lockedLine = $pdo->prepare(
                'SELECT MaChiTiet FROM CHI_TIET_DON_HANG
                 WHERE MaChiTiet = ? AND MaDonHang = ? FOR UPDATE'
            );
            $lockedLine->execute([$lineId, (int) $line['MaDonHang']]);
            if (!$lockedLine->fetch()) {
                throw new OrderWorkflowException('Không tìm thấy sản phẩm trong đơn hàng này.');
            }

            $existingReview = $pdo->prepare(
                'SELECT MaDanhGia FROM DANH_GIA WHERE MaChiTiet = ? FOR UPDATE'
            );
            $existingReview->execute([$lineId]);
            if ($existingReview->fetch()) {
                throw new OrderWorkflowException('Dòng sản phẩm này đã có đánh giá; không gửi trùng lần thứ hai.');
            }

            // Unique (MaChiTiet) vẫn bảo vệ dữ liệu ở cấp database.
            $stmt = $pdo->prepare(
                'INSERT INTO DANH_GIA (MaTaiKhoan, MaChiTiet, SoSao, NoiDung, TrangThai)
                 VALUES (?, ?, ?, ?, 0)'
            );
            $stmt->execute([$accountId, $lineId, $stars, $comment ?: null]);
            $pdo->commit();
            flash('success', 'Đã gửi đánh giá, vui lòng chờ Admin duyệt để hiển thị công khai.');
            redirect('pages/order_detail.php?id=' . (int) $line['MaDonHang']);
        } catch (OrderWorkflowException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $exception->getMessage());
            redirect('pages/order_detail.php?id=' . (int) $line['MaDonHang']);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('LAPTECH review: ' . $exception->getMessage());
            if ($exception->getCode() === '23000') {
                $errors[] = 'Dòng sản phẩm này đã được đánh giá trước đó.';
            } else {
                $errors[] = 'Chưa thể lưu đánh giá. Vui lòng tải lại trang và thử lại.';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('LAPTECH review: ' . $exception->getMessage());
            $errors[] = 'Chưa thể lưu đánh giá. Vui lòng thử lại sau.';
        }
    }
}

$pageTitle = 'Đánh giá sản phẩm đã mua - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-wrap">
    <div class="container">
        <div class="auth-card profile-card">
            <span class="badge">Đơn #<?= (int) $line['MaDonHang'] ?> · Đã hoàn thành</span>
            <h1>Đánh giá sản phẩm</h1>
            <p><b><?= e($line['TenSanPham']) ?></b></p>
            <p class="meta"><?= e($line['TenQuyCach']) ?> · <?= e($line['MauSac'] ?? '') ?></p>
            <p class="sub">Mỗi dòng đơn được đánh giá một lần. Bài đánh giá chỉ hiển thị công khai sau khi Admin duyệt.</p>

            <?php foreach ($errors as $error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="line_id" value="<?= $lineId ?>">
                <div class="form-group">
                    <label for="review-stars">Mức độ hài lòng</label>
                    <select id="review-stars" class="form-select" name="stars" required>
                        <?php for ($star = 5; $star >= 1; --$star): ?>
                            <option value="<?= $star ?>" <?= $stars === $star ? 'selected' : '' ?>><?= str_repeat('★', $star) ?> (<?= $star ?>/5)</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="review-comment">Nhận xét (không bắt buộc, tối đa 1000 ký tự)</label>
                    <textarea id="review-comment" class="form-textarea" name="comment" maxlength="1000" rows="5" placeholder="Chia sẻ trải nghiệm sau khi mua..."><?= e($comment) ?></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Gửi đánh giá</button>
                    <a class="btn btn-outline" href="<?= e(url('pages/order_detail.php?id=' . (int)$line['MaDonHang'])) ?>">Quay lại đơn</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
