<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

$count = 0;
function assert_image(string $label, string $expected, string $actual): void
{
    global $count;
    if ($expected !== $actual) throw new RuntimeException($label . ': ' . $actual . ' != ' . $expected);
    echo 'PASS: ' . $label . PHP_EOL;
    ++$count;
}
$categories = [
    ['TenDanhMuc' => 'Laptop', 'NhomDanhMuc' => 'LAPTOP', 'file' => 'laptop'],
    ['TenDanhMuc' => 'Chuột', 'NhomDanhMuc' => 'PHU_KIEN', 'file' => 'mouse'],
    ['TenDanhMuc' => 'Bàn phím', 'NhomDanhMuc' => 'PHU_KIEN', 'file' => 'keyboard'],
    ['TenDanhMuc' => 'Tai nghe', 'NhomDanhMuc' => 'PHU_KIEN', 'file' => 'headset'],
    ['TenDanhMuc' => 'Phụ kiện', 'NhomDanhMuc' => 'PHU_KIEN', 'file' => 'hub'],
];
foreach ($categories as $category) {
    $expected = 'images/default/' . $category['file'] . '.svg';
    $name = $category['TenDanhMuc'];
    if (!is_file(dirname(__DIR__) . '/' . $expected)) throw new RuntimeException('Missing default file');
    assert_image($name . ' default', $expected, laptech_default_product_image($category));
    assert_image($name . ' empty', $expected, laptech_product_image($category));
    assert_image($name . ' no upload', $expected, save_product_image(['error'=>UPLOAD_ERR_NO_FILE], laptech_product_image($category)));
    assert_image($name . ' legacy default', $expected, laptech_product_image($category + ['HinhAnh'=>'images/laptop.svg']));
    assert_image($name . ' missing file', $expected, laptech_product_image($category + ['HinhAnh'=>'images/uploads/missing.webp']));
    assert_image($name . ' reject traversal', $expected, laptech_product_image($category + ['HinhAnh'=>'images/../includes/config.php']));
    assert_image($name . ' reject external URL', $expected, laptech_product_image($category + ['HinhAnh'=>'https://example.invalid/test.webp']));
    $photo = 'images/laptop/asus-vivobook-15-oled-a1505va.webp';
    assert_image($name . ' retain actual photo when editing', $photo, save_product_image(null, laptech_product_image($category + ['HinhAnh'=>$photo])));
}
echo "All $count image/default checks passed.\n";
