# Quy trình giỏ khách và giỏ tài khoản – LAPTECH

## 1. Phân biệt hai nguồn dữ liệu

| Người dùng | Lưu trữ | Mã định danh | Hiệu lực |
|---|---|---|---|
| Khách vãng lai | `localStorage` của trình duyệt | `variantId` trong `laptop_store_cart_v1` | Chỉ cùng website/trình duyệt/hồ sơ |
| Khách có tài khoản | Bảng `GIO_HANG` + `CHI_TIET_GIO_HANG` trên MySQL | `GIO_HANG.MaTaiKhoan` lấy từ PHP session | Qua lần đăng nhập, kể cả thiết bị khác |

Không tự cộng giỏ khách vào tài khoản khi đăng nhập.

## 2. Luồng đăng nhập

1. Khách đăng nhập bằng SĐT/email + mật khẩu hợp lệ.
2. PHP tạo lại session ID và lưu đúng MaTaiKhoan.
3. Nếu tài khoản không phải ADMIN, chuyển `auth/cart_choice.php`.
4. JavaScript đọc giỏ khách trên đúng trình duyệt:
   - **Rỗng:** gửi `use_saved`, chuyển đến giỏ tài khoản.
   - **Có sản phẩm:** hiển thị lựa chọn **Có / Không**.
5. **Có:** gửi danh sách `{variantId, quantity}` lên PHP;
   PHP khóa giỏ tài khoản, cộng số lượng theo MaQuyCach, commit.
   Chỉ sau response thành công, JS mới xóa giỏ khách.
6. **Không:** PHP không sửa các dòng giỏ tài khoản, tải giỏ cũ.
   Giỏ khách giữ nguyên trên trình duyệt để dùng lại sau khi đăng xuất.
7. Khi người dùng mở giỏ, PHP đọc theo MaTaiKhoan trong session.
   Không tin MaTaiKhoan gửi từ form, URL hay localStorage.

## 3. Quy tắc thêm, sửa và xóa

- Khách chưa đăng nhập: thao tác trên localStorage theo **MaQuyCach**.
- Đã đăng nhập: thao tác qua `api/account_cart.php`.
- Thêm cùng MaQuyCach: cộng vào dòng đang có, không tạo hai dòng trùng.
- Sửa số lượng: nguyên dương, không vượt quá tồn kho hiện tại.
- Xóa: xóa đúng một dòng; thay đổi không tác động tới giỏ của tài khoản khác.
- Giỏ lưu thành công thì đóng tab hoặc đăng xuất không làm mất các dòng đã lưu.
- Giỏ tài khoản và giỏ khách không bao giờ dùng chung nguồn lưu.

## 4. Tạo đơn COD

- Khách vãng lai: PHP đọc `cart_json` của trình duyệt, kiểm tra giá/tồn trong giao dịch.
- Tài khoản: PHP đọc lại các dòng `CHI_TIET_GIO_HANG` từ MySQL **trong giao dịch có khóa**.
- Nếu dữ liệu hợp lệ: ghi đơn chờ (`TrangThai=0`, `DaTruKho=0`) và chi tiết,
  chưa trừ hoặc giữ tồn; riêng tài khoản thì xóa các dòng giỏ trong cùng transaction
  để bảo đảm toàn bộ hoặc không có gì được lưu.
- Khi lỗi: rollback toàn bộ; không xóa giỏ, hiển thị thông báo.
- Giỏ bị ẩn/hết hàng vẫn hiển thị cảnh báo và phải xử lý trước khi đặt.
- Admin xác nhận thủ công mới kiểm tra lại và trừ tồn. Nếu một dòng thiếu hàng,
  toàn bộ lần xác nhận rollback, đơn vẫn chờ.
- Hủy đơn chờ giữ nguyên tồn; hủy đơn đã xác nhận hoặc hoàn đơn đã hoàn thành
  cộng lại số lượng đã trừ đúng một lần. Hủy/hoàn áp dụng toàn bộ đơn.
- Đơn vãng lai mới có link quản lý riêng trên biên nhận; đơn vãng lai cũ chưa có
  khóa riêng vẫn do admin xử lý. Tải lại biên nhận không gửi lại POST hoặc xóa giỏ mới.
- Database đang dùng bản cũ cần `database/migrate_manual_order_confirmation.sql`;
  xem `HUONG_DAN_DON_HANG_THU_CONG_20261201.md` trước khi nâng cấp.

## 5. Các thay đổi bắt buộc trong luận văn nếu sử dụng source này

Bản luận văn cũ mô tả giỏ **độc lập với tài khoản và chỉ lưu localStorage**.
Thiết kế mới không còn đúng mô tả đó. Khi cập nhật luận văn cần:

1. Bổ sung **GIO_HANG**, **CHI_TIET_GIO_HANG** vào ERD và từ điển dữ liệu:
   - `TAI_KHOAN 1 — 0..1 GIO_HANG` (tạo giỏ khi cần).
   - `GIO_HANG 1 — 0..N CHI_TIET_GIO_HANG`.
   - `QUY_CACH_SAN_PHAM 1 — 0..N CHI_TIET_GIO_HANG`.
2. Sửa mô tả nghiệp vụ “Lưu/khôi phục giỏ hàng” thành 2 trường hợp,
   bổ sung bước lựa chọn **Gộp / Dùng giỏ tài khoản** khi đăng nhập.
3. Sửa Use Case Quản lý giỏ: đăng nhập không tự chuyển giỏ khách;
   thêm các bước xử lý gộp có sự đồng ý của người dùng.
4. Thêm sơ đồ hoạt động/tuần tự cho lưu giỏ tài khoản và khi đặt COD.
5. Cập nhật hình màn hình giỏ (khách/tài khoản) và màn hình lựa chọn sau đăng nhập.
6. Giữ nguyên quy tắc guest checkout và giá/tồn/khuyến mãi lấy từ MySQL.
7. Tách tạo đơn chờ và admin xác nhận: trừ kho chỉ ở bước xác nhận, bổ sung
   trạng thái hoàn hàng `4`, sáu cột của `DON_HANG`, cùng các nhánh hủy/hoàn và hoàn kho.

## 6. Tìm kiếm sản phẩm (Use Case)

1. Nhập tên sản phẩm; có thể chọn danh mục.
2. Chuẩn hóa khoảng trắng và giới hạn từ khóa tối đa 100 ký tự.
3. Nếu danh mục không tồn tại hoặc bị ẩn, cảnh báo yêu cầu chọn lại,
   không truy vấn danh mục đó.
4. Chỉ hiển thị `DANH_MUC.TrangThai=1` và `SAN_PHAM.TrangThai=1`.
5. `includes/search.php` chuẩn hóa và xếp hạng khớp theo tên sản phẩm cùng tên
   danh mục; các bộ lọc tiếp tục áp dụng trên kết quả tìm kiếm.
6. Rỗng từ khóa: hiển thị danh sách theo danh mục/bộ lọc đang chọn.
7. Không có kết quả: thông báo và giữ lại từ khóa để tìm lại.
