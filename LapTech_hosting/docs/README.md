CAP NHAT 04/12/2026: Giu 13 bang, nhap thuong hieu trong SAN_PHAM.ThuongHieu. Xem HUONG_DAN_NHAP_THUONG_HIEU_20261204.txt o thu muc goc. Quy trinh hoan hang moi: khach gui yeu cau (5), Admin xac nhan (4) moi cong kho. Noi dung cu ben duoi la tai lieu tham chieu lich su; uu tien huong dan moi.

> **Nâng cấp 01/12/2026 — Admin xác nhận đơn, khách hủy/hoàn đơn:** xem [HUONG_DAN_DON_HANG_THU_CONG_20261201.md](HUONG_DAN_DON_HANG_THU_CONG_20261201.md). Database đang dùng bản `LapTech_hosting(4).zip` phải chạy `database/migrate_manual_order_confirmation.sql`; database vẫn 13 bảng.

# LAPTECH - Website demo PHP + MySQL

Bản source cập nhật ngày 01/12/2026 từ `LapTech_hosting(4).zip`, gồm OTP demo, giỏ MySQL theo tài khoản, tìm kiếm/bộ lọc và quy trình xác nhận thủ công. Tài liệu đối chiếu 16 quy trình được cập nhật theo source; các bản audit cũ giữ vai trò tài liệu lịch sử.

## Cấu trúc

`index.php` luôn nằm ở thư mục gốc để dễ đưa lên WAMP/hosting.

```text
LapTech_hosting/
├── index.php
├── index.html                  # hỗ trợ nút Go Live chuyển sang WAMP
├── api/
│   ├── cart_sync.php          # Đối chiếu giá/tồn cho giỏ khách
│   └── account_cart.php       # Giỏ MySQL của tài khoản
├── auth/
│   ├── login.php
│   ├── cart_choice.php        # Chọn Có/Không gộp giỏ khách
│   ├── register.php
│   ├── verify_register.php
│   ├── forgot_password.php
│   ├── reset_password.php
│   └── logout.php
├── pages/
│   ├── product.php
│   ├── cart.php
│   ├── checkout.php
│   ├── account.php
│   ├── profile.php
│   ├── change_phone.php
│   ├── address_form.php
│   ├── address_delete.php
│   ├── address_default.php
│   ├── order_detail.php
│   ├── order_action.php        # Khách hủy/hoàn đơn, kiểm tra chủ đơn/khóa riêng
│   └── review.php               # Khách gửi đánh giá từ đơn hoàn thành
├── admin/
│   ├── index.php
│   ├── categories.php
│   ├── category_form.php
│   ├── category_status.php
│   ├── products.php
│   ├── product_form.php
│   ├── product_delete.php
│   ├── variants.php
│   ├── variant_form.php
│   ├── variant_delete.php
│   ├── orders.php
│   ├── order_detail.php
│   ├── order_status.php
│   ├── promotions.php / promotion_form.php / promotion_action.php
│   ├── reviews.php / review_action.php
│   └── customers.php / customer_action.php
├── includes/
│   ├── cart_repository.php    # Nghiệp vụ giỏ tài khoản, transaction
│   └── order_workflow.php     # Xác nhận thủ công và trừ/hoàn kho
├── css/
├── js/
├── images/
│   └── uploads/
├── database/
│   ├── database.sql             # Cài từ đầu, CẢNH BÁO xóa database cũ
│   ├── migrate_update_web.sql   # Nâng cấp từ bản cũ trước tháng 11
│   ├── migrate_cart_tai_khoan.sql  # Chỉ thêm 2 bảng giỏ tài khoản
│   ├── migrate_manual_order_confirmation.sql # Nâng cấp đơn hiện có
│   └── kiem_tra_luan_van.sql      # SELECT kiểm tra 13 bảng (không sửa)
└── docs/
    ├── README.md
    ├── AUDIT_LUANVAN.md
    ├── QUY_TRINH_GIO_HANG_TAI_KHOAN.md
    └── HUONG_DAN_DON_HANG_THU_CONG_20261201.md
```

## Cài mới trên WAMP

1. Giải nén thư mục `LapTech_hosting` vào `C:\wamp64\www\LapTech_hosting`.
2. Bật WampServer với PHP 8.1 trở lên, `pdo_mysql`, `fileinfo`.
3. Vào phpMyAdmin và import `database/database.sql`.
4. Mở `http://localhost/LapTech_hosting/`.

**Chọn 1 trong 2 trường hợp:**

- **Mới cài lần đầu, chưa có dữ liệu cần giữ:** import `database/database.sql`.
  File này có `DROP DATABASE IF EXISTS laptop_store_demo`: sẽ xóa mọi dữ liệu trước đó.
- **Đang dùng `LapTech_hosting(4).zip`, đã có 13 bảng và dữ liệu cần giữ:**
  tạm ngừng thao tác đặt/xử lý đơn, sao lưu database, chọn đúng database
  trong phpMyAdmin và import `database/migrate_manual_order_confirmation.sql`.
  Migration thêm sáu cột trong `DON_HANG`, mở rộng trạng thái và trả lại lượng
  đã bị trừ của đơn chờ cũ đúng một lần. Không import lại `database.sql`.

Không import cả `database.sql` và migration liên tiếp nếu vừa cài mới.
Nếu còn dùng database cũ hơn bản đính kèm, kiểm tra cấu trúc trước khi dùng các
migration `migrate_update_web.sql`, `migrate_cart_tai_khoan.sql`,
`migrate_product_filter.sql`; các script cũ không phải đều chạy lặp được.
Migration đơn hàng mới áp dụng cho cấu trúc của bản `LapTech_hosting(4).zip`.

## Tài khoản demo

- ADMIN: `0900000001` / `Admin@123`
- Khách thường: `0900000002` / `Khach@123`
- Khách VIP: `0900000003` / `Vip@123`

Có thể đăng nhập bằng số điện thoại hoặc email đã có trong tài khoản.

## Các chức năng hoàn thiện theo luận văn

- Khách hàng: xem/tìm/lọc sản phẩm, chọn quy cách, giỏ khách/giỏ tài khoản có chọn gộp, checkout COD, đăng ký/đăng nhập/OTP demo/quên mật khẩu, hồ sơ/địa chỉ, lịch sử và chi tiết đơn, hủy/hoàn toàn bộ đơn, đánh giá đã mua.
- Admin: quản lý danh mục, sản phẩm/quy cách, upload ảnh, tạo/sửa/bật/tắt khuyến mãi gắn sản phẩm và hạng khách, quản lý đơn và hoàn tồn, duyệt/ẩn đánh giá, quản lý tài khoản và hạng VIP.
- Trạng thái đơn: 0 Chờ xác nhận, 1 Đã xác nhận, 2 Đã hoàn thành, 3 Đã hủy, 4 Đã hoàn hàng. Đặt đơn chưa trừ kho; admin xác nhận mới trừ. Hủy từ 0 giữ nguyên kho, hủy từ 1 hoặc hoàn từ 2 cộng lại lượng đã trừ đúng một lần.
- Hoàn hàng ghi nhận ngay cho toàn bộ đơn, chưa có hàng đợi duyệt hoàn và chưa tích hợp hoàn tiền. Đơn vãng lai mới được quản lý bằng link riêng; đơn vãng lai cũ do admin xử lý.
- Khuyến mãi: tự động chọn một chương trình có mức giảm tiền lớn nhất trên mỗi dòng, không cộng dồn.
- Đánh giá: chỉ chủ tài khoản có dòng đơn hoàn thành mới được đánh giá một lần; Admin duyệt mới công khai; trung bình sao chỉ lấy đánh giá đã duyệt.
- Kiểm tra phiên tại máy chủ: tài khoản bị khóa không tiếp tục thực hiện được yêu cầu; khi Admin nâng VIP, phiên của khách được cập nhật từ DB ở request kế tiếp.

**Lưu ý với database đã có:** thay PHP mà chưa chạy migration đơn hàng mới sẽ thiếu cột. Đọc [hướng dẫn nâng cấp](HUONG_DAN_DON_HANG_THU_CONG_20261201.md) để biết quyền database cần có, xử lý đơn cũ và các kịch bản kiểm thử. Giữ `includes/config.php` cùng ảnh đã upload khi chép source lên môi trường đang dùng.

Xem `docs/DOI_CHIEU_16_NGHIEP_VU.md` và `docs/HUONG_DAN_TEST_WAMP.md` để biết tất cả đường dẫn và trình tự demo.

## Bảo mật, hosting và giới hạn

- `index.php` ở root; `index.html` chỉ nhận biết VS Code Live Server tại localhost:5500-5503 và chuyển qua WAMP. Trên hosting, chuyển đến `index.php` cùng tên miền, không điều hướng về localhost.
- Để dùng hosting công khai, phải tích hợp dịch vụ OTP thật thay cho chế độ hiển thị mã; đổi mật khẩu mẫu, cấu hình HTTPS và quyền truy cập.
- Test `php tests/smoke_functions.php` (CLI, không cần MySQL); `tests/` bị chặn HTTP bởi `.htaccess` trên Apache.
- Kiểm thử transaction và migration có trong `tests/tests_order_workflow.php`, `tests/tests_order_migration.php`; test dùng database tạm riêng và cần MySQL/MariaDB thực. Kết quả cùng các lỗi test tìm kiếm đã có từ ZIP gốc xem [KET_QUA_KIEM_THU_DON_HANG_20261201.json](KET_QUA_KIEM_THU_DON_HANG_20261201.json). Vẫn chạy các kịch bản WAMP trên môi trường triển khai của bạn trước khi demo.

## Nâng cấp menu danh mục 30/11/2026
Xem `HUONG_DAN_MENU_DANH_MUC_20261130.md`. Riêng thay đổi menu không thêm migration; nâng cấp đơn hàng ngày 01/12/2026 vẫn phải chạy migration như hướng dẫn trên.
