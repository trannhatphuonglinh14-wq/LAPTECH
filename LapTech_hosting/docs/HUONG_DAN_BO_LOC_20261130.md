# LAPTECH — Bộ lọc đa điều kiện và sắp xếp

Bản nâng cấp trực tiếp từ `LapTech_DoAnChuyenNganh_TimKiemNangCao_20261130(1).zip` (PHP thuần + MySQL/PDO). Không chuyển sang framework mới. Giữ nguyên 13 bảng và các chức năng giỏ hàng, OTP, đặt hàng COD, quản trị, tìm kiếm gần đúng theo tên.

## 1. Cài đặt trên WampServer

1. Sao lưu project và xuất cơ sở dữ liệu `laptop_store_demo` trong phpMyAdmin.
2. Giải nén ZIP, đặt thư mục `LapTech_hosting` vào `C:\wamp64\www\` (hoặc thư mục www của WAMP). Nếu thay thế thư mục cũ, giữ cấu hình kết nối trong `includes/config.php` và ảnh người dùng đã upload trong `images/uploads/`.
3. Nếu đã có CSDL 13 bảng từ bản trước: chọn CSDL `laptop_store_demo`, import `database/migrate_product_filter.sql` **một lần duy nhất**. Script chỉ thêm cột và cập nhật thông tin mẫu đã biết, không xóa bảng, đơn hàng, tài khoản hay giỏ hàng. Với danh mục laptop tự tạo khác tên `Laptop`, vào Admin → Danh mục và đặt Nhóm danh mục là Laptop.
4. Nếu cài mới hoàn toàn, import `database/database.sql` đã được cập nhật. **Không import file này lên CSDL đang dùng**, vì có `DROP DATABASE`. Khi dùng database.sql mới, KHÔNG chạy lại migration.
5. Tuỳ chọn: import `database/demo_product_filter.sql` một lần sau bước 3 hoặc 4 để bổ sung các sản phẩm và quy cách giả lập. Script giả định các danh mục Laptop, Chuột, Bàn phím mẫu còn hoạt động. Giá/cấu hình trong script chỉ để thử chức năng, không phải thông số thương mại của sản phẩm thật. Nếu không nhập, bộ lọc hoạt động trên dữ liệu đang có; các thông số chưa biết cần được bổ sung ở Admin. Ví dụ CPU ASUS Vivobook gốc chưa có trong source nên để trống, không đoán CPU.
6. Bật Apache và MySQL, mở `http://localhost/LapTech_hosting/index.php#san-pham`. Nếu WAMP dùng tên thư mục khác, URL tương ứng. Yêu cầu PHP 8.0+ và PDO MySQL như bản gốc.

## 2. File liên quan

| File | Nhiệm vụ |
|---|---|
| `includes/product_filter.php` | Lõi: chuẩn hóa state, điều kiện AND/OR, giá/khuyến mãi, lọc theo quy cách, sắp xếp, tag |
| `includes/filter_repository.php` | Đọc danh mục, sản phẩm, quy cách, doanh số đơn hoàn thành và khuyến mãi hợp lệ theo vai trò, không query từng card |
| `includes/filter_panel.php` | Form GET, radio/checkbox/select, đồng bộ state |
| `js/product-filter.js` | change, reset/ẩn nhóm không phù hợp, submit |
| `index.php` | Kết hợp tìm kiếm cũ và bộ lọc, hiển thị kết quả và tag, nút reset |
| `css/style.css` | Giao diện bộ lọc tương thích desktop/mobile |
| `admin/category_form.php` | Gán nhóm Laptop/Phụ kiện |
| `admin/product_form.php`, `admin/variant_form.php`, `admin/_filter_specs.php` | Nhập hãng, nhu cầu và cấu hình có cấu trúc |
| `pages/product.php` | Chọn sẵn quy cách phù hợp khi mở từ kết quả lọc |
| `tests/tests_product_filter.php`, `tests/tests_filter_ui.js` | Kiểm thử độc lập không cần CSDL |

## 3. Quy tắc nghiệp vụ

- `kind` nhận `all`, `laptop`, `accessory`. Tất cả tương đương chọn cả Laptop và Phụ kiện. Các danh mục Chuột, Bàn phím, Tai nghe, Phụ kiện đều thuộc nhóm Phụ kiện. Admin có thể phân nhóm danh mục mới. Các đường dẫn cũ `?category=2` vẫn hoạt động.
- Nhiều giá trị trong cùng nhóm là OR; giữa nhóm khác nhau là AND. Nhu cầu sử dụng có thể nhiều giá trị cho mỗi sản phẩm. CPU/RAM/ổ cứng, giá và tồn kho phải cùng khớp **một quy cách đang bán**; không ghép RAM của quy cách A với giá hoặc tồn kho của quy cách B. Chọn nhu cầu hay cấu hình ở Tất cả chỉ lấy laptop.
- Khi đổi sang Phụ kiện: ẩn/reset CPU, RAM, ổ cứng và nhu cầu sử dụng; giữ giá, hãng, trạng thái sẵn hàng (tiêu chí chung), và hiện loại phụ kiện. Khi đổi sang Laptop/Tất cả thì reset loại phụ kiện. PHP cũng reset lại để đảm bảo an toàn khi tắt JS hoặc chỉnh URL thủ công.
- Giá là giá sau khuyến mãi phù hợp vai trò hiện tại. Không cộng dồn khuyến mãi (theo nghiệp vụ gốc). Chọn ưu đãi giảm nhiều tiền nhất. Các mốc không chồng nhau: dưới 15 triệu; từ 15 đến dưới 20 triệu; từ 20 đến hết 25 triệu; trên 25 triệu.
- Sẵn hàng nghĩa là quy cách đang bán có `SoLuongTon > 0`; sản phẩm không có quy cách phù hợp không qua bộ lọc. Dữ liệu chưa có cấu hình sẽ không tự khớp với cấu hình đã chọn. Không có giá thì hiển thị Liên hệ và đứng cuối khi sắp xếp theo giá.
- Giá hiển thị và giá sắp xếp lấy từ quy cách rẻ nhất trong số quy cách phù hợp; link chi tiết truyền `variant=MaQuyCach`. Thẻ cho biết còn hàng nếu có ít nhất một quy cách phù hợp còn hàng; tồn kho và giá được kiểm tra lại khi đặt hàng.
- Phổ biến: giảm dần số lượng bán từ đơn hoàn thành (`DON_HANG.TrangThai = 2`). Nếu bằng nhau, giữ thứ tự đầu vào (tìm kiếm gần đúng hoặc thứ tự SQL). HOT: % giảm thực tế của giá hiển thị, quy đổi giảm tiền thành %. Sắp xếp giá: tăng/giảm theo giá hiển thị. Sắp xếp toàn bộ danh sách, không tách theo từng danh mục.
- Tag xóa một điều kiện và giữ phần còn lại cùng từ khóa. Xóa tag nhóm danh mục cũng xóa loại phụ kiện/danh mục chi tiết phụ thuộc. Bỏ chọn tất cả: về trạng thái ban đầu, bỏ từ khóa, bộ lọc và chọn Phổ biến. Tìm kiếm mới trên header / click danh mục header tạo truy vấn mới, không giữ bộ lọc cũ.

## 4. Cách gắn vào giao diện

Dùng các input cùng một form GET có id `product-filter-form`.

```html
<form id="product-filter-form" method="get" action="index.php#san-pham">
  <input type="hidden" name="q" value="">
  <label><input type="radio" name="kind" value="laptop"> Laptop</label>
  <label><input type="radio" name="kind" value="accessory"> Phụ kiện</label>
  <label><input type="checkbox" name="brand[]" value="asus"> ASUS</label>
  <label><input type="checkbox" name="brand[]" value="lenovo"> Lenovo</label>
  <fieldset data-laptop-only>
    <label><input type="checkbox" name="ram[]" value="16"> 16GB</label>
  </fieldset>
  <label><input type="checkbox" name="price[]" value="15to20"> 15–20 triệu</label>
  <label><input type="checkbox" name="in_stock" value="1"> Sẵn hàng</label>
  <select name="sort">
    <option value="popular">Phổ biến</option>
    <option value="hot">Khuyến mãi HOT</option>
    <option value="price_asc">Giá Thấp - Cao</option>
    <option value="price_desc">Giá Cao - Thấp</option>
  </select>
  <button type="submit">Áp dụng</button>
</form>
<script src="js/product-filter.js" defer></script>
```

Các giá trị chuẩn có trong `laptech_filter_options()` (CPU, RAM, ổ cứng, nhu cầu, sắp xếp, khoảng giá). Hãng dùng `laptech_filter_brand_key()` để chuẩn hóa; loại phụ kiện dùng ID `MaDanhMuc`. Không tự viết logic lọc khác trong mỗi button. Với nút custom, cập nhật checked/value cho input tương ứng rồi dispatch một `change` event hoặc gọi `filterForm.requestSubmit()` sau khi reset nhóm không tương thích. Form đã tích hợp sẵn tại `includes/filter_panel.php`; không cần chép ví dụ trên vào project.

Luồng xử lý:

```
change → JS reset nhóm ẩn → GET index.php
 → PHP kiểm tra q/category, tải dữ liệu thật
 → laptech_filter_state() chuẩn hóa tham số
 → laptech_search_rank_products() tìm tên gần đúng
 → laptech_filter_products() lọc nhóm và từng quy cách
 → usort() trên kết quả đã lọc
 → laptech_filter_tags() + render card / trạng thái rỗng
```

Ví dụ URL:

```
index.php?kind=laptop&brand[]=asus&brand[]=lenovo&ram[]=16&price[]=15to20&in_stock=1&sort=price_asc#san-pham
```

## 5. Kiểm tra thủ công trên WAMP

Sau khi import dữ liệu demo tùy chọn:

- Laptop + ASUS/Lenovo + 16GB + 15–dưới 20 triệu: thấy ASUS Office A15 và Lenovo Office L16 mẫu; ASUS Vivobook gốc có thể xuất hiện nếu giá khuyến mãi hiện tại lọt khoảng đã chọn. Không lấy bản ASUS 8GB rẻ hơn. Mở chi tiết: mặc định chọn bản phù hợp.
- Lenovo + RAM 32GB + Sẵn hàng: không có mẫu Lenovo 32GB do hết tồn. Bỏ Sẵn hàng: xuất hiện.
- Chọn RAM/CPU rồi chuyển sang Phụ kiện: các ô và tag cấu hình phải biến mất; bấm quay Laptop không phục hồi các lựa chọn cũ.
- Chọn Phụ kiện + MCHOSE + Chuột/Bàn phím, sau đó Sẵn hàng: chỉ còn chuột mẫu (nếu tồn chưa thay đổi).
- Kiểm tra thứ tự giá tăng/giảm trên toàn lưới; HOT theo % giảm thực tế. Chọn hãng không có kết quả với mức RAM đã chọn để kiểm tra thông báo rỗng.
- Bấm x trên tag ASUS khi ASUS và Lenovo cùng được chọn: chỉ giữ Lenovo, RAM/giá không đổi.
- Bấm Bỏ chọn tất cả: trở về danh sách gốc với sắp xếp Phổ biến.
- Admin: sửa hãng, nhu cầu, cấu hình; mở lại trang chủ kiểm tra dữ liệu mới. Kiểm tra thêm giỏ hàng, đặt COD như bản trước.

## 6. Kết quả kiểm thử hiện có

- `php tests/tests_product_filter.php`: 37 checks đạt (bao gồm AND/OR, chéo quy cách, mốc giá, tag, reset, thứ tự, dữ liệu sai).
- `php tests/tests_search.php`: 42 tests, 1.500 assertions, 0 failures.
- `php tests/smoke_functions.php`: đạt; `node tests/smoke_cart_guest.js`: đạt.
- `node tests/tests_filter_ui.js`: đạt (DOM giả lập, không phải trình duyệt thật).
- `php -l`: 56 file PHP không lỗi cú pháp; `node --check js/product-filter.js`: đạt.
- Chưa chạy integration với MySQL/WAMP hoặc kiểm thử giao diện bằng trình duyệt thật trong môi trường này (không có PDO MySQL). Cần thực hiện mục 5 trên máy WAMP.
