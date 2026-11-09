# 03 — QUY TẮC NGHIỆP VỤ (Business Logic)

> Đây là tài liệu **quan trọng nhất** khi rebuild. Mọi quy tắc dưới đây được trích từ hành vi của bản cũ và bổ sung phần còn thiếu.
> Ký hiệu: **[GIỮ]** = logic bản cũ đã chạy, phải giữ nguyên · **[MỚI]** = bản cũ chưa có / chỉ là giao diện mẫu, bổ sung để hoàn thiện luồng · **[SỬA]** = bản cũ có nhưng sai/thiếu, sửa lại.
> **Backend là nơi quyết định cuối cùng.** Frontend chỉ hiển thị và kiểm tra sơ bộ.

---

## 1. Thời gian nghiệp vụ [GIỮ]

- Múi giờ nghiệp vụ: `Asia/Ho_Chi_Minh` (cấu hình `APP_BUSINESS_TIMEZONE`). DB lưu UTC (`TIMESTAMPTZ`).
- Chuỗi thời gian người dùng gửi lên **không kèm múi giờ** (VD `2026-11-20T08:00`) được hiểu là **giờ Việt Nam**. Có offset thì tôn trọng offset.
- "Thứ trong tuần" và "giờ trong ngày" khi so với lịch rảnh luôn tính theo giờ Việt Nam. Thứ: ISO, **1 = Thứ Hai … 7 = Chủ Nhật**.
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
- người giữ trẻ **của đúng đơn**, và chỉ khi đơn ở trạng thái `ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION, COMPLETED` [MỚI: bản cũ trả cả khi PENDING — với PENDING chỉ trả tên + tuổi + giới tính để người giữ trẻ cân nhắc nhận việc; nhóm cần chốt lại nếu muốn khác].
- Người giữ trẻ chỉ thấy **bé được đặt trong đơn đó**, không thấy các bé khác của gia đình.

---

## 4. Danh mục, tìm kiếm và hồ sơ công khai

### 4.1. Điều kiện hiển thị người giữ trẻ [GIỮ]
Chỉ hiện khi: `nguoi_dung.vai_tro = NGUOI_GIU_TRE` **và** `trang_thai = ACTIVE` **và** `trang_thai_kyc = VERIFIED`. Không thỏa → không có trong danh sách, xem chi tiết → 404 *"Không tìm thấy hồ sơ người giữ trẻ."*

### 4.2. Bộ lọc tìm kiếm
- [GIỮ] `skill_id` — có kỹ năng này. `search` — `ILIKE` trên họ tên, giới thiệu, địa chỉ làm việc.
- [MỚI] `province_id`, `ward_id`, `price_min`, `price_max` (so với giá thấp nhất trong các gói đang hoạt động), `service_type`, `min_rating`.
- [GIỮ] Sắp xếp mặc định: `diem_danh_gia_tb DESC, so_luot_danh_gia DESC`. [MỚI] `sort=price_asc|price_desc|experience`.
- [SỬA] Phân trang: `page`, `per_page` (mặc định 12, tối đa 50). Bản cũ trả toàn bộ.
- Mỗi người: `hourly_rate` = **đơn giá thấp nhất** trong các gói đang hoạt động (null nếu chưa có gói), danh sách kỹ năng, các gói giá đang hoạt động.

### 4.3. Hồ sơ chi tiết công khai [GIỮ]
Trả: thông tin hồ sơ (không email, không SĐT, không ngân hàng, không giấy tờ KYC), kỹ năng, gói giá đang hoạt động, đánh giá (mới nhất trước, kèm tên người đánh giá), **lịch rảnh hàng tuần còn hiệu lực** (`dang_hoat_dong = true` và `ngay_hieu_luc_den` null hoặc ≥ hôm nay) dạng `{day, start "HH:mm", end "HH:mm", valid_from, valid_to}`.
[MỚI] Thêm `booked_slots` của 14 ngày tới (chỉ khoảng thời gian, không có thông tin gia đình) để tô xám ô đã có lịch, và `upcoming_leaves` (khoảng nghỉ đột xuất) — giúp phụ huynh không chọn nhầm.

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
- Khi nộp lại sau REJECTED: **xóa các giấy tờ REJECTED cũ** (cả file trên disk) rồi lưu bộ mới; giấy tờ đã APPROVED giữ nguyên.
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
- [MỚI] Admin có thể hủy xác minh (VERIFIED → REJECTED) kèm lý do — chỉ SUPER_ADMIN/ADMIN.

### 5.4. Xem file KYC
Chỉ admin có quyền (SUPER_ADMIN, ADMIN, MODERATOR) mở được, qua **URL ký có thời hạn 60 giây** (`Storage::temporaryUrl` trên disk private local, route `storage.private` có middleware `signed`). Người giữ trẻ xem lại danh sách giấy tờ của mình (tên, loại, trạng thái, lý do từ chối), **không** cần xem lại ảnh.

### 5.5. Ảnh hưởng của KYC
- Chưa `VERIFIED`: không xuất hiện ở tìm kiếm, không nhận được đơn. Vẫn được chỉnh hồ sơ, kỹ năng, bảng giá, lịch rảnh để chuẩn bị.
- Dashboard người giữ trẻ hiển thị rõ: *Chưa nộp* / *Đang chờ duyệt — dự kiến 24 giờ làm việc* / *Đã xác minh* / *Bị từ chối — xem lý do và nộp lại*.

---

## 6. Bảng giá dịch vụ [GIỮ]

- Trường: `ten_goi_dich_vu` (≤180), `loai_dich_vu` (`CHAM_SOC` Chăm sóc trẻ · `GIA_SU` Gia sư · `KY_NANG` Kỹ năng · `KET_HOP` Kết hợp), `don_vi_tinh` (`THEO_GIO` /giờ · `THEO_NGAY` /ngày · `THEO_BUOI` /buổi), `don_gia` (> 0, VND), `mo_ta` (≤2000), `danh_muc_ky_nang_id` (tùy chọn).
- Không xóa gói; chỉ bật/tắt `dang_hoat_dong`. Danh sách của mình: gói đang hoạt động trước, rồi theo tên.
- Đổi giá **không ảnh hưởng đơn đã tạo** vì đơn lưu snapshot.
- [MỚI] Nếu gói được gắn kỹ năng thì kỹ năng đó phải có trong hồ sơ của người giữ trẻ → 422.

---

## 7. Lịch rảnh và lịch nghỉ

### 7.1. Lưới lịch rảnh hàng tuần [GIỮ]
- Lưới 7 ngày × **7 ô 2 giờ** từ 06:00 đến 20:00: `06–08, 08–10, 10–12, 12–14, 14–16, 16–18, 18–20`.
- Phụ huynh khi đặt lịch chọn giờ bắt đầu/kết thúc **bước 30 phút**, không bắt buộc trùng ranh giới ô 2 giờ; chỉ cần nằm trọn trong các ô rảnh liền nhau (§8.3).
- Mỗi ô có 3 trạng thái: **Rảnh** (xanh lá), **Bận** (xám), **Đã có lịch** (teal đậm, khóa — không tự sửa được).
- Lưu: `PUT /caregiver/availability` gửi **toàn bộ danh sách ô rảnh mong muốn**. Server:
  - Tính tập ô "đã có lịch" từ các đơn `ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION` chưa kết thúc (một đơn chiếm mọi ô 2h giao với khoảng thời gian của nó).
  - Ô đang rảnh trong DB mà không có trong danh sách mới **và** không bị khóa → tắt (`dang_hoat_dong = false`).
  - Ô trong danh sách mới: đã có bản ghi → bật lại; chưa có → tạo mới. Ô bị khóa thì bỏ qua (giữ nguyên).
  - So khớp giờ theo dạng `"HH:mm"` (cột TIME trả `"08:00:00"` phải cắt về `"08:00"` trước khi so) — lỗi này bản cũ từng gặp.
  - `end <= start` → 422 *"Khung giờ rảnh không hợp lệ."*
- `GET /caregiver/availability` trả `slots` (ô rảnh) và `booked` (ô bị khóa).

### 7.2. Lịch nghỉ đột xuất [GIỮ]
- Tạo: `thoi_gian_bat_dau`, `thoi_gian_ket_thuc` (phải sau bắt đầu), `ly_do` (≤500), `ca_ngay` (nếu true thì frontend gửi 00:00 → 23:59 của ngày đó).
- Trùng với ca đã xác nhận (`ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION`) → 422 *"Khoảng nghỉ trùng với ca đã được xác nhận."*
- Danh sách chỉ hiện các khoảng nghỉ chưa kết thúc, theo thời gian bắt đầu. Xóa được khoảng nghỉ của mình (không phải của mình → 404).
- [MỚI] Tạo khoảng nghỉ trùng với đơn `PENDING` → cho phép, nhưng trả `warning` liệt kê các đơn PENDING bị ảnh hưởng.

---

## 8. Đặt lịch — module trọng tâm

### 8.1. Luồng phía phụ huynh
Chọn người giữ trẻ → chọn bé → chọn gói dịch vụ → chọn ngày + giờ bắt đầu/kết thúc (theo lịch rảnh) → nhập/xác nhận **địa chỉ chăm sóc** → ghi chú → xem bảng chi phí → gửi yêu cầu → nhận thông tin chuyển khoản cọc.

### 8.2. Kiểm tra khi tạo đơn `POST /bookings` [GIỮ — theo đúng thứ tự]

| # | Kiểm tra | Lỗi |
|---|---|---|
| 1 | Validate: `nguoi_giu_tre_id`, `tre_nho_id`, `bang_gia_dich_vu_id` (số nguyên ≥1), `thoi_gian_bat_dau`, `thoi_gian_ket_thuc` (date), `ghi_chu_yeu_cau` ≤5000, `dia_chi_cham_soc` ≤255 | 422 |
| 2 | `ket_thuc > bat_dau` | 422 *"Thời gian kết thúc phải sau thời gian bắt đầu."* |
| 3 | `bat_dau` không ở quá khứ | 422 *"Không thể đặt ca trong quá khứ."* |
| 4 | Bắt đầu và kết thúc **cùng một ngày** (giờ VN) | 422 *"Ca làm phải bắt đầu và kết thúc trong cùng một ngày."* |
| 5 | Địa chỉ: chuẩn hóa (gộp khoảng trắng, cắt 255) `dia_chi_cham_soc`; trống thì lấy `phu_huynh.dia_chi_chi_tiet`; vẫn trống → lỗi | 422 *"Vui lòng nhập địa chỉ chăm sóc trẻ."* |
| 6 | Trẻ thuộc phụ huynh hiện tại (và chưa xóa) | 404 *"Không tìm thấy hồ sơ trẻ thuộc tài khoản."* |
| 7 | Người giữ trẻ ACTIVE + VERIFIED | 404 *"Người giữ trẻ chưa sẵn sàng nhận đặt lịch."* |
| 8 | Gói giá thuộc người giữ trẻ đó và đang hoạt động | 422 *"Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động."* |
| 9 | **Lịch rảnh phủ kín** khoảng [bắt đầu, kết thúc] (§8.3) | 422 *"Người giữ trẻ chưa mở lịch rảnh cho toàn bộ khung giờ này."* |
| 10 | Không giao với lịch nghỉ đột xuất | 409 *"Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ."* |
| 11 | Không giao với đơn `ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION` | 409 *"Khung giờ này đã có ca được xác nhận."* |
| 12 | [MỚI] Phụ huynh không có đơn hoạt động khác **cho cùng bé** giao thời gian | 409 *"Bé đã có lịch hẹn khác trong khung giờ này."* |

### 8.3. Thuật toán phủ lịch rảnh [GIỮ]
Lịch rảnh lưu thành nhiều ô liền nhau (VD 08–10, 10–12). Ca hợp lệ khi các ô nối tiếp nhau phủ kín khoảng cần đặt:

```
slots = ô rảnh của người giữ trẻ
        WHERE thu_trong_tuan = thứ ISO của ngày bắt đầu (giờ VN)
          AND dang_hoat_dong
          AND gio_ket_thuc > giờ_bắt_đầu AND gio_bat_dau < giờ_kết_thúc
          AND (ngay_hieu_luc_tu IS NULL OR ngay_hieu_luc_tu <= ngày)
          AND (ngay_hieu_luc_den IS NULL OR ngay_hieu_luc_den >= ngày)
        ORDER BY gio_bat_dau
covered = giờ_bắt_đầu
for s in slots:
    if s.gio_bat_dau > covered: break        # có khoảng trống
    covered = max(covered, s.gio_ket_thuc)
hợp lệ ⇔ covered >= giờ_kết_thúc
```

### 8.4. Tính tiền [GIỮ]
- `so_luong_tinh_tien` = `THEO_GIO` ? `round(số_phút / 60, 2)` : `1` (THEO_NGAY, THEO_BUOI tính 1 đơn vị cho 1 ca).
- `tong_tien` = `round(so_luong × don_gia)`.
- `ty_le_coc` = **30** (%) — hằng số cấu hình `BOOKING_DEPOSIT_PERCENT`, phải nằm trong 20–30.
- `tien_coc` = `round(tong_tien × 30 / 100)`.
- `han_thanh_toan_coc` = thời điểm tạo + **24 giờ** (`BOOKING_DEPOSIT_DEADLINE_HOURS`).
- Snapshot: `ten_goi_dich_vu`, `loai_dich_vu`, `don_vi_tinh`, `don_gia` copy vào đơn.
- Frontend được hiển thị **chi phí dự kiến** cùng công thức, nhưng luôn ghi *"Số tiền cuối cùng do hệ thống xác nhận"* và dùng số server trả về.

### 8.5. Tạo đơn — trong 1 transaction [GIỮ]
1. Insert `don_dat_lich` trạng thái `PENDING`.
2. Insert `lich_su_trang_thai_don` (`null → PENDING`, `USER`, lý do *"Phụ huynh tạo yêu cầu đặt lịch."*).
3. Insert `giao_dich_thanh_toan`: `DAT_COC`, `QR_WEBHOOK`, `ma_giao_dich_noi_bo = "DEP-" + 20 ký tự in hoa ngẫu nhiên`, `so_tien = tien_coc`, `PENDING`.
4. [MỚI] `thong_bao` cho người giữ trẻ: *"Bạn có yêu cầu đặt lịch mới"*.

Response 201: `booking_id` và `payment = {amount, status: "PENDING", bank_name, account_number, account_name, transfer_content: "COC <booking_id>"}`. Thông tin tài khoản nhận cọc của **nền tảng** lấy từ cấu hình `BOOKING_PAYMENT_BANK_NAME / _ACCOUNT_NUMBER / _ACCOUNT_NAME`.

### 8.6. Máy trạng thái đơn

```
                 người giữ trẻ từ chối
        ┌──────────────────────────────────► REJECTED
        │
 PENDING ──người giữ trẻ chấp nhận──► ACCEPTED ──cọc thành công──► CONFIRMED
   │  │                                  │  │                          │
   │  └─(phụ huynh hủy / quá hạn cọc)    │  └─(phụ huynh hủy /          │ người giữ trẻ "Bắt đầu ca"
   │                                     │     quá hạn cọc)             ▼
   └──────────────► CANCELLED ◄──────────┘                         IN_PROGRESS
                        ▲                                               │ người giữ trẻ "Kết thúc ca"
                        │ admin hủy (có hoàn tiền)                       ▼
                        └──────────────── CONFIRMED          WAITING_PARENT_CONFIRMATION
                                                                        │ phụ huynh xác nhận
                                                                        │ hoặc tự động sau 24h
                                                                        ▼
                                                                    COMPLETED
```

Bảng chuyển trạng thái hợp lệ (mọi chuyển khác → **409**):

| Từ | Sang | Ai | Điều kiện | Nguồn |
|---|---|---|---|---|
| — | PENDING | Phụ huynh | §8.2 | [GIỮ] |
| PENDING | ACCEPTED | Người giữ trẻ của đơn | chưa quá hạn cọc; chưa qua giờ bắt đầu; không trùng ca đã nhận | [GIỮ] |
| PENDING | REJECTED | Người giữ trẻ của đơn | lý do tùy chọn, mặc định *"Người giữ trẻ từ chối yêu cầu."* | [GIỮ] |
| PENDING, ACCEPTED | CANCELLED | Phụ huynh của đơn | lý do tùy chọn ≤500, mặc định *"Phụ huynh hủy yêu cầu đặt lịch."* | [GIỮ] |
| PENDING, ACCEPTED | CANCELLED | SYSTEM | quá `han_thanh_toan_coc`, chưa có cọc SUCCEEDED | [GIỮ] |
| ACCEPTED (hoặc PENDING) | CONFIRMED | SYSTEM / ADMIN(FINANCE) | giao dịch DAT_COC chuyển SUCCEEDED (§9.2). Nếu cọc về khi đơn còn PENDING thì chỉ ghi nhận cọc, đơn chuyển CONFIRMED ngay khi người giữ trẻ chấp nhận | [MỚI] |
| CONFIRMED | IN_PROGRESS | Người giữ trẻ | từ 30 phút trước giờ bắt đầu đến giờ kết thúc; ghi `thoi_diem_bat_dau_thuc_te`; tự tạo nhật ký `BAT_DAU_CA` | [MỚI] |
| IN_PROGRESS | WAITING_PARENT_CONFIRMATION | Người giữ trẻ | ghi `thoi_diem_ket_thuc_thuc_te`; tự tạo nhật ký `KET_THUC_CA` | [MỚI] |
| WAITING_PARENT_CONFIRMATION | COMPLETED | Phụ huynh | `phu_huynh_xac_nhan_hoan_tat = true`, `thoi_diem_xac_nhan_hoan_tat` | [MỚI] |
| WAITING_PARENT_CONFIRMATION | COMPLETED | SYSTEM | sau 24h phụ huynh không phản hồi | [MỚI] |
| CONFIRMED | CANCELLED | ADMIN (SUPER_ADMIN/ADMIN) | bắt buộc lý do; tạo giao dịch `HOAN_TIEN` PENDING bằng tiền cọc | [MỚI] |

Quy tắc chung cho mọi chuyển trạng thái:
- Trong transaction, `SELECT … FOR UPDATE` dòng đơn, kiểm tra lại trạng thái hiện tại sau khi khóa.
- Ghi `lich_su_trang_thai_don` với đúng loại tác nhân.
- Khi vào `CANCELLED`/`REJECTED`: mọi giao dịch `DAT_COC` đang `PENDING` → `CANCELLED` (tránh đối soát nhầm) [GIỮ].
- Bắt lỗi vi phạm `EXCLUDE` (SQLSTATE 23P01) → 409 *"Khung giờ này đã bị trùng với ca đã xác nhận."*
- [MỚI] Mỗi chuyển trạng thái tạo `thong_bao` cho bên còn lại.
- Phụ huynh **không** tự hủy được đơn từ `CONFIRMED` trở đi (cần quy trình hoàn tiền) → 409 *"Chỉ có thể hủy đơn đang chờ xác nhận hoặc chưa thanh toán cọc."*

Thông báo lỗi khi chấp nhận [GIỮ]:
- Đơn không còn PENDING → 409 *"Yêu cầu đặt lịch đã được xử lý trước đó."*
- Quá hạn cọc → 409 *"Yêu cầu đã quá hạn thanh toán cọc và sẽ được hệ thống tự hủy."*
- Đã qua giờ bắt đầu → 409 *"Ca làm này đã qua thời gian bắt đầu, không thể chấp nhận."*

Nhãn trạng thái tiếng Việt (dùng chung FE + admin):

| Mã | Nhãn phía phụ huynh | Mô tả phụ (phụ huynh) | Nhãn phía người giữ trẻ | Màu |
|---|---|---|---|---|
| PENDING | Chờ người giữ trẻ xác nhận | Người giữ trẻ chưa phản hồi yêu cầu. | Chờ xử lý | orange |
| ACCEPTED | Đã nhận, chờ cọc | Người giữ trẻ đã nhận ca. Hãy chuyển khoản cọc để giữ chỗ. | Đã chấp nhận — chờ cọc | teal |
| CONFIRMED | Đã xác nhận cọc | Ca làm đã được giữ chỗ. | Đã xác nhận cọc | emerald |
| IN_PROGRESS | Đang diễn ra | Ca làm đang diễn ra. | Đang trong ca | blue |
| WAITING_PARENT_CONFIRMATION | Chờ bạn xác nhận hoàn tất | Người giữ trẻ đã kết thúc ca. | Chờ phụ huynh xác nhận | indigo |
| COMPLETED | Hoàn thành | Ca làm đã hoàn thành. | Hoàn thành | slate (phụ huynh) / blue (người giữ trẻ) |
| REJECTED | Bị từ chối | Người giữ trẻ đã từ chối yêu cầu. | Đã từ chối | rose |
| CANCELLED | Đã hủy | Yêu cầu đã được hủy. | Đã hủy | slate |

Nhãn trạng thái cọc (`trang_thai_coc`): PENDING *Chờ đối soát* · SUCCEEDED *Đã nhận cọc* · FAILED *Thanh toán lỗi* · REFUNDED *Đã hoàn cọc* · CANCELLED *Đã hủy*.

Lý do từ chối gợi sẵn (radio, người giữ trẻ): *Bận việc đột xuất* · *Khoảng cách quá xa* · *Không phù hợp kỹ năng yêu cầu* · *Đã nhận ca khác cùng thời điểm* · *Lý do cá nhân khác*.

### 8.7. Danh sách đơn `GET /bookings` [GIỮ + SỬA]
- Phụ huynh thấy đơn của mình; người giữ trẻ thấy đơn gửi cho mình. Mới tạo trước.
- Mỗi đơn kèm: tên/SĐT 2 bên, tên bé, tuổi, giới tính, `trang_thai_coc` (trạng thái giao dịch cọc mới nhất), `noi_dung_chuyen_khoan = "COC <id>"`, `dia_chi_cham_soc`.
- Dữ liệu dị ứng/lưu ý của bé chỉ có khi thỏa §3.5.
- SĐT phụ huynh chỉ hiện cho người giữ trẻ khi đơn đã ACCEPTED trở đi. [MỚI]
- Phụ huynh nhận thêm `payment_account` (tài khoản nhận cọc của nền tảng).
- [SỬA] Có lọc `status`, `from`, `to` và phân trang.

### 8.8. Hồ sơ gia đình của ca `GET /bookings/{id}/family-profile` [GIỮ]
Chỉ người giữ trẻ của đơn. Trả: thông tin phụ huynh (tên, SĐT, SĐT khẩn cấp = SĐT phụ huynh), địa chỉ chăm sóc của đơn, link Google Maps `https://www.google.com/maps/search/?api=1&query=<địa chỉ urlencode>` (không cần API key), ghi chú; **chỉ bé của đơn**: tên, tuổi (tính từ ngày sinh), giới tính (`Bé trai`/`Bé gái`), danh sách dị ứng (tách theo dấu phẩy, trim), nhóm máu, lưu ý y tế, tính cách, sở thích; `shiftDate` (yyyy-MM-dd) và `shiftTime` ("HH:mm - HH:mm").

### 8.9. Tác vụ định kỳ (Laravel Scheduler) [GIỮ + MỚI]

| Lệnh | Chu kỳ | Việc làm |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | [GIỮ] Đơn PENDING/ACCEPTED quá `han_thanh_toan_coc` và chưa có cọc SUCCEEDED → CANCELLED (tác nhân SYSTEM, lý do *"Hệ thống tự hủy: quá hạn thanh toán tiền cọc."*), hủy giao dịch cọc PENDING. Mỗi đơn xử lý trong transaction riêng, khóa dòng rồi kiểm tra lại |
| `ratings:recalculate` | 1 giờ | [GIỮ] Đồng bộ `diem_danh_gia_tb` (AVG `diem_tong`, làm tròn 2) và `so_luot_danh_gia` từ `danh_gia_phan_hoi` bằng 1 câu UPDATE, chỉ cập nhật dòng thay đổi |
| `bookings:auto-complete` | 15 phút | [MỚI] WAITING_PARENT_CONFIRMATION quá 24h → COMPLETED (SYSTEM) |
| `bookings:remind-upcoming` | 15 phút | [MỚI] Thông báo cho 2 bên trước giờ bắt đầu 2 giờ (1 lần/đơn) |

Chạy local: `php artisan schedule:work`. Các lệnh phải an toàn khi chạy chồng (khóa từng dòng, idempotent).

---

## 9. Thanh toán

### 9.1. Nguyên tắc
- **Chưa tích hợp cổng thanh toán thật.** Mọi màn hình phải ghi rõ "chuyển khoản thủ công / mô phỏng". Không thu thập thông tin thẻ.
- Phụ huynh chuyển khoản tiền cọc đến tài khoản nền tảng với nội dung `COC <mã đơn>`. Frontend hiển thị mã **VietQR** sinh từ `https://img.vietqr.io/image/<bank>-<account>-compact2.png?amount=<tien_coc>&addInfo=COC%20<id>&accountName=<tên>` (ảnh tĩnh, không cần API key).

### 9.2. Xác nhận cọc [MỚI]
Hai cách, cùng một service `DepositService::markSucceeded()`:
1. **Admin FINANCE/SUPER_ADMIN** bấm "Xác nhận đã nhận cọc" trong Filament, nhập mã đối soát ngân hàng.
2. **Webhook mô phỏng** `POST /api/payments/webhook` với header `X-Webhook-Secret` = `PAYMENT_WEBHOOK_SECRET`, body `{transfer_content, amount, bank_ref}`. Parse `COC <id>`.

Xử lý: khóa giao dịch DAT_COC PENDING của đơn → kiểm tra số tiền ≥ `tien_coc` → `SUCCEEDED`, `ma_doi_soat_ngan_hang = bank_ref` (UNIQUE ⇒ webhook gửi trùng không xử lý 2 lần), `thoi_diem_thanh_toan` → nếu đơn đang `ACCEPTED` thì chuyển `CONFIRMED`. Đơn đã CANCELLED mà cọc về → ghi giao dịch SUCCEEDED + tạo `HOAN_TIEN` PENDING để admin xử lý.

### 9.3. Thu nhập & rút tiền của người giữ trẻ [GIỮ]
- Chỉ tính từ đơn `COMPLETED`.
- `gross_amount` = tổng `tong_tien` các đơn COMPLETED.
- [MỚI] Phí nền tảng: `PLATFORM_FEE_PERCENT` (mặc định **0** để giữ đúng hành vi cũ; nhóm có thể đặt 10). Thực nhận mỗi đơn = `tong_tien − round(tong_tien × phí/100)`.
- Đã giữ chỗ của đơn = tổng giao dịch `GIAI_NGAN` ở trạng thái `PENDING` hoặc `SUCCEEDED`.
- **Số dư khả dụng** = Σ max(0, thực_nhận_đơn − đã_giữ_chỗ_đơn).
- `pending_payout` = tổng `GIAI_NGAN` PENDING.
- **Rút tiền**:
  - Phải có đủ tên ngân hàng, chủ tài khoản, số tài khoản → nếu thiếu 422 *"Vui lòng cập nhật tài khoản ngân hàng trước khi rút tiền."*
  - Số tiền làm tròn, **tối thiểu 10.000đ** → 422 *"Số tiền rút tối thiểu là 10.000đ."*
  - Trong transaction, khóa các đơn COMPLETED; phân bổ số tiền rút lần lượt vào từng đơn theo phần còn trống, mỗi phần tạo 1 giao dịch `GIAI_NGAN` (`BANK_TRANSFER`, `PAYOUT-<uuid>`, PENDING, người nhận = chính người giữ trẻ).
  - Phân bổ không hết → 422 *"Số tiền rút vượt quá số dư khả dụng."* (rollback).
  - Thành công → 202 *"Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý."*
- [MỚI] Admin FINANCE duyệt rút tiền: `GIAI_NGAN` PENDING → SUCCEEDED (hoặc FAILED, trả lại số dư).
- Tài khoản ngân hàng: lưu `ten_ngan_hang` (≤100), `chu_tai_khoan` (≤150), `so_tai_khoan` (≤100, mã hóa). API chỉ trả `so_tai_khoan_masked` (VD `•••• 6789`) và `has_account_number`.
- Màn hình thu nhập có thêm: tổng thu nhập **tháng này**, số ca hoàn thành, biểu đồ cột thu nhập theo tuần (8 tuần gần nhất), bảng lịch sử: ngày, tên bé/gói, số tiền thực nhận, trạng thái `Đã quyết toán` (đã giải ngân hết) / `Đang xử lý`.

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

## 11. Đánh giá [MỚI — bản cũ chỉ có giao diện mẫu]

- Chỉ khi đơn `COMPLETED`. Mỗi bên đánh giá 1 lần / đơn (UNIQUE). Hạn đánh giá: 14 ngày sau khi hoàn thành.
- Phụ huynh → người giữ trẻ: 3 tiêu chí 1–5 sao: **An toàn & chu đáo** (`diem_an_toan`), **Chuyên môn / hướng dẫn học tập** (`diem_chuyen_mon`), **Thái độ & đúng giờ** (`diem_thai_do`); `diem_tong` = làm tròn trung bình 3 tiêu chí; `nhan_xet` ≤2000.
- Người giữ trẻ → phụ huynh: chỉ `diem_tong` + `nhan_xet` (không hiển thị công khai).
- Sau khi tạo/sửa đánh giá, gọi `CaregiverRatingService::refresh(caregiverId)` trong cùng transaction.
- Sửa đánh giá trong 7 ngày đầu. Không xóa (admin có thể ẩn — xem 06_ADMIN).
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
| `DON_DA_NHAN` / `DON_BI_TU_CHOI` | Phụ huynh | Người giữ trẻ chấp nhận / từ chối |
| `DON_DA_HUY` | Bên còn lại | Hủy (phụ huynh / hệ thống / admin) |
| `COC_DA_XAC_NHAN` | Cả hai | Cọc SUCCEEDED → CONFIRMED |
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
