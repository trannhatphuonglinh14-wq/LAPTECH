<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/catalog_browse.php';
set_error_handler(static function ($severity,$message,$file,$line) { throw new ErrorException($message,0,$severity,$file,$line); });
$categories=[];
foreach (['Laptop','Chuột','Bàn phím','Tai nghe','Phụ kiện'] as $i=>$name) $categories[]=['MaDanhMuc'=>$i+1,'TenDanhMuc'=>$name,'NhomDanhMuc'=>$i===0?'LAPTOP':'PHU_KIEN'];
$products=[];$variants=[];
foreach ([[1,'ASUS',17000000,4],[2,'Logitech',400000,5],[2,'MCHOSE',900000,4],[3,'Logitech',450000,3],[3,'AKKO',1200000,6],[4,'Logitech',600000,3],[4,'HyperX',900000,0],[5,'Baseus',800000,1],[2,'Razer',399999.6,2]] as $i=>$r) {
    [$cat,$brand,$price,$stock]=$r; $id=$i+1;
    $products[]=$categories[$cat-1]+['MaSanPham'=>$id,'ThuongHieu'=>$brand,'TenSanPham'=>$brand.' '.$id];
    $variants[$id]=[['MaQuyCach'=>$id*10,'GiaBan'=>$price,'SoLuongTon'=>$stock,'TrangThai'=>1]];
}
$variants[1][]=['MaQuyCach'=>11,'GiaBan'=>22000000,'SoLuongTon'=>0,'RAMGB'=>32,'TrangThai'=>1];
$variants[1][0]['RAMGB']=16;
$promos=[2=>[['LoaiGiam'=>'PHAN_TRAM','GiaTriGiam'=>10]]];
$options=laptech_filter_catalog_options($products,$categories);$options['price_ceiling']=laptech_filter_price_ceilings($products,$variants,$promos);
$count=0;
function ck(mixed $want,mixed $got,string $name):void{global $count;if($want!==$got)throw new RuntimeException($name.' '.var_export($got,true));++$count;echo "PASS: $name\n";}
function st(array $input):array{global $options,$categories;return laptech_filter_state($input,$options,$categories);}
function results(array $input):array{global $products,$variants,$promos;return laptech_filter_products($products,$variants,$promos,st($input));}
function ids(array $input):array{return array_column(array_column(results($input),'product'),'MaSanPham');}
ck(['all'=>22000000,'laptop'=>22000000,'accessory'=>1200000],$options['price_ceiling'],'Live tab price ceilings include all variants');
ck(450000,laptech_filter_price_input('450.000'),'Formatted VND');
ck(null,laptech_filter_price_input(['1']),'Reject array prices');
ck(null,laptech_filter_price_input('-5000'),'Reject negative prices');
ck(null,laptech_filter_price_input('3.5'),'Reject decimal money');
ck(null,laptech_filter_price_input('10000000000000'),'Reject integer overflow beyond schema');
ck([2,4,9],ids(['kind'=>'accessory','price_min'=>'360.000','price_max'=>'450.000']),'Inclusive effective prices incl. rounded display');
ck([2,4,9],ids(['kind'=>'accessory','price_min'=>'450000','price_max'=>'360000']),'Reverse bounds normalized');
ck([],ids(['kind'=>'accessory','price_max'=>'0']),'Zero upper bound is not ignored');
ck([2],ids(['kind'=>'accessory','price_max'=>'360000']),'Upper-only bound');
ck([3,5,7,8],ids(['kind'=>'accessory','price_min'=>'800000']),'Lower-only bound');
ck([1],ids(['kind'=>'laptop','price_min'=>'20000000','ram'=>['32']]),'Price and RAM on same variant');
ck([],ids(['kind'=>'laptop','price_min'=>'20000000','ram'=>['16']]),'No cross-variant matches');
ck([],ids(['kind'=>'laptop','price_min'=>'20000000','in_stock'=>'1']),'No cross-variant stock matches');
ck(null,st(['kind'=>'accessory','price_min'=>'0','price_max'=>'1200000'])['price_max'],'Full slider resets upper price');
ck([],st(['kind'=>'accessory','price'=>['under15'],'price_min'=>'0','price_max'=>'1200000'])['price'],'New range replaces old presets');
ck([2,4,5],ids(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech']]),'Mouse Logitech does not filter keyboards');
ck([2,5],ids(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech','keyboard:akko']]),'Scoped OR across types');
ck([2,3,5],ids(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech','mouse:mchose','keyboard:akko']]),'OR within one type');
ck([2,4],ids(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech','keyboard:logitech']]),'Same brand independently selected in two types');
ck([2],ids(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech','keyboard:akko'],'price_max'=>'400000']),'Price AND scoped brands');
ck([],st(['kind'=>'accessory','accessory'=>['3'],'accessory_brand'=>['mouse:logitech']])['accessory_brand'],'Stale brand discarded');
ck([],st(['kind'=>'accessory','accessory'=>['2'],'accessory_brand'=>['mouse:akko','bad']])['accessory_brand'],'Invalid brand scoped to wrong type discarded');
ck([],st(['kind'=>'laptop','accessory'=>['2'],'accessory_brand'=>['mouse:logitech']])['accessory_brand'],'Scope removed when laptop selected');
$s=st(['kind'=>'accessory','accessory'=>['2','3'],'accessory_brand'=>['mouse:logitech','keyboard:akko'],'price_max'=>'1000000']);
$q=laptech_browse_toggle($s,'accessory',[2],'',$options);ck(['keyboard:akko'],$q['accessory_brand'],'Deselect mouse removes only mouse brands');ck(1000000,$q['price_max'],'Deselect type retains price');
$q=laptech_browse_toggle(st($q),'accessory',[3],'',$options);ck(false,isset($q['accessory_brand']),'Deselect last type removes all scopes');
$tags=laptech_browse_tags($s,$options,'',[]);
$t=array_values(array_filter($tags,fn($x)=>str_starts_with($x['label'],'Giá:')))[0];ck(false,isset($t['query']['price_max']),'Price tag removes range');ck(['mouse:logitech','keyboard:akko'],$t['query']['accessory_brand'],'Price tag retains brands');
$t=array_values(array_filter($tags,fn($x)=>$x['label']==='Hãng: Chuột: Logitech'))[0];ck(['keyboard:akko'],$t['query']['accessory_brand'],'Scoped tag removes only its brand');
$menu=laptech_category_menu_data($categories,$products);
$rows=laptech_browse_accessory_rows($products,$menu['accessories'],$s);
ck(['Chuột','Bàn phím'],array_keys($rows),'Only selected type rows displayed');
ck(['mouse:logitech'=>'Logitech','mouse:mchose'=>'MCHOSE','mouse:razer'=>'Razer'],$rows['Chuột'],'Correct brands for mouse');
ck(['keyboard:akko'=>'AKKO','keyboard:logitech'=>'Logitech'],$rows['Bàn phím'],'Correct brands for keyboard');
ck([],laptech_browse_accessory_rows($products,$menu['accessories'],st(['kind'=>'accessory'])),'No rows before selection');
echo "All $count price and scoped brand checks passed.\n";
