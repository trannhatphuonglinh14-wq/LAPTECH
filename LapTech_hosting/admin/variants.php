<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
$pdo=db();
$pid=(int)($_GET['product_id']??0);
$s=$pdo->prepare('SELECT * FROM SAN_PHAM WHERE MaSanPham=?');
$s->execute([$pid]);
$p=$s->fetch();
if(!$p)redirect('admin/products.php');
$s=$pdo->prepare('SELECT * FROM QUY_CACH_SAN_PHAM WHERE MaSanPham=? ORDER BY MaQuyCach');
$s->execute([$pid]);
$rows=$s->fetchAll();
$pageTitle='Quản lý quy cách';
$active='products';
require __DIR__.'/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Quy cách: <?= e($p['TenSanPham']) ?>
    </h1>
    <p class="meta">Mỗi màu/phiên bản có giá và tồn kho riêng.</p>
</div>
<a class="btn btn-primary" href="<?= e(url('admin/variant_form.php?product_id='.$pid)) ?>">+ Thêm quy cách</a>
</div>
<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Tên quy cách</th>
                <th>Màu</th>
                <th>Giá</th>
                <th>Tồn</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php
            foreach($rows as $r):
            ?>
            <tr>
                <td>
                    <?= e($r['TenQuyCach']) ?>
                </td>
                <td>
                    <?= e($r['MauSac']) ?>
                </td>
                <td>
                    <b>
                        <?= money($r['GiaBan']) ?>
                    </b>
                </td>
                <td>
                    <?= (int)$r['SoLuongTon'] ?>
                </td>
                <td>
                    <span class="status <?= $r['TrangThai']?'on':'off' ?>">
                    <?= $r['TrangThai']?'Đang bán':'Ẩn' ?>
                </span>
            </td>
            <td>
                <div class="admin-actions">
                    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/variant_form.php?id='.$r['MaQuyCach'])) ?>">Sửa</a>
                    <form method="post" action="<?= e(url('admin/variant_delete.php')) ?>" onsubmit="return confirm('Xóa quy cách này?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['MaQuyCach'] ?>">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <button class="btn btn-danger btn-sm">Xóa</button>
                </form>
            </div>
        </td>
    </tr>
    <?php
    endforeach;
    ?>
</tbody>
</table>
</div>
<div style="margin-top:14px">
    <a class="btn btn-outline" href="<?= e(url('admin/products.php')) ?>">← Danh sách sản phẩm</a>
</div>
<?php
require __DIR__.'/_layout_bottom.php';
?>
