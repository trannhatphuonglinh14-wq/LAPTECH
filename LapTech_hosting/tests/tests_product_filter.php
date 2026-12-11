<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/product_filter.php';
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$categories = [
    ['MaDanhMuc' => 1, 'TenDanhMuc' => 'Laptop', 'NhomDanhMuc' => 'LAPTOP'],
    ['MaDanhMuc' => 2, 'TenDanhMuc' => 'Chuột', 'NhomDanhMuc' => 'PHU_KIEN'],
    ['MaDanhMuc' => 3, 'TenDanhMuc' => 'Bàn phím', 'NhomDanhMuc' => 'PHU_KIEN'],
];
function fp(int $id, int $cat, string $brand, string $need, int $sold, string $name): array {
    global $categories;
    return array_merge($categories[$cat - 1], ['MaSanPham' => $id, 'ThuongHieu' => $brand, 'NhuCau' => $need, 'SoLuongDaBan' => $sold, 'TenSanPham' => $name]);
}
function fv(int $id, float $base, int $stock, ?string $cpu = null, ?int $ram = null, ?int $disk = null, int $visible = 1): array {
    return ['MaQuyCach' => $id, 'GiaBan' => $base, 'SoLuongTon' => $stock, 'CPU' => $cpu, 'RAMGB' => $ram, 'OCungGB' => $disk, 'TrangThai' => $visible];
}
$products = [fp(1,1,'ASUS','office,portable',6,'ASUS Demo'),fp(2,1,'Lenovo','office,gaming',12,'Lenovo Demo'),fp(3,1,'Dell','graphics',2,'Dell Demo'),fp(4,2,'Logitech','',20,'Logitech Mouse'),fp(5,3,'MCHOSE','',0,'MCHOSE Keyboard'),fp(6,1,'Apple','portable',1,'MacBook Demo'),fp(7,1,'HP','office',0,'HP Demo'),fp(8,1,'HP','office',3,'HP no variant')];
$variants = [
    1 => [fv(11,14000000,8,'core_i5',8,256),fv(12,18000000,3,'core_i5',16,512),fv(13,19000000,0,'core_i7',32,1024)],
    2 => [fv(21,19000000,5,'ryzen_5',16,512),fv(22,28000000,0,'ryzen_7',32,1024)],
    3 => [fv(31,27000000,4,'core_i7',32,1024)],
    4 => [fv(41,400000,5)], 5 => [fv(51,1000000,0)],
    6 => [fv(61,25000000,1,'apple_m2',16,512)],
    7 => [fv(71,13000000,0,'core_i5',8,512),fv(72,15000000,50,'core_i7',16,512,0)],
];
$promos = [1 => [['LoaiGiam'=>'PHAN_TRAM','GiaTriGiam'=>5]], 3 => [['LoaiGiam'=>'SO_TIEN','GiaTriGiam'=>2700000]], 4 => [['LoaiGiam'=>'PHAN_TRAM','GiaTriGiam'=>15]], 6 => [['LoaiGiam'=>'SO_TIEN','GiaTriGiam'=>5000000]]];
$options = laptech_filter_catalog_options($products,$categories);
function state(array $input=[]): array { global $options,$categories; return laptech_filter_state($input,$options,$categories); }
function filtered(array $input=[], string $q=''): array { global $products,$variants,$promos; return laptech_filter_products(laptech_search_rank_products($products,$q),$variants,$promos,state($input)); }
function ids(array $rows): array { return array_column(array_column($rows,'product'),'MaSanPham'); }
$count = 0;
function eq(mixed $expected,mixed $actual,string $name): void {
    global $count;
    if ($expected !== $actual) throw new RuntimeException($name . ' expected=' . var_export($expected,true) . ' actual=' . var_export($actual,true));
    ++$count; echo "PASS: $name\n";
}
eq([4,2,1,8,3,6,5,7],ids(filtered()),'Default popularity by completed quantities; stable ties');
eq([2,1],ids(filtered(['kind'=>'laptop','brand'=>['asus','lenovo'],'ram'=>['16'],'price'=>['15to20'],'in_stock'=>'1'])),'OR brands, AND RAM, price, availability');
eq(12,filtered(['kind'=>'laptop','brand'=>['asus'],'ram'=>['16'],'price'=>['15to20']])[0]['offer']['variant']['MaQuyCach'],'Representative is matching variant, not cheapest unrelated variant');
eq([],ids(filtered(['brand'=>['asus'],'ram'=>['16'],'price'=>['under15']])),'Do not combine RAM on one variant and price on another');
eq([],ids(filtered(['brand'=>['asus'],'ram'=>['32'],'in_stock'=>'1'])),'Do not combine stock on one variant and RAM on another');
eq([2,1],ids(filtered(['brand'=>['asus','lenovo'],'cpu'=>['core_i5','ryzen_5'],'storage'=>['256','512']])),'OR CPU and disk groups independently');
eq([2,1,8,6,7],ids(filtered(['need'=>['office','portable']])),'OR multi-valued needs');
eq([4],ids(filtered(['kind'=>'accessory','ram'=>['16'],'need'=>['office'],'cpu'=>['core_i5'],'storage'=>['512'],'accessory'=>['2'],'brand'=>['logitech']])),'Accessory clears every laptop-only field');
eq([4,5],ids(filtered(['kind'=>'accessory','accessory'=>['2','3']])),'Accessory type OR');
eq([4],ids(filtered(['category'=>'2'])),'Legacy category links map to accessory type');
eq('laptop',state(['category'=>'1'])['kind'],'Legacy laptop category');
eq([6],ids(filtered(['brand'=>['macbook']])),'Apple and MacBook alias');
eq([4,2,1,3,6],ids(filtered(['in_stock'=>'1'])),'Availability excludes zero, missing and hidden variants');
eq([],ids(filtered(['brand'=>['hp'],'ram'=>['16']])),'Hidden variant is excluded');
eq([6,4,3,1,2,8,5,7],ids(filtered(['sort'=>'hot'])),'HOT sort by effective percent including fixed discount');
eq([4,5,7,1,2,6,3,8],ids(filtered(['sort'=>'price_asc'])),'Ascending effective price, null last');
eq([3,6,2,1,7,5,4,8],ids(filtered(['sort'=>'price_desc'])),'Descending effective price, null last');
eq(17100000.0,filtered(['brand'=>['asus'],'ram'=>['16']])[0]['price'],'Filter price is after promo');
eq(true,laptech_filter_matches_price(14999999.99,['under15']),'Under 15 boundary');
eq(false,laptech_filter_matches_price(15000000,['under15']),'15 does not match under 15');
eq(true,laptech_filter_matches_price(15000000,['15to20']),'15 inclusive');
eq(false,laptech_filter_matches_price(20000000,['15to20']),'20 not in 15 to 20');
eq(true,laptech_filter_matches_price(20000000,['20to25']),'20 inclusive');
eq(true,laptech_filter_matches_price(25000000,['20to25']),'25 inclusive');
eq(false,laptech_filter_matches_price(25000000,['over25']),'25 not over');
eq(true,laptech_filter_matches_price(25000000.01,['over25']),'Over 25 strictly');
eq(['asus'],state(['brand'=>['asus','asus',['bad'],'unknown']])['brand'],'Input deduplication and validation');
eq('popular',state(['sort'=>['bad']])['sort'],'Invalid sort falls back');
eq([],state(['kind'=>'accessory','ram'=>['16']])['ram'],'Server clears old state');
eq([],state(['kind'=>'laptop','accessory'=>['2']])['accessory'],'Server clears accessory selection');
eq([1],ids(filtered(['brand'=>['asus']],'asuss')),'Existing fuzzy keyword search combines with brand');
$tags = laptech_filter_tags(state(['kind'=>'laptop','brand'=>['asus','lenovo'],'ram'=>['16']]),$options,'demo');
$asusTag = array_values(array_filter($tags,static fn ($tag) => $tag['label']==='Hãng: ASUS'))[0];
eq(['lenovo'],$asusTag['query']['brand'],'Remove exactly one OR value');
eq(['16'],$asusTag['query']['ram'],'Remove brand preserves RAM');
eq('demo',$asusTag['query']['q'],'Remove tag preserves keyword');
eq([],laptech_filter_query(state(),''),'Reset all returns initial URL');
$errors = [];
eq(['CPU'=>'core_i5','RAMGB'=>16,'OCungGB'=>512],laptech_filter_admin_specs(['cpu'=>'core_i5','ram'=>'16','storage'=>'512'],$errors),'Validate admin specs');
eq([], $errors, 'Valid admin specs produce no errors');
echo "All $count filter checks passed.\n";
