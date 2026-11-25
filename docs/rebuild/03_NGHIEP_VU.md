# 03 — QUY TẮC NGHIỆP VỤ (Business Logic)

> Đây là tài liệu **quan trọng nhất** khi rebuild. Mọi quy tắc dưới đây được trích từ hành vi của bản cũ và bổ sung phần còn thiếu.
> Ký hiệu: **[GIỮ]** = logic bản cũ đã chạy, phải giữ nguyên · **[MỚI]** = bản cũ chưa có / chỉ là giao diện mẫu, bổ sung để hoàn thiện luồng · **[SỬA]** = bản cũ có nhưng sai/thiếu, sửa lại.
> **Backend là nơi quyết định cuối cùng.** Frontend chỉ hiển thị và kiểm tra sơ bộ.

---

## 1. Thời gian nghiệp vụ [GIỮ]

- Múi giờ nghiệp vụ: `Asia/Ho_Chi_Minh` (cấu hình `APP_BUSINESS_TIMEZONE`). DB lưu UTC (`TIMESTAMPTZ`).
- Chuỗi thời gian người dùng gửi lên **không kèm múi giờ** (VD `2026-11-20T08:00`) được hiểu là **giờ Việt Nam**. Có offset thì tôn trọng offset.
- "Thứ trong tuần" và "giờ trong ngày" khi so với thời gian làm việc luôn tính theo giờ Việt Nam. Thứ: ISO, **1 = Thứ Hai … 7 = Chủ Nhật**.
- Khi bind vào truy vấn, luôn dùng ISO-8601 có offset để không phụ thuộc timezone của session PostgreSQL.
- API trả thời gian dạng ISO-8601 có offset; frontend hiển thị `dd/MM/yyyy HH:mm` theo `vi-VN`.

Triển khai: 1 service `BusinessTime` với `parseInput()`, `toLocal()`, `toDb()`.

---

## 2. Tài khoản và vai trò

### 2.1. Ba nhóm tài khoản tách biệt [GIỮ]

| Nhóm | Bảng | Đăng nhập ở | Cơ chế |
|---|---|---|---|
| Phụ huynh `PHU_HUYNH` | `nguoi_dung` + `phu_huynh` | Next.js `/auth/login` | Laravel Sanctum Bearer token |
| Người giữ trẻ / gia sư `NGUOI_GIU_TRE` | `nguoi_dung` + `nguoi_giu_tre` | Next.js `/auth/login` | Laravel Sanctum Bearer token |
| Quản trị viên | `users` | Filament `/admin/login` | Session cookie (guard `web`) |

Một email chỉ thuộc **một** tài khoản ứng dụng và **một** vai trò. Vai trò chọn khi đăng ký, không đổi được. Tài khoản admin và tài khoản app không dùng chung bảng, không dùng chung guard.

### 2.2. Đăng ký [SỬA — thay Supabase Auth]

Input: `ho_ten` (bắt buộc ≤255), `email` (bắt buộc, unique, lưu chữ thường), `mat_khau` (≥ 8 ký tự, có chữ và số) + `mat_khau_confirmation`, `vai_tro` (`PHU_HUYNH` | `NGUOI_GIU_TRE`), `so_dien_thoai` (tùy chọn).

Trong **1 transaction**:
1. Tạo `nguoi_dung` (`trang_thai = ACTIVE`, `email_verified_at = null`).
2. Nếu `PHU_HUYNH` → tạo `phu_huynh` rỗng. Nếu `NGUOI_GIU_TRE` → tạo `nguoi_giu_tre` với `trang_thai_kyc = NOT_SUBMITTED`.
3. Gửi email xác nhận (link có chữ ký, hết hạn 60 phút) qua queue.

Số điện thoại khi đăng ký [GIỮ]: chuẩn hóa (§2.3). Nếu **sai định dạng hoặc đã có người dùng** thì **vẫn tạo tài khoản** nhưng để trống số và trả `warning`: *"Số điện thoại không hợp lệ nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ."* / *"Số điện thoại đã được tài khoản khác sử dụng nên chưa được lưu…"*. Không chặn đăng ký vì số điện thoại.

### 2.3. Chuẩn hóa số điện thoại [GIỮ]

- Bỏ khoảng trắng, dấu chấm, gạch nối, ngoặc: `"0912 345.678"` → `"0912345678"`.
- Hợp lệ khi khớp `^\+?\d{8,15}$`.
- Unique trong `nguoi_dung.so_dien_thoai` (bỏ qua chính mình khi cập nhật).
- Khi **cập nhật hồ sơ** thì sai định dạng / trùng → **422** với `errors.so_dien_thoai` (khác với đăng ký).

### 2.4. Đăng nhập / đăng xuất [MỚI]

- `POST /api/auth/login` với email + mật khẩu → trả `token` (Sanctum, tên token = `web`, hết hạn 7 ngày) + `user`.
- Từ chối khi: sai thông tin (401, thông báo chung *"Email hoặc mật khẩu không đúng."*, không tiết lộ email có tồn tại hay không), chưa xác nhận email (403, code `EMAIL_NOT_VERIFIED`, kèm nút gửi lại), `trang_thai ≠ ACTIVE` (403, code `ACCOUNT_INACTIVE`, kèm `ly_do_khoa` nếu có).
- Giới hạn 5 lần sai / phút / (email + IP) → 429.
- Cập nhật `lan_dang_nhap_cuoi`.
- `POST /api/auth/logout` thu hồi token hiện tại.
- Sau đăng nhập, frontend điều hướng theo vai trò: `PHU_HUYNH` → `/parent`, `NGUOI_GIU_TRE` → `/caregiver`. Nếu có `?next=` hợp lệ (cùng phân hệ) thì về đó.

### 2.5. Quên / đặt lại mật khẩu [MỚI — thay Supabase]

- `POST /api/auth/forgot-password` (email) → luôn trả 200 với cùng một thông báo (không lộ email tồn tại). Gửi link `FRONTEND_URL/auth/reset-password?token=…&email=…`, hết hạn 60 phút.
- `POST /api/auth/reset-password` (token, email, mat_khau, mat_khau_confirmation) → đổi mật khẩu, **thu hồi mọi token cũ**.

### 2.6. Middleware xác thực & vai trò [GIỮ ý tưởng]

Mọi endpoint riêng tư đi qua 2 lớp:
1. `auth:sanctum` — thiếu/sai/hết hạn token → **401** *"Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại."*
2. `app.role:<ROLE,...>` — kiểm tra:
   - `trang_thai ≠ ACTIVE` → **403** *"Tài khoản hiện không hoạt động."*
   - vai trò không thuộc danh sách → **403** *"Bạn không có quyền thực hiện chức năng này."*
   - Không có danh sách role → chỉ cần đăng nhập và ACTIVE.

Không bao giờ tin `user_id`, `parent_id`, `caregiver_id`, `vai_tro`, giá tiền do frontend gửi lên. Luôn lấy từ token rồi tra DB.

### 2.7. Khóa tài khoản [MỚI]

Admin (SUPER_ADMIN/ADMIN) đổi `trang_thai` sang `SUSPENDED`/`INACTIVE` bắt buộc nhập `ly_do_khoa`. Khi khóa: thu hồi toàn bộ token của user, tạo `thong_bao` loại `TAI_KHOAN_BI_KHOA`. Request tiếp theo của user bị 401 → frontend về trang đăng nhập.

---

## 3. Hồ sơ

### 3.1. Phụ huynh [GIỮ]
Sửa được: `ho_ten`, `so_dien_thoai`, `dia_chi_chi_tiet` (≤255), tỉnh/phường (tùy chọn), ảnh đại diện. `dia_chi_chi_tiet` là **địa chỉ mặc định** được điền sẵn khi đặt lịch.

### 3.2. Người giữ trẻ [GIỮ]
Sửa được: `ho_ten`, `so_dien_thoai`, `gioi_thieu` (≤5000), `kinh_nghiem_nam` (0–80), `dia_chi_lam_viec` (≤500), `tinh_thanh_id`, `phuong_xa_id`, ảnh đại diện.
- Chọn phường mà chưa chọn tỉnh → 422 *"Vui lòng chọn tỉnh/thành trước khi chọn phường/xã."*
- Phường không thuộc tỉnh → 422 *"Phường/xã không thuộc tỉnh/thành đã chọn."*

### 3.3. Kỹ năng của người giữ trẻ [GIỮ]
- Thêm: `danh_muc_ky_nang_id` (phải đang hoạt động, nếu không → 422 *"Kỹ năng này hiện không hoạt động."*), `muc_do` ∈ `CO_BAN|TRUNG_CAP|NANG_CAO|CHUYEN_NGHIEP`, `kinh_nghiem_nam` 0–80, `mo_ta_kinh_nghiem` ≤2000.
- Trùng kỹ năng đã có → 409 *"Bạn đã thêm kỹ năng này vào hồ sơ."*
- Sửa: chỉ `muc_do`, `kinh_nghiem_nam`, `mo_ta_kinh_nghiem`. [MỚI] Xóa kỹ năng: chỉ khi không có giấy tờ KYC hoặc gói giá đang hoạt động tham chiếu → nếu có thì 409.
- Hồ sơ của chính mình chỉ hiển thị kỹ năng có danh mục đang hoạt động.

Nhãn mức độ: `CO_BAN` Cơ bản · `TRUNG_CAP` Trung cấp · `NANG_CAO` Nâng cao · `CHUYEN_NGHIEP` Chuyên nghiệp.

### 3.4. Hồ sơ trẻ [GIỮ + SỬA]
- Chỉ phụ huynh sở hữu được xem/thêm/sửa/xóa. Truy cập trẻ của phụ huynh khác → **404** (không lộ sự tồn tại).
- Trường: `ho_ten` (bắt buộc ≤255), `ngay_sinh` (không ở tương lai), `gioi_tinh` (`NAM|NU|KHAC|CHUA_RO`, mặc định `CHUA_RO` [SỬA: bản cũ mặc định NAM]), `nhom_mau`, `di_ung` (nhiều mục cách nhau dấu phẩy), `tinh_cach`, `so_thich`, `luu_y_dac_biet`.
- Xóa = **soft delete** [SỬA]. Không cho xóa trẻ đang có đơn ở trạng thái hoạt động (`PENDING, ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION`) → 409 *"Bé đang có lịch hẹn chưa hoàn tất, không thể xóa hồ sơ."*
- Đơn cũ vẫn hiển thị tên trẻ đã xóa mềm.

### 3.5. Quyền xem dữ liệu nhạy cảm của trẻ [GIỮ]
Dị ứng, lưu ý y tế, tính cách chỉ trả cho:
- phụ huynh sở hữu;
- người giữ trẻ **của đúng đơn**, và chỉ khi đơn ở trạng thái `ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION, DISPUTED, COMPLETED` (`DISPUTED` để đối chiếu thông tin ca khi đang khiếu nại) [MỚI: bản cũ trả cả khi PENDING — với PENDING chỉ trả tên + tuổi + giới tính để người giữ trẻ cân nhắc nhận việc; nhóm cần chốt lại nếu muốn khác].
- Người giữ trẻ chỉ thấy **bé được đặt trong đơn đó**, không thấy các bé khác của gia đình.

---

## 4. Danh mục, tìm kiếm và hồ sơ công khai

### 4.1. Điều kiện hiển thị người giữ trẻ [GIỮ]
Chỉ hiện khi: `nguoi_dung.vai_tro = NGUOI_GIU_TRE` **và** `trang_thai = ACTIVE` **và** `trang_thai_kyc = VERIFIED`. Không thỏa → không có trong danh sách, xem chi tiết → 404 *"Không tìm thấy hồ sơ người giữ trẻ."*

### 4.2. Bộ lọc tìm kiếm
- [GIỮ] `skill_id` — có kỹ năng này. `search` — `ILIKE` trên họ tên, giới thiệu, địa chỉ làm việc.
- [MỚI] `province_id`, `ward_id`, `price_min`, `price_max` (so với giá thấp nhất trong các gói đang hoạt động), `service_type`, `min_rating`.
- [GIỮ] Sắp xếp mặc định: `diem_danh_gia_tb DESC, so_luot_danh_gia DESC`. [MỚI] `sort=price_asc|price_desc|experience|schedule_fit`.
- [MỚI] Lọc theo lịch: `need_days` (VD `2,4`), `need_part` (`SANG|CHIEU|TOI`) hoặc `need_from` / `need_to` (`HH:mm`), `free_only` (còn trống 2 tuần tới) — trả thêm `schedule_match` cho từng người (§7.4).
- [SỬA] Phân trang: `page`, `per_page` (mặc định 12, tối đa 50). Bản cũ trả toàn bộ.
- Mỗi người: `hourly_rate` = **đơn giá thấp nhất** trong các gói đang hoạt động (null nếu chưa có gói), danh sách kỹ năng, các gói giá đang hoạt động.

### 4.3. Hồ sơ chi tiết công khai [GIỮ]
Trả: thông tin hồ sơ (không email, không SĐT, không ngân hàng, không giấy tờ KYC), kỹ năng, gói giá đang hoạt động, đánh giá (mới nhất trước, kèm tên người đánh giá), **thời gian làm việc** (khung giờ từng thứ + tóm tắt §7.2, tình trạng nhận việc, ghi chú lịch, đặt trước tối thiểu/tối đa).
"Lịch 2 tuần tới" (giờ còn trống thực tế §7.3) lấy riêng qua `GET /caregivers/{id}/free-time?from=&to=` — chỉ trả khoảng thời gian, không có thông tin đơn/gia đình.
Bộ lọc & độ phù hợp lịch: §7.4.

### 4.4. Danh mục kỹ năng & địa giới [GIỮ]
- `GET /skills/categories` — chỉ `dang_hoat_dong = true`, sắp theo `nhom_ky_nang, ten`.
- `GET /locations/provinces`, `GET /locations/wards?province_id=` — chỉ bản ghi đang hoạt động, sắp theo `ten`.

Nhãn nhóm kỹ năng: `CHAM_SOC` Chăm sóc · `HOC_VAN` Học vấn · `NGOAI_NGU` Ngoại ngữ · `THE_THAO` Thể thao · `NANG_KHIEU` Năng khiếu · `KHAC` Khác.

---

## 5. KYC — xác minh người giữ trẻ

### 5.1. Trạng thái `nguoi_giu_tre.trang_thai_kyc`

```
NOT_SUBMITTED ──nộp hồ sơ──► PENDING ──admin duyệt đủ──► VERIFIED
                               │
                               └──admin từ chối 1 giấy tờ──► REJECTED ──nộp lại──► PENDING
```

### 5.2. Nộp hồ sơ [GIỮ]
- Bắt buộc: `cccd_front`, `cccd_back` — jpg/jpeg/png, **≤ 5 MB** mỗi file.
- Tùy chọn: `certificates[]` — jpg/jpeg/png/pdf, **≤ 10 MB** mỗi file. [SỬA] Bản cũ chỉ cho 1 chứng chỉ; bản mới cho **tối đa 5**, mỗi chứng chỉ có thể gắn với 1 kỹ năng (`ky_nang_nguoi_giu_tre_id`) và loại `BANG_CAP|CHUNG_CHI`.
- Chỉ nộp được khi trạng thái là `NOT_SUBMITTED` hoặc `REJECTED`. Đang `PENDING`/`VERIFIED` → 409 *"Hồ sơ KYC hiện không thể gửi lại."*
- Khi nộp lại sau REJECTED: **nộp lại toàn bộ** — xóa **tất cả** giấy tờ cũ (kể cả đã APPROVED) và file của chúng, lưu bộ mới (vẫn bắt buộc đủ 2 mặt CCCD), xóa `ly_do_huy_xac_minh`. [Chốt 11/11/2026]
- File lưu ở disk **private**: `kyc/{nguoi_giu_tre_id}/{uuid}.{ext}`. Lỗi giữa chừng → xóa các file đã lưu trong lần nộp này (rollback cả file lẫn DB).
- Thành công → `trang_thai_kyc = PENDING`, mỗi giấy tờ `trang_thai_duyet = PENDING`.

### 5.3. Duyệt hồ sơ (admin) [GIỮ]
Thực hiện từng giấy tờ, trong transaction, khóa dòng (`lockForUpdate`):
- Chỉ xử lý giấy tờ đang `PENDING`, nếu không → lỗi *"Hồ sơ này đã được xử lý trước đó."*
- **Duyệt**: `APPROVED`, ghi `admin_duyet_id`, `thoi_diem_duyet`, xóa `ly_do_tu_choi`.
- **Từ chối**: bắt buộc lý do (≤2000), `REJECTED`.
- Sau mỗi thao tác tính lại trạng thái người giữ trẻ:
  1. Có ít nhất 1 giấy tờ `REJECTED` → `REJECTED`.
  2. Ngược lại, nếu **mọi** giấy tờ đều `APPROVED` **và** có đủ `CCCD_MAT_TRUOC` + `CCCD_MAT_SAU` đã duyệt → `VERIFIED`.
  3. Còn lại → `PENDING`.
- [MỚI] Tạo `thong_bao` cho người giữ trẻ khi VERIFIED (*"Hồ sơ của bạn đã được xác minh"*) hoặc REJECTED (kèm lý do).
- [MỚI] Admin có thể **hủy xác minh** (VERIFIED → REJECTED) kèm lý do bắt buộc (≤2000) — chỉ SUPER_ADMIN/ADMIN. Lý do lưu ở `nguoi_giu_tre.ly_do_huy_xac_minh`, **không** gắn với giấy tờ nào (giấy tờ giữ nguyên trạng thái). Gửi thông báo `KYC_BI_TU_CHOI`. Người giữ trẻ phải nộp lại toàn bộ hồ sơ (§5.2). [Chốt 11/11/2026]
- Quyền duyệt/từ chối/xem file: SUPER_ADMIN, ADMIN, MODERATOR (06 §1); FINANCE và admin `is_active = false` → 403. Toàn bộ logic ở `KycService` (Filament chỉ gọi service).

### 5.4. Xem file KYC
Chỉ admin có quyền (SUPER_ADMIN, ADMIN, MODERATOR) mở được, qua **URL ký có thời hạn 60 giây** do `KycService::urlXemGiayTo()` → `PrivateFileService::signedUrl()` sinh ra, trỏ tới route `GET /api/files/private/{path}` có middleware `signed` (04 §2.14). Disk private **không** tự phục vụ file (`serve = false`), không dùng `Storage::temporaryUrl`. [Chốt 11/11/2026] Người giữ trẻ xem lại danh sách giấy tờ của mình (tên, loại, trạng thái, lý do từ chối), **không** cần xem lại ảnh.

### 5.5. Ảnh hưởng của KYC
- Chưa `VERIFIED`: không xuất hiện ở tìm kiếm, không nhận được đơn. Vẫn được chỉnh hồ sơ, kỹ năng, bảng giá, thời gian làm việc để chuẩn bị.
- Mất `VERIFIED` (bị từ chối / hủy xác minh) khi đang có đơn: **đơn đã có giữ nguyên** và vẫn chạy tiếp; chỉ chặn nhận đơn mới (§8.2 bước 3). Admin xử lý từng trường hợp nếu cần (hủy đơn & hoàn 100%). [Chốt 11/11/2026]
- Dashboard người giữ trẻ hiển thị rõ: *Chưa nộp* / *Đang chờ duyệt — dự kiến 24 giờ làm việc* / *Đã xác minh* / *Bị từ chối — xem lý do và nộp lại*.

---

## 6. Bảng giá dịch vụ [GIỮ]

- Trường: `ten_goi_dich_vu` (≤180), `loai_dich_vu` (`CHAM_SOC` Chăm sóc trẻ · `GIA_SU` Gia sư · `KY_NANG` Kỹ năng · `KET_HOP` Kết hợp), `don_vi_tinh` (`THEO_GIO` /giờ · `THEO_NGAY` /ngày · `THEO_BUOI` /buổi), `don_gia` (> 0, VND), `mo_ta` (≤2000), `danh_muc_ky_nang_id` (tùy chọn).
- Không xóa gói; chỉ bật/tắt `dang_hoat_dong`. Danh sách của mình: gói đang hoạt động trước, rồi theo tên.
- Đổi giá **không ảnh hưởng đơn đã tạo** vì đơn lưu snapshot.
- [MỚI] Nếu gói được gắn kỹ năng thì kỹ năng đó phải có trong hồ sơ của người giữ trẻ → 422.

---

## 7. Thời gian làm việc — thông tin hồ sơ của người giữ trẻ [SỬA — thay lưới lịch rảnh 2 giờ của bản cũ]

> Ý tưởng: lịch làm việc là **một phần hồ sơ**, giống kinh nghiệm hay khu vực hoạt động. Người giữ trẻ khai "tôi có thể làm việc vào những khung giờ nào"; phụ huynh nhìn vào đó để **biết nên chọn ai**: lọc theo lịch mình cần, xem độ phù hợp, so sánh lịch của nhiều người. Khi đặt, phụ huynh đề xuất ngày giờ nằm trong khung đó; người giữ trẻ chấp nhận hoặc từ chối.
> Khác bản cũ: không còn ô 2 giờ cố định 06–20h; khung giờ tự do bước 30 phút; đơn đã đặt **không khóa** lịch hồ sơ.

### 7.1. Khai báo thời gian làm việc (`lich_lam_viec`)
- Mỗi thứ (Thứ Hai … Chủ Nhật) có **0..n khung giờ**, bước 30 phút, trong khoảng 00:00–24:00, khung nằm trong 1 ngày. Thứ không có khung = "Không làm việc".
- Mẫu nhanh trên giao diện: **Sáng** 07:00–11:30 · **Chiều** 13:00–17:30 · **Tối** 18:00–22:00 · **Cả ngày** 07:00–21:00. Nút "Áp dụng cho các ngày khác" (sao chép khung của một thứ sang các thứ được chọn).
- Lưu: `PUT /caregiver/work-schedule` gửi **toàn bộ** lịch tuần `{khung_gio:[{thu, bat_dau, ket_thuc}]}`. Server:
  - kiểm tra `ket_thuc > bat_dau`, phút ∈ {00, 30} → nếu sai 422 *"Khung giờ không hợp lệ (bước 30 phút, giờ kết thúc phải sau giờ bắt đầu)."*;
  - **gộp** khung chồng/nối nhau trong cùng thứ (VD 07:00–09:00 + 08:30–11:00 → 07:00–11:00);
  - thay toàn bộ dòng cũ trong 1 transaction;
  - trả `warning` + `affected_bookings[]` nếu có đơn đã nhận (ACCEPTED trở đi) trong tương lai nằm **ngoài** lịch mới — các đơn đó **vẫn giữ nguyên**, chỉ để người giữ trẻ biết.
- Thông tin đi kèm (cột trên `nguoi_giu_tre`):
  - **Tình trạng nhận việc**: `DANG_NHAN` ("Đang nhận việc") / `TAM_NGUNG` ("Tạm ngưng nhận việc", tùy chọn đến ngày `tam_ngung_den`). Tạm ngưng → vẫn hiện trong tìm kiếm nhưng xếp cuối, có nhãn xám, **không nhận đơn mới** (422 *"Người giữ trẻ đang tạm ngưng nhận việc đến dd/mm/yyyy."*); đơn đã có không bị ảnh hưởng.
  - **Ghi chú lịch** (≤255): VD "Có thể làm tối muộn nếu báo trước 1 ngày".
  - **Đặt trước tối thiểu** `dat_truoc_toi_thieu_gio` (0–72, mặc định 3) · **Nhận đặt trước tối đa** `dat_truoc_toi_da_tuan` (1–12, mặc định 8) · **Nghỉ giữa 2 ca** `nghi_giua_ca_phut` (0–120, mặc định 30).
- Hồ sơ "đủ điều kiện nhận việc" cần ≥ 1 khung giờ (checklist ở dashboard người giữ trẻ).

### 7.2. Tóm tắt lịch để hiển thị & so sánh (`WorkScheduleService::summary`)
Từ các khung giờ, server tính sẵn để frontend chỉ hiển thị:

- **Buổi** của từng thứ: `SANG` (giao 06:00–12:00) · `CHIEU` (giao 12:00–18:00) · `TOI` (giao 18:00–24:00). Một khung có thể thuộc nhiều buổi.
- **Câu tóm tắt** gộp các thứ giống nhau, VD: *"Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · Chủ Nhật: nghỉ"*.
- **Chip ngắn** cho thẻ tìm kiếm (tối đa 3): VD *"Sáng T2–T6"*, *"Tối T2–T6"*, *"Cả ngày T7"*.
- **Tổng số giờ có thể làm/tuần** (VD *"40 giờ/tuần"*).
- Quy ước triển khai (`WorkScheduleService::tomTat`): các thứ có cùng danh sách khung được gom; dãy thứ liên tiếp ≥ 3 dùng gạch nối (*"Thứ 2 – Thứ 6"*), còn lại dùng dấu phẩy (*"Thứ 3, Thứ 5"*, *"Thứ 7, Chủ Nhật"*); nhóm **nghỉ luôn đứng cuối** câu; chưa có khung nào → *"Chưa khai báo thời gian làm việc"*. Chip: thứ có cả Sáng **và** Chiều được gom thành *"Cả ngày"*; sắp theo thứ đầu tiên rồi Sáng → Chiều → Tối → Cả ngày, lấy 3 chip đầu. `gio_ket_thuc` = 24:00 lưu đúng `'24:00:00'` (kiểu `time` của PostgreSQL chấp nhận).

### 7.3. Giờ còn trống thực tế (`WorkScheduleService::freeRanges`)
Thời gian làm việc là "có thể làm"; giờ **còn trống** của ngày D được tính:

```
khung(D)     = các khung giờ của thứ isoWeekday(D)            (giờ VN)
da_nhan(D)   = đơn ACCEPTED|CONFIRMED|IN_PROGRESS|WAITING_PARENT_CONFIRMATION trong ngày D,
               mỗi đơn nới rộng thêm nghi_giua_ca_phut ở hai đầu
nghi(D)      = lich_nghi_dot_xuat giao ngày D
con_trong(D) = khung(D) − da_nhan(D) − nghi(D)
               − [00:00, now + dat_truoc_toi_thieu_gio)       (nếu D là hôm nay/ngày mai)
chỉ tính cho D ∈ [hôm nay, hôm nay + dat_truoc_toi_da_tuan × 7]; TAM_NGUNG → rỗng
```
- `TAM_NGUNG` có `tam_ngung_den` → chỉ các ngày **≤** `tam_ngung_den` bị rỗng; không có ngày → rỗng toàn bộ. `nghi = true` khi lịch nghỉ phủ trọn ngày đó (00:00–24:00 giờ VN). Mốc đặt trước tối thiểu làm tròn **lên** phút để không bao giờ báo trống một phút đã bị chiếm.
- Dùng chung cho: hiển thị "Lịch 2 tuần tới" trên hồ sơ, bộ lọc "còn trống", gợi ý giờ trong form đặt lịch, **và** kiểm tra khi tạo/chấp nhận đơn ⇒ một nguồn duy nhất, frontend không tự tính.
- API công khai chỉ trả khoảng thời gian, **không** trả thông tin đơn/gia đình.

### 7.4. Tìm & chọn người theo lịch [MỚI]
Phụ huynh nhập **"Tôi cần người vào…"** ở trang tìm kiếm, theo một trong hai cách:
1. **Theo buổi:** chọn các thứ (T2 … CN) + buổi (Sáng / Chiều / Tối). VD "T3, T5 · Tối".
2. **Theo giờ cụ thể:** chọn các thứ + giờ từ–đến. VD "T3, T5 · 18:00–19:30".
Tùy chọn **"Chỉ hiện người còn trống trong 2 tuần tới"** (dùng §7.3 thay vì §7.1).

Độ phù hợp lịch (`schedule_match`) cho từng người:
- Mỗi cặp (thứ, buổi/khung giờ) cần là 1 "yêu cầu". Yêu cầu được đáp ứng khi khung giờ của thứ đó **phủ trọn** khung cần (theo giờ cụ thể) hoặc **giao** buổi cần (theo buổi).
- `schedule_match = {dap_ung: k, tong: n, chi_tiet: [{thu, can, dap_ung: bool}]}` — `can` là nhãn hiển thị (*"Tối"*, *"18:00–19:30"*).
- Chỉ chọn buổi/giờ mà không chọn thứ → hiểu là cả 7 thứ; chỉ chọn thứ → yêu cầu là "có làm việc" vào thứ đó (`can` = *"Có làm việc"*). Không gửi `need_*` → không có `schedule_match`.
- `free_only`: mỗi yêu cầu (thứ X) đáp ứng khi **ít nhất một** ngày thứ X trong 14 ngày tới còn khoảng trống phù hợp (theo §7.3).
- Mặc định chỉ hiện người đáp ứng ≥ 1 yêu cầu; sắp xếp **"Phù hợp lịch nhất"**: k/n giảm dần → điểm đánh giá → số lượt đánh giá. Người `TAM_NGUNG` luôn xếp cuối.
- Nhãn trên thẻ: **"✓ Phù hợp toàn bộ lịch bạn cần"** (k = n, xanh) · **"Phù hợp 2/3 khung"** (amber) kèm danh sách khung không đáp ứng.

**So sánh lịch** [MỚI]: phụ huynh tick "So sánh" trên tối đa **3** thẻ → trang so sánh hiển thị lưới tuần của từng người cạnh nhau (các khung lịch phụ huynh cần được tô viền nổi bật), cùng giá thấp nhất, điểm, kinh nghiệm, khoảng cách khu vực → nút "Đặt lịch" ở từng cột.

### 7.5. Nghỉ (`lich_nghi_dot_xuat`) [GIỮ + SỬA]
- Ba cách tạo, cùng một bảng: **Nghỉ cả ngày** (`ca_ngay = true`), **Nghỉ theo giờ** (từ–đến trong một ngày), **Nghỉ nhiều ngày** (từ ngày → đến ngày, VD nghỉ Tết). Lý do ≤500.
- Trùng với đơn **đã nhận** (`ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION`) → 422 *"Khoảng nghỉ trùng với ca đã được xác nhận."* [GIỮ]
- Trùng đơn **PENDING** → cho phép; các đơn đó tự chuyển REJECTED (SYSTEM, *"Người giữ trẻ đã báo nghỉ khung giờ này."*, ghi `lich_su_trang_thai_don` + `ly_do_tu_choi`), phụ huynh nhận thông báo `YEU_CAU_TU_DONG_TU_CHOI`. [MỚI]
- `ca_ngay = true`: tính trọn ngày giờ VN từ 00:00 ngày bắt đầu đến 24:00 ngày kết thúc (không gửi ngày kết thúc = 1 ngày). Kết thúc ≤ bắt đầu → 422; khoảng đã qua → 422 *"Khoảng nghỉ đã qua, không thể tạo."*
- Xóa khoảng nghỉ của mình (không phải của mình → 404). Danh sách chỉ hiện khoảng nghỉ chưa kết thúc.
- Hồ sơ công khai hiện ngày nghỉ sắp tới dưới dạng "Nghỉ" trong "Lịch 2 tuần tới" (không hiện lý do).

---

## 8. Đặt lịch — module trọng tâm

### 8.1. Luồng phía phụ huynh
Xem thời gian làm việc / độ phù hợp lịch của người giữ trẻ → chọn người → chọn bé → chọn **gói dịch vụ** → chọn **ngày** (chỉ những ngày còn trống được bấm) và **giờ bắt đầu–kết thúc** trong khoảng còn trống (bước 30 phút) → chọn **Một lần** hoặc **Lặp lại hàng tuần N tuần** → xác nhận địa chỉ chăm sóc → ghi chú → xem chi phí → gửi yêu cầu → nhận thông tin chuyển khoản cọc → chờ người giữ trẻ chấp nhận.

### 8.2. Kiểm tra khi tạo đơn một lần `POST /bookings` [GIỮ + SỬA]

Input: `nguoi_giu_tre_id`, `tre_nho_id`, `bang_gia_dich_vu_id`, `thoi_gian_bat_dau`, `thoi_gian_ket_thuc`, `lap_lai_so_tuan?`, `dia_chi_cham_soc?`, `ghi_chu_yeu_cau?` (≤5000).

| # | Kiểm tra | Lỗi |
|---|---|---|
| 1 | Validate kiểu dữ liệu | 422 |
| 2 | `ket_thuc > bat_dau`, cùng một ngày (giờ VN), phút ∈ {00, 30}, thời lượng ≥ `BOOKING_MIN_MINUTES` (60) [GIỮ + MỚI] | 422 *"Thời gian kết thúc phải sau thời gian bắt đầu."* / *"Ca làm phải bắt đầu và kết thúc trong cùng một ngày."* / *"Ca làm tối thiểu 1 giờ."* |
| 3 | Người giữ trẻ ACTIVE + VERIFIED [GIỮ] | 404 *"Người giữ trẻ chưa sẵn sàng nhận đặt lịch."* |
| 4 | Người giữ trẻ đang `DANG_NHAN` [MỚI] | 422 *"Người giữ trẻ đang tạm ngưng nhận việc đến dd/mm/yyyy."* |
| 5 | Bắt đầu ≥ now + `dat_truoc_toi_thieu_gio` và ≤ hôm nay + `dat_truoc_toi_da_tuan` tuần [GIỮ "không ở quá khứ" + MỚI] | 422 *"Cần đặt trước ít nhất N giờ."* / *"Người giữ trẻ chỉ nhận đặt trước tối đa N tuần."* |
| 6 | Địa chỉ chăm sóc: chuẩn hóa; trống → lấy `phu_huynh.dia_chi_chi_tiet`; vẫn trống → lỗi [GIỮ] | 422 *"Vui lòng nhập địa chỉ chăm sóc trẻ."* |
| 7 | Trẻ thuộc phụ huynh hiện tại, chưa xóa [GIỮ] | 404 *"Không tìm thấy hồ sơ trẻ thuộc tài khoản."* |
| 8 | Gói giá thuộc người giữ trẻ và đang hoạt động [GIỮ] | 422 *"Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động."* |
| 9 | Khoảng đặt **nằm trọn trong một khung giờ làm việc** của thứ đó [GIỮ ý tưởng "phủ kín lịch rảnh"] | 422 *"Khung giờ này nằm ngoài thời gian làm việc của người giữ trẻ."* |
| 10 | Không giao lịch nghỉ [GIỮ] | 409 *"Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ."* |
| 11 | Không giao đơn đã nhận, tính cả `nghi_giua_ca_phut` [GIỮ + MỚI] | 409 *"Khung giờ này đã có ca được xác nhận."* / *"Người giữ trẻ cần ít nhất N phút giữa hai ca."* |
| 12 | Bé không có đơn hoạt động khác giao giờ [MỚI] | 409 *"Bé đã có lịch hẹn khác trong khung giờ này."* |
| 13 | Phụ huynh không có đơn PENDING trùng (cùng người giữ trẻ, cùng bé, giao giờ) [MỚI] | 409 *"Bạn đã gửi yêu cầu cho khung giờ này."* |

Vì các khung giờ của một thứ đã được gộp (§7.1), kiểm tra #9 chỉ cần tìm **một** khung chứa trọn `[bat_dau, ket_thuc]` — không cần thuật toán phủ nhiều ô như bản cũ.

Quy ước triển khai (`BookingService`, `BookingAvailability`):
- #2: giờ không theo bước 30 phút → 422 *"Giờ đặt lịch phải theo bước 30 phút (VD 08:00, 08:30)."*; ca được phép kết thúc đúng 24:00 (00:00 ngày hôm sau).
- #5: nếu `dat_truoc_toi_thieu_gio = 0` thông báo là *"Không thể đặt lịch cho thời điểm đã qua."*. Thêm: hạn phản hồi `min(now + 24h, bắt đầu − 2h)` phải còn ở tương lai, nếu không → 422 *"Cần đặt trước ít nhất 2 giờ để người giữ trẻ kịp phản hồi."*
- #13 được kiểm tra **trước** #12 (đơn PENDING trùng của chính phụ huynh cũng là "đơn hoạt động" của bé) để báo đúng lý do.
- Tạo đơn khóa dòng `phu_huynh` rồi `nguoi_giu_tre` (thứ tự cố định) và chạy lại toàn bộ kiểm tra bên trong transaction.
- Chuỗi: buổi bị bỏ qua mang đúng thông báo lỗi của bước không đạt (`skipped[].ly_do`); `so_thu_tu_buoi` đánh số liên tục trên các buổi hợp lệ; 422 `CHUOI_KHONG_DU_BUOI` kèm `skipped[]`.

### 8.3. Đặt lặp lại hàng tuần (`lich_dinh_ky`) [MỚI]
Dành cho gia sư, lớp kỹ năng, trông trẻ cố định (VD "Kèm Toán mỗi Thứ Ba 18:00–19:30 trong 8 tuần").

- Input thêm: `lap_lai_so_tuan` (2–12). Buổi k (k = 1..N) có ngày = ngày đầu + 7×(k−1), cùng giờ, cùng gói.
- Server chạy kiểm tra #2–#13 cho **từng buổi** (#5 áp dụng cho buổi đầu; các buổi sau được phép vượt `dat_truoc_toi_da_tuan` vì người giữ trẻ đồng ý cả chuỗi). Buổi không đạt bị **bỏ qua**, trả `skipped[] = {ngay, ly_do}`. Còn < 2 buổi hợp lệ → 422 *"Lịch định kỳ cần ít nhất 2 buổi còn trống."*
- `POST /bookings/quote` trả trước danh sách buổi hợp lệ / bị bỏ qua để phụ huynh xem **trước khi gửi**.
- Trong 1 transaction: tạo `lich_dinh_ky` (`CHO_XAC_NHAN`) + N đơn `don_dat_lich` PENDING (`so_thu_tu_buoi`, `dot_thanh_toan = ceil(k/4)`) + lịch sử từng đơn. Yêu cầu thanh toán đợt 1 tạo khi người giữ trẻ chấp nhận chuỗi (09 §7).
- **Người giữ trẻ chấp nhận / từ chối cả chuỗi** bằng 1 thao tác:
  - Chấp nhận → kiểm tra lại #9–#11 từng buổi; buổi không còn hợp lệ (hoặc đã qua giờ bắt đầu) → REJECTED (SYSTEM, *"Trùng lịch tại thời điểm chấp nhận."*); các buổi còn lại → ACCEPTED; chuỗi → `DANG_HIEU_LUC` (không còn buổi nào → `DA_TU_CHOI`). Hạn đợt đầu tiên còn buổi = `min(chấp nhận + 24h, buổi đầu của đợt − 2h)`, các đợt sau = buổi đầu của đợt − 48h (ghi vào `han_thanh_toan_coc` của từng buổi).
  - Từ chối → mọi buổi REJECTED, chuỗi `DA_TU_CHOI`.
- **Thanh toán toàn bộ theo đợt 4 buổi**, chia escrow về từng buổi, hạn đợt và quá hạn: **09 §7**.
- Người giữ trẻ đổi thời gian làm việc sau đó **không** ảnh hưởng các buổi đã tạo.
- Chuỗi → `HOAN_THANH` khi mọi buổi ở trạng thái kết thúc và có ≥1 COMPLETED.

### 8.4. Tính tiền [GIỮ]
- Áp dụng cho **từng buổi**.
- `so_luong_tinh_tien` = `THEO_GIO` ? `round(số_phút / 60, 2)` : `1` (THEO_NGAY, THEO_BUOI tính 1 đơn vị cho 1 ca).
- `tong_tien` = `round(so_luong × don_gia)`.
- `ty_le_coc` = **30** (%) — cấu hình `BOOKING_DEPOSIT_PERCENT`, phải nằm trong 20–30. `tien_coc` = `round(tong_tien × ty_le_coc / 100)`.
- [MỚI] `phuong_thuc_thanh_toan` = `COC` | `TOAN_BO` (phụ huynh chọn; chuỗi định kỳ luôn trả toàn bộ theo đợt) — 09 §2.
- [MỚI] `ty_le_phi_nen_tang` = `PLATFORM_FEE_PERCENT` tại thời điểm tạo (snapshot, mặc định 10); `phi_nen_tang` và `tien_nguoi_giu_tre_nhan` tính sẵn để hiển thị — 09 §6.1.
- Hạn thanh toán: tính **khi người giữ trẻ chấp nhận** — 09 §2.1.
- Snapshot: `ten_goi_dich_vu`, `loai_dich_vu`, `don_vi_tinh`, `don_gia` copy vào đơn.
- Frontend chỉ hiển thị số liệu do `POST /bookings/quote` trả về, ghi *"Số tiền cuối cùng do hệ thống xác nhận"*.

### 8.5. Tạo đơn — trong 1 transaction [GIỮ + SỬA]
1. Insert `don_dat_lich` trạng thái `PENDING`, `trang_thai_tam_giu = CHUA_THANH_TOAN`.
2. Insert `lich_su_trang_thai_don` (`null → PENDING`, `USER`, lý do *"Phụ huynh tạo yêu cầu đặt lịch."*).
3. [SỬA] **Không** tạo giao dịch cọc lúc này. Yêu cầu thanh toán (giao dịch PENDING + nội dung chuyển khoản + hạn) được tạo **khi người giữ trẻ chấp nhận** (09 §2.1) — tránh phụ huynh chuyển tiền rồi bị từ chối.
4. [MỚI] `thong_bao` cho người giữ trẻ: *"Bạn có yêu cầu đặt lịch mới"* / *"Bạn có yêu cầu lịch định kỳ mới"*.

Response 201: `booking_id` (hoặc `series_id` + `booking_ids` + `skipped`), `phuong_thuc_thanh_toan`, `payment: null` và thông điệp *"Đã gửi yêu cầu. Bạn sẽ được thông báo để thanh toán khi người giữ trẻ chấp nhận."*

### 8.6. Máy trạng thái đơn

```
                 người giữ trẻ từ chối / hết hạn phản hồi
        ┌──────────────────────────────────────────► REJECTED / CANCELLED
        │
 PENDING ──chấp nhận──► ACCEPTED ──cọc hoặc toàn bộ vào escrow──► CONFIRMED
                           │                                         │ (đủ 100% tiền) "Bắt đầu ca"
                           │ hủy / quá hạn thanh toán                 ▼
                           ▼                                    IN_PROGRESS
                       CANCELLED ◄── hủy (theo biểu phí 09 §5) ──┘    │ "Kết thúc ca"
                                     không trả phần còn lại            ▼
                                     vắng mặt                WAITING_PARENT_CONFIRMATION
                                                              │ xác nhận / hết 24h      │ "Báo cáo sự cố"
                                                              ▼                         ▼
                                                    COMPLETED (giải ngân)  ◄──admin──  DISPUTED ──admin──► CANCELLED (hoàn tiền)
```

Bảng chuyển trạng thái hợp lệ (mọi chuyển khác → **409**). Phần tiền của mỗi chuyển: **09_THANH_TOAN_ESCROW**.

| Từ | Sang | Ai | Điều kiện | Nguồn |
|---|---|---|---|---|
| — | PENDING | Phụ huynh | §8.2 | [GIỮ] |
| PENDING | ACCEPTED | Người giữ trẻ của đơn | chưa hết hạn phản hồi; chưa qua giờ bắt đầu; không trùng ca đã nhận. Tạo yêu cầu thanh toán (09 §2.1) | [GIỮ + SỬA] |
| PENDING | REJECTED | Người giữ trẻ của đơn | lý do tùy chọn, mặc định *"Người giữ trẻ từ chối yêu cầu."* | [GIỮ] |
| PENDING | REJECTED | SYSTEM | (a) đơn khác **trùng giờ** vừa được nhận → *"Khung giờ đã được nhận cho yêu cầu khác."*; (b) người giữ trẻ báo nghỉ trùng giờ → *"Người giữ trẻ đã báo nghỉ khung giờ này."* | [MỚI] |
| PENDING | CANCELLED | SYSTEM | hết hạn phản hồi `min(tạo + 24 giờ, bắt đầu − 2 giờ)` → *"Người giữ trẻ chưa phản hồi kịp."* | [MỚI] |
| PENDING, ACCEPTED, CONFIRMED | CANCELLED | Phụ huynh của đơn | lý do tùy chọn ≤500; **phí hủy & hoàn tiền theo 09 §5.1** (xem trước bằng `cancel-preview`) | [GIỮ + SỬA] |
| ACCEPTED | CANCELLED | SYSTEM | quá hạn thanh toán cọc/toàn bộ, chưa có tiền → *"Hệ thống tự hủy: quá hạn thanh toán."* | [GIỮ] |
| CONFIRMED | CANCELLED | SYSTEM | `COC`: quá hạn trả phần còn lại (bắt đầu − 2 giờ) → coi như phụ huynh hủy sát giờ (09 §5.1 bậc D) | [MỚI] |
| ACCEPTED, CONFIRMED | CANCELLED | Người giữ trẻ của đơn | lý do bắt buộc; **hoàn 100%** cho phụ huynh; hủy < 24 giờ ghi vi phạm (09 §5.2) | [MỚI] |
| CONFIRMED, IN_PROGRESS | CANCELLED | Người giữ trẻ báo **"Phụ huynh không có mặt"** | sau giờ bắt đầu ≥ 30 phút, kèm ảnh check-in; phí bậc D (09 §5.1) | [MỚI] |
| CONFIRMED | CANCELLED | Phụ huynh báo **"Người giữ trẻ không đến"** | sau giờ bắt đầu ≥ 30 phút; hoàn 100%, tự mở khiếu nại `KHONG_DEN` (09 §5.2, §8) | [MỚI] |
| ACCEPTED | CONFIRMED | SYSTEM / FINANCE | `COC`: cọc vào escrow · `TOAN_BO`: đủ 100% (09 §2.3) | [GIỮ + SỬA] |
| CONFIRMED | IN_PROGRESS | Người giữ trẻ | **escrow đã đủ 100%**; từ 30 phút trước giờ bắt đầu đến giờ kết thúc; ghi `thoi_diem_bat_dau_thuc_te`; tự tạo nhật ký `BAT_DAU_CA` | [MỚI] |
| IN_PROGRESS | WAITING_PARENT_CONFIRMATION | Người giữ trẻ | ghi `thoi_diem_ket_thuc_thuc_te`; nhật ký `KET_THUC_CA`; escrow → `CHO_GIAI_NGAN`; bắt đầu **thời gian khiếu nại 24 giờ** | [MỚI] |
| WAITING_PARENT_CONFIRMATION | COMPLETED | Phụ huynh | "Xác nhận hoàn tất" → **giải ngân ngay** (09 §3.1) | [MỚI] |
| WAITING_PARENT_CONFIRMATION | COMPLETED | SYSTEM | hết thời gian khiếu nại → giải ngân | [MỚI] |
| WAITING_PARENT_CONFIRMATION | DISPUTED | Phụ huynh | "Báo cáo sự cố" trong thời gian khiếu nại → escrow đóng băng (09 §8) | [MỚI] |
| DISPUTED | COMPLETED / CANCELLED | ADMIN | quyết định khiếu nại: giải ngân toàn bộ / một phần → COMPLETED; hoàn toàn bộ → CANCELLED (09 §8) | [MỚI] |
| ACCEPTED, CONFIRMED | CANCELLED | ADMIN (SUPER_ADMIN/ADMIN) | bắt buộc lý do; hoàn 100% | [MỚI] |

Quy tắc chung cho mọi chuyển trạng thái:
- Trong transaction, `SELECT … FOR UPDATE` dòng đơn, kiểm tra lại trạng thái hiện tại sau khi khóa. Phần tiền (escrow, ví, giao dịch) xử lý **trong cùng transaction**.
- Ghi `lich_su_trang_thai_don` với đúng loại tác nhân.
- Khi vào `CANCELLED`/`REJECTED`: giao dịch thanh toán đang `PENDING` → `CANCELLED` (tránh đối soát nhầm) [GIỮ]; tiền đã trả xử lý theo 09 §5.
- Bắt lỗi vi phạm `EXCLUDE` (SQLSTATE 23P01) → 409 *"Khung giờ này đã bị trùng với ca đã xác nhận."*
- [MỚI] Mỗi chuyển trạng thái tạo `thong_bao` cho bên còn lại.
- Từ IN_PROGRESS trở đi phụ huynh không tự hủy được → 409 (dùng "Báo cáo sự cố").
- [MỚI] **Khi một đơn chuyển sang ACCEPTED** (bởi người giữ trẻ, hoặc khi chấp nhận chuỗi): trong cùng transaction, mọi đơn PENDING khác của người giữ trẻ **giao giờ** với đơn đó → REJECTED (SYSTEM). Nếu đơn bị loại thuộc một chuỗi đang `CHO_XAC_NHAN` thì chỉ buổi đó bị loại, chuỗi giữ nguyên.
- [MỚI] Với buổi thuộc **chuỗi định kỳ**: người giữ trẻ chấp nhận/từ chối ở cấp chuỗi (§8.3); hủy, bắt đầu ca, kết thúc ca, xác nhận hoàn tất, khiếu nại, đánh giá thực hiện **từng buổi**. Phụ huynh có thêm **"Hủy các buổi còn lại"** — áp dụng 09 §5 cho từng buổi chưa diễn ra, chuỗi → `DA_HUY`.

Thông báo lỗi khi chấp nhận [GIỮ]:
- Đơn không còn PENDING → 409 *"Yêu cầu đặt lịch đã được xử lý trước đó."*
- Hết hạn phản hồi → 409 *"Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy."*
- Đã qua giờ bắt đầu → 409 *"Ca làm này đã qua thời gian bắt đầu, không thể chấp nhận."*

Nhãn trạng thái tiếng Việt (dùng chung FE + admin):

| Mã | Nhãn phía phụ huynh | Mô tả phụ (phụ huynh) | Nhãn phía người giữ trẻ | Màu |
|---|---|---|---|---|
| PENDING | Chờ người giữ trẻ xác nhận | Người giữ trẻ chưa phản hồi yêu cầu. | Chờ xử lý | orange |
| ACCEPTED | Đã nhận, chờ thanh toán | Người giữ trẻ đã nhận ca. Hãy thanh toán để giữ chỗ. | Đã chấp nhận — chờ phụ huynh thanh toán | teal |
| CONFIRMED | Đã giữ chỗ | Đã cọc (còn phần còn lại cần trả trước giờ bắt đầu) hoặc đã thanh toán đủ. | Đã giữ chỗ | emerald |
| IN_PROGRESS | Đang diễn ra | Ca làm đang diễn ra. | Đang trong ca | blue |
| WAITING_PARENT_CONFIRMATION | Chờ bạn xác nhận hoàn tất | Người giữ trẻ đã kết thúc ca. Xác nhận hoặc báo sự cố trong 24 giờ. | Chờ phụ huynh xác nhận | indigo |
| DISPUTED | Đang xử lý khiếu nại | CareNest đang xem xét. Tiền vẫn được giữ an toàn. | Đang có khiếu nại | amber |
| COMPLETED | Hoàn thành | Ca làm đã hoàn thành. | Hoàn thành — đã nhận tiền | slate (phụ huynh) / blue (người giữ trẻ) |
| REJECTED | Bị từ chối | Người giữ trẻ đã từ chối yêu cầu. | Đã từ chối | rose |
| CANCELLED | Đã hủy | Yêu cầu đã được hủy. | Đã hủy | slate |

Nhãn trạng thái tiền (`trang_thai_tam_giu`): CHUA_THANH_TOAN *Chờ thanh toán* · DA_COC *Đã cọc* · DA_THANH_TOAN_DU *Đã thanh toán đủ* · CHO_GIAI_NGAN *CareNest đang giữ tiền* · TRANH_CHAP *Đang tạm giữ do khiếu nại* · DA_GIAI_NGAN *Đã chuyển cho người giữ trẻ* · GIAI_NGAN_MOT_PHAN *Đã giải quyết khiếu nại* · DA_HOAN_TIEN *Đã hoàn tiền* · DA_XU_LY_HUY *Đã xử lý hủy*.

Lý do từ chối gợi sẵn (radio, người giữ trẻ): *Bận việc đột xuất* · *Khoảng cách quá xa* · *Không phù hợp kỹ năng yêu cầu* · *Đã nhận ca khác cùng thời điểm* · *Lý do cá nhân khác*.

### 8.7. Danh sách đơn `GET /bookings` [GIỮ + SỬA]
- Phụ huynh thấy đơn của mình; người giữ trẻ thấy đơn gửi cho mình. Mới tạo trước.
- Mỗi đơn kèm: tên/SĐT 2 bên, tên bé, tuổi, giới tính, `phuong_thuc_thanh_toan`, `trang_thai_tam_giu`, `so_tien_da_tra`, `khoan_can_tra` (`{loai, so_tien, han, noi_dung_chuyen_khoan}` hoặc null), phí nền tảng & thực nhận (chỉ trả cho người giữ trẻ), `dia_chi_cham_soc`, và nếu thuộc chuỗi: `lich_dinh_ky {id, so_thu_tu_buoi, tong_so_buoi, trang_thai}`.
- [MỚI] `GET /recurring-bookings` trả danh sách chuỗi (gom nhóm) để UI hiển thị 1 thẻ / chuỗi.
- Dữ liệu dị ứng/lưu ý của bé chỉ có khi thỏa §3.5.
- SĐT phụ huynh chỉ hiện cho người giữ trẻ khi đơn đã ACCEPTED trở đi. [MỚI]
- Phụ huynh nhận thêm `payment_account` (tài khoản nhận tiền của nền tảng) và `so_du_vi`.
- [SỬA] Có lọc `status`, `from`, `to` và phân trang.

### 8.8. Hồ sơ gia đình của ca `GET /bookings/{id}/family-profile` [GIỮ]
Chỉ người giữ trẻ của đơn. Trả: thông tin phụ huynh (tên, SĐT, SĐT khẩn cấp = SĐT phụ huynh), địa chỉ chăm sóc của đơn, link Google Maps `https://www.google.com/maps/search/?api=1&query=<địa chỉ urlencode>` (không cần API key), ghi chú; **chỉ bé của đơn**: tên, tuổi (tính từ ngày sinh), giới tính (`Bé trai`/`Bé gái`), danh sách dị ứng (tách theo dấu phẩy, trim), nhóm máu, lưu ý y tế, tính cách, sở thích; `shiftDate` (yyyy-MM-dd) và `shiftTime` ("HH:mm - HH:mm").

### 8.9. Tác vụ định kỳ (Laravel Scheduler) [GIỮ + MỚI]

| Lệnh | Chu kỳ | Việc làm |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | [GIỮ + SỬA] (a) PENDING hết hạn phản hồi → CANCELLED; (b) ACCEPTED quá hạn cọc/toàn bộ, chưa có tiền → CANCELLED; (c) CONFIRMED (`COC`) quá hạn phần còn lại → CANCELLED theo phí bậc D (09 §5.1). Tác nhân SYSTEM, hủy giao dịch PENDING. Mỗi đơn xử lý trong transaction riêng, khóa dòng rồi kiểm tra lại |
| `ratings:recalculate` | 1 giờ | [GIỮ] Đồng bộ `diem_danh_gia_tb` (AVG `diem_tong`, làm tròn 2) và `so_luot_danh_gia` từ `danh_gia_phan_hoi` bằng 1 câu UPDATE, chỉ cập nhật dòng thay đổi |
| `bookings:auto-complete` | 15 phút | [MỚI] WAITING_PARENT_CONFIRMATION hết thời gian khiếu nại (24 giờ) → COMPLETED (SYSTEM) + **giải ngân escrow** (09 §3.1) |
| `payments:remind` | 15 phút | [MỚI] Nhắc khoản cần trả khi còn 6 giờ và 1 giờ đến hạn (09 §2.1) |
| `payments:reconcile` | hằng ngày 01:00 | [MỚI] Kiểm tra bất biến tiền (09 §9.2), báo lệch cho SUPER_ADMIN/FINANCE |
| `bookings:remind-upcoming` | 15 phút | [MỚI] Thông báo cho 2 bên trước giờ bắt đầu 2 giờ (1 lần/đơn) |
| `bookings:series-next-payment` | 1 giờ | [MỚI] Chuỗi `DANG_HIEU_LUC`: còn 7 ngày đến buổi đầu của đợt kế tiếp → tạo yêu cầu thanh toán đợt đó (09 §7), thông báo phụ huynh. Idempotent theo `(lich_dinh_ky_id, dot_thanh_toan)` |
| *(không có lệnh riêng)* | ngay khi buổi cuối kết thúc | Đóng chuỗi `HOAN_THANH` / `DA_DUNG` theo §8.3, xử lý trong `BookingStatusService` |

`bookings:expire-unpaid` với buổi của chuỗi: quá hạn đợt k → hủy buổi của đợt k và mọi buổi sau, chuỗi → `DA_DUNG` (§8.3).

Chạy local: `php artisan schedule:work`. Các lệnh phải an toàn khi chạy chồng (khóa từng dòng, idempotent).

---

## 9. Thanh toán, tạm giữ tiền, hủy & hoàn tiền, phí nền tảng

Toàn bộ quy tắc tiền nằm ở **[09_THANH_TOAN_ESCROW.md](09_THANH_TOAN_ESCROW.md)**:
phương thức thanh toán (cọc 30% / toàn bộ) và hạn (09 §2) · escrow & giải ngân (09 §3) · ví CareNest (09 §4) · biểu phí hủy & hoàn tiền (09 §5) · phí nền tảng 10–15% & rút tiền (09 §6) · lịch định kỳ (09 §7) · khiếu nại (09 §8) · sổ giao dịch & đối soát (09 §9).

Tài khoản ngân hàng (người giữ trẻ và phụ huynh): `ten_ngan_hang` (≤100), `chu_tai_khoan` (≤150), `so_tai_khoan` (≤100, mã hóa). API chỉ trả `so_tai_khoan_masked` (VD `•••• 6789`) và `has_account_number`. [GIỮ]

---

## 10. Nhật ký ca làm

### 10.1. Ghi nhật ký [GIỮ + MỚI]
- Chỉ người giữ trẻ của đơn. Đơn không phải của mình → 404 *"Không tìm thấy ca làm thuộc tài khoản."*
- Chỉ khi đơn ở `ACCEPTED, CONFIRMED, IN_PROGRESS` → nếu không 409 *"Chỉ có thể ghi nhật ký cho ca làm đã được nhận và chưa kết thúc."* [GIỮ]. (Nhóm có thể siết lại chỉ `IN_PROGRESS` khi đã có nút Bắt đầu ca.)
- `loai_nhat_ky` ∈ `BAT_DAU_CA, CAP_NHAT, AN_UONG, HOC_TAP, SUC_KHOE, KET_THUC_CA, KHAC`; `noi_dung` bắt buộc ≤5000; `thoi_diem` = now.
- Nhãn loại nhật ký (quick tags) trên UI: 🟢 *Bắt đầu ca* (BAT_DAU_CA) · 🍱 *Bữa ăn* (AN_UONG) · 📚 *Học tập* (HOC_TAP) · 🩺 *Sức khỏe* (SUC_KHOE) · 📝 *Cập nhật* (CAP_NHAT) · 🎨 *Khác* (KHAC) · 🏁 *Kết thúc ca* (KET_THUC_CA).
- Ca được chọn để ghi nhật ký: trạng thái hợp lệ ở trên **và** kết thúc không quá 24 giờ trước; mặc định chọn ca đang diễn ra, nếu không thì ca sớm nhất.
- [MỚI] Đính kèm tối đa 4 ảnh/1 nhật ký: jpg/png/webp ≤ 5 MB → `nhat_ky_tep`, disk private `daily-logs/{booking_id}/…`. Trả URL ký 10 phút cho 2 bên của đơn.
- [MỚI] Tạo `thong_bao` cho phụ huynh mỗi khi có nhật ký mới.

### 10.2. Xem nhật ký [GIỮ]
- Phụ huynh: nhật ký các đơn của mình; người giữ trẻ: các đơn của mình. Lọc `booking_id`. Sắp tăng dần theo `thoi_diem` (timeline).
- Kèm tên người gửi. Người ngoài đơn không xem được.
- Phụ huynh xem timeline dạng dọc, có nút **"Gọi người giữ trẻ"** (màu đỏ, `tel:`) khi đơn đang IN_PROGRESS. Cập nhật mới bằng polling 20 giây khi trang đang mở (không gọi là "realtime").

---

## 11. Đánh giá [SỬA — chốt 11/11/2026: đánh giá theo hợp đồng, chỉ phụ huynh]

- **Hợp đồng** = 1 đơn lẻ `COMPLETED`, hoặc **cả 1 chuỗi định kỳ đã kết thúc**: chuỗi ở `HOAN_THANH` / `DA_DUNG` / `DA_HUY`, không còn buổi nào đang chạy (PENDING → DISPUTED) và có ≥ 1 buổi COMPLETED. Buổi của chuỗi **không** được đánh giá riêng (409 `DANH_GIA_THEO_CHUOI`).
- **Chỉ phụ huynh** đánh giá người giữ trẻ — người giữ trẻ không đánh giá phụ huynh.
- **1 lần / hợp đồng** (unique ở DB), **không sửa, không xóa** (admin có thể ẩn — 06 §3.7). Đánh giá lại → 409 *"Bạn đã đánh giá hợp đồng này."*
- Hạn: **14 ngày** từ lúc hợp đồng kết thúc (đơn lẻ: thời điểm xác nhận hoàn tất; chuỗi: lần hoàn tất buổi cuối cùng) → quá hạn 409 `HET_HAN_DANH_GIA`.
- Phụ huynh đánh giá từ **"Lịch sử hợp đồng"** (`GET /contracts`): mỗi hợp đồng đã kết thúc hiện người giữ trẻ, gói, bé, khoảng thời gian, số buổi hoàn thành, tổng tiền, hạn đánh giá, đánh giá đã gửi (nếu có) và cờ `co_the_danh_gia`.
- 3 tiêu chí 1–5 sao bắt buộc: **An toàn & chu đáo** (`diem_an_toan`), **Chuyên môn / hướng dẫn học tập** (`diem_chuyen_mon`), **Thái độ & đúng giờ** (`diem_thai_do`); `diem_tong` = làm tròn trung bình 3 tiêu chí; `nhan_xet` ≤ 2000.
- Sau khi tạo đánh giá: `CaregiverRatingService::refresh()` trong cùng transaction (cập nhật `diem_danh_gia_tb`, `so_luot_danh_gia`) và thông báo `DANH_GIA_MOI` cho người giữ trẻ. `ratings:recalculate` (1 giờ) đồng bộ lại toàn bộ, chỉ chạm dòng lệch.
- Đánh giá < 3 sao xuất hiện ở bảng "cần chú ý" trên dashboard admin.

---

## 12. Trò chuyện [MỚI — bản cũ chỉ có giao diện mẫu]

- Mỗi cặp phụ huynh – người giữ trẻ có tối đa 1 hội thoại. Chỉ mở được khi 2 bên **đã có ít nhất 1 đơn** (bất kỳ trạng thái nào trừ REJECTED trước khi chấp nhận). Đơn đầu tiên được gắn làm ngữ cảnh.
- Chỉ 2 thành viên đọc/gửi được. Tin nhắn: TEXT (≤2000 ký tự) hoặc IMAGE (≤5 MB, disk private).
- Đánh dấu đã đọc: khi mở hội thoại, cập nhật `da_doc_luc` các tin của bên kia.
- Cập nhật bằng **polling 5 giây** khi đang mở hội thoại, 30 giây cho danh sách. (Nâng cấp tùy chọn: Laravel Reverb WebSocket — chỉ khi còn thời gian; không mô tả là realtime nếu đang dùng polling.)
- Trạng thái "Đang trực tuyến" = có request trong 2 phút gần nhất (`lan_hoat_dong_cuoi` lưu cache, không lưu DB).

---

## 13. Thông báo [MỚI]

| `loai_thong_bao` | Người nhận | Khi nào |
|---|---|---|
| `DON_MOI` | Người giữ trẻ | Phụ huynh tạo đơn |
| `DINH_KY_MOI` / `DINH_KY_DA_NHAN` / `DINH_KY_BI_TU_CHOI` | Người giữ trẻ / Phụ huynh | Tạo / chấp nhận / từ chối chuỗi định kỳ (kèm số buổi bị loại) |
| `CAN_THANH_TOAN` / `NHAC_THANH_TOAN` | Phụ huynh | Người giữ trẻ chấp nhận → cần thanh toán; còn 6 giờ / 1 giờ đến hạn; đến lúc trả đợt kế tiếp của chuỗi |
| `DA_NHAN_TIEN` | Phụ huynh, người giữ trẻ | Tiền vào escrow (đã cọc / đã đủ); chuyển thiếu hoặc dư vào ví |
| `DA_GIAI_NGAN` | Người giữ trẻ | Tiền ca đã vào ví (ghi rõ thù lao, phí, thực nhận) |
| `DA_HOAN_TIEN` | Phụ huynh | Tiền hoàn vào ví / lệnh hoàn về ngân hàng đã chuyển |
| `KHIEU_NAI_MOI` / `KHIEU_NAI_DA_XU_LY` | Bên kia, admin / cả hai bên | Mở / có quyết định khiếu nại |
| `RUT_TIEN_THANH_CONG` / `RUT_TIEN_THAT_BAI` | Người rút | FINANCE xử lý lệnh rút |
| `YEU_CAU_TU_DONG_TU_CHOI` | Phụ huynh | Yêu cầu bị hệ thống từ chối vì khung giờ đã được nhận cho người khác hoặc người giữ trẻ báo nghỉ |
| `DON_DA_NHAN` / `DON_BI_TU_CHOI` | Phụ huynh | Người giữ trẻ chấp nhận / từ chối |
| `DON_DA_HUY` | Bên còn lại | Hủy (phụ huynh / hệ thống / admin) |
| `COC_DA_XAC_NHAN` | Cả hai | Cọc / toàn bộ vào escrow → CONFIRMED |
| `CA_BAT_DAU` / `CA_KET_THUC` | Phụ huynh | Bắt đầu / kết thúc ca |
| `NHAT_KY_MOI` | Phụ huynh | Có nhật ký mới |
| `NHAC_LICH` | Cả hai | 2 giờ trước ca |
| `KYC_DA_DUYET` / `KYC_BI_TU_CHOI` | Người giữ trẻ | Admin xử lý KYC |
| `TIN_NHAN_MOI` | Người nhận | Tin nhắn mới (gộp: tối đa 1 thông báo / hội thoại / 10 phút) |
| `TAI_KHOAN_BI_KHOA` | Người dùng | Admin khóa |

Chuông trên thanh điều hướng hiển thị số chưa đọc (polling 30 giây). Bấm vào → danh sách, có "Đánh dấu tất cả đã đọc". `du_lieu` chỉ chứa id liên quan (VD `{"booking_id": 12}`), không chứa URL hay dữ liệu nhạy cảm.

---

## 14. Lưu trữ tệp (thay Supabase Storage)

| Disk | Thư mục | Dùng cho | Truy cập |
|---|---|---|---|
| `public` | `storage/app/public` (symlink `public/storage`) | Ảnh đại diện | Công khai |
| `private` | `storage/app/private` | KYC, ảnh nhật ký, ảnh chat | Chỉ qua URL ký có hạn (`temporaryUrl`), sau khi đã kiểm tra quyền |

- Tên file lưu = UUID, không dùng tên gốc (tên gốc lưu trong DB).
- Kiểm tra MIME thật của file (không tin đuôi file).
- Không bao giờ trả `duong_dan_storage` thô cho frontend.

---

## 15. Định dạng hiển thị chung

- Tiền: `120.000 đ` (dấu chấm phân cách nghìn, `Intl.NumberFormat('vi-VN')`). Giá theo giờ: `120.000 đ/giờ`.
- Ngày giờ: `dd/MM/yyyy HH:mm`; ngày trong tuần: `Thứ Hai … Chủ Nhật`.
- Tuổi trẻ: `< 1 tuổi` → hiển thị số tháng (`8 tháng tuổi`), còn lại `5 tuổi`.
- Điểm đánh giá: `4.9 ★ (42 nhận xét)`; chưa có đánh giá → *"Chưa có đánh giá"*.
- Thuật ngữ: dùng *Bộ lọc tìm kiếm*, *Mã lịch hẹn*, *Nhật ký chăm bé hôm nay*, *Cập nhật trực tiếp* — không dùng Filter, Booking ID, Log, Realtime tracking.
