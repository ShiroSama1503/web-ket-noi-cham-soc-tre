# 05 — THIẾT KẾ GIAO DIỆN & ĐẶC TẢ MÀN HÌNH (Next.js)

> Giữ nguyên **ngôn ngữ thiết kế** của bản cũ: tông xanh ngọc ấm áp, chữ to, nút lớn, thân thiện với phụ huynh lớn tuổi.
> Phần 1–4: design system. Phần 5–8: đặc tả từng màn hình (bố cục, nhãn, trường, trạng thái, API).
> Nhãn tiếng Việt trong *nghiêng* hoặc "ngoặc kép" là văn bản hiển thị — giữ đúng câu chữ.

---

## 1. Triết lý thiết kế

- **An tâm & ấm áp:** cảm giác như một ngôi nhà an toàn, không khô cứng kiểu phần mềm.
- **Rõ ràng & tối giản:** bố cục 1 cột hoặc 2 cột (65/35 hoặc 70/30), không bảng dày đặc, không popup rối.
- **Thân thiện người lớn tuổi:**
  - Chữ ≥ 16px, không dùng font mảnh (weight ≥ 400; tiêu đề 600–700).
  - Vùng bấm tối thiểu **48px** (`h-12`, hoặc `p-3` cho icon).
  - Nhãn nút rõ nghĩa ("Gửi yêu cầu đặt lịch", không chỉ icon).
  - Phản hồi tức thì: spinner khi đang xử lý, banner xanh lá khi thành công.
  - Không dùng `text-slate-400` cho nội dung quan trọng (tối thiểu `text-slate-700`; `text-slate-500` chỉ cho nhãn phụ).
  - Chức năng chính luôn lộ trên thanh điều hướng, không giấu trong menu 3 chấm.
  - Hành động nhạy cảm (hủy lịch, thanh toán, xóa, rút tiền) luôn có **hộp thoại xác nhận** tiếng Việt với 2 nút: xanh "Giữ lại lịch này" / đỏ nhạt "Đồng ý hủy". **Không dùng `window.confirm/prompt/alert`** (bản cũ dùng — phải thay bằng modal).

## 2. Design tokens (Tailwind v4, khai báo trong `app/globals.css` bằng `@theme`)

| Vai trò | Hex | Tailwind | Dùng cho |
|---|---|---|---|
| Primary | `#0D9488` | `teal-600` | Nút chính, viền active, logo, icon |
| Primary hover | `#0F766E` | `teal-700` | Hover nút chính |
| Primary light | `#F0FDFA` | `teal-50` | Nền thẻ nổi bật, mục nav active |
| Secondary | `#EA580C` | `orange-600` | Tiền, đặt cọc, nút "Gửi yêu cầu đặt lịch", thông báo quan trọng |
| Secondary light | `#FFF7ED` | `orange-50` | Nền cảnh báo nhẹ |
| Nền trang | `#F8FAFC` | `slate-50` | `body` |
| Nền thẻ | `#FFFFFF` | `white` | Card, form, modal |
| Viền | `#E2E8F0` | `slate-200` | Viền card, đường kẻ |
| Chữ tiêu đề | `#0F172A` | `slate-900` | H1/H2, giá tiền, tên |
| Chữ thân | `#334155` | `slate-700` | Văn bản |
| Chữ phụ | `#64748B` | `slate-500` | Ngày giờ phụ, mô tả dưới input |
| Xác thực KYC | `#2563EB` | `bg-blue-50 text-blue-700 border-blue-200` | Huy hiệu "Đã xác thực hồ sơ & Bằng cấp" |
| Thành công | `#16A34A` | `green-600` / `emerald` | Hoàn thành, đã cọc, ô "Rảnh" |
| Nguy hiểm | `#DC2626` | `rose-600` | Hủy, lỗi, **cảnh báo dị ứng** (`bg-rose-50 border-rose-200`) |
| Cảnh báo | — | `amber-50/700` | Lưu ý y tế, thông báo "đang hoàn thiện" |

**Typography:** font `Be Vietnam Pro` (Google Fonts qua `next/font`, subset `vietnamese`), fallback `Inter`, system-ui. Body 16px, line-height 1.6.
`text-xs` hạn chế (chỉ ngày giờ phụ) · `text-sm` nhãn phụ · `text-base` nội dung · `text-lg` input/nút/label · `text-xl–2xl` tiêu đề thẻ, tên, tổng tiền · `text-3xl–4xl` tiêu đề trang.

**Hình khối:** nút/input `rounded-xl`; card/modal `rounded-2xl`–`rounded-3xl` + `border border-slate-200 bg-white shadow-sm`; hover `shadow-md`, `transition-all duration-200`.

**Hiệu ứng:** `.animate-fade-in-up` (translateY 16px → 0, 0.4s); `.animate-pulse-soft` (opacity 1↔0.6, 2s); `ScrollReveal` cho trang chủ (IntersectionObserver threshold 0.12, 700ms, hỗ trợ `delay`, tôn trọng `prefers-reduced-motion`). Scrollbar mảnh 6px.

**Icon:** `lucide-react`. **Định dạng số/tiền/ngày:** xem 03_NGHIEP_VU §15.

## 3. Component chuẩn (`frontend/components/ui/`)

| Component | Đặc tả |
|---|---|
| `Button` | variant `primary` (teal), `secondary` (trắng, `border-2 border-slate-200`), `accent` (orange — thanh toán/cọc), `danger` (rose), `ghost`. Size mặc định `h-12 px-6 text-base font-semibold`. Prop `loading` → spinner + chữ "Đang …" + `disabled` (chống double-submit) |
| `Input`, `Textarea`, `Select` | Label **phía trên** (không thay label bằng placeholder), dấu `*` đỏ cho bắt buộc, `h-12 rounded-xl border-2 border-slate-200 focus:border-teal-600`, mô tả `text-sm text-slate-500` bên dưới, lỗi `text-rose-600` bên dưới |
| `Card` | `rounded-3xl border border-slate-200 bg-white p-6 shadow-sm` |
| `Badge` | Pill `rounded-full px-3 py-1 text-sm font-semibold`; biến thể theo trạng thái đơn / KYC |
| `KycBadge` | `ShieldCheck` + "Đã xác thực hồ sơ & Bằng cấp" (blue) |
| `SkillTag` | `rounded-lg bg-slate-100 border-slate-200 text-sm font-medium` |
| `StatusPill` | Đọc bảng nhãn/màu trong 03_NGHIEP_VU §8.6 |
| `AllergyAlert` | Khối `bg-rose-50 border-rose-200` + icon cảnh báo, tiêu đề "Cảnh báo dị ứng & Thực phẩm kiêng cữ"; không bao giờ ẩn trong tooltip |
| `MedicalNote` | Khối `bg-amber-50 border-amber-200`, "Lưu ý bệnh nền & Y tế" |
| `ConfirmDialog` | Modal to, tiêu đề + mô tả + 2 nút; hỗ trợ ô nhập lý do |
| `Toast/Banner` | Banner xanh lá to ở đầu trang "Đã lưu thành công", tự ẩn 3–4 giây; lỗi màu rose không tự ẩn |
| `Stepper` | Thanh tiến trình to, số bước + nhãn |
| `StarRating` | Sao 32px, chọn 1–5, có nhãn số |
| `EmptyState`, `ErrorState`, `LoadingState` | Bắt buộc cho mọi màn hình lấy dữ liệu. ErrorState có nút "Thử lại" |
| `Money` | Định dạng `120.000 đ`; giá dùng `text-orange-600 font-bold` |

## 4. Bố cục & điều hướng

### 4.1. Khung chung (`app/layout.tsx`)
- `lang="vi"`, title "CareNest - Kết nối Phụ huynh & Người giữ trẻ", description "Hệ thống web kết nối phụ huynh với người giữ trẻ, gia sư và huấn luyện viên kỹ năng chuyên nghiệp, uy tín và an toàn."
- **AppTaskbar** — thanh điều hướng dọc cố định bên trái, rộng **88px**, nền trắng 95% + blur. Nội dung trang có `pl-[88px]`.
  - Trên cùng: logo trái tim teal → `/`. Mục đầu luôn là "Trang chủ".
  - Mỗi mục: icon trên, nhãn 10–12px tối đa 2 dòng; active = `bg-teal-50 text-teal-700 ring-teal-200` (khớp chính xác hoặc tiền tố + `/`).
  - Dưới cùng (đã đăng nhập): **chuông thông báo** có số chưa đọc [MỚI], avatar (2 chữ cái đầu) → trang hồ sơ, nút đăng xuất.
  - Chưa đăng nhập: icon đăng nhập; góc trên phải có 2 nút "Đăng nhập" (viền) và "Đăng ký" (teal).
  - **Mobile < 768px** [MỚI]: chuyển thành thanh tab cố định dưới đáy (5 mục chính + "Thêm") thay vì sidebar.
- **Footer** chỉ hiện ở trang công khai và phân hệ phụ huynh (không ở `/auth/*`, `/caregiver/*`):
  - Cột 1: thương hiệu + "Nền tảng kết nối Phụ huynh với Người giữ trẻ, Gia sư và Chuyên viên kỹ năng đã qua kiểm duyệt lý lịch & bằng cấp." + huy hiệu xanh "Bảo chứng an toàn & KYC minh bạch".
  - Cột 2 "Dành cho Phụ huynh": Tìm người giữ trẻ theo khu vực · Quản lý hồ sơ bé & ghi chú dị ứng · Quy trình đặt lịch & cọc 30% · Theo dõi nhật ký ca làm trực tiếp.
  - Cột 3 "Dành cho Người giữ trẻ": Đăng ký chuyên môn & Tải CCCD · Quản lý lịch rảnh / bận theo tuần · Xem và phản hồi yêu cầu đặt lịch · Theo dõi thu nhập & sao kê ví.
  - Dòng cuối: "© 2026 CareNest — Web kết nối Phụ huynh và Người giữ trẻ." + Điều khoản dịch vụ · Chính sách bảo mật · Quy chuẩn an toàn. [MỚI] Hotline hỗ trợ khẩn cấp.
- Nội dung trang: `max-w-7xl mx-auto px-6 py-8`.

### 4.2. Menu theo vai trò

**Phụ huynh:** Tìm người giữ trẻ (`/parent/search`) · Hồ sơ tài khoản (`/parent/profile`) · Hồ sơ của bé (`/parent/children`) · Đơn đặt lịch (`/parent/bookings`) · Nhật ký của con (`/parent/daily-log`) · Tin nhắn (`/parent/chat`) · Đánh giá (`/parent/reviews`).

**Người giữ trẻ:** Tổng quan (`/caregiver`) [MỚI] · Hồ sơ (`/caregiver/profile`) · Lịch làm việc (`/caregiver/calendar`) · Yêu cầu đặt lịch (`/caregiver/bookings`) · Nhật ký ca làm (`/caregiver/daily-log`) · Thu nhập (`/caregiver/earnings`) · Bảng giá dịch vụ (`/caregiver/services`) · Lịch nghỉ đột xuất (`/caregiver/blocked-times`) · Xác thực hồ sơ (`/caregiver/kyc`) · Tin nhắn (`/caregiver/chat`) [MỚI] · Đánh giá (`/caregiver/reviews`) [MỚI].

### 4.3. Bảo vệ route
- **Lưu phiên** (chi tiết ở 01_KIEN_TRUC §4): token Sanctum nằm trong cookie **httpOnly** `carenest_token` + cookie thường `carenest_role`. JavaScript trình duyệt **không** đọc được token.
- **Next.js `middleware.ts`** [MỚI]: vào `/parent/*` hoặc `/caregiver/*` mà không có cookie token → `/auth/login?redirect=<path>`. Sai vai trò → về trang chủ của vai trò.
- Mọi lời gọi API từ trình duyệt đi qua 1 helper `apiFetch()` duy nhất, gọi tới **proxy Next.js** `/api/backend/<path>`; proxy đọc cookie và gắn `Authorization: Bearer` rồi chuyển tiếp sang Laravel. Timeout 20 giây; gặp 401 thì xóa phiên và về login. Lỗi mạng → "Không kết nối được máy chủ. Vui lòng kiểm tra backend đang chạy hoặc kết nối mạng, rồi thử lại." + nút "Thử lại".
- Đây chỉ là trải nghiệm; backend vẫn kiểm tra quyền mọi request.
- Sau đăng nhập: PH → `/parent/search`, GT → `/caregiver`. `?redirect=` chỉ được dùng nếu thuộc đúng phân hệ của vai trò.
- Đăng xuất: gọi `POST /auth/logout`, xóa cookie, `window.location.replace('/')`.

---

## 5. Trang công khai & xác thực

### 5.1. Trang chủ `/`
1. **Hero** (`#gioi-thieu`, nền `home-hero.svg` dưới lớp gradient trắng):
   - Badge "100% Bảo mẫu & Gia sư xác thực CCCD & Bằng Sư Phạm".
   - H1 "Để mỗi ngày của trẻ là một ngày **lớn khôn an toàn.**" (cụm cuối màu teal).
   - Nút "Tìm Người Giữ Trẻ Ngay" → `/parent/search`; "Kênh Người Giữ Trẻ →" → `/caregiver`.
   - 3 dấu tích: "Xác thực lý lịch tư pháp", "Cọc 30% giữ lịch qua VietQR", "Theo dõi ảnh nhật ký theo giờ".
   - Thẻ bên phải "Hồ sơ nổi bật": [SỬA] hiển thị **thật** 1–3 người giữ trẻ điểm cao nhất (`GET /caregivers?per_page=3`); rỗng → "Hồ sơ người giữ trẻ sẽ xuất hiện khi dữ liệu đã được phê duyệt."
2. **Tính năng** (`#tinh-nang`): pill "Hệ sinh thái tính năng", H2 "Trải Nghiệm Toàn Diện Cho Gia Đình & Người Giữ Trẻ".
   - Thẻ "Phân Hệ Phụ Huynh" (teal) 6 ô: Tìm kiếm & Bộ lọc · Hồ sơ trẻ nhỏ · Đặt lịch & Cọc VietQR · Nhật ký hoạt động · Tin nhắn trao đổi · Đánh giá & Phản hồi.
   - Thẻ "Phân Hệ Người Giữ Trẻ" (emerald) 6 ô: Yêu cầu đặt lịch · Lịch thông minh · Hồ sơ Phụ huynh & Bé · Cập nhật nhật ký ca làm · Quản lý thu nhập · Đăng ký KYC & Bằng cấp. Mỗi ô có 1 dòng mô tả.
3. **Danh mục kỹ năng** (`#ky-nang`): "Đa dạng lĩnh vực", H2 "Danh Mục Kỹ Năng & Dịch Vụ", link "Xem tất cả người giữ trẻ →". Server component gọi `GET /skills/categories` (timeout 4s, cache 5 phút, Suspense với 3 skeleton). Mỗi thẻ: số thứ tự "01, 02…", tên, mô tả, "Tìm bảo mẫu kỹ năng này →" → `/parent/search?skill_id=<id>`. Lỗi: "Chưa tải được danh mục kỹ năng. Vui lòng thử lại sau."; rỗng: "Chưa có danh mục kỹ năng hoạt động."

### 5.2. `/auth/login`
Thẻ giữa màn hình, nền gradient teal-50 → trắng. Logo, link "Về trang chủ", H1 "Đăng nhập CareNest", phụ đề "Dành cho phụ huynh và người giữ trẻ".
- Email (placeholder "nguoigiu@email.com"), "Mật khẩu" (nút hiện/ẩn) + link "Quên mật khẩu?".
- Nút "Đăng nhập" / "Đang đăng nhập...". Dưới: "Chưa có tài khoản? Đăng ký ngay". "© CareNest — An toàn, uy tín, tận tâm".
- Lỗi theo `code`: sai thông tin "Email hoặc mật khẩu không đúng."; `EMAIL_NOT_VERIFIED` "Email chưa được xác nhận. Vui lòng kiểm tra hộp thư." + nút "Gửi lại email xác nhận"; `ACCOUNT_INACTIVE` "Tài khoản đã bị tạm khóa: <lý do>"; mạng "Không kết nối được máy chủ đăng nhập. Vui lòng kiểm tra mạng rồi thử lại."
- `?verified=1` → banner xanh "Email đã được xác nhận. Bạn có thể đăng nhập."

### 5.3. `/auth/register` — 2 bước (thanh tiến trình 2 đoạn, "Bước {n}/2")
- **Bước 1 "Thông tin cá nhân":** Họ và tên (placeholder "Nguyễn Thị An"), Email ("an.nguyen@email.com"), Số điện thoại (tel, tối đa 20), **"Vai trò sử dụng"** — [SỬA] dùng 2 thẻ chọn to có icon thay cho select: "Phụ huynh" / "Người giữ trẻ / Gia sư". Mặc định theo `?role=` hoặc phân hệ trong `?redirect=`, không có thì Phụ huynh. Thiếu trường → "Vui lòng điền đủ tất cả các trường thông tin."
- **Bước 2 "Tạo mật khẩu":** "Mật khẩu" (≥8, có chữ và số, placeholder "Ít nhất 8 ký tự"), "Xác nhận mật khẩu". Lỗi "Mật khẩu xác nhận không khớp." / "Mật khẩu phải có ít nhất 8 ký tự." Nút "← Quay lại" / "Đăng ký" ("Đang xử lý...").
- Thành công → màn hình "Đăng ký thành công!" — "Link xác nhận kích hoạt tài khoản đã được gửi đến <email>." + nút "Đến trang đăng nhập →". Hiện `warning` về số điện thoại nếu có. (Local: email nằm trong Mailpit `http://localhost:8025`.)
- Email đã tồn tại → "Email này đã được đăng ký trên hệ thống. Vui lòng đăng nhập."

### 5.4. `/auth/forgot-password` & `/auth/reset-password`
- Quên: "Quên mật khẩu" — "Nhập email để nhận liên kết đặt lại mật khẩu." Nút "Gửi liên kết đặt lại mật khẩu" / "Đang gửi...". Kết quả: "Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu." Link "Đã nhớ mật khẩu? Đăng nhập".
- Đặt lại (`?token&email`): "Đặt mật khẩu mới" — "Mật khẩu mới", "Nhập lại mật khẩu mới". Nút "Lưu mật khẩu mới" / "Đang lưu...". Thành công: "Đã đổi mật khẩu thành công. Đang chuyển tới trang đăng nhập..." (1,5 giây). Token sai/hết hạn: hộp amber "Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn." + "Gửi lại liên kết".

---

## 6. Phân hệ Phụ huynh

### 6.1. `/parent/search` — Tìm kiếm & bộ lọc (M1.2)
- Đầu trang: pill "Bộ lọc tìm kiếm thông minh", H1 "Tìm Người Giữ Trẻ & Gia Sư Kỹ Năng".
- **Bộ lọc** (gửi lên server — [SỬA] bản cũ lọc ở trình duyệt và hard-code 2 tỉnh):
  - Ô từ khóa (tên, giới thiệu, kỹ năng).
  - Dropdown **Tỉnh/Thành** → **Phường/Xã** (từ API địa giới).
  - Chip kỹ năng to dạng pill: "Tất cả" + mọi danh mục. `?skill_id=` chọn sẵn.
  - Thanh trượt khoảng giá 80.000 – 300.000 đ/giờ, bước 10.000, hiển thị bằng chữ: "80.000 đ - 150.000 đ / giờ".
  - Loại dịch vụ, điểm tối thiểu, sắp xếp (Phù hợp nhất · Giá thấp → cao · Giá cao → thấp · Nhiều kinh nghiệm).
  - Đồng bộ bộ lọc lên URL query; debounce 400ms cho ô từ khóa.
- Dòng kết quả: "Tìm thấy N người giữ trẻ phù hợp".
- **Lưới thẻ** 3 cột desktop / 2 tablet / 1 mobile. Mỗi thẻ: ảnh chân dung tròn + tick xanh KYC, tên + "X năm kinh nghiệm", "4.9 ★ (42 nhận xét)", khu vực, giới thiệu 2 dòng, tối đa 3 thẻ kỹ năng, "Đơn giá từ **120.000 đ/giờ**" (orange), nút "Xem Hồ Sơ & Lịch Rảnh" → `/parent/caregiver/{id}`.
- Phân trang dưới cùng (nút to "Trang trước / Trang sau").
- Rỗng: "Chưa tìm thấy người giữ trẻ phù hợp với bộ lọc hiện tại" + "Đặt lại bộ lọc".
- Trang này **công khai** (khách chưa đăng nhập xem được); chỉ bước đặt lịch mới yêu cầu đăng nhập.

### 6.2. `/parent/caregiver/[id]` — Hồ sơ chi tiết (M1.3), 2 cột 70/30
- **Trái:** đầu hồ sơ (ảnh, tên, KYC badge "Hồ sơ đã kiểm duyệt CCCD & Bằng cấp", điểm hoặc "Chưa có đánh giá", kinh nghiệm, khu vực, lời giới thiệu) · "Kỹ năng & Môn học kèm cặp" (tên, mức độ, năm kinh nghiệm, mô tả) · "Bảng giá dịch vụ đã niêm yết" · **"Lịch rảnh tuần này"**: lưới 7 ngày, ô rảnh xanh lá, ô đã có lịch xám nhạt (từ `booked_slots`), ngày nghỉ gạch chéo · "Đánh giá từ các phụ huynh khác" (sao, ngày, nhận xét, 3 điểm tiêu chí).
- **Phải (sticky):** giá thấp nhất ("Đơn giá theo giờ" nếu có gói THEO_GIO, nếu không "Giá từ"), hộp quyền lợi (xác thực, cọc 30%, nhật ký theo giờ), nút to **"Đặt Lịch Với Cô/Thầy Ngay"** → `/parent/booking?caregiverId={id}`, hotline hỗ trợ (từ cấu hình `NEXT_PUBLIC_SUPPORT_HOTLINE`).
- 404: "Không tìm thấy hồ sơ người giữ trẻ."

### 6.3. `/parent/booking?caregiverId=` — Đặt lịch 3 bước (M1.4)
Tải song song: hồ sơ người giữ trẻ, danh sách bé, hồ sơ phụ huynh (lấy địa chỉ mặc định).
Stepper: **"Bé, gói & giờ" → "Yêu cầu & dặn dò" → "Chi phí & cọc 30%"**.

- **Bước 1:**
  1. "Chọn bé cần chăm sóc" — thẻ bé (tên, tuổi có hiệu chỉnh sinh nhật, "Dị ứng: …" màu đỏ). Chỉ 1 bé → chọn sẵn. Rỗng: "Chưa có hồ sơ trẻ. Thêm hồ sơ trẻ trước khi đặt lịch." + nút sang `/parent/children`.
  2. "Chọn gói dịch vụ" — mặc định gói THEO_GIO nếu có. Rỗng: "Người giữ trẻ chưa có gói dịch vụ đang hoạt động nên chưa thể đặt lịch."
  3. "Chọn ngày & khung giờ" — ngày (min = hôm nay giờ VN), giờ bắt đầu/kết thúc bước 30 phút. Hiện "Lịch rảnh {Thứ X, dd/mm/yyyy}:" với các khoảng rảnh đã gộp (bấm để điền nhanh); trừ đi khoảng đã có lịch và ngày nghỉ. Không có: "Người giữ trẻ không có lịch rảnh vào ngày này. Hãy chọn ngày khác." Tóm tắt: "⏱ Ca làm 08:00 – 11:00 • 3 giờ • Tạm tính 360.000 đ".
  4. "Địa chỉ chăm sóc" — textarea ≤255, điền sẵn địa chỉ hồ sơ, link "Dùng địa chỉ trong hồ sơ".
  - Kiểm tra trước khi sang bước 2 (liệt kê dưới tiêu đề "Vui lòng hoàn tất:"): Chọn bé cần chăm sóc. · Chọn gói dịch vụ. · Chọn ngày làm việc. · Không thể đặt lịch cho ngày đã qua. · Chọn giờ bắt đầu và giờ kết thúc. · Giờ kết thúc phải sau giờ bắt đầu. · Giờ bắt đầu đã qua, vui lòng chọn giờ muộn hơn. · Khung giờ đã chọn nằm ngoài lịch rảnh của người giữ trẻ. · Nhập địa chỉ chăm sóc trẻ.
- **Bước 2:** chip "Hoạt động mong muốn trong ca làm" (kỹ năng của người giữ trẻ, tiền tố "✓ "/"+ "); textarea "Ghi chú cho người giữ trẻ (thực đơn, thuốc men, thói quen)" ≤4000; hộp amber báo thông tin dị ứng của bé sẽ được chia sẻ cho người giữ trẻ khi họ nhận ca.
- **Bước 3 "Xác nhận thông tin & chi phí":** gọi `POST /bookings/quote` để lấy số liệu server. Bảng: Bé · Thời gian · Địa chỉ · Gói dịch vụ · Đơn giá · Số lượng tính tiền · **Tổng giờ × Đơn giá = Thành tiền** · "Tiền cọc giữ chỗ (30%)" (chữ to orange) · "Còn lại thanh toán sau khi kết thúc ca". Hộp thông tin: cọc phải chuyển trong 24 giờ, chỉ được xác nhận sau khi đối soát. Nút orange **"Gửi yêu cầu đặt lịch"** / "Đang gửi yêu cầu...".
- Nút điều hướng: "Hủy bỏ" (bước 1), "Quay lại", "Tiếp tục".
- `ghi_chu_yeu_cau` gửi lên = `"Kỹ năng mong muốn: a, b"` + xuống dòng + ghi chú (bỏ phần trống).
- **Màn hình thành công:** "Đã gửi yêu cầu đặt lịch", "Mã lịch hẹn #id", tóm tắt, khối **"Thông tin chuyển khoản cọc"**: mã **VietQR** to, ngân hàng, số tài khoản (nút sao chép), chủ tài khoản, số tiền, nội dung "COC id" (nút sao chép), hạn chuyển. Hướng dẫn 3 bước: mở app ngân hàng → quét mã → kiểm tra nội dung. Ghi rõ "Chuyển khoản thủ công — hệ thống xác nhận sau khi đối soát". Nút "Xem đơn của tôi" / "Tìm người giữ trẻ khác".

### 6.4. `/parent/bookings` — Đơn đặt lịch của tôi
- Nút đầu trang "Đặt lịch mới" → `/parent/search`.
- Tab: **"Đang theo dõi (n)"** (PENDING, ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION) · **"Lịch sử (n)"** (còn lại).
- Thẻ đơn: "Mã lịch hẹn #id", "{người giữ trẻ} • bé {tên}", khoảng thời gian, `StatusPill` + mô tả, địa chỉ, lý do từ chối/hủy nếu có; lưới Gói / Số lượng / Tổng tiền / Tiền cọc (+ nhãn trạng thái cọc); ghi chú (giữ xuống dòng).
- **Khối "Chuyển khoản cọc"** khi cọc PENDING và đơn PENDING/ACCEPTED: VietQR, ngân hàng, STK, chủ TK, số tiền, nội dung, "Hạn chuyển cọc: …" (đỏ "Đã quá hạn cọc lúc …" nếu quá hạn).
- Hành động theo trạng thái (dựa trên `can[]` từ API):
  - "Xem người giữ trẻ" (luôn có).
  - "Hủy đơn" (PENDING/ACCEPTED) → `ConfirmDialog` có ô lý do, nút "Giữ lại lịch này" / "Đồng ý hủy".
  - "Nhật ký ca làm" (ACCEPTED trở đi) → `/parent/daily-log?booking_id=`.
  - "Nhắn tin" → mở hội thoại.
  - **"Xác nhận đã hoàn tất ca"** (WAITING_PARENT_CONFIRMATION) [MỚI].
  - **"Đánh giá"** (COMPLETED, chưa đánh giá) [MỚI].
- Rỗng: "Bạn chưa có đơn nào đang theo dõi." / "Chưa có đơn nào trong lịch sử."

### 6.5. `/parent/children` — Hồ sơ trẻ nhỏ (M1.1)
- H1 "Hồ sơ trẻ nhỏ trong gia đình", nút to "+ Thêm hồ sơ bé mới".
- Thẻ bé: avatar hoạt họa (👦/👧 theo giới tính), tên, "Tuổi: …", giới tính (Bé trai / Bé gái / Khác / Chưa rõ), nhóm máu, nút "Chỉnh sửa" / "Xóa". Khối `AllergyAlert` "Cảnh báo dị ứng & Thực phẩm kiêng cữ" (rỗng: "Chưa ghi nhận dị ứng."), `MedicalNote` "Lưu ý bệnh nền & Y tế" (rỗng: "Sức khỏe bình thường, không có bệnh nền."), "Tính cách / Thói quen dỗ bé", "Sở thích".
- Modal "Thêm hồ sơ bé mới" / "Chỉnh sửa hồ sơ bé": "Họ và tên của bé *" (gợi ý "Nhập đúng tên thường gọi để người giữ trẻ tiện xưng hô."), Giới tính, Ngày sinh, Nhóm máu, "Dị ứng & kiêng khem thực phẩm" (gợi ý "Cách nhau bằng dấu phẩy, VD: Đậu phộng, Hải sản"), "Lưu ý bệnh nền & Y tế", "Tính cách & thói quen sinh hoạt", "Sở thích". Nút "Hủy bỏ" / **"Lưu thông tin"** (cố định cuối modal).
- Xóa → `ConfirmDialog`; lỗi 409 hiển thị message.
- [SỬA] Rỗng: minh họa + "Chưa có hồ sơ bé nào. Thêm hồ sơ để bắt đầu đặt lịch." (bản cũ không hiển thị gì).
- Bỏ các chữ "Database" khỏi nhãn nút (bản cũ: "Tạo hồ sơ và Lưu vào Database").

### 6.6. `/parent/profile` — Hồ sơ tài khoản
- Chế độ xem: Email · Họ và tên · Số điện thoại · Địa chỉ nhà mặc định · Tỉnh/Phường (rỗng "Chưa cập nhật"); nút "Thay đổi thông tin tài khoản"; nút "Đổi mật khẩu"; nút "Đăng xuất".
- Form sửa: Email (chỉ đọc), Họ và tên *, Số điện thoại, Tỉnh/Thành → Phường/Xã, Địa chỉ chi tiết (≤255), ảnh đại diện. Nút "Hủy" / "Lưu thay đổi". Thành công: banner "Đã cập nhật hồ sơ tài khoản."

### 6.7. `/parent/daily-log` — Nhật Ký Chăm Bé Hôm Nay (M1.5)
- Chọn ca (dropdown các đơn ACCEPTED trở đi, mặc định ca đang diễn ra) + chọn ngày [SỬA: bản cũ không hoạt động].
- Pill trạng thái thật: "Đang chăm sóc bé" (IN_PROGRESS, chấm xanh nhấp nháy) / "Chưa có ca làm đang diễn ra".
- **Timeline dọc** mốc giờ to (`08:30`): nhãn loại (emoji theo loại), nội dung, ảnh thumbnail thật (bấm để xem to trong modal), "Người cập nhật: X".
- Nút đỏ nổi góc phải **"Gọi Người Giữ Trẻ"** (`tel:`) khi đơn IN_PROGRESS; nút "Nhắn tin với bảo mẫu".
- Tự cập nhật 20 giây/lần khi trang mở, nhãn "Cập nhật trực tiếp" kèm thời gian lần tải gần nhất.
- Rỗng: "Chưa có nhật ký cho ngày đã chọn."

### 6.8. `/parent/chat` — Tin nhắn (M1.6) [MỚI — bản cũ là mock]
- Cột trái: ô "Tìm người giữ trẻ...", danh sách hội thoại (ảnh, tên, chấm xanh "Đang trực tuyến", tin cuối, số chưa đọc).
- Cột phải: tiêu đề người đang chat + link đơn liên quan; bong bóng phụ huynh `bg-teal-600 text-white`, bong bóng người giữ trẻ `bg-white border-slate-200 text-slate-800`, chữ 16px; ảnh thumbnail bấm xem to.
- Ô nhập "Nhập tin nhắn dặn dò bảo mẫu...", nút gửi ảnh, nút "Gửi". Enter gửi, Shift+Enter xuống dòng.
- Mobile: danh sách và khung chat là 2 màn hình riêng.
- **Không** ghi "mã hóa đầu cuối" (bản cũ ghi sai sự thật).

### 6.9. `/parent/reviews` — Đánh giá & Phản hồi (M1.7) [MỚI — bản cũ bị tắt]
- Danh sách "Ca chờ đánh giá" (từ `/reviews/pending`) và "Đánh giá đã gửi".
- Form ở giữa màn hình, 3 tiêu chí sao 32px: **"Mức độ an toàn & Chu đáo"**, **"Kỹ năng chuyên môn & Hướng dẫn học tập"**, **"Thái độ & Đúng giờ"**. Hiển thị "Đánh giá chung: 4.7 / 5.0 ★".
- "Nhận xét chi tiết về người giữ trẻ" — gợi ý "Cô có hòa đồng với bé không? Điểm bạn hài lòng nhất là gì?".
- Nút teal to "Gửi Đánh Giá Ngay". Cảm ơn: "Cảm Ơn Đánh Giá Của Bạn!".

---

## 7. Phân hệ Người giữ trẻ (không có Footer)

### 7.1. `/caregiver` — Tổng quan [MỚI; bản cũ redirect sang profile]
- Banner trạng thái KYC (4 trạng thái, xem 7.9) với nút hành động.
- Checklist hoàn thiện hồ sơ: Ảnh & giới thiệu · Ít nhất 1 kỹ năng · Ít nhất 1 gói giá · Lịch rảnh · KYC đã duyệt.
- 3 thẻ số: yêu cầu chờ xử lý, ca sắp tới (7 ngày), thu nhập tháng này. Danh sách "Ca hôm nay".

### 7.2. `/caregiver/profile` — Hồ sơ
- Thẻ hồ sơ: avatar (tick xanh nếu VERIFIED), tên + pill KYC: "Chưa gửi hồ sơ xác thực" (slate) / "Hồ sơ đang chờ Admin duyệt (Dự kiến 24h)" (orange) / "Đã xác thực hồ sơ & Bằng cấp" (blue) / "Hồ sơ bị từ chối - Vui lòng cập nhật lại" (rose). Dòng "{X năm} kinh nghiệm • khu vực". 3 số liệu: điểm ★, "Ca đã hoàn thành", giá thấp nhất "mỗi giờ" — [SỬA] lấy từ API (bản cũ luôn = 0).
- "Giới thiệu bản thân".
- Chế độ sửa ("Thay đổi thông tin tài khoản"): Họ và tên *, Số điện thoại, "Kinh nghiệm (năm)" 0–80, "Địa chỉ làm việc chi tiết" ("Số nhà, tên đường, khu phố..."), "Tỉnh/thành phố" → "Phường/xã" (khóa đến khi chọn tỉnh: "Chọn tỉnh/thành trước"; đổi tỉnh thì xóa phường), Giới thiệu, ảnh đại diện. Thanh nút cố định cuối trang "Hủy" / "Lưu thông tin". Thành công "Đã lưu thông tin thành công!".
- **"Kỹ Năng Chuyên Môn":** nút "Thêm kỹ năng"; dòng: tên • nhóm, "N năm kinh nghiệm", pill mức độ (Chuyên nghiệp teal, Nâng cao indigo, Trung cấp blue, Cơ bản slate), nút sửa/xóa. Modal: Kỹ năng (khóa khi sửa, hiển thị "tên (nhóm)"), Mức độ, Kinh nghiệm (năm) *, Mô tả kinh nghiệm (≤2000). Rỗng: "Chưa có kỹ năng nào. Hãy thêm kỹ năng chuyên môn của bạn."
- "Địa Bàn Hoạt Động" (chip), cột phải "Thông Tin Liên Hệ" và "Truy Cập Nhanh" (Cập nhật hồ sơ KYC, Cập nhật lịch rảnh, Xem yêu cầu mới).

### 7.3. `/caregiver/calendar` — Lịch Làm Việc (M2.2)
- Lưới: cột Thứ 2 … Thứ 7, Chủ Nhật; hàng 7 ô 2 giờ 06:00–20:00.
- Ô: trắng "Trống / Bận" ↔ xanh lá "Rảnh" (bấm để đổi); teal đậm "Đã đặt" — khóa, hiển thị **tên bé + phường** của ca [MỚI].
- [MỚI] Điều hướng tuần "← Tuần trước / Tuần này / Tuần sau →" để xem ca đã đặt; lịch rảnh vẫn là mẫu lặp hàng tuần (ghi chú rõ trên giao diện).
- Chú thích: "Rảnh (có thể đặt)", "Đã có khách đặt", "Trống / Bận". Nút "Lưu lịch rảnh" / "Đang lưu...". Thành công "Đã cập nhật lịch rảnh thành công!". Ghi chú: ô đã đặt không thể đổi, liên hệ phụ huynh hoặc hỗ trợ.
- Mobile: hiển thị theo từng ngày (tab ngày) thay vì lưới 7 cột.

### 7.4. `/caregiver/bookings` — Yêu Cầu Đặt Lịch (M2.3)
- Tab: "Chờ xử lý (n)" · "Sắp tới (n)" (ACCEPTED–WAITING) · "Lịch sử (n)". Lọc theo ngày.
- Thẻ (mở rộng được): avatar chữ cái đầu tên phụ huynh [SỬA: bản cũ lấy ký tự thứ 4], tên phụ huynh, "Bé: X (N tuổi) • {Thứ, d/m/yyyy} • HH:mm – HH:mm", "Thù lao dự kiến ~X đ", pill trạng thái. Mở rộng: "📍 Địa chỉ làm việc", "📞 Liên hệ phụ huynh" (ẩn khi PENDING), "🎯 Kỹ năng yêu cầu" (tách từ ghi chú), "📝 Ghi chú từ phụ huynh", hạn cọc.
- Hành động:
  - PENDING: nút xanh **"Chấp nhận ca làm"** / nút trắng-đỏ **"Từ chối"** → modal "Từ chối yêu cầu" với radio lý do (03 §8.6).
  - ACCEPTED/CONFIRMED: **"Xem hồ sơ gia đình & bé"** → 7.5. CONFIRMED trong khung giờ cho phép: **"Bắt đầu ca"** [MỚI].
  - IN_PROGRESS: "Ghi nhật ký", **"Kết thúc ca"** [MỚI].
  - Mọi trạng thái từ ACCEPTED: "Nhắn tin".
- Lỗi tải phải hiện ErrorState (bản cũ chỉ log console).

### 7.5. `/caregiver/bookings/[id]` — Hồ sơ gia đình & bé (M2.4) [SỬA: bản cũ có 2 trang mồ côi, không link — gộp làm một]
- Tiêu đề "Ca #id • {ngày} • {giờ}".
- Khối đỏ **"⚠️ DỊ ỨNG — CHÚ Ý QUAN TRỌNG"** (danh sách dị ứng to), khối vàng lưu ý y tế, nhóm máu.
- Thẻ bé: tên, tuổi, giới tính, tính cách, sở thích; "Mục tiêu / dặn dò của phụ huynh" (ghi chú đơn).
- Thông tin phụ huynh + SĐT khẩn cấp; địa chỉ + nút **"Mở chỉ đường trên Google Maps"**; nút đỏ nổi **"Gọi phụ huynh khẩn cấp"** (`tel:`).
- Lịch sử trạng thái đơn.

### 7.6. `/caregiver/daily-log` — Nhật Ký Ca Làm (M2.5), tối ưu cho điện thoại
- "Ca làm" select: "#id · bé · {Thứ dd/mm} HH:mm–HH:mm" (rỗng: "Bạn chưa có ca làm nào đã được nhận để ghi nhật ký."). Badge nhấp nháy "Đang trong ca" khi trong giờ.
- Nút lớn trung tâm **"Chụp ảnh & Tải lên"** (`<input type="file" accept="image/*" capture="environment" multiple>`, tối đa 4, xem trước, nén ảnh phía client ≤ 1600px).
- Lưới nhãn "Chọn hoạt động" (7 loại, emoji). "Mô tả ngắn (1-2 câu)" — placeholder "Ví dụ: Bé ăn hết khẩu phần cơm và uống sữa...".
- Nút **"Gửi nhật ký cho phụ huynh"** (bật khi có ca + nhãn + mô tả). Thành công: "Đã gửi nhật ký cho phụ huynh!"
- "Gọi phụ huynh khẩn cấp" (`tel:`, hoạt động thật).
- Timeline ca: giờ, nhãn, ảnh, "Đã gửi lúc HH:mm", vạch cam "HH:mm — Hiện tại" (làm mới 60 giây). Rỗng: "Chưa có nhật ký nào cho ca này. Bắt đầu cập nhật ngay!"

### 7.7. `/caregiver/earnings` — Thu nhập & Giao dịch (M2.6) [gộp 2 trang cũ]
- 3 KPI: **"Tổng thu nhập tháng này"** (số to xanh lá) · **"Số ca đã hoàn thành"** · **"Số dư khả dụng / Đang chờ xử lý"**.
- Biểu đồ cột thu nhập theo tuần (8 tuần, Recharts).
- Thẻ "Tài khoản nhận tiền": ngân hàng, chủ TK, STK đã che (`•••• 6789`), nút "Sửa" → form 3 trường bắt buộc, "Hủy" / "Lưu thông tin". Thành công "Đã lưu tài khoản ngân hàng."
- Nút **"Rút tiền về ngân hàng"** (tắt nếu chưa có tài khoản hoặc số dư < 10.000 đ) → modal "Số tiền muốn rút" (placeholder "Tối thiểu 10.000đ", chỉ nhận số, nút "Rút toàn bộ"), kiểm tra tối thiểu 10.000 và ≤ số dư trên client; xác nhận bằng `ConfirmDialog`.
- Bảng "Lịch sử ca làm": ngày giờ, tên bé, gói, số tiền thực nhận sau phí nền tảng, trạng thái **"Đã quyết toán"** / **"Đang xử lý"**. Bảng "Lệnh rút tiền".
- Định dạng tiền thống nhất `X đ` (bản cũ trang này dùng "Xđ").

### 7.8. `/caregiver/services` — Gói dịch vụ & bảng giá
- Form: "Tên gói" * (≤180), "Loại dịch vụ" (Chăm sóc / Gia sư / Kỹ năng / Kết hợp), "Đơn vị tính" (Theo giờ / Theo buổi / Theo ngày), "Đơn giá (VND)" * (≥1, hiển thị định dạng tiền khi gõ), "Kỹ năng liên quan" (từ kỹ năng của hồ sơ) [MỚI], "Mô tả" (≤2000). Nút "Thêm gói" / "Lưu thay đổi" / "Hủy".
- Danh sách: tên, pill "Đang hoạt động" (xanh) / "Tạm tắt", giá "120.000 đ / giờ" [SỬA: bản cũ in "gio" không dấu], nút "Sửa" / "Tạm tắt" / "Bật lại".

### 7.9. `/caregiver/kyc` — Xác Thực Hồ Sơ (M2.1)
- Banner trạng thái: "Chưa nộp hồ sơ" — "Vui lòng hoàn thành xác thực để bắt đầu nhận ca làm." · "Hồ sơ đang chờ Admin duyệt" — "Dự kiến trong vòng 24 giờ làm việc" (orange) · "Đã xác thực hồ sơ & Bằng cấp" (blue) · "Hồ sơ bị từ chối" + lý do của **từng** giấy tờ bị từ chối (rose).
- **Khối 1 "Ảnh CCCD / CMND hai mặt":** "Mặt trước *", "Mặt sau *" — khung hướng dẫn đặt thẻ ngay ngắn, xem trước ảnh, kiểm tra trên client: chỉ JPG/PNG, ≤ 5 MB, cạnh ngắn ≥ 600px (báo "Ảnh quá nhỏ hoặc mờ, vui lòng chụp lại").
- **Khối 2 "Vai trò chuyên môn":** [SỬA] thay radio cũ (không được lưu) bằng nhắc nhở "Vai trò chuyên môn được thể hiện qua Kỹ năng trong hồ sơ" + link tới kỹ năng; hiển thị gợi ý 4 vai trò 👶 Chuyên giữ trẻ · 📚 Gia sư tiểu học · 🏊 Huấn luyện viên bơi lội/võ thuật · 🎨 Gia sư năng khiếu.
- **Khối 3 "Bằng cấp & Chứng chỉ":** tối đa 5 file ảnh/PDF ≤ 10 MB, mỗi file chọn loại (Bằng cấp / Chứng chỉ) và kỹ năng liên quan.
- Thanh tiến trình upload. Chỉ sửa/nộp khi NOT_SUBMITTED hoặc REJECTED. Nút "Gửi hồ sơ xác thực" bật khi có đủ 2 mặt CCCD. Thành công: "Hồ sơ đã được gửi thành công! Chúng tôi sẽ kiểm tra trong vòng 24 giờ."
- Danh sách giấy tờ đã nộp với trạng thái từng cái.
- Dòng nhắc an toàn: "Chỉ dùng dữ liệu giả khi demo."

### 7.10. `/caregiver/blocked-times` — Lịch nghỉ đột xuất
- "Đánh dấu thời gian bạn không thể nhận ca."
- Form: "Bắt đầu", "Kết thúc" (datetime-local; gửi kèm `+07:00`), checkbox "Nghỉ cả ngày" (ẩn ô giờ, chỉ chọn ngày), "Lý do" (≤500). Nút "Thêm khoảng nghỉ". Hiện `warning` nếu trùng đơn đang chờ.
- Danh sách: khoảng thời gian, lý do hoặc "Không có lý do", nút "Xóa" (ConfirmDialog).

### 7.11. `/caregiver/chat`, `/caregiver/reviews` [MỚI]
Giống 6.8 (đổi màu bong bóng: người giữ trẻ teal) và danh sách đánh giá nhận được + form đánh giá phụ huynh (1 điểm tổng + nhận xét).

---

## 8. Trạng thái bắt buộc cho mọi màn hình

| Trạng thái | Cách hiển thị |
|---|---|
| Đang tải | Skeleton cùng hình dạng nội dung (danh sách/thẻ) hoặc spinner + "Đang tải..." |
| Lỗi | `ErrorState` + `message` từ API + nút "Thử lại". Không hiển thị như danh sách rỗng |
| Rỗng | `EmptyState` với câu hướng dẫn và nút hành động tiếp theo |
| Đang gửi | Nút `loading`, khóa form, chống bấm 2 lần |
| Thành công | Banner/toast xanh lá, dữ liệu trên trang cập nhật ngay |
| Hết phiên | Về `/auth/login?redirect=…` + thông báo "Phiên đăng nhập đã hết hạn" |
| Không có quyền | Trang 403 thân thiện + nút về trang chủ vai trò |

Responsive: kiểm tra ở 375px, 768px, 1280px. Không tràn ngang; bảng chuyển thành thẻ trên mobile.
Accessibility: mọi input có label, nút icon có `aria-label`, focus ring rõ, tương phản đạt WCAG AA.
