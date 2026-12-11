<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/catalog_browse.php';
$categories = [
 ['MaDanhMuc'=>1,'TenDanhMuc'=>'Laptop','NhomDanhMuc'=>'LAPTOP'],
 ['MaDanhMuc'=>2,'TenDanhMuc'=>'Chuột','NhomDanhMuc'=>'PHU_KIEN'],
 ['MaDanhMuc'=>3,'TenDanhMuc'=>'Bàn phím','NhomDanhMuc'=>'PHU_KIEN'],
 ['MaDanhMuc'=>4,'TenDanhMuc'=>'Tai nghe','NhomDanhMuc'=>'PHU_KIEN'],
 ['MaDanhMuc'=>5,'TenDanhMuc'=>'Phụ kiện','NhomDanhMuc'=>'PHU_KIEN'],
];
$products = [
 $categories[0]+['MaSanPham'=>1,'ThuongHieu'=>'ASUS','NhuCau'=>'gaming,office'],
 $categories[0]+['MaSanPham'=>2,'ThuongHieu'=>'Lenovo','NhuCau'=>'office'],
 $categories[1]+['MaSanPham'=>3,'ThuongHieu'=>'Logitech'],
 $categories[2]+['MaSanPham'=>4,'ThuongHieu'=>'AKKO'],
 $categories[4]+['MaSanPham'=>5,'ThuongHieu'=>'Baseus'],
];
$options=laptech_filter_catalog_options($products,$categories);
$count=0;
function check(mixed $expected,mixed $actual,string $msg): void {global $count;if($expected!==$actual)throw new RuntimeException($msg.' '.var_export($actual,true));$count++;echo "PASS: $msg\n";}
function state(array $input,string $q=''): array {global $options,$categories;return laptech_filter_state(laptech_browse_input($input,$q),$options,$categories);}
function ids(array $s): array {global $products;return array_column(array_column(laptech_filter_products($products,[],[],$s),'product'),'MaSanPham');}
check('laptop',state([])['kind'],'Default home tab Laptop');
check('all',state([],'chuot')['kind'],'Global keyword search');
check('all',state(['kind'=>'all'])['kind'],'Explicit all remains all');
check('accessory',state(['category'=>'2'])['kind'],'Legacy category link');
check([1,2],ids(state([])),'Home only laptop');
check([3,4,5],ids(state(['kind'=>'accessory'])),'All accessory products retained');
check(['asus'=>'ASUS','lenovo'=>'Lenovo'],laptech_browse_brands($products,'laptop'),'Laptop brands only');
check(['akko'=>'AKKO','baseus'=>'Baseus','logitech'=>'Logitech'],laptech_browse_brands($products,'accessory'),'Accessory brands only');
$s=state(['kind'=>'laptop']);$s=state(laptech_browse_toggle($s,'brand',['asus'],''));check([1],ids($s),'Brand toggle');
$s=state(laptech_browse_toggle($s,'brand',['lenovo'],''));check([1,2],ids($s),'OR within brands');
$s=state(laptech_browse_toggle($s,'need',['gaming'],''));check([1],ids($s),'AND brand + need');
$s=state(laptech_browse_toggle($s,'need',['office'],''));check([1,2],ids($s),'OR within needs');
$s=state(laptech_browse_toggle($s,'brand',['asus'],''));check([2],ids($s),'Toggle selected brand off');
check(['kind'=>'accessory','q'=>'chuot'],laptech_browse_reset('accessory','chuot'),'Switch tab resets filters but preserves keyword');
$s=state(['kind'=>'all','brand'=>['asus']]);$tags=laptech_browse_tags($s,$options,'',[]);check('all',$tags[0]['query']['kind'],'Removing last tag keeps all');
check('all',state($tags[0]['query'])['kind'],'Global clear tag not reset to Laptop');
$s=state(['kind'=>'accessory','cpu'=>['core_i5'],'ram'=>['16'],'need'=>['gaming']]);check([], $s['ram'],'Server resets laptop config on accessory');
$s=state(laptech_browse_toggle($s,'accessory',[2,3],''));check([3,4],ids($s),'Multiple accessory types');
$s=state(laptech_browse_toggle($s,'accessory',[2,3],''));check([3,4,5],ids($s),'Remove all chosen types');
check([],laptech_browse_tags(state(['kind'=>'laptop','sort'=>'price_asc']),$options,'',[]),'No redundant kind/sort tags');

echo "All $count quick browse checks passed.\n";
