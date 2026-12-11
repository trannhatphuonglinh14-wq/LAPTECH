# Cài đặt và kiểm thử toàn bộ nghiệp vụ LAPTECH trên WAMP

## A. Chọn cách cài database

1. **Cài từ đầu, KHÔNG có dữ liệu cần giữ:** import **chỉ** `database/database.sql`. File có `DROP DATABASE IF EXISTS laptop_store_demo` và cung cấp sản phẩm, tài khoản, giỏ, khuyến mãi mẫu.
2. **Đang dùng `LapTech_hosting(4).zip` trên WAMP:** ngừng thao tác đặt/xử lý đơn, sao lưu trong phpMyAdmin → Export, chọn đúng database theo `DB_NAME`, rồi import `database/migrate_manual_order_confirmation.sql`. Đây là bước bắt buộc của bản cập nhật 01/12/2026. Không import lại `database.sql`.
3. **Database cũ hơn, chưa có đủ cấu trúc của bản đính kèm:** đối chiếu các migration cũ `migrate_update_web.sql`, `migrate_cart_tai_khoan.sql`, `migrate_product_filter.sql` theo cột/bảng còn thiếu trước khi chạy migration đơn hàng. Không chạy lặp các script cũ một cách tự động.

Migration đơn hàng dùng procedure tạm; tài khoản import cần quyền ALTER, CREATE ROUTINE, ALTER ROUTINE, EXECUTE, SELECT và UPDATE. Chỉ mở website khi import xong không lỗi. Xem `HUONG_DAN_DON_HANG_THU_CONG_20261201.md` để biết cách chuyển tồn của đơn cũ và xử lý khi import lỗi.

Có thể dùng `database/kiem_tra_luan_van.sql` trong tab SQL phpMyAdmin để kiểm tra bảng. Đây là script SELECT, không chỉnh sửa dữ liệu.

## B. Chạy

- Giải nén `LapTech_hosting` vào `C:\wamp64\www\LapTech_hosting`.
- WampServer phải bật xanh; PHP 8.1 trở lên, extension `pdo_mysql` và `fileinfo` hoạt động. Migration dùng MySQL 8.0.16+ hoặc MariaDB 10.2.1+.
- Mở `includes/config.php` và sửa DB_HOST/DB_NAME/DB_USER/DB_PASS nếu cấu hình MySQL khác mặc định.
- Truy cập `http://localhost/LapTech_hosting/`. Đừng dùng Go Live trực tiếp để chạy PHP; `index.html` chỉ chuyển từ Live Server qua WAMP.
- Tài khoản demo: ADMIN `0900000001` / `Admin@123`; khách thường `0900000002` / `Khach@123`; VIP `0900000003` / `Vip@123`.

## C. Kịch bản kiểm thử nghiệp vụ (thực hiện tuần tự)

| Mã | Thao tác | Kết quả đúng |
|---|---|---|
| T01 | Chưa đăng nhập, tìm `ASUS` + danh mục Laptop | Chỉ có laptop ASUS; bộ lọc còn giữ từ khóa. |
| T02 | Tìm từ khóa không tồn tại, hoặc ẩn danh mục | Thông báo phù hợp, không hiện sản phẩm ẩn. |
| T03 | Mở ASUS; chọn quy cách đen và trắng | Mỗi quy cách có giá, tồn riêng. |
| T04 | Thêm/sửa/xóa số lượng trong giỏ khách, tải lại | Giỏ còn sản phẩm, có thông báo thao tác; không trừ tồn chỉ vì thêm giỏ. |
| T05 | Đăng nhập có giỏ khách → chọn KHÔNG | Tải giỏ MySQL của tài khoản, giỏ khách giữ riêng; đăng xuất thấy giỏ khách. |
| T06 | Đăng nhập có giỏ khách → chọn CÓ | Gộp theo MaQuyCach; khách chỉ bị xóa giỏ vãng lai khi MySQL lưu thành công. |
| T07 | Đăng ký số điện thoại mới và xác minh OTP demo; đăng nhập | Tạo KHACH_THUONG, không cấp ADMIN/VIP. |
| T08 | Quên mật khẩu qua OTP demo; đăng nhập lại | Mật khẩu cũ không còn đăng nhập, mật khẩu mới được băm. |
| T09 | Bấm avatar → chỉnh hồ sơ, đổi SĐT, lưu địa chỉ mặc định | Dữ liệu ghi MySQL; checkout tự điền địa chỉ đã lưu. |
| T10 | Đặt COD vãng lai với một quy cách có tồn | Tạo đơn MaTaiKhoan = NULL, TrangThai=0, DaTruKho=0; giá chốt nhưng tồn không đổi; có link quản lý riêng. |
| T11 | Đặt COD khi đăng nhập | MaTaiKhoan đúng phiên; giỏ tài khoản được xóa cùng giao dịch tạo đơn; chưa trừ tồn. |
| T12 | Admin tạo giảm 5%/số tiền, áp dụng sản phẩm và đối tượng | Giá hiển thị/tổng COD lấy khuyến mãi cao nhất hợp lệ, không cộng dồn. |
| T13 | Admin nâng KHACH_THUONG thành VIP, khách tải lại | Vai trò và giá ưu đãi VIP thay đổi theo tài khoản. |
| T14 | Admin khóa khách đang đăng nhập, khách tải lại | Phiên mất quyền tài khoản; bị từ chối đăng nhập tiếp. |
| T15 | Admin xác nhận → hoàn thành đơn của khách | Xác nhận trừ tồn một lần và đặt DaTruKho=1; hoàn thành không trừ thêm. |
| T16 | Khách trong đơn hoàn thành nhấn Đánh giá, nhập số sao | Ghi DANH_GIA chờ duyệt; gửi lần hai bị từ chối. |
| T17 | Admin duyệt/ẩn đánh giá | Chỉ đánh giá đang hiển thị được xem và tính vào điểm trung bình trên sản phẩm. |
| T18 | Admin hủy một đơn Chờ rồi một đơn Đã xác nhận | Hủy đơn chờ không đổi tồn; hủy đơn đã xác nhận hoàn tồn một lần, DaTruKho=0. |
| T19 | Admin sửa tồn bằng form cũ trong lúc đơn vừa được xác nhận/hủy/hoàn | Form từ chối ghi đè tồn cũ, yêu cầu tải lại. |
| T20 | Admin thử xóa sản phẩm/quy cách đã nằm trong đơn | Bản ghi được ẩn, không làm mất lịch sử đơn. |
| T21 | Mở URL đơn của tài khoản khác hoặc gửi POST quản trị không đăng nhập | Từ chối truy cập, không tiết lộ dữ liệu. |
| T22 | Khách hủy đơn của mình ở trạng thái 0 rồi ở trạng thái 1 | Trạng thái về 3, lưu lý do; chỉ đơn đã trừ kho mới được cộng lại. |
| T23 | Khách hoàn toàn bộ đơn đã hoàn thành | Trạng thái về 4 ngay, DaTruKho=0, cộng đúng số lượng toàn bộ đơn; không có bước chờ duyệt hoàn. |
| T24 | Gửi lại POST xác nhận/hủy/hoàn đã thành công | Không tăng hoặc giảm tồn thêm; không mở lại đơn hủy/hoàn. |
| T25 | Đơn nhiều quy cách có một dòng thiếu hàng trước lúc admin xác nhận | Toàn bộ lần xác nhận rollback; không trừ dở các dòng khác, đơn vẫn 0. |
| T26 | Hai admin xác nhận đồng thời cùng đơn hoặc hai đơn tranh lượng tồn cuối | Không trừ trùng, không âm tồn; yêu cầu không đủ hàng không được xác nhận. |
| T27 | Mở link đơn khách vãng lai mới với token đúng, sai và không có token | Chỉ token đúng được xem/thao tác; đơn khách cũ chưa có token do admin xử lý. |
| T28 | Mở form đánh giá, hoàn đơn ở tab khác, gửi lại form cũ | Không tạo đánh giá mới cho đơn đã hoàn. |
| T29 | Đặt đơn khách thành công, thêm giỏ mới, xem lại biên nhận | Giỏ mới không bị xóa, không tạo đơn trùng từ GET. |
| T30 | Trên database bản sao, import migration hai lần | Tồn của các đơn chờ cũ chỉ được cộng lại một lần, cờ 0/1 đúng trạng thái. |

## D. Giới hạn thực tế

- Mã OTP chỉ hiển thị trong **chế độ demo**, chưa thực sự gửi qua Gmail/SMS. **Không đưa bản demo trực tiếp lên hosting công khai như một hệ thống xác minh thật.**
- Đồ án chuyên ngành chỉ hỗ trợ thanh toán COD; không có tích hợp cổng ngân hàng, quản lý shipper hay báo cáo tài chính nâng cao.
- Hủy/hoàn áp dụng toàn bộ đơn; thao tác hoàn ghi nhận và cộng kho ngay, chưa tích hợp hoàn tiền hoặc quy trình admin duyệt nhận hàng hoàn.
- `database.sql` đặt lại toàn bộ database; tuyệt đối Export nếu bạn có đơn, tài khoản hoặc sản phẩm tự nhập trước đó.
- Chạy T01–T30 trên WAMP/MySQL của bạn. Có thể chạy thêm `php tests/tests_order_workflow.php` và `php tests/tests_order_migration.php` trên MySQL/MariaDB bằng database test tạm riêng; đọc phần đầu file về quyền và cấu hình. Kết quả của bản giao xem `KET_QUA_KIEM_THU_DON_HANG_20261201.json`, bao gồm các lỗi kỳ vọng test tìm kiếm đã tồn tại trong ZIP gốc; không suy ra toàn bộ nghiệp vụ đạt chỉ từ việc lint thành công.
