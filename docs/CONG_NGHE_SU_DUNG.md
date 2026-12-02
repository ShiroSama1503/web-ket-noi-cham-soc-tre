# CareNest — Công nghệ sử dụng trong dự án

> Tài liệu liệt kê và giải thích **toàn bộ công nghệ** dùng trong dự án CareNest (Nhóm 2 — Chuyên đề CNTT).
> Phiên bản lấy từ `frontend/package.json`, `backend/composer.json`, `docker-compose.yml` và `.github/workflows/*`.
> Mỗi mục trả lời 3 câu: **Là gì?** · **Dùng vào việc gì trong CareNest?** · **Nằm ở đâu trong repo?**

---

## Mục lục

1. [Tổng quan kiến trúc](#1-tổng-quan-kiến-trúc)
2. [Frontend](#2-frontend)
3. [Backend](#3-backend)
4. [Trang quản trị](#4-trang-quản-trị)
5. [Cơ sở dữ liệu](#5-cơ-sở-dữ-liệu)
6. [Hạ tầng và môi trường chạy](#6-hạ-tầng-và-môi-trường-chạy)
7. [Kiểm thử](#7-kiểm-thử)
8. [CI/CD và quản lý mã nguồn](#8-cicd-và-quản-lý-mã-nguồn)
9. [Kỹ thuật bảo mật](#9-kỹ-thuật-bảo-mật)
10. [Dịch vụ và tài nguyên bên ngoài](#10-dịch-vụ-và-tài-nguyên-bên-ngoài)
11. [Bảng tóm tắt phiên bản](#11-bảng-tóm-tắt-phiên-bản)

---

## 1. Tổng quan kiến trúc

CareNest gồm 3 khối chạy tách biệt, giao tiếp qua HTTP/JSON:

```
                     Trình duyệt
        ┌────────────────┴─────────────────┐
        ▼                                  ▼
  Next.js :3000                    Filament Admin :8000/admin
   ├─ Server Components              (session cookie, bảng users)
   ├─ proxy.ts (chặn route theo vai trò)
   └─ /api/backend/[...path]  ── BFF: gắn Bearer token từ cookie httpOnly
                │
                ▼
        Laravel API :8000/api
   auth:sanctum → app.role → FormRequest → Controller → Service → Policy
                │
     ┌──────────┼───────────────────┐
     ▼          ▼                   ▼
 PostgreSQL   storage/app/private   Mailpit :1025
   :5432      storage/app/public    (email local)
```

| Khối | Công nghệ chính | Người dùng |
|---|---|---|
| Ứng dụng web | Next.js 16 + React 19 + TypeScript + Tailwind CSS 4 | Phụ huynh, người giữ trẻ, khách |
| REST API | Laravel 13 + Sanctum | Gọi từ Next.js |
| Trang quản trị | Filament v5 (chạy trong Laravel) | SUPER_ADMIN, ADMIN, MODERATOR, FINANCE |
| Dữ liệu | PostgreSQL 16 | — |

**Nguyên tắc thiết kế:**
- Trình duyệt không bao giờ truy cập DB hay file riêng tư trực tiếp; mọi thứ đi qua Laravel.
- Backend quyết định mọi thứ quan trọng: quyền, giá, tiền, trùng lịch, chuyển trạng thái. Frontend chỉ hiển thị và kiểm tra sơ bộ.
- Người dùng ứng dụng (`nguoi_dung`) và quản trị viên (`users`) là 2 hệ tài khoản, 2 guard, 2 bảng riêng.

---

## 2. Frontend

Thư mục: `frontend/`

### 2.1. Next.js 16.4.6
- **Là gì:** framework React full-stack, hỗ trợ render phía server, định tuyến theo thư mục và route handler (API nhỏ chạy trên server Next).
- **Dùng vào việc gì:**
  - **App Router** (`app/`): mỗi thư mục là một trang, chia theo phân hệ `(site)` (trang công khai), `auth/`, `parent/`, `caregiver/`.
  - **Server Components:** trang đọc cookie bằng `cookies()` rồi gọi Laravel trực tiếp từ server (`lib/api-server.ts`), không lộ token ra trình duyệt.
  - **Route handler làm BFF (Backend-for-Frontend):**
    - `app/api/session/route.ts`: đăng nhập/đăng xuất, đặt và xóa cookie `carenest_token` (httpOnly) và `carenest_role`.
    - `app/api/backend/[...path]/route.ts`: proxy mọi request từ trình duyệt tới `LARAVEL_API_URL/api/...`, tự gắn header `Authorization: Bearer <token>`.
  - **`proxy.ts`** (Next 16 đổi tên từ `middleware.ts`): chặn `/parent/*`, `/caregiver/*` khi chưa đăng nhập hoặc sai vai trò, chuyển về `/auth/login?redirect=...`. Một số trang `/parent` để công khai cho khách: tìm kiếm, so sánh, hồ sơ người giữ trẻ.
  - `next.config.ts` bật `cacheComponents`, `partialPrefetching`, cấu hình Turbopack xử lý CSS qua Tailwind.
  - **`next/font/google`**: tải font **Be Vietnam Pro** (hỗ trợ tốt tiếng Việt) trong `app/layout.tsx`.

### 2.2. React 19.3.0 và React DOM
- **Là gì:** thư viện xây dựng giao diện theo component.
- **Dùng vào việc gì:** toàn bộ UI là component. Phần tương tác (form, modal, wizard đặt lịch) dùng `"use client"`; phần còn lại là Server Component mặc định.
- **Custom hooks** (`hooks/`):
  - `useApi.ts`: gọi API, quản lý trạng thái loading/lỗi/dữ liệu.
  - `usePolling.ts`: tự gọi lại API theo chu kỳ (chat, thông báo, nhật ký ca). Có chặn gọi chồng khi request trước chưa xong và dừng khi tab bị ẩn.
  - `useNow.ts`: đồng hồ hiện tại để tính đếm ngược, hạn thanh toán.

### 2.3. TypeScript 5
- **Là gì:** JavaScript có kiểu tĩnh.
- **Dùng vào việc gì:** chế độ strict; `lib/types.ts` khai báo kiểu khớp với API contract để bắt lỗi sai trường ngay khi code. Không dùng `any`. Lệnh kiểm tra: `npm run typecheck` (`next typegen && tsc --noEmit`).

### 2.4. Tailwind CSS 4.3.3 và `@tailwindcss/turbopack`
- **Là gì:** CSS framework dạng utility-class (viết style ngay trong `className`).
- **Dùng vào việc gì:**
  - Toàn bộ giao diện và responsive cho điện thoại.
  - Màu chủ đạo teal/cam.
  - Bộ component dùng chung trong `components/ui/` (Button, Card, Badge, Modal, Stepper, Pagination…).
  - Plugin `@tailwindcss/turbopack` biên dịch CSS trong Turbopack (bundler của Next.js).

### 2.5. lucide-react 1.71
- **Là gì:** bộ icon SVG dạng component React.
- **Dùng vào việc gì:** icon trên menu, nút, thẻ trạng thái (`components/layout/icons.tsx`).

### 2.6. ESLint 9 và `eslint-config-next`
- **Là gì:** công cụ phân tích tĩnh, phát hiện lỗi và code sai quy ước.
- **Dùng vào việc gì:** `npm run lint`, chạy trong CI trước khi build.

### 2.7. Tổ chức mã frontend

| Thư mục | Nội dung |
|---|---|
| `app/(site)/` | Trang chủ, trang chính sách hủy lịch |
| `app/auth/` | Đăng nhập, đăng ký, quên mật khẩu, đặt lại mật khẩu |
| `app/parent/` | Tìm kiếm, so sánh, hồ sơ người giữ trẻ, đặt lịch (`BookingWizard`), đơn của tôi, hồ sơ bé, nhật ký ca, ví, đánh giá, chat, hồ sơ cá nhân |
| `app/caregiver/` | Tổng quan, đơn, hồ sơ gia đình của ca, lịch (lịch làm việc, lịch thực tế, lịch nghỉ), nhật ký ca, thu nhập, KYC, bảng giá, đánh giá, chat, hồ sơ |
| `components/` | `ui/` (component cơ bản), `layout/` (khung, thanh điều hướng, chuông thông báo), `payment/` (khung thanh toán, tiến trình escrow, chọn nơi nhận tiền hoàn), `wallet/`, `caregiver/`, `parent/`, `chat/`, `home/` |
| `lib/` | `api.ts` (gọi API phía client), `api-server.ts` (phía server), `session.ts` (cookie, vai trò), `labels.ts` (nhãn tiếng Việt cho mọi enum), `format.ts` (định dạng tiền, ngày giờ), `booking.ts`, `need.ts` (bộ lọc "Tôi cần người vào…"), `client-ip.ts`, `image.ts`, `types.ts` |

---

## 3. Backend

Thư mục: `backend/`

### 3.1. PHP 8.3+ (CI chạy PHP 8.4)
- **Là gì:** ngôn ngữ phía server.
- **Lưu ý:** `composer.json` yêu cầu `^8.3`, nhưng `composer.lock` hiện khóa các gói Symfony 8 cần **PHP 8.4**. CI dùng 8.4.
- **Extension cần bật:** `pdo_pgsql`, `pgsql`, `intl`, `mbstring`, `fileinfo`, `zip`, `gd`.

### 3.2. Laravel 13.17
- **Là gì:** framework PHP theo mô hình MVC, có sẵn ORM, migration, queue, scheduler, mail, xác thực.
- **Cách dự án dùng từng thành phần của Laravel:**

| Thành phần | Vai trò trong CareNest | Vị trí |
|---|---|---|
| **Routing** | `routes/api.php` chỉ khai báo route → controller, nhóm theo middleware `auth:sanctum` + `app.role:<VAI_TRO>` | `routes/api.php` |
| **Middleware** | `EnsureAppRole`: kiểm tra tài khoản ACTIVE và đúng vai trò; `signed` cho URL file riêng tư; `throttle` giới hạn tần suất | `app/Http/Middleware/` |
| **FormRequest** | Validate dữ liệu đầu vào, thông báo lỗi tiếng Việt | `app/Http/Requests/` |
| **Controller** | Mỏng, chỉ nhận request → gọi Service → trả Resource | `app/Http/Controllers/Api/` (12 controller + 6 trong `NguoiGiuTre/` + 1 trong `PhuHuynh/`) |
| **Service layer** | Toàn bộ nghiệp vụ, ~33 service: `BookingService`, `BookingStatusService`, `PaymentService`, `EscrowService`, `CancellationService`, `WalletService`, `DisputeService`, `KycService`, `WorkScheduleService`, `CaregiverSearchService`, `ChatService`, `NotificationService`, `PrivateFileService`… | `app/Services/` |
| **Eloquent ORM** | 28 model (cộng lớp `Model` cơ sở) ánh xạ bảng tiếng Việt (`DonDatLich`, `NguoiGiuTre`, `GiaoDichThanhToan`…) | `app/Models/` |
| **PHP Enum** | 31 enum backed string cho mọi cột trạng thái/loại (`TrangThaiDon`, `TrangThaiTamGiu`, `QuyenAdmin`…) | `app/Enums/` |
| **JsonResource** | Định dạng response, ẩn trường nhạy cảm | `app/Http/Resources/` |
| **Policy và Gate** | Phân quyền cho admin Filament (11 policy) | `app/Policies/Admin/` |
| **Migration và Seeder** | 31 migration tạo schema; seeder dữ liệu demo (tỉnh/phường, kỹ năng, tài khoản, đơn mẫu, admin) | `database/` |
| **Notification, Mail** | Email xác nhận tài khoản, đặt lại mật khẩu; chạy qua queue (`ShouldQueue`) | `app/Notifications/` |
| **Queue** | `QUEUE_CONNECTION=database`; worker `php artisan queue:work` gửi mail và thông báo Filament | — |
| **Task Scheduler** | 8 tác vụ định kỳ (bảng ở 3.5) | `routes/console.php`, `app/Console/Commands/` |
| **Rate Limiter** | `api` 120 request/phút (theo user hoặc IP); `register`, `forgot-password` 3/phút/IP; gửi tin nhắn 60/phút | `AppServiceProvider` |
| **Filesystem** | Disk `public` (ảnh đại diện) và `private` (KYC, ảnh nhật ký, ảnh chat, minh chứng khiếu nại) | `config/filesystems.php` |
| **Signed URL** | Link xem file riêng tư có hạn: 60 giây (KYC), 600 giây (nhật ký, chat, khiếu nại) | `PrivateFileService` |
| **Encrypted cast** | Mã hóa số tài khoản ngân hàng khi lưu DB (`so_tai_khoan_ma_hoa`) | `NguoiGiuTre`, `PhuHuynh` |
| **DB Transaction và `lockForUpdate`** | Mọi thao tác nhiều bước (đổi trạng thái đơn, tiền, ví) chạy trong transaction, khóa dòng chống race condition; 17 file dùng `lockForUpdate` | `app/Services/` |
| **Lazy-loading guard** | `Model::preventLazyLoading()` phát hiện truy vấn N+1 (test: ném lỗi; local: ghi log) | `AppServiceProvider` |

- **Tham số nghiệp vụ** gom trong `config/carenest.php` (đọc từ `.env`):
  - Cọc 30%, hạn cọc 24 giờ, trả phần còn lại trước giờ bắt đầu 2 giờ.
  - Phí nền tảng 10%, thời gian khiếu nại 24 giờ.
  - Mốc hủy 24 giờ / 4 giờ, phí hủy 15% / 30%.
  - Rút tối thiểu 10.000 đ.
  - Đặt lịch định kỳ tối đa 12 tuần, ca tối thiểu 60 phút.

### 3.3. Laravel Sanctum 4
- **Là gì:** gói xác thực API bằng personal access token.
- **Dùng vào việc gì:**
  - Đăng nhập trả token (tên `web`, hết hạn **7 ngày** = 10.080 phút).
  - Next.js lưu token trong cookie httpOnly và gửi kèm `Bearer` qua BFF.
  - Đăng xuất thu hồi token. Đặt lại mật khẩu hoặc bị khóa tài khoản thì thu hồi mọi token.
  - Lệnh `sanctum:prune-expired` dọn token hết hạn hằng ngày.

### 3.4. Laravel Tinker 3
- **Là gì:** REPL tương tác với ứng dụng (`php artisan tinker`).
- **Dùng vào việc gì:** thử truy vấn và sửa dữ liệu nhanh khi phát triển, debug.

### 3.5. Tác vụ nền (Scheduler)

| Lệnh | Chu kỳ | Việc làm |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | Hủy đơn hết hạn phản hồi, hết hạn thanh toán |
| `bookings:auto-complete` | 15 phút | Hết 24 giờ khiếu nại → COMPLETED và giải ngân |
| `bookings:series-next-payment` | 1 giờ | Tạo yêu cầu thanh toán đợt kế tiếp của lịch định kỳ |
| `ratings:recalculate` | 1 giờ | Đồng bộ điểm đánh giá trung bình |
| `payments:remind` | 15 phút | Nhắc thanh toán khi còn 6 giờ / 1 giờ |
| `bookings:remind-upcoming` | 15 phút | Nhắc hai bên 2 giờ trước ca |
| `payments:reconcile` | 01:00 hằng ngày | Đối soát bất biến tiền, báo lệch cho admin |
| `sanctum:prune-expired --hours=24` | 01:30 hằng ngày | Dọn token Sanctum hết hạn |

Chạy local: `php artisan schedule:work`.

### 3.6. Công cụ phát triển backend (`require-dev`)

| Gói | Công dụng |
|---|---|
| **Laravel Pint** 1.27 | Định dạng code PHP theo chuẩn Laravel; CI chạy `pint --test` |
| **PHPUnit** 12.5 | Framework kiểm thử (mục 7) |
| **Faker** | Sinh dữ liệu giả cho factory và test |
| **Mockery** | Tạo đối tượng giả (mock) trong unit test |
| **Collision** | Hiển thị lỗi và stack trace dễ đọc trên terminal |
| **Laravel Pail** | Xem log ứng dụng trực tiếp trên terminal (`php artisan pail`) |
| **Laravel Boost** | Bộ hướng dẫn và công cụ hỗ trợ lập trình Laravel cùng trợ lý AI |
| `laravel/pao` | Gói phát triển đi kèm bộ khung Laravel (chỉ dùng khi dev) |

---

## 4. Trang quản trị

### Filament v5.11 (trên Livewire)
- **Là gì:** bộ công cụ dựng trang quản trị cho Laravel. Bảng, form, bộ lọc, action, widget được khai báo bằng PHP. Filament chạy trên **Livewire** (component động phía server) nên không cần viết frontend riêng.
- **Truy cập:** `http://127.0.0.1:8000/admin`. Guard `web`, bảng `users`, trang đăng nhập tùy biến `Filament/Pages/Auth/DangNhap.php`.
- **Phân quyền:** 4 vai trò SUPER_ADMIN, ADMIN, MODERATOR, FINANCE. Ma trận quyền nằm ở enum `QuyenAdmin`, áp dụng qua 11 Policy.
- **Resource (màn hình quản lý):**

| Resource | Chức năng |
|---|---|
| `ApplicationUserResource` | Tài khoản phụ huynh và người giữ trẻ; khóa/mở khóa |
| `UserResource` | Tài khoản quản trị viên |
| `KycDocumentResource` | Duyệt / từ chối giấy tờ KYC, hủy xác minh |
| `BookingResource`, `RecurringBookingResource` | Tra cứu đơn và lịch định kỳ, admin hủy đơn |
| `PaymentTransactionResource` | Xác nhận đã nhận tiền, xử lý hoàn tiền và rút tiền |
| `WalletResource` | Ví và điều chỉnh số dư |
| `DisputeResource` | Xử lý khiếu nại |
| `ReviewResource` | Ẩn / hiện đánh giá |
| `PaymentSettingsResource` | Cài đặt phí nền tảng (10–15%) |
| `ReconciliationRunResource` | Kết quả đối soát hằng ngày |
| `SkillCategoryResource`, `ProvinceResource`, `WardResource` | Danh mục kỹ năng, tỉnh/thành, phường/xã |

- **Widget dashboard:**
  - `AdminStatsOverview`: số liệu tổng.
  - `AdminBookingsChart`: biểu đồ đơn, dùng Chart.js có sẵn trong Filament.
  - `AdminReconciliationOverview`: kết quả đối soát.
  - `AttentionBookingsWidget`: đơn cần chú ý.
  - `FrequentLateCancelCaregiversWidget`: người giữ trẻ hay hủy sát giờ.
  - `UpcomingAutoCancelBookingsWidget`: đơn sắp bị tự hủy.
- **Thông báo Filament** (chuông trong panel) dùng để báo khiếu nại mới, khiếu nại khẩn và lệch đối soát.

---

## 5. Cơ sở dữ liệu

### 5.1. PostgreSQL 16
- **Là gì:** hệ quản trị CSDL quan hệ mã nguồn mở. Hỗ trợ kiểu khoảng thời gian, index GiST và ràng buộc EXCLUDE, những thứ MySQL không có.
- **Database:** `carenest` (dev) và `carenest_test` (test), tạo bằng `docker/postgres/init/01-init.sql`.
- **Tính năng PostgreSQL được tận dụng:**

| Tính năng | Dùng để |
|---|---|
| Extension **`btree_gist`** | Cho phép kết hợp cột số (`nguoi_giu_tre_id`) với khoảng thời gian trong index GiST |
| **`EXCLUDE USING GIST`** với `tstzrange(...) WITH &&` | Ràng buộc ở tầng DB: một người giữ trẻ không thể có 2 ca **đã nhận** chồng giờ. Vi phạm (SQLSTATE `23P01`) → API trả 409 |
| Index GiST trên `lich_nghi_dot_xuat` | Truy vấn nhanh lịch nghỉ giao khoảng thời gian |
| **`TIMESTAMPTZ`** | Lưu thời gian dạng UTC; nghiệp vụ hiểu theo giờ Việt Nam (`Asia/Ho_Chi_Minh`) qua service `BusinessTime` |
| **CHECK constraint** | Ràng buộc giá trị hợp lệ ngay ở DB, VD số dư ví không âm |
| **UNIQUE** | Mã đối soát ngân hàng (webhook idempotent), 1 đánh giá cho mỗi hợp đồng |
| `ILIKE` | Tìm kiếm không phân biệt hoa thường |

- Laravel cũng dùng DB cho **cache, session và queue** (`CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` = `database`). Bộ đếm rate limit nằm trong cache DB; vì vậy `/api/health` được miễn throttle để vẫn trả được trạng thái khi DB lỗi.

---

## 6. Hạ tầng và môi trường chạy

### 6.1. Docker và Docker Compose
- **Là gì:** chạy dịch vụ trong container, môi trường giống nhau trên mọi máy.
- **Dùng vào việc gì:** `docker compose up -d` dựng 2 dịch vụ:

| Service | Image | Cổng (chỉ mở cho `127.0.0.1`) |
|---|---|---|
| `postgres` | `postgres:16-alpine` | 5432 |
| `mailpit` | `axllent/mailpit:latest` | 1025 (SMTP), 8025 (giao diện web) |

Dữ liệu Postgres lưu trong volume `pgdata`. Có healthcheck `pg_isready`.

### 6.2. Mailpit
- **Là gì:** máy chủ SMTP giả lập cho môi trường dev. Bắt mọi email gửi đi và hiển thị trên giao diện web.
- **Dùng vào việc gì:** xem email xác nhận tài khoản và email đặt lại mật khẩu tại `http://localhost:8025`, không gửi email thật.

### 6.3. Node.js 22 LTS, npm, Composer 2
- Node.js chạy Next.js; npm quản lý gói frontend (`package-lock.json`).
- Composer quản lý gói PHP (`composer.lock`).

### 6.4. Biến môi trường
- `backend/.env`: kết nối DB, mail, Sanctum, toàn bộ tham số tiền và lịch, tài khoản nhận tiền, `PAYMENT_WEBHOOK_SECRET`.
- `frontend/.env.local`: `LARAVEL_API_URL` (chỉ dùng phía server), `NEXT_PUBLIC_APP_URL`, `NEXT_PUBLIC_SUPPORT_HOTLINE`, `TRUST_FORWARDED_FOR` (tùy chọn).

---

## 7. Kiểm thử

| Công cụ | Phạm vi | Vị trí | Lệnh |
|---|---|---|---|
| **PHPUnit 12** | Feature test (API, Filament resource, phân quyền, rate limit, đối soát, dữ liệu không hợp lệ…) và Unit test (`BusinessTime`, `PhoneNumber`, tính giá, `QuyenAdmin`…), chạy trên **PostgreSQL thật** (`carenest_test`), không dùng SQLite | `backend/tests/` | `php artisan test` |
| **Vitest 5** + **jsdom** | Unit test hàm thư viện frontend: `api`, `booking`, `format`, `session`/`need`, polling và lấy IP | `frontend/tests/unit/` | `npm test` |
| **Playwright 1.56** | Kiểm thử đầu-cuối (E2E) trên trình duyệt thật: luồng phụ huynh, người giữ trẻ, hủy lịch, lịch định kỳ, responsive, chụp ảnh màn hình | `frontend/e2e/` | `npm run test:e2e` |

E2E cần backend đã seed dữ liệu và bật webhook thanh toán (`PAYMENT_WEBHOOK_SECRET`), nên không chạy trong CI.

---

## 8. CI/CD và quản lý mã nguồn

### 8.1. Git và GitHub
- Quản lý phiên bản, làm việc nhóm 4 người.
- Commit theo quy ước `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`.

### 8.2. GitHub Actions
Hai workflow, chạy khi **push lên `main`, `develop`, `rebuild`** hoặc khi có **Pull Request**, và chỉ khi thư mục tương ứng thay đổi:

| Workflow | Môi trường | Các bước |
|---|---|---|
| `backend.yml` | Ubuntu, PHP 8.4, service `postgres:16` | `composer install` → tạo `.env` → `pint --test` → `php artisan test` |
| `frontend.yml` | Ubuntu, Node 22 | `npm ci` → `lint` → `typecheck` → `vitest` → `next build` |

Có cache Composer và npm để chạy nhanh hơn.

---

## 9. Kỹ thuật bảo mật

| Rủi ro | Biện pháp | Công nghệ |
|---|---|---|
| Lộ token qua JavaScript (XSS) | Token chỉ nằm trong cookie **httpOnly**, `sameSite=lax`; trình duyệt gọi API qua BFF | Next.js Route Handler + Sanctum |
| Truy cập sai vai trò | 3 lớp: `proxy.ts` (trải nghiệm) → `auth:sanctum` → `app.role` (bắt buộc) | Next.js + Laravel middleware |
| Xem dữ liệu của người khác | Lọc theo chủ sở hữu từ token; không thuộc mình → 404 | Service + Policy |
| Dò mật khẩu | Tối đa 5 lần sai/phút cho mỗi cặp (email + IP) và 20 lần sai/15 phút cho mỗi email; vẫn chạy `Hash::check` khi email không tồn tại để không lộ email qua thời gian phản hồi | `AuthService` + `RateLimiter` |
| Spam API | 120 request/phút; đăng ký và quên mật khẩu 3/phút/IP; gửi tin nhắn 60/phút | `throttle` |
| Giả IP qua header | Chỉ chuyển tiếp `X-Forwarded-For` khi bật `TRUST_FORWARDED_FOR=1` | `lib/client-ip.ts` |
| Lộ file nhạy cảm (CCCD, ảnh trẻ) | Lưu disk private, tên file UUID, kiểm tra MIME thật; chỉ mở bằng **signed URL** có hạn sau khi kiểm tra quyền | `PrivateFileService` + middleware `signed` |
| Lộ số tài khoản ngân hàng | Mã hóa khi lưu (`encrypted` cast); API chỉ trả dạng che `•••• 6789` | Laravel Encryption |
| Giả mạo webhook thanh toán | So khớp `X-Webhook-Secret` bằng `hash_equals`; mã đối soát UNIQUE chống xử lý trùng; mặc định tắt | `WebhookThanhToanController` |
| Race condition khi đổi trạng thái hoặc trừ tiền | Transaction + `SELECT … FOR UPDATE`, khóa theo thứ tự cố định | Laravel DB |
| Trùng ca | Kiểm tra ở Service **và** ràng buộc `EXCLUDE` ở DB | PostgreSQL |
| Lộ dịch vụ dev ra mạng LAN | Cổng Docker chỉ bind `127.0.0.1` | Docker Compose |

---

## 10. Dịch vụ và tài nguyên bên ngoài

| Dịch vụ | Cách dùng |
|---|---|
| **VietQR** | Phụ huynh chuyển khoản tới tài khoản trung gian của nền tảng. Giao diện hiển thị ảnh QR **tĩnh** (`frontend/public/payment-qr.jpg`) kèm nội dung chuyển khoản (`COC 12`, `CL 12`, `TT 12`, `DK5 D2`). API có trả thêm `vietqr_url` dạng `img.vietqr.io` nhưng giao diện không dùng. Chưa tích hợp cổng thanh toán thật; tiền vào do FINANCE xác nhận thủ công hoặc qua webhook mô phỏng |
| **Google Maps** | Link tìm địa chỉ `https://www.google.com/maps/search/?api=1&query=...` trong hồ sơ gia đình của ca; không cần API key |
| **Google Fonts** | Font Be Vietnam Pro, tải qua `next/font/google` khi build |

---

## 11. Bảng tóm tắt phiên bản

| Nhóm | Công nghệ | Phiên bản |
|---|---|---|
| Frontend | Next.js | 16.4.6 |
| | React / React DOM | 19.3.0 |
| | TypeScript | 5.x |
| | Tailwind CSS (+ `@tailwindcss/turbopack`) | 4.3.3 |
| | lucide-react | 1.71 |
| | ESLint (+ `eslint-config-next`) | 9.x (16.4.6) |
| Backend | PHP | ≥ 8.3 (CI: 8.4) |
| | Laravel Framework | 13.17 |
| | Laravel Sanctum | 4.x |
| | Laravel Tinker | 3.x |
| Admin | Filament (Livewire) | 5.11 |
| Database | PostgreSQL (+ btree_gist) | 16 |
| Hạ tầng | Docker Compose, Mailpit | — |
| | Node.js | 22 LTS |
| | Composer | 2.x |
| Kiểm thử | PHPUnit | 12.5 |
| | Vitest (+ jsdom 26) | 5.1 |
| | Playwright | 1.56.1 |
| Chất lượng code | Laravel Pint | 1.27 |
| CI | GitHub Actions | `checkout@v4`, `setup-php@v2`, `setup-node@v4`, `cache@v4` |
