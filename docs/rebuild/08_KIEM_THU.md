# 08 — KẾ HOẠCH KIỂM THỬ

> Điều phối: Hoàng Việt Trung. Mỗi người viết test cho module của mình.
> Backend test chạy trên DB riêng `carenest_test` (PostgreSQL thật — **không dùng SQLite**, vì cần `btree_gist`, `EXCLUDE`, `tstzrange`, `ILIKE`).

`backend/phpunit.xml`:
```xml
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="carenest_test"/>
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="MAIL_MAILER" value="array"/>
<env name="FILESYSTEM_DISK" value="private"/>
```
Dùng `RefreshDatabase`, `Storage::fake('private')`, `Carbon::setTestNow()` cho mọi test liên quan thời gian.

---

## 1. Unit test (Service)

| Service | Trường hợp bắt buộc |
|---|---|
| `PhoneNumber` | `"0912 345.678"` → `"0912345678"`; `+84912345678` hợp lệ; 7 chữ số / có chữ cái → không hợp lệ |
| `BookingAddress` | gộp khoảng trắng; chuỗi trắng → null; cắt 255 ký tự; `mapUrl` encode đúng |
| `BusinessTime` | `"2026-11-20T08:00"` hiểu là +07:00; chuyển UTC đúng; thứ ISO đúng quanh nửa đêm |
| `PricingService` | THEO_GIO 2h30 × 120.000 = 300.000, cọc 90.000; THEO_BUOI = 1 đơn vị; làm tròn |
| `AvailabilityService` | ô 08–10 + 10–12 phủ 08:30–11:30 ✅; ô 08–10 + 12–14 không phủ 09–13 ❌; tôn trọng `ngay_hieu_luc_tu/den`; ô `dang_hoat_dong=false` bị bỏ qua |
| `KycService` | duyệt hết + đủ 2 mặt CCCD → VERIFIED; 1 giấy REJECTED → REJECTED; thiếu mặt sau → PENDING; xử lý giấy không PENDING → lỗi |
| `EarningsService` | số dư = Σ(thực nhận − đã giữ); phân bổ rút tiền qua nhiều đơn; rút vượt số dư → lỗi, không tạo giao dịch; phí nền tảng 0% và 10% |
| `CaregiverRatingService` | refresh 1 người; refreshAll chỉ cập nhật dòng thay đổi; đánh giá bị ẩn không tính |

## 2. Feature test (API)

### 2.1. Xác thực & phân quyền
- Đăng ký PH/GT tạo đúng hồ sơ con; email trùng → 422; SĐT sai/trùng → vẫn tạo + `warning`.
- Đăng nhập: đúng; sai mật khẩu → 401 `INVALID_CREDENTIALS`; chưa xác nhận email → 403; SUSPENDED → 403 `ACCOUNT_INACTIVE`; 6 lần sai → 429.
- Token thiếu / sai / đã logout / hết hạn → 401.
- PH gọi endpoint GT (và ngược lại) → 403. Admin `users` không có token API.
- Khóa tài khoản → token cũ bị thu hồi → 401.
- Reset mật khẩu thu hồi token cũ.

### 2.2. Ownership (truy cập chéo) — **Critical**
- PH A xem/sửa/xóa trẻ của PH B → 404.
- PH A đặt lịch với `tre_nho_id` của PH B → 404.
- PH A hủy đơn của PH B → 404. GT A chấp nhận đơn của GT B → 404.
- GT không thuộc đơn xem family-profile / ghi nhật ký → 404.
- PH xem nhật ký đơn người khác → không có trong kết quả.
- Người ngoài hội thoại đọc/gửi tin → 404.
- GT đặt gói giá của GT khác vào đơn → 422.

### 2.3. Đặt lịch
- Đủ 12 bước kiểm tra 03 §8.2, mỗi bước 1 test với đúng mã lỗi và message.
- Tạo đơn: 1 đơn PENDING + 1 dòng lịch sử + 1 giao dịch DAT_COC PENDING, số tiền khớp `PricingService`.
- Hai PH gửi PENDING trùng giờ → cả hai tạo được; GT chấp nhận đơn 1 → chấp nhận đơn 2 → 409.
- Chấp nhận đồng thời 2 đơn trùng (2 request song song) → chỉ 1 thành công (EXCLUDE / lock).
- Đổi giá gói sau khi đặt → đơn giữ `don_gia_snapshot`.
- Tắt gói giá → đặt mới bằng gói đó → 422.
- GT chưa VERIFIED → 404.

### 2.4. Máy trạng thái
- Mọi chuyển hợp lệ trong 03 §8.6 thành công + ghi lịch sử đúng `loai_tac_nhan`.
- Mọi chuyển **không** có trong bảng → 409 (VD: hủy đơn CONFIRMED bởi PH, start đơn ACCEPTED, confirm-completion đơn IN_PROGRESS).
- Từ chối/hủy → giao dịch cọc PENDING thành CANCELLED.
- `bookings:expire-unpaid`: đơn quá hạn chưa cọc → CANCELLED (SYSTEM); đơn đã có cọc SUCCEEDED → không đổi; chạy 2 lần liên tiếp → idempotent.
- `bookings:auto-complete` sau 24h.
- Webhook cọc: đúng secret → CONFIRMED; sai secret → 401; gửi trùng `bank_ref` → không xử lý lần 2; số tiền thiếu → không xác nhận.

### 2.5. Lịch rảnh & lịch nghỉ
- PUT availability: tắt ô bỏ chọn; bật lại ô cũ (không tạo trùng); ô đã có đơn không bị tắt dù không gửi lên (test cả dạng `"08:00:00"`).
- Lịch nghỉ trùng ca đã nhận → 422; trùng PENDING → 201 + `warning`; đặt lịch vào khoảng nghỉ → 409.

### 2.6. KYC & file
- Thiếu mặt CCCD / sai định dạng / > 5 MB → 422. Đang PENDING/VERIFIED nộp lại → 409.
- Nộp lại sau REJECTED xóa giấy REJECTED cũ (cả file), giữ giấy APPROVED.
- Lỗi giữa chừng → không còn file rác trên disk.
- URL ký: hợp lệ trong hạn → 200; hết hạn / sửa chữ ký → 403. Không endpoint nào trả `duong_dan_storage`.

### 2.7. Dữ liệu nhạy cảm
- GT xem đơn PENDING: `di_ung`, `luu_y_dac_biet`, SĐT phụ huynh = null; sau ACCEPTED thì có.
- `/caregivers` và `/caregivers/{id}` không chứa email, SĐT, ngân hàng, giấy tờ.
- `/caregiver/earnings` chỉ trả số tài khoản đã che.

### 2.8. Thu nhập, đánh giá, chat, thông báo
- Rút < 10.000 → 422; chưa có ngân hàng → 422; vượt số dư → 422; hợp lệ → 202 + giao dịch GIAI_NGAN.
- Đánh giá đơn chưa COMPLETED → 409; đánh giá 2 lần → 409; điểm trung bình người giữ trẻ cập nhật ngay.
- Chat chỉ mở khi có đơn chung; đánh dấu đã đọc.
- Mỗi sự kiện 03 §13 tạo đúng thông báo cho đúng người.

## 3. Kịch bản kiểm thử tích hợp bắt buộc (thủ công, trước mỗi demo)

| # | Kịch bản | Kết quả mong đợi |
|---|---|---|
| 1 | Đăng nhập & phân quyền | PH, GT, admin vào đúng khu vực; PH/GT không vào được `/admin`; PH gõ URL `/caregiver/*` bị chuyển hướng |
| 2 | Tìm kiếm | Xem danh mục, lọc theo kỹ năng/tỉnh/giá, mở chi tiết; GT chưa VERIFIED không xuất hiện |
| 3 | Hồ sơ trẻ | PH A không đọc/sửa được trẻ của PH B (thử bằng đổi id trên URL/API) |
| 4 | Đặt lịch | PH tạo yêu cầu; đơn xuất hiện ở GT và admin; thông báo tới GT |
| 5 | Xử lý đơn | GT chấp nhận/từ chối; PH thấy trạng thái mới; lịch sử trạng thái đầy đủ ở admin |
| 6 | Cọc & ca làm | Admin FINANCE xác nhận cọc → CONFIRMED → GT bắt đầu ca → ghi nhật ký có ảnh → PH thấy trên timeline → GT kết thúc → PH xác nhận → COMPLETED → PH đánh giá → điểm GT cập nhật |
| 7 | Lịch rảnh | Không đặt được ngoài lịch rảnh, vào ngày nghỉ, hoặc trùng ca đã nhận |
| 8 | Nhật ký ca | Người không thuộc ca không xem/thêm được |
| 9 | KYC | Hồ sơ chưa duyệt không hiện huy hiệu xác minh; link file KYC không mở được khi chưa đăng nhập admin hoặc hết hạn |
| 10 | Quản trị | MODERATOR duyệt KYC được nhưng không thấy giao dịch; FINANCE ngược lại |
| 11 | Hết hạn cọc | Tạo đơn, tua `han_thanh_toan_coc` về quá khứ, chạy `php artisan bookings:expire-unpaid` → đơn CANCELLED, khung giờ được giải phóng |
| 12 | Rút tiền | GT có đơn COMPLETED rút tiền → admin duyệt → số dư cập nhật |
| 13 | Lỗi hệ thống | Tắt backend → FE hiện "Không kết nối được máy chủ…" (không hiện danh sách rỗng); token hết hạn → về login; mạng chậm (throttle) → nút loading, không gửi 2 lần |

## 4. E2E (Playwright, tùy chọn nhưng khuyến khích)

- `parent.spec.ts`: đăng nhập → thêm bé → tìm → đặt lịch 3 bước → thấy đơn PENDING → hủy.
- `caregiver.spec.ts`: đăng nhập → bật lịch rảnh → chấp nhận đơn → bắt đầu ca → ghi nhật ký → kết thúc ca.
- `full-flow.spec.ts`: kịch bản #6 ở trên (xác nhận cọc qua webhook mô phỏng).
Chạy với DB seed sạch (`php artisan migrate:fresh --seed` trước mỗi lần).

## 5. Frontend unit/component (Vitest)
- `lib/booking.ts`: tính tiền khớp backend (cùng bộ số liệu với test `PricingService`), `mergeSlots`, kiểm tra khung giờ nằm trong lịch rảnh.
- `lib/format.ts`: tiền, ngày, tuổi (sinh nhật chưa tới trong năm, < 1 tuổi → tháng).
- Wizard đặt lịch: không qua được bước 1 khi thiếu dữ liệu; hiện đúng danh sách lỗi.
- `apiFetch`: 401 → gọi xóa phiên; lỗi mạng → ném lỗi có message tiếng Việt.

## 6. Mẫu báo lỗi (GitHub Issue)

```text
Tiêu đề: [Module] Mô tả ngắn
Mức độ: Blocker / Critical / Major / Minor
Môi trường: commit/nhánh, trình duyệt, tài khoản demo
Bước tái hiện: 1. … 2. … 3. …
Kết quả thực tế:
Kết quả mong đợi: (trích mục tài liệu, VD 03 §8.2 #9)
Ảnh/log:
Người phụ trách:
```
