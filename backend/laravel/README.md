# Backend Laravel

Laravel 13 API and Filament admin panel for the parent/caregiver platform.

## Setup

### Demo quản trị cục bộ

On a fresh local checkout, set up a disposable SQLite demo without Supabase:

1. Run `composer install`, copy `.env.example` to `.env`, and run `php artisan key:generate`.
2. Run `php artisan demo:setup-admin`. This command is limited to `APP_ENV=local` with SQLite, refuses to overwrite existing demo tables, creates sample users/skills/KYC/bookings, and prints a randomly generated temporary admin password.
3. Run `php artisan serve --host=127.0.0.1 --port=8000`, then sign in at `http://127.0.0.1:8000/admin` with the credentials printed by the command.

The local demo uses synthetic information and a clearly marked placeholder document; it does not connect to or alter a Supabase project. Do not use the generated demo password in another environment.

### Cài đặt với Supabase

1. Run `composer install`, copy `.env.example` to `.env`, set `APP_KEY` with `php artisan key:generate`, and configure the Supabase PostgreSQL connection (`DB_CONNECTION=pgsql` and the project's database credentials).
2. Configure Supabase Auth with `SUPABASE_URL` and `SUPABASE_PUBLISHABLE_KEY`.
3. Run `../../database/schema_v2_final.sql` and then `../../database/rls_policies.sql` from the repository root in a fresh Supabase development project. These SQL files are not Laravel migrations; do not run them against a production database without reviewing it.
4. Configure the private Supabase Storage S3 endpoint, credentials, and bucket in the `SUPABASE_STORAGE_*` variables. KYC documents are opened using a 60-second signed URL.
5. Create the first admin with `php artisan make:filament-user`; assign its `role` as `SUPER_ADMIN` (or `ADMIN`) and `is_active` as `true`. Sign in at `/admin`.

The application database must contain the 22 tables from `../../database/schema_v2_final.sql` before the admin dashboard or business API endpoints can run. Laravel `users` is the separate Filament admin account table; app users authenticate through Supabase Auth. PHP's `intl` extension is also required by Filament.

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
