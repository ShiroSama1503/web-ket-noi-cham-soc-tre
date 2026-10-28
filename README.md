# Mầm Nhỏ (BéYêu) — Nền Tảng Kết Nối Phụ Huynh & Người Giữ Trẻ

> **Hệ thống Web kết nối Phụ huynh và Người giữ trẻ kết hợp Gia sư & Rèn luyện kỹ năng cho trẻ nhỏ.**  
> *Kết nối an toàn — Chăm sóc tận tâm — Đồng hành phát triển toàn diện.*

---

## 📌 1. Tổng Quan Ứng Dụng (Application Overview)

**Mầm Nhỏ** là giải pháp công nghệ toàn diện giải quyết bài toán tìm kiếm người giữ trẻ uy tín, bảo mẫu gia đình có chuyên môn sư phạm và gia sư đồng hành rèn luyện kỹ năng cho trẻ em (từ 0 – 12 tuổi). Nền tảng được thiết kế với tiêu chuẩn an toàn cao nhất, giao diện thân thiện với người lớn tuổi/trung niên, tương tác thời gian thực và đồng bộ dữ liệu tập trung qua điện toán đám mây.

### 🌟 Các Phân Hệ Chính (Core Subsystems)

#### 1. Phân hệ Phụ Huynh (Parent Portal)
* **Quản lý Hồ sơ trẻ nhỏ (`/parent/children`):** Khai báo và quản lý hồ sơ của từng bé trong gia đình: nhóm máu, tiền sử bệnh nền, cảnh báo dị ứng thực phẩm nghiêm ngặt, thói quen sinh hoạt và món ăn yêu thích. Dữ liệu được lưu trữ và cập nhật trực tiếp trên Supabase Database.
* **Tìm kiếm & Bộ lọc thông minh (`/parent/search`):** Tìm kiếm bảo mẫu/người giữ trẻ theo kỹ năng chuyên môn (Montessori, Chăm trẻ sơ sinh, Tiếng Anh giao tiếp, Toán tư duy, Vận động thể chất...), lọc theo khoảng giá theo giờ, khu vực địa bàn và trạng thái đã xác minh KYC.
* **Chi tiết Người giữ trẻ (`/parent/caregiver/[id]`):** Xem chi tiết hồ sơ kinh nghiệm, văn bằng/chứng chỉ được sàn kiểm duyệt, bảng giá các gói dịch vụ niêm yết, lịch rảnh trong tuần và đánh giá từ các phụ huynh khác.
* **Đặt lịch dịch vụ (`/parent/booking`):** Chọn bé, chọn khung giờ/gói dịch vụ, hệ thống tự động tính tổng tiền và số tiền cọc (25%) cần thanh toán.
* **Khung Chat thời gian thực (`/parent/chat`):** Trao đổi trực tiếp 1-1 giữa phụ huynh và người giữ trẻ trước và trong ca làm.
* **Dòng thời gian Nhật ký ca làm (`/parent/daily-log`):** Giám sát tiến độ ca làm theo thời gian thực (check-in nhận trẻ, bữa ăn trưa, uống thuốc, giấc ngủ, học tập và ảnh đính kèm).
* **Đánh giá & Phản hồi (`/parent/reviews`):** Đánh giá chất lượng dịch vụ theo sao (1-5★) và phản hồi chi tiết sau khi hoàn thành ca làm.

#### 2. Phân hệ Người Giữ Trẻ (Caregiver Portal)
* **Đăng ký chuyên môn & KYC (`/caregiver/kyc`):** Khai báo thông tin cá nhân, số năm kinh nghiệm, tải lên hình ảnh CCCD 2 mặt và các văn bằng/chứng chỉ nghiệp vụ sư phạm để ban quản trị phê duyệt.
* **Lịch làm việc thông minh (`/caregiver/calendar`):** Quản lý trạng thái Rảnh/Bận linh hoạt theo 3 ca mỗi ngày (Sáng: 08:00 - 12:00, Chiều: 13:30 - 17:30, Tối: 18:00 - 21:00) cho cả tuần.
* **Quản lý Yêu cầu đặt lịch (`/caregiver/bookings`):** Danh sách các đơn đặt lịch từ phụ huynh, cho phép chấp nhận hoặc từ chối kèm lý do cụ thể.
* **Hồ sơ Phụ huynh & Bé của ca làm (`/caregiver/bookings/[id]/family-profile`):** Hiển thị chi tiết liên hệ phụ huynh, địa chỉ làm việc kèm link mở Google Maps chỉ đường, đặc biệt là **khối cảnh báo dị ứng to màu đỏ** và các lưu ý y tế khẩn cấp của bé.
* **Cập nhật Nhật ký ca làm (`/caregiver/daily-log`):** Gửi báo cáo ngắn theo thời gian thực kèm nhãn hoạt động nhanh (Ăn uống, Học tập, Sức khỏe, Nghỉ ngơi...) và chụp/tải ảnh xác nhận về cho phụ huynh.
* **Quản lý Thu nhập & Ví (`/caregiver/income` & `/caregiver/earnings`):** Theo dõi số dư khả dụng, biểu đồ thống kê doanh thu theo tuần/tháng và lịch sử giao dịch thanh toán.

#### 3. Phân hệ Quản Trị Viên (Admin Dashboard — Laravel Filament)
* **Bảng điều khiển (`/admin`):** Thống kê tổng quan số lượng người dùng, đơn đặt lịch, doanh thu sàn.
* **Kiểm duyệt KYC (`/admin/kyc-documents`):** Xem xét, phê duyệt hoặc từ chối hồ sơ CCCD/chứng chỉ của người giữ trẻ kèm lý do phản hồi.
* **Quản lý Danh mục Kỹ năng (`/admin/skill-categories`):** Chuẩn hóa cây danh mục kỹ năng (Chăm sóc, Học vấn, Ngoại ngữ, Thể thao, Năng khiếu).
* **Quản lý Tài khoản & Phân quyền (`/admin/users`, `/admin/application-users`).

---

## 🛠️ 2. Kiến Trúc & Công Nghệ (Tech Stack)

```
                       ┌───────────────────────────────┐
                       │      NGƯỜI DÙNG / TRÌNH DUYỆT │
                       └───────┬───────────────┬───────┘
                               │               │
                     (Client Web App)    (Admin Dashboard)
                               │               │
                               ▼               ▼
                 ┌───────────────────┐   ┌───────────────────┐
                 │    FRONTEND       │   │    BACKEND        │
                 │   Next.js 16      │   │  Laravel 13 &     │
                 │   React 19        │   │  Filament v5      │
                 │   Tailwind CSS v4 │   │  Livewire v4      │
                 └─────────┬─────────┘   └─────────┬─────────┘
                           │ (REST API)            │ (Eloquent / PDO)
                           └───────────┬───────────┘
                                       ▼
                       ┌───────────────────────────────┐
                       │     SUPABASE POSTGRESQL 17    │
                       │   - 22 Business Tables        │
                       │   - Supabase Auth             │
                       │   - Row Level Security (RLS)  │
                       └───────────────────────────────┘
```

| Tầng | Công nghệ chính | Ghi chú |
| :--- | :--- | :--- |
| **Frontend** | Next.js 16.4.2, React 19.3.0, Tailwind CSS v4 | App Router, Turbopack, Partial Prefetching, Lucide Icons |
| **Backend** | Laravel Framework 13.38.0, PHP >= 8.4 | RESTful API, Validation, JSON Resources |
| **Admin Panel** | Laravel Filament v5.11, Livewire v4 | Giao diện quản trị hiện đại, phân quyền Role-based |
| **Database** | PostgreSQL 17.11 trên Supabase Cloud | 22 bảng nghiệp vụ, ràng buộc khóa ngoại, EXCLUDE GIST |
| **Authentication** | Supabase Auth & JWT Middleware | Bảo mật xác thực token độc lập giữa App Users và Admins |

---

## 📁 3. Cấu Trúc Thư Mục Dự Án (Project Structure)

```
web-ket-noi-cham-soc-tre/
├── backend/
│   └── laravel/                       # Mã nguồn Backend Laravel 13
│       ├── app/
│       │   ├── Filament/Resources/    # Các màn hình quản trị Admin Filament
│       │   ├── Http/Middleware/       # ValidateSupabaseToken, EnsureRole
│       │   └── Models/                # Eloquent Models (User, Caregiver, Skill...)
│       ├── database/
│       │   ├── migrations/            # Laravel Database Migrations
│       │   └── seeders/               # DemoDataSeeder.php (Dữ liệu mẫu chuẩn)
│       ├── routes/
│       │   ├── api.php                # 16 REST API endpoints cho Frontend
│       │   └── web.php                # Cổng vào Admin & Web routes
│       ├── composer.json              # Gói phụ thuộc PHP (Filament, Flysystem...)
│       └── .env                       # Cấu hình môi trường kết nối Supabase
├── frontend/                          # Mã nguồn Frontend Next.js 16
│   ├── app/
│   │   ├── caregiver/                 # Phân hệ Người giữ trẻ (Lịch, Đơn, KYC, Thu nhập)
│   │   │   ├── bookings/              # Quản lý đơn & [id]/family-profile
│   │   │   ├── calendar/              # Lịch thông minh Smart Calendar
│   │   │   ├── daily-log/             # Nhật ký ca làm & Gửi báo cáo
│   │   │   ├── income/ & earnings/    # Biểu đồ & Quản lý thu nhập
│   │   │   └── kyc/                   # Tải CCCD & Bằng cấp chuyên môn
│   │   ├── parent/                    # Phân hệ Phụ huynh
│   │   │   ├── booking/               # Đặt lịch dịch vụ
│   │   │   ├── caregiver/[id]/        # Chi tiết người giữ trẻ
│   │   │   ├── chat/                  # Khung chat thời gian thực
│   │   │   ├── children/              # Quản lý hồ sơ trẻ nhỏ
│   │   │   ├── daily-log/             # Timeline giám sát ca làm
│   │   │   ├── reviews/               # Đánh giá & Phản hồi
│   │   │   └── search/                # Bộ lọc tìm kiếm thông minh
│   │   ├── layout.tsx                 # Root layout chung
│   │   └── page.tsx                   # Trang chủ điều hướng trung tâm
│   ├── components/                    # Navbar, Footer, UI components
│   ├── lib/
│   │   └── api.ts                     # Tầng API Client gọi Backend & Supabase
│   ├── package.json                   # Gói phụ thuộc Node.js
│   └── .env.local                     # Cấu hình API URL & Supabase Key
├── database/
│   └── schema_v2_final.sql            # DDL lược đồ 22 bảng chuẩn PostgreSQL
└── docs/                              # Tài liệu phân tích thiết kế & phân công
```

---

## ⚡ 4. Yêu Cầu Môi Trường (Prerequisites)

Trước khi cài đặt, hãy đảm bảo máy tính đã cài đặt:
1. **Node.js:** Phiên bản `>= 20.x` (khuyên dùng Node.js 22 LTS).
2. **PHP:** Phiên bản `>= 8.4` (Hỗ trợ tốt nhất PHP 8.4 hoặc 8.5) có bật các extension:
   * `pdo_pgsql` & `pgsql` *(Bắt buộc để kết nối Supabase)*
   * `intl` *(Bắt buộc cho Filament v5)*
   * `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`
3. **Composer:** Phiên bản `>= 2.x`.
4. **Git:** Đã cấu hình tài khoản GitHub.

---

## 🚀 5. Hướng Dẫn Cài Đặt & Khởi Chạy (Step-by-Step Setup)

### Bước 1: Clone mã nguồn & Chuyển sang nhánh `develop`
```bash
git clone https://github.com/jovee112/web-ket-noi-cham-soc-tre.git
cd web-ket-noi-cham-soc-tre
git checkout develop
```

---

### Bước 2: Cài đặt & Khởi chạy Backend (Laravel 13 API)

1. **Di chuyển vào thư mục backend:**
   ```bash
   cd backend/laravel
   ```

2. **Cài đặt các gói thư viện Composer:**
   ```bash
   composer install
   ```
   *(Nếu hệ thống chưa cấu hình đầy đủ ext-intl tạm thời, có thể dùng: `composer install --ignore-platform-req=ext-intl`)*

3. **Cấu hình file môi trường `.env`:**
   Đảm bảo file `backend/laravel/.env` có các thông số kết nối Supabase:
   ```env
   APP_NAME=MamNho
   APP_ENV=local
   APP_KEY=base64:jdGFqVhwLQky4dR5u0f1E1819VTIdOIE3vL9UyKCnpc=
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   # Cấu hình Supabase PostgreSQL
   DB_CONNECTION=pgsql
   DB_HOST=aws-0-ap-northeast-2.pooler.supabase.com
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres.folrclwjuzcmxsicwysn
   DB_PASSWORD="bo4sieudark"
   DB_SSLMODE=require

   SUPABASE_URL=https://folrclwjuzcmxsicwysn.supabase.co
   SUPABASE_PUBLISHABLE_KEY=sb_publishable_58z3jim5Bmtgd6l870I2rw__1Hz7zI1
   ```

4. **Nạp dữ liệu mẫu (Seeder) vào Supabase Database:**
   ```bash
   php artisan db:seed --class=DemoDataSeeder
   ```
   *(Lệnh này sẽ tự động nạp hồ sơ người giữ trẻ đã KYC, phụ huynh, hồ sơ các bé có cảnh báo dị ứng, đơn đặt lịch và nhật ký mẫu).*

5. **Khởi chạy máy chủ Backend API:**
   ```bash
   php artisan serve --port=8000
   ```
   Backend sẽ lắng nghe tại: **`http://127.0.0.1:8000`**  
   *Kiểm tra nhanh tình trạng API:* Truy cập `http://127.0.0.1:8000/api/health` ➔ Nhận `{ "status": "ok", "database": "connected" }`.

---

### Bước 3: Cài đặt & Khởi chạy Frontend (Next.js 16)

1. **Mở một cửa sổ Terminal mới và di chuyển vào thư mục frontend:**
   ```bash
   cd web-ket-noi-cham-soc-tre/frontend
   ```

2. **Cài đặt các gói phụ thuộc npm:**
   ```bash
   npm install
   ```

3. **Kiểm tra file cấu hình môi trường `.env.local`:**
   Đảm bảo file `frontend/.env.local` có nội dung:
   ```env
   LARAVEL_API_URL=http://127.0.0.1:8000
   NEXT_PUBLIC_API_URL=http://127.0.0.1:8000
   NEXT_PUBLIC_SUPABASE_URL=https://folrclwjuzcmxsicwysn.supabase.co
   NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY=sb_publishable_58z3jim5Bmtgd6l870I2rw__1Hz7zI1
   ```

4. **Khởi chạy máy chủ phát triển (Development Server):**
   ```bash
   npm run dev
   ```
   Giao diện Frontend sẽ hoạt động tại: **`http://localhost:3000`**

---

## 🌐 6. Các Đường Dẫn Truy Cập Chính (Access URLs)

| Mục đích | Đường dẫn (URL) | Mô tả |
| :--- | :--- | :--- |
| **Trang chủ trung tâm** | [http://localhost:3000](http://localhost:3000) | Điều hướng tổng quan cho cả Phụ huynh & Người giữ trẻ |
| **Hồ sơ trẻ nhỏ** | [http://localhost:3000/parent/children](http://localhost:3000/parent/children) | Quản lý trẻ, bệnh nền & dị ứng (Supabase Live) |
| **Tìm kiếm Người giữ trẻ** | [http://localhost:3000/parent/search](http://localhost:3000/parent/search) | Bộ lọc thông minh theo kỹ năng, giá, địa bàn |
| **Chi tiết Người giữ trẻ** | [http://localhost:3000/parent/caregiver/1](http://localhost:3000/parent/caregiver/1) | Xem chứng chỉ, gói dịch vụ & đánh giá |
| **Đặt lịch chăm sóc** | [http://localhost:3000/parent/booking](http://localhost:3000/parent/booking) | Biểu mẫu đặt lịch, chọn gói giá và tính cọc |
| **Dòng thời gian ca làm** | [http://localhost:3000/parent/daily-log](http://localhost:3000/parent/daily-log) | Theo dõi bữa ăn, giấc ngủ, học tập theo thời gian thực |
| **Lịch làm việc thông minh** | [http://localhost:3000/caregiver/calendar](http://localhost:3000/caregiver/calendar) | Smart Calendar chọn ca rảnh/bận trong tuần |
| **Yêu cầu đặt lịch** | [http://localhost:3000/caregiver/bookings](http://localhost:3000/caregiver/bookings) | Chấp nhận / từ chối đơn đặt lịch từ phụ huynh |
| **Hồ sơ Phụ huynh & Bé** | [http://localhost:3000/caregiver/bookings/1/family-profile](http://localhost:3000/caregiver/bookings/1/family-profile) | Cảnh báo dị ứng to màu đỏ, Google Maps nhà bé |
| **Cập nhật nhật ký ca** | [http://localhost:3000/caregiver/daily-log](http://localhost:3000/caregiver/daily-log) | Gửi cập nhật tức thì về máy phụ huynh |
| **Quản lý thu nhập** | [http://localhost:3000/caregiver/income](http://localhost:3000/caregiver/income) | Biểu đồ doanh thu tuần/tháng & lịch sử rút tiền |
| **Quản trị viên (Admin)** | [http://127.0.0.1:8000/admin](http://127.0.0.1:8000/admin) | Bảng điều khiển quản trị Filament Dashboard |

---

## 🧪 7. Kiểm Tra Chất Lượng Mã Nguồn (Verification & Testing)

Dự án tuân thủ nghiêm ngặt chuẩn kiểm thử chất lượng trước khi bàn giao:

```bash
# 1. Kiểm tra Linter Frontend (Đạt 0 lỗi)
cd frontend
npm run lint

# 2. Kiểm tra Biên dịch đóng gói Production Frontend (Đạt 22/22 routes)
npm run build

# 3. Kiểm tra danh sách API Backend (Đạt 16 API endpoints)
cd ../backend/laravel
php artisan route:list --path=api
```

---

## 👥 8. Thông Tin Dự Án & Bản Quyền

* **Đề tài:** Xây dựng hệ thống Website kết nối Phụ huynh và Người giữ trẻ kết hợp Gia sư, Hướng dẫn kỹ năng.
* **Kho lưu trữ (Repository):** [https://github.com/jovee112/web-ket-noi-cham-soc-tre](https://github.com/jovee112/web-ket-noi-cham-soc-tre)
* **Nhánh phát triển chính:** `develop`
* **Bản quyền:** © 2025 – 2026 Mầm Nhỏ Team. All rights reserved.
