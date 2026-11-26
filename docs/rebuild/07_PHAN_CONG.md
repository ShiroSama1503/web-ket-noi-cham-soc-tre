# 07 — PHÂN CÔNG NHIỆM VỤ & KẾ HOẠCH REBUILD (4 thành viên)

> Giữ nguyên vai trò và ranh giới trách nhiệm của bản cũ. Chỉ thay đổi đầu việc cho phù hợp với rebuild từ đầu trên PostgreSQL local.
> Trạng thái mỗi đầu việc: **Chưa làm / Đang làm / Chờ review / Đã tích hợp / Đã kiểm thử**.

---

## 1. Thành viên & vai trò

| Thành viên | Vai trò chính | Sở hữu | Nhánh Git |
|---|---|---|---|
| **Thành viên 1 — Trưởng nhóm** | Kiến trúc, Backend Laravel, Database, tích hợp & phát hành | Docker/PostgreSQL, migrations, seeders, xác thực Sanctum, toàn bộ API & Service nghiệp vụ, lưu file, scheduler, review PR, release | `feature/backend-core`, `feature/backend-booking-api`, `feature/backend-*` |
| **Nguyễn Lại Trung Cần** | Frontend Phụ huynh | Nền tảng UI dùng chung (design system, layout, AppTaskbar, Footer), trang chủ, `/auth/*`, toàn bộ `/parent/*` | `feature/frontend-foundation`, `feature/frontend-parent-*` |
| **Dương Hồng Phúc** | Frontend Người giữ trẻ / Gia sư & cập nhật trực tiếp | Toàn bộ `/caregiver/*`, cơ chế polling (chat, thông báo, nhật ký), component chat dùng chung | `feature/frontend-caregiver-*`, `feature/frontend-chat` |
| **Hoàng Việt Trung** | Filament Admin & QA | Panel `/admin`, Policy admin, dashboard, mọi Resource (06_ADMIN), kế hoạch & thực thi kiểm thử, quản lý lỗi | `feature/admin-*`, `test/*` |

### Ranh giới trách nhiệm
- **Trưởng nhóm** chịu trách nhiệm cuối cùng về kiến trúc, schema, API contract, xác thực, nghiệp vụ và bản tích hợp. Là người duy nhất merge vào `develop`/`main`.
- **Trung Cần** sở hữu trải nghiệm phụ huynh và **bộ component UI dùng chung**; không sửa backend/schema khi chưa thống nhất.
- **Hồng Phúc** sở hữu trải nghiệm người giữ trẻ; không tự đổi quy tắc trạng thái đơn, KYC, quyền xem hồ sơ gia đình.
- **Việt Trung** sở hữu trải nghiệm quản trị; quyền admin kiểm tra ở server/Filament, không chỉ ẩn nút. Được viết Service phục vụ admin nhưng phải dùng chung Service nghiệp vụ của trưởng nhóm (KycService, PaymentService, EscrowService, CancellationService, WalletService, DisputeService…) — không viết lại logic.
- Cả 4 người viết kiểm thử cho module của mình, tham gia kiểm thử tích hợp và sửa lỗi do mình gây ra.
- Muốn đổi request/response → sửa **04_API_CONTRACT.md** trong PR trước, trưởng nhóm duyệt rồi mới code.

---

## 2. Đầu việc chi tiết

### 2.1. Thành viên 1 — Trưởng nhóm

**A. Nền tảng (tuần 1)**
- [x] Tạo repo mới / nhánh `rebuild`, cấu trúc `backend/`, `frontend/`, `docs/`, `docker-compose.yml`.
- [x] Laravel 13 + Sanctum + Filament v5 cài sẵn; cấu hình pgsql, CORS, rate limit, `lang/vi`.
- [x] Toàn bộ migration 25 bảng + hạ tầng theo **02_DATABASE** (gồm EXCLUDE, CHECK, FK kép); `migrate:fresh` chạy sạch.
- [x] Seeder dữ liệu demo (02 §7).
- [x] Enum PHP, Model + quan hệ, `JsonResource` cơ bản.
- [x] `/health`, danh mục, địa giới.
- [x] Xác thực: register, verify email, login, logout, me, forgot/reset, đổi mật khẩu; middleware `app.role`.
- [x] Bàn giao cho FE: tài khoản demo (README gốc). Bộ request Bruno đã bỏ (11/11/2026) — kiểm thử API bằng feature test backend và E2E Playwright.

**B. Hồ sơ & tìm kiếm (tuần 2)**
- [x] Profile PH/GT, avatar, kỹ năng (thêm/sửa/xóa), hồ sơ trẻ (soft delete + chặn xóa).
- [x] Tìm kiếm server-side đủ bộ lọc + phân trang; chi tiết công khai (kèm `work_schedule`), `GET /caregivers/{id}/free-time`, `GET /caregivers/compare`.
- [x] Bảng giá, **thời gian làm việc** (`WorkScheduleService`: lưu + gộp khung giờ, tóm tắt/chip/buổi, tình trạng nhận việc, cài đặt đặt trước & nghỉ giữa ca), lịch nghỉ (kèm tự từ chối đơn PENDING).
- [x] `WorkScheduleService::freeRanges()` (giờ còn trống thực tế) + bộ lọc **"Tôi cần người vào…"** và `schedule_match` trong tìm kiếm (03 §7.4); `GET /caregiver/calendar`.
- [x] KYC nộp hồ sơ + `KycService` (duyệt/từ chối/tính lại trạng thái) + `PrivateFileService` (URL ký).

**C. Đặt lịch — trọng tâm (tuần 3)**
- [x] `PricingService`, `BookingService::create` (03 §8.2, kiểm tra nằm trong thời gian làm việc + nghỉ giữa ca), `/bookings/quote`.
- [x] Lịch định kỳ (nằm trong `BookingService`, `BookingStatusService`, `CancellationService`, `PaymentService`): tạo chuỗi, bỏ buổi không khả dụng, chấp nhận/từ chối cả chuỗi, hủy các buổi còn lại, thanh toán toàn bộ theo đợt 4 buổi (09 §7).
- [x] `BookingStatusService` với bảng chuyển trạng thái 03 §8.6 (accept/reject/cancel/caregiver-cancel/no-show/start/finish/confirm/dispute/admin cancel, **tự từ chối yêu cầu trùng giờ**), lịch sử, bắt lỗi 23P01.
- [x] Danh sách/chi tiết đơn có ẩn dữ liệu theo trạng thái (03 §3.5), family-profile.
- [x] **Tiền (09 — ưu tiên cao, làm cùng đặt lịch):** `PaymentService` (yêu cầu thanh toán, nhận chuyển khoản/webhook, trả bằng ví, thiếu/dư vào ví), `EscrowService` (giữ, giải ngân, phí nền tảng), `CancellationService` (biểu phí hủy, xem trước, hoàn về ví/ngân hàng), `WalletService` (ví + sổ biến động, rút tiền), `DisputeService`; lệnh `bookings:expire-unpaid`, `bookings:auto-complete`, `bookings:remind-upcoming`, `bookings:series-next-payment`, `bookings:series-close` (thay bằng đóng chuỗi ngay khi buổi cuối kết thúc — `BookingStatusService`), `payments:remind`, `payments:reconcile`.

**D. Vận hành (tuần 4)**
- [x] Nhật ký ca + ảnh đính kèm; API thu nhập & ví (`/caregiver/earnings`, `/wallet/*`), tài khoản ngân hàng mã hóa; khiếu nại (`/bookings/{id}/disputes`, `/disputes/*`).
- [x] Đánh giá + `CaregiverRatingService` + `ratings:recalculate`.
- [x] Hội thoại/tin nhắn, thông báo (`NotificationService`) gắn vào mọi sự kiện 03 §13.

**E. Tích hợp & phát hành (tuần 5–6)**
- [ ] Review mọi PR; kiểm tra bảo mật (truy cập chéo, file private, lộ dữ liệu), N+1, lỗi 500.
- [ ] Feature test cho toàn bộ API (08_KIEM_THU §2).
- [ ] README chạy dự án, kịch bản demo, release `v1.0.0` vào `main`.

**Đầu ra:** backend đầy đủ theo 03 + 04, migrations/seeders, test xanh, tài liệu cập nhật.

### 2.2. Nguyễn Lại Trung Cần — Frontend Phụ huynh

**A. Nền tảng UI dùng chung (tuần 1 — chặn các bạn khác nên làm trước)**
- [x] Next.js 16 + TS strict + Tailwind v4, design tokens & font (05 §2).
- [x] Component `ui/` (05 §3): Button, Input, Select, Textarea, Card, Badge, StatusPill, KycBadge, SkillTag, AllergyAlert, MedicalNote, ConfirmDialog, Toast, Stepper, StarRating, Empty/Error/Loading, Money.
- [x] `lib/api.ts`, `lib/format.ts`, `lib/labels.ts`, `lib/types.ts` (cùng Hồng Phúc review).
- [x] Route handler `/api/session`, proxy `/api/backend/[...path]`, `proxy.ts` (Next 16 đổi tên từ `middleware.ts`).
- [x] Layout: AppTaskbar (desktop) + thanh tab dưới (mobile), Footer, chuông thông báo (UI; dữ liệu do Hồng Phúc nối polling).

**B. Công khai & xác thực (tuần 1–2)**
- [x] Trang chủ 3 phần (05 §5.1) với dữ liệu thật.
- [x] Đăng nhập, đăng ký 2 bước, quên/đặt lại mật khẩu, xử lý mọi mã lỗi.

**C. Hồ sơ & tìm kiếm (tuần 2)**
- [x] `/parent/profile`, `/parent/children` (modal, soft delete, cảnh báo dị ứng).
- [x] `/parent/search` bộ lọc server-side đồng bộ URL (có khối **"Tôi cần người vào…"**, nhãn phù hợp lịch, chọn so sánh), phân trang; `/parent/caregiver/[id]` với **"Thời gian có thể làm việc"** (component `WorkScheduleBars` dùng chung với trang so sánh và trang hồ sơ người giữ trẻ) + "Lịch 2 tuần tới"; `/parent/compare`.

**D. Đặt lịch (tuần 3)**
- [x] Wizard 3 bước `/parent/booking` (05 §6.3): lịch tháng chỉ cho chọn ngày còn trống, chọn giờ từ khoảng trống, **lặp lại hàng tuần** (xem trước buổi bị bỏ qua), dùng `/bookings/quote`; màn hình thành công + VietQR (đơn lẻ / đợt 1).
- [x] Bước 3 chọn **Đặt cọc 30% / Thanh toán toàn bộ**, bảng chính sách hủy, câu giải thích escrow; component `PaymentBox`, `EscrowProgress`, `CancelPolicyTable`, `RefundDestinationPicker`.
- [x] `/parent/bookings` 2 tab, **thẻ lịch định kỳ**, hành động theo `can[]`, thanh toán từng khoản (QR + ví), hủy có xem trước phí & chọn nơi hoàn, "Người giữ trẻ không đến", xác nhận hoàn tất / **báo cáo sự cố**, "Đặt lại".
- [x] `/parent/wallet` (số dư, lịch sử, nơi nhận hoàn tiền, rút về ngân hàng); trang `/chinh-sach-huy`.

**E. Sau đặt lịch (tuần 4)**
- [x] `/parent/daily-log` timeline + ảnh + nút gọi khẩn cấp.
- [x] `/parent/reviews` 3 tiêu chí.
- [x] `/parent/chat` (dùng component chat chung của Hồng Phúc).

**F. Kiểm thử & bàn giao (tuần 5–6)**
- [x] Test component quan trọng (wizard đặt lịch, tính tiền hiển thị, bộ lọc) — Vitest `frontend/tests/unit/`.
- [x] E2E luồng phụ huynh (08 §4). Responsive 375/768/1280.
- [x] Ảnh chụp màn hình + mô tả chức năng cho báo cáo — `docs/bao-cao/`.

### 2.3. Dương Hồng Phúc — Frontend Người giữ trẻ & cập nhật trực tiếp

**A. Nền tảng (tuần 1)**
- [x] Cùng review `lib/*` và component chung; layout phân hệ caregiver.
- [x] Hook `usePolling(fn, intervalMs)` (tạm dừng khi tab ẩn, dừng khi unmount) — dùng cho thông báo, chat, nhật ký.
- [x] Nối chuông thông báo: số chưa đọc, danh sách, đánh dấu đã đọc.

**B. Hồ sơ chuyên môn (tuần 2)**
- [x] `/caregiver` tổng quan + checklist; `/caregiver/profile` (sửa hồ sơ, tỉnh/phường, kỹ năng CRUD, số liệu thật).
- [x] `/caregiver/kyc` (kiểm tra file client, tiến trình upload, trạng thái từng giấy tờ).
- [x] `/caregiver/services`; `/caregiver/calendar` 3 tab (05 §7.3): **Thời gian làm việc** (khung giờ từng thứ, thêm nhanh Sáng/Chiều/Tối/Cả ngày, sao chép sang ngày khác, tình trạng nhận việc, xem trước như phụ huynh thấy), **Lịch thực tế** theo tuần (bấm "Nghỉ cả ngày" trên từng ngày; chưa có kéo-chọn vùng giờ), **Ngày nghỉ**; thẻ "Thời gian có thể làm việc" trong `/caregiver/profile`.

**C. Xử lý đơn (tuần 3)**
- [x] `/caregiver/bookings` 4 tab, chấp nhận/từ chối (modal lý do, cảnh báo yêu cầu trùng bị từ chối tự động), **chấp nhận/từ chối cả lịch định kỳ**, bắt đầu/kết thúc ca.
- [x] `/caregiver/bookings/[id]` hồ sơ gia đình & bé (cảnh báo dị ứng, Google Maps, gọi khẩn cấp).

**D. Ca làm & thu nhập (tuần 4)**
- [x] `/caregiver/daily-log` tối ưu mobile, chụp ảnh, nén ảnh, timeline.
- [x] `/caregiver/earnings` (số dư khả dụng / đang tạm giữ / chờ rút, thù lao – phí – thực nhận, biểu đồ, lịch sử ví, rút tiền); trên thẻ yêu cầu: thực nhận sau phí, trạng thái thanh toán của phụ huynh, khóa "Bắt đầu ca" khi chưa đủ tiền, "Hủy ca này", "Phụ huynh không có mặt", phản hồi khiếu nại.
- [x] Component chat dùng chung + `/caregiver/chat`; `/caregiver/reviews`.

**E. Kiểm thử & bàn giao (tuần 5–6)**
- [x] Smoke E2E caregiver: đăng nhập, điều hướng các màn hình chính, đăng xuất và chặn truy cập sau khi hết phiên (`frontend/e2e/caregiver-smoke.spec.ts`).
- [x] E2E nghiệp vụ người giữ trẻ (08 §4): vòng đời ca — khai báo thời gian làm việc → nhận đơn → ghi nhật ký → kết thúc ca → phụ huynh xác nhận; KYC đang chờ duyệt; đơn bị hủy trước khi thanh toán; yêu cầu trùng giờ bị tự từ chối (`frontend/e2e/caregiver.spec.ts`).
- [x] Ghi rõ phần nào là polling (không gọi là realtime): chuông thông báo 60 giây, danh sách chat 15 giây, tin nhắn 5 giây, nhật ký ca 60 giây (`hooks/usePolling.ts`, dừng khi tab ẩn).

### 2.4. Hoàng Việt Trung — Filament Admin & QA

**A. Thiết lập (tuần 1)**
- [x] Panel `/admin`: theme Teal, font, brand, tiếng Việt; `User::canAccessPanel()`.
- [x] Policy admin theo ma trận 06 §1.
- [ ] Viết **kế hoạch kiểm thử** (08) và mẫu báo lỗi; tạo GitHub Project/Issues.

**B. Quản lý cơ bản (tuần 2)**
- [x] `UserResource`, `ApplicationUserResource` (khóa/mở khóa, gửi thông báo), `SkillCategoryResource`, địa giới.
- [x] Dashboard thẻ số liệu (06 §2.1).

**C. KYC & đơn (tuần 3)**
- [x] `KycDocumentResource` + trang Split View duyệt theo người giữ trẻ (dùng `KycService`).
- [x] `BookingResource` chỉ đọc + timeline lịch sử + khối tiền của đơn + hủy đơn & hoàn 100%; `RecurringBookingResource` (chỉ đọc); hiển thị thời gian làm việc trong trang xem người giữ trẻ.

**D. Tài chính & nội dung (tuần 4)**
- [x] `PaymentTransactionResource` (xác nhận tiền vào, gán tiền không xác định, duyệt rút tiền, hoàn về ngân hàng), `WalletResource`, **`DisputeResource`** (split view, giải ngân toàn bộ / một phần / hoàn toàn bộ), trang `PaymentSettings` — đều gọi Service ở 09, không viết lại logic.
- [x] Widget tài chính: tiền đang tạm giữ, doanh thu phí, phí hủy, số dư ví, hàng chờ hoàn/rút, kết quả đối soát.
- [x] `ReviewResource` (ẩn/hiện), widget biểu đồ và bảng "Ca cần chú ý".

**E. QA toàn hệ thống (tuần 5–6)**
- [ ] Chạy checklist quyền admin (06 §5) và 16 kịch bản tích hợp (08 §3).
- [ ] Điều phối kiểm thử hồi quy sau mỗi lần merge lớn; báo cáo đạt/chưa đạt trước nghiệm thu.

**Cập nhật QA 25/11/2026:** đã chạy một phần checklist trực tiếp; PHPUnit đạt 239/239, 52 test mục tiêu Admin và 127 test feature theo các luồng tích hợp đều đạt; production Playwright trên DB E2E sạch đạt 13, bỏ qua 1. Đã kiểm tra browser cả ba nhánh lỗi của kịch bản #13. Chưa đánh dấu hoàn tất vì chưa nghiệm thu thủ công đầy đủ từng bước 06 §5 và 16 kịch bản 08 §3. Chi tiết tại [báo cáo tiến độ và QA](../bao-cao/PHAN_CONG_VA_TIEN_DO.md).

---

## 3. Kế hoạch theo giai đoạn

| Tuần | Trưởng nhóm | Trung Cần | Hồng Phúc | Việt Trung | Điều kiện qua giai đoạn |
|---|---|---|---|---|---|
| **1. Nền tảng** | Docker, migrations, seed, auth API | Design system, layout, auth pages | Hook polling, layout caregiver | Panel admin, kế hoạch test | Đăng ký → xác nhận email → đăng nhập đúng phân hệ; admin đăng nhập panel |
| **2. Hồ sơ & tìm kiếm** | Profile, trẻ, tìm kiếm + lọc theo lịch, bảng giá, thời gian làm việc, nghỉ, KYC | Profile, children, search, chi tiết + lịch làm việc, so sánh | Profile, KYC, services, calendar 3 tab | Users, app users, skills, dashboard | Người giữ trẻ nộp KYC → admin duyệt → khai báo thời gian làm việc → phụ huynh lọc "T3, T5 · Tối" và thấy người đó là "Phù hợp toàn bộ" |
| **3. Đặt lịch & tiền** | Booking, chuỗi định kỳ, trạng thái, **thanh toán + escrow + hủy/hoàn + ví**, scheduler | Wizard đặt lịch (một lần + hàng tuần), đơn của tôi | Xử lý đơn + chuỗi, hồ sơ gia đình | KYC split view, tra cứu đơn & chuỗi | 1 đơn cọc 30% và 1 đơn trả toàn bộ đi đến CONFIRMED (webhook mô phỏng); hủy bậc B và C ra đúng phí/hoàn; đối soát khớp |
| **4. Vận hành** | Nhật ký, thu nhập, đánh giá, chat, thông báo | Daily log, reviews, chat | Daily log, earnings, chat, reviews | Giao dịch, đánh giá, biểu đồ | Đơn đi đến COMPLETED → tiền vào ví người giữ trẻ đã trừ phí 10% → rút tiền; 1 đơn khiếu nại được admin giải ngân một phần |
| **5. Tích hợp & test** | Feature test, sửa backend, bảo mật | E2E phụ huynh, sửa UI | E2E người giữ trẻ, sửa UI | QA quyền & nghiệp vụ | Không còn lỗi Blocker/Critical |
| **6. Đóng gói & demo** | Release, README, kịch bản demo | Ảnh & mô tả phân hệ phụ huynh | Ảnh & mô tả phân hệ người giữ trẻ | Tài liệu admin, kết quả test | Bản `main` chạy ổn định từ `migrate:fresh --seed` |

Phụ thuộc quan trọng: FE làm song song với BE bằng **mock theo 04_API_CONTRACT** (MSW hoặc file JSON trong `frontend/mocks`, bật bằng `NEXT_PUBLIC_USE_MOCKS=1`, **tắt khi tích hợp**).

---

## 4. Phạm vi MVP

| Chức năng | Bắt buộc demo | Ghi chú |
|---|:-:|---|
| Đăng ký/đăng nhập/quên mật khẩu, phân quyền 3 nhóm | ✅ | |
| Hồ sơ phụ huynh, hồ sơ trẻ (dị ứng, y tế) | ✅ | |
| Hồ sơ người giữ trẻ, kỹ năng, bảng giá, **thời gian làm việc**, lịch nghỉ | ✅ | |
| KYC nộp & duyệt | ✅ | file giả |
| Tìm kiếm + lọc theo lịch cần + độ phù hợp lịch + chi tiết | ✅ | |
| So sánh lịch tối đa 3 người | Nên có | |
| Đặt lịch trong thời gian làm việc, toàn bộ vòng đời trạng thái | ✅ | |
| Thanh toán cọc 30% / toàn bộ, **escrow** & giải ngân sau hoàn thành, phí nền tảng 10% | ✅ | chuyển khoản **mô phỏng** |
| Chính sách hủy 3 bậc, hoàn tiền về ví / ngân hàng | ✅ | |
| Ví CareNest (phụ huynh & người giữ trẻ) | ✅ | |
| Khiếu nại & admin xử lý tranh chấp | ✅ | |
| Đặt lịch định kỳ hàng tuần, thanh toán theo đợt | ✅ | |
| Nhật ký ca + ảnh | ✅ | |
| Thu nhập, rút tiền từ ví (mô phỏng) | ✅ | |
| Đánh giá | ✅ | |
| Admin: dashboard, tài khoản, KYC, danh mục, đơn, giao dịch, ví, khiếu nại | ✅ | |
| Thông báo trong app | ✅ | polling |
| Chat 1-1 | ✅ | polling; WebSocket (Reverb) là tùy chọn |
| Cổng thanh toán thật, OTP SĐT, đăng nhập Google | ❌ | ghi vào "Hướng phát triển" |

---

## 5. Quy trình Git

```bash
git switch develop && git pull origin develop
git switch -c feature/ten-nhiem-vu
# ... làm việc, tự kiểm tra (01 §7)
git add <file cụ thể> && git commit -m "feat: mô tả"
git push -u origin feature/ten-nhiem-vu
# Mở PR vào develop: mô tả, cách test, ảnh UI, ảnh hưởng API/schema/migration
```

- Không push thẳng `main`/`develop`. Trưởng nhóm review rồi merge.
- PR có migration mới phải cập nhật **02_DATABASE.md**; PR đổi API phải cập nhật **04_API_CONTRACT.md**; PR đổi UI lớn đối chiếu **05_THIET_KE_UI.md**.
- CI (GitHub Actions) tối thiểu: Pint + `php artisan test` (service postgres), `npm run lint && typecheck && build`.

---

## 6. Definition of Done

Một chức năng chỉ hoàn thành khi:
- [ ] Đúng phạm vi, đúng người sở hữu; đúng API contract.
- [ ] Dữ liệu từ API/DB thật; không còn mock trong bản demo.
- [ ] Validation ở cả FE và BE (BE là lớp cuối).
- [ ] Có xác thực, phân quyền, ownership; không truy cập chéo.
- [ ] Đủ trạng thái tải / lỗi / rỗng / thành công / đang gửi.
- [ ] Không lộ token, mật khẩu, file private, dữ liệu y tế ngoài phạm vi.
- [ ] Có test, lint/build/test xanh; đã kiểm tra mobile + desktop (nếu có UI).
- [ ] Đã review, merge `develop`, kiểm tra lại sau merge; tài liệu liên quan đã cập nhật.

Mức độ lỗi: **Blocker** (không chạy / không đi được luồng chính) · **Critical** (lỗi phân quyền, lộ dữ liệu, sai tiền, đặt trùng lịch) · **Major** (chức năng chính lỗi trong trường hợp thường gặp) · **Minor** (giao diện). Chỉ phát hành khi hết Blocker/Critical.

---

## 7. Quy tắc dữ liệu & bảo mật (áp dụng cho cả nhóm)

1. Không commit `.env*`, mật khẩu, token, file trong `storage/app/private`.
2. Chỉ dùng **dữ liệu giả** (trẻ em, CCCD, bằng cấp, tài khoản ngân hàng) khi demo. **Ngoại lệ (25/11/2026):** tài khoản trung gian nhận tiền và ảnh QR là tài khoản ngân hàng thật; màn hình thanh toán không có nhãn "mô phỏng" (khác mục 6), tiền được quản trị viên xác nhận thủ công.
3. Không tin id/vai trò/giá do frontend gửi; backend xác minh ownership mọi request.
4. File KYC/nhật ký/chat chỉ qua URL ký có hạn sau khi kiểm tra quyền.
5. Dị ứng và lưu ý y tế của trẻ chỉ hiển thị cho phụ huynh và người giữ trẻ của đúng ca (03 §3.5).
6. Thanh toán chưa tích hợp thật phải ghi rõ "mô phỏng" ở mọi màn hình liên quan.

---

## 8. Mẫu báo cáo tiến độ hàng tuần

```text
THÀNH VIÊN:
MODULE PHỤ TRÁCH:
1. ĐÃ HOÀN THÀNH:        - [ ] ... (link PR)
2. ĐANG THỰC HIỆN:       - [ ] ...
3. CHƯA THỰC HIỆN:       - [ ] ...
4. LỖI / VƯỚNG MẮC:      - ...
5. CẦN HỖ TRỢ TỪ:        - ...
6. KẾ HOẠCH TUẦN SAU:    - [ ] ...
```

## 9. Sản phẩm bàn giao

| Sản phẩm | Chịu trách nhiệm | Phối hợp |
|---|---|---|
| Source frontend phụ huynh + UI dùng chung | Trung Cần | Trưởng nhóm |
| Source frontend người giữ trẻ + polling/chat | Hồng Phúc | Trưởng nhóm |
| Source Laravel API, migrations, seeders | Trưởng nhóm | Cả nhóm |
| Trang quản trị Filament | Việt Trung | Trưởng nhóm |
| Bộ tài liệu `docs/rebuild/*` luôn khớp code | Trưởng nhóm | Cả nhóm |
| Kế hoạch & kết quả kiểm thử | Việt Trung | Cả nhóm |
| Ảnh chụp màn hình, mô tả chức năng | Mỗi người phần mình | |
| Báo cáo tổng kết, hạn chế, hướng phát triển; kịch bản demo | Trưởng nhóm điều phối | Cả nhóm |

## 10. Xác nhận phân công

| Thành viên | Phạm vi | Xác nhận |
|---|---|---|
| Thành viên 1 — Trưởng nhóm | Kiến trúc, Backend, Database, tích hợp & phát hành | __________ |
| Nguyễn Lại Trung Cần | Frontend Phụ huynh + UI dùng chung | __________ |
| Dương Hồng Phúc | Frontend Người giữ trẻ/Gia sư + cập nhật trực tiếp | __________ |
| Hoàng Việt Trung | Filament Admin & QA | __________ |
