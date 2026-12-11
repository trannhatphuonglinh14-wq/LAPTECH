CAP NHAT 04/12/2026: Giu 13 bang, nhap thuong hieu trong SAN_PHAM.ThuongHieu. Xem HUONG_DAN_NHAP_THUONG_HIEU_20261204.txt o thu muc goc. Quy trinh hoan hang moi: khach gui yeu cau (5), Admin xac nhan (4) moi cong kho. Noi dung cu ben duoi la tai lieu tham chieu lich su; uu tien huong dan moi.

# LAPTECH — Xác nhận đơn thủ công, hủy và hoàn đơn

Ngày cập nhật: **01/12/2026**. Áp dụng cho source nâng cấp từ `LapTech_hosting(4).zip`.

## 1. Hành vi sau khi cập nhật

Khách đặt COD tạo đơn **Chờ xác nhận**, chưa trừ và chưa giữ tồn kho. Admin phải bấm **Xác nhận đơn**; máy chủ kiểm tra lại toàn bộ quy cách rồi mới trừ hàng. Nếu bất kỳ dòng nào không đủ tồn hoặc đã ngừng bán, toàn bộ lần xác nhận bị hủy: đơn vẫn chờ, các quy cách không bị trừ dở dang.

Khách có thể hủy toàn bộ đơn khi đơn đang chờ hoặc đã xác nhận. Sau khi đơn hoàn thành, khách có thể hoàn toàn bộ đơn. Khách nhập lý do và xác nhận thao tác; hệ thống ghi nhận ngay, không có hàng đợi chờ admin duyệt hoàn hàng. Hủy/hoàn chưa hỗ trợ chọn riêng một dòng hoặc hoàn một phần số lượng.

Chức năng hoàn hàng cập nhật trạng thái và tồn kho. Source sử dụng COD, chưa tích hợp hoàn tiền qua ngân hàng/cổng thanh toán và không tự thực hiện chuyển tiền cho khách. Việc nhận lại hàng, đối soát COD và hoàn tiền thực tế do cửa hàng xử lý ngoài chương trình.

## 2. Trạng thái và tác động tới kho

`DaTruKho` phản ánh lượng hàng hiện còn được trừ cho đơn, không phải dấu ghi “đơn đã từng được xác nhận”. Sau khi hoàn kho, cờ trở về `0`.

| Mã | Trạng thái | `DaTruKho` | Thao tác admin được phép | Thao tác khách được phép |
|---|---|---|---|---|
| `0` | Chờ xác nhận | `0` | Xác nhận → `1`; hủy → `3` | Hủy → `3` |
| `1` | Đã xác nhận | `1` | Hoàn thành → `2`; hủy → `3` | Hủy → `3` |
| `2` | Đã hoàn thành | `1` | Hoàn đơn → `4` | Hoàn đơn → `4` |
| `3` | Đã hủy | `0` | Không chuyển tiếp | Không chuyển tiếp |
| `4` | Đã hoàn hàng | `0` | Không chuyển tiếp | Không chuyển tiếp |

| Thao tác | Tác động lên `QUY_CACH_SAN_PHAM.SoLuongTon` |
|---|---|
| Thêm giỏ hoặc tạo đơn chờ | Không thay đổi |
| Admin xác nhận `0 → 1` | Trừ số lượng của từng quy cách trong đơn |
| Admin hoàn thành `1 → 2` | Không trừ thêm |
| Hủy đơn chờ `0 → 3` | Không cộng thêm, vì đơn chưa trừ kho |
| Hủy đơn đã xác nhận `1 → 3` | Cộng lại số lượng đã trừ |
| Hoàn đơn đã hoàn thành `2 → 4` | Cộng lại số lượng đã trừ |
| Gửi lặp thao tác về đúng trạng thái đã đạt | Không thay đổi thêm |

**Ví dụ:** quy cách có tồn `10`, khách đặt `2` thì tồn vẫn `10`; admin xác nhận thì còn `8`; khách hủy đơn đã xác nhận thì trở về `10`. Nếu khách hủy ngay lúc đơn còn chờ, tồn giữ nguyên `10`, không tăng thành `12`. Nếu admin hoàn thành đơn đang có tồn `8`, tồn vẫn `8`; khi hoàn toàn bộ đơn, tồn trở về `10`.

Đơn chờ không giữ hàng nên nhiều khách có thể đặt cùng phần tồn hiện có. Thứ tự admin xác nhận và số lượng thực tế tại lúc xác nhận quyết định đơn nào đủ hàng. Source không cho xác nhận thiếu một phần đơn và không tự chuyển đơn thiếu hàng sang đã xác nhận.

## 3. Nâng cấp khi đang có database và dữ liệu cần giữ

Đối với database đang dùng cùng `LapTech_hosting(4).zip`, **bắt buộc chạy migration mới**. Chỉ chép file PHP chưa đủ vì workflow cần các cột bổ sung trong `DON_HANG`.

1. Tạm ngừng người dùng đặt đơn và admin xử lý đơn trong lúc cập nhật; đóng các tab cũ đang thao tác.
2. Vào phpMyAdmin → chọn database đang dùng → **Export** để sao lưu. Sao lưu cả thư mục source hiện tại, nhất là `includes/config.php` và `images/uploads/`.
3. Thay các file source bằng bản mới; giữ cấu hình kết nối riêng và ảnh đã tải lên nếu đang triển khai bằng cách chép đè thư mục.
4. Trong phpMyAdmin, chọn **đúng database** mà `DB_NAME` trong `includes/config.php` đang sử dụng.
5. Import **`database/migrate_manual_order_confirmation.sql`**. File này không có `USE laptop_store_demo`, nên database đang chọn là nơi được cập nhật.
6. Chỉ tiếp tục khi import hoàn tất không có lỗi. Nếu lỗi quyền hoặc cấu trúc, xử lý lỗi đó rồi chạy lại migration; không tự sửa tất cả `DaTruKho` thành `0`.
7. Mở lại website, đăng nhập khách/admin và chạy các kịch bản ở mục 8.

**Không import `database/database.sql` lên database đang có dữ liệu cần giữ.** File cài mới có `DROP DATABASE IF EXISTS laptop_store_demo`, sẽ đặt lại dữ liệu. Migration mới không xóa bảng, đơn hàng hoặc tài khoản.

Script dùng `ALTER TABLE`, truy vấn/cập nhật dữ liệu và procedure tạm; tài khoản import cần quyền phù hợp, gồm `ALTER`, `CREATE ROUTINE`, `ALTER ROUTINE`, `EXECUTE`, `SELECT`, `UPDATE`. Với WAMP, dùng tài khoản quản trị database của máy. Nếu hosting không cấp quyền routine, cần nhờ người quản trị database chạy nguyên migration; không bỏ riêng phần chuyển tồn kho.

Migration viết cho MySQL 8.0.16+ hoặc MariaDB 10.2.1+ theo CHECK constraint của source này. Source PHP có kiểu trả về `never`, vì vậy dùng **PHP 8.1 trở lên**, bật `pdo_mysql` và `fileinfo`.

### Các đơn cũ được xử lý thế nào?

Bản cũ đã trừ hàng ngay khi checkout, kể cả đơn chờ. Migration nhận diện các đơn cũ bằng `DaTruKho IS NULL` sau khi thêm cột:

- Đơn cũ trạng thái `0`: cộng lại lượng hàng đã bị trừ, đặt `DaTruKho = 0`; admin sau đó xác nhận mới trừ lại.
- Đơn cũ trạng thái `1` hoặc `2`: giữ nguyên kho hiện tại, đặt `DaTruKho = 1`.
- Đơn cũ trạng thái `3`: giữ nguyên kho hiện tại, đặt `DaTruKho = 0`, vì luồng cũ đã hoàn tồn khi hủy.

Phần cộng kho và chuyển cờ dùng cùng transaction. Khi chạy lại, chỉ các đơn còn cờ `NULL` được chuyển, nên đơn đã chuyển không nhận thêm hàng lần nữa. Nếu chuyển dữ liệu lỗi, handler rollback và giữ dấu `NULL`; bước đổi cột thành `NOT NULL` chỉ chạy sau khi chuyển thành công. Trong lúc chạy phải ngừng source cũ tạo/cập nhật đơn.

Các thời điểm và lý do không có trong dữ liệu cũ được giữ `NULL`, không tự dựng lịch sử. Nếu database từng được sửa tồn thủ công khác quy trình gốc, đối chiếu bản sao lưu trước khi nâng cấp.

## 4. Cài mới

Nếu chưa có dữ liệu cần giữ, giải nén thư mục `LapTech_hosting` vào `C:\wamp64\www\LapTech_hosting`, bật WAMP và import **chỉ** `database/database.sql`. Schema cài mới đã có sáu cột và trạng thái `4`; không cần chạy thêm migration đơn hàng.

Kiểm tra thông số trong `includes/config.php`, sau đó mở `http://localhost/LapTech_hosting/`.

| Vai trò demo | Số điện thoại | Mật khẩu |
|---|---|---|
| Admin | `0900000001` | `Admin@123` |
| Khách thường | `0900000002` | `Khach@123` |
| Khách VIP | `0900000003` | `Vip@123` |

## 5. Sử dụng ở phía admin và khách

### Admin

Mở `admin/orders.php`. Với đơn chờ, bấm **Xác nhận đơn** hoặc vào **Chi tiết** → **Xác nhận đơn hàng**. Nếu thiếu tồn, thông báo chỉ ra sản phẩm và số lượng; admin có thể bổ sung tồn thực tế hoặc hủy đơn kèm lý do. Không tự tăng tồn chỉ để vượt kiểm tra xác nhận.

Sau khi hoàn tất giao hàng, vào đơn đã xác nhận và bấm **Hoàn thành**. Khi cần hủy/hoàn, mở `admin/order_detail.php?id=<mã đơn>`, nhập lý do trong phần xử lý đơn rồi xác nhận. Admin cũng thấy người thực hiện và lý do nếu khách đã hủy/hoàn. Tài khoản ADMIN không dùng trang checkout để tạo đơn khách; muốn thử đặt hàng hãy đăng nhập tài khoản khách hoặc dùng cửa sổ riêng.

### Khách đăng nhập

Vào **Tài khoản → Đơn hàng của tôi** tại `pages/account.php`, mở **Xem chi tiết**. Trang `pages/order_detail.php?id=<mã đơn>` hiển thị nút hủy khi đơn ở trạng thái `0/1` hoặc nút hoàn khi ở trạng thái `2`. Nhập lý do tối đa 500 ký tự và xác nhận. Chỉ tài khoản đã đặt đơn được xem và thao tác đơn đó.

### Khách vãng lai

Sau khi đặt đơn mới, bấm **Xem và quản lý đơn hàng** trên trang thành công rồi lưu đường dẫn. Link có dạng `pages/order_detail.php?id=<mã đơn>&token=<khóa riêng>`, cho phép xem, hủy hoặc hoàn theo trạng thái mà không phải đăng ký tài khoản. Link là quyền truy cập đơn, nên khách giữ riêng để sử dụng lại.

Database chỉ lưu hash của khóa; đoán mã đơn hoặc biết số điện thoại không đủ để truy cập. **Các đơn vãng lai được tạo trước bản nâng cấp không có khóa riêng**, nên khách chưa thể tự mở các đơn đó bằng mã đơn; admin xử lý qua trang quản trị. Migration không tự tạo link công khai cho các đơn cũ.

## 6. Cấu trúc database và nơi sửa source

Database vẫn gồm **13 bảng**. Lần nâng cấp này thêm đúng **sáu cột** vào `DON_HANG`:

| Cột | Kiểu | Ý nghĩa |
|---|---|---|
| `DaTruKho` | `TINYINT NOT NULL DEFAULT 0` | `1` khi lượng hàng của đơn đang được trừ; về `0` sau hoàn kho |
| `NgayXacNhan` | `DATETIME NULL` | Thời điểm admin xác nhận đơn theo luồng mới |
| `NgayHuyHoan` | `DATETIME NULL` | Thời điểm hủy hoặc hoàn đơn |
| `LyDoHuyHoan` | `VARCHAR(500) NULL` | Lý do khách/admin nhập |
| `NguoiHuyHoan` | `VARCHAR(20) NULL` | `ADMIN` hoặc `KHACH_HANG` |
| `MaTraCuuHash` | `CHAR(64) NULL` | SHA-256 của khóa riêng cho đơn vãng lai mới |

`TrangThai` mở rộng từ `0..3` thành `0..4`. Có CHECK cho tập trạng thái, CHECK cờ kho `0/1` và unique index `uq_dh_guest_token` cho hash tra cứu. Giá gốc, giảm giá và thành tiền trong `CHI_TIET_DON_HANG` vẫn là giá chốt tại checkout; admin xác nhận không tính lại lịch sử giá.

| Source | Vai trò trong luồng mới |
|---|---|
| `pages/checkout.php` | Tạo đơn chờ với `DaTruKho=0`, không trừ kho; khóa giỏ tài khoản; phát link đơn khách; nonce và chuyển hướng sau POST |
| `includes/order_workflow.php` | Quyền sở hữu, các bước chuyển trạng thái, transaction, trừ/hoàn kho |
| `admin/order_status.php` | Endpoint POST của admin, xác thực ADMIN và CSRF trước khi gọi workflow |
| `admin/orders.php`, `admin/order_detail.php` | Nút xác nhận/hoàn thành/hủy/hoàn và thông tin xử lý |
| `pages/order_action.php` | Endpoint POST hủy/hoàn phía khách, xác minh chủ đơn hoặc khóa riêng |
| `pages/account.php`, `pages/order_detail.php` | Danh sách, chi tiết và biểu mẫu thao tác theo trạng thái |
| `pages/review.php` | Kiểm tra lại đơn trong transaction khi gửi đánh giá; chặn biểu mẫu cũ sau khi đơn đã hoàn |
| `includes/functions.php` | Nhãn trạng thái mới và kiểm tra CSRF |
| `css/style.css` | Cách trình bày biểu mẫu xử lý đơn |
| `database/database.sql` | Schema và dữ liệu cho cài mới |
| `database/migrate_manual_order_confirmation.sql` | Chuyển database hiện có và điều chỉnh các đơn cũ |
| `tests/tests_order_workflow.php`, `tests/tests_order_migration.php` | Kiểm thử workflow và chuyển dữ liệu cũ với MySQL/MariaDB thực |

### Gắn sự kiện hoặc mở rộng giao diện

Giữ form thao tác ở phương thức POST và có `csrf_field()`. Admin gửi `id`, `status`, `reason` tới `admin/order_status.php`; `return_to=detail` giúp quay lại trang chi tiết. Khách gửi `id`, `action=cancel` hoặc `action=return`, `reason`, và `token` nếu là đơn vãng lai tới `pages/order_action.php`.

Không cập nhật `TrangThai` hoặc tồn kho trực tiếp trong JavaScript. `order_change_status()` nhận vai trò từ endpoint đã xác thực, khóa `DON_HANG` trước, kiểm tra quyền và chuyển trạng thái, rồi xử lý quy cách theo mã tăng dần. Chỉ khi toàn bộ phần việc thành công mới commit. Giữ điểm xử lý chung này nếu sau đó đổi nút hoặc dùng AJAX.

## 7. Những trường hợp được bảo vệ

- Hai admin xác nhận cùng đơn: lần đầu trừ kho; lần sau không trừ thêm.
- Hai đơn cùng tranh lượng tồn cuối: xác nhận kiểm tra trong transaction có khóa, không cho tồn âm.
- Khách hủy đồng thời với admin xác nhận: hai yêu cầu xử lý lần lượt trên cùng khóa đơn; kết quả tồn phù hợp trạng thái cuối.
- Khách mở form rồi đơn đã đổi trạng thái ở tab khác: máy chủ kiểm tra lại, không tin trạng thái gửi từ trình duyệt.
- Hủy/hoàn lặp: không cộng kho thêm; trạng thái hủy/hoàn không mở lại.
- Sản phẩm bị ẩn sau khi đã xác nhận: vẫn hoàn lại kho khi hủy/hoàn.
- Lý do trống, quá dài, thiếu CSRF hoặc sai chủ đơn: không được cập nhật.
- Đơn đã hoàn: không gửi được đánh giá mới, kể cả biểu mẫu đã mở trước đó. Đánh giá đã tồn tại vẫn giữ lịch sử và theo quy trình duyệt hiện có.
- Tải lại trang đặt thành công không gửi lại POST. Giỏ vãng lai chỉ được xóa sau thành công, một lần cho biên nhận và khi số lượng vẫn trùng giỏ đã gửi; nếu tab khác đã sửa giỏ thì giữ để khách kiểm tra.

Nonce checkout chống gửi lặp trong phiên thông thường; đây chưa phải cơ chế định danh yêu cầu ghi bền vững trong database khi máy chủ/session gặp sự cố ngay sau commit.

## 8. Kiểm thử trước khi demo

Ghi lại tồn ban đầu của từng quy cách, dùng tài khoản khách và admin ở hai trình duyệt/cửa sổ riêng để tránh nhầm phiên.

| Ca | Thao tác | Kết quả mong đợi |
|---|---|---|
| D01 | Khách đặt 2 sản phẩm đang tồn 10 | Đơn `0`, cờ `0`, tồn 10 |
| D02 | Hủy đơn D01 khi còn chờ | Đơn `3`, cờ `0`, tồn vẫn 10 |
| D03 | Tạo đơn khác 2 sản phẩm, admin xác nhận | Đơn `1`, cờ `1`, tồn 8 |
| D04 | Gửi lại xác nhận của D03 | Vẫn tồn 8 |
| D05 | Khách hủy D03 | Đơn `3`, cờ `0`, tồn 10; lưu lý do |
| D06 | Tạo/xác nhận đơn mới rồi hoàn thành | Đơn `2`, cờ `1`; không trừ thêm ở bước hoàn thành |
| D07 | Khách hoàn toàn bộ đơn D06 | Đơn `4`, cờ `0`; cộng đúng lượng đã trừ |
| D08 | Gửi lại thao tác hủy/hoàn | Không tăng kho thêm |
| D09 | Đơn có hai quy cách, một quy cách thiếu tồn trước xác nhận | Toàn bộ xác nhận rollback; dòng đủ hàng cũng không bị trừ |
| D10 | Hai admin xác nhận cùng đơn hoặc hai đơn tranh lượng tồn cuối | Không trừ trùng, không âm tồn; đơn thiếu hàng vẫn chờ |
| D11 | Đổi `id` sang đơn tài khoản khác hoặc bỏ/sửa token khách | Không xem/thao tác được đơn |
| D12 | Khách vãng lai đặt đơn mới, lưu link, mở lại bằng trình duyệt khác | Link đúng được quản lý đơn; chỉ mã đơn thì bị từ chối |
| D13 | Đánh giá mở từ trước, sau đó hoàn đơn ở tab khác rồi gửi form đánh giá | Máy chủ từ chối đánh giá mới |
| D14 | Đặt đơn khách thành công, thêm giỏ mới rồi xem lại biên nhận | Giỏ mới không bị xóa |
| D15 | Trên bản sao database cũ, import migration rồi import lại | Tồn của đơn chờ cũ chỉ được cộng một lần |

Trên máy có PHP CLI và MySQL/MariaDB, có thể chạy:

```bash
php tests/tests_order_workflow.php
php tests/tests_order_migration.php
```

Test tạo database tạm tên ngẫu nhiên `laptech_test_*`, kiểm thử rồi dọn database đó; cần quyền CREATE/DROP DATABASE, quyền routine cho migration và PHP được phép tạo tiến trình để kiểm thử đồng thời. Test workflow đọc các câu CREATE TABLE từ schema; test migration dùng fixture schema cũ riêng. Hai test không import lệnh DROP của database cài mới và không dùng dữ liệu `laptop_store_demo`. Nếu cấu hình khác mặc định, đặt `LAPTECH_TEST_DSN`, `LAPTECH_TEST_USER`, `LAPTECH_TEST_PASSWORD` theo phần đầu file test.

Kết quả chạy thực tế và giới hạn môi trường nằm trong [KET_QUA_KIEM_THU_DON_HANG_20261201.json](KET_QUA_KIEM_THU_DON_HANG_20261201.json). Bộ test đơn hàng và migration đã được chạy với MariaDB thực. Hai bộ test tìm kiếm cũ có kỳ vọng không khớp `includes/search.php` ngay trong ZIP gốc: một bộ yêu cầu chỉ tìm tên, bộ kia yêu cầu một quy tắc đảo ký tự ngắn. Mã tìm kiếm và hai file test đó được giữ nguyên; lỗi tái hiện tương tự ở bản gốc và bản cập nhật, chi tiết ghi trong JSON. Vì vậy không diễn giải báo cáo thành “tất cả test của toàn dự án đều đạt”.

## 9. Cập nhật luận văn để khớp source

Sửa Use Case đặt COD thành tạo đơn chờ, tách bước xác nhận thủ công của admin. Trong sơ đồ hoạt động/tuần tự, chuyển bước trừ tồn sang `0 → 1`, bổ sung hủy `0/1 → 3` và hoàn toàn bộ đơn `2 → 4`. Hủy từ trạng thái `0` không có bước cộng tồn.

Từ điển dữ liệu giữ 13 bảng, bổ sung sáu thuộc tính của `DON_HANG` và trạng thái `4`; mô tả link riêng cho khách vãng lai mới. Bổ sung ảnh các nút admin xác nhận, khách hủy/hoàn, màn hình ghi nhận lý do và các trường hợp thiếu tồn. Mô tả hoàn hàng hiện tại là thao tác ghi nhận trực tiếp và hoàn kho toàn bộ đơn, chưa có duyệt yêu cầu hoàn hoặc xử lý hoàn tiền trực tuyến.

## Kết quả chạy ngày 01/12/2026

- 66 file PHP vượt kiểm tra cú pháp.
- 51 kiểm tra workflow và 15 kiểm tra migration đạt trên MariaDB 11.8.9/InnoDB và PHP 8.4.28.
- 62 kiểm tra HTTP/trình duyệt đạt; đã bấm nút đặt hàng, hủy và admin xác nhận bằng Chromium thật. Kiểm tra giỏ khách không bị xóa khi mở lại biên nhận; giao diện khách ở bề rộng 390px không tràn trang.
- Những bộ kiểm tra lọc/danh mục/giá và smoke test hiện có đạt. Hai bộ test tìm kiếm có kỳ vọng cũ không khớp source đã tồn tại trong ZIP gốc; lỗi tái hiện giống hệt trước/sau thay đổi. File tìm kiếm và hai test đó được giữ nguyên.
- Chưa chạy máy chủ Oracle MySQL hoặc môi trường hosting của người dùng; cần import migration và thử các ca ở mục 8 trên môi trường cài đặt thực tế.

Chi tiết kết quả và lệnh chạy lại nằm trong `KET_QUA_KIEM_THU_DON_HANG_20261201.json`.
