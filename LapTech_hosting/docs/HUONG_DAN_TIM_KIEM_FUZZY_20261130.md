# LAPTECH – Nâng cấp thuật toán tìm kiếm 30/11/2026

## 1. Bản nguồn sử dụng

Nâng cấp từ `LapTech_DoAnChuyenNganh_Gia_ThuongHieu_20261130.zip`.
Chỉ thay đổi ba file chạy ứng dụng: `includes/search.php`,
`includes/product_filter.php`, `index.php`. Giữ nguyên toàn bộ phần
hiển thị của index.php, HTML/CSS/JS, cấu trúc 13 bảng, dữ liệu mẫu,
header, bộ lọc, tài khoản, giỏ hàng, đơn hàng và quản trị.

## 2. Cài đặt

Sao lưu source đang dùng. Giải nén full source vào thư mục www của
WAMP hoặc thay thế đúng ba file PHP nêu trên bằng các file hoàn chỉnh
trong gói cập nhật. Không cần chạy ALTER TABLE, import database hay
cài Composer. Các sản phẩm đang có và sản phẩm thêm/sửa qua Admin
được chuẩn hóa ngay trong PHP khi tìm kiếm. Giữ cấu hình kết nối MySQL
của máy nếu đã chỉnh `includes/config.php` riêng. Mở
http://localhost/LapTech_hosting/ để thử.

## 3. Luồng giải thuật

1. `laptech_search_clean_query`: nhận GET q, kiểm tra UTF-8, gộp
   khoảng trắng, giới hạn 100 grapheme; giữ nguyên dấu và hoa/thường
   để hiển thị. `laptech_search_category_id` giữ cách kiểm tra danh mục.
2. `laptech_search_normalize`: đổi đủ nguyên âm tiếng Việt có dấu,
   đ/Đ thành d, bỏ dấu kết hợp Unicode, chuyển ASCII thành chữ thường,
   chuyển dấu câu thành ranh giới từ. Không ghi đè `TenSanPham`.
3. `laptech_search_tokens`: tách từ, loại từ trùng lặp. Các từ không
   cần đứng liền nhau hay đúng thứ tự trong tên.
4. `laptech_search_token_match`: ưu tiên khớp nguyên từ, rồi khớp
   một phần từ (book -> Vivobook, G10 -> G102), rồi Levenshtein.
   1–2 chữ không fuzzy; 3–4 chữ tối đa một thao tác, ngoại lệ chấp
   nhận đảo đúng một cặp ký tự liền kề như phmi -> phim, dya -> day
   (Levenshtein = 2). Từ 5 chữ trở lên tối đa hai thao tác. Ngoài
   ngoại lệ đảo chữ, khoảng cách không vượt quá 40% độ dài từ dài
   hơn. Chỉ fuzzy cặp từ ASCII a-z; không fuzzy mã có chữ số để tránh
   nhầm i5 với i7 hay G102 với G103. Tên gốc và mã gốc được giữ nguyên.
5. `laptech_search_assignment`: ghép một-một các từ khóa và từ trong
   tên bằng Hungarian để tránh đếm cùng một từ hai lần. Cache kết
   quả so khớp theo cặp từ trong một request, có giới hạn bộ nhớ.
6. `laptech_search_score` và `laptech_search_rank_products`: giữ
   những sản phẩm khớp ít nhất một từ; xếp giảm dần theo số từ khớp,
   số từ nguyên vẹn, số từ khớp một phần, rồi tăng dần tổng khoảng
   cách sửa. Tiếp theo là khớp tên đầy đủ/cụm nguyên vẹn; nếu điểm
   bằng nhau, ưu tiên SoLuongDaBan, sau đó thứ tự ban đầu. Sửa điểm
   thưởng cụm từ để không coi một phần từ là cụm nguyên vẹn.
7. `laptech_filter_products`: vẫn lọc danh mục, hãng, giá sau
   khuyến mãi, cấu hình và tồn kho như trước. Thêm đối số tùy chọn
   thứ năm `bool $prioritizeSearchRelevance = false`, tương thích
   mọi lời gọi bốn đối số. index.php truyền `$q !== ''` để thứ tự
   mặc định khi tìm kiếm không bị ghi đè bởi số lượng bán. Nếu người
   dùng chủ động chọn Giá thấp–cao, Giá cao–thấp hoặc HOT, tiêu chí
   được chọn vẫn ưu tiên; khi bằng nhau, dùng độ liên quan. Khi không
   tìm kiếm, Phổ biến vẫn ưu tiên số lượng đã bán như trước.

Không thêm trường score vào bản ghi PDO hoặc đổi tên biến cũ.
`laptech_search_rank_products` trả đúng danh sách sản phẩm gốc đã
lọc/xếp hạng. `laptech_filter_products` giữ nguyên 8 khóa kết quả:
product, offer, stock, inStock, price, discountPercent, popularity,
position. Các nhóm bộ lọc vẫn áp dụng AND/OR như cũ.

## 4. Kịch bản thử

Với sản phẩm tên `Chuột gaming Logitech không dây`, các truy vấn
`chuột không dây`, `CHUOT KHONG DAY`, `day chuot khong`,
`chout khong dya` đều khớp đủ ba từ. Với `Bàn phím`, truy vấn
`BAN PHMI` khớp đủ hai từ. `logitehc` khớp gần đúng Logitech;
`G102` không fuzzy thành G103. Truy vấn không có từ khớp trả danh
sách rỗng; truy vấn trống giữ hành vi duyệt danh mục.

Lưu ý phạm vi: giống bản cũ, thuật toán tìm theo `TenSanPham`, không
tự dịch Wireless thành không dây, không tự tìm từ trong mô tả/danh
mục/thông số. Một số sản phẩm mẫu hiện có tên tiếng Anh như
Logitech Wireless L1 Demo nên không đảm bảo khớp "chuột không dây".
Có thể dùng Admin thêm sản phẩm với tên ví dụ trên để demo; không
sửa hoặc thêm dữ liệu SQL trong bản nâng cấp này. Fuzzy chỉ xử lý
sai chính tả nhẹ, không phải tìm kiếm ngữ nghĩa. Các từ rất ngắn
hoặc mã sản phẩm chứa số được bảo vệ để giảm kết quả sai.

## 5. Kiểm thử đã thực hiện

Chạy PHP 8.4.24 CLI và Node 22.16.0, không cần MySQL:

- `php tests/tests_search.php`: 42 ca, 1.500 assertions, 0 lỗi.
- `php tests/tests_search_upgrade.php`: 49 kiểm tra mới, 0 lỗi.
- Chạy lại hai bộ bằng `php -n`: cùng kết quả; không mbstring/intl.
- `php tests/tests_product_filter.php`: 37 kiểm tra đạt.
- `php tests/tests_catalog_browse.php`: 20 kiểm tra đạt.
- `php tests/tests_category_menu.php`: 10 kiểm tra đạt.
- `php tests/tests_price_scopes.php`: 34 kiểm tra đạt.
- `php tests/smoke_functions.php`, `node tests/smoke_cart_guest.js`,
  `node tests/tests_filter_ui.js`: đạt.
- `php -l`: 62/62 file PHP đạt.
- So sánh byte với ZIP gốc: toàn bộ file ứng dụng cũ ngoài ba file
  PHP nói trên và toàn bộ phần hiển thị index.php không thay đổi.

Các kiểm tra mới sử dụng dữ liệu PHP giả lập và các hàm bộ lọc thực tế
của dự án, không chạy truy vấn MySQL hoặc trình duyệt. Môi trường CLI
không có PDO MySQL nên chưa chạy nghiệm thu HTTP/MySQL trên WAMP.
Giải thuật xử lý danh sách sản phẩm đang hiển thị trong bộ nhớ, phù hợp
quy mô demo; cần đo hiệu năng và cân nhắc chỉ mục tìm kiếm nếu danh mục
trở nên rất lớn. Các tài liệu cũ giữ nguyên như lịch sử phiên bản.
