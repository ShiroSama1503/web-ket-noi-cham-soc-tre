# CareNest — Kết nối Phụ huynh & Người giữ trẻ

Website kết nối phụ huynh với người giữ trẻ, gia sư và người hướng dẫn kỹ năng cho trẻ từ 0–12 tuổi.

- **Frontend:** Next.js 16 · React 19 · TypeScript · Tailwind CSS v4
- **Backend API & Admin:** Laravel 13 · Filament v5
- **Database & Auth:** PostgreSQL trên Supabase · Supabase Auth · Supabase Storage

Repository: <https://github.com/jovee112/web-ket-noi-cham-soc-tre> — nhánh tích hợp `develop`, nhánh ổn định `main`.

---

## Mục lục

1. [Kiến trúc](#1-kiến-trúc)
2. [Cấu trúc thư mục](#2-cấu-trúc-thư-mục)
3. [Cài đặt & chạy local](#3-cài-đặt--chạy-local)
4. [Chức năng & trạng thái](#4-chức-năng--trạng-thái)
5. [API](#5-api)
6. [Quy ước làm việc](#6-quy-ước-làm-việc)
7. [Tài liệu liên quan](#7-tài-liệu-liên-quan)

---

## 1. Kiến trúc

```
 Trình duyệt
   │                         │
   ▼                         ▼
 Next.js (localhost:3000)   Filament Admin (localhost:8000/admin)
   │  ├─ Supabase Auth (đăng nhập, lấy JWT)
   │  └─ REST API + Bearer JWT ──► Laravel API (localhost:8000/api)
   │                                 │  ValidateSupabaseToken → EnsureApplicationRole
   ▼                                 ▼
          Supabase: PostgreSQL (22 bảng nghiệp vụ, RLS) + Storage
```

- **Hai hệ tài khoản tách biệt:**
  - Người dùng ứng dụng (phụ huynh `PHU_HUYNH`, người giữ trẻ `NGUOI_GIU_TRE`) đăng nhập bằng Supabase Auth; bảng `nguoi_dung.auth_id` liên kết với `auth.users.id`.
  - Quản trị viên dùng bảng `users` của Laravel và đăng nhập qua Filament.
- **Backend xác thực mọi request** bằng JWT Supabase, sau đó kiểm tra vai trò qua middleware `application.role:...`.
- **Schema được tạo thủ công** từ [database/schema_v2_final.sql](database/schema_v2_final.sql); dự án **không dùng Laravel migrations**.

## 2. Cấu trúc thư mục

```
web-ket-noi-cham-soc-tre/
├── frontend/                  # Next.js App Router
│   ├── app/
│   │   ├── auth/              # login, register, forgot-password, confirm
│   │   ├── parent/            # Phân hệ Phụ huynh
│   │   └── caregiver/         # Phân hệ Người giữ trẻ
│   ├── components/            # Navbar, Footer
│   └── lib/                   # api.ts (API client), auth-role.ts, supabase client
├── backend/laravel/
│   ├── app/
│   │   ├── Filament/          # Resources: Users, ApplicationUsers, KycDocuments, SkillCategories; Widgets
│   │   ├── Http/Middleware/   # ValidateSupabaseToken, EnsureApplicationRole
│   │   ├── Models/            # User, ApplicationUser, CaregiverProfile, KycDocument, SkillCategory
│   │   └── Services/          # KycReviewService
│   └── routes/api.php         # Toàn bộ REST API
├── database/
│   ├── schema_v2_final.sql    # DDL 22 bảng
│   ├── schema_v2_final.dbml   # ERD (dbdiagram.io)
│   ├── rls_policies.sql       # Row Level Security
│   └── migrations/            # Thay đổi schema sau V2 (chạy theo thứ tự tên file)
└── docs/                      # Thiết kế CSDL, phân công
```

## 3. Cài đặt & chạy local

### Yêu cầu

| Công cụ | Phiên bản |
|---|---|
| Node.js | ≥ 20 (khuyên dùng 22 LTS) |
| PHP | ≥ 8.3, bật extension `pdo_pgsql`, `pgsql`, `intl`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip` |
| Composer | ≥ 2 |
| Supabase | Một project đã chạy `schema_v2_final.sql`, `rls_policies.sql` và các file trong `database/migrations/` |

### Bước 1 — Clone

```bash
git clone https://github.com/jovee112/web-ket-noi-cham-soc-tre.git
cd web-ket-noi-cham-soc-tre
git checkout develop
```

### Bước 2 — Backend (Laravel)


Kiểm tra kết nối, tạo tài khoản admin và chạy server:

```bash
php artisan config:clear
php artisan db:show --database=pgsql
php artisan make:filament-user
php artisan serve --host=127.0.0.1 --port=8000
```

Mở <http://127.0.0.1:8000/api/health>, kết quả mong đợi: `{"status":"ok","database":"connected"}`.

> ⚠️ **Không chạy `php artisan migrate`** trên database Supabase đang dùng chung.

**Tác vụ định kỳ (scheduler)** — mở thêm một terminal trong `backend/laravel` và chạy:

```bash
php artisan schedule:work
```

| Lệnh | Chu kỳ | Việc làm |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | Tự hủy đơn PENDING/ACCEPTED quá hạn chuyển cọc (`han_thanh_toan_coc`) mà chưa có giao dịch cọc thành công, giải phóng khung giờ |
| `ratings:recalculate` | 1 giờ | Đồng bộ `diem_danh_gia_tb` và `so_luot_danh_gia` của người giữ trẻ từ bảng `danh_gia_phan_hoi` |

Có thể chạy tay một lần, ví dụ `php artisan bookings:expire-unpaid`. Trên server, thêm cron `* * * * * php artisan schedule:run`.

Chi tiết từng bước (lấy connection string, cấu hình Storage, RLS): xem [DATABASE_SETUP.md](DATABASE_SETUP.md).

### Bước 3 — Frontend (Next.js)

```bash
cd frontend
npm install
```

```bash
npm run dev     # http://localhost:3000
```

### Kiểm tra

```bash
# Frontend
cd frontend && npm run lint && npm run build

# Backend
cd backend/laravel && php artisan route:list --path=api && php artisan test
```

## 4. Chức năng & trạng thái

Ký hiệu: ✅ đã nối API thật · 🟡 có giao diện, chưa nối backend

### Phụ huynh (`/parent`)

| Chức năng | Đường dẫn | Trạng thái |
|---|---|---|
| Hồ sơ trẻ (nhóm máu, bệnh nền, dị ứng, thói quen) | `/parent/children` | ✅ |
| Tìm người giữ trẻ theo kỹ năng, từ khóa | `/parent/search` | ✅ |
| Chi tiết người giữ trẻ (kỹ năng, bảng giá, lịch rảnh) | `/parent/caregiver/[id]` | ✅ |
| Đặt lịch: chọn bé, gói dịch vụ, khung giờ theo lịch rảnh, địa chỉ chăm sóc riêng cho ca; tính tiền và cọc 30% | `/parent/booking?caregiverId=` | ✅ |
| Đơn của tôi: trạng thái đơn, thông tin chuyển khoản cọc, hủy đơn | `/parent/bookings` | ✅ |
| Theo dõi nhật ký ca làm | `/parent/daily-log` | ✅ |
| Hồ sơ cá nhân | `/parent/profile` | ✅ |
| Chat 1-1 | `/parent/chat` | 🟡 |
| Đánh giá sau ca làm | `/parent/reviews` | 🟡 |

### Người giữ trẻ (`/caregiver`)

| Chức năng | Đường dẫn | Trạng thái |
|---|---|---|
| Nộp KYC (CCCD, chứng chỉ) | `/caregiver/kyc` | ✅ |
| Lịch rảnh theo tuần (Sáng / Chiều / Tối) | `/caregiver/calendar` | ✅ |
| Quản lý đơn đặt lịch, chấp nhận / từ chối | `/caregiver/bookings` | ✅ |
| Hồ sơ gia đình của ca làm (cảnh báo dị ứng, Google Maps) | `/caregiver/bookings/[id]/family-profile` | ✅ |
| Ghi nhật ký ca làm | `/caregiver/daily-log` | ✅ |
| Hồ sơ cá nhân | `/caregiver/profile` | ✅ |
| Yêu cầu mới | `/caregiver/requests` | 🟡 |
| Bảng giá dịch vụ | `/caregiver/services` | ✅ |
| Thu nhập & tài khoản ngân hàng | `/caregiver/income`, `/caregiver/earnings` | ✅ |
| Lịch nghỉ đột xuất | `/caregiver/blocked-times` | ✅ |

### Quản trị viên (`/admin` — Filament)

| Chức năng | Trạng thái |
|---|---|
| Dashboard thống kê | ✅ |
| Duyệt / từ chối hồ sơ KYC | ✅ |
| Danh mục kỹ năng | ✅ |
| Tài khoản admin & người dùng ứng dụng | ✅ |

## 5. API

Base URL: `http://127.0.0.1:8000/api`. Các endpoint có vai trò yêu cầu header `Authorization: Bearer <Supabase access token>`.

| Method | Endpoint | Vai trò |
|---|---|---|
| GET | `/health` | công khai |
| GET | `/skills/categories` | công khai |
| GET | `/locations/provinces`, `/locations/wards?province_id=` | công khai |
| GET | `/caregivers`, `/caregivers/{id}` | công khai |
| GET · POST | `/children` | Phụ huynh |
| PUT · DELETE | `/children/{id}` | Phụ huynh |
| GET | `/bookings` | Phụ huynh, Người giữ trẻ |
| POST | `/bookings` | Phụ huynh |
| PATCH | `/bookings/{id}/status` | Người giữ trẻ |
| PATCH | `/bookings/{id}/cancel` | Phụ huynh |
| GET | `/bookings/{id}/family-profile` | Người giữ trẻ |
| GET | `/daily-logs` | Phụ huynh, Người giữ trẻ |
| POST | `/daily-logs` | Người giữ trẻ |
| GET | `/auth/me` | đã đăng nhập |
| GET · POST · PATCH | `/auth/profile` | đã đăng nhập |
| GET | `/parent/profile` | Phụ huynh |
| GET | `/caregiver/profile` | Người giữ trẻ |
| POST | `/caregiver/skills` | Người giữ trẻ |
| PUT | `/caregiver/skills/{skill}` | Người giữ trẻ |
| GET · POST · PUT | `/caregiver/services`, `/caregiver/services/{service}` | Người giữ trẻ |
| GET | `/caregiver/income` | Người giữ trẻ |
| GET | `/caregiver/earnings` | Người giữ trẻ |
| POST | `/caregiver/earnings/withdraw` | Người giữ trẻ |
| PATCH | `/caregiver/bank-account` | Người giữ trẻ |
| GET · POST · DELETE | `/caregiver/blocked-times`, `/caregiver/blocked-times/{blockedTime}` | Người giữ trẻ |
| GET · PUT | `/caregiver/availability` | Người giữ trẻ |
| GET · POST | `/caregiver/kyc` | Người giữ trẻ |

Danh sách chính xác luôn lấy bằng `php artisan route:list --path=api`.

## 6. Quy ước làm việc

- Không commit thẳng lên `main`. Mỗi tính năng làm trên nhánh `feature/...` và mở Pull Request vào `develop`.
- Không commit `.env`, `.env.local`, mật khẩu database, `service_role` key hay access token.
- Không dùng `service_role` key ở frontend.
- Mọi thay đổi trong 22 bảng nghiệp vụ phải được trưởng nhóm duyệt và cập nhật lại `database/*.sql`.
- Chỉ dùng dữ liệu giả khi demo, không tải giấy tờ tùy thân hay thông tin trẻ em thật.
- Frontend không tự đặt ra cấu trúc JSON; phải thống nhất API contract với backend trước.

## 7. Tài liệu liên quan

| Tài liệu | Nội dung |
|---|---|
| [DATABASE_SETUP.md](DATABASE_SETUP.md) | Kết nối Supabase, Storage, RLS, tạo admin |
| [design.md](design.md) | Thiết kế hệ thống & CSDL |
| [skills.md](skills.md) | Kỹ năng cần cho phát triển |
| [PHAN_CONG_NHIEM_VU_TOAN_DU_AN_4_THANH_VIEN.md](PHAN_CONG_NHIEM_VU_TOAN_DU_AN_4_THANH_VIEN.md) | Phân công nhiệm vụ 4 thành viên |
| [docs/](docs/) | Thiết kế CSDL (.docx), hướng dẫn, phân công |

---

© 2025–2026 CareNest Team.
