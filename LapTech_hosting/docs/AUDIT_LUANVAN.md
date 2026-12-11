# Ghi chú đồng nhất luận văn và source ngày 25/11/2026

Bản code hoàn thiện tính năng theo 16 quy trình Chương 2.3.1 của
`LUANVAN_LapTech_ThietKeManHinh_Figma.docx`. Xem chi tiết tại:

- `DOI_CHIEU_16_NGHIEP_VU.md`: từng nghiệp vụ và đường dẫn PHP.
- `HUONG_DAN_TEST_WAMP.md`: cài WAMP, chọn đúng SQL và 21 tình huống thử.
- `QUY_TRINH_GIO_HANG_TAI_KHOAN.md`: quy trình gộp hoặc giữ giỏ.

Những thay đổi **sau phiên bản Word** cần cập nhật lại luận văn khi nộp:

1. Bổ sung `GIO_HANG`, `CHI_TIET_GIO_HANG` và `DIA_CHI_TAI_KHOAN` vào ERD/từ điển dữ liệu (source dùng 13 bảng, Word còn mô tả 10).
2. Phân biệt giỏ vãng lai localStorage và giỏ tài khoản MySQL, màn hình lựa chọn Có/Không sau đăng nhập.
3. Quy trình đăng ký thực tế dùng SĐT bắt buộc + OTP demo trên màn hình, email tùy chọn, khác mô tả 2.3.1.6 đời trước.
4. Mục 3.3 đã có 21 màn hình, nhưng source mới cần thêm 4 hình: khách gửi đánh giá, Admin quản lý khuyến mãi, Admin duyệt đánh giá, Admin quản lý khách/VIP.

Không thêm role NHAN_VIEN hoặc shipper, không thêm thanh toán trực tuyến vì khác phạm vi chuyên ngành đã chốt.
