# Đối chiếu chức năng LAPTECH với luận văn chuyên ngành

**Căn cứ khung 16 quy trình:** `LUANVAN_LapTech_ThietKeManHinh_Figma.docx`, Chương 2 mục 2.3.1 và Chương 3. Tài liệu được cập nhật theo **source ngày 01/12/2026**, gồm xác nhận đơn thủ công và khách hủy/hoàn đơn. Những ghi chú về Word cũ bên dưới là đối chiếu lịch sử, không khẳng định nội dung của bản luận văn mới nhất chưa được mở lại ở lần sửa source này.

## Chức năng khách hàng

| Mục luận văn | Chức năng và quy tắc | Mã nguồn chính |
|---|---|---|
| 2.3.1.1 | Xem sản phẩm, chọn màu/quy cách có giá và tồn riêng | `index.php`, `pages/product.php` |
| 2.3.1.2 | Tìm theo tên, lọc danh mục, chỉ hiện sản phẩm/danh mục đang bán | `index.php`, `includes/header.php` |
| 2.3.1.3 | Thêm/sửa/xóa dòng giỏ theo MaQuyCach, không giữ tồn | `js/cart.js`, `api/account_cart.php` |
| 2.3.1.4 | Khôi phục giỏ, đối chiếu giá và tồn hiện tại | `api/cart_sync.php`, `includes/cart_repository.php` |
| 2.3.1.5 | COD khách vãng lai/đăng nhập, xét ưu đãi lớn nhất, tạo đơn chờ và chi tiết trong transaction; chưa trừ tồn | `pages/checkout.php`, `includes/functions.php` |
| 2.3.1.6 | Đăng ký tài khoản thường, mật khẩu băm; OTP demo 6 số | `auth/register.php`, `auth/verify_register.php` |
| 2.3.1.7 | Đăng nhập/đăng xuất; phiên khách không cấp quyền Admin | `auth/login.php`, `auth/logout.php`, `auth/cart_choice.php` |
| 2.3.1.8 | Xem đơn của tài khoản hoặc link riêng cho đơn vãng lai mới; hủy trạng thái 0/1, hoàn toàn bộ trạng thái 2 | `pages/account.php`, `pages/order_detail.php`, `pages/order_action.php`, `includes/order_workflow.php` |
| 2.3.1.9 | Chỉ đánh giá một lần/dòng đơn hoàn thành của mình, chờ duyệt | `pages/review.php` |

## Chức năng quản trị (Admin duy nhất)

| Mục luận văn | Chức năng và quy tắc | Mã nguồn chính |
|---|---|---|
| 2.3.1.10 | Xác thực vai trò ADMIN tại máy chủ, kiểm tra lại khi tài khoản bị khóa | `auth/login.php`, `includes/functions.php` |
| 2.3.1.11 | Thêm/sửa/ẩn/hiện danh mục | `admin/categories.php`, `admin/category_form.php`, `admin/category_status.php` |
| 2.3.1.12 | CRUD sản phẩm/quy cách, upload ảnh kiểm tra MIME, bảo toàn đơn cũ; sửa tồn chống ghi đè | `admin/products.php`, `admin/product_form.php`, `admin/variants.php`, `admin/variant_form.php`, `admin/*_delete.php` |
| 2.3.1.13 | Thêm/sửa/tắt/xóa khi chưa dùng khuyến mãi, gắn nhiều sản phẩm, giới hạn theo role, thời gian | `admin/promotions.php`, `admin/promotion_form.php`, `admin/promotion_action.php` |
| 2.3.1.14 | Admin xác nhận 0→1 mới trừ kho; hoàn thành 1→2 không trừ thêm; hủy 0/1→3; hoàn 2→4; hoàn tồn khi đã trừ | `admin/orders.php`, `admin/order_detail.php`, `admin/order_status.php`, `includes/order_workflow.php` |
| 2.3.1.15 | Admin duyệt/ẩn đánh giá, không sửa nội dung; điểm trung bình chỉ tính đánh giá duyệt | `admin/reviews.php`, `admin/review_action.php`, `pages/product.php` |
| 2.3.1.16 | Khóa/mở khách, nâng/hạ KHACH_VIP; không tạo role nhân viên | `admin/customers.php`, `admin/customer_action.php` |

## Các điểm bổ sung do yêu cầu sau khi viết bản Word

1. **Giỏ tài khoản**: luận văn Word 3.2.4 ghi chỉ dùng `localStorage` và không gắn tài khoản. Theo yêu cầu 20/11, source hiện tách giỏ vãng lai (`localStorage`) và giỏ tài khoản (`GIO_HANG`, `CHI_TIET_GIO_HANG` trong MySQL), có lựa chọn **Gộp / Giữ giỏ đã lưu**. Cần cập nhật ERD/Use Case/sơ đồ giỏ trong Word khi nộp.
2. **Đăng ký OTP**: phần mô tả nghiệp vụ 2.3.1.6 của phiên bản Word cũ dùng email chính, nhưng các hình 3.3 sau đó mô tả đăng ký bằng SĐT/OTP. Source dùng SĐT bắt buộc, email tùy chọn, OTP demo hiển thị trên màn hình; chưa gửi SMS/email thật. Cần chỉnh phần mô tả cho khớp.
3. **Địa chỉ tài khoản**: source có thêm `DIA_CHI_TAI_KHOAN` để lưu nhiều địa chỉ, vẫn chốt thông tin người nhận trong `DON_HANG`. ERD Word bản cũ chưa bổ sung bảng này.
4. **Cơ sở dữ liệu**: bản Word tham chiếu cũ mô tả 10 thực thể, source hiện là **13 bảng** (10 bảng cốt lõi + `DIA_CHI_TAI_KHOAN`, `GIO_HANG`, `CHI_TIET_GIO_HANG`).
5. **Hình thiết kế màn hình**: file Word có 21 màn hình SVG dựa trên source cũ. Các màn hình quản lý khuyến mãi/duyệt đánh giá/quản lý khách và form gửi đánh giá được thêm ở phiên bản này; cần bổ sung hình vào mục 3.3 nếu muốn đồng nhất hình ảnh tuyệt đối.
6. **Xác nhận, hủy và hoàn đơn (01/12/2026)**: tách tạo đơn chờ và trừ tồn tại lúc admin xác nhận. Thêm trạng thái `4 = Đã hoàn hàng`, sáu cột của `DON_HANG`, khách hủy đơn 0/1 và hoàn toàn bộ đơn 2. Hủy đơn chờ không cộng kho; các đơn đã trừ được hoàn kho một lần. Đơn vãng lai mới có link riêng; đơn cũ chưa có token vẫn do admin xử lý. Xem `HUONG_DAN_DON_HANG_THU_CONG_20261201.md` để cập nhật sơ đồ và từ điển dữ liệu.
7. **Phạm vi hoàn hàng hiện có**: khách nhập lý do rồi ghi nhận hoàn và cộng kho ngay cho toàn bộ đơn; chưa có hàng đợi admin duyệt yêu cầu, hoàn một phần hoặc tích hợp hoàn tiền.

**Không bổ sung nhân viên, người giao hàng, cổng thanh toán trực tuyến** vì các phần này nằm ngoài phạm vi/chưa được chốt triển khai của luận văn chuyên ngành hiện tại.

## Bảo toàn dữ liệu và kiểm tra triển khai

- `QUY_CACH_SAN_PHAM.SoLuongTon` là số lượng còn **có thể bán** sau các đơn đã được xác nhận. Giỏ và đơn chờ không giữ tồn; chỉ bước admin xác nhận thành công mới trừ.
- `DON_HANG` chứa giá chốt trong các dòng `CHI_TIET_DON_HANG`; cập nhật giá hay khuyến mãi không sửa lịch sử.
- Hủy hợp lệ ở trạng thái 0/1; từ 0 không cộng tồn, từ 1 hoàn số đã trừ. Hoàn hàng hợp lệ từ 2 sang 4 và cộng kho toàn bộ đơn đúng một lần. `DaTruKho` và trạng thái cập nhật cùng transaction với tồn.
- Đánh giá bị chặn nếu không thuộc tài khoản đang đăng nhập, đơn chưa hoàn thành hoặc dòng đã có đánh giá.
- VIP chỉ do Admin thay đổi; ưu đãi cao nhất trong các khuyến mãi phù hợp được chọn riêng cho từng dòng.
- Các route quản trị đều gọi `require_admin()`, các thao tác ghi dùng CSRF và prepared statements.
- Endpoint khách kiểm tra chủ tài khoản hoặc token của đơn vãng lai trong transaction. Đánh giá kiểm tra lại trạng thái 2 dưới khóa đơn, tránh gửi form cũ sau hoàn hàng.
- Database bản `LapTech_hosting(4).zip` phải chạy `migrate_manual_order_confirmation.sql` khi ngừng thao tác: đơn chờ cũ được trả lại tồn một lần, đơn đã xác nhận/hoàn thành giữ cờ đã trừ; vẫn giữ 13 bảng.

### Kiểm tra triển khai

Kiểm thử workflow và migration có trong `tests/tests_order_workflow.php`, `tests/tests_order_migration.php`, sử dụng MySQL/MariaDB và database tạm riêng. Xem `KET_QUA_KIEM_THU_DON_HANG_20261201.json` cùng `HUONG_DAN_TEST_WAMP.md` để đối chiếu kết quả và các tình huống trên máy triển khai. Tài liệu này không thay thế việc mở lại bản Word cuối cùng để kiểm tra từng hình, bảng và đoạn mô tả.
