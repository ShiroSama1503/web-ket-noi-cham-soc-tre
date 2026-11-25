# CareNest — Kịch bản demo

> Soạn ngày 25/11/2026 theo code ở nhánh `rebuild`. Các bước thao tác đã được chạy thử bằng script trên trình duyệt (màn hình rộng 1280px, `npm run dev`); phương án dự phòng chưa được thử. **Người trình bày vẫn nên tự tập một lần.**

Kịch bản gồm 3 phần: **A.** đặt lịch và thanh toán · **B.** làm ca, giải ngân, rút tiền, đánh giá · **C.** khiếu nại.

## Vì sao phần A và B dùng hai đơn khác nhau

Nút **"Bắt đầu ca"** chỉ bấm được từ 30 phút trước giờ bắt đầu đến giờ kết thúc (giờ thực). Đơn vừa đặt trong buổi demo không bắt đầu được ngay. Vì vậy phần B dùng **đơn đang diễn ra có sẵn trong dữ liệu mẫu** (bé **Trần Gia Hân**). "Kết thúc ca" không bị ràng buộc giờ.

Khi trình bày, nói rõ: *"Để không phải chờ đến giờ làm, chúng em chuyển sang một ca đã được bắt đầu sẵn trong dữ liệu mẫu."* Ngày trên đơn này là ngày đã qua.

---

## 0. Chuẩn bị (làm trong ngày demo)

Dữ liệu mẫu tính theo ngày chạy lệnh seed, nên **seed lại đúng ngày demo**.

> ⚠️ `migrate:fresh` xóa toàn bộ dữ liệu trong database ghi ở `.env`. Sao lưu trước nếu còn cần.

```powershell
docker compose up -d
cd backend
php artisan optimize:clear
php artisan migrate:fresh --seed
```

Mở 4 terminal:

| Terminal | Thư mục | Lệnh |
|:-:|---|---|
| 1 | `backend` | `php artisan serve --host=127.0.0.1 --port=8000` |
| 2 | `backend` | `php artisan queue:work` |
| 3 | `backend` | `php artisan schedule:work` |
| 4 | `frontend` | `npm run dev` |

Mở sẵn **3 cửa sổ tách phiên đăng nhập** (hai tài khoản web dùng chung cookie nếu cùng một hồ sơ trình duyệt):

| Cửa sổ | Địa chỉ | Tài khoản | Mật khẩu |
|---|---|---|---|
| Phụ huynh (trình duyệt thường) | http://localhost:3000 | `parent1@demo.local` | `Demo@123456` |
| Người giữ trẻ (cửa sổ ẩn danh hoặc trình duyệt khác) | http://localhost:3000 | `caregiver1@demo.local` | `Demo@123456` |
| Quản trị (hồ sơ thứ ba) | http://127.0.0.1:8000/admin | `finance@carenest.local` (phần A, B), `admin@carenest.local` (phần C) | `Password@12345` |

Kiểm tra nhanh: http://127.0.0.1:8000/api/health trả về `"status":"ok"`.

> ⚠️ **Mã QR trên web là tài khoản ngân hàng thật. Không chuyển tiền khi demo.** Bước "tiền đã về" được trình bày bằng thao tác xác nhận của quản trị viên. Nói rõ với người xem đây là dữ liệu demo, không có giao dịch ngân hàng thật.

---

## A. Đặt lịch và thanh toán

| # | Ai | Thao tác | Kết quả mong đợi |
|:-:|---|---|---|
| A1 | Phụ huynh | Vào **Tìm người giữ trẻ**, mở hồ sơ **Phạm Thu Hà** (tài khoản `caregiver1`) | Thấy thời gian làm việc, bảng giá, huy hiệu xác minh |
| A2 | Phụ huynh | Đặt lịch: chọn bé **Trần Minh Khang**, gói trông trẻ theo giờ, **một ngày thứ Hai–Sáu cách hôm nay ít nhất 7 ngày** (bấm "Tháng sau →" nếu cần), bấm khung trống **18:00 – 22:00**; giờ mặc định sẽ là **18:00–21:00** | Tạm tính 360.000đ |
| A3 | Phụ huynh | Bấm **Tiếp tục**, chọn **Đặt cọc 30%**, tích "Tôi đã đọc chính sách hủy lịch", bấm **Gửi yêu cầu đặt lịch** | "Đã gửi yêu cầu đặt lịch". **Ghi lại mã đơn** |
| A4 | Người giữ trẻ | Mở **Yêu cầu đặt lịch**, đơn vừa đặt (tab **Chờ xử lý**) | Chưa thấy SĐT phụ huynh, dị ứng, lưu ý y tế |
| A5 | Người giữ trẻ | Bấm **Chấp nhận ca làm** | Đơn được nhận; SĐT và thông tin y tế của bé hiện ra |
| A6 | Phụ huynh | Mở **Đơn đặt lịch**, tìm đơn theo mã. **Bỏ tích "Dùng số dư ví"**, bấm **Thanh toán** | Hiện mã QR, số tiền **108.000đ**, nội dung `COC <mã đơn>` |
| A7 | Phụ huynh | Giải thích: QR không tự điền số tiền và nội dung, phụ huynh nhập tay. **Không chuyển tiền** | — |
| A8 | Quản trị (`finance@`) | Vào [Giao dịch](http://127.0.0.1:8000/admin/payment-transactions), lọc trạng thái **Đang chờ**, tìm dòng đúng **mã đơn** (cột "Đơn / Chuỗi") và số tiền, bấm **Xác nhận đã nhận tiền** ở cuối dòng (có thể phải cuộn ngang). Nhập mã đối soát `DEMO-A-01`, số tiền thực nhận `108000`, ghi chú, bấm **Xác nhận** | Thông báo đã ghi nhận chuyển khoản |
| A9 | Phụ huynh | Tải lại **Đơn đặt lịch** | Đơn **đã giữ chỗ**; còn lại **252.000đ** |

Ở A6, nếu để tích "Dùng số dư ví", tiền cọc bị trừ từ ví và **không có QR**.

Giải thích thêm ở A9: người giữ trẻ chỉ bắt đầu ca được khi phụ huynh đã trả **đủ 100%**.

---

## B. Làm ca → giải ngân → rút tiền → đánh giá

Đơn dùng: **#14**, bé **Trần Gia Hân**, trạng thái **đang diễn ra**, tổng **360.000đ**.

| # | Ai | Thao tác | Kết quả mong đợi |
|:-:|---|---|---|
| B1 | Người giữ trẻ | Vào **Nhật ký ca làm**, chọn ca của bé Trần Gia Hân, chọn loại nhật ký (ví dụ **Bữa ăn**), nhập mô tả, đính kèm 1 ảnh (chuẩn bị sẵn ảnh không có người thật), bấm **Gửi nhật ký cho phụ huynh** | Nhật ký xuất hiện trên dòng thời gian |
| B2 | Phụ huynh | Mở **Nhật ký của con** | Thấy nhật ký và ảnh (cập nhật định kỳ, tải lại nếu cần) |
| B3 | Người giữ trẻ | Vào **Yêu cầu đặt lịch** → tab **Sắp tới**, ở đơn #14 bấm **Kết thúc ca** và xác nhận | Đơn chờ phụ huynh xác nhận; tiền vẫn được giữ |
| B4 | Phụ huynh | Vào **Đơn đặt lịch**, ở đơn #14 bấm **Xác nhận đã hoàn tất ca**, rồi **Xác nhận hoàn tất** | Đơn hoàn thành |
| B5 | Người giữ trẻ | Mở **Thu nhập & Ví** | Thực nhận **324.000đ** (360.000đ trừ phí nền tảng 10% = 36.000đ). Số dư khả dụng tăng thêm 324.000đ |
| B6 | Người giữ trẻ | **Rút tiền về ngân hàng**, nhập `300000`, bấm **Tiếp tục** rồi **Xác nhận rút tiền** | Số dư giảm ngay 300.000đ; lệnh đang chờ |
| B7 | Quản trị (`finance@`) | Trong **Giao dịch**, tìm lệnh rút **300.000đ** (dữ liệu mẫu có sẵn một lệnh 200.000đ khác), bấm **Đã chuyển khoản**, nhập mã đối soát `DEMO-B-01` và ghi chú. Không có chuyển khoản thật | Lệnh rút chuyển **Thành công** |
| B8 | Phụ huynh | Vào **Đánh giá**, chọn hợp đồng vừa hoàn thành, chấm 3 tiêu chí, viết nhận xét, bấm **Gửi Đánh Giá Ngay** | Đánh giá được lưu; điểm người giữ trẻ được tính lại |

Số dư tham khảo nếu làm trên dữ liệu vừa seed: người giữ trẻ 496.600đ → **820.600đ** (sau B4) → **520.600đ** (sau B6).

---

## C. Khiếu nại và giải ngân một phần

Đơn dùng: **#12**, khiếu nại **có sẵn** của bé **Trần Minh Khang** (loại chất lượng: bé chưa được uống thuốc đúng giờ), tổng **360.000đ**, đang bị giữ tiền.

| # | Ai | Thao tác | Kết quả mong đợi |
|:-:|---|---|---|
| C1 | Phụ huynh | Mở đơn đang khiếu nại | Trạng thái khiếu nại; tiền chưa chuyển cho người giữ trẻ |
| C2 | Quản trị (`admin@`) | Vào [Khiếu nại](http://127.0.0.1:8000/admin/disputes), mở khiếu nại, bấm **Nhận xử lý** rồi xác nhận | Có admin phụ trách; xem được mô tả, tiền của đơn |
| C3 | Quản trị | Bấm **Quyết định khiếu nại**, chọn **Giải ngân một phần** (ô số tiền hiện ngay), nhập số tiền hoàn `100000` và lý do, bấm **Xác nhận** | Khiếu nại đã giải quyết |
| C4 | Phụ huynh | Mở **Ví CareNest** | Số dư tăng **100.000đ** |
| C5 | Người giữ trẻ | Mở **Thu nhập & Ví** | Nhận thêm **234.000đ**: phần còn lại 260.000đ trừ phí 10% = 26.000đ |

Số dư tham khảo trên dữ liệu vừa seed: phụ huynh 198.000đ → **298.000đ**. Người giữ trẻ 496.600đ → **730.600đ** nếu chỉ chạy phần C; nếu đã chạy phần B thì 520.600đ → **754.600đ**.

Đơn mẫu này mở khiếu nại từ vài ngày trước, nên thời hạn 24 giờ để bên kia phản hồi **đã qua**. Không demo bước người giữ trẻ phản hồi trên đơn này.

---

## Phương án dự phòng

| Tình huống | Cách xử lý |
|---|---|
| A6 không hiện QR | Kiểm tra đã bỏ tích "Dùng số dư ví" chưa. Nếu cọc đã trừ ví thì đặt đơn khác (ca ngày khác) |
| A8 không thấy giao dịch đang chờ | Kiểm tra người giữ trẻ đã chấp nhận đơn (A5), bộ lọc trạng thái và đúng tài khoản `finance@` hoặc `superadmin@` |
| A8 báo mã đối soát đã dùng | Dùng mã khác (`DEMO-A-02`) |
| Không chọn được ngày, giờ ở A2 | Chọn ngày thứ Hai–Sáu khác; tránh ngày người giữ trẻ đã báo nghỉ |
| Trang không cập nhật | Tải lại trang. Chat, thông báo, nhật ký cập nhật định kỳ, không phải thời gian thực |
| Dữ liệu đã bị thay đổi sau khi tập | Chạy lại mục 0 |

## Câu hỏi có thể gặp

- **Sao trang quản trị tên "Kết Nối Chăm Sóc Trẻ" mà web là "CareNest"?** Cùng một hệ thống; tên hiển thị ở hai phần chưa được thống nhất.
- **Thanh toán có tự động không?** Không. QR tĩnh, quản trị viên đối chiếu sao kê rồi xác nhận. Tích hợp cổng thanh toán thật là hướng phát triển.
- **Nếu admin xác nhận trễ?** Quá hạn thanh toán, tác vụ định kỳ có thể tự hủy đơn.
- **Người giữ trẻ có thấy địa chỉ trước khi nhận đơn không?** Có. Địa chỉ và ghi chú hiện ở mọi trạng thái; đây là hạn chế đã biết. Dị ứng, y tế và SĐT phụ huynh thì bị ẩn khi đơn còn chờ.
