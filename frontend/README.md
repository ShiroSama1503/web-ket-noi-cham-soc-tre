# Frontend CareNest — Phân Hệ Phụ Huynh & Người Giữ Trẻ (Next.js 16)

Mã nguồn Frontend của dự án **CareNest**, được xây dựng trên **Next.js 16 (App Router)**, **React 19**, **Tailwind CSS v4** và bộ icon **Lucide React**.

> 📖 **Xem tài liệu tổng quan toàn bộ hệ thống và hướng dẫn cài đặt Backend tại [README chính của dự án](../README.md).**

---

## 🚀 Khởi Chạy Frontend (Quick Start)

### 1. Cài đặt các gói phụ thuộc
```bash
npm install
```

### 2. Kiểm tra file cấu hình môi trường `.env.local`
Đảm bảo file `.env.local` có nội dung:
```env
LARAVEL_API_URL=http://127.0.0.1:8000
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000
NEXT_PUBLIC_SUPABASE_URL=https://folrclwjuzcmxsicwysn.supabase.co
NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY=sb_publishable_58z3jim5Bmtgd6l870I2rw__1Hz7zI1
```

### 3. Khởi chạy máy chủ phát triển
```bash
npm run dev
```
Truy cập ứng dụng tại: **[http://localhost:3000](http://localhost:3000)**

---

## 🧪 Các Lệnh Kiểm Tra Chất Lượng Mã Nguồn

```bash
# Kiểm tra linter ESLint (0 errors)
npm run lint

# Biên dịch đóng gói thử nghiệm Production Build (22/22 routes)
npm run build
```

---

## 🌐 Các Trang Chính

* **Trang chủ:** `/`
* **Hồ sơ trẻ nhỏ (Phụ huynh):** `/parent/children`
* **Tìm kiếm người giữ trẻ:** `/parent/search`
* **Chi tiết người giữ trẻ:** `/parent/caregiver/[id]`
* **Đặt lịch chăm sóc:** `/parent/booking`
* **Nhật ký ca làm (Phụ huynh theo dõi):** `/parent/daily-log`
* **Lịch thông minh (Người giữ trẻ):** `/caregiver/calendar`
* **Quản lý đơn đặt lịch (Người giữ trẻ):** `/caregiver/bookings`
* **Hồ sơ phụ huynh & bé (Xem dị ứng, liên hệ):** `/caregiver/bookings/[id]/family-profile`
* **Cập nhật ca làm thời gian thực:** `/caregiver/daily-log`
* **Quản lý thu nhập & ví:** `/caregiver/income`
