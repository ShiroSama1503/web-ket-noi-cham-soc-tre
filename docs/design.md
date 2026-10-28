# HỆ THỐNG QUY CHUẨN THIẾT KẾ GIAO DIỆN & ĐẶC TẢ MÀN HÌNH (UI/UX DESIGN SYSTEM)
**Đề tài:** Hệ thống Web kết nối Phụ huynh và Người giữ trẻ kiêm Gia sư / Hướng dẫn viên kỹ năng  
**Stack kỹ thuật:** Next.js (App Router), React, Tailwind CSS, Laravel REST API, Laravel Filament, PostgreSQL (Supabase), Supabase Auth & Storage.

---

## 1. TRIẾT LÝ & ĐỊNH HƯỚNG THIẾT KẾ TỔNG THỂ

### 1.1. Tinh thần chủ đạo (Brand Persona)
- **An tâm & Ấm áp (Warm & Safe):** Tránh cảm giác phần mềm công nghệ khô cứng. Thay vào đó, tạo cảm giác như một ngôi nhà an toàn, thân thiện với trẻ nhỏ và tin cậy cho phụ huynh.
- **Rõ ràng & Tối giản (Clarity over Complexity):** Cấu trúc thông tin một cột hoặc hai cột rõ ràng; giảm thiểu tối đa các bảng biểu dày đặc, pop-up rối rắm hay hiệu ứng thị giác gây xao nhãng.
- **Thân thiện với phụ huynh trung niên/lớn tuổi (Elderly & Non-tech Friendly):**
  - Chữ to, tương phản cao, không dùng phông chữ mảnh (light font weight).
  - Nút bấm và vùng chạm lớn (tối thiểu 48px).
  - Nhãn nút rõ nghĩa (Ưu tiên: "Gửi yêu cầu đặt lịch", "Xem giấy tờ chứng chỉ" thay vì chỉ dùng biểu tượng vô danh).
  - Trạng thái phản hồi tức thì (loading, thông báo thành công xanh lá rõ ràng).

---

## 2. HỆ THỐNG DESIGN TOKENS & CẤU HÌNH TAILWIND CSS

### 2.1. Bảng màu chuẩn (Color Palette)

Hệ thống sử dụng tông màu **Xanh ngọc hiền hòa (Teal/Emerald)** kết hợp với **Cam ấm áp (Warm Amber)** và nền trung tính ngả ấm dịu mắt:

| Tên vai trò | Hex Code | Lớp Tailwind CSS | Ứng dụng thực tế |
| :--- | :--- | :--- | :--- |
| **Primary (Chủ đạo)** | `#0D9488` | `bg-teal-600`, `text-teal-600` | Nút hành động chính, viền active, icon đại diện, logo |
| **Primary Hover** | `#0F766E` | `bg-teal-700` | Hiệu ứng khi rê chuột vào nút chính |
| **Primary Light** | `#F0FDFA` | `bg-teal-50` | Nền thẻ nổi bật, badge đã kích hoạt |
| **Secondary (Điểm nhấn)** | `#EA580C` | `bg-orange-600`, `text-orange-600` | Nút đặt cọc, huy hiệu "Hot", thông báo quan trọng |
| **Secondary Light** | `#FFF7ED` | `bg-orange-50` | Nền cảnh báo nhẹ, thẻ chú ý cho phụ huynh |
| **Neutral - Nền trang** | `#F8FAFC` | `bg-slate-50` | Nền toàn trang (dịu mắt, không lóa như `#FFFFFF` thuần) |
| **Neutral - Thẻ/Khối** | `#FFFFFF` | `bg-white` | Nền thẻ nội dung, form nhập, modal |
| **Neutral - Viền chuẩn** | `#E2E8F0` | `border-slate-200` | Viền ngăn cách giữa các module, đường kẻ viền card |
| **Text - Tiêu đề** | `#0F172A` | `text-slate-900` | Tiêu đề lớn H1, H2, giá tiền, tên người giữ trẻ |
| **Text - Thân văn bản** | `#334155` | `text-slate-700` | Nội dung văn bản, mô tả chi tiết (độ tương phản chuẩn WCAG AAA) |
| **Text - Nhãn phụ** | `#64748B` | `text-slate-500` | Giờ đăng tin, địa chỉ phụ, thông số kỹ thuật |
| **Verified Badge** | `#2563EB` | `bg-blue-50 text-blue-700` | Huy hiệu đã xác thực CCCD & Bằng cấp |
| **Success / An toàn** | `#16A34A` | `bg-green-600`, `text-green-600` | Hoàn thành, đã cọc, trạng thái an toàn trong ca làm |
| **Danger / Hủy** | `#DC2626` | `bg-rose-600`, `text-rose-600` | Hủy lịch, cảnh báo dị ứng, khóa tài khoản |

### 2.2. Kiểu chữ (Typography)
- **Phông chữ mặc định:** `Be Vietnam Pro` hoặc `Inter` (hỗ trợ tiếng Việt hoàn hảo, dấu thanh rõ ràng, nét chữ mở rộng dễ đọc).
- **Quy tắc cỡ chữ dành riêng cho ứng dụng:**
  - `text-xs` (12px): **Hạn chế dùng**, chỉ dùng cho ngày giờ phụ.
  - `text-sm` (14px): Dành cho nhãn phụ, mô tả ngắn dưới ô nhập liệu.
  - `text-base` (16px): **Cỡ chữ mặc định cho toàn bộ nội dung đọc** (Body text).
  - `text-lg` (18px): Cỡ chữ ô input, nút bấm chính, nhãn form.
  - `text-xl` (20px) đến `text-2xl` (24px): Tiêu đề thẻ, tên người giữ trẻ, tổng chi phí.
  - `text-3xl` (30px) đến `text-4xl` (36px): Tiêu đề trang, trang chủ.

### 2.3. Bo góc, Đổ bóng & Đường viền (Shapes & Elevation)
- **Bo góc (Border Radius):**
  - Nút bấm, Ô nhập: `rounded-xl` (12px) - Tròn trịa vừa đủ, không góc cạnh sắc nhọn.
  - Thẻ card, Bảng biểu, Modal: `rounded-2xl` (16px) đến `rounded-3xl` (24px) - Tạo cảm giác mềm mại, ấm cúng.
- **Đổ bóng (Box Shadow):**
  - Mặc định: `shadow-sm` (`box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05)`) đi kèm viền `border border-slate-200`.
  - Hover / Thẻ nổi: `shadow-md hover:shadow-lg transition-all duration-200`.

---

## 3. THƯ VIỆN THÀNH PHẦN CHUẨN HOÁ (UI COMPONENT SPECS)

### 3.1. Nút bấm (Button Standards)
Tất cả các nút đều phải đạt chiều cao tối thiểu **48px** (`h-12`) cho thao tác chính để phụ huynh dễ bấm.

```tsx
// 1. Nút chính (Primary CTA)
<button className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm hover:shadow transition-all flex items-center justify-center gap-2">
  <CalendarCheck className="w-5 h-5" />
  Đặt Lịch Giữ Trẻ
</button>

// 2. Nút phụ (Secondary Action)
<button className="h-12 px-6 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border-2 border-slate-200 font-semibold text-base transition-all">
  Xem Đánh Giá Khác
</button>

// 3. Nút hành động thanh toán / Giữ chỗ (Accent)
<button className="h-12 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-semibold text-base shadow-sm transition-all">
  Đặt Cọc Giữ Chỗ (30%)
</button>
```

### 3.2. Ô nhập liệu (Input Fields)
Ô nhập liệu thiết kế rộng rãi, nhãn đặt phía trên (không dùng placeholder thay thế cho label vì người lớn tuổi dễ quên ngữ cảnh khi gõ).

```tsx
<div className="space-y-2">
  <label className="block text-base font-medium text-slate-800">
    Họ và tên của trẻ <span className="text-rose-500">*</span>
  </label>
  <input 
    type="text" 
    placeholder="Ví dụ: Bé Nguyễn Gia Hưng" 
    className="w-full h-12 px-4 rounded-xl border-2 border-slate-200 focus:border-teal-600 focus:ring-0 text-base text-slate-800 placeholder-slate-400 bg-white"
  />
  <p className="text-sm text-slate-500">Nhập đúng tên thường gọi để người giữ trẻ tiện xưng hô.</p>
</div>
```

### 3.3. Huy hiệu & Thẻ trạng thái (Badges & Tags)
- **Huy hiệu KYC Xác thực:**
  ```tsx
  <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-semibold bg-blue-50 text-blue-700 border border-blue-200">
    <ShieldCheck className="w-4 h-4 text-blue-600" />
    Đã xác thực hồ sơ & Bằng cấp
  </span>
  ```
- **Kỹ năng chuyên môn (Skill Tags):**
  ```tsx
  <span className="inline-flex items-center px-3 py-1 rounded-lg text-sm font-medium bg-slate-100 text-slate-800 border border-slate-200">
    Tiếng Anh giao tiếp
  </span>
  ```

---

## 4. BỐ CỤC CHUẨN TỔNG THỂ (LAYOUT ARCHITECTURE)

```
┌────────────────────────────────────────────────────────────────────────┐
│ TOP NAVIGATION BAR (Cao 72px)                                          │
│ [Logo Bông Hoa/Gia Đình]   [Tìm Người Giữ Trẻ] [Lịch Đã Đặt]   [Chuông] [Ảnh Đại Diện] │
├────────────────────────────────────────────────────────────────────────┤
│ BREADCRUMB / TIÊU ĐỀ KHU VỰC (Ví dụ: Trang chủ > Tìm kiếm > Hồ sơ)     │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│  NỘI DUNG CHÍNH (Max-width: 1280px / 7xl, Căn giữa, Padding 24px)      │
│  - Bố cục 1 cột rõ ràng cho việc đọc/đặt chỗ                            │
│  - Hoặc 2 cột (Cột lớn: 65% thông tin chính, Cột phụ: 35% Box hành động)│
│                                                                        │
├────────────────────────────────────────────────────────────────────────┤
│ CHÂN TRANG ĐƠN GIẢN (Footer): Hỗ trợ khẩn cấp, Hotline phản hồi         │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 5. ĐẶC TẢ CHI TIẾT CÁC MÀN HÌNH HỆ THỐNG

### 5.1. Phân hệ Phụ huynh (Parents Module - Next.js)

#### M1.1. Màn hình Đăng ký / Đăng nhập & Hồ sơ gia đình
- **Mục tiêu:** Thao tác đăng nhập không rườm rà (hỗ trợ OTP SĐT hoặc Google qua Supabase Auth), quản lý danh sách các bé trong gia đình.
- **Bố cục giao diện:**
  - Tab 1: Thông tin liên hệ phụ huynh (Tên, SĐT, Địa chỉ nhà mặc định).
  - Tab 2: Danh sách Hồ sơ trẻ nhỏ (Child Profile).
- **Thành phần màn hình:**
  - Thẻ thông tin từng trẻ: Nền trắng, avatar hoạt họa/ảnh bé, Tên bé, Tuổi, Nhóm máu/Dị ứng (Thẻ màu đỏ nhạt `bg-rose-50 border-rose-200` để cảnh báo), Sở thích/Tính cách.
  - Nút to: `+ Thêm hồ sơ bé mới`.
- **Điểm nhấn UX người già:** Nút "Lưu thông tin" nằm cố định nổi bật cuối trang, màu xanh ngọc, hiển thị thông báo "Đã lưu thành công" dạng banner to trên đầu trang.

#### M1.2. Màn hình Tìm kiếm & Bộ lọc nâng cao
- **Mục tiêu:** Giúp phụ huynh nhanh chóng lọc ra người giữ trẻ có kỹ năng đặc thù mà không bị quá tải tùy chọn.
- **Bố cục giao diện:** Chia làm 2 phần:
  - **Thanh lọc trên cùng / Bộ lọc nhanh:**
    - Dropdown chọn Tỉnh/Thành phố & Quận/Huyện.
    - Bộ lọc kỹ năng bằng các nút chọn to (Checkbox pill): `Tiếng Anh`, `Kèm Toán/Tiếng Việt`, `Bơi lội`, `Đàn Piano`, `Vẽ tranh`, `Chăm trẻ sơ sinh`.
    - Thanh trượt khoảng giá trực quan: Hiển thị số tiền rõ ràng bằng chữ (ví dụ: `80.000 đ - 150.000 đ / giờ`).
  - **Lưới danh sách kết quả (Card Grid):**
    - Hiển thị 2 hoặc 3 cột trên Desktop, 1 cột lớn trên Mobile/Tablet.
    - Cấu trúc từng Card:
      - Ảnh chân dung thật (bo tròn, nét mặt rõ, có tick xanh "Verified Badge").
      - Tên người giữ trẻ + Tuổi + Kinh nghiệm (ví dụ: *Cô Thu Hà - 5 năm kinh nghiệm mầm non*).
      - Đánh giá sao to vàng (`4.9 ★ (42 nhận xét)`).
      - Các thẻ kỹ năng chính (tối đa 3 thẻ nổi bật).
      - Giá dịch vụ theo giờ hiển thị to bản, màu cam đậm: `120.000 đ/giờ`.
      - Nút bấm: "Xem Hồ Sơ & Lịch Rảnh".

#### M1.3. Màn hình Xem hồ sơ chi tiết Người giữ trẻ
- **Mục tiêu:** Xây dựng lòng tin tuyệt đối về an toàn và chuyên môn.
- **Bố cục giao diện (2 cột 70/30):**
  - **Cột trái (Nội dung chính):**
    - Khu vực giới thiệu bản thân bằng video ngắn/lời chào thân thiện.
    - Bảng thông tin chứng thực: Danh sách bằng cấp (Sư phạm mầm non, Chứng chỉ sơ cấp cứu Nhi khoa, Ngoại ngữ IELTS/TOEIC...). Có ảnh chụp chứng chỉ (mở xem kích thước lớn bằng Supabase Storage preview).
    - Lịch biểu trực quan tuần này: Bảng khung giờ rảnh (màu xanh lá) và đã có lịch (màu xám nhạt).
    - Khu vực Đánh giá từ các phụ huynh khác: Phản hồi kèm sao, ngày đánh giá và nội dung chi tiết.
  - **Cột phải (Sticky Booking Card):**
    - Cố định khi cuộn trang.
    - Tóm tắt giá dịch vụ, số điện thoại tổng đài hỗ trợ.
    - Nút lớn: `Đặt Lịch Với Cô/Thầy Ngay`.

#### M1.4. Màn hình Đặt lịch dịch vụ (Booking)
- **Mục tiêu:** Quy trình từng bước rõ ràng, không làm phụ huynh hoang mang về tiền nong.
- **Tiến trình 3 bước (Stepper to bản):**
  1. *Bước 1: Chọn bé & Thời gian* -> Chọn bé nào cần chăm sóc, chọn ngày và các khung giờ bắt đầu/kết thúc.
  2. *Bước 2: Yêu cầu đặc biệt* -> Chọn kỹ năng cần kèm (ví dụ: kèm 1 tiếng đàn piano), ghi chú dặn dò ăn uống/uống thuốc.
  3. *Bước 3: Chi phí & Đặt cọc*:
     - Bảng kê chi phí minh bạch: `Tổng giờ x Đơn giá = Thành tiền`.
     - Số tiền đặt cọc giữ lịch: **30%** (Làm nổi bật số tiền cần trả trước).
     - Phương thức thanh toán: Quét mã VietQR hoặc thẻ ngân hàng (hiển thị mã QR to, hướng dẫn rõ ràng từng bước).
     - Nút xác nhận: `Tôi xác nhận thanh toán đặt cọc`.

#### M1.5. Màn hình Theo dõi nhật ký hoạt động (Daily Log Timeline)
- **Mục tiêu:** Giúp phụ huynh an tâm tuyệt đối khi đang làm việc tại cơ quan.
- **Bố cục giao diện:**
  - Dạng dòng thời gian dọc (Vertical Timeline) với các mốc giờ to rõ:
    - `08:30`: Bắt đầu ca làm - Ảnh check-in tại nhà.
    - `10:00`: Bé hoàn thành bài tập toán - Ảnh vở bài tập và bé mỉm cười.
    - `11:45`: Giờ ăn trưa - Ảnh bữa ăn và ghi chú bé ăn hết khẩu phần.
    - `12:30`: Bé bắt đầu ngủ trưa.
  - Nút gọi khẩn cấp `Hotline Khẩn / Gọi Người Giữ Trẻ` màu đỏ nổi bật ở góc phải màn hình.

#### M1.6. Màn hình Nhắn tin trực tiếp (Real-time Chat)
- **Mục tiêu:** Trao đổi thuận tiện, gửi hình ảnh/âm thanh nhanh chóng.
- **Bố cục giao diện:**
  - Cột trái: Danh sách cuộc hội thoại với người giữ trẻ kèm trạng thái "Đang trực tuyến" (chấm xanh).
  - Cột phải: Cửa sổ chat rộng rãi.
  - Cỡ chữ tin nhắn: `text-base` (16px), bong bóng chat phụ huynh màu `teal-600` (chữ trắng), tin nhắn người giữ trẻ nền trắng viền xám (`bg-white border-slate-200 text-slate-800`).
  - Hỗ trợ gửi ảnh trực tiếp (Supabase Storage) có thumbnail xem to khi bấm vào.

#### M1.7. Màn hình Đánh giá & Phản hồi
- **Mục tiêu:** Đơn giản hóa việc chấm điểm chất lượng ca làm việc.
- **Bố cục giao diện:**
  - Form nằm giữa màn hình, phân loại 3 tiêu chí chấm điểm trực quan (chọn 1 đến 5 sao to 32px):
    1. *Mức độ an toàn & Chu đáo* (⭐ ⭐ ⭐ ⭐ ⭐)
    2. *Kỹ năng chuyên môn / Hướng dẫn học tập* (⭐ ⭐ ⭐ ⭐ ⭐)
    3. *Thái độ & Đúng giờ* (⭐ ⭐ ⭐ ⭐ ⭐)
  - Ô nhập nhận xét dài có câu hỏi gợi ý: *"Cô có hòa đồng với bé không? Điểm bạn hài lòng nhất là gì?"*.
  - Nút gửi đánh giá to màu xanh teal.

---

### 5.2. Phân hệ Người giữ trẻ (Caregivers Module - Next.js)

#### M2.1. Màn hình Đăng ký chuyên môn & KYC
- **Mục tiêu:** Hướng dẫn từng bước để người giữ trẻ tải hồ sơ xác minh minh bạch.
- **Bố cục giao diện:**
  - Khối 1: Tải ảnh CCCD 2 mặt (Có khung hướng dẫn đặt thẻ ngay ngắn, báo lỗi nếu ảnh mờ).
  - Khối 2: Lựa chọn vai trò (`Chuyên giữ trẻ`, `Gia sư tiểu học`, `Huấn luyện viên bơi lội/võ thuật`, `Gia sư năng khiếu`).
  - Khối 3: Tải lên bằng cấp, chứng chỉ đại học/chứng chỉ nghề, chứng chỉ an toàn nhi khoa.
  - Trạng thái hồ sơ: Thông báo trực quan (Ví dụ: `Hồ sơ đang chờ Admin duyệt - Dự kiến 24h làm việc`).

#### M2.2. Màn hình Quản lý lịch làm việc (Smart Calendar)
- **Mục tiêu:** Giao diện lịch thông minh tuần/tháng, chạm nhẹ để bật/tắt giờ rảnh.
- **Bố cục giao diện:**
  - Chế độ xem Tuần (Mỗi cột là 1 ngày, mỗi hàng là khung giờ 1-2 tiếng).
  - Thao tác: Nhấp vào ô để đổi trạng thái giữa `Rảnh (Xanh lá)` <-> `Bận (Xám)`.
  - Khung giờ đã có khách đặt: Tự động khóa màu xanh teal đậm và ghi tên bé + địa chỉ, không thể tự ý sửa trừ khi bấm yêu cầu đổi lịch.

#### M2.3. Màn hình Quản lý yêu cầu đặt lịch
- **Mục tiêu:** Xử lý nhanh các đơn đặt lịch từ phụ huynh.
- **Bố cục giao diện:**
  - Danh sách thẻ yêu cầu mới (Pending Requests):
    - Tên phụ huynh, Địa chỉ làm việc, Tên bé, Thời gian ca làm, Mức thù lao dự kiến nhận.
    - Hai nút bấm phân biệt rõ ràng:
      - Nút Xanh: `Chấp nhận ca làm`
      - Nút Đỏ/Trắng: `Từ chối` (Bấm vào hiển thị popup chọn lý do: Bận việc đột xuất, Khoảng cách quá xa...).

#### M2.4. Màn hình Xem hồ sơ Phụ huynh & Trẻ nhỏ
- **Mục tiêu:** Giúp người giữ trẻ nắm chắc tâm lý và nhu cầu của trẻ trước khi đến nhà.
- **Bố cục giao diện:**
  - Thẻ thông tin trẻ thiết kế to rõ:
    - Mục cảnh báo đặc biệt (Allergies & Medical): Nền vàng/đỏ (Ví dụ: *Dị ứng đậu phộng, hen suyễn khi trời lạnh*).
    - Mục tiêu học tập/chơi đùa của phụ huynh: (Ví dụ: *Không cho bé xem Ipad quá 30 phút, kèm 45 phút phát âm tiếng Anh*).
  - Bản đồ Google Maps chỉ dẫn vị trí nhà kèm số điện thoại liên hệ khẩn cấp của bố/mẹ.

#### M2.5. Màn hình Cập nhật nhật ký ca làm (Daily Log Update)
- **Mục tiêu:** Cực kỳ tối giản để thao tác nhanh trên điện thoại trong khi đang chăm sóc bé.
- **Bố cục giao diện:**
  - Nút lớn `Chụp ảnh & Tải lên` nằm ngay trung tâm.
  - Các nút gán nhãn hoạt động nhanh (Quick tags): `Bữa ăn`, `Học tập`, `Vận động ngoài trời`, `Ngủ trưa`, `Vệ sinh`.
  - Ô nhập ngắn gọn 1-2 câu miêu tả.
  - Nút `Gửi nhật ký cho phụ huynh` (Phụ huynh nhận thông báo tức thì qua Next.js / Supabase Realtime).

#### M2.6. Màn hình Quản lý thu nhập & Giao dịch
- **Mục tiêu:** Minh bạch tiền bạc, tạo động lực làm việc.
- **Bố cục giao diện:**
  - 3 thẻ chỉ số (KPI Cards):
    - *Tổng thu nhập tháng này (VND)* (Số to đậm màu xanh lá).
    - *Số ca làm đã hoàn thành*.
    - *Số dư khả dụng / Đang chờ đối soát cọc*.
  - Biểu đồ cột đơn giản thể hiện doanh thu theo tuần.
  - Bảng lịch sử ca làm: Ngày giờ, tên bé, số tiền thực nhận sau phí nền tảng, trạng thái `Đã quyết toán` hoặc `Đang xử lý`.

---

### 5.3. Phân hệ Quản trị viên (Admin Module - Laravel Filament)

Do sử dụng **Laravel Filament**, giao diện sẽ tận dụng tối đa hệ sinh thái Panel Builder của Filament, nhưng được cấu hình đồng bộ bảng màu và phong cách với Next.js.

#### M3.1. Cấu hình Theme Filament đồng bộ (Filament Panel Provider)
- **Primary Color:** Cấu hình tông Teal (`Color::Teal` hoặc `#0D9488`).
- **Font:** Tích hợp `Be Vietnam Pro` hoặc `Inter` đồng bộ.
- **Brand Logo & Title:** Logo biểu trưng gia đình ấm áp.

#### M3.2. Màn hình Quản lý người dùng (User Resource)
- Bảng danh sách tài khoản hỗ trợ phân loại: `Tất cả`, `Phụ huynh`, `Người giữ trẻ`.
- Cột thông tin: Avatar, Họ tên, Email, SĐT, Vai trò, Trạng thái hoạt động, Ngày tham gia.
- Thao tác nhanh (Row Actions): `Xem chi tiết`, `Khóa tài khoản kèm lý do`, `Gửi thông báo hệ thống`.

#### M3.3. Màn hình Kiểm duyệt hồ sơ KYC (KYC Verification Resource)
- **Bố cục giao diện:** Dạng Split View (Chia đôi màn hình trực quan):
  - Bên trái: Ảnh chụp CCCD (mặt trước, mặt sau) và các file PDF/Ảnh chứng chỉ bằng cấp do ứng viên tải lên.
  - Bên phải: Form thông tin ứng viên đã điền để đối chiếu.
- **Hành động kiểm duyệt (Header Actions):**
  - Nút Xanh: `Phê duyệt & Cấp Verified Badge` (Tự động kích hoạt trạng thái tài khoản lên hệ thống).
  - Nút Đỏ: `Từ chối KYC` (Mở modal nhập lý do: Bằng cấp chưa công chứng, CCCD mờ... để gửi thông báo về tài khoản ứng viên).

#### M3.4. Màn hình Quản lý Dịch vụ & Kỹ năng (Service & Skill Taxonomy)
- Dạng bảng quản lý danh mục kỹ năng chuyên môn:
  - Tên kỹ năng (Toán, Tiếng Anh giao tiếp, Piano, Chăm trẻ sơ sinh...).
  - Nhóm danh mục (Học thuật, Thể thao, Năng khiếu nghệ thuật, Chăm sóc cơ bản).
  - Biểu tượng (Icon đại diện).
  - Trạng thái hiển thị trên bộ lọc trang chủ.

#### M3.5. Màn hình Thống kê & Báo cáo (Dashboard Widgets)
- Hàng widget đầu trang:
  - *Tổng người dùng hoạt động* (Phụ huynh / Người giữ trẻ).
  - *Số ca đặt lịch thành công trong tháng*.
  - *Tổng giá trị giao dịch dịch vụ (GMV)*.
  - *Doanh thu tiền cọc nền tảng thu được*.
- Biểu đồ đường (Line Chart Widget): Số lượng đặt lịch theo từng ngày trong tháng.
- Bảng ca làm việc gần nhất cần chú ý (những ca có đánh giá dưới 3 sao để Admin can thiệp chăm sóc khách hàng kịp thời).

---

## 6. QUY TẮC TRẢI NGHIỆM NGƯỜI DÙNG DÀNH CHO PHỤ HUYNH LỚN TUỔI

Để đảm bảo hệ thống thân thiện và phụ huynh lớn tuổi có thể sử dụng dễ dàng mà không cần con cháu hướng dẫn:

1. **Không ẩn hành động quan trọng trong menu con:**
   - Các chức năng chính như: "Tìm người giữ trẻ", "Lịch đã đặt", "Nhật ký của con" phải nằm lộ diện trên thanh điều hướng chính, không giấu trong dropdown 3 chấm.
2. **Kích thước vùng bấm (Tap Target Size):**
   - Mọi nút bấm, icon có thể nhấn đều phải có khoảng đệm tối thiểu `p-3` hoặc `h-12` (48px x 48px).
3. **Màu sắc và độ tương phản chữ:**
   - Nghiêm cấm dùng chữ màu xám nhạt (`text-slate-400` hoặc `#94A3B8`) cho nội dung văn bản quan trọng. Chỉ dùng từ `text-slate-700` trở lên để đảm bảo mắt người lớn tuổi nhìn rõ.
4. **Hạn chế thuật ngữ công nghệ:**
   - Thay vì dùng: `Filter`, `Booking ID`, `Log ca làm`, `Realtime tracking`.
   - Dùng: `Bộ lọc tìm kiếm`, `Mã lịch hẹn`, `Nhật ký chăm bé hôm nay`, `Cập nhật trực tiếp`.
5. **Cơ chế xác nhận an toàn (Safety Confirmation):**
   - Với các hành động nhạy cảm như "Hủy lịch", "Thanh toán", hệ thống luôn hiển thị hộp thoại xác nhận to bản bằng tiếng Việt với 2 lựa chọn rõ nghĩa: `Giữ lại lịch này` (Xanh) và `Đồng ý hủy` (Đỏ nhạt).