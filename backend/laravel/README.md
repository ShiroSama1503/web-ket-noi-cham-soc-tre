# Backend Laravel

Laravel 13 API and Filament admin panel for the parent/caregiver platform.

## Setup

PHP 8.3+ must have the `intl`, `mbstring`, and `pdo_pgsql` extensions enabled
when the application is configured to use Supabase PostgreSQL. Verify the
active CLI runtime before starting Laravel:

```bash
php -m | grep -E "^(intl|mbstring|pdo_pgsql)$"
```

On Windows, enable the matching extensions in the `php.ini` used by
`php --ini`, then restart the Laravel server. The application health endpoint
returns HTTP 503 while the database driver or connection is unavailable.

### Cài đặt với Supabase

1. Run `composer install`, copy `.env.example` to `.env`, set `APP_KEY` with `php artisan key:generate`, and configure the Supabase PostgreSQL connection (`DB_CONNECTION=pgsql` and the project's database credentials).
2. Configure Supabase Auth with `SUPABASE_URL` and `SUPABASE_PUBLISHABLE_KEY`.
3. Run `../../database/schema_v2_final.sql` and then `../../database/rls_policies.sql` from the repository root in a fresh Supabase development project. These SQL files are not Laravel migrations; do not run them against a production database without reviewing it.
4. For production, set `FILESYSTEM_DISK=supabase` and configure the private Supabase Storage S3 endpoint, credentials, and bucket in the `SUPABASE_STORAGE_*` variables. For local development, `FILESYSTEM_DISK=local` is supported. KYC documents are always uploaded and opened through the same configured disk using a 60-second signed URL.
5. Create the first admin with `php artisan make:filament-user`; assign its `role` as `SUPER_ADMIN` (or `ADMIN`) and `is_active` as `true`. Sign in at `/admin`.

The application database must contain the 22 tables from `../../database/schema_v2_final.sql` before the admin dashboard or business API endpoints can run. Laravel `users` is the separate Filament admin account table; app users authenticate through Supabase Auth. PHP's `intl` extension is also required by Filament.

The authenticated business API includes caregiver KYC upload (`POST /api/caregiver/kyc`), weekly availability (`GET|PUT /api/caregiver/availability`), caregiver booking decisions (`PATCH /api/bookings/{id}/status`), and parent booking creation (`POST /api/bookings`). Configure `BOOKING_PAYMENT_BANK_NAME`, `BOOKING_PAYMENT_ACCOUNT_NUMBER`, and `BOOKING_PAYMENT_ACCOUNT_NAME` before showing bank-transfer instructions. Created deposit ledger entries remain `PENDING` until a trusted reconciliation/webhook process marks them successful.

## Quyền truy cập

Filament sử dụng các vai trò `SUPER_ADMIN`, `ADMIN`, `MODERATOR` và `FINANCE`.

- `SUPER_ADMIN`: toàn quyền quản trị.
- `ADMIN`: quản lý Admin (không sửa hoặc hạ quyền Super Admin), người dùng, KYC và danh mục kỹ năng.
- `MODERATOR`: xem người dùng và kiểm duyệt KYC; chỉ xem danh mục kỹ năng, không sửa trạng thái tài khoản.
- `FINANCE`: chỉ xem Dashboard và số liệu tài chính.

Tài khoản ứng dụng Supabase được phân biệt bằng `vai_tro` trong `nguoi_dung`:

- `PHU_HUYNH`: chỉ được gọi các endpoint hồ sơ phụ huynh và danh sách trẻ của chính mình.
- `NGUOI_GIU_TRE`: chỉ được gọi các endpoint hồ sơ, kỹ năng và KYC của chính mình.

Các endpoint ứng dụng yêu cầu Bearer token Supabase và tài khoản phải có `trang_thai=ACTIVE`. Middleware kiểm tra quyền ở backend; ẩn nút trên frontend không được xem là cơ chế bảo mật.
