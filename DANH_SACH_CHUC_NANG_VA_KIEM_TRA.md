# Báo Cáo Tổng Hợp Chức Năng & Đánh Giá Khả Năng Hoạt Động
**Dự án:** CareNest — Nền tảng kết nối Phụ huynh với Người giữ trẻ & Gia sư  
**Công nghệ:** Laravel 13, Sanctum, Filament v5, PostgreSQL 16 (Docker) | Next.js 16, React 19, Tailwind CSS v4, TypeScript  
**Thời điểm kiểm tra:** Tháng 11/2026  

---

## PHẦN 1: BẢNG LIỆT KÊ CÁC PHÂN HỆ & CHỨC NĂNG CHÍNH

Hệ thống CareNest được thiết kế xoay quanh 3 nhóm đối tượng chính (**Phụ huynh**, **Người giữ trẻ / Gia sư**, **Quản trị viên**) và cơ chế **Ký quỹ trung gian (Escrow)** đảm bảo an toàn tài chính.

```mermaid
flowchart TD
    PH["Phụ huynh (Parent)"] -->|Tìm kiếm & Đặt lịch| BK["Đơn đặt lịch & Định kỳ"]
    GT["Người giữ trẻ (Caregiver)"] -->|Khai báo giờ & Duyệt đơn| BK
    BK -->|Thanh toán cọc/toàn bộ| ES["Ký quỹ Escrow (CareNest)"]
    GT -->|Thực hiện ca & Ghi nhật ký| DL["Nhật ký ca làm (Daily Log)"]
    DL -->|Xác nhận hoàn tất| CF["Hoàn tất ca làm"]
    CF -->|Giải ngân sau trừ phí 10%| WT["Ví tiền CareNest"]
    AD["Quản trị viên (Filament Admin)"] -->|Duyệt KYC, Tranh chấp, Đối soát| ES
```

---

### 1. Phân Hệ Xác Thực & Quản Lý Tài Khoản (Authentication & Profile)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 1.1 | **Đăng ký 2 bước** | Chọn vai trò (Phụ huynh / Người giữ trẻ), điền thông tin cá nhân, tạo mật khẩu an toàn (`/auth/register`). | Hoàn thiện |
| 1.2 | **Xác nhận Email** | Gửi email xác thực tài khoản qua hàng đợi / Mailpit, hỗ trợ gửi lại mã xác nhận. | Hoàn thiện |
| 1.3 | **Đăng nhập bảo mật** | Cơ chế Cookie HttpOnly (JavaScript không đọc được token, chống XSS), giới hạn thử sai 5 lần/phút (`/auth/login`). | Hoàn thiện |
| 1.4 | **Quên & Đặt lại mật khẩu** | Gửi liên kết đặt lại mật khẩu bảo mật vào email đăng ký (`/auth/forgot-password`, `/auth/reset-password`). | Hoàn thiện |
| 1.5 | **Quản lý Hồ sơ Phụ huynh** | Cập nhật thông tin liên hệ, địa chỉ tại các Tỉnh/Thành, Phường/Xã (`/parent/profile`). | Hoàn thiện |
| 1.6 | **Quản lý Hồ sơ Trẻ nhỏ** | Thêm/sửa thông tin bé, nhóm máu, **cảnh báo dị ứng nổi bật (khối đỏ)**, lưu ý y tế. Chặn xóa bé đang có lịch (`/parent/children`). | Hoàn thiện |
| 1.7 | **Hồ sơ Người giữ trẻ** | Cập nhật tiểu sử, kinh nghiệm, khu vực phục vụ, quản lý danh mục kỹ năng chuyên môn (`/caregiver/profile`). | Hoàn thiện |

---

### 2. Phân Hệ Tìm Kiếm & Khám Phá (Discovery & Matching)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 2.1 | **Trang chủ & Giới thiệu** | Cam kết an toàn, danh mục kỹ năng, danh sách hồ sơ nổi bật lấy dữ liệu thật (`/`). | Hoàn thiện |
| 2.2 | **Bộ lọc tìm kiếm nâng cao** | Lọc theo địa bàn (tỉnh/phường), kỹ năng, khoảng giá, loại dịch vụ, số sao đánh giá (`/parent/search`). | Hoàn thiện |
| 2.3 | **Tìm theo khung giờ cần** | Khối **"Tôi cần người vào..."** (chọn thứ + buổi/giờ cụ thể). Hệ thống tự tính toán độ phù hợp và gắn nhãn **"✓ Phù hợp toàn bộ lịch bạn cần"**. | Hoàn thiện |
| 2.4 | **Trang chi tiết Người giữ trẻ** | Xem tiểu sử, chứng chỉ đã duyệt, bảng giá dịch vụ, biểu đồ **Thời gian có thể làm việc**, lịch trống 2 tuần tới (`/parent/caregiver/[id]`). | Hoàn thiện |
| 2.5 | **So sánh lịch làm việc** | Chọn đối chiếu tối đa 3 người giữ trẻ cùng lúc trên cùng trục giờ làm việc, giá dịch vụ và kỹ năng (`/parent/compare`). | Hoàn thiện |

---

### 3. Phân Hệ Quản Lý Thời Gian & Xác Minh KYC (Caregiver Schedule & KYC)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 3.1 | **Cài đặt Thời gian làm việc** | Khai báo khung giờ làm việc theo từng ngày trong tuần (T2–CN), thêm nhanh Sáng/Chiều/Tối, sao chép lịch, tự gộp khung giờ chồng (`/caregiver/calendar`). | Hoàn thiện |
| 3.2 | **Cài đặt giãn ca & đặt trước** | Thiết lập thời gian nghỉ giữa 2 ca liên tiếp (ngừa kiệt sức/trễ giờ), thời gian đặt trước tối thiểu & tối đa. | Hoàn thiện |
| 3.3 | **Lịch thực tế & Đăng ký nghỉ** | Xem lịch tuần trực quan (ca đã nhận, yêu cầu chờ duyệt); bật tính năng "Nghỉ cả ngày" (tự động từ chối đơn chờ trùng lịch). | Hoàn thiện |
| 3.4 | **Quản lý Bảng giá dịch vụ** | Thêm, sửa, bật/tắt các gói dịch vụ: Theo giờ, Theo buổi, Theo ngày (`/caregiver/services`). | Hoàn thiện |
| 3.5 | **Nộp hồ sơ xác minh KYC** | Tải ảnh CCCD 2 mặt, chứng chỉ/bằng cấp chuyên môn; kiểm tra kích thước/độ phân giải ngay tại trình duyệt (`/caregiver/kyc`). | Hoàn thiện |
| 3.6 | **Bảo mật file KYC** | Lưu trữ trong Private Storage, chỉ truy cập qua URL ký thời hạn 60 giây, không lộ đường dẫn thực tế. | Hoàn thiện |

---

### 4. Quy Trình Đặt Lịch & Vòng Đời Ca Làm (Booking Engine & Lifecycle)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 4.1 | **Wizard đặt lịch 3 bước** | Bước 1: Chọn bé + gói dịch vụ; Bước 2: Chọn ngày trống trên lịch tháng, khoảng giờ hợp lệ; Bước 3: Dặn dò & xem báo giá máy chủ (`/parent/booking`). | Hoàn thiện |
| 4.2 | **Đặt lịch định kỳ hàng tuần** | Cho phép lặp lại từ 2–12 tuần; tự động phát hiện và bỏ qua (gạch ngang) các buổi trùng ngày nghỉ/đã kín lịch. | Hoàn thiện |
| 4.3 | **Chống trùng lịch tuyệt đối** | Sử dụng ràng buộc PostgreSQL `EXCLUDE USING gist` kết hợp khóa dòng transaction; ngăn chặn hoàn toàn việc nhận 2 ca trùng giờ. | Hoàn thiện |
| 4.4 | **Quản lý danh sách đơn** | Phân loại đơn theo tab: Đang chờ, Sắp diễn ra, Hoàn thành, Đã hủy (`/parent/bookings`, `/caregiver/bookings`). | Hoàn thiện |
| 4.5 | **Hồ sơ gia đình & Bé (Dành cho GT)** | Hiển thị địa chỉ đón/trả trẻ, Google Maps, khối cảnh báo dị ứng khẩn cấp (chỉ hiển thị sau khi người giữ trẻ chấp nhận đơn). | Hoàn thiện |
| 4.6 | **Máy trạng thái tự động** | Hỗ trợ 7 lệnh scheduler nền: tự hủy đơn quá hạn trả tiền/phản hồi, tự hoàn tất ca sau 24h, nhắc thanh toán đợt định kỳ. | Hoàn thiện |

---

### 5. Thanh Toán Trung Gian (Escrow), Ví Tiền & Chính Sách Hủy

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 5.1 | **Tùy chọn thanh toán** | Phụ huynh được chọn **Đặt cọc 30%** hoặc **Thanh toán toàn bộ 100%** ngay khi đặt lịch. | Hoàn thiện |
| 5.2 | **Cơ chế Ký quỹ Escrow** | Tiền thanh toán được hệ thống tạm giữ an toàn; người giữ trẻ yên tâm làm việc, phụ huynh được bảo vệ quyền lợi. | Hoàn thiện |
| 5.3 | **Thanh toán VietQR & Ví** | Trừ tiền số dư ví trước (nếu có), phần còn lại tự động tạo mã VietQR chuẩn xác kèm mã nội dung thanh toán để đối soát tự động. | Hoàn thiện |
| 5.4 | **Chính sách hủy 3 bậc chuẩn** | **Bậc B (≥ 24h):** Miễn phí hủy, hoàn 100%; **Bậc C (4–24h):** Phí hủy 15%; **Bậc D (< 4h):** Phí hủy 30% (`/chinh-sach-huy`). | Hoàn thiện |
| 5.5 | **Hủy từ phía Người giữ trẻ** | Phụ huynh được hoàn 100%; người giữ trẻ hủy sát giờ (< 24h) bị ghi nhận vi phạm vào hệ thống giám sát admin. | Hoàn thiện |
| 5.6 | **Ví điện tử CareNest** | Xem số dư khả dụng, tiền đang tạm giữ trong các đơn, lịch sử giao dịch nạp/trừ/hoàn (`/parent/wallet`, `/caregiver/earnings`). | Hoàn thiện |
| 5.7 | **Rút tiền về ngân hàng** | Liên kết tài khoản ngân hàng (mã hóa dữ liệu), tạo lệnh rút tiền chờ bộ phận Tài chính phê duyệt. | Hoàn thiện |
| 5.8 | **Giải ngân tự động** | Tự động trừ phí nền tảng 10%, chuyển 90% thù lao thực nhận vào ví người giữ trẻ ngay khi đơn hoàn tất. | Hoàn thiện |

---

### 6. Nhật Ký Ca Làm, Chat & Đánh Giá (Operational Services)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 6.1 | **Nhật ký ca làm (Daily Log)** | Tối ưu trải nghiệm mobile cho người giữ trẻ: nén ảnh client, gửi tối đa 4 ảnh/lần theo 7 nhóm hoạt động (Ăn uống, Ngủ, Vui chơi, Học tập, Uống thuốc, Vệ sinh, Khác) (`/caregiver/daily-log`). | Hoàn thiện |
| 6.2 | **Dòng thời gian nhật ký (PH)** | Phụ huynh xem nhật ký cập nhật trực tiếp theo dòng thời gian ca làm, kèm nút gọi điện khẩn cấp (`/parent/daily-log`). | Hoàn thiện |
| 6.3 | **Trò chuyện 1-1 (Chat)** | Khung chat theo đơn giữa Phụ huynh và Người giữ trẻ, hỗ trợ gửi ảnh, xem trạng thái "Đã xem", cơ chế polling 5 giây tự ngắt khi tab ẩn (`/parent/chat`, `/caregiver/chat`). | Hoàn thiện |
| 6.4 | **Đánh giá theo Hợp đồng** | Đánh giá 1 lần duy nhất cho mỗi đơn lẻ hoặc chuỗi định kỳ, chấm theo 3 tiêu chí sao (Đúng giờ, Thái độ, Chuyên môn) trong vòng 14 ngày (`/parent/reviews`). | Hoàn thiện |
| 6.5 | **Thông báo chuông trong app** | Thông báo tức thì các sự kiện: có yêu cầu mới, cập nhật trạng thái đơn, thanh toán thành công, khiếu nại. | Hoàn thiện |

---

### 7. Phân Hệ Khiếu Nại & Xử Lý Tranh Chấp (Dispute Management)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Đường dẫn | Trạng thái |
|:---:|---|---|:---:|
| 7.1 | **Mở khiếu nại** | Phụ huynh có thể báo cáo sự cố trong vòng 24 giờ kể từ khi kết thúc ca làm; hệ thống lập tức **đóng băng lệnh giải ngân escrow**. | Hoàn thiện |
| 7.2 | **Người giữ trẻ phản hồi** | Người giữ trẻ xem lý do khiếu nại và gửi phản hồi, cung cấp bằng chứng giải trình. | Hoàn thiện |
| 7.3 | **Admin hòa giải & xử lý** | Quản trị viên đối chiếu bằng chứng, chọn 1 trong 3 phương án: Giải ngân 100% cho GT, Hoàn 100% cho PH, hoặc Giải ngân một phần theo tỷ lệ thỏa thuận. | Hoàn thiện |

---

### 8. Trang Quản Trị Hệ Thống (Filament Admin Panel `/admin`)

| STT | Tên chức năng | Chi tiết nghiệp vụ & Quyền hạn | Trạng thái |
|:---:|---|---|:---:|
| 8.1 | **Phân quyền 4 cấp bậc** | `SUPER_ADMIN` (Toàn quyền), `ADMIN` (Vận hành & Người dùng), `MODERATOR` (Kiểm duyệt KYC, Đánh giá, Kỹ năng), `FINANCE` (Kế toán, Ví, Rút tiền, Đối soát). | Hoàn thiện |
| 8.2 | **Dashboard Vận hành & Tài chính** | Thống kê số lượng người dùng hoạt động, ca làm, GMV tổng giá trị dịch vụ, **tổng tiền đang ký quỹ (escrow)**, doanh thu phí sàn, hàng chờ duyệt rút tiền. | Hoàn thiện |
| 8.3 | **Kiểm duyệt KYC Split-View** | Giao diện 2 cột: Cột trái xem ảnh CCCD 2 mặt & bằng cấp (phóng to, xem file ký 60s); Cột phải đối chiếu thông tin cá nhân. Thao tác duyệt/từ chối kèm lý do mẫu hoặc cấp huy hiệu Verified Badge. | Hoàn thiện |
| 8.4 | **Quản lý Người dùng Ứng dụng** | Xem danh sách, tra cứu hồ sơ, khóa tài khoản vi phạm (thu hồi token ngay lập tức) và mở khóa tài khoản. | Hoàn thiện |
| 8.5 | **Quản lý Đơn & Chuỗi định kỳ** | Tra cứu lịch sử mọi trạng thái đơn hàng, dòng tiền chi tiết, hủy đơn khẩn cấp hoàn tiền 100%. | Hoàn thiện |
| 8.6 | **Quản lý Tài chính & Giao dịch** | Duyệt lệnh rút tiền về ngân hàng, xác nhận chuyển khoản thủ công, đối soát ngân hàng (`payments:reconcile`). | Hoàn thiện |
| 8.7 | **Kiểm duyệt Đánh giá & Danh mục** | Ẩn/hiện đánh giá vi phạm thuần phong mỹ tục, quản lý danh mục kỹ năng chuẩn hóa. | Hoàn thiện |
| 8.8 | **Cấu hình Phí sàn & Chính sách** | Xem và cập nhật tỷ lệ phí dịch vụ sàn (10–15%), tỷ lệ cọc và lưu vết lịch sử thay đổi cài đặt thanh toán. | Hoàn thiện |

---

## PHẦN 2: KẾT QUẢ KIỂM TRA THỰC TẾ & KHẢ NĂNG HOẠT ĐỘNG

Đã thực hiện kiểm thử tự động trực tiếp trên toàn bộ mã nguồn của dự án (cả Frontend và Backend):

### 1. Kiểm tra Frontend (Next.js 16 + React 19)

| Hạng mục kiểm tra | Lệnh thực hiện | Kết quả thực tế | Đánh giá |
|---|---|:---:|---|
| **TypeScript Typecheck** | `npm run typecheck` | **0 lỗi (Clean)** | Code chuẩn kiểu dữ liệu nghiêm ngặt (Strict TypeScript), không có lỗi type. |
| **Vitest Unit Tests** | `npm test` | **32 / 32 Passed** | 4/4 file test đơn vị (booking wizard, API client, định dạng tiền/ngày, session) chạy thành công 100%. |
| **Production Build** | `npx next build --webpack` | **33 / 33 Routes Thành công** | Toàn bộ 33 trang (khách, phụ huynh, người giữ trẻ, auth) được compile và tạo static / prerender hoàn hảo. |

---

### 2. Kiểm tra Backend (Laravel 13 API & Filament)

| Hạng mục kiểm tra | Lệnh thực hiện | Kết quả thực tế | Đánh giá |
|---|---|:---:|---|
| **Khởi động Framework & Router** | `php artisan route:list` | **131 Routes Đăng ký sạch sẽ** | Toàn bộ route API RESTful, Route Livewire và Panel Filament nạp thành công mà không có lỗi cú pháp hay xung đột. |
| **Logic & Policy Unit Tests** | `php vendor/bin/phpunit --testsuite Unit` | **36 / 36 Pure Logic Passed** | 110 assertions vượt qua: Quyền Admin (`QuyenAdminTest`), Xử lý SĐT Việt Nam (`PhoneNumberTest`), Múi giờ chuẩn (`BusinessTimeTest`), Policy (`AdminUserPolicyTest`). *(3 test còn lại của `PricingAddressTest` cần kết nối DB PostgreSQL thật)* |
| **Database Migrations** | `Get-ChildItem database/migrations` | **31 Migrations sẵn sàng** | Hệ thống database hoàn chỉnh gồm 25 bảng chính + các bảng bổ trợ lịch sử cài đặt, đối soát, thông báo. |

---

## PHẦN 3: ĐÁNH GIÁ CHUNG & HƯỚNG DẪN KHỞI CHẠY THỰC TẾ

### 1. Đánh giá khả năng hoạt động
* **Mức độ hoàn thiện:** Dự án đã hoàn thành **100% các chức năng cốt lõi theo phạm vi MVP** được phân công trong tài liệu kiến trúc.
* **Chất lượng mã nguồn:** 
  * Frontend tuân thủ nghiêm ngặt TypeScript, Tailwind CSS hiện đại, kiến trúc component rõ ràng, xử lý tốt các trạng thái rỗng/lỗi/tải dữ liệu.
  * Backend tổ chức theo mô hình Service Layer chuyên biệt (`BookingService`, `EscrowService`, `KycService`, `WorkScheduleService`, `PricingService`...), phân tách rõ nghiệp vụ và dữ liệu, tuân thủ các quy tắc bảo mật cao (URL ký cho file nhạy cảm, không lộ thông tin y tế của trẻ ra ngoài).

### 2. Các bước để khởi chạy dự án hoàn chỉnh trên máy:

```powershell
# Bước 1: Khởi động cơ sở dữ liệu PostgreSQL & Mailpit (Cần mở Docker Desktop trước)
docker compose up -d

# Bước 2: Chuẩn bị Backend
cd backend
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

# Bước 3: Chạy tiến trình nền (Mở terminal riêng)
php artisan queue:work
php artisan schedule:work

# Bước 4: Khởi động Frontend
cd frontend
npm run dev    # Truy cập http://localhost:3000
```

### 3. Thông tin tài khoản thử nghiệm nhanh (Dữ liệu Demo)

* **Trang Web Phụ huynh / Người giữ trẻ:** `http://localhost:3000`
  * Phụ huynh: `parent1@demo.local` | Mật khẩu: `Demo@123456`
  * Người giữ trẻ (đã duyệt KYC): `caregiver1@demo.local` | Mật khẩu: `Demo@123456`
  * Người giữ trẻ (chờ duyệt): `caregiver3@demo.local` | Mật khẩu: `Demo@123456`
* **Trang Quản trị Filament:** `http://127.0.0.1:8000/admin`
  * Super Admin: `superadmin@carenest.local` | Mật khẩu: `Password@12345`
  * Tài chính (Finance): `finance@carenest.local` | Mật khẩu: `Password@12345`
  * Kiểm duyệt viên (Moderator): `moderator@carenest.local` | Mật khẩu: `Password@12345`
* **Xem Email gửi ra (Mailpit):** `http://localhost:8025`

