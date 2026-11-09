# 04 — API CONTRACT (Laravel REST)

> Base URL local: `http://127.0.0.1:8000/api`. Tất cả request/response là JSON (trừ upload `multipart/form-data`).
> Header bắt buộc: `Accept: application/json`. Endpoint riêng tư: `Authorization: Bearer <sanctum_token>`.
> Quy tắc nghiệp vụ chi tiết của từng endpoint: xem **03_NGHIEP_VU.md** (số mục §… ghi trong cột cuối).
> Khi thay đổi request/response: cập nhật file này **trước**, báo frontend, rồi mới sửa code.

---

## 1. Quy ước chung

### 1.1. Response thành công

```json
{ "message": "Mô tả kết quả (tùy chọn)", "data": { } }
```

Danh sách có phân trang:

```json
{
  "data": [ ],
  "meta": { "current_page": 1, "per_page": 12, "total": 40, "last_page": 4 }
}
```

Danh sách không phân trang (danh mục, địa giới): `{ "count": 10, "data": [ ] }`.

### 1.2. Response lỗi

```json
{
  "message": "Thông báo tiếng Việt dễ hiểu, hiển thị thẳng cho người dùng",
  "code": "MA_LOI_TUY_CHON",
  "errors": { "ten_truong": ["Thông báo lỗi của trường"] }
}
```

| HTTP | Khi nào | Frontend xử lý |
|---|---|---|
| 401 | Thiếu/sai/hết hạn token | Xóa token, về `/auth/login?redirect=<trang hiện tại>` |
| 403 | Tài khoản bị khóa, sai vai trò, chưa xác nhận email | Hiện thông báo; nếu `code=ACCOUNT_INACTIVE` thì đăng xuất |
| 404 | Không tìm thấy **hoặc không thuộc quyền sở hữu** (không phân biệt hai trường hợp) | Hiện trạng thái "không tìm thấy" |
| 409 | Xung đột nghiệp vụ: trạng thái không hợp lệ, trùng lịch, đã tồn tại | Hiện `message`, tải lại dữ liệu |
| 422 | Validation | Hiện `errors` dưới từng ô nhập; nếu không có `errors` thì hiện `message` |
| 429 | Quá nhiều request (đăng nhập) | "Bạn thử lại sau ít phút." |
| 500/503 | Lỗi server / DB | "Hệ thống đang gặp sự cố, vui lòng thử lại." — **không** hiển thị như danh sách rỗng |

### 1.3. Kiểu dữ liệu
- `id`: số nguyên. Tiền: số nguyên VND. Thời gian: chuỗi ISO-8601 có offset (`2026-11-20T08:00:00+07:00`). Giờ trong ngày: `"HH:mm"`. Ngày: `"YYYY-MM-DD"`.
- Gửi thời gian lên: `YYYY-MM-DDTHH:mm:00+07:00` (khuyên dùng) hoặc không offset (hiểu là giờ VN).
- Enum gửi/nhận đúng mã (VD `PHU_HUYNH`), frontend tự đổi sang nhãn tiếng Việt.

### 1.4. Ký hiệu vai trò trong bảng
`—` công khai · `auth` đã đăng nhập (bất kỳ vai trò, ACTIVE) · `PH` phụ huynh · `GT` người giữ trẻ · `PH,GT` một trong hai.

---

## 2. Danh sách endpoint

### 2.1. Hệ thống & danh mục

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| GET | `/health` | — | `{"status":"ok","database":"connected"}` (200) hoặc `{"status":"degraded","database":"disconnected"}` (503) | |
| GET | `/skills/categories` | — | Kỹ năng đang hoạt động: `data[{id, ten, ma_slug, nhom_ky_nang, mo_ta, bieu_tuong}]` | §4.4 |
| GET | `/locations/provinces` | — | `data[{id, ten}]` | §4.4 |
| GET | `/locations/wards?province_id=` | — | `data[{id, ten}]`; `province_id` bắt buộc, tồn tại | §4.4 |

### 2.2. Xác thực

| Method | Path | Vai trò | Body | Response |
|---|---|---|---|---|
| POST | `/auth/register` | — | `ho_ten, email, mat_khau, mat_khau_confirmation, vai_tro, so_dien_thoai?` | 201 `{message, data:{user}, warning?}` — không trả token, phải xác nhận email |
| POST | `/auth/login` | — | `email, mat_khau` | 200 `{data:{token, expires_at, user}}` |
| POST | `/auth/logout` | auth | — | 200 |
| GET | `/auth/me` | auth | — | `{data:{user}}` |
| GET | `/auth/email/verify/{id}/{hash}?expires&signature` | — (middleware `signed`) | — | Link trong email → redirect `FRONTEND_URL/auth/login?verified=1` |
| POST | `/auth/email/resend` | — | `email` | 200 luôn cùng thông báo |
| POST | `/auth/forgot-password` | — | `email` | 200 *"Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu."* |
| POST | `/auth/reset-password` | — | `token, email, mat_khau, mat_khau_confirmation` | 200; token cũ bị thu hồi |
| PATCH | `/auth/password` | auth | `mat_khau_hien_tai, mat_khau, mat_khau_confirmation` | 200 |

Đối tượng `user` (dùng chung):

```json
{
  "id": 5, "ho_ten": "Nguyễn Thị An", "email": "an@demo.local",
  "so_dien_thoai": "0912345678", "vai_tro": "PHU_HUYNH", "trang_thai": "ACTIVE",
  "email_verified_at": "2026-11-01T09:00:00+07:00", "anh_dai_dien_url": null,
  "so_thong_bao_chua_doc": 3
}
```

Mã lỗi đăng nhập: `INVALID_CREDENTIALS` (401), `EMAIL_NOT_VERIFIED` (403), `ACCOUNT_INACTIVE` (403, kèm `ly_do_khoa`).

### 2.3. Hồ sơ tài khoản

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| GET | `/auth/profile` | PH,GT | `{data:{user, profile, skills?}}` — `skills` chỉ có với GT | §3 |
| PATCH | `/auth/profile` | PH,GT | Body PH: `ho_ten, so_dien_thoai?, dia_chi_chi_tiet?, tinh_thanh_id?, phuong_xa_id?`. Body GT: `ho_ten, so_dien_thoai?, gioi_thieu?, kinh_nghiem_nam?, dia_chi_lam_viec?, tinh_thanh_id?, phuong_xa_id?` | §3.1–3.2 |
| POST | `/auth/avatar` | PH,GT | multipart `avatar` (jpg/png/webp ≤ 2 MB) → `{data:{anh_dai_dien_url}}` | |

`profile` của GT gồm: `id, gioi_thieu, kinh_nghiem_nam, dia_chi_lam_viec, tinh_thanh_id, phuong_xa_id, ten_tinh_thanh, ten_phuong_xa, trang_thai_kyc, diem_danh_gia_tb, so_luot_danh_gia, so_ca_hoan_thanh, gia_thap_nhat`. (Bản cũ hiển thị điểm/số ca/giá luôn = 0 vì API không trả — bản mới phải trả.)

### 2.4. Hồ sơ trẻ (PH)

| Method | Path | Body / ghi chú | Ref |
|---|---|---|---|
| GET | `/children` | `data[tre_nho]` mới nhất trước, không gồm bản đã xóa mềm | §3.4 |
| POST | `/children` | `ho_ten*, ngay_sinh?, gioi_tinh?, nhom_mau?, di_ung?, tinh_cach?, so_thich?, luu_y_dac_biet?` → 201 *"Tạo hồ sơ trẻ thành công."* | §3.4 |
| PUT | `/children/{id}` | như POST (các trường gửi lên sẽ được cập nhật) → *"Cập nhật thành công."* | §3.4 |
| DELETE | `/children/{id}` | soft delete → *"Đã xóa hồ sơ trẻ thành công."*; 409 nếu đang có đơn hoạt động | §3.4 |

Đối tượng `tre_nho`: `id, ho_ten, ngay_sinh, tuoi_hien_thi ("5 tuổi" | "8 tháng tuổi"), gioi_tinh, nhom_mau, di_ung, tinh_cach, so_thich, luu_y_dac_biet, created_at`.

### 2.5. Tìm kiếm người giữ trẻ (công khai)

`GET /caregivers?search=&skill_id=&province_id=&ward_id=&price_min=&price_max=&service_type=&min_rating=&sort=&page=&per_page=` — §4.2

```json
{
  "data": [{
    "id": 3, "ho_ten": "Trần Thu Hà", "anh_dai_dien_url": null,
    "gioi_thieu": "…", "kinh_nghiem_nam": 4, "dia_chi_lam_viec": "…",
    "ten_tinh_thanh": "Hà Nội", "ten_phuong_xa": "Phường Cầu Giấy",
    "diem_danh_gia_tb": 4.8, "so_luot_danh_gia": 12, "trang_thai_kyc": "VERIFIED",
    "hourly_rate": 120000,
    "skills": [{"skill_id": 2, "ten": "Kèm Toán", "nhom_ky_nang": "HOC_VAN", "muc_do": "NANG_CAO"}],
    "pricing_packages": [{"id": 7, "ten_goi_dich_vu": "Trông trẻ theo giờ", "loai_dich_vu": "CHAM_SOC", "don_vi_tinh": "THEO_GIO", "don_gia": 120000, "mo_ta": null}]
  }],
  "meta": { "current_page": 1, "per_page": 12, "total": 1, "last_page": 1 }
}
```

`GET /caregivers/{id}` — §4.3

```json
{
  "data": {
    "caregiver": { "...như trên, không có email/SĐT/ngân hàng..." },
    "skills": [{"id": 2, "ten": "Kèm Toán", "nhom_ky_nang": "HOC_VAN", "muc_do": "NANG_CAO", "kinh_nghiem_nam": 3, "mo_ta_kinh_nghiem": "…"}],
    "pricing_packages": [ ],
    "reviews": [{"id": 1, "so_sao": 5, "diem_an_toan": 5, "diem_chuyen_mon": 5, "diem_thai_do": 4, "nhan_xet": "…", "created_at": "…", "ten_phu_huynh": "Lê M."}],
    "weekly_availability": [{"day": 1, "start": "08:00", "end": "10:00", "valid_from": null, "valid_to": null}],
    "booked_slots": [{"start": "2026-11-20T08:00:00+07:00", "end": "2026-11-20T11:00:00+07:00"}],
    "upcoming_leaves": [{"start": "…", "end": "…", "ca_ngay": true}]
  }
}
```

Tên phụ huynh trong đánh giá rút gọn (họ + chữ cái đầu tên) để bảo vệ riêng tư.

### 2.6. Đơn đặt lịch

| Method | Path | Vai trò | Body | Ref |
|---|---|---|---|---|
| GET | `/bookings?status=&from=&to=&page=` | PH,GT | `status` có thể nhiều giá trị cách dấu phẩy | §8.7 |
| GET | `/bookings/{id}` | PH,GT (bên của đơn) | chi tiết + `history[]` (lịch sử trạng thái) + `can[]` (hành động được phép) | §8.6 |
| POST | `/bookings` | PH | `nguoi_giu_tre_id, tre_nho_id, bang_gia_dich_vu_id, thoi_gian_bat_dau, thoi_gian_ket_thuc, dia_chi_cham_soc?, ghi_chu_yeu_cau?` | §8.2–8.5 |
| POST | `/bookings/quote` | PH | như POST, **không tạo đơn**, trả `{so_luong_tinh_tien, tong_tien, ty_le_coc, tien_coc, con_lai}` hoặc lỗi kiểm tra | §8.4 |
| PATCH | `/bookings/{id}/status` | GT | `status: ACCEPTED \| REJECTED`, `reason?` (≤500) | §8.6 |
| PATCH | `/bookings/{id}/cancel` | PH | `reason?` (≤500) | §8.6 |
| PATCH | `/bookings/{id}/start` | GT | — → IN_PROGRESS | §8.6 [MỚI] |
| PATCH | `/bookings/{id}/finish` | GT | `tom_tat?` → WAITING_PARENT_CONFIRMATION | §8.6 [MỚI] |
| PATCH | `/bookings/{id}/confirm-completion` | PH | — → COMPLETED | §8.6 [MỚI] |
| GET | `/bookings/{id}/family-profile` | GT (của đơn) | xem dưới | §8.8 |

Đối tượng `booking` (danh sách & chi tiết):

```json
{
  "id": 12, "trang_thai": "ACCEPTED",
  "thoi_gian_bat_dau": "2026-11-20T08:00:00+07:00", "thoi_gian_ket_thuc": "2026-11-20T11:00:00+07:00",
  "dia_chi_cham_soc": "12 Ngõ 34 Trần Thái Tông, Cầu Giấy, Hà Nội",
  "ghi_chu_yeu_cau": "Kỹ năng mong muốn: Kèm Toán\nBé uống sữa lúc 9h",
  "ly_do_tu_choi": null, "ly_do_huy": null,
  "ten_goi_dich_vu_snapshot": "Trông trẻ theo giờ", "loai_dich_vu_snapshot": "CHAM_SOC",
  "don_vi_tinh_snapshot": "THEO_GIO", "don_gia_snapshot": 120000,
  "so_luong_tinh_tien": 3, "tong_tien": 360000, "ty_le_coc": 30, "tien_coc": 108000,
  "han_thanh_toan_coc": "2026-11-19T10:15:00+07:00",
  "trang_thai_coc": "PENDING", "noi_dung_chuyen_khoan": "COC 12",
  "phu_huynh": {"ten": "Nguyễn Thị An", "so_dien_thoai": "0912345678"},
  "nguoi_giu_tre": {"id": 3, "ten": "Trần Thu Hà", "so_dien_thoai": "0987…", "anh_dai_dien_url": null},
  "tre": {"id": 4, "ho_ten": "Bé Na", "tuoi_hien_thi": "5 tuổi", "gioi_tinh": "NU", "di_ung": "Đậu phộng", "luu_y_dac_biet": null},
  "created_at": "…"
}
```
- `phu_huynh.so_dien_thoai`, `tre.di_ung`, `tre.luu_y_dac_biet` là `null` với người giữ trẻ khi đơn còn PENDING (§3.5).
- `nguoi_giu_tre.so_dien_thoai` chỉ trả cho phụ huynh từ CONFIRMED.
- Danh sách của phụ huynh có thêm ở cấp gốc: `payment_account: {bank_name, account_number, account_name}`.

Response `POST /bookings` (201):

```json
{
  "message": "Đã tạo yêu cầu đặt lịch. Vui lòng chuyển khoản cọc để hệ thống đối soát.",
  "data": {
    "booking_id": 12,
    "payment": {
      "amount": 108000, "status": "PENDING",
      "bank_name": "Vietcombank", "account_number": "0123456789", "account_name": "CONG TY CARENEST",
      "transfer_content": "COC 12", "deadline": "2026-11-19T10:15:00+07:00",
      "vietqr_url": "https://img.vietqr.io/image/…"
    }
  }
}
```

Response `GET /bookings/{id}/family-profile`:

```json
{
  "data": {
    "booking": {"id": 12, "trang_thai": "CONFIRMED", "tong_tien": 360000, "tien_coc": 108000},
    "parent": {"name": "…", "phone": "…", "emergencyPhone": "…", "address": "…", "mapUrl": "https://www.google.com/maps/search/?api=1&query=…", "note": "…"},
    "children": [{"id": "4", "name": "Bé Na", "age": 5, "gender": "Bé gái", "bloodType": "O",
                  "allergies": ["Đậu phộng"], "medicalNotes": "Hen suyễn khi trời lạnh",
                  "personality": "…", "hobbies": "…"}],
    "shiftDate": "2026-11-20", "shiftTime": "08:00 - 11:00"
  }
}
```

### 2.7. Thanh toán

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| POST | `/payments/webhook` | header `X-Webhook-Secret` | Webhook **mô phỏng**: `{transfer_content:"COC 12", amount:108000, bank_ref:"FT2611…"}` → 200 idempotent | §9.2 |

(Xác nhận cọc thủ công thực hiện trong Filament, không qua API.)

### 2.8. Nhật ký ca làm

| Method | Path | Vai trò | Body | Ref |
|---|---|---|---|---|
| GET | `/daily-logs?booking_id=&date=` | PH,GT | `data[{id, don_dat_lich_id, loai_nhat_ky, noi_dung, thoi_diem, nguoi_gui, tep:[{id, loai_tep, url, ten_tep_goc}]}]` tăng dần theo thời điểm; `url` là URL ký 10 phút | §10 |
| POST | `/daily-logs` | GT | multipart: `don_dat_lich_id, loai_nhat_ky, noi_dung, anh[]?` (≤4) → 201 *"Gửi nhật ký thành công."* | §10.1 |

### 2.9. Người giữ trẻ — hồ sơ chuyên môn

| Method | Path | Body | Ref |
|---|---|---|---|
| GET | `/caregiver/profile` | `{data:{user, profile, skills}}` | §3.2 |
| POST | `/caregiver/skills` | `danh_muc_ky_nang_id, muc_do, kinh_nghiem_nam, mo_ta_kinh_nghiem?` → 201 *"Đã thêm kỹ năng vào hồ sơ."* | §3.3 |
| PUT | `/caregiver/skills/{id}` | `muc_do, kinh_nghiem_nam, mo_ta_kinh_nghiem?` → *"Đã cập nhật kỹ năng."* | §3.3 |
| DELETE | `/caregiver/skills/{id}` | 409 nếu đang được tham chiếu | §3.3 |
| GET | `/caregiver/services` | `data[bang_gia_dich_vu]` (đang hoạt động trước) | §6 |
| POST | `/caregiver/services` | `ten_goi_dich_vu, loai_dich_vu, don_vi_tinh, don_gia, mo_ta?, danh_muc_ky_nang_id?` → 201 | §6 |
| PUT | `/caregiver/services/{id}` | như POST + `dang_hoat_dong` (bắt buộc) | §6 |
| GET | `/caregiver/availability` | `{data:{slots:[{id, day, start, end}], booked:[{day, start, end}]}}` | §7.1 |
| PUT | `/caregiver/availability` | `{slots:[{day:1..7, start:"HH:mm", end:"HH:mm"}]}` → *"Đã cập nhật lịch rảnh thành công."* | §7.1 |
| GET | `/caregiver/blocked-times` | khoảng nghỉ chưa kết thúc | §7.2 |
| POST | `/caregiver/blocked-times` | `thoi_gian_bat_dau, thoi_gian_ket_thuc, ly_do?, ca_ngay?` → 201 (`warning?` nếu trùng đơn PENDING) | §7.2 |
| DELETE | `/caregiver/blocked-times/{id}` | *"Đã xóa khoảng nghỉ."* | §7.2 |
| GET | `/caregiver/kyc` | `{data:{status, documents:[{id, loai_giay_to, ten_giay_to, trang_thai_duyet, ly_do_tu_choi, thoi_diem_duyet}]}}` | §5 |
| POST | `/caregiver/kyc` | multipart `cccd_front, cccd_back, certificates[]?` (≤5), `certificate_types[]?` (`BANG_CAP\|CHUNG_CHI`), `certificate_skill_ids[]?` → 201 `{status:"PENDING"}` | §5.2 |

### 2.10. Người giữ trẻ — thu nhập

| Method | Path | Body / Response | Ref |
|---|---|---|---|
| GET | `/caregiver/earnings` | `{data:{summary:{completed_jobs, gross_amount, net_amount, month_amount, available_balance, pending_payout, paid_out}, weekly:[{week_start, amount}], bank:{ten_ngan_hang, chu_tai_khoan, so_tai_khoan_masked, has_account_number}, transactions:[{id, date, service_name, ten_tre, ten_phu_huynh, amount, fee, net_amount, reserved_amount, settlement_status: "SETTLED"\|"PROCESSING"}], payouts:[{id, so_tien, trang_thai, created_at}]}}` | §9.3 |
| POST | `/caregiver/earnings/withdraw` | `amount` → 202 `{message, data:{transaction_ids}}` | §9.3 |
| PATCH | `/caregiver/bank-account` | `ten_ngan_hang, chu_tai_khoan, so_tai_khoan` (đều bắt buộc) → *"Đã lưu tài khoản ngân hàng."* | §9.3 |

> Bản cũ có 2 endpoint trùng chức năng `/caregiver/income` và `/caregiver/earnings`, 2 trang tương ứng. Bản mới **gộp thành một** endpoint và một trang `/caregiver/earnings`.

### 2.11. Đánh giá [MỚI]

| Method | Path | Vai trò | Body | Ref |
|---|---|---|---|---|
| GET | `/reviews/pending` | PH,GT | Các đơn COMPLETED mình chưa đánh giá (còn hạn) | §11 |
| GET | `/reviews/mine` | PH,GT | Đánh giá mình đã viết / đã nhận | §11 |
| POST | `/bookings/{id}/review` | PH,GT | PH: `diem_an_toan, diem_chuyen_mon, diem_thai_do, nhan_xet?`; GT: `diem_tong, nhan_xet?` → 201 | §11 |
| PUT | `/reviews/{id}` | người viết | trong 7 ngày | §11 |

### 2.12. Trò chuyện [MỚI]

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| GET | `/conversations` | PH,GT | `data[{id, doi_phuong:{ten, anh_dai_dien_url, dang_truc_tuyen}, tin_cuoi, so_chua_doc, updated_at}]` | §12 |
| POST | `/conversations` | PH,GT | `booking_id` → tạo hoặc trả hội thoại có sẵn | §12 |
| GET | `/conversations/{id}/messages?after_id=` | thành viên | tin nhắn tăng dần; `after_id` cho polling | §12 |
| POST | `/conversations/{id}/messages` | thành viên | `noi_dung` hoặc multipart `anh` | §12 |
| PATCH | `/conversations/{id}/read` | thành viên | đánh dấu đã đọc | §12 |

### 2.13. Thông báo [MỚI]

| Method | Path | Vai trò | Mô tả |
|---|---|---|---|
| GET | `/notifications?unread=1&page=` | auth | `data[{id, loai_thong_bao, tieu_de, noi_dung, don_dat_lich_id, du_lieu, da_doc_luc, created_at}]` + `meta.unread_count` |
| PATCH | `/notifications/{id}/read` | auth | |
| PATCH | `/notifications/read-all` | auth | |

### 2.14. File riêng tư

| Method | Path | Mô tả |
|---|---|---|
| GET | `/files/private/{path}?expires&signature` | Phục vụ file từ disk private; middleware `signed`. URL chỉ được sinh bởi backend sau khi đã kiểm tra quyền. Không có endpoint nào nhận `path` tự do từ người dùng |

---

## 3. CORS & cấu hình

- `config/cors.php`: `allowed_origins = [FRONTEND_URL]`, `paths = ['api/*']`, `supports_credentials = false` (dùng Bearer token, không dùng cookie cho API).
- Rate limit: `api` 120 request/phút/user; `login` 5/phút/(email+IP); `register`, `forgot-password` 3/phút/IP.

## 4. Kiểm thử thủ công nhanh

```bash
# Đăng nhập lấy token (tài khoản seed)
curl -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"parent1@demo.local","mat_khau":"Demo@123456"}'

# Gọi API riêng tư
curl -s http://127.0.0.1:8000/api/children -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

Nhóm nên dùng chung 1 collection Postman/Bruno lưu trong `docs/api/` (không lưu token thật).
