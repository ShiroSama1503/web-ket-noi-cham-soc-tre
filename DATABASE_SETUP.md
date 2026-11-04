# Hướng dẫn kết nối Database

Tài liệu này hướng dẫn cấu hình dự án với PostgreSQL trên Supabase sau khi clone repository.

## 1. Chuẩn bị

Cần cài:

- PHP 8.3 trở lên
- Composer
- Node.js và npm
- PostgreSQL PHP extensions: `pdo_pgsql` và `pgsql`
- Một project Supabase

Không commit các file `.env`, mật khẩu database, Supabase service role key hoặc access key lên GitHub.

## 2. Lấy thông tin kết nối Supabase

Trong Supabase Dashboard:

1. Mở project.
2. Bấm **Connect** ở thanh phía trên.
3. Chọn **Connection string**.
4. Chọn **Transaction pooler** khi chạy Laravel trên máy local.
5. Ghi lại các thông tin:
   - Host
   - Port, thường là `6543`
   - Database, thường là `postgres`
   - User
   - Database password

Không dùng **anon key** hoặc **service role key** làm `DB_PASSWORD`.

## 3. Cấu hình Laravel

Mở terminal tại thư mục backend:

```bash
cd backend/laravel
composer install
cp .env.example .env
php artisan key:generate
```

Trên Windows PowerShell, có thể dùng:

```powershell
Copy-Item .env.example .env
```

Mở `backend/laravel/.env` và điền thông tin Supabase:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=aws-0-REGION-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=YOUR_DATABASE_PASSWORD
DB_SSLMODE=require

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

FILESYSTEM_DISK=local
```

Thay các giá trị mẫu bằng thông tin thật của project. Không đưa file `.env` vào commit.

## 4. Kiểm tra kết nối

Chạy tại `backend/laravel`:

```bash
php artisan config:clear
php artisan db:show --database=pgsql
```

Nếu kết nối đúng, Laravel sẽ hiển thị thông tin PostgreSQL và danh sách bảng.

Nếu gặp lỗi `could not find driver`, hãy bật các extension PHP sau trong `php.ini`:

```ini
extension=pdo_pgsql
extension=pgsql
```

Sau đó mở terminal mới và kiểm tra:

```bash
php -m | grep -E "pdo_pgsql|pgsql"
```

Trên Windows PowerShell:

```powershell
php -m | Select-String "pdo_pgsql|pgsql"
```

## 5. Tạo schema và RLS

Schema nghiệp vụ nằm tại:

- `database/schema_v2_final.sql`
- `database/rls_policies.sql`

Chạy hai file này trong **Supabase SQL Editor**, theo đúng thứ tự:

1. `schema_v2_final.sql`
2. `rls_policies.sql`

Hoặc dùng Laravel Tinker sau khi đã cấu hình kết nối:

```bash
php artisan tinker
```

Sau đó chạy:

```php
DB::unprepared(file_get_contents('../../database/schema_v2_final.sql'));
DB::unprepared(file_get_contents('../../database/rls_policies.sql'));
```

### Migration bổ sung (`database/migrations/`)

Các thay đổi schema sau bản V2 được tách thành file riêng, đặt tên theo ngày. Chạy **theo thứ tự tên file** trên database đã có schema V2 (dự án mới tạo từ `schema_v2_final.sql` đã bao gồm sẵn, không cần chạy lại):

| File | Nội dung |
|---|---|
| `2026_11_05_add_dia_chi_cham_soc_to_don_dat_lich.sql` | Thêm `don_dat_lich.dia_chi_cham_soc` (địa chỉ chăm sóc chụp lại theo từng đơn) và điền dữ liệu cho đơn cũ |

Mỗi file chạy lại nhiều lần vẫn an toàn và có hướng dẫn hoàn tác ở cuối. Sau khi chạy, xuất lại `docs/DATABASE_SCHEMA.md` để tài liệu khớp với database.

Không chạy lại các file trên trong môi trường production nếu chưa kiểm tra thay đổi. Schema sử dụng `CREATE TABLE IF NOT EXISTS`, nhưng một số index, constraint, policy hoặc function có thể cần được rà soát khi triển khai lại.

## 6. Cấu hình Supabase Storage

KYC và file riêng tư cần dùng bucket private. Điền các biến sau trong `.env` nếu sử dụng Storage:

```env
FILESYSTEM_DISK=supabase
SUPABASE_STORAGE_ENDPOINT=https://PROJECT_REF.storage.supabase.co/storage/v1/s3
SUPABASE_STORAGE_ACCESS_KEY_ID=YOUR_STORAGE_ACCESS_KEY
SUPABASE_STORAGE_SECRET_ACCESS_KEY=YOUR_STORAGE_SECRET_KEY
SUPABASE_STORAGE_REGION=us-east-1
SUPABASE_STORAGE_BUCKET=YOUR_PRIVATE_BUCKET
```

Không dùng public bucket cho tài liệu KYC. Admin mở tài liệu thông qua signed URL có thời hạn ngắn.

## 7. Tạo tài khoản Admin

Sau khi schema đã có bảng `users`, chạy:

```bash
php artisan make:filament-user
```

Sau đó cập nhật tài khoản trong database:

- `role`: `SUPER_ADMIN` hoặc `ADMIN`
- `is_active`: `true`

Khởi động Laravel:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Mở Admin Dashboard tại:

```text
http://127.0.0.1:8000/admin
```

Các màn hình Admin chính:

- `/admin/application-users`: quản lý phụ huynh và người giữ trẻ
- `/admin/kyc-documents`: kiểm duyệt KYC và cấp Verified Badge
- `/admin/skill-categories`: quản lý danh mục kỹ năng
- `/admin/users`: quản lý tài khoản quản trị

## 8. Cấu hình frontend

Frontend sử dụng API Laravel để lấy danh mục kỹ năng. Tạo file `frontend/.env.local`:

```env
NEXT_PUBLIC_SUPABASE_URL=https://your-project-ref.supabase.co
NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY=your-supabase-publishable-key
NEXT_PUBLIC_LARAVEL_API_URL=http://127.0.0.1:8000
```

Cài dependency và chạy:

```bash
cd frontend
npm install
npm run dev
```

Frontend mặc định chạy tại `http://localhost:3000`.

## 9. Đăng ký, đăng nhập và đăng xuất

Mở `http://localhost:3000/auth` để:

- Đăng ký tài khoản với vai trò `PHU_HUYNH` hoặc `NGUOI_GIU_TRE`.
- Đăng nhập bằng email và mật khẩu Supabase Auth.
- Đăng xuất bằng nút **Đăng xuất** trên thanh điều hướng.

Sau khi đăng ký, frontend gọi `POST /api/auth/profile` để tạo hồ sơ ứng dụng tương ứng trong Laravel. Vì vậy, người dùng phải xác nhận email trong Supabase trước khi đăng nhập nếu project đang bật email confirmation.

Backend không tin vai trò gửi từ frontend cho các request đã có hồ sơ. Vai trò được lưu trong `nguoi_dung.vai_tro` và được kiểm tra bằng middleware trước khi cho phép truy cập:

- `PHU_HUYNH`: `/api/parent/profile`
- `NGUOI_GIU_TRE`: `/api/caregiver/profile`, `/api/caregiver/kyc`

Tất cả endpoint riêng tư đều yêu cầu:

```http
Authorization: Bearer <supabase-access-token>
```

## 10. Kiểm tra trước khi push

Trước khi commit, kiểm tra file môi trường không bị staged:

```bash
git status
git diff --cached --name-only
```

Nếu thấy `.env`, hãy bỏ file đó khỏi staging và không push lên GitHub.

Các file an toàn để commit:

- `.env.example`
- `database/schema_v2_final.sql`
- `database/rls_policies.sql`
- `DATABASE_SETUP.md`
