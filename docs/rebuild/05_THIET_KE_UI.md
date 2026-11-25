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
| `PaymentBox` [MỚI] | Khối thanh toán một khoản: tên khoản ("Tiền cọc 30%", "Phần còn lại", "Thanh toán toàn bộ", "Đợt 2"), số tiền to, hạn (đỏ khi < 1 giờ), checkbox "Dùng số dư ví (X đ)", ảnh VietQR **tĩnh** của tài khoản trung gian (`public/payment-qr.jpg`, hiện khi còn phải chuyển), ngân hàng / STK / chủ TK / nội dung (nút sao chép), dòng "Quét mã không tự điền số tiền và nội dung, vui lòng nhập theo thông tin bên cạnh. Quản trị viên sẽ kiểm tra và xác nhận thủ công." |
| `EscrowProgress` [MỚI] | Thanh 5 bước ngang (dọc trên mobile): *Chờ thanh toán → Đã cọc → Đã thanh toán đủ → CareNest đang giữ → Đã chuyển cho người giữ trẻ*; nhánh *Đang xử lý khiếu nại* / *Đã hoàn tiền* màu amber / slate. Icon khiên + câu "Tiền được CareNest giữ an toàn" |
| `CancelPolicyTable` [MỚI] | Bảng 3 bậc hủy (09 §5.1) với bậc hiện tại được tô nổi bật |
| `RefundDestinationPicker` [MỚI] | 2 thẻ chọn: "Hoàn vào ví CareNest (ngay lập tức)" / "Hoàn về tài khoản ngân hàng (1–3 ngày làm việc)" |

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
  - Cột 2 "Dành cho Phụ huynh": Tìm người giữ trẻ theo khu vực · Quản lý hồ sơ bé & ghi chú dị ứng · Quy trình đặt lịch & cọc 30% · CareNest giữ tiền đến khi ca hoàn thành · Theo dõi nhật ký ca làm trực tiếp.
  - Cột 3 "Dành cho Người giữ trẻ": Đăng ký chuyên môn & Tải CCCD · Khai báo thời gian làm việc & lịch nghỉ · Xem và phản hồi yêu cầu đặt lịch · Theo dõi thu nhập & sao kê ví.
  - Dòng cuối: "© 2026 CareNest — Web kết nối Phụ huynh và Người giữ trẻ." + Điều khoản dịch vụ · Chính sách bảo mật · Quy chuẩn an toàn · **Chính sách hủy lịch & hoàn tiền** (trang `/chinh-sach-huy`, hiển thị `CancelPolicyTable` và giải thích escrow). [MỚI] Hotline hỗ trợ khẩn cấp.
- Nội dung trang: `max-w-7xl mx-auto px-6 py-8`.

### 4.2. Menu theo vai trò

**Phụ huynh:** Tìm người giữ trẻ (`/parent/search`) · Hồ sơ tài khoản (`/parent/profile`) · Hồ sơ của bé (`/parent/children`) · Đơn đặt lịch (`/parent/bookings`) · Nhật ký của con (`/parent/daily-log`) · Tin nhắn (`/parent/chat`) · Đánh giá (`/parent/reviews`) · **Ví CareNest** (`/parent/wallet`) [MỚI].

**Người giữ trẻ:** Tổng quan (`/caregiver`) [MỚI] · Hồ sơ (`/caregiver/profile`) · Lịch làm việc (`/caregiver/calendar` — thời gian làm việc, lịch thực tế và ngày nghỉ; trang "Lịch nghỉ đột xuất" riêng của bản cũ được gộp vào đây) · Yêu cầu đặt lịch (`/caregiver/bookings`) · Nhật ký ca làm (`/caregiver/daily-log`) · Thu nhập & Ví (`/caregiver/earnings`) · Bảng giá dịch vụ (`/caregiver/services`) · Xác thực hồ sơ (`/caregiver/kyc`) · Tin nhắn (`/caregiver/chat`) [MỚI] · Đánh giá (`/caregiver/reviews`) [MỚI].

### 4.3. Bảo vệ route
- **Lưu phiên** (chi tiết ở 01_KIEN_TRUC §4): token Sanctum nằm trong cookie **httpOnly** `carenest_token` + cookie thường `carenest_role`. JavaScript trình duyệt **không** đọc được token.
- **Next.js `proxy.ts`** [MỚI] (Next 16 đổi tên `middleware.ts` → `proxy.ts`): vào `/parent/*` hoặc `/caregiver/*` mà không có cookie token → `/auth/login?redirect=<path>`. Sai vai trò → về trang chủ của vai trò. Ngoại lệ công khai (khách xem được, §6.1): `/parent/search`, `/parent/caregiver/[id]`, `/parent/compare`.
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
  - [MỚI] Khối nổi bật **"Tôi cần người vào…"** (đặt ngay dưới ô từ khóa, nền teal-50):
    - Chip thứ to **T2 · T3 · T4 · T5 · T6 · T7 · CN** (chọn nhiều) + nút nhanh "Ngày thường", "Cuối tuần".
    - Chọn **Buổi**: 3 thẻ to ☀ Sáng · 🌤 Chiều · 🌙 Tối — *hoặc* bấm "Chọn giờ cụ thể" để nhập Từ – Đến (bước 30 phút).
    - Checkbox "Chỉ hiện người còn trống trong 2 tuần tới".
    - Khi có lựa chọn, sắp xếp tự chuyển sang **"Phù hợp lịch nhất"**.
  - Loại dịch vụ, điểm tối thiểu, sắp xếp (Phù hợp nhất · Giá thấp → cao · Giá cao → thấp · Nhiều kinh nghiệm).
  - Đồng bộ bộ lọc lên URL query; debounce 400ms cho ô từ khóa.
- Dòng kết quả: "Tìm thấy N người giữ trẻ phù hợp".
- **Lưới thẻ** 3 cột desktop / 2 tablet / 1 mobile. Mỗi thẻ: ảnh chân dung tròn + tick xanh KYC, tên + "X năm kinh nghiệm", "4.9 ★ (42 nhận xét)", khu vực, giới thiệu 2 dòng, tối đa 3 thẻ kỹ năng, "Đơn giá từ **120.000 đ/giờ**" (orange), **chip lịch làm việc** (VD "☀ Sáng T2–T6 · 🌙 Tối T2–T6 · Cả ngày T7"), nhãn phù hợp lịch khi đã chọn "Tôi cần…" (**"✓ Phù hợp toàn bộ lịch bạn cần"** xanh, hoặc **"Phù hợp 2/3 khung"** amber + "Không rảnh: T5 tối"), nhãn xám "Tạm ngưng nhận việc" nếu có, checkbox **"So sánh"**, nút "Xem Hồ Sơ & Lịch Làm Việc" → `/parent/caregiver/{id}`.
- Khi đã tick ≥ 2 thẻ: thanh nổi dưới đáy "Đã chọn 2/3 người — **So sánh lịch**" → `/parent/compare?ids=`.
- Phân trang dưới cùng (nút to "Trang trước / Trang sau").
- Rỗng: "Chưa tìm thấy người giữ trẻ phù hợp với bộ lọc hiện tại" + "Đặt lại bộ lọc".
- Trang này **công khai** (khách chưa đăng nhập xem được); chỉ bước đặt lịch mới yêu cầu đăng nhập.

### 6.2. `/parent/caregiver/[id]` — Hồ sơ chi tiết (M1.3), 2 cột 70/30
- **Trái:** đầu hồ sơ (ảnh, tên, KYC badge "Hồ sơ đã kiểm duyệt CCCD & Bằng cấp", điểm hoặc "Chưa có đánh giá", kinh nghiệm, khu vực, lời giới thiệu) · "Kỹ năng & Môn học kèm cặp" (tên, mức độ, năm kinh nghiệm, mô tả) · "Bảng giá dịch vụ đã niêm yết" · **"Thời gian có thể làm việc"** (xem dưới) · "Đánh giá từ các phụ huynh khác" (sao, ngày, nhận xét, 3 điểm tiêu chí).
- **Phải (sticky):** giá thấp nhất ("Đơn giá theo giờ" nếu có gói THEO_GIO, nếu không "Giá từ"), hộp quyền lợi (xác thực, cọc 30%, nhật ký theo giờ), nút to **"Đặt Lịch Với Cô/Thầy Ngay"** → `/parent/booking?caregiverId={id}` (mang theo lựa chọn "Tôi cần…" nếu có), dòng "Đang nhận việc" (xanh) / "Tạm ngưng nhận việc đến dd/mm" (xám, nút đặt lịch bị khóa), hotline hỗ trợ (từ cấu hình `NEXT_PUBLIC_SUPPORT_HOTLINE`).
- 404: "Không tìm thấy hồ sơ người giữ trẻ."

**Khối "Thời gian có thể làm việc"** (dữ liệu `work_schedule` + `GET /caregivers/{id}/free-time`) [MỚI — thay "Lịch rảnh định kỳ trong tuần" của bản cũ]:

```
Thời gian có thể làm việc                         ● Đang nhận việc
"Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · CN: nghỉ"
         6h     9h     12h    15h    18h    21h   24h
Thứ 2    ··███████··············████████····      07:30–11:30, 18:00–22:00
Thứ 3    ··███████··············████████····      07:30–11:30, 18:00–22:00
 ...
Thứ 7    ····██████████████████·············      08:00–17:00
CN       Không làm việc
📝 Có thể làm tối muộn nếu báo trước 1 ngày · Cần đặt trước ít nhất 3 giờ

[ Lịch tuần ]  [ Lịch 2 tuần tới ]
```
- **Tab "Lịch tuần"** (mặc định): mỗi thứ một dòng — thanh ngang 06:00–24:00 tô **xanh lá** các khung có thể làm việc, bên phải ghi giờ bằng chữ (đọc được cả khi không nhìn thanh màu). Nếu phụ huynh đã chọn "Tôi cần…" ở trang tìm kiếm, khung cần được vẽ **viền cam** chồng lên để thấy ngay khớp hay không, kèm dòng "✓ Phù hợp 3/3 khung bạn cần".
- **Tab "Lịch 2 tuần tới"**: danh sách 14 ngày, mỗi ngày ghi giờ **còn trống thực tế** (đã trừ ca đã nhận và ngày nghỉ), VD "Thứ Ba 21/11 · Còn trống 07:30–09:00, 18:00–22:00"; ngày nghỉ ghi "Nghỉ"; ngày kín ghi "Đã kín lịch". Bấm một khoảng trống → mở trang đặt lịch với ngày giờ đó.
- Tóm tắt câu chữ luôn hiển thị phía trên (cho người lớn tuổi không quen đọc biểu đồ).
- Mobile: thanh ngang thu gọn, giờ bằng chữ xuống dòng dưới tên thứ.

### 6.3. `/parent/booking?caregiverId=&date=&from=&to=` — Đặt lịch 3 bước (M1.4)
Tải song song: hồ sơ người giữ trẻ (kèm `work_schedule`), giờ còn trống 4 tuần tới (`free-time`), danh sách bé, hồ sơ phụ huynh (lấy địa chỉ mặc định).
Stepper: **"Bé, gói & thời gian" → "Yêu cầu & dặn dò" → "Chi phí & thanh toán"**.

- **Bước 1:**
  1. "Chọn bé cần chăm sóc" — thẻ bé (tên, tuổi có hiệu chỉnh sinh nhật, "Dị ứng: …" màu đỏ). Chỉ 1 bé → chọn sẵn. Rỗng: "Chưa có hồ sơ trẻ. Thêm hồ sơ trẻ trước khi đặt lịch." + nút sang `/parent/children`.
  2. "Chọn gói dịch vụ" — mặc định gói THEO_GIO nếu có. Rỗng: "Người giữ trẻ chưa có gói dịch vụ đang hoạt động nên chưa thể đặt lịch."
  3. **"Chọn ngày"** — lịch tháng to: ngày **còn trống** nền xanh nhạt bấm được, ngày nghỉ/kín/không làm việc xám không bấm được, ngoài cửa sổ nhận đặt bị ẩn. Có dòng nhắc thời gian làm việc của người giữ trẻ (câu tóm tắt).
  4. **"Chọn giờ"** — hiện các khoảng còn trống của ngày đã chọn dạng nút (VD "07:30 – 09:00", "18:00 – 22:00"); bấm một khoảng để điền sẵn, rồi chỉnh "Giờ bắt đầu" / "Giờ kết thúc" (dropdown bước 30 phút, chỉ liệt kê giờ hợp lệ trong khoảng). Tối thiểu 1 giờ.
  5. **"Lặp lại"** — 2 thẻ chọn to: **"Chỉ một lần"** (mặc định) · **"Hàng tuần, cùng thứ và giờ"** → ô số tuần **2–12** (mặc định 8), danh sách ngày các buổi; buổi không khả dụng gạch ngang kèm lý do (từ `/bookings/quote` → `skipped`), dòng "7/8 buổi có thể đặt".
  6. "Địa chỉ chăm sóc" — textarea ≤255, điền sẵn địa chỉ hồ sơ, link "Dùng địa chỉ trong hồ sơ".
  - Tóm tắt dưới bước: "⏱ Thứ Ba 21/11 • 18:00 – 19:30 • 1,5 giờ • 8 buổi • Tạm tính 1.440.000 đ".
  - Kiểm tra trước khi sang bước 2 (liệt kê dưới tiêu đề "Vui lòng hoàn tất:"): Chọn bé cần chăm sóc. · Chọn gói dịch vụ. · Chọn ngày làm việc. · Chọn giờ bắt đầu và giờ kết thúc. · Giờ kết thúc phải sau giờ bắt đầu. · Ca làm tối thiểu 1 giờ. · Cần đặt trước ít nhất N giờ. · Khung giờ đã chọn nằm ngoài thời gian làm việc của người giữ trẻ. · Lịch định kỳ cần ít nhất 2 buổi còn trống. · Nhập địa chỉ chăm sóc trẻ.
- **Bước 2:** chip "Hoạt động mong muốn trong ca làm" (kỹ năng của người giữ trẻ, tiền tố "✓ "/"+ "); textarea "Ghi chú cho người giữ trẻ (thực đơn, thuốc men, thói quen)" ≤4000; hộp amber báo thông tin dị ứng của bé sẽ được chia sẻ cho người giữ trẻ khi họ nhận ca.
- **Bước 3 "Xác nhận thông tin & chi phí":** số liệu từ `POST /bookings/quote`.
  - Bảng chi phí: Bé · Ngày giờ · Địa chỉ · Gói dịch vụ · Đơn giá · Số lượng tính tiền · **Tổng giờ × Đơn giá = Thành tiền**.
  - **"Cách thanh toán"** (đơn lẻ) — 2 thẻ chọn to:
    - **"Đặt cọc 30% — 108.000 đ"**, phụ đề "Phần còn lại 252.000 đ trả trước giờ bắt đầu 2 giờ".
    - **"Thanh toán toàn bộ — 360.000 đ"**, phụ đề "Trả một lần, không cần nhớ trả thêm".
  - Hàng tuần: bảng các buổi (ngày, thành tiền), **"Tổng cả chuỗi"**, "Thanh toán theo đợt 4 buổi" + bảng các đợt (số tiền, hạn).
  - Hộp teal có icon khiên: *"Bạn chỉ thanh toán sau khi người giữ trẻ chấp nhận. Tiền được CareNest giữ an toàn và chỉ chuyển cho người giữ trẻ sau khi ca hoàn thành và bạn xác nhận (hoặc sau 24 giờ nếu không có khiếu nại)."*
  - **`CancelPolicyTable`** "Chính sách hủy lịch" + link "Xem chi tiết".
  - Checkbox bắt buộc: "Tôi đã đọc chính sách hủy lịch".
  - Nút orange **"Gửi yêu cầu đặt lịch"** / "Đang gửi yêu cầu...".
- Nút điều hướng: "Hủy bỏ" (bước 1), "Quay lại", "Tiếp tục".
- `ghi_chu_yeu_cau` gửi lên = `"Kỹ năng mong muốn: a, b"` + xuống dòng + ghi chú (bỏ phần trống).
- **Màn hình thành công:** "Đã gửi yêu cầu đặt lịch", "Mã lịch hẹn #id" / "Lịch định kỳ #DK id — N buổi", "Người giữ trẻ sẽ phản hồi trước <hạn phản hồi>. Khi được chấp nhận, bạn sẽ nhận thông báo để thanh toán.", tóm tắt, nút "Xem đơn của tôi" / "Tìm người giữ trẻ khác". **Không** hiển thị mã chuyển khoản ở bước này [SỬA].
- Lỗi 409 khi gửi (khung giờ vừa bị người khác đặt) → banner "Khung giờ này vừa có người đặt. Vui lòng chọn giờ khác." + tự tải lại giờ còn trống.

### 6.4. `/parent/bookings` — Đơn đặt lịch của tôi
- Nút đầu trang "Đặt lịch mới" → `/parent/search`.
- Tab: **"Đang theo dõi (n)"** (PENDING, ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION) · **"Lịch sử (n)"** (còn lại).
- [MỚI] **Thẻ lịch định kỳ** (gom các buổi cùng chuỗi, hiện ở tab "Đang theo dõi" khi chuỗi chưa kết thúc): "Lịch định kỳ #DK id · {gói} · Thứ Ba 18:00–19:30", "{người giữ trẻ} • bé {tên}", thanh tiến độ "3/8 buổi đã hoàn thành", trạng thái chuỗi (*Chờ xác nhận · Đang diễn ra · Đã dừng · Đã hủy · Hoàn thành*), `PaymentBox` của **đợt cần trả** (nội dung `DKid Dn`, hạn). Mở rộng → danh sách buổi, mỗi buổi có pill trạng thái và hành động riêng. Nút "Hủy các buổi còn lại" (ConfirmDialog liệt kê buổi được hủy / buổi giữ lại do < 24 giờ).
- Thẻ đơn lẻ: "Mã lịch hẹn #id", "{người giữ trẻ} • bé {tên}", khoảng thời gian, `StatusPill` + mô tả, địa chỉ, lý do từ chối/hủy nếu có; lưới Gói / Số lượng / Tổng tiền / Đã trả; **`EscrowProgress`**; ghi chú (giữ xuống dòng).
- **`PaymentBox`** khi có `khoan_can_tra` (cọc / toàn bộ sau khi được chấp nhận; phần còn lại trước giờ bắt đầu 2 giờ). Còn < 6 giờ đến hạn phần còn lại: banner cam đầu trang "Bạn cần thanh toán 252.000 đ trước 06:00 để giữ lịch, nếu không lịch sẽ tự hủy và mất phí hủy."
- Đơn đã hủy: dòng "Phí hủy X đ · Đã hoàn Y đ vào ví CareNest / về tài khoản ngân hàng (đang xử lý)".
- Hành động theo trạng thái (dựa trên `can[]` từ API):
  - "Xem người giữ trẻ" (luôn có).
  - "Hủy đơn" (PENDING/ACCEPTED/CONFIRMED) → gọi `cancel-preview` → `ConfirmDialog` hiển thị câu giải thích phí (09 §5.4), `CancelPolicyTable` (tô bậc hiện tại), `RefundDestinationPicker`, ô lý do; nút "Giữ lại lịch này" / "Đồng ý hủy".
  - **"Người giữ trẻ không đến"** (CONFIRMED, sau giờ bắt đầu 30 phút) → form mô tả → hoàn 100% + mở khiếu nại [MỚI].
  - "Đặt lại" (COMPLETED) → mở wizard với cùng người giữ trẻ, gói, thứ và giờ ở tuần kế tiếp [MỚI].
  - "Nhật ký ca làm" (ACCEPTED trở đi) → `/parent/daily-log?booking_id=`.
  - "Nhắn tin" → mở hội thoại.
  - WAITING_PARENT_CONFIRMATION: khối nổi bật "Ca đã kết thúc lúc HH:mm. Vui lòng xác nhận trước <hạn khiếu nại>" với 2 nút **"Xác nhận đã hoàn tất ca"** (teal — "CareNest sẽ chuyển tiền cho người giữ trẻ") và **"Báo cáo sự cố"** (viền rose) → form khiếu nại: loại (Đến trễ · Chất lượng chăm sóc · An toàn của bé · Khác), mô tả (≥ 20 ký tự), tối đa 4 ảnh; xác nhận "Tiền sẽ được giữ lại cho đến khi CareNest xử lý xong (tối đa 72 giờ)" [MỚI].
  - DISPUTED: thẻ "Đang xử lý khiếu nại #id" — trạng thái, phản hồi của người giữ trẻ, quyết định khi có [MỚI].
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

### 6.9. `/parent/reviews` — Lịch sử hợp đồng & Đánh giá (M1.7) [SỬA — chốt 11/11/2026]
- Danh sách **"Lịch sử hợp đồng"** từ `GET /contracts`: mỗi thẻ là 1 đơn lẻ đã hoàn thành hoặc 1 lịch định kỳ đã kết thúc (badge "Định kỳ · N buổi"), người giữ trẻ, gói, bé, khoảng thời gian, tổng tiền. Tab/bộ lọc **"Chờ đánh giá"** (`?chua_danh_gia=1`).
- Hợp đồng chưa đánh giá & còn hạn: nút **"Đánh giá"** + "Hạn đến dd/mm/yyyy". Đã đánh giá: hiện sao + nhận xét đã gửi, **không có nút sửa**. Hết hạn: chữ xám "Đã hết hạn đánh giá".
- Đánh giá đơn lẻ gọi `POST /bookings/{id}/review`, lịch định kỳ gọi `POST /recurring-bookings/{id}/review`.
- Form ở giữa màn hình, 3 tiêu chí sao 32px: **"Mức độ an toàn & Chu đáo"**, **"Kỹ năng chuyên môn & Hướng dẫn học tập"**, **"Thái độ & Đúng giờ"**. Hiển thị "Đánh giá chung: 4.7 / 5.0 ★".
- "Nhận xét chi tiết về người giữ trẻ" — gợi ý "Cô có hòa đồng với bé không? Điểm bạn hài lòng nhất là gì?".
- Nút teal to "Gửi Đánh Giá Ngay". Cảm ơn: "Cảm Ơn Đánh Giá Của Bạn!".

### 6.10. `/parent/compare?ids=` — So sánh lịch người giữ trẻ [MỚI]
- Tối đa 3 cột, mỗi cột một người: ảnh, tên, KYC badge, điểm ★, kinh nghiệm, khu vực, giá thấp nhất, tình trạng nhận việc.
- Hàng **"Thời gian làm việc"**: thanh ngang theo từng thứ (cùng trục giờ cho cả 3 cột để so trực tiếp). Nếu phụ huynh đã chọn "Tôi cần…", các khung cần được tô viền cam và mỗi cột ghi "✓ Phù hợp 3/3" / "Phù hợp 1/3".
- Hàng "Kỹ năng", "Gói dịch vụ & giá", "Đánh giá gần nhất".
- Dưới mỗi cột: nút **"Đặt lịch với người này"** và "Xem hồ sơ". Nút "Bỏ khỏi so sánh".
- Mobile: vuốt ngang giữa các cột, giữ cố định cột tiêu đề hàng.

### 6.11. `/parent/wallet` — Ví CareNest [MỚI]
- Thẻ số dư lớn "Số dư ví: 306.000 đ" + dòng phụ "Đang được CareNest giữ cho các lịch sắp tới: 360.000 đ".
- "Nơi nhận tiền hoàn mặc định": `RefundDestinationPicker` (`PATCH /wallet/refund-preference`).
- "Tài khoản ngân hàng của tôi" (như trang thu nhập người giữ trẻ) + nút **"Rút về ngân hàng"** (tối thiểu 10.000 đ, ConfirmDialog).
- "Lịch sử ví": danh sách biến động — icon + / −, loại bằng tiếng Việt (*Hoàn tiền đơn #12*, *Thanh toán đơn #15*, *Tiền chuyển dư*, *Rút về ngân hàng*…), số tiền (xanh / đỏ), số dư sau, ngày giờ, link đơn.
- Giải thích ngắn: "Số dư ví dùng để thanh toán các lịch hẹn sau. Bạn có thể rút về ngân hàng bất cứ lúc nào."

---

## 7. Phân hệ Người giữ trẻ (không có Footer)

### 7.1. `/caregiver` — Tổng quan [MỚI; bản cũ redirect sang profile]
- Banner trạng thái KYC (4 trạng thái, xem 7.9) với nút hành động.
- Checklist hoàn thiện hồ sơ: Ảnh & giới thiệu · Ít nhất 1 kỹ năng · Ít nhất 1 gói giá · Đã khai báo thời gian làm việc · KYC đã duyệt.
- 3 thẻ số: yêu cầu chờ xử lý (gồm yêu cầu định kỳ), ca sắp tới (7 ngày), thu nhập tháng này. Danh sách "Ca hôm nay" (lấy từ `/caregiver/calendar`), mỗi ca có nút nhanh "Bắt đầu ca" / "Ghi nhật ký".

### 7.2. `/caregiver/profile` — Hồ sơ
- Thẻ hồ sơ: avatar (tick xanh nếu VERIFIED), tên + pill KYC: "Chưa gửi hồ sơ xác thực" (slate) / "Hồ sơ đang chờ Admin duyệt (Dự kiến 24h)" (orange) / "Đã xác thực hồ sơ & Bằng cấp" (blue) / "Hồ sơ bị từ chối - Vui lòng cập nhật lại" (rose). Dòng "{X năm} kinh nghiệm • khu vực". 3 số liệu: điểm ★, "Ca đã hoàn thành", giá thấp nhất "mỗi giờ" — [SỬA] lấy từ API (bản cũ luôn = 0).
- "Giới thiệu bản thân".
- Chế độ sửa ("Thay đổi thông tin tài khoản"): Họ và tên *, Số điện thoại, "Kinh nghiệm (năm)" 0–80, "Địa chỉ làm việc chi tiết" ("Số nhà, tên đường, khu phố..."), "Tỉnh/thành phố" → "Phường/xã" (khóa đến khi chọn tỉnh: "Chọn tỉnh/thành trước"; đổi tỉnh thì xóa phường), Giới thiệu, ảnh đại diện. Thanh nút cố định cuối trang "Hủy" / "Lưu thông tin". Thành công "Đã lưu thông tin thành công!".
- **"Kỹ Năng Chuyên Môn":** nút "Thêm kỹ năng"; dòng: tên • nhóm, "N năm kinh nghiệm", pill mức độ (Chuyên nghiệp teal, Nâng cao indigo, Trung cấp blue, Cơ bản slate), nút sửa/xóa. Modal: Kỹ năng (khóa khi sửa, hiển thị "tên (nhóm)"), Mức độ, Kinh nghiệm (năm) *, Mô tả kinh nghiệm (≤2000). Rỗng: "Chưa có kỹ năng nào. Hãy thêm kỹ năng chuyên môn của bạn."
- "Địa Bàn Hoạt Động" (chip), cột phải "Thông Tin Liên Hệ" và "Truy Cập Nhanh" (Cập nhật hồ sơ KYC, Cập nhật thời gian làm việc, Xem yêu cầu mới).
- [MỚI] Thẻ **"Thời gian có thể làm việc"** ngay trong trang hồ sơ (cùng bố cục phụ huynh nhìn thấy ở 6.2, có nhãn "Phụ huynh sẽ thấy như thế này"), nút "Sửa thời gian làm việc" → `/caregiver/calendar`.

### 7.3. `/caregiver/calendar` — Lịch Làm Việc (M2.2) [SỬA]
Ba tab: **"Thời gian làm việc"** (mặc định) · **"Lịch thực tế"** · **"Ngày nghỉ"**.

**Tab "Thời gian làm việc"** — khai báo thông tin hồ sơ (`GET/PUT /caregiver/work-schedule`):

```
Tình trạng:  (●) Đang nhận việc   ( ) Tạm ngưng đến [__/__/____]

Thứ 2   [07:30 – 11:30 ✕] [18:00 – 22:00 ✕]  [+ Thêm khung]   ☐ Không làm việc
Thứ 3   [07:30 – 11:30 ✕] [18:00 – 22:00 ✕]  [+ Thêm khung]
 ...
Thứ 7   [08:00 – 17:00 ✕]                     [+ Thêm khung]
CN      Không làm việc                         [+ Thêm khung]

Thêm nhanh:  [☀ Sáng 07:00–11:30] [🌤 Chiều 13:00–17:30] [🌙 Tối 18:00–22:00] [Cả ngày 07:00–21:00]
             → áp dụng cho: [T2][T3][T4][T5][T6][T7][CN]
[ Sao chép Thứ 2 sang các ngày khác ]

Ghi chú lịch: [Có thể làm tối muộn nếu báo trước 1 ngày          ]
Nhận đặt trước tối thiểu [3] giờ · tối đa [8] tuần · Nghỉ giữa 2 ca [30] phút

Xem trước: "Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · CN: nghỉ" (49 giờ/tuần)
                                                         [ Lưu thời gian làm việc ]
```
- Thêm khung: 2 dropdown giờ bước 30 phút (00:00–24:00). Khung chồng nhau được gộp khi lưu (thông báo "Đã gộp 2 khung chồng nhau ở Thứ 3").
- Bên dưới là **xem trước đúng như phụ huynh nhìn thấy** (thanh ngang theo thứ + câu tóm tắt).
- Lưu thành công: banner "Đã cập nhật thời gian làm việc." Nếu có ca đã nhận nằm ngoài lịch mới: hộp amber "N lịch hẹn đã nhận nằm ngoài thời gian làm việc mới — các lịch hẹn này vẫn giữ nguyên." + danh sách.
- Chưa có khung nào: EmptyState "Hãy cho phụ huynh biết bạn có thể làm việc vào lúc nào." + các nút thêm nhanh.

**Tab "Lịch thực tế"** (`GET /caregiver/calendar`) — xem theo tuần, điều hướng "← Tuần trước / Tuần này / Tuần sau →":
- Desktop: 7 cột ngày, trục giờ dọc; nền xanh nhạt = thời gian làm việc; khối **teal đậm** = ca đã nhận (tên bé + phường, bấm → 7.5); khối **cam sọc** = yêu cầu chờ (bấm → Chấp nhận / Từ chối ngay tại chỗ); vùng **xám gạch chéo** = nghỉ. Mobile: danh sách theo ngày.
- Bấm vào tiêu đề ngày → "Nghỉ cả ngày"; kéo chọn một vùng giờ → "Nghỉ khung giờ này" (ConfirmDialog, báo trước số yêu cầu chờ sẽ bị từ chối tự động; trùng ca đã nhận → không cho chọn).
- Chú thích màu ở dưới.

**Tab "Ngày nghỉ"** (gộp trang lịch nghỉ cũ): form "Từ" / "Đến" (ngày, hoặc ngày + giờ), checkbox "Nghỉ cả ngày", "Lý do" (≤500), nút "Thêm ngày nghỉ"; danh sách khoảng nghỉ sắp tới (khoảng thời gian, lý do hoặc "Không có lý do", nút "Xóa"). Khi thêm: hiện số yêu cầu chờ bị từ chối tự động; trùng ca đã nhận → lỗi 422 hiển thị rõ ca bị trùng.

### 7.4. `/caregiver/bookings` — Yêu Cầu Đặt Lịch (M2.3)
- Tab: "Chờ xử lý (n)" · "Sắp tới (n)" (ACCEPTED–WAITING) · "Lịch định kỳ (n)" [MỚI] · "Lịch sử (n)". Lọc theo ngày.
- [MỚI] **Yêu cầu định kỳ** trong tab "Chờ xử lý": thẻ riêng "Yêu cầu định kỳ · {gói} · Thứ X HH:mm–HH:mm · N buổi từ dd/mm", danh sách ngày các buổi (buổi đã bị trùng đánh dấu đỏ "Sẽ bị loại"), tổng thù lao dự kiến cả chuỗi; nút **"Chấp nhận cả lịch"** / **"Từ chối"**.
- Khi chấp nhận một yêu cầu có các yêu cầu khác trùng giờ: ConfirmDialog "N yêu cầu khác cùng khung giờ sẽ được từ chối tự động."
- Thẻ (mở rộng được): avatar chữ cái đầu tên phụ huynh [SỬA: bản cũ lấy ký tự thứ 4], tên phụ huynh, "Bé: X (N tuổi) • {Thứ, d/m/yyyy} • HH:mm – HH:mm", "Thù lao 360.000 đ · Phí nền tảng 10% · **Thực nhận 324.000 đ**", pill trạng thái, nhãn thanh toán của phụ huynh (*Chờ phụ huynh thanh toán* · *Đã cọc* · *Đã thanh toán đủ — sẵn sàng* · *CareNest đang giữ* · *Đã nhận tiền*). Mở rộng: "📍 Địa chỉ làm việc", "📞 Liên hệ phụ huynh" (ẩn khi PENDING), "🎯 Kỹ năng yêu cầu" (tách từ ghi chú), "📝 Ghi chú từ phụ huynh", hạn cọc.
- Hành động:
  - PENDING: nút xanh **"Chấp nhận ca làm"** / nút trắng-đỏ **"Từ chối"** → modal "Từ chối yêu cầu" với radio lý do (03 §8.6).
  - ACCEPTED/CONFIRMED: **"Xem hồ sơ gia đình & bé"** → 7.5. CONFIRMED trong khung giờ cho phép: **"Bắt đầu ca"** — **bị khóa** nếu phụ huynh chưa thanh toán đủ, kèm dòng "Phụ huynh chưa hoàn tất thanh toán. Vui lòng chưa bắt đầu ca." [MỚI].
  - ACCEPTED/CONFIRMED: **"Hủy ca này"** (viền rose) → `cancel-preview`: "Phụ huynh sẽ được hoàn 100%." + cảnh báo đỏ nếu < 24 giờ "Hủy sát giờ sẽ được ghi nhận vào hồ sơ" + lý do bắt buộc [MỚI].
  - CONFIRMED sau giờ bắt đầu 30 phút: **"Phụ huynh không có mặt"** → chụp ảnh check-in tại địa chỉ + mô tả → nhận phí bồi thường theo chính sách [MỚI].
  - IN_PROGRESS: "Ghi nhật ký", **"Kết thúc ca"** → "Phụ huynh có 24 giờ để xác nhận. Tiền sẽ vào ví của bạn ngay khi phụ huynh xác nhận hoặc hết 24 giờ." [MỚI].
  - DISPUTED: "Phản hồi khiếu nại" (form trong 24 giờ) [MỚI].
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

### 7.7. `/caregiver/earnings` — Thu nhập & Ví (M2.6) [SỬA — gộp 2 trang cũ, dùng ví]
- 3 KPI: **"Số dư khả dụng"** (số to xanh lá, rút được ngay) · **"Đang tạm giữ"** (các ca đã nhận / đã làm chưa giải ngân — "sẽ vào ví khi ca hoàn thành") · **"Đang chờ rút"**.
- Thẻ "Tháng này": số ca hoàn thành · Thù lao gộp · Phí nền tảng (10%) · Bồi thường hủy · **Thực nhận**; chọn tháng.
- Biểu đồ cột thu nhập thực nhận theo tuần (8 tuần, Recharts).
- Thẻ "Tài khoản nhận tiền": ngân hàng, chủ TK, STK đã che (`•••• 6789`), nút "Sửa" → form 3 trường bắt buộc, "Hủy" / "Lưu thông tin". Thành công "Đã lưu tài khoản ngân hàng."
- Nút **"Rút tiền về ngân hàng"** (tắt nếu chưa có tài khoản hoặc số dư < 10.000 đ) → modal "Số tiền muốn rút" (placeholder "Tối thiểu 10.000đ", chỉ nhận số, nút "Rút toàn bộ"), kiểm tra tối thiểu 10.000 và ≤ số dư trên client; xác nhận bằng `ConfirmDialog`.
- Bảng "Thu nhập theo ca": ngày giờ, tên bé, gói, thù lao, phí, **thực nhận**, trạng thái (*Đang tạm giữ* · *Đã vào ví* · *Đang khiếu nại* · *Đã hủy — bồi thường X đ*).
- Bảng "Lịch sử ví" (biến động) và "Lệnh rút tiền" (trạng thái *Đang xử lý* / *Đã chuyển* / *Thất bại — đã hoàn lại ví*).
- Dòng giải thích: "CareNest giữ tiền của phụ huynh và chuyển vào ví của bạn sau khi ca hoàn thành. Phí nền tảng 10% đã được trừ."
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

### 7.10. Lịch nghỉ đột xuất
Đã gộp vào tab "Ngày nghỉ" của `/caregiver/calendar` (7.3). Route cũ `/caregiver/blocked-times` chuyển hướng về `/caregiver/calendar?tab=nghi`.

### 7.11. `/caregiver/chat`, `/caregiver/reviews` [MỚI]
Giống 6.8 (đổi màu bong bóng: người giữ trẻ teal) và danh sách đánh giá nhận được (`GET /reviews/mine`, điểm trung bình). [SỬA — chốt 11/11/2026] Người giữ trẻ **không** đánh giá phụ huynh.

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
