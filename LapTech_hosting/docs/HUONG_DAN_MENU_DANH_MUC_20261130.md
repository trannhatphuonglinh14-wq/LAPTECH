# Menu danh mục hai cấp LAPTECH — 30/11/2026

## Thay đổi
- Header chỉ còn logo, nút Danh mục, ô tìm kiếm + nút Tìm, tài khoản và giỏ hàng.
- Bỏ dãy nút danh mục cũ dưới header và select danh mục bên cạnh ô tìm kiếm.
- Bấm Danh mục để mở/đóng; rê chuột hoặc chạm Laptop/Phụ kiện để đổi bảng nội dung bên phải.
- Laptop: chỉ liệt kê thương hiệu có sản phẩm Laptop đang hiển thị, đọc từ MySQL. Apple và MacBook dùng chung nhãn MacBook. Có đường dẫn xem toàn bộ laptop.
- Phụ kiện: các lựa chọn Chuột, Bàn phím, Tai nghe (chỉ khi danh mục tương ứng đang hoạt động). Có đường dẫn xem toàn bộ phụ kiện.
- Chọn menu là một lượt duyệt mới, không mang theo từ khóa hay cấu hình của lượt tìm trước. Bộ lọc nâng cao phía dưới kết quả tiếp tục hoạt động bình thường.
- Tìm trên header là tìm toàn bộ danh mục; không còn select lọc danh mục trong header.
- Menu hỗ trợ chạm trên điện thoại, bàn phím (Enter, Tab, ArrowRight), Escape và bấm ra ngoài để đóng.

## CSDL
Không thêm/sửa/xóa bảng hoặc chạy migration mới. Giữ nguyên 13 bảng và các cột của bản Bộ lọc đa điều kiện. Danh mục Phụ kiện cũ (ví dụ hub USB-C) không xuất hiện như một mục con trong menu; vẫn giữ dữ liệu, quản trị, tìm kiếm và có thể xem qua Xem tất cả phụ kiện. Điều này tránh làm mất sản phẩm hoặc lịch sử đơn hàng.

Nếu nâng cấp từ bản cũ hơn chưa có NhomDanhMuc, ThuongHieu, NhuCau, CPU, RAMGB, OCungGB, phải chạy migration bộ lọc trước (database/migrate_product_filter.sql, chỉ một lần). Nếu đã chạy migration bộ lọc trước đây, không chạy lại. Có thể nhập demo_product_filter.sql một lần nếu cần sản phẩm laptop mẫu nhiều hãng.

## File chỉnh sửa
- includes/header.php: cấu trúc menu và thanh tìm kiếm chung.
- includes/category_menu.php: dựng danh sách thương hiệu/lựa chọn từ danh mục và sản phẩm đang hiển thị; xây URL tương thích bộ lọc.
- includes/filter_panel.php: không đưa danh mục Phụ kiện cũ thành một checkbox con khi chưa được chọn.
- js/category-menu.js: xử lý tương tác.
- css/style.css: định dạng desktop/mobile.
- tests/tests_category_menu.php: kiểm thử dữ liệu menu và URL.

## Kiểm thử
- 58 file PHP kiểm tra cú pháp đạt.
- 10 kiểm thử menu PHP; 37 kiểm thử bộ lọc; 42 bài test tìm kiếm (1500 assertions); kiểm thử giỏ khách và hàm tiện ích đạt.
- Chromium kiểm tra giao diện thực tế của header dựng bằng dữ liệu mẫu: mở/đóng, hover, bàn phím, click bên ngoài, URL lọc; chạm và không tràn ngang tại chiều rộng 320, 390, 680, 768, 980, 1289 px.
- Chưa kiểm thử kết nối WAMP/MySQL trực tiếp vì môi trường thử nghiệm không có PDO MySQL. Dữ liệu thương hiệu trong ảnh xem trước là dữ liệu mô phỏng; menu thật đọc dữ liệu hiện có của bạn.
