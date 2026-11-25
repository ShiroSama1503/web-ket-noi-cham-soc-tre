# CareNest — Nền tảng kết nối Phụ huynh với Người giữ trẻ & Gia sư

Phụ huynh tìm người giữ trẻ / gia sư đã xác minh KYC, xem và so sánh **thời gian làm việc**, đặt lịch một lần hoặc **định kỳ hàng tuần**, thanh toán qua **CareNest giữ tiền trung gian (escrow)**, theo dõi **nhật ký ca**, trò chuyện và đánh giá. Quản trị viên duyệt KYC, xử lý tiền và khiếu nại trên Filament.

| Phần | Công nghệ | Thư mục |
|---|---|---|
| Backend API + Admin | Laravel 13, Sanctum, Filament v5, PostgreSQL 16 | [`backend/`](backend/) |
| Frontend | Next.js 16, React 19, Tailwind 4 | [`frontend/`](frontend/) |
| Hạ tầng local | Docker: PostgreSQL + Mailpit | [`docker-compose.yml`](docker-compose.yml) |
| Tài liệu (nguồn sự thật) | | [`docs/rebuild/`](docs/rebuild/README.md) |
| Ảnh màn hình & mô tả chức năng | | [`docs/bao-cao/`](docs/bao-cao/README.md) |

## Cài đặt phần mềm (làm 1 lần)

| Phần mềm | Phiên bản | Cài trên Windows | Kiểm tra |
|---|---|---|---|
| Git | bất kỳ | <https://git-scm.com/download/win> (kèm Git Bash) | `git --version` |
| Docker Desktop | mới nhất, bật WSL 2 | <https://www.docker.com/products/docker-desktop/> — cài xong mở app, chờ "Engine running" | `docker version` (phải có cả phần **Server**) |
| PHP | ≥ 8.3 | <https://windows.php.net/download/> bản **VS17 x64 Thread Safe** (zip) → giải nén `C:\php` → thêm `C:\php` vào biến môi trường `Path` | `php -v` |
| Composer | 2.x | <https://getcomposer.org/Composer-Setup.exe> (tự tìm `C:\php\php.exe`) | `composer -V` |
| Node.js | ≥ 22.12 (hoặc 24 LTS) | <https://nodejs.org/> bản LTS | `node -v` |

PostgreSQL và Mailpit **không cần cài** — chạy bằng Docker (`docker compose up -d`).

**Bật extension PHP:** trong `C:\php`, đổi tên `php.ini-development` thành `php.ini`, mở ra và bỏ dấu `;` đầu các dòng:

```ini
extension_dir = "ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_pgsql
extension=pgsql
extension=zip
```

Mở terminal mới rồi kiểm tra: `php -m` phải liệt kê đủ các extension trên.

## Chạy dự án

```bash
# 1. Hạ tầng — PostgreSQL :5432 (tự tạo DB carenest + carenest_test, bật btree_gist), Mailpit :8025
docker compose up -d

# 2. Backend
cd backend
composer install
cp .env.example .env            # Windows PowerShell: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed   # schema + dữ liệu demo (mọi trạng thái đơn, ví, khiếu nại, đánh giá)
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

# 3. Tiến trình nền (2 terminal riêng, trong backend/)
php artisan queue:work       # email xác nhận / đặt lại mật khẩu, thông báo chuông admin
php artisan schedule:work    # tự hủy đơn quá hạn, tự hoàn tất & giải ngân, nhắc thanh toán, đối soát...

# 4. Frontend (Node.js ≥ 22.12)
cd frontend
npm install
cp .env.example .env.local      # Windows PowerShell: copy .env.example .env.local
npm run dev                     # http://localhost:3000
```

Kiểm tra:
- API: <http://127.0.0.1:8000/api/health> → `{"status":"ok","database":"connected"}`
- Admin: <http://127.0.0.1:8000/admin> — `superadmin@carenest.local` / `Password@12345`
- Email (Mailpit): <http://localhost:8025>
- Web: <http://localhost:3000> — trình duyệt chỉ gọi `/api/backend/*` (proxy Next gắn token từ cookie httpOnly), không gọi thẳng Laravel
- Tài khoản demo: xem bảng dưới

### Tài khoản demo (sau `migrate:fresh --seed`)

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Phụ huynh | `parent1@demo.local`, `parent2@demo.local` | `Demo@123456` |
| Người giữ trẻ (đã xác minh) | `caregiver1@demo.local` (bảo mẫu), `caregiver2@demo.local` (gia sư) | `Demo@123456` |
| Người giữ trẻ chờ duyệt KYC / chưa nộp | `caregiver3@demo.local`, `caregiver4@demo.local` | `Demo@123456` |
| Admin (Filament `/admin`) | `superadmin@`, `admin@`, `moderator@`, `finance@carenest.local` | `Password@12345` |

Dữ liệu demo có sẵn mọi trạng thái đơn, 1 lịch định kỳ 8 buổi, 1 khiếu nại, ví, đánh giá. 

**Xác nhận thanh toán (thủ công):** web hiện mã QR cố định của tài khoản trung gian. Sau khi đối chiếu sao kê, SUPER_ADMIN hoặc FINANCE vào `/admin` → Giao dịch → **Xác nhận đã nhận tiền** (mã đối soát, số tiền thực nhận, ghi chú). Cần xác nhận trước hạn thanh toán, nếu không đơn có thể bị tự hủy. Webhook tắt khi `PAYMENT_WEBHOOK_SECRET` để trống; nếu `.env` cũ của bạn có khóa này thì xóa giá trị đi. Chỉ đặt khóa khi chạy E2E (08 §4).

## Kiểm thử

```bash
cd backend
./vendor/bin/pint --test     # định dạng code
php artisan test             # chạy trên DB thật carenest_test (không dùng SQLite)

cd frontend
npm run lint && npm run typecheck && npm test && npm run build
npm run test:e2e             # Playwright — cần backend seed sạch, xem docs/rebuild/08_KIEM_THU.md §4
```

Ảnh màn hình & mô tả chức năng cho báo cáo: [docs/bao-cao/](docs/bao-cao/README.md).

CI GitHub Actions ([`.github/workflows/backend.yml`](.github/workflows/backend.yml)) chạy cả hai trên mỗi push / PR.

## Lỗi hay gặp khi cài trên Windows

| Hiện tượng | Cách xử lý |
|---|---|
| `failed to connect to the docker API at npipe:////./pipe/dockerDesktopLinuxEngine` | Mở **Docker Desktop**, chờ "Engine running". Lỗi WSL: PowerShell (Admin) `wsl --update`, `wsl --shutdown` rồi mở lại Docker Desktop |
| Cổng 5432 đã bị dùng | Tắt PostgreSQL cài sẵn trên Windows (`services.msc`) hoặc đổi cổng compose thành `"5433:5432"` và `DB_PORT=5433` |
| `grep` không tồn tại trong PowerShell | Dùng `Select-String` (VD `docker compose logs postgres \| Select-String "initdb"`) hoặc Git Bash |
| `composer require "pkg:^5.0"` thành yêu cầu đúng bản `5.0` | Trên Windows dấu `^` bị cmd nuốt — dùng `~5.0` hoặc không ghi phiên bản |
| `could not find driver` | Bật `extension=pdo_pgsql` và `extension=pgsql` trong `php.ini` (`php --ini` để biết file), mở terminal mới |
| Admin không thấy thông báo ở chuông | Chưa chạy `php artisan queue:work` |
| Trang `/admin` mất giao diện (chữ trần, nút trống) sau khi pull | File CSS/JS của Filament không có trên git — trong `backend/` chạy `composer install`, `php artisan filament:assets`, `php artisan optimize:clear`, rồi Ctrl + F5 |
| Admin hiện tiếng Anh ("Email address", "Remember me") | Trong `backend/.env` đặt `APP_LOCALE=vi`, rồi `php artisan optimize:clear` |
| Mất kết nối VS Code Remote khi chạy việc dài | Thêm `ServerAliveInterval 15` vào `~/.ssh/config`; chạy việc dài trong `tmux` |

## Quy trình làm việc

Đọc [docs/rebuild/README.md](docs/rebuild/README.md) trước (thứ tự đọc, ký hiệu). Phân công & Git: [07_PHAN_CONG.md](docs/rebuild/07_PHAN_CONG.md). Đổi schema / API / UI lớn → cập nhật tài liệu tương ứng **trong cùng PR**. Không commit `.env*`, `vendor/`, `node_modules/`, `storage/app/private/*`.
