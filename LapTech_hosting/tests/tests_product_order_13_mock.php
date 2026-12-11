<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/order_workflow.php';
require_once __DIR__ . '/../includes/product_repository.php';
require_once __DIR__ . '/../includes/catalog_browse.php';

/** Test actual repository/workflow with simulated SQL responses. Not an engine/integration test. */
class MemoryDb extends PDO {
    public array $products = [], $variants = [], $orders = [], $lines = [], $categories = [];
    public bool $failVariant = false;
    public bool $failCommit = false, $legacyBrand = false, $missingStock = false, $badEngine = false;
    public array $identity = ['db_name'=>'laptop_store_demo','server_name'=>'localhost','server_port'=>3306,'server_version'=>'MySQL mock','server_id'=>1,'table_case'=>1];
    public int $last = 0;
    private ?array $snapshot = null;
    public function __construct() {}
    public function beginTransaction(): bool { $this->snapshot = [$this->products,$this->variants,$this->orders,$this->last]; return true; }
    public function inTransaction(): bool { return $this->snapshot !== null; }
    public function commit(): bool { if ($this->failCommit) return false; $this->snapshot = null; return true; }
    public function rollBack(): bool { [$this->products,$this->variants,$this->orders,$this->last] = $this->snapshot; $this->snapshot = null; return true; }
    public function lastInsertId(?string $name = null): string|false { return (string)$this->last; }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        $stmt = $this->prepare($query); $stmt->execute(); return $stmt;
    }
    public function prepare(string $query, array $options = []): PDOStatement|false { return new MemoryStatement($this, preg_replace('/\s+/', ' ', trim($query))); }
}
class MemoryStatement extends PDOStatement {
    private array $rows = [];
    private int $count = 0;
    public function __construct(private MemoryDb $db, private string $sql) {}
    public function execute(?array $params = null): bool {
        $p = $params ?? []; $d = $this->db; $s = $this->sql; $this->rows = []; $this->count = 0;
        if (preg_match('/\b(?:THUONG_HIEU|MaThuongHieu)\b/i', $s)) {
            throw new RuntimeException('The 13-table repository must not access a separate brand table or FK.');
        }
        if (str_starts_with($s,'SELECT DATABASE() AS db_name')) {
            $this->rows = [$d->identity];
        } elseif (str_starts_with($s,'SELECT LOWER(t.TABLE_NAME) AS table_name')) {
            $tables = ['danh_muc'=>['madanhmuc','nhomdanhmuc','tendanhmuc'],
                'san_pham'=>['masanpham','madanhmuc','tensanpham','thuonghieu','hinhanh','mota','trangthai','nhucau'],
                'quy_cach_san_pham'=>['maquycach','masanpham','tenquycach','mausac','giaban','soluongton','trangthai','cpu','ramgb','ocunggb']];
            if ($d->legacyBrand) $tables['san_pham'][] = 'mathuonghieu';
            if ($d->missingStock) $tables['quy_cach_san_pham'] = array_diff($tables['quy_cach_san_pham'], ['soluongton']);
            foreach ($tables as $t=>$cols) foreach ($cols as $col) $this->rows[]=['table_name'=>$t,'engine'=>$d->badEngine?'MyISAM':'InnoDB','column_name'=>$col];
        } elseif (str_starts_with($s,'SELECT MaSanPham, TenSanPham, ThuongHieu, MaDanhMuc, TrangThai FROM SAN_PHAM')) {
            if (isset($d->products[$p[0]])) {
                $v=$d->products[$p[0]];
                $this->rows=[['MaSanPham'=>$p[0], 'TenSanPham'=>$v[2], 'ThuongHieu'=>$v[1], 'MaDanhMuc'=>$v[0], 'TrangThai'=>$v[5]]];
            }
        } elseif (str_starts_with($s,'SELECT MaQuyCach, TenQuyCach, GiaBan, SoLuongTon FROM QUY_CACH_SAN_PHAM')) {
            foreach ($d->variants as $vid=>$v) if ($v['MaSanPham']===$p[0]) $this->rows[]=['MaQuyCach'=>$vid,'TenQuyCach'=>$v['params'][1], 'GiaBan'=>$v['params'][3],'SoLuongTon'=>$v['SoLuongTon']];
        } elseif (str_starts_with($s,'SELECT NhomDanhMuc FROM DANH_MUC')) {
            if (isset($d->categories[$p[0]])) $this->rows = [[$d->categories[$p[0]]]];
        } elseif (str_starts_with($s,'SELECT MaSanPham FROM SAN_PHAM')) {
            if (isset($d->products[$p[0]])) $this->rows = [[$p[0]]];
        } elseif (str_starts_with($s,'SELECT ThuongHieu FROM SAN_PHAM')) {
            $products=$d->products; ksort($products);
            foreach ($products as $product) if ($product[1]!==null) $this->rows[]=['ThuongHieu'=>$product[1]];
        } elseif (str_starts_with($s,'SELECT sp.MaSanPham, sp.MaDanhMuc, sp.ThuongHieu')) {
            $products=$d->products; ksort($products);
            $names=[1=>'Laptop',2=>'Chuột',3=>'Bàn phím',4=>'Tai nghe',5=>'Laptop ẩn'];
            foreach ($products as $id=>$product) if ($product[1]!==null) $this->rows[]=[
                'MaSanPham'=>$id,'MaDanhMuc'=>$product[0],'ThuongHieu'=>$product[1],
                'TrangThai'=>$product[5],'TenDanhMuc'=>$names[$product[0]],
                'NhomDanhMuc'=>$d->categories[$product[0]],'DanhMucTrangThai'=>$product[0]===5?0:1];
        } elseif (str_starts_with($s,'INSERT INTO SAN_PHAM')) {
            $d->last++; $d->products[$d->last] = $p; $this->count = 1;
        } elseif (str_starts_with($s,'UPDATE SAN_PHAM SET')) {
            $id = array_pop($p); $d->products[$id] = $p; $this->count = 1;
        } elseif (str_starts_with($s,'INSERT INTO QUY_CACH_SAN_PHAM')) {
            if ($d->failVariant) throw new PDOException('simulated failure');
            $d->last++; $d->variants[$d->last] = ['MaSanPham'=>$p[0],'SoLuongTon'=>$p[4], 'TrangThai'=>1, 'SPTrangThai'=>1, 'DMTrangThai'=>1, 'TenSanPham'=>'test', 'params'=>$p]; $this->count = 1;
        } elseif (str_starts_with($s,'SELECT COUNT(*) FROM SAN_PHAM sp JOIN')) {
            $this->rows = [[count(array_filter($d->variants,fn($v)=>($v['MaSanPham']??null)===$p[0]))]];
        } elseif (str_starts_with($s,'SELECT COUNT(*) FROM SAN_PHAM')) {
            $this->rows = [[isset($d->products[$p[0]]) ? 1 : 0]];
        } elseif (str_starts_with($s,'SELECT * FROM DON_HANG')) {
            if (isset($d->orders[$p[0]])) $this->rows = [$d->orders[$p[0]]];
        } elseif (str_starts_with($s,'SELECT MaQuyCach, SoLuong FROM CHI_TIET_DON_HANG')) {
            $this->rows = $d->lines[$p[0]] ?? [];
        } elseif (str_starts_with($s,'SELECT qc.SoLuongTon') || str_starts_with($s,'SELECT SoLuongTon FROM QUY_CACH_SAN_PHAM')) {
            if (isset($d->variants[$p[0]])) $this->rows = [$d->variants[$p[0]]];
        } elseif (str_starts_with($s,'UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = SoLuongTon -')) {
            if (isset($d->variants[$p[1]]) && $d->variants[$p[1]]['SoLuongTon'] >= $p[2]) { $d->variants[$p[1]]['SoLuongTon'] -= $p[0]; $this->count=1; }
        } elseif (str_starts_with($s,'UPDATE QUY_CACH_SAN_PHAM SET SoLuongTon = SoLuongTon +')) {
            if (isset($d->variants[$p[1]]) && $d->variants[$p[1]]['SoLuongTon'] <= $p[2]) { $d->variants[$p[1]]['SoLuongTon'] += $p[0]; $this->count=1; }
        } elseif (str_starts_with($s,'UPDATE DON_HANG SET')) {
            [$id,$old,$flag] = array_slice($p,-3);
            if ($d->orders[$id]['TrangThai']===$old && $d->orders[$id]['DaTruKho']===$flag) {
                $d->orders[$id]['TrangThai']=$p[0]; $d->orders[$id]['DaTruKho']=$p[1];
                if (str_contains($s,'LyDoHuyHoan = ?')) $d->orders[$id]['LyDoHuyHoan']=$p[2];
                if (str_contains($s,'NgayYeuCauHoan = NOW()')) $d->orders[$id]['NgayYeuCauHoan']='now';
                if (str_contains($s,'NgayHuyHoan = NOW()')) $d->orders[$id]['NgayHuyHoan']='now';
                $this->count=1;
            }
        } else throw new RuntimeException('Unexpected test query: '.$s);
        return true;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return array_shift($this->rows) ?? false; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->rows; }
    public function fetchColumn(int $column = 0): mixed { return array_values($this->rows[0] ?? [])[$column] ?? false; }
    public function rowCount(): int { return $this->count; }
}
$count=0;
function check(bool $ok,string $msg): void { global $count; if (!$ok) throw new RuntimeException($msg); $count++; echo "PASS: $msg\n"; }
function fails(callable $f): bool { try { $f(); } catch (RuntimeException|PDOException $e) { return true; } return false; }
$d=new MemoryDb();
$d->categories=[1=>'LAPTOP',2=>'PHU_KIEN',3=>'PHU_KIEN',4=>'PHU_KIEN',5=>'LAPTOP'];
$d->products=[1=>[1,'MSI','Old MSI',null,null,0,null],2=>[1,' msi ','Old MSI 2',null,null,1,null],3=>[1,'ASUS','ASUS',null,null,1,null],4=>[2,'Logitech','Mouse',null,null,1,null],5=>[5,'Invisible','Hidden category',null,null,1,null]];
$d->last=5;
$brandRows=laptech_product_brand_options($d,1);
check(count($brandRows)===2,'Category detail groups case and whitespace variants');
check($brandRows[1]['TenThuongHieu']==='MSI' && $brandRows[1]['SoSanPham']===2 && $brandRows[1]['SoDangHienThi']===1,'Canonical casing from first product including hidden products');
check(count(laptech_product_brand_options($d,3))===0,'Empty category has no brands');
check(laptech_brand_resolve_name($d,' mSi ')==='MSI','Canonical case, whitespace ignored');
check(laptech_brand_resolve_name($d,'New    Brand')==='New Brand','New brand cleaned and allowed');
check(laptech_brand_resolve_name($d,'LOGITECH')==='Logitech','Match an existing brand across all categories');
check(laptech_brand_same_name('Élite','éLITE'),'Unicode case match');
check(!laptech_brand_same_name('MSI','M5I'),'No fuzzy correction of distinct brands');
foreach (['', '   ', [], str_repeat('a',101), "ab\x00cd", '!!!'] as $bad) check(fails(fn()=>laptech_brand_validate_name($bad)),'Invalid brand rejected');
check(laptech_brand_validate_name(str_repeat('ệ',100))===str_repeat('ệ',100),'100 Unicode characters accepted');
$p=['category'=>1,'brand'=>'  msi  ','name'=>'Test MSI','image'=>'images/laptop.svg','description'=>null,'status'=>1,'needs'=>'office'];
$v=['name'=>'Test','color'=>'Black','price'=>1000000,'stock'=>10,'CPU'=>'core_i5','RAMGB'=>16,'OCungGB'=>512];
$id=laptech_save_product($d,0,$p,$v); $vid=$d->last;
check($id===6 && $d->products[$id][1]==='MSI' && $d->variants[$vid]['SoLuongTon']===10 && !$d->inTransaction(),'Save product with canonical brand and first variant atomically');
$d->failVariant=true;
check(fails(fn()=>laptech_save_product($d,0,array_replace($p,['brand'=>'Failed Brand']),$v)) && count($d->products)===6 && count($d->variants)===1 && !$d->inTransaction(),'Variant failure rolls back new brand with product');
check(!in_array('Failed Brand',array_column(laptech_brand_active_catalog($d),'TenThuongHieu'),true),'Failed brand not visible');
$d->failVariant=false;
check(fails(fn()=>laptech_save_product($d,0,array_replace($p,['category'=>999]),$v)) && !$d->inTransaction(),'Invalid category rolls back');
$id2=laptech_save_product($d,0,array_replace($p,['category'=>2,'brand'=>'LOGITECH']),$v);
check($d->products[$id2][1]==='Logitech' && $d->products[$id2][6]===null && $d->variants[$d->last]['params'][5]===null,'Accessory uses canonical brand and ignores laptop configuration');
$id3=laptech_save_product($d,0,array_replace($p,['category'=>3,'brand'=>' New    Brand ']),$v);
check($d->products[$id3][1]==='New Brand','New brand saved in SAN_PHAM, even in empty category');
$id4=laptech_save_product($d,0,array_replace($p,['category'=>4,'brand'=>'new brand']),$v);
check($d->products[$id4][1]==='New Brand','Newly saved brand becomes canonical in other categories');
$id5=laptech_save_product($d,0,array_replace($p,['brand'=>'Framework']),$v);
$id6=laptech_save_product($d,0,array_replace($p,['brand'=>'Hidden Only','status'=>0]),$v);
check(laptech_save_product($d,$id,array_replace($p,['name'=>'Edited']),null)===$id && $d->products[$id][2]==='Edited' && count($d->variants)===6,'Edit product without adding variant');
check(fails(fn()=>laptech_save_product($d,0,array_replace($p,['brand'=>null]),$v)),'Server rejects missing brand');
$categories=[['MaDanhMuc'=>1,'TenDanhMuc'=>'Laptop','NhomDanhMuc'=>'LAPTOP','TrangThai'=>1],['MaDanhMuc'=>2,'TenDanhMuc'=>'Chuột','NhomDanhMuc'=>'PHU_KIEN','TrangThai'=>1],['MaDanhMuc'=>3,'TenDanhMuc'=>'Bàn phím','NhomDanhMuc'=>'PHU_KIEN','TrangThai'=>1],['MaDanhMuc'=>4,'TenDanhMuc'=>'Tai nghe','NhomDanhMuc'=>'PHU_KIEN','TrangThai'=>1]];
$managed=laptech_brand_active_catalog($d);
$catalog=array_values(array_filter(laptech_brand_product_rows($d),fn($r)=>$r['TrangThai']===1 && $r['DanhMucTrangThai']===1));
$menu=laptech_category_menu_data($categories,$catalog,$managed);
check($menu['brands']['framework']==='Framework' && $menu['brands']['msi']==='MSI','New laptop brand and canonical label appear in customer menu');
check(!isset($menu['brands']['hidden only'],$menu['brands']['invisible']) && !in_array('Hidden Only',array_column($managed,'TenThuongHieu'),true) && !in_array('Invisible',array_column($managed,'TenThuongHieu'),true),'Hidden product/category brands not exposed to customers');
check(laptech_browse_brands($catalog,'laptop',$managed)['framework']==='Framework','New brand in laptop quick filter');
$options=laptech_filter_catalog_options($catalog,$categories,$managed);
$state=laptech_filter_state(['kind'=>'accessory','accessory'=>['2','3','4']],$options,$categories);
$rows=laptech_browse_accessory_rows($catalog,$menu['accessories'],$state,$managed);
check($rows['Bàn phím']['keyboard:new brand']==='New Brand' && $rows['Tai nghe']['headset:new brand']==='New Brand' && !isset($rows['Chuột']['mouse:new brand']),'New brand only in its actual accessory categories');
$state=laptech_filter_state(['kind'=>'accessory','accessory'=>['3'],'accessory_brand'=>['keyboard:new brand']],$options,$categories);
$result=laptech_filter_products($catalog,[],[],$state);
check(array_column(array_column($result,'product'),'MaSanPham')===[$id3],'Click new brand filters to saved product');
check(count(laptech_product_brand_options($d,3))===1,'New brand visible on admin category detail');
$d->orders[1]=['TrangThai'=>0,'DaTruKho'=>0,'MaTaiKhoan'=>7];$d->lines[1]=[['MaQuyCach'=>$vid,'SoLuong'=>2]];
order_change_status($d,1,1,'admin');check($d->variants[$vid]['SoLuongTon']===8,'Admin confirms and deducts stock');
order_change_status($d,1,2,'admin');check($d->variants[$vid]['SoLuongTon']===8,'Completion does not deduct again');
check(fails(fn()=>order_change_status($d,1,4,'admin')),'Admin cannot return before request');
check(fails(fn()=>order_change_status($d,1,5,'customer',8,'','Return')),'Other account cannot request return');
order_change_status($d,1,5,'customer',7,'','Return reason');check($d->orders[1]['TrangThai']===5 && $d->orders[1]['DaTruKho']===1 && $d->variants[$vid]['SoLuongTon']===8,'Customer requests return: pending, no stock increase');
check(fails(fn()=>order_change_status($d,1,4,'customer',7)),'Customer cannot approve own return');
order_change_status($d,1,5,'customer',7,'','Again');check($d->variants[$vid]['SoLuongTon']===8,'Repeated request leaves stock unchanged');
order_change_status($d,1,4,'admin');check($d->orders[1]['TrangThai']===4 && $d->orders[1]['DaTruKho']===0 && $d->variants[$vid]['SoLuongTon']===10,'Admin approves and restores exact quantity');
order_change_status($d,1,4,'admin');check($d->variants[$vid]['SoLuongTon']===10,'Repeated approval does not restore twice');
$d->orders[2]=['TrangThai'=>0,'DaTruKho'=>0,'MaTaiKhoan'=>7];$d->lines[2]=$d->lines[1];order_change_status($d,2,3,'customer',7,'','Cancel');check($d->variants[$vid]['SoLuongTon']===10,'Cancel pending order does not increase stock');
// New regression tests: schema, independent read-back, and failed commits.
$reader = new MemoryDb(); $reader->products=$d->products; $reader->variants=$d->variants;
$identity=laptech_product_database_identity($d);
$receipt=laptech_product_verify_committed($reader,$identity,$id,true);
check($receipt !== null && $receipt['product']['MaSanPham']===$id && count($receipt['variants'])===1,'Read-back on separate simulated connection returns actual ID and variant');
$reader->identity['server_port']=3307;
check(laptech_product_verify_committed($reader,$identity,$id,true)===null,'Different server port cannot verify a write');
$reader->identity['server_port']=3306; $reader->identity['db_name']='laptop_store_demo0';
check(laptech_product_verify_committed($reader,$identity,$id,true)===null,'Different database cannot verify a write');
$reader->identity=$identity;
check(laptech_product_verify_committed($reader,$identity,999999,true)===null,'Missing product never reports verified');
$reader->variants=[];
check(laptech_product_verify_committed($reader,$identity,$id,true)===null,'Missing first variant never reports verified');
check(laptech_product_verify_committed($reader,$identity,$id,false)!==null,'Editing a product without variants is allowed');
$sql=laptech_product_lookup_sql($identity,$id);
check(str_contains($sql,'USE `laptop_store_demo`;') && str_contains($sql,'`laptop_store_demo`.`san_pham` WHERE MaSanPham = '.$id) && str_contains($sql,'`laptop_store_demo`.`quy_cach_san_pham` WHERE MaSanPham = '.$id),'Lookup SQL selects correct schema and exact ID');
check(str_contains(laptech_product_lookup_sql(array_replace($identity,['table_case'=>0]),$id),'`SAN_PHAM`'),'Case-sensitive server uses original uppercase table names');
foreach (['legacyBrand','missingStock','badEngine'] as $bad) {
    $d->$bad=true; $before=$d->products;
    check(fails(fn()=>laptech_save_product($d,0,$p,$v)) && $d->products===$before && !$d->inTransaction(),'Schema guard rejects '.$bad.' without writing');
    $d->$bad=false;
}
$d->failCommit=true; $before=$d->products; $beforeVariants=$d->variants;
check(fails(fn()=>laptech_save_product($d,0,$p,$v)) && $d->products===$before && $d->variants===$beforeVariants && !$d->inTransaction(),'Failed commit rolls back both product and variant in simulated PDO');
$d->failCommit=false;
echo "All $count simulated PDO checks passed (not MySQL integration).\n";
