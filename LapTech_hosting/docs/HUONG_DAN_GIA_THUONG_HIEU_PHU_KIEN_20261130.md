> **Tài liệu phiên bản cũ 30/11/2026:** không sử dụng seed giá giả lập này cho danh mục hiện tại. Xem `HUONG_DAN_CAP_NHAT_HINH_ANH_GIA_20261211.txt` ở thư mục gốc.

# LAPTECH — Giá tùy chọn và thương hiệu theo loại phụ kiện (30/11/2026)

## Cài đặt
1. Sao lưu thư mục website và xuất bản sao CSDL `laptop_store_demo` từ phpMyAdmin.
2. Giải nén source; chép thư mục `LapTech_hosting` vào `C:\wamp64\www` (hoặc DocumentRoot hiện có). Giữ lại thông tin kết nối riêng trong `includes/config.php` và ảnh sản phẩm đã tải lên nếu đã thay đổi.
3. Nếu đã chạy bản Lọc nhanh/Menu danh mục và đã có các cột bộ lọc, chỉ import `database/demo_catalog_prices.sql` vào CSDL hiện có. Không chạy lại `migrate_product_filter.sql` nếu các cột đã tồn tại. Nếu đang dùng bản trước bộ lọc đa điều kiện, cần chạy migration đó trước.
4. Mở `http://localhost/LapTech_hosting/index.php` và Ctrl+F5.
5. Nếu cài đặt hoàn toàn mới: `database/database.sql` đã chứa dữ liệu mẫu cũ và mới, không cần import seed riêng. **File này DROP DATABASE, chỉ dùng khi chấp nhận xóa toàn bộ CSDL cũ.**

## Nghiệp vụ
- Nút Xem theo giá riêng; mở popover với giá tối thiểu, giá tối đa, thanh kéo hai đầu. Nhập số nguyên VND, có thể nhập dấu chấm phân cách hàng nghìn. Cả hai mốc đều bao gồm. Mức tối đa mặc định bằng giá cao nhất (sau khuyến mãi áp dụng cho khách hiện tại) trong toàn bộ tab, không thu hẹp theo kết quả đã lọc; vì vậy Laptop và Phụ kiện có thang giá khác nhau. Đóng hoặc Escape hủy bản nháp, Xem kết quả mới áp dụng. Form GET gửi `price_min` / `price_max`; các điều kiện đang chọn vẫn được giữ. Tag Giá xóa cả hai đầu mút. Mốc giá cũ trên URL vẫn được hỗ trợ để tương thích; giao diện không còn checkbox khoảng giá cố định.
- Khi chưa chọn loại phụ kiện: hiện tất cả sản phẩm phụ kiện, kèm hướng dẫn chọn loại để xem hãng. Khi chọn Chuột / Bàn phím / Tai nghe, thêm đúng dòng hãng của loại đó. Chọn nhiều loại thì hiển thị nhiều dòng. Hãng được lấy từ catalogue đang hoạt động trong CSDL, không hard-code tên hãng.
- `accessory_brand[]` lưu token `mouse:logitech`, `keyboard:logitech`, `keyboard:aula`... Chọn hãng trong một loại chỉ giới hạn loại đó; loại đã chọn nhưng chưa chọn hãng vẫn lấy mọi hãng của loại. Bỏ một loại cũng bỏ hãng thuộc loại đó, giữ các loại khác và giá. Đổi tab reset lọc như bản trước. Danh mục hub cũ vẫn được giữ trong CSDL và khi xem tất cả phụ kiện; không tạo danh mục con thứ tư.
- Lọc giá, tồn và cấu hình vẫn phải khớp trên cùng một quy cách; dùng giá sau khuyến mãi đã làm tròn đến đồng giống giao diện. Hỗ trợ sắp xếp, tìm gần đúng, giỏ hàng, đặt hàng và quản trị như trước.

## Dữ liệu kiểm thử
`demo_catalog_prices.sql` thêm 28 sản phẩm và 28 quy cách. Với năm sản phẩm gốc, CSDL cài mới có 33 sản phẩm; mỗi nhóm chính có 8 sản phẩm (4 hãng, 2 sản phẩm/hãng) và còn 1 hub cũ. Nếu đã import các seed khác, số lượng có thể lớn hơn. Tất cả sản phẩm mới, mức giá, cấu hình và tồn kho là dữ liệu giả lập phục vụ demo, sử dụng ảnh SVG minh họa có sẵn. Có một số mẫu tồn kho 0. Seed không xóa hay ghi đè sản phẩm cũ, chỉ thêm các tên sản phẩm/quy cách mẫu chưa tồn tại. Bỏ qua danh mục đã bị xóa/ẩn. Giữ nguyên 13 bảng và không thêm cột mới so với bản Lọc nhanh.

| Loại | Hãng trong CSDL cài mới |
|---|---|
| Laptop | ASUS, Lenovo, Dell, HP |
| Chuột | Logitech, MCHOSE, Rapoo, Razer |
| Bàn phím | AKKO, AULA, Logitech, MCHOSE |
| Tai nghe | HyperX, Logitech, Razer, JBL |

## Kiểm thử
- PHP: `php tests/tests_price_scopes.php` (34 kiểm tra giá và hãng theo loại), `php tests/tests_product_filter.php`, `php tests/tests_catalog_browse.php`, `php tests/tests_category_menu.php`, `php tests/tests_search.php`, `php tests/smoke_functions.php`.
- JS: `node tests/tests_filter_ui.js`, `node tests/smoke_cart_guest.js`.
- Chromium với HTML sinh từ template PHP và catalogue giả lập: kéo thanh giá, nhập giá, xác nhận, đóng, Escape, hãng cùng tên khác loại, nhiều loại, thay đổi tab, tags, 4 kích thước màn hình (320/390/768/1280 px).
- Kiểm tra dữ liệu seed bằng SQLite tương thích sau khi đổi cú pháp quản lý CSDL/tables tạm: chạy hai lần vẫn đúng 33 sản phẩm, giữ 5 sản phẩm gốc. Chưa chạy SQL bằng MySQL/MariaDB thật hoặc website với WAMP vì môi trường hiện tại không có driver PDO MySQL. Cần kiểm tra import và kết nối CSDL trên máy người dùng.
