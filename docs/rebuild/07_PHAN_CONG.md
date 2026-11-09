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
- **Việt Trung** sở hữu trải nghiệm quản trị; quyền admin kiểm tra ở server/Filament, không chỉ ẩn nút. Được viết Service phục vụ admin nhưng phải dùng chung Service nghiệp vụ của trưởng nhóm (KycService, DepositService…) — không viết lại logic.
- Cả 4 người viết kiểm thử cho module của mình, tham gia kiểm thử tích hợp và sửa lỗi do mình gây ra.
- Muốn đổi request/response → sửa **04_API_CONTRACT.md** trong PR trước, trưởng nhóm duyệt rồi mới code.

---

## 2. Đầu việc chi tiết

### 2.1. Thành viên 1 — Trưởng nhóm

**A. Nền tảng (tuần 1)**
- [ ] Tạo repo mới / nhánh `rebuild`, cấu trúc `backend/`, `frontend/`, `docs/`, `docker-compose.yml`.
- [ ] Laravel 13 + Sanctum + Filament v5 cài sẵn; cấu hình pgsql, CORS, rate limit, `lang/vi`.
- [ ] Toàn bộ migration 22 bảng + hạ tầng theo **02_DATABASE** (gồm EXCLUDE, CHECK, FK kép); `migrate:fresh` chạy sạch.
- [ ] Seeder dữ liệu demo (02 §7).
- [ ] Enum PHP, Model + quan hệ, `JsonResource` cơ bản.
- [ ] `/health`, danh mục, địa giới.
- [ ] Xác thực: register, verify email, login, logout, me, forgot/reset, đổi mật khẩu; middleware `app.role`.
- [ ] Bàn giao cho FE: Postman/Bruno collection + tài khoản demo.

**B. Hồ sơ & tìm kiếm (tuần 2)**
- [ ] Profile PH/GT, avatar, kỹ năng (thêm/sửa/xóa), hồ sơ trẻ (soft delete + chặn xóa).
- [ ] Tìm kiếm server-side đủ bộ lọc + phân trang; chi tiết công khai (kèm `booked_slots`, `upcoming_leaves`).
- [ ] Bảng giá, lịch rảnh (PUT đồng bộ), lịch nghỉ.
- [ ] KYC nộp hồ sơ + `KycService` (duyệt/từ chối/tính lại trạng thái) + `PrivateFileService` (URL ký).

**C. Đặt lịch — trọng tâm (tuần 3)**
- [ ] `AvailabilityService` (thuật toán phủ lịch), `PricingService`, `BookingService::create`, `/bookings/quote`.
- [ ] `BookingStatusService` với bảng chuyển trạng thái 03 §8.6 (accept/reject/cancel/start/finish/confirm/admin cancel), lịch sử, bắt lỗi 23P01.
- [ ] Danh sách/chi tiết đơn có ẩn dữ liệu theo trạng thái (03 §3.5), family-profile.
- [ ] `DepositService` + webhook mô phỏng; lệnh `bookings:expire-unpaid`, `bookings:auto-complete`, `bookings:remind-upcoming`.

**D. Vận hành (tuần 4)**
- [ ] Nhật ký ca + ảnh đính kèm; thu nhập/rút tiền (`EarningsService`), tài khoản ngân hàng mã hóa.
- [ ] Đánh giá + `CaregiverRatingService` + `ratings:recalculate`.
- [ ] Hội thoại/tin nhắn, thông báo (`NotificationService`) gắn vào mọi sự kiện 03 §13.

**E. Tích hợp & phát hành (tuần 5–6)**
- [ ] Review mọi PR; kiểm tra bảo mật (truy cập chéo, file private, lộ dữ liệu), N+1, lỗi 500.
- [ ] Feature test cho toàn bộ API (08_KIEM_THU §2).
- [ ] README chạy dự án, kịch bản demo, release `v1.0.0` vào `main`.

**Đầu ra:** backend đầy đủ theo 03 + 04, migrations/seeders, test xanh, tài liệu cập nhật.

### 2.2. Nguyễn Lại Trung Cần — Frontend Phụ huynh

**A. Nền tảng UI dùng chung (tuần 1 — chặn các bạn khác nên làm trước)**
- [ ] Next.js 16 + TS strict + Tailwind v4, design tokens & font (05 §2).
- [ ] Component `ui/` (05 §3): Button, Input, Select, Textarea, Card, Badge, StatusPill, KycBadge, SkillTag, AllergyAlert, MedicalNote, ConfirmDialog, Toast, Stepper, StarRating, Empty/Error/Loading, Money.
- [ ] `lib/api.ts`, `lib/format.ts`, `lib/labels.ts`, `lib/types.ts` (cùng Hồng Phúc review).
- [ ] Route handler `/api/session`, proxy `/api/backend/[...path]`, `middleware.ts`.
- [ ] Layout: AppTaskbar (desktop) + thanh tab dưới (mobile), Footer, chuông thông báo (UI; dữ liệu do Hồng Phúc nối polling).

**B. Công khai & xác thực (tuần 1–2)**
- [ ] Trang chủ 3 phần (05 §5.1) với dữ liệu thật.
- [ ] Đăng nhập, đăng ký 2 bước, quên/đặt lại mật khẩu, xử lý mọi mã lỗi.

**C. Hồ sơ & tìm kiếm (tuần 2)**
- [ ] `/parent/profile`, `/parent/children` (modal, soft delete, cảnh báo dị ứng).
- [ ] `/parent/search` bộ lọc server-side đồng bộ URL, phân trang; `/parent/caregiver/[id]` với lịch rảnh tuần.

**D. Đặt lịch (tuần 3)**
- [ ] Wizard 3 bước `/parent/booking` (05 §6.3) dùng `/bookings/quote`; màn hình thành công + VietQR.
- [ ] `/parent/bookings` 2 tab, hành động theo `can[]`, hủy bằng ConfirmDialog, xác nhận hoàn tất.

**E. Sau đặt lịch (tuần 4)**
- [ ] `/parent/daily-log` timeline + ảnh + nút gọi khẩn cấp.
- [ ] `/parent/reviews` 3 tiêu chí.
- [ ] `/parent/chat` (dùng component chat chung của Hồng Phúc).

**F. Kiểm thử & bàn giao (tuần 5–6)**
- [ ] Test component quan trọng (wizard đặt lịch, tính tiền hiển thị, bộ lọc).
- [ ] E2E luồng phụ huynh (08 §4). Responsive 375/768/1280.
- [ ] Ảnh chụp màn hình + mô tả chức năng cho báo cáo.

### 2.3. Dương Hồng Phúc — Frontend Người giữ trẻ & cập nhật trực tiếp

**A. Nền tảng (tuần 1)**
- [ ] Cùng review `lib/*` và component chung; layout phân hệ caregiver.
- [ ] Hook `usePolling(fn, intervalMs)` (tạm dừng khi tab ẩn, dừng khi unmount) — dùng cho thông báo, chat, nhật ký.
- [ ] Nối chuông thông báo: số chưa đọc, danh sách, đánh dấu đã đọc.

**B. Hồ sơ chuyên môn (tuần 2)**
- [ ] `/caregiver` tổng quan + checklist; `/caregiver/profile` (sửa hồ sơ, tỉnh/phường, kỹ năng CRUD, số liệu thật).
- [ ] `/caregiver/kyc` (kiểm tra file client, tiến trình upload, trạng thái từng giấy tờ).
- [ ] `/caregiver/services`, `/caregiver/calendar` (lưới 7×7, điều hướng tuần, mobile theo ngày), `/caregiver/blocked-times`.

**C. Xử lý đơn (tuần 3)**
- [ ] `/caregiver/bookings` 3 tab, chấp nhận/từ chối (modal lý do), bắt đầu/kết thúc ca.
- [ ] `/caregiver/bookings/[id]` hồ sơ gia đình & bé (cảnh báo dị ứng, Google Maps, gọi khẩn cấp).

**D. Ca làm & thu nhập (tuần 4)**
- [ ] `/caregiver/daily-log` tối ưu mobile, chụp ảnh, nén ảnh, timeline.
- [ ] `/caregiver/earnings` KPI, biểu đồ tuần, tài khoản ngân hàng, rút tiền.
- [ ] Component chat dùng chung + `/caregiver/chat`; `/caregiver/reviews`.

**E. Kiểm thử & bàn giao (tuần 5–6)**
- [ ] E2E luồng người giữ trẻ (08 §4). Kiểm thử KYC chưa duyệt, đơn bị hủy giữa chừng, lịch trùng.
- [ ] Ghi rõ phần nào là polling (không gọi là realtime).

### 2.4. Hoàng Việt Trung — Filament Admin & QA

**A. Thiết lập (tuần 1)**
- [ ] Panel `/admin`: theme Teal, font, brand, tiếng Việt; `User::canAccessPanel()`.
- [ ] Policy admin theo ma trận 06 §1.
- [ ] Viết **kế hoạch kiểm thử** (08) và mẫu báo lỗi; tạo GitHub Project/Issues.

**B. Quản lý cơ bản (tuần 2)**
- [ ] `UserResource`, `ApplicationUserResource` (khóa/mở khóa, gửi thông báo), `SkillCategoryResource`, địa giới.
- [ ] Dashboard thẻ số liệu (06 §2.1).

**C. KYC & đơn (tuần 3)**
- [ ] `KycDocumentResource` + trang Split View duyệt theo người giữ trẻ (dùng `KycService`).
- [ ] `BookingResource` chỉ đọc + timeline lịch sử + hủy đơn có hoàn cọc.

**D. Tài chính & nội dung (tuần 4)**
- [ ] `PaymentTransactionResource`: xác nhận cọc, duyệt rút tiền, hoàn tiền (dùng `DepositService`, `EarningsService`).
- [ ] `ReviewResource` (ẩn/hiện), widget biểu đồ và bảng "Ca cần chú ý".

**E. QA toàn hệ thống (tuần 5–6)**
- [ ] Chạy checklist quyền admin (06 §5) và 10 kịch bản tích hợp (08 §3).
- [ ] Điều phối kiểm thử hồi quy sau mỗi lần merge lớn; báo cáo đạt/chưa đạt trước nghiệm thu.

---

## 3. Kế hoạch theo giai đoạn

| Tuần | Trưởng nhóm | Trung Cần | Hồng Phúc | Việt Trung | Điều kiện qua giai đoạn |
|---|---|---|---|---|---|
| **1. Nền tảng** | Docker, migrations, seed, auth API | Design system, layout, auth pages | Hook polling, layout caregiver | Panel admin, kế hoạch test | Đăng ký → xác nhận email → đăng nhập đúng phân hệ; admin đăng nhập panel |
| **2. Hồ sơ & tìm kiếm** | Profile, trẻ, tìm kiếm, bảng giá, lịch, KYC | Profile, children, search, chi tiết | Profile, KYC, services, calendar, blocked | Users, app users, skills, dashboard | Người giữ trẻ nộp KYC → admin duyệt → xuất hiện ở tìm kiếm |
| **3. Đặt lịch** | Booking + trạng thái + cọc + scheduler | Wizard đặt lịch, đơn của tôi | Xử lý đơn, hồ sơ gia đình | KYC split view, tra cứu đơn | 1 đơn đi hết PENDING → ACCEPTED → CONFIRMED (cọc mô phỏng) |
| **4. Vận hành** | Nhật ký, thu nhập, đánh giá, chat, thông báo | Daily log, reviews, chat | Daily log, earnings, chat, reviews | Giao dịch, đánh giá, biểu đồ | Đơn đi đến COMPLETED, có nhật ký, đánh giá, rút tiền |
| **5. Tích hợp & test** | Feature test, sửa backend, bảo mật | E2E phụ huynh, sửa UI | E2E người giữ trẻ, sửa UI | QA quyền & nghiệp vụ | Không còn lỗi Blocker/Critical |
| **6. Đóng gói & demo** | Release, README, kịch bản demo | Ảnh & mô tả phân hệ phụ huynh | Ảnh & mô tả phân hệ người giữ trẻ | Tài liệu admin, kết quả test | Bản `main` chạy ổn định từ `migrate:fresh --seed` |

Phụ thuộc quan trọng: FE làm song song với BE bằng **mock theo 04_API_CONTRACT** (MSW hoặc file JSON trong `frontend/mocks`, bật bằng `NEXT_PUBLIC_USE_MOCKS=1`, **tắt khi tích hợp**).

---

## 4. Phạm vi MVP

| Chức năng | Bắt buộc demo | Ghi chú |
|---|:-:|---|
| Đăng ký/đăng nhập/quên mật khẩu, phân quyền 3 nhóm | ✅ | |
| Hồ sơ phụ huynh, hồ sơ trẻ (dị ứng, y tế) | ✅ | |
| Hồ sơ người giữ trẻ, kỹ năng, bảng giá, lịch rảnh, lịch nghỉ | ✅ | |
| KYC nộp & duyệt | ✅ | file giả |
| Tìm kiếm + lọc + chi tiết | ✅ | |
| Đặt lịch, cọc 30%, toàn bộ vòng đời trạng thái | ✅ | thanh toán **mô phỏng** |
| Nhật ký ca + ảnh | ✅ | |
| Thu nhập, rút tiền (mô phỏng) | ✅ | |
| Đánh giá | ✅ | |
| Admin: dashboard, tài khoản, KYC, danh mục, đơn, giao dịch | ✅ | |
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
2. Chỉ dùng **dữ liệu giả** (trẻ em, CCCD, bằng cấp, tài khoản ngân hàng) khi demo.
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
