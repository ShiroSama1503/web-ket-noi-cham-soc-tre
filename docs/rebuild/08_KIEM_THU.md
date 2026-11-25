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
| `WorkScheduleService` (lưu) | gộp 07:00–09:00 + 08:30–11:00 → 07:00–11:00; nối 07:00–09:00 + 09:00–11:00 → 1 khung; giờ lẻ 07:15 → 422; lưu lịch mới không đổi đơn đã nhận, trả `affected_bookings` đúng |
| `WorkScheduleService` (tính) | tóm tắt gộp thứ giống nhau đúng câu chữ; buổi SANG/CHIEU/TOI đúng ranh giới; `freeRanges` trừ đúng ca đã nhận ± `nghi_giua_ca_phut`, ngày nghỉ, đặt trước tối thiểu; ngoài `dat_truoc_toi_da_tuan` → rỗng; `TAM_NGUNG` → rỗng; múi giờ quanh nửa đêm |
| `schedule_match` | cần "T3, T5 · Tối": người có T3 18–22, T5 18–22 → 2/2; chỉ T3 → 1/2; cần 18:00–19:30 mà khung 18:30–22:00 → không đáp ứng |
| Lịch định kỳ (`BookingService`, `PaymentService`) | 8 tuần với 1 ngày nghỉ → 7 buổi + 1 `skipped`; < 2 buổi hợp lệ → 422; `dot_thanh_toan` = ceil(k/4); số tiền đợt = Σ `tong_tien` buổi chưa hủy; tiền đợt chia đúng về từng buổi |
| `KycService` | duyệt hết + đủ 2 mặt CCCD → VERIFIED; 1 giấy REJECTED → REJECTED; thiếu mặt sau → PENDING; xử lý giấy không PENDING → lỗi |
| `EscrowService` | giải ngân 360.000 đ phí 10% → ví người giữ trẻ +324.000, `PHI_NEN_TANG` 36.000; gọi 2 lần không cộng 2 lần; đơn `TRANH_CHAP` không tự giải ngân |
| `CancellationService` | bậc theo giờ còn lại: 25h → B (0%), 23h59 → C (15%), 3h59 → D (30%); phí không vượt số đã trả (đã cọc 30% hủy bậc D → mất đúng cọc); chia phí hủy cho người giữ trẻ sau phí nền tảng; người giữ trẻ hủy → hoàn 100% + vi phạm khi < 24h |
| `WalletService` | cộng/trừ ghi sổ đúng `so_du_sau`; không cho âm; rút tiền trừ ví ngay, thất bại cộng lại; 2 request rút đồng thời không vượt số dư (khóa dòng) |
| `PaymentService` | chuyển đúng → áp vào đơn; chuyển dư → dư vào ví; chuyển thiếu → toàn bộ vào ví + thông báo; nội dung không khớp → `CHUA_XAC_DINH`; trả bằng ví một phần + QR phần còn lại |
| Bất biến 09 §9.2 | sau mọi kịch bản test tiền, `payments:reconcile` báo khớp |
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
- Tạo đơn: 1 đơn PENDING + 1 dòng lịch sử, **chưa** có giao dịch; chấp nhận → có yêu cầu thanh toán đúng khoản (cọc hoặc toàn bộ) và đúng hạn (09 §2.1).
- Hai PH gửi PENDING trùng giờ → cả hai tạo được; GT chấp nhận đơn 1 → chấp nhận đơn 2 → 409.
- Chấp nhận đồng thời 2 đơn trùng (2 request song song) → chỉ 1 thành công (EXCLUDE / lock).
- Đổi giá gói sau khi đặt → đơn giữ `don_gia_snapshot`.
- Tắt gói giá → đặt mới bằng gói đó → 422.
- GT chưa VERIFIED → 404.

### 2.4. Máy trạng thái
- Mọi chuyển hợp lệ trong 03 §8.6 thành công + ghi lịch sử đúng `loai_tac_nhan`.
- Mọi chuyển **không** có trong bảng → 409 (VD: PH hủy đơn IN_PROGRESS, start đơn ACCEPTED, start đơn CONFIRMED khi mới cọc chưa trả phần còn lại, confirm-completion đơn IN_PROGRESS, mở khiếu nại sau khi hết 24 giờ).
- Từ chối/hủy → giao dịch thanh toán PENDING thành CANCELLED; tiền đã trả xử lý đúng 09 §5.
- `bookings:expire-unpaid`: PENDING hết hạn phản hồi → CANCELLED; ACCEPTED quá hạn chưa trả → CANCELLED không phí; CONFIRMED (`COC`) quá hạn phần còn lại → CANCELLED, mất đúng phí bậc D, hoàn phần còn lại; chạy 2 lần liên tiếp → idempotent.
- `bookings:auto-complete` sau 24 giờ → COMPLETED + giải ngân; phụ huynh mở khiếu nại trước đó → DISPUTED, không giải ngân.
- Webhook: `COC`/`CL`/`TT`/`DK D` đúng secret → đúng khoản; sai secret → 401; gửi trùng `bank_ref` → không xử lý lần 2; số tiền thiếu → không xác nhận, tiền vào ví.
- Khiếu nại: admin giải ngân một phần (hoàn 100.000 đ của 360.000 đ) → phụ huynh +100.000, người giữ trẻ +234.000 (260.000 − 10%), phí 26.000; hoàn toàn bộ → đơn CANCELLED, phụ huynh nhận 100%.

### 2.5. Thời gian làm việc, tìm kiếm theo lịch & lịch nghỉ
- `PUT /caregiver/work-schedule` chỉ sửa được lịch của mình; PH gọi → 403.
- `GET /caregivers/{id}`, `/free-time`, `/compare` không chứa tên bé/phụ huynh/đơn; `GET /caregiver/calendar` của mình có.
- Tìm kiếm với `need_*`: sắp xếp `schedule_fit` đúng thứ tự; người `TAM_NGUNG` ở cuối; `free_only` loại người đã kín lịch.
- Lịch nghỉ trùng ca đã nhận → 422; trùng PENDING → 201 và các đơn PENDING đó thành REJECTED (SYSTEM) + thông báo; đặt lịch vào ca nghỉ → 409.

### 2.5b. Đặt lịch & định kỳ
- Đặt ngoài thời gian làm việc (VD 11:00–12:30 khi khung là 07:30–11:30) → 422; đặt 07:30–11:30 → 201; giờ lẻ 15 phút / ngắn hơn 1 giờ → 422.
- Đặt cách ca đã nhận ít hơn `nghi_giua_ca_phut` → 409; người giữ trẻ `TAM_NGUNG` → 422; đặt sát giờ hơn `dat_truoc_toi_thieu_gio` hoặc xa hơn `dat_truoc_toi_da_tuan` → 422.
- Người giữ trẻ đổi thời gian làm việc sau khi đã nhận đơn → đơn vẫn giữ nguyên, vẫn bắt đầu/kết thúc ca được.
- Chấp nhận 1 đơn → các đơn PENDING trùng giờ thành REJECTED (SYSTEM).
- Chuỗi: chấp nhận cả chuỗi khi 1 buổi vừa bị chiếm → buổi đó REJECTED, còn lại ACCEPTED; `PATCH /bookings/{id}/status` cho buổi của chuỗi → 409.
- Thanh toán đợt 1 qua webhook (`DK<id> D1`) → 4 buổi đầu CONFIRMED với `DA_THANH_TOAN_DU`; quá hạn đợt 2 → buổi 5..N CANCELLED, chuỗi `DA_DUNG`; `bookings:series-next-payment` chạy 2 lần không tạo trùng giao dịch.
- Hủy theo biểu phí: ≥ 24 giờ hoàn 100% vào ví ngay; 4–24 giờ phí 15%; < 4 giờ phí 30%; chọn hoàn về ngân hàng → `HOAN_TIEN` PENDING chờ FINANCE. "Hủy các buổi còn lại" tính phí từng buổi.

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
- Rút < 10.000 → 422; chưa có ngân hàng → 422; vượt số dư ví → 422; hợp lệ → 202 + giao dịch `RUT_TIEN` + ví bị trừ ngay.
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
| 6 | Tiền & ca làm | GT chấp nhận → PH cọc 30% (admin "Xác nhận đã nhận tiền") → CONFIRMED → GT không bắt đầu được → PH trả phần còn lại bằng ví + QR →  GT bắt đầu ca → ghi nhật ký có ảnh → PH thấy trên timeline → GT kết thúc → PH xác nhận → COMPLETED → ví GT +thực nhận (đã trừ 10%) → GT rút tiền → FINANCE duyệt → PH đánh giá → điểm GT cập nhật; đối soát khớp |
| 7 | Thời gian làm việc | Người giữ trẻ khai "T2–T6 sáng, T7 cả ngày" → hồ sơ công khai hiện đúng thanh giờ + câu tóm tắt; phụ huynh lọc "T3 · Tối" → người đó không phù hợp, lọc "T3 · Sáng" → phù hợp; so sánh 3 người hiển thị đúng; báo nghỉ → "Lịch 2 tuần tới" hiện "Nghỉ", yêu cầu chờ bị từ chối; không đặt được ngoài thời gian làm việc, ngày nghỉ, trùng ca đã nhận |
| 7b | Định kỳ | Phụ huynh đặt "Kèm Toán" 8 tuần (1 tuần người giữ trẻ nghỉ → 7 buổi) → người giữ trẻ chấp nhận cả lịch → trả đợt 1 → hủy 1 buổi trước 24 giờ → hoàn 100% buổi đó vào ví; hủy 1 buổi trước 10 giờ → mất 15% |
| 8 | Nhật ký ca | Người không thuộc ca không xem/thêm được |
| 9 | KYC | Hồ sơ chưa duyệt không hiện huy hiệu xác minh; link file KYC không mở được khi chưa đăng nhập admin hoặc hết hạn |
| 10 | Quản trị | MODERATOR duyệt KYC được nhưng không thấy giao dịch; FINANCE ngược lại |
| 11 | Hết hạn thanh toán | (a) tua `han_thanh_toan_coc` về quá khứ → `bookings:expire-unpaid` → đơn CANCELLED không phí, khung giờ được giải phóng; (b) đơn đã cọc, tua `han_thanh_toan_con_lai` → CANCELLED, PH mất cọc, GT nhận bồi thường |
| 11b | Khiếu nại | GT kết thúc ca → PH "Báo cáo sự cố" → DISPUTED, tiền không tự giải ngân sau 24 giờ → GT phản hồi → admin giải ngân một phần → hai ví đúng số |
| 11c | Không đến | (a) GT không đến, PH báo sau 30 phút → hoàn 100%, có khiếu nại và vi phạm; (b) PH vắng mặt, GT báo kèm ảnh → GT nhận bồi thường bậc D |
| 12 | Ví & rút tiền | GT rút tiền → ví trừ ngay → FINANCE "Thất bại" → ví được cộng lại → rút lại → "Đã chuyển khoản"; PH rút số dư hoàn tiền về ngân hàng |
| 13 | Lỗi hệ thống | Tắt backend → FE hiện "Không kết nối được máy chủ…" (không hiện danh sách rỗng); token hết hạn → về login; mạng chậm (throttle) → nút loading, không gửi 2 lần |

**Kết quả chạy bổ sung 25/11/2026:** trên DB `carenest_e2e` vừa migrate-fresh/seed, production Playwright đạt **13, bỏ qua 1**. Bộ feature test ánh xạ các luồng auth, tìm kiếm/ownership, đặt lịch/thanh toán, lịch làm việc, KYC, ca làm, khiếu nại và ví đạt **127 tests, 1.014 assertions**. Riêng #13 đã kiểm tra trên browser cả lỗi kết nối, request chậm (loading/khóa input, một request) và API trả 401 (xóa phiên, về login đúng URL). Đây là bằng chứng tự động/tích hợp theo các luồng, **không đồng nghĩa đã thao tác thủ công đầy đủ từng bước của cả 16 kịch bản**.

## 4. E2E (Playwright, tùy chọn nhưng khuyến khích)

**Đã có** trong `frontend/e2e/` (`parent`, `recurring`, `caregiver`, `cancel`, `responsive` 375px). Cách chạy:

```bash
# backend: DB seed sạch + nâng giới hạn request (E2E thao tác nhanh hơn người thật nhiều lần)
php artisan migrate:fresh --seed
# webhook mặc định tắt: đặt khóa tạm cho riêng tiến trình này (--no-reload để biến môi trường được truyền vào server)
PAYMENT_WEBHOOK_SECRET=<khóa tạm> API_RATE_LIMIT_PER_MINUTE=1000 php artisan serve --no-reload
# frontend (terminal khác)
npm run build && npm start
npx playwright install chromium        # lần đầu
E2E_WEBHOOK_SECRET=<khóa tạm ở trên> npm run test:e2e
```
Biến: `E2E_BASE_URL` (mặc định `http://localhost:3000`), `E2E_API_URL` (`http://127.0.0.1:8000/api`), `E2E_WEBHOOK_SECRET`. Seed lại DB trước mỗi lần chạy.
`cancel.spec` chỉ kiểm bậc A, B qua giao diện — bậc C/D phụ thuộc giờ chạy nên do test backend `CancellationService` bao phủ.

Kế hoạch ban đầu:

- `parent.spec.ts`: đăng nhập → thêm bé → tìm → đặt lịch 3 bước → thấy đơn PENDING → hủy.
- `recurring.spec.ts`: phụ huynh đặt lịch hàng tuần → người giữ trẻ chấp nhận cả lịch → webhook đợt 1 → 4 buổi đầu "Đã giữ chỗ".
- `caregiver.spec.ts`: đăng nhập → khai báo thời gian làm việc → chấp nhận đơn → bắt đầu ca → ghi nhật ký → kết thúc ca.
- `full-flow.spec.ts`: kịch bản #6 ở trên (webhook mô phỏng).
- `cancel.spec.ts`: hủy ở 3 bậc, kiểm tra câu giải thích phí và số dư ví sau hủy.
Chạy với DB seed sạch (`php artisan migrate:fresh --seed` trước mỗi lần).

## 5. Frontend unit/component (Vitest)

**Đã có** trong `frontend/tests/unit/` — chạy `npm test` (không cần backend). `lib/booking.ts` dùng chung bộ số liệu với `tests/Unit/PricingAddressTest.php`.

- `lib/booking.ts`: tính tiền hiển thị khớp backend (cùng bộ số liệu với test `PricingService`); sinh danh sách lựa chọn giờ 30 phút trong khoảng trống của ca; hiển thị nhãn trạng thái ca.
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

## 7. Kiểm thử Admin đã chạy

Các kiểm thử tự động đã chạy trong lúc triển khai Filament Admin:

| Bộ kiểm thử | Kết quả gần nhất |
|---|---|
| `tests/Feature/AdminFinanceResourceTest.php` | 5 tests, 19 assertions — đạt; gồm mã đối soát trùng và áp dụng chuyển khoản vào khoản cọc |
| `tests/Feature/GeographyResourceTest.php` | 2 tests, 8 assertions — đạt; gồm quyền ADMIN/MODERATOR/FINANCE và bật/tắt địa giới |
| `tests/Feature/ReviewResourceTest.php` | 1 test, 9 assertions — đạt; ẩn/hiện đánh giá và tính lại điểm |
| `tests/Feature/PaymentSettingsResourceTest.php` + `tests/Feature/DatLich/ThanhToanTest.php` + `tests/Feature/DatLich/XuLyDonTest.php` | 27 tests, 292 assertions — đạt; gồm snapshot cài đặt vào đơn |
| Kiểm tra tổng hợp mục tiêu vừa chạy (Admin + địa giới + cài đặt + review + dashboard + thanh toán + xử lý đơn) | 43 tests, 348 assertions — đạt |

**Kiểm tra hồi quy quyền Admin bổ sung (25/11/2026):** `php artisan test --filter='AdminUserResourceTest|AdminUserPolicyTest|DoiSoatTest|DisputeResourceTest|AdminFinanceResourceTest|KycDocumentResourceTest|KycServiceTest|ApplicationUserResourceTest|AdminStatsOverviewTest|GeographyResourceTest|BookingResourceTest'` — **52 tests, 194 assertions, đạt**. Bao gồm phân quyền tài khoản admin và ứng dụng, giao dịch trùng, điều chỉnh ví âm, phân quyền khiếu nại, KYC, dashboard và quyền xem/hủy đơn.

Đây là kết quả kiểm thử mục tiêu, **không thay thế** việc chạy toàn bộ suite hoặc checklist thủ công ở §3. Trước khi nghiệm thu cần chạy lại các suite Admin/KYC/đặt lịch/thanh toán, `php artisan route:list --path=admin`, migrations trên DB sạch và xác nhận từng vai trò theo ma trận §1 của `06_ADMIN_FILAMENT.md`. Chưa xem các mục chưa chạy là đạt.
