<?php

declare(strict_types=1);
require_once __DIR__ . '/product_filter.php';

/** Bulk load, no N+1 queries inside the product/variant rendering loop. */
function laptech_filter_load_catalog(PDO $pdo, string $role): array
{
    $products = $pdo->query(
        'SELECT sp.*, dm.TenDanhMuc, dm.NhomDanhMuc, COALESCE(sold.SoLuongDaBan, 0) AS SoLuongDaBan
         FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc
         LEFT JOIN (
             SELECT qc.MaSanPham, SUM(ct.SoLuong) AS SoLuongDaBan
             FROM CHI_TIET_DON_HANG ct
             JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang AND dh.TrangThai = 2
             JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
             GROUP BY qc.MaSanPham
         ) sold ON sold.MaSanPham = sp.MaSanPham
         WHERE sp.TrangThai = 1 AND dm.TrangThai = 1
         ORDER BY dm.MaDanhMuc, sp.TenSanPham, sp.MaSanPham'
    )->fetchAll();
    $variants = [];
    $rows = $pdo->query(
        'SELECT qc.* FROM QUY_CACH_SAN_PHAM qc
         JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham AND sp.TrangThai = 1
         JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc AND dm.TrangThai = 1
         WHERE qc.TrangThai = 1 ORDER BY qc.MaSanPham, qc.MaQuyCach'
    )->fetchAll();
    foreach ($rows as $row) $variants[(int) $row['MaSanPham']][] = $row;
    $promos = [];
    $targets = ['TAT_CA'];
    if (in_array($role, ['VANG_LAI', 'KHACH_THUONG', 'KHACH_VIP'], true)) $targets[] = $role;
    $placeholders = implode(',', array_fill(0, count($targets), '?'));
    $stmt = $pdo->prepare(
        "SELECT spkm.MaSanPham, km.* FROM SAN_PHAM_KHUYEN_MAI spkm
         JOIN KHUYEN_MAI km ON km.MaKhuyenMai = spkm.MaKhuyenMai
         JOIN SAN_PHAM sp ON sp.MaSanPham = spkm.MaSanPham AND sp.TrangThai = 1
         JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc AND dm.TrangThai = 1
         WHERE km.TrangThai = 1 AND NOW() BETWEEN km.NgayBatDau AND km.NgayKetThuc
           AND km.DoiTuongApDung IN ($placeholders)
         ORDER BY km.MaKhuyenMai"
    );
    $stmt->execute($targets);
    foreach ($stmt->fetchAll() as $row) $promos[(int) $row['MaSanPham']][] = $row;
    return [$products, $variants, $promos];
}
