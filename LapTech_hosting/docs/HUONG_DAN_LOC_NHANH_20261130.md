# LAPTECH — Giao diện lọc nhanh ngày 30/11/2026

## Thay đổi
- Trang chủ mặc định mở Laptop. Thanh tìm kiếm vẫn tìm toàn bộ Laptop và Phụ kiện nếu không chọn danh mục cụ thể.
- Hai tab Laptop và Phụ kiện; đổi tab bỏ các bộ lọc cũ nhưng giữ từ khóa đang tìm. Laptop có bốn nhóm nhu cầu, Phụ kiện có Chuột / Bàn phím / Tai nghe. Thương hiệu lấy từ danh mục sản phẩm đang hiển thị, không nhập cứng.
- Bấm thẻ nhu cầu/loại phụ kiện/hãng sẽ lọc trực tiếp. Bấm lại để bỏ. Các giá trị cùng nhóm OR, các nhóm khác nhau AND. Giá, CPU, RAM, ổ cứng và sẵn hàng nằm trong nút Bộ lọc thu gọn, chọn xong bấm Áp dụng. Phụ kiện không có CPU/RAM/ổ cứng.
- Sắp xếp nằm riêng; tags bỏ từng điều kiện; Bỏ chọn tất cả giữ tab và từ khóa; Xem tất cả bỏ từ khóa và điều kiện trong tab. Xóa từ khóa chỉ xóa q. Khi đang tìm trong một tab, link Tất cả kết quả tìm kiếm mở lại toàn bộ danh mục.
- Giữ lõi includes/product_filter.php, quy tắc lọc cùng quy cách và giá sau khuyến mãi. Thêm includes/catalog_browse.php để tạo trạng thái duyệt, URL và tags. Giữ menu header hai cấp, không thay đổi dữ liệu/13 bảng.
- Giao diện bốn thẻ sản phẩm/hàng trên desktop, hai trên màn hình nhỏ; ảnh và giá lấy từ dữ liệu hiện có, không chép ảnh/banner khuyến mãi của CellphoneS. Danh mục phụ kiện cũ vẫn còn dữ liệu (ví dụ hub), không thêm mục con thứ tư.

## Cài đặt
Sao lưu source và CSDL. Thay thư mục LapTech_hosting trong C:\wamp64\www rồi Ctrl+F5. Nếu đã chạy bản MenuDanhMuc trước đó, không cần import SQL. Nếu dùng source trước bản bộ lọc đa điều kiện, xem hướng dẫn migrate_product_filter.sql của bản trước.

## Kiểm thử
- php tests/tests_catalog_browse.php: 20 kiểm tra đạt.
- php tests/tests_product_filter.php: 37 kiểm tra đạt.
- php tests/tests_category_menu.php: 10 kiểm tra đạt.
- php tests/tests_search.php: 42 tests / 1500 assertions đạt.
- php tests/smoke_functions.php và node tests/smoke_cart_guest.js: đạt.
- node tests/tests_filter_ui.js: đạt.
- Kiểm tra HTML thực tế sinh bởi PHP với catalogue giả lập; liên kết GET, payload form, lọc, sắp xếp, tags, kết quả rỗng, tìm kiếm toàn danh mục và bố cục ở 6 kích thước màn hình đã kiểm tra. Không thử toàn hệ thống với PDO MySQL/WAMP vì môi trường hiện tại không có driver này. Ảnh xem trước sử dụng dữ liệu minh họa.
