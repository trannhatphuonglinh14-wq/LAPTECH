<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/category_menu.php';
if (!defined('BASE_URL')) define('BASE_URL', '/LapTech_hosting');
$categories = [
    ['MaDanhMuc'=>1,'TenDanhMuc'=>'Laptop','NhomDanhMuc'=>'LAPTOP'],
    ['MaDanhMuc'=>2,'TenDanhMuc'=>'Chuột','NhomDanhMuc'=>'PHU_KIEN'],
    ['MaDanhMuc'=>3,'TenDanhMuc'=>'Bàn phím','NhomDanhMuc'=>'PHU_KIEN'],
    ['MaDanhMuc'=>4,'TenDanhMuc'=>'Tai nghe','NhomDanhMuc'=>'PHU_KIEN'],
    ['MaDanhMuc'=>5,'TenDanhMuc'=>'Phụ kiện','NhomDanhMuc'=>'PHU_KIEN'],
    ['MaDanhMuc'=>6,'TenDanhMuc'=>'Laptop ẩn','NhomDanhMuc'=>'LAPTOP','TrangThai'=>0],
    ['MaDanhMuc'=>7,'TenDanhMuc'=>'Chuột','NhomDanhMuc'=>'PHU_KIEN','TrangThai'=>0],
];
$products = [
    ['MaSanPham'=>1,'MaDanhMuc'=>1,'ThuongHieu'=>'ASUS'],
    ['MaSanPham'=>2,'MaDanhMuc'=>1,'ThuongHieu'=>'Lenovo'],
    ['MaSanPham'=>3,'MaDanhMuc'=>1,'ThuongHieu'=>'Apple'],
    ['MaSanPham'=>4,'MaDanhMuc'=>1,'ThuongHieu'=>'MacBook'],
    ['MaSanPham'=>5,'MaDanhMuc'=>1,'ThuongHieu'=>'asus'],
    ['MaSanPham'=>6,'MaDanhMuc'=>2,'ThuongHieu'=>'Logitech'],
    ['MaSanPham'=>7,'MaDanhMuc'=>5,'ThuongHieu'=>'Baseus'],
    ['MaSanPham'=>8,'MaDanhMuc'=>6,'ThuongHieu'=>'Hidden Brand'],
    ['MaSanPham'=>9,'MaDanhMuc'=>1,'ThuongHieu'=>'Hidden Product','TrangThai'=>0],
    ['MaSanPham'=>10,'MaDanhMuc'=>1,'ThuongHieu'=>''],
];
$count=0;
function verify(mixed $expected,mixed $actual,string $message): void {
    global $count;
    if ($expected !== $actual) throw new RuntimeException($message.' '.var_export($actual,true));
    $count++; echo "PASS: $message\n";
}
$menu=laptech_category_menu_data($categories,$products);
verify(['asus'=>'ASUS','lenovo'=>'Lenovo','macbook'=>'MacBook'],$menu['brands'],'Only active laptop brands, normalized and deduplicated');
verify(['Chuột'=>[2],'Bàn phím'=>[3],'Tai nghe'=>[4]],$menu['accessories'],'Exactly the three requested accessory types; generic legacy category omitted');
verify(['brands'=>[],'accessories'=>[]],laptech_category_menu_data([],[]),'Empty catalogue');

$u=laptech_category_menu_url(['kind'=>'laptop','brand'=>['asus']]);
verify('/LapTech_hosting/index.php?kind=laptop&brand%5B0%5D=asus#san-pham',$u,'URL targets real filter keys and no stale q');
$active=array_values(array_filter($categories,static fn($c)=>($c['TrangThai']??1)===1));
$validProducts=[];
foreach ($products as $p) {
    foreach ($active as $c) if ($p['MaDanhMuc']===$c['MaDanhMuc'] && ($p['TrangThai']??1)===1) $validProducts[]=array_merge($c,$p);
}
$options=laptech_filter_catalog_options($validProducts,$active);
function fromUrl(string $url): array { parse_str((string) parse_url($url,PHP_URL_QUERY),$input); return $input; }
$state=laptech_filter_state(fromUrl($u),$options,$active);
verify('laptop',$state['kind'],'Laptop menu selects laptop group');
verify(['asus'],$state['brand'],'Laptop menu selects chosen brand');
$state=laptech_filter_state(fromUrl(laptech_category_menu_url(['kind'=>'accessory','accessory'=>$menu['accessories']['Chuột']])),$options,$active);
verify('accessory',$state['kind'],'Accessory menu selects accessory group');
verify(['2'],$state['accessory'],'Mouse menu selects correct category ID');
$state=laptech_filter_state(fromUrl(laptech_category_menu_url(['kind'=>'accessory'])),$options,$active);
verify([],$state['accessory'],'View all accessories does not accidentally select one type');
verify([6,7],array_column(array_column(laptech_filter_products($validProducts,[],[],$state),'product'),'MaSanPham'),'Legacy hub is still visible in all accessories; no data loss');
echo "All $count category navigation checks passed.\n";
