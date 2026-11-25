# 01 — TỔNG QUAN, KIẾN TRÚC & CÀI ĐẶT

## 1. Sản phẩm

**CareNest — Kết nối Phụ huynh & Người giữ trẻ.** Website kết nối phụ huynh với người giữ trẻ, gia sư và người hướng dẫn kỹ năng cho trẻ **0–12 tuổi**.

| Phân hệ | Người dùng | Việc chính |
|---|---|---|
| Phụ huynh (`/parent`) | `PHU_HUYNH` | Quản lý hồ sơ bé → tìm người giữ trẻ → chọn ca, đặt một lần hoặc lặp hàng tuần + thanh toán (cọc 30% hoặc toàn bộ, CareNest giữ tiền đến khi ca hoàn thành) → theo dõi nhật ký ca → xác nhận hoàn tất → đánh giá; nhắn tin |
| Người giữ trẻ / gia sư (`/caregiver`) | `NGUOI_GIU_TRE` | Hồ sơ + kỹ năng → KYC → bảng giá → khai báo thời gian làm việc / báo nghỉ → nhận/từ chối đơn → bắt đầu/kết thúc ca, ghi nhật ký → thu nhập, rút tiền |
| Quản trị (`/admin`, Filament) | `users` (SUPER_ADMIN, ADMIN, MODERATOR, FINANCE) | Dashboard, tài khoản, duyệt KYC, danh mục kỹ năng, tra cứu đơn, đối soát tiền vào / hoàn tiền / rút tiền, xử lý khiếu nại, đánh giá |

Phạm vi MVP và trạng thái từng chức năng: xem **07_PHAN_CONG.md §4**.

---

## 2. Stack công nghệ

| Tầng | Công nghệ | Ghi chú |
|---|---|---|
| Frontend | **Next.js 16** (App Router) · React 19 · TypeScript (strict) · Tailwind CSS v4 · lucide-react · Recharts | Không còn `@supabase/*` |
| Backend API | **Laravel 13** · PHP ≥ 8.3 · **Laravel Sanctum** (Bearer token) | Controller + FormRequest + Service + Policy, **không** viết logic trong `routes/api.php` như bản cũ |
| Admin | **Filament v5** (Livewire 4) | Guard `web`, bảng `users` |
| Database | **PostgreSQL 16 local** (Docker) | Laravel migrations + seeders |
| Lưu file | Laravel Filesystem: disk `public` + disk `private` (local) | URL ký có hạn cho file riêng tư |
| Email | Mailpit (local) qua SMTP | Xác nhận email, quên mật khẩu |
| Queue / Scheduler | `QUEUE_CONNECTION=database`, `php artisan schedule:work` | Gửi mail, tác vụ định kỳ |
| Kiểm thử | Pest/PHPUnit (backend, DB `carenest_test`), Vitest + Testing Library (FE), Playwright (E2E, tùy chọn) | |

> Lý do giữ Laravel + Next.js + Filament: nhóm đã quen, phân công 4 người dựa trên 3 khối này, và Filament cho admin nhanh. Chỉ thay phần phụ thuộc Supabase.

---

## 3. Kiến trúc

```
              Trình duyệt
     ┌────────────┴─────────────┐
     ▼                          ▼
 Next.js :3000             Filament Admin :8000/admin
  ├─ Server Components ──┐       (session cookie, bảng users)
  ├─ proxy.ts (chặn route theo cookie vai trò — Next 16 đổi tên từ middleware.ts)
  └─ /api/backend/[...path]  (proxy, gắn Bearer từ cookie httpOnly)
                         │
                         ▼
              Laravel API :8000/api
   auth:sanctum → app.role:<ROLE> → FormRequest → Controller → Service → Policy
                         │
          ┌──────────────┼──────────────────┐
          ▼              ▼                  ▼
   PostgreSQL :5432   storage/app/private   Mailpit :1025
   (25 bảng + hạ tầng) storage/app/public
```

Nguyên tắc:
1. **Trình duyệt không bao giờ truy cập DB hay file private trực tiếp.** Mọi thứ qua Laravel.
2. **Backend quyết định:** quyền, ownership, giá, mọi khoản tiền (cọc, phí hủy, phí nền tảng, giải ngân), lịch trùng, chuyển trạng thái.
3. Admin và người dùng ứng dụng là 2 hệ tài khoản, 2 guard, 2 bảng.
4. Mọi thao tác nhiều bước ghi DB nằm trong transaction; thao tác đổi trạng thái khóa dòng (`lockForUpdate`).

---

## 4. Xác thực (thay Supabase Auth)

### 4.1. Người dùng ứng dụng — Sanctum personal access token
1. `/auth/login` (Next) gửi form tới **route handler Next** `POST /api/session` (server-side).
2. Route handler gọi Laravel `POST /api/auth/login` → nhận `token` + `user`.
3. Route handler đặt cookie:
   - `carenest_token` = token — `httpOnly`, `sameSite=lax`, `secure` khi production, `maxAge` = 7 ngày.
   - `carenest_role` = `PHU_HUYNH|NGUOI_GIU_TRE` — không httpOnly (để UI đọc, **không** dùng cho bảo mật).
4. Trình duyệt gọi `/api/backend/<path>` → route handler proxy gắn `Authorization: Bearer <token>` và chuyển tiếp tới `LARAVEL_API_URL/api/<path>` (giữ method, query, body, multipart; trả nguyên status + JSON).
5. Server Components đọc cookie bằng `cookies()` và gọi Laravel trực tiếp.
6. Đăng xuất: `DELETE /api/session` → gọi Laravel `/auth/logout` → xóa 2 cookie.

Model `NguoiDung` dùng `HasApiTokens`, `Notifiable`, `MustVerifyEmail`; cột mật khẩu là `mat_khau` (override `getAuthPassword()`). Guard `sanctum` provider `nguoi_dung`.

### 4.2. Admin — Filament
Guard `web`, provider `users`. `User::canAccessPanel()`: `is_active = true` **và** `role ∈ {SUPER_ADMIN, ADMIN, MODERATOR, FINANCE}`. Tạo admin: seeder hoặc `php artisan make:filament-user` rồi chỉnh `role`.

---

## 5. Cấu trúc thư mục (repo mới)

```
carenest/
├── docker-compose.yml              # postgres + mailpit
├── README.md
├── docs/                           # bộ tài liệu này + API collection
├── backend/                        # Laravel
│   ├── app/
│   │   ├── Enums/                  # VaiTro, TrangThaiDon, TrangThaiKyc, LoaiNhatKy, ...
│   │   ├── Models/                 # NguoiDung, PhuHuynh, NguoiGiuTre, TreNho, DonDatLich, ...
│   │   ├── Http/
│   │   │   ├── Controllers/Api/    # AuthController, ChildController, CaregiverSearchController, BookingController, ...
│   │   │   ├── Requests/           # 1 FormRequest / endpoint ghi dữ liệu
│   │   │   ├── Resources/          # JsonResource: định dạng response, ẩn trường nhạy cảm
│   │   │   └── Middleware/EnsureAppRole.php
│   │   ├── Policies/               # BookingPolicy, ChildPolicy, ConversationPolicy, ...
│   │   ├── Services/               # BusinessTime, PhoneNumber, BookingAddress, WorkScheduleService,
│   │   │                           # BookingService, BookingStatusService, PricingService,
│   │   │                           # PaymentService, EscrowService, CancellationService, WalletService, DisputeService,
│   │   │                           # BookingExpiryService, KycService,
│   │   │                           # CaregiverRatingService, NotificationService, PrivateFileService
│   │   ├── Console/Commands/       # bookings:expire-unpaid, bookings:auto-complete, ratings:recalculate, ...
│   │   └── Filament/               # Resources, Widgets (xem 06_ADMIN)
│   ├── database/migrations, seeders, factories
│   ├── routes/api.php              # chỉ khai báo route → controller
│   └── tests/Feature, tests/Unit
└── frontend/                       # Next.js
    ├── app/
    │   ├── (public)/page.tsx       # trang chủ
    │   ├── auth/{login,register,forgot-password,reset-password}/
    │   ├── parent/…                # xem 05_THIET_KE_UI §6
    │   ├── caregiver/…             # xem 05_THIET_KE_UI §7
    │   └── api/{session,backend/[...path]}/route.ts
    ├── components/{ui,layout,booking,caregiver,parent}/
    ├── lib/{api.ts, format.ts, booking.ts, labels.ts, types.ts}
    └── proxy.ts                    # bảo vệ route (Next 16: middleware.ts đổi tên thành proxy.ts)
```

`lib/labels.ts` chứa **mọi** bảng nhãn tiếng Việt cho enum (trạng thái đơn, KYC, loại dịch vụ, đơn vị tính, mức độ, nhóm kỹ năng, loại nhật ký…) — một nguồn duy nhất, không lặp ở từng trang (bản cũ lặp nhiều nơi và lệch nhau).
`lib/types.ts` khai báo type khớp **04_API_CONTRACT.md**; không dùng `any`.

---

## 6. Biến môi trường

### `backend/.env.example`

```env
APP_NAME=CareNest
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=UTC
APP_BUSINESS_TIMEZONE=Asia/Ho_Chi_Minh
APP_LOCALE=vi
FRONTEND_URL=http://localhost:3000
TRUSTED_PROXIES=127.0.0.1,::1          # IP server Next (proxy /api/backend) — tin X-Forwarded-For để lấy IP người dùng thật
API_RATE_LIMIT_PER_MINUTE=120           # 04 §3; chỉ nâng khi chạy E2E

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=carenest
DB_USERNAME=carenest
DB_PASSWORD=carenest_dev

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=private

MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS="no-reply@carenest.local"
MAIL_FROM_NAME="CareNest"

SANCTUM_TOKEN_EXPIRATION_MINUTES=10080

# Nghiệp vụ
BOOKING_SERIES_MAX_WEEKS=12
BOOKING_MIN_MINUTES=60
# Tiền — ý nghĩa từng biến: 09_THANH_TOAN_ESCROW §9.3
BOOKING_DEPOSIT_PERCENT=30
BOOKING_DEPOSIT_DEADLINE_HOURS=24
BOOKING_BALANCE_DUE_HOURS=2
BOOKING_SERIES_PAYMENT_WEEKS=4
ESCROW_COMPLAINT_HOURS=24
CANCEL_FREE_HOURS=24
CANCEL_LATE_HOURS=4
CANCEL_FEE_LATE_PERCENT=15
CANCEL_FEE_VERY_LATE_PERCENT=30
PLATFORM_FEE_PERCENT=10
WITHDRAW_MIN_AMOUNT=10000
NO_SHOW_REPORT_AFTER_MINUTES=30

# Tài khoản trung gian nhận tiền của nền tảng. Phải khớp ảnh frontend/public/payment-qr.jpg
BOOKING_PAYMENT_BANK_NAME=Vietcombank
BOOKING_PAYMENT_BANK_BIN=970436
BOOKING_PAYMENT_ACCOUNT_NUMBER=9332897886
BOOKING_PAYMENT_ACCOUNT_NAME="HA TUAN PHONG"
# Để trống = tắt webhook, tiền vào được admin xác nhận thủ công. Chỉ đặt khóa khi chạy E2E.
PAYMENT_WEBHOOK_SECRET=
```

### `frontend/.env.example`

```env
LARAVEL_API_URL=http://127.0.0.1:8000          # chỉ dùng phía server (proxy, Server Components)
NEXT_PUBLIC_APP_URL=http://localhost:3000
NEXT_PUBLIC_SUPPORT_HOTLINE=1900 1234
```

Không còn `NEXT_PUBLIC_SUPABASE_*`. Không commit `.env`, `.env.local`.

---

## 7. Cài đặt & chạy local

Yêu cầu: Docker, PHP ≥ 8.3 (ext `pdo_pgsql`, `pgsql`, `intl`, `mbstring`, `fileinfo`, `zip`, `gd`), Composer 2, Node.js 22 LTS.

```bash
# 0. Hạ tầng
docker compose up -d                       # PostgreSQL :5432, Mailpit :8025

# 1. Backend
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed           # tạo 25 bảng + dữ liệu demo
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

# 2. Tiến trình nền (2 terminal riêng, trong backend/)
php artisan queue:work
php artisan schedule:work

# 3. Frontend
cd frontend
npm install
cp .env.example .env.local
npm run dev                                # http://localhost:3000
```

Kiểm tra:
- `http://127.0.0.1:8000/api/health` → `{"status":"ok","database":"connected"}`
- Admin: `http://127.0.0.1:8000/admin` (tài khoản seed trong 02_DATABASE §7)
- Email: `http://localhost:8025`

Lệnh kiểm tra trước khi mở PR:

```bash
cd backend && ./vendor/bin/pint --test && php artisan test
cd frontend && npm run lint && npm run typecheck && npm run build && npm test
```

---

## 8. Quy ước code

### Backend
- `routes/api.php` chỉ map route → controller, nhóm theo middleware `auth:sanctum` + `app.role:...`.
- Validation trong `FormRequest` (thông báo tiếng Việt qua `lang/vi/validation.php`).
- Logic nghiệp vụ trong `Services/`; controller mỏng.
- Ownership: Policy hoặc scope truy vấn theo user hiện tại; không tìm thấy hoặc không phải của mình → **404**.
- Response qua `JsonResource`; không trả model thô (tránh lộ cột nhạy cảm).
- Enum PHP backed string cho mọi cột enum.
- Không log token, mật khẩu, nội dung file KYC, dữ liệu y tế của trẻ.

### Frontend
- Server Component mặc định; `"use client"` chỉ cho phần tương tác.
- Gọi API **chỉ** qua `lib/api.ts`. Mọi mutation xử lý loading / lỗi / thành công và làm mới dữ liệu.
- Không hard-code dữ liệu nghiệp vụ (tỉnh, giá, trạng thái). Không để dữ liệu mock trong bản demo.
- Text hiển thị tiếng Việt; không để lộ chữ kỹ thuật ("Database", mã enum thô).

### Git
- `main` ổn định, `develop` tích hợp, nhánh `feature/<phạm-vi>-<tên>` / `bugfix/...`. Không push thẳng `main`.
- Commit: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`.
- PR vào `develop`: mô tả, cách test, ảnh UI, ảnh hưởng API/schema/migration. Trưởng nhóm review rồi mới merge.
- Không commit `vendor/`, `node_modules/`, `.next/`, `storage/app/private/*`, log, `.env*`.
