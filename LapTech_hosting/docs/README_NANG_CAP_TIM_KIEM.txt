LAPTECH — NÂNG CẤP TÌM KIẾM SẢN PHẨM
Ngày bàn giao: 30/11/2026

1. ĐÚNG BẢN SOURCE ĐƯỢC NÂNG CẤP

Bản gốc: LapTech_DoAnChuyenNganh_HoanThien_20261125(2).zip
Dung lượng bản gốc: 112.545 byte.
SHA-256 bản gốc:
886a7db39af1af8ecacae31efa9ecebb5b3d27aa52183794e5efcdc5db3cafeb

Bản gốc có 73 tệp, 49 tệp PHP và 13 bảng MySQL. Gói bàn giao giữ đủ
73 tệp gốc; 72 tệp giữ nguyên từng byte. Tệp gốc duy nhất được sửa là
index.php. Mã mới nằm trong includes/search.php. Bộ kiểm thử mới nằm
trong tests/tests_search.php. Các tệp tài liệu/kết quả kiểm tra bổ sung
không tham gia xử lý yêu cầu của website.

Đây là PHP thuần với PDO/MySQL, theo đúng source đã gửi; không chuyển
sang Laravel hoặc thêm thư viện Composer.

2. CẬP NHẬT WEBSITE ĐANG CHẠY — CHỈ HAI TỆP

Áp dụng khi đang chạy đúng bản 73 tệp/13 bảng nêu trên:

1) Lưu một bản sao index.php hiện tại để có thể phục hồi.
2) Chép index.php mới vào thư mục gốc LapTech_hosting, thay index.php cũ.
3) Chép search.php mới vào LapTech_hosting/includes/search.php.
   Nếu dùng gói ZIP, tệp này đã nằm đúng trong thư mục includes.
4) Giữ includes/config.php và thông số kết nối database đang dùng.
5) Mở lại http://localhost/LapTech_hosting/ trên WAMP và tìm sản phẩm.
   Tên thư mục khác thì dùng đường dẫn tương ứng.

KHÔNG cần import SQL, chạy ALTER TABLE, backfill, migration hay cài
Composer cho lần nâng cấp tìm kiếm này. Database và dữ liệu đang có
được dùng trực tiếp. Không cần đổi tên sản phẩm sang không dấu.

Không import lại database/database.sql để nâng cấp tìm kiếm: script
cài mới này có DROP DATABASE IF EXISTS laptop_store_demo và sẽ xóa
dữ liệu cũ. Các migration có sẵn trong gói được giữ nguyên cho lịch sử
nâng cấp trước đó; chúng không phải bước của bản nâng cấp tìm kiếm.

Nếu PHP đang dùng OPcache với chế độ không tự kiểm tra thay đổi tệp,
khởi động lại dịch vụ PHP/Apache sau khi chép hai tệp. Không cần làm
bước này nếu website đã nhận mã mới bình thường.

3. CÀI DEMO TỪ ĐẦU

1) Dùng PHP từ 8.1 trở lên, MySQL/MariaDB và extension pdo_mysql.
   Chức năng upload ảnh có sẵn cần fileinfo. Source có kiểu trả về
   never nên hướng dẫn PHP 8.0 trong tài liệu cũ không còn đủ chính xác.
2) Giải nén toàn bộ thư mục LapTech_hosting vào:
   C:\wamp64\www\LapTech_hosting
3) Bật Apache và MySQL/MariaDB trong WAMP.
4) Nếu đây là database mới, chưa có dữ liệu cần giữ, import duy nhất
   database/database.sql trong phpMyAdmin. Tệp tạo đủ 13 bảng và dữ liệu
   demo. Không chạy lại các migration ngay sau khi vừa cài mới.
5) Kiểm tra DB_HOST, DB_NAME, DB_USER, DB_PASS trong includes/config.php.
6) Mở http://localhost/LapTech_hosting/.

Không mở index.php bằng file:// hoặc chỉ dùng VS Code Live Server để
chạy PHP. index.html gốc chỉ hỗ trợ chuyển tới môi trường PHP.

Tài khoản seed giữ nguyên:
- Admin: 0900000001 / Admin@123
- Khách thường: 0900000002 / Khach@123
- Khách VIP: 0900000003 / Vip@123

OTP_DEMO_MODE vẫn là true: OTP demo hiện trên màn hình. Đăng nhập là
tùy chọn; khách không có tài khoản vẫn đặt COD. Giỏ khách, giỏ tài khoản
MySQL và lựa chọn Có/Không gộp giỏ sau đăng nhập đều giữ nguyên mã cũ.

4. GIẢI THUẬT TÌM KIẾM

4.1. Kiểm tra đầu vào

Giữ tên tham số GET q và category. Từ khóa phải là chuỗi UTF-8 hợp lệ,
được gộp khoảng trắng và giới hạn 100 ký tự hiển thị (grapheme). Từ khóa
có dấu/hoa thường vẫn được giữ để hiển thị trên thanh tìm kiếm; chỉ
bản sao dùng so khớp được chuẩn hóa. Mã danh mục được kiểm tra chặt,
phải thuộc danh mục đang hiển thị. Tham số sai không tự trở thành truy
vấn trên toàn bộ sản phẩm.

4.2. Chuẩn hóa tiếng Việt

Đổi đầy đủ nguyên âm tiếng Việt có dấu thành nguyên âm không dấu,
chuyển cả đ và Đ thành d, loại dấu Unicode kết hợp, chuyển ASCII sang
chữ thường, coi dấu câu là ranh giới từ. Hỗ trợ cả dạng chữ có dấu dựng
sẵn (NFC) và chữ kèm dấu kết hợp (NFD). Không phụ thuộc mbstring/intl.

Ví dụ:
  CHUỘT Không Dây  -> chuot khong day
  ĐÈN LED         -> den led
  Bàn phím ĐỎ     -> ban phim do

Tên sản phẩm, mô tả và các trường trong database không bị ghi đè.

4.3. Tách từ và so khớp

Tách từ khóa và TenSanPham theo khoảng trắng sau chuẩn hóa. Từ lặp lại
chỉ được tính một lần. Các từ tìm kiếm không cần đứng liền nhau hoặc
cùng thứ tự trong tên sản phẩm.

Ví dụ với sản phẩm tên "Chuột gaming Logitech không dây":
  chuột không dây     -> khớp 3 từ
  CHUOT KHONG DAY     -> khớp 3 từ
  không dây chuột     -> khớp 3 từ
  chout khong day     -> khớp 3 từ, trong đó chout là khớp gần đúng

Chỉ tìm theo TenSanPham, như phạm vi tìm kiếm tên trong yêu cầu.
Không tự tìm thêm trong mô tả, tên danh mục hoặc thông số kỹ thuật.

Mỗi cặp từ được xét theo thứ tự:
1) Khớp nguyên từ.
2) Khớp một phần từ để duy trì hành vi tìm cũ, ví dụ book -> Vivobook,
   G10 -> G102.
3) Nếu chưa khớp, xét khoảng cách Levenshtein theo chính sách sau.

4.4. Lỗi gõ sai nhẹ

Dùng hàm levenshtein() của PHP trên các từ đã chuẩn hóa:
- Từ khóa 1–2 chữ: không fuzzy.
- Từ khóa 3–4 chữ: tối đa 1 thao tác sửa.
- Từ khóa từ 5 chữ: tối đa 2 thao tác sửa.
- Hai từ đều phải dài ít nhất 3 chữ; khoảng cách không vượt quá 40%
  độ dài từ dài hơn để hạn chế kết quả nhiễu.
- Fuzzy chỉ áp dụng khi cả hai từ gồm chữ a–z sau chuẩn hóa.
- Không fuzzy mã chứa số, tránh coi i5 là i7 hoặc G102 là G103.
  Khớp chính xác/khớp một phần vẫn có tác dụng với các mã này.

Ví dụ chout -> chuot, logitehc -> logitech cần 2 thao tác theo
Levenshtein. Đây là so khớp gần đúng, không phải tự sửa chính tả bằng AI
hay tìm kiếm theo nghĩa. Tên gốc hiển thị không đổi.

4.5. Ghép từ và xếp hạng

Dùng phép ghép một-một có tổng trọng số lớn nhất để một từ trong tên
không bị dùng để tính điểm cho hai từ khóa khác nhau. Triển khai bằng
thuật toán Hungarian; có cột giả để từ không khớp được bỏ qua.

Sản phẩm khớp ít nhất một từ được trả về; khớp đầy đủ được ưu tiên.
Thứ tự ưu tiên từ cao xuống thấp:
1) Số từ khóa khác nhau khớp được: nhiều hơn đứng trước.
2) Số từ khớp nguyên từ: nhiều hơn đứng trước.
3) Số từ khớp một phần: nhiều hơn đứng trước.
4) Tổng khoảng cách sửa: ít hơn đứng trước.
5) Khớp toàn bộ tên, rồi khớp cụm từ liền nhau.
6) Nếu vẫn bằng nhau, giữ thứ tự truy vấn gốc theo danh mục/tên.

Ví dụ tìm "chuột không dây": sản phẩm khớp 3 từ đứng trước sản phẩm
chỉ khớp 2 từ; sản phẩm chỉ khớp 1 từ còn được hiển thị phía sau. Nếu
không khớp từ nào thì không trả về sản phẩm. Từ khóa chỉ gồm dấu câu
không bị coi như thao tác bỏ bộ lọc. Từ khóa trống thực sự vẫn dùng
cách duyệt danh mục cũ.

5. TƯƠNG THÍCH GIAO DIỆN VÀ DỮ LIỆU

- Giữ các biến cũ gồm $rawQ, $q, $searchNotice, $activeCategories,
  $categoryMap, $rawCategory, $requestedCategory, $categoryId, $sql,
  $params, $stmt, $products, $grouped, $category, $items, $product và
  $escapedQ. Thêm helper riêng có tiền tố laptech_search_.
- SQL vẫn lấy sp.* và dm.TenDanhMuc. $products vẫn là danh sách bản ghi
  PDO với cùng tên trường, giá trị và kiểu dữ liệu. Không thêm trường
  score/relevance vào bản ghi trả về cho phần hiển thị.
- $grouped vẫn là mảng có khóa chuỗi và giá trị là danh sách sản phẩm.
- Khi có từ khóa, các kết quả được đưa vào cùng một nhóm để thứ tự
  điểm khớp không bị đảo lại khi chia theo danh mục. Nếu có nhiều danh
  mục, tiêu đề nhóm dùng "Sản phẩm phù hợp". Từng thẻ sản phẩm vẫn
  hiển thị tên danh mục thật. Không có từ khóa thì chia danh mục như cũ.
- Toàn bộ đoạn giao diện index.php kể từ includes/header.php trở đi
  giữ nguyên từng byte; header, footer, HTML, CSS và JavaScript giữ
  nguyên. Không sửa chức năng tài khoản, OTP, giỏ, đơn hàng, khuyến mãi,
  đánh giá hoặc quản trị.
- Bộ lọc sản phẩm/danh mục đang hiển thị và danh mục được chọn vẫn chạy
  ở SQL trước khi so khớp/xếp hạng. Không nới bộ lọc khi fuzzy.

6. VÌ SAO KHÔNG THÊM CỘT DATABASE?

Tên được chuẩn hóa trong PHP khi xử lý yêu cầu tìm kiếm. Vì vậy không
cần TenSanPhamKhongDau, ALTER TABLE hay script cập nhật dữ liệu cũ.
Sản phẩm có sẵn hoặc vừa thêm/sửa dùng ngay giải thuật mới mà không
phải đồng bộ thêm một trường phụ. Toàn bộ SQL gốc giữ nguyên.

Cách hiện tại tải danh sách sản phẩm đang hiển thị trong danh mục được
chọn (hoặc tất cả danh mục nếu không lọc), rồi so khớp/xếp hạng trong
PHP. Phù hợp để giữ đơn giản cho bản demo này. Chưa có benchmark tải
lớn; khi danh mục rất lớn cần đánh giá chỉ mục tìm kiếm, sinh tập ứng
viên và phân trang, không nên suy ra khả năng phục vụ hàng triệu tên
từ các kiểm thử chức năng hiện tại.

7. KỊCH BẢN THỬ VÀ KẾT QUẢ ĐÃ CHẠY

Đã kiểm tra trên PHP 8.4.27, MariaDB 11.8.9 và Node v24.22.3 trong
môi trường thử độc lập. Chưa chạy trực tiếp trên WAMP của người dùng.

- 42 ca kiểm thử thuật toán, 1.500 phép khẳng định, 0 lỗi.
- Chạy lại cùng bộ bằng php -n: 42 ca/1.500 khẳng định/0 lỗi, không
  mbstring/intl.
- 240 ma trận ngẫu nhiên có seed cố định được đối chiếu phép ghép với
  một thuật toán vét cạn độc lập; nằm trong bộ 42 ca trên.
- 36/36 kiểm tra HTTP + PDO/MariaDB thật đạt. Bao gồm lọc danh mục,
  Unicode, fuzzy, xếp hạng xuyên danh mục, dữ liệu sai, sản phẩm bị ẩn,
  mã i5/i7 và G102/G103, escape nội dung và SQL không bị thay đổi.
- Trang chủ không từ khóa và trang lọc riêng danh mục có HTML trả về
  giống từng byte trước/sau với dữ liệu seed và phiên kiểm thử cố định.
- Bộ smoke_functions.php có sẵn: 19/19 kiểm tra đạt.
- Bộ smoke_cart_guest.js có sẵn: 7/7 khẳng định trong 5 kịch bản đạt.
  Đây là Node VM với DOM/localStorage mô phỏng, không phải trình duyệt.
- Kiểm tra cú pháp toàn bộ 51 tệp PHP sau bổ sung: 51/51 đạt.

Lệnh tự chạy từ thư mục LapTech_hosting:
  php tests/tests_search.php
  php -n tests/tests_search.php
  php tests/smoke_functions.php
  node tests/smoke_cart_guest.js

Hai lệnh kiểm thử tìm kiếm không kết nối hoặc thay đổi database.
Bộ HTTP đã chạy dùng database thử độc lập và dữ liệu mẫu tạm; không
chèn những sản phẩm kiểm thử đó vào SQL bàn giao.

Không tuyên bố kiểm thử giao diện bằng trình duyệt thành công: môi
trường hiện tại không khởi động được Chromium. Bằng chứng giữ giao
diện là so sánh mã nguồn và HTML, không phải ảnh chụp sau nâng cấp.
Các kiểm tra trên không thay thế nghiệm thu toàn bộ nghiệp vụ ứng dụng.

LƯU Ý DỮ LIỆU DEMO: database gốc có tên "Logitech G102 Lightsync",
thuộc danh mục Chuột, nhưng tên không chứa "chuột không dây". Không
thể dùng chính tên đó để chứng minh khớp đủ ba từ yêu cầu. Để demo ví
dụ, thêm sản phẩm tên "Chuột gaming Logitech không dây" qua Admin
trong database thử của bạn, hoặc chạy tests/tests_search.php đã có
fixture này. Không thay tên/dữ liệu seed trong gói bàn giao.

8. ĐỐI CHIẾU LUẬN VĂN

Xem docs/DOI_CHIEU_LUAN_VAN_20261130.txt cho đối chiếu đúng source mới
với LUANVAN_LAPTECH_DONG_NHAT_SOURCE_13_BANG_20261130.docx. Các module
chính và nền tảng 13 bảng phù hợp; còn một số khác biệt tài liệu/tình
huống biên được ghi rõ, chưa kết luận đồng nhất tuyệt đối.

docs/AUDIT_LUANVAN.md, docs/README.md và hướng dẫn WAMP cũ được giữ
nguyên để không mất tài liệu đầu vào. Chúng ghi nhận lần phát hành
trước; về tìm kiếm, phiên bản PHP tối thiểu và kết quả kiểm tra mới,
ưu tiên tài liệu hiện tại. Bản nâng cấp này chưa chỉnh nội dung Word.

9. THAM KHẢO KỸ THUẬT

PHP Manual — levenshtein():
https://www.php.net/manual/en/function.levenshtein.php
PHP Manual — Unicode character properties, \p{Mn} và \X:
https://www.php.net/manual/en/regexp.reference.unicode.php

Mã triển khai đầy đủ: includes/search.php và index.php.
Kết quả chi tiết: docs/KET_QUA_KIEM_TRA_TIM_KIEM.json.
MANIFEST_SHA256.txt liệt kê mã kiểm tra từng tệp, trừ chính manifest.
