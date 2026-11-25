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
| GET | `/health` | — | `{"status":"ok","database":"connected"}` (200) hoặc `{"status":"degraded","database":"disconnected"}` (503). Không qua rate limit (bộ đếm nằm trong cache DB) | |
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
| POST | `/auth/avatar` | PH,GT | multipart `avatar` (jpg/png/webp ≤ 2 MB) → `{message, data:{anh_dai_dien_url}}`; ảnh cũ bị xóa | |

`profile` của PH gồm: `id, dia_chi_chi_tiet, tinh_thanh_id, phuong_xa_id, ten_tinh_thanh, ten_phuong_xa`.
`profile` của GT gồm: `id, gioi_thieu, kinh_nghiem_nam, dia_chi_lam_viec, tinh_thanh_id, phuong_xa_id, ten_tinh_thanh, ten_phuong_xa, trang_thai_kyc, diem_danh_gia_tb, so_luot_danh_gia, so_ca_hoan_thanh, gia_thap_nhat, trang_thai_nhan_viec, tam_ngung_den`. (Bản cũ hiển thị điểm/số ca/giá luôn = 0 vì API không trả — bản mới phải trả.) `gia_thap_nhat` = đơn giá thấp nhất trong các gói đang hoạt động (null nếu chưa có gói).

`PATCH /auth/profile` chỉ cập nhật trường được gửi lên; trả `{message:"Cập nhật hồ sơ thành công.", data:{user, profile, skills?}}`. Đổi tỉnh mà không gửi phường → phường cũ bị bỏ nếu không thuộc tỉnh mới. SĐT sai / trùng → 422 `errors.so_dien_thoai` (*"Số điện thoại không hợp lệ."* / *"Số điện thoại đã được tài khoản khác sử dụng."*).

Đối tượng `skill` (trong `skills`): `id, danh_muc_ky_nang_id, ten, nhom_ky_nang, bieu_tuong, muc_do, kinh_nghiem_nam, mo_ta_kinh_nghiem`.

### 2.4. Hồ sơ trẻ (PH)

| Method | Path | Body / ghi chú | Ref |
|---|---|---|---|
| GET | `/children` | `data[tre_nho]` mới nhất trước, không gồm bản đã xóa mềm | §3.4 |
| POST | `/children` | `ho_ten*, ngay_sinh?, gioi_tinh?, nhom_mau?, di_ung?, tinh_cach?, so_thich?, luu_y_dac_biet?` → 201 *"Tạo hồ sơ trẻ thành công."* | §3.4 |
| PUT | `/children/{id}` | như POST (các trường gửi lên sẽ được cập nhật) → *"Cập nhật thành công."* | §3.4 |
| DELETE | `/children/{id}` | soft delete → *"Đã xóa hồ sơ trẻ thành công."*; 409 nếu đang có đơn hoạt động | §3.4 |

Đối tượng `tre_nho`: `id, ho_ten, ngay_sinh, tuoi_hien_thi ("5 tuổi" | "8 tháng tuổi"), gioi_tinh, nhom_mau, di_ung, tinh_cach, so_thich, luu_y_dac_biet, created_at`.

### 2.5. Tìm kiếm người giữ trẻ (công khai)

`GET /caregivers?search=&skill_id=&province_id=&ward_id=&price_min=&price_max=&service_type=&min_rating=&need_days=&need_part=&need_from=&need_to=&free_only=&sort=&page=&per_page=` — 03 §4.2, §7.4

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
    "work_schedule": {
      "trang_thai_nhan_viec": "DANG_NHAN", "tam_ngung_den": null,
      "ghi_chu_lich": "Có thể làm tối muộn nếu báo trước 1 ngày",
      "dat_truoc_toi_thieu_gio": 3, "dat_truoc_toi_da_tuan": 8,
      "khung_gio": [{"thu": 1, "bat_dau": "07:30", "ket_thuc": "11:30"}, {"thu": 1, "bat_dau": "18:00", "ket_thuc": "22:00"}],
      "buoi_theo_thu": {"1": ["SANG","TOI"], "2": ["SANG","TOI"], "6": ["SANG","CHIEU"], "7": []},
      "tom_tat": "Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · Chủ Nhật: nghỉ",
      "chips": ["Sáng T2–T6", "Tối T2–T6", "Cả ngày T7"],
      "tong_gio_tuan": 49
    }
  }
}
```

`GET /caregivers/{id}/free-time?from=YYYY-MM-DD&to=YYYY-MM-DD` — giờ còn trống thực tế (tối đa 31 ngày/lần, mặc định 14 ngày từ hôm nay; ngày ngoài [hôm nay, cửa sổ nhận đặt] bị cắt bỏ) — 03 §7.3

```json
{
  "data": [
    {"ngay": "2026-11-20", "thu": 5, "con_trong": [{"start": "07:30", "end": "09:00"}, {"start": "18:00", "end": "22:00"}], "nghi": false},
    {"ngay": "2026-11-21", "thu": 6, "con_trong": [], "nghi": true}
  ]
}
```
Không trả thông tin đơn hay gia đình — chỉ khoảng thời gian.

Mỗi phần tử trong `GET /caregivers` có thêm `schedule_chips[]`, `trang_thai_nhan_viec`, và khi có tham số `need_*`: `schedule_match = {dap_ung, tong, chi_tiet:[{thu, can, dap_ung}]}` (03 §7.4).

`GET /caregivers/compare?ids=3,7,9` [MỚI] — tối đa 3 người: hồ sơ rút gọn + `work_schedule` + giá thấp nhất + điểm, để trang so sánh hiển thị cạnh nhau. Giữ đúng thứ tự `ids`; người không công khai bị bỏ qua; nhận thêm `need_*` để trả `schedule_match` (tô viền khung cần). Quá 3 id → 422.

`work_schedule` đầy đủ (dùng cho chi tiết, so sánh, `GET/PUT /caregiver/work-schedule`): `trang_thai_nhan_viec, tam_ngung_den, ghi_chu_lich, dat_truoc_toi_thieu_gio, dat_truoc_toi_da_tuan, nghi_giua_ca_phut, khung_gio[], buoi_theo_thu, tom_tat, chips, tong_gio_tuan`. Đánh giá trong chi tiết: tối đa 20, `ten_phu_huynh` rút gọn (*"Lê Văn Minh"* → *"Lê M."*).


Tên phụ huynh trong đánh giá rút gọn (họ + chữ cái đầu tên) để bảo vệ riêng tư.

### 2.6. Đơn đặt lịch

| Method | Path | Vai trò | Body | Ref |
|---|---|---|---|---|
| GET | `/bookings?status=&from=&to=&page=` | PH,GT | `status` có thể nhiều giá trị cách dấu phẩy | §8.7 |
| GET | `/bookings/{id}` | PH,GT (bên của đơn) | chi tiết + `history[]` (lịch sử trạng thái) + `can[]` (hành động được phép) | §8.6 |
| POST | `/bookings` | PH | `nguoi_giu_tre_id, tre_nho_id, bang_gia_dich_vu_id, thoi_gian_bat_dau, thoi_gian_ket_thuc, phuong_thuc_thanh_toan (COC\|TOAN_BO), lap_lai_so_tuan?, dia_chi_cham_soc?, ghi_chu_yeu_cau?` — có `lap_lai_so_tuan` (2–12) thì tạo chuỗi định kỳ (luôn trả toàn bộ theo đợt) | §8.2–8.5, 09 §2 |
| POST | `/bookings/quote` | PH | như POST, **không tạo đơn**; xem dưới | §8.3–8.4 |
| PATCH | `/bookings/{id}/status` | GT | `status: ACCEPTED \| REJECTED`, `reason?` (≤500) — chỉ đơn lẻ; buổi của chuỗi → 409 *"Vui lòng xử lý ở cấp lịch định kỳ."* | §8.6 |
| GET | `/bookings/{id}/cancel-preview` | PH,GT (bên của đơn) | `{bac, phi_huy, so_tien_hoan, noi_nhan_hoan_tien, giai_thich}` — PH xem phí; GT xem "phụ huynh được hoàn 100%" và cảnh báo vi phạm nếu < 24 giờ | 09 §5.4 |
| PATCH | `/bookings/{id}/cancel` | PH | `reason?` (≤500), `noi_nhan_hoan_tien?` (`VI\|NGAN_HANG`) — PENDING/ACCEPTED/CONFIRMED; phí theo 09 §5.1; trả `{phi_huy, so_tien_hoan, noi_nhan_hoan_tien}` | §8.6, 09 §5 |
| PATCH | `/bookings/{id}/caregiver-cancel` | GT | `reason` (bắt buộc) — ACCEPTED/CONFIRMED; hoàn 100% cho phụ huynh | 09 §5.2 [MỚI] |
| POST | `/bookings/{id}/report-no-show` | PH,GT | multipart: `mo_ta (≥20)`, `anh[]?` (GT bắt buộc ≥1 ảnh check-in) — sau giờ bắt đầu ≥ 30 phút. PH báo người giữ trẻ không đến (CONFIRMED) → hoàn 100% + khiếu nại `KHONG_DEN`; GT báo phụ huynh vắng mặt (CONFIRMED/IN_PROGRESS) → phí bậc D + khiếu nại `PHU_HUYNH_VANG_MAT` → 201 `{data:{khieu_nai, phi_huy, so_tien_hoan}}` | 09 §5 [MỚI] |
| POST | `/bookings/{id}/pay` | PH | `khoan` (`COC\|CON_LAI\|TOAN_BO`), `dung_vi` (bool) → trả lại khoản sau khi trừ ví: `{da_tru_vi, con_phai_chuyen, noi_dung_chuyen_khoan, vietqr_url, han}`; ví đủ → thanh toán xong ngay | 09 §2.2 [MỚI] |
| POST | `/bookings/{id}/disputes` | PH (GT với loại `THANH_TOAN`, `PHU_HUYNH_VANG_MAT`) | multipart: `loai, mo_ta (≥20), anh[]? (≤4, jpg/png/webp ≤5MB)` → 201 `{data: khieu_nai}`; đơn DISPUTED, escrow TRANH_CHAP; 409 `KHONG_THE_KHIEU_NAI` / `HET_HAN_KHIEU_NAI` / `DA_CO_KHIEU_NAI` | 09 §8 [MỚI] |
| GET | `/recurring-bookings?status=` | PH,GT | danh sách chuỗi: `{id, goi, thu_text, gio, ngay_bat_dau, so_tuan, tong_so_buoi, so_buoi_hoan_thanh, trang_thai, tre, doi_phuong, dot_thanh_toan_hien_tai}` | §8.3 |
| GET | `/recurring-bookings/{id}` | bên của chuỗi | chuỗi + `buoi[]` (booking rút gọn) + `dot_thanh_toan[]` `{dot, so_tien, han, trang_thai, noi_dung_chuyen_khoan}` | §8.3 |
| PATCH | `/recurring-bookings/{id}/accept` | GT | → `{data, rejected_sessions:[{ngay, ly_do}]}` | §8.3 |
| PATCH | `/recurring-bookings/{id}/reject` | GT | `reason?` | §8.3 |
| PATCH | `/recurring-bookings/{id}/cancel` | PH | `reason?`, `noi_nhan_hoan_tien?` — hủy các buổi còn lại theo 09 §5.5; trả `{sessions:[{id, ngay, phi_huy, so_tien_hoan}], tong_phi, tong_hoan}` (có `GET …/cancel-preview` tương ứng) | 09 §5.5 |
| POST | `/recurring-bookings/{id}/pay` | PH | `dot`, `dung_vi` — như `/bookings/{id}/pay` | 09 §7 |
| PATCH | `/bookings/{id}/start` | GT | — → IN_PROGRESS; 409 *"Phụ huynh chưa hoàn tất thanh toán."* nếu escrow chưa đủ 100% | §8.6, 09 §3 [MỚI] |
| PATCH | `/bookings/{id}/finish` | GT | `tom_tat?` → WAITING_PARENT_CONFIRMATION | §8.6 [MỚI] |
| PATCH | `/bookings/{id}/confirm-completion` | PH | — → COMPLETED + giải ngân | §8.6, 09 §3.1 [MỚI] |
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
  "phuong_thuc_thanh_toan": "COC", "trang_thai_tam_giu": "DA_COC", "so_tien_da_tra": 108000,
  "khoan_can_tra": {"loai": "CON_LAI", "so_tien": 252000, "han": "2026-11-20T06:00:00+07:00", "noi_dung_chuyen_khoan": "CL 12"},
  "han_phan_hoi": "2026-11-19T10:15:00+07:00", "han_khieu_nai": null,
  "phi_nen_tang": 36000, "tien_nguoi_giu_tre_nhan": 324000,
  "phi_huy": null, "so_tien_hoan": null, "ben_huy": null,
  "phu_huynh": {"ten": "Nguyễn Thị An", "so_dien_thoai": "0912345678"},
  "nguoi_giu_tre": {"id": 3, "ten": "Trần Thu Hà", "so_dien_thoai": "0987…", "anh_dai_dien_url": null},
  "tre": {"id": 4, "ho_ten": "Bé Na", "tuoi_hien_thi": "5 tuổi", "gioi_tinh": "NU", "di_ung": "Đậu phộng", "luu_y_dac_biet": null},
  "created_at": "…"
}
```
- `phu_huynh.so_dien_thoai`, `tre.di_ung`, `tre.luu_y_dac_biet` là `null` với người giữ trẻ khi đơn còn PENDING (§3.5).
- `nguoi_giu_tre.so_dien_thoai` chỉ trả cho phụ huynh từ CONFIRMED.
- `phi_nen_tang`, `tien_nguoi_giu_tre_nhan` chỉ trả cho người giữ trẻ và admin.
- `han_khieu_nai` có giá trị khi WAITING_PARENT_CONFIRMATION (= kết thúc ca + 24 giờ).
- Danh sách của phụ huynh có thêm ở cấp gốc: `payment_account: {bank_name, bank_bin, account_number, account_name}`, `so_du_vi`.
- Mỗi booking có thêm: `lich_dinh_ky: null | {id, so_thu_tu_buoi, tong_so_buoi, trang_thai, dot_thanh_toan}`; người giữ trẻ nhận thêm `ty_le_phi_nen_tang`.
- `khoan_can_tra` chỉ có với đơn lẻ (buổi của chuỗi trả theo đợt ở `/recurring-bookings/{id}`): ACCEPTED+COC → `COC`, ACCEPTED+TOAN_BO → `TOAN_BO`, CONFIRMED+COC chưa đủ → `CON_LAI`.
- Mỗi đơn có `khieu_nai_id` (khiếu nại gần nhất, null nếu chưa có) để mở `GET /disputes/{id}` và phản hồi.
- `can[]` có ở cả danh sách và chi tiết (danh sách không cần gọi chi tiết từng đơn).
- Chi tiết có `history[]: {trang_thai_cu, trang_thai_moi, loai_tac_nhan, ly_do, created_at}` (không lộ danh tính người thao tác) và `can[]` ∈ `cancel, pay, report-no-show, confirm-completion, dispute, review` (PH) · `accept, reject, caregiver-cancel, start, finish, report-no-show, review` (GT).
- `dot_thanh_toan[]` của chuỗi: `{dot, so_buoi, so_tien, da_tra, han, trang_thai (CHUA_TAO|CHO_THANH_TOAN|DA_THANH_TOAN|DA_HUY), noi_dung_chuyen_khoan}`.

Response `POST /bookings/quote`:

```json
{
  "data": {
    "goi": {"id": 9, "ten_goi_dich_vu": "Kèm Toán lớp 3"}, "gio_bat_dau": "18:00", "gio_ket_thuc": "19:30",
    "don_gia": 150000, "don_vi_tinh": "THEO_BUOI",
    "phuong_thuc_thanh_toan": "TOAN_BO",
    "buoi": [{"ngay": "2026-11-24", "so_luong_tinh_tien": 1, "tong_tien": 150000, "tien_coc": 45000, "dot_thanh_toan": 1}],
    "skipped": [{"ngay": "2026-12-08", "ly_do": "Người giữ trẻ nghỉ ngày này"}],
    "tong_chuoi": 1050000,
    "dot_thanh_toan": [{"dot": 1, "so_tien": 600000, "han": "sau khi người giữ trẻ chấp nhận 24 giờ"},
                       {"dot": 2, "so_tien": 450000, "han": "2026-12-20T18:00:00+07:00"}],
    "chinh_sach_huy": [{"bac": "B", "dieu_kien": "Còn ≥ 24 giờ", "phi_phan_tram": 0},
                       {"bac": "C", "dieu_kien": "Còn 4 – 24 giờ", "phi_phan_tram": 15},
                       {"bac": "D", "dieu_kien": "Còn < 4 giờ / vắng mặt", "phi_phan_tram": 30}],
    "so_du_vi": 50000
  }
}
```
Đơn lẻ: `buoi` có 1 phần tử, `skipped` rỗng, không có `dot_thanh_toan`; trả thêm `tong_tien`, `tien_coc`, `con_lai` theo `phuong_thuc_thanh_toan`. Cả hai trả thêm `dia_chi_cham_soc` (đã chuẩn hóa / lấy mặc định) và `han_phan_hoi`.

Response `POST /bookings` (201):

```json
{
  "message": "Đã gửi yêu cầu. Bạn sẽ được thông báo để thanh toán khi người giữ trẻ chấp nhận.",
  "data": {
    "booking_id": 12,
    "series_id": null, "booking_ids": [12], "skipped": [],
    "phuong_thuc_thanh_toan": "COC",
    "payment": null
  }
}
```
Yêu cầu thanh toán xuất hiện trong `booking.khoan_can_tra` sau khi người giữ trẻ chấp nhận (09 §2.1).

Response `GET /bookings/{id}/family-profile`:

```json
{
  "data": {
    "booking": {"id": 12, "trang_thai": "CONFIRMED", "tong_tien": 360000, "tien_nguoi_giu_tre_nhan": 324000, "trang_thai_tam_giu": "DA_THANH_TOAN_DU"},
    "parent": {"name": "…", "phone": "…", "emergencyPhone": "…", "address": "…", "mapUrl": "https://www.google.com/maps/search/?api=1&query=…", "note": "…"},
    "children": [{"id": "4", "name": "Bé Na", "age": 5, "gender": "Bé gái", "bloodType": "O",
                  "allergies": ["Đậu phộng"], "medicalNotes": "Hen suyễn khi trời lạnh",
                  "personality": "…", "hobbies": "…"}],
    "shiftDate": "2026-11-20", "shiftTime": "08:00 - 11:00"
  }
}
```

### 2.7. Thanh toán, ví, khiếu nại [MỚI]

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| POST | `/payments/webhook` | header `X-Webhook-Secret` | Webhook **mô phỏng**: `{transfer_content:"COC 12"\|"CL 12"\|"TT 12"\|"DK5 D2", amount, bank_ref, sender_account?}` → 200 `{data:{ket_qua, giao_dich_id}}`, `ket_qua` ∈ `AP_DUNG, VAO_VI_THIEU, VAO_VI_KHONG_KHOP, CHUA_XAC_DINH, DA_XU_LY_TRUOC` (idempotent theo `bank_ref`); sai/thiếu secret → 401. **Mặc định tắt** (`PAYMENT_WEBHOOK_SECRET` trống → mọi request 401), chỉ bật cho kiểm thử; vận hành thì admin xác nhận thủ công. Màn hình thanh toán dùng ảnh QR tĩnh, không dùng `vietqr_url` làm ảnh | 09 §2.3 |
| GET | `/wallet` | PH,GT | `{so_du_vi, dang_tam_giu, cho_rut, bank:{ten_ngan_hang, chu_tai_khoan, so_tai_khoan_masked, has_account_number}, noi_nhan_hoan_tien?}` — `dang_tam_giu`: PH = tiền đang trong escrow các đơn của mình; GT = thực nhận dự kiến các ca đã nhận chưa giải ngân | 09 §4 |
| GET | `/wallet/transactions?page=` | PH,GT | `bien_dong_vi` mới nhất trước: `{id, loai, so_tien, so_du_sau, don_dat_lich_id, ghi_chu, created_at}` | 09 §4 |
| POST | `/wallet/withdraw` | PH,GT | `amount` → 202 *"Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý."* | 09 §6.2 |
| PATCH | `/wallet/bank-account` | PH,GT | `ten_ngan_hang, chu_tai_khoan, so_tai_khoan` (bắt buộc) → *"Đã lưu tài khoản ngân hàng."* | 09 §6.2 |
| PATCH | `/wallet/refund-preference` | PH | `noi_nhan_hoan_tien` (`VI\|NGAN_HANG`; `NGAN_HANG` cần đã có tài khoản) | 09 §5.3 |
| GET | `/disputes/{id}` | 2 bên của đơn | `khieu_nai`: `{id, don_dat_lich_id, loai, nhan_loai, mo_ta, la_nguoi_tao, minh_chung:[{url, ben}], phan_hoi_ben_kia, han_phan_hoi, muc_tieu_xu_ly, trang_thai, ket_qua, so_tien_hoan, ly_do_quyet_dinh, thoi_diem_giai_quyet, created_at}` (URL ảnh ký 10 phút) | 09 §8 |
| POST | `/disputes/{id}/response` | bên còn lại | `noi_dung`, `anh[]?` — 1 lần, trong 24 giờ; tổng ảnh 2 bên ≤ 4 | 09 §8 |

(Xác nhận tiền vào thủ công, duyệt rút tiền, hoàn về ngân hàng và quyết định khiếu nại thực hiện trong Filament — 06.)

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
| DELETE | `/caregiver/skills/{id}` | *"Đã xóa kỹ năng khỏi hồ sơ."*; 409 `KY_NANG_DANG_DUOC_DUNG` nếu có giấy tờ KYC gắn kỹ năng hoặc gói **đang hoạt động** cùng kỹ năng | §3.3 |
| GET | `/caregiver/services` | `data[bang_gia_dich_vu]` (đang hoạt động trước) | §6 |
| POST | `/caregiver/services` | `ten_goi_dich_vu, loai_dich_vu, don_vi_tinh, don_gia (1..100.000.000), mo_ta?, danh_muc_ky_nang_id?` → 201 *"Đã thêm gói dịch vụ."* `{data: bang_gia_dich_vu}`. Đối tượng: `id, ten_goi_dich_vu, loai_dich_vu, don_vi_tinh, don_gia, mo_ta, danh_muc_ky_nang_id, ten_ky_nang, dang_hoat_dong, created_at` | §6 |
| PUT | `/caregiver/services/{id}` | như POST + `dang_hoat_dong` (bắt buộc) → *"Đã cập nhật gói dịch vụ."*. Không có DELETE | §6 |
| GET | `/caregiver/work-schedule` | `{data: work_schedule}` (như trên, kèm `nghi_giua_ca_phut`) | §7.1 |
| PUT | `/caregiver/work-schedule` | `{khung_gio:[{thu:1..7, bat_dau:"HH:mm", ket_thuc:"HH:mm"}], ghi_chu_lich?, trang_thai_nhan_viec?, tam_ngung_den?, dat_truoc_toi_thieu_gio?, dat_truoc_toi_da_tuan?, nghi_giua_ca_phut?}` → *"Đã cập nhật thời gian làm việc."* + `{warning?, affected_bookings[]}` | §7.1 |
| GET | `/caregiver/calendar?from=&to=` | lịch thực tế của mình theo ngày (mặc định tuần hiện tại T2–CN, tối đa 31 ngày): `{ngay, thu, khung_gio[], con_trong[], don_da_nhan[], yeu_cau_cho[], nghi[]}`; đơn: `{id, ten_tre, ten_phuong_xa, gio, trang_thai, lich_dinh_ky_id}` (không có dữ liệu y tế); nghỉ: `{id, ca_ngay, ly_do, thoi_gian_bat_dau, thoi_gian_ket_thuc}` | §7.3 |
| GET | `/caregiver/blocked-times` | khoảng nghỉ chưa kết thúc | §7.5 |
| POST | `/caregiver/blocked-times` | `thoi_gian_bat_dau, thoi_gian_ket_thuc (bỏ được khi ca_ngay), ly_do? (≤500), ca_ngay?` → 201 `{message, data:{id, thoi_gian_bat_dau, thoi_gian_ket_thuc, ly_do, ca_ngay}, auto_rejected_bookings:[id…]}`; trùng ca đã nhận → 422 `errors.thoi_gian_bat_dau` | §7.5 |
| DELETE | `/caregiver/blocked-times/{id}` | *"Đã xóa khoảng nghỉ."* | §7.5 |
| GET | `/caregiver/kyc` | `{data:{status, ly_do_huy_xac_minh, documents:[{id, loai_giay_to, ten_giay_to, ky_nang_nguoi_giu_tre_id, trang_thai_duyet, ly_do_tu_choi, thoi_diem_duyet, created_at}]}}` — không trả đường dẫn file | §5 |
| POST | `/caregiver/kyc` | multipart `cccd_front, cccd_back, certificates[]?` (≤5), `certificate_types[]?` (`BANG_CAP\|CHUNG_CHI`), `certificate_skill_ids[]?` → 201 `{message, data:{status:"PENDING"}}`; 409 `KYC_KHONG_THE_NOP` khi đang PENDING/VERIFIED; nộp lại sau REJECTED thay **toàn bộ** giấy tờ cũ | §5.2 |

### 2.10. Người giữ trẻ — thu nhập

| Method | Path | Body / Response | Ref |
|---|---|---|---|
| GET | `/caregiver/earnings?month=YYYY-MM` | `{data:{summary:{so_du_kha_dung, dang_tam_giu, cho_rut, thang:{so_ca, thu_lao_gop, phi_nen_tang, boi_thuong_huy, thuc_nhan}}, weekly:[{week_start, thuc_nhan}], transactions:[{booking_id, date, ten_tre, ten_goi, thu_lao, phi_nen_tang, thuc_nhan, trang_thai_tam_giu}]}}` | 09 §3, §6 |

Rút tiền và tài khoản ngân hàng dùng chung `/wallet/*` (2.7). [SỬA] Bản cũ có `/caregiver/income`, `/caregiver/earnings`, `/caregiver/earnings/withdraw`, `/caregiver/bank-account` — bản mới gộp như trên.

### 2.11. Lịch sử hợp đồng & đánh giá [SỬA — chốt 11/11/2026]

| Method | Path | Vai trò | Body / Response | Ref |
|---|---|---|---|---|
| GET | `/contracts?chua_danh_gia=1` | PH | Lịch sử hợp đồng đã kết thúc, mới trước: `data[{loai: DON_LE\|DINH_KY, id, ma ("#12" \| "DK5"), nguoi_giu_tre:{id, ten, anh_dai_dien_url}, ten_goi_dich_vu, ten_tre, tu, den, so_buoi_hoan_thanh, tong_tien, trang_thai_chuoi, ket_thuc_luc, han_danh_gia, danh_gia: null \| {...}, co_the_danh_gia}]`, `meta:{total, cho_danh_gia}` | §11 |
| POST | `/bookings/{id}/review` | PH | Đơn lẻ: `diem_an_toan, diem_chuyen_mon, diem_thai_do (1–5, bắt buộc), nhan_xet?` → 201 *"Cảm ơn bạn đã đánh giá!"* `{data: danh_gia}`; buổi của chuỗi → 409 `DANH_GIA_THEO_CHUOI` | §11 |
| POST | `/recurring-bookings/{id}/review` | PH | Cả chuỗi, body như trên; chuỗi chưa kết thúc → 409 `CHUA_HOAN_THANH` | §11 |
| GET | `/reviews/mine?page=` | PH,GT | PH: đánh giá đã viết · GT: đánh giá đã nhận (tên phụ huynh rút gọn), `meta.diem_trung_binh` cho GT | §11 |

Đối tượng `danh_gia`: `{id, diem_tong, diem_an_toan, diem_chuyen_mon, diem_thai_do, nhan_xet, don_dat_lich_id, lich_dinh_ky_id, created_at}`. Không có endpoint sửa/xóa. Lỗi chung: 409 `DA_DANH_GIA`, `HET_HAN_DANH_GIA`, `CHUA_HOAN_THANH`.

### 2.12. Trò chuyện [MỚI]

| Method | Path | Vai trò | Mô tả | Ref |
|---|---|---|---|---|
| GET | `/conversations` | PH,GT | `data[{id, doi_phuong:{ten, anh_dai_dien_url, dang_truc_tuyen}, tin_cuoi, so_chua_doc, updated_at}]` | §12 |
| POST | `/conversations` | PH,GT | `booking_id` → tạo hoặc trả hội thoại có sẵn | §12 |
| GET | `/conversations/{id}/messages?after_id=` | thành viên | tin nhắn tăng dần `{id, la_cua_toi, loai_tin_nhan, noi_dung, anh_url (ký 10 phút), da_doc_luc, created_at}`; `after_id` cho polling (tối đa 200), không có → 50 tin gần nhất | §12 |
| POST | `/conversations/{id}/messages` | thành viên | `noi_dung` (≤2000) hoặc multipart `anh` (jpg/png/webp ≤5MB) → 201; giới hạn 60 tin/phút; thông báo `TIN_NHAN_MOI` gộp 1 lần / hội thoại / 10 phút | §12 |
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
| GET | `/files/private/{path}?expires&signature` | Phục vụ file từ disk private; middleware `signed` (route name `files.private`). URL chỉ được sinh bởi `PrivateFileService::signedUrl()` sau khi đã kiểm tra quyền (KYC: 60 giây). Sai/hết hạn chữ ký → 403 `INVALID_SIGNATURE` *"Liên kết đã hết hạn hoặc không hợp lệ."*; không tồn tại → 404. Không có endpoint nào nhận `path` tự do từ người dùng |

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

Kiểm thử API bằng feature test backend (`php artisan test`) và E2E Playwright (`frontend/e2e/`); không còn duy trì collection Postman/Bruno.
