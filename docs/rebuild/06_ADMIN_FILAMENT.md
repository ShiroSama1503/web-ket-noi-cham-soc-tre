# 06 — TRANG QUẢN TRỊ (Laravel Filament)

> Đường dẫn `http://127.0.0.1:8000/admin`. Brand "Kết Nối Chăm Sóc Trẻ" (logo gia đình), màu primary `Color::Teal`, font `Be Vietnam Pro` (đồng bộ frontend), giao diện tiếng Việt.
> **Mọi quyền phải kiểm tra ở server** (Policy / `canAccess()` / `visible()` + `authorize()`), không chỉ ẩn nút.

---

## 1. Vai trò quản trị & ma trận quyền

| Chức năng | SUPER_ADMIN | ADMIN | MODERATOR | FINANCE |
|---|:-:|:-:|:-:|:-:|
| Vào panel (`is_active = true`) | ✅ | ✅ | ✅ | ✅ |
| Dashboard vận hành (người dùng, KYC, đơn) | ✅ | ✅ | ✅ (không có số tiền) | — |
| Dashboard tài chính (GMV, doanh thu, cọc) | ✅ | ✅ | — | ✅ |
| Quản lý tài khoản admin (`users`) | ✅ (mọi vai trò) | ✅ (không tạo/sửa SUPER_ADMIN, không tự nâng quyền) | — | — |
| Xem tài khoản ứng dụng | ✅ | ✅ | ✅ | ✅ (chỉ đọc) |
| Khóa / mở khóa tài khoản ứng dụng | ✅ | ✅ | — | — |
| Duyệt / từ chối KYC, xem file KYC | ✅ | ✅ | ✅ | — |
| Hủy xác minh người giữ trẻ | ✅ | ✅ | — | — |
| Danh mục kỹ năng (thêm/sửa/bật tắt) | ✅ | ✅ | ✅ | — |
| Tra cứu đơn + lịch sử trạng thái | ✅ | ✅ | ✅ | ✅ |
| Hủy đơn CONFIRMED (có hoàn tiền) | ✅ | ✅ | — | — |
| Xác nhận cọc, duyệt rút tiền, xử lý hoàn tiền | ✅ | — | — | ✅ |
| Ẩn đánh giá vi phạm | ✅ | ✅ | ✅ | — |
| Địa giới hành chính | ✅ | ✅ | — | — |

Không ai tự xóa hoặc tự hạ quyền chính mình. Không xóa cứng tài khoản ứng dụng, đơn, giao dịch.

---

## 2. Dashboard (`AdminStatsOverview` + biểu đồ)

### 2.1. Thẻ số liệu (lấy từ DB thật, không hard-code)

| Thẻ | Công thức | Ai thấy |
|---|---|---|
| Người dùng đang hoạt động | `nguoi_dung.trang_thai = ACTIVE` (tách Phụ huynh / Người giữ trẻ) | vận hành |
| Hồ sơ KYC chờ duyệt | `bang_cap_xac_thuc.trang_thai_duyet = PENDING` (màu warning) | vận hành |
| Ca đặt lịch trong tháng | tạo từ đầu tháng, trạng thái `ACCEPTED, CONFIRMED, IN_PROGRESS, COMPLETED` | vận hành |
| Đơn hoàn thành | `COMPLETED` | vận hành |
| Đơn đang xử lý | `ACCEPTED, CONFIRMED, IN_PROGRESS, WAITING_PARENT_CONFIRMATION` | vận hành |
| Tổng giá trị dịch vụ (GMV) | Σ `so_tien` giao dịch `DAT_COC, THANH_TOAN_CON_LAI` SUCCEEDED | tài chính |
| Doanh thu tiền cọc / phí nền tảng | Σ `PHI_NEN_TANG` SUCCEEDED | tài chính |
| Cọc chờ đối soát | đếm + tổng `DAT_COC` PENDING | tài chính |
| Lệnh rút chờ duyệt | đếm + tổng `GIAI_NGAN` PENDING | tài chính |

Định dạng tiền `1.250.000 ₫`.

### 2.2. Widget khác
- **Biểu đồ đường:** số đơn tạo theo từng ngày trong tháng (lọc tháng).
- **Bảng "Ca cần chú ý":** đánh giá `diem_tong < 3` trong 30 ngày, kèm link tới đơn.
- **Bảng "Đơn quá hạn cọc sắp tự hủy":** PENDING/ACCEPTED còn < 2 giờ đến `han_thanh_toan_coc`.

---

## 3. Resources

### 3.1. Tài khoản quản trị — `UserResource` (`users`)
- Bảng: Họ tên, Email, Vai trò (badge), Đang hoạt động, Ngày tạo. Lọc vai trò, trạng thái.
- Form: Họ tên * (≤255), Email * (unique), Vai trò * (SUPER_ADMIN chỉ hiện với SUPER_ADMIN; nhãn: Super Admin · Admin · Kiểm duyệt viên · Tài chính), Mật khẩu (≥ 12 ký tự, bắt buộc khi tạo; để trống khi sửa = không đổi; có nút hiện/ẩn), "Tài khoản đang hoạt động".
- Policy chặn: ADMIN sửa SUPER_ADMIN; bất kỳ ai tự đổi vai trò/tắt chính mình.

### 3.2. Người dùng ứng dụng — `ApplicationUserResource` (`nguoi_dung`)
- Tab nhanh: **Tất cả · Phụ huynh · Người giữ trẻ**.
- Bảng: Avatar, Họ tên (search), Email (search), SĐT, Vai trò (Phụ huynh / Người giữ trẻ / Gia sư), Trạng thái tài khoản (ACTIVE xanh / SUSPENDED đỏ / INACTIVE xám), Trạng thái KYC (Đã xác minh / Chờ xác minh / Bị từ chối / Chưa gửi / —), Ngày tham gia. Lọc vai trò, trạng thái, KYC.
- **Trang xem chi tiết** (Infolist): thông tin tài khoản; với phụ huynh: địa chỉ, danh sách bé (ẩn chi tiết y tế, chỉ đếm), đơn gần đây; với người giữ trẻ: hồ sơ, kỹ năng, bảng giá, KYC, điểm đánh giá, đơn gần đây.
- Hành động:
  - **"Khóa tài khoản"** (SUSPENDED / INACTIVE): modal bắt buộc nhập lý do → lưu `ly_do_khoa`, thu hồi toàn bộ token, gửi thông báo. Có xác nhận.
  - **"Mở khóa"** → ACTIVE, xóa `ly_do_khoa`.
  - **"Gửi thông báo hệ thống"**: tiêu đề + nội dung → tạo `thong_bao` loại `HE_THONG`.
  - Không có thao tác tạo mới / xóa / sửa email / sửa vai trò.

### 3.3. Kiểm duyệt KYC — `KycDocumentResource` (`bang_cap_xac_thuc`)
- Danh sách mặc định lọc **"Chờ duyệt"**, mới nhất trước. Cột: Người giữ trẻ (search), Loại giấy tờ (badge), Tên giấy tờ, Trạng thái (PENDING warning / APPROVED success / REJECTED danger), Ngày gửi, Ngày xử lý ("Chưa xử lý"), Admin duyệt.
- **Trang duyệt theo người giữ trẻ — Split View** (Page tùy chỉnh `ReviewCaregiverKyc`):
  - Trái: ảnh CCCD mặt trước, mặt sau, các chứng chỉ (ảnh hiển thị trực tiếp bằng URL ký 60 giây; PDF mở tab mới), phóng to được.
  - Phải: thông tin ứng viên để đối chiếu — họ tên, email, SĐT, khu vực, kinh nghiệm, kỹ năng khai báo, giới thiệu.
  - Mỗi giấy tờ có nút **"Duyệt"** (xanh, xác nhận "Xác nhận duyệt giấy tờ") và **"Từ chối"** (đỏ, modal "Từ chối giấy tờ xác minh" — lý do bắt buộc ≤2000, có gợi ý: *Bằng cấp chưa công chứng*, *CCCD mờ, không đọc được*, *Thông tin không khớp*, *Giấy tờ hết hạn*).
  - Header action **"Phê duyệt tất cả & Cấp Verified Badge"** (duyệt mọi giấy tờ PENDING trong 1 transaction).
  - Chỉ hiện nút với giấy tờ PENDING. Logic duyệt và tính lại trạng thái KYC: **03_NGHIEP_VU §5.3** (dùng chung `KycService`).
- Không bao giờ hiển thị đường dẫn công khai tới file KYC.

### 3.4. Danh mục kỹ năng — `SkillCategoryResource`
- Bảng: Tên kỹ năng, Nhóm (Chăm sóc / Học vấn / Ngoại ngữ / Thể thao / Năng khiếu / Khác), Biểu tượng (icon), Số người giữ trẻ đang dùng, Hiển thị trên bộ lọc (toggle). Lọc nhóm, trạng thái.
- Form: Tên kỹ năng * (≤150, unique), Slug (≤180, unique, "Tự tạo từ tên kỹ năng nếu để trống."), Nhóm *, Biểu tượng (chọn từ danh sách icon lucide), Mô tả (≤5000), "Đang hoạt động".
- Tắt danh mục đang được dùng → modal cảnh báo "Có N người giữ trẻ đang dùng kỹ năng này. Kỹ năng sẽ ẩn khỏi bộ lọc và hồ sơ công khai." Không cho xóa nếu đã có tham chiếu.

### 3.5. Đơn đặt lịch — `BookingResource` (chỉ đọc + hành động có kiểm soát)
- Bảng: Mã đơn, Phụ huynh, Người giữ trẻ, Bé, Thời gian ca, Gói, Tổng tiền, Tiền cọc, Trạng thái (nhãn + màu như 03 §8.6), Trạng thái cọc, Ngày tạo. Lọc trạng thái, khoảng ngày, người giữ trẻ.
- Trang xem: toàn bộ thông tin đơn, **timeline lịch sử trạng thái** (tác nhân USER/ADMIN/SYSTEM, người thực hiện, lý do, thời điểm), giao dịch liên quan, nhật ký ca (chỉ nội dung chữ), đánh giá.
- Hành động: **"Hủy đơn & hoàn cọc"** (chỉ CONFIRMED, SUPER_ADMIN/ADMIN, lý do bắt buộc) → ghi lịch sử với `loai_tac_nhan = ADMIN`, tạo `HOAN_TIEN`.
- **Không** có form sửa trạng thái tự do.

### 3.6. Giao dịch — `PaymentTransactionResource` (`giao_dich_thanh_toan`)
- Banner cố định: **"Thanh toán đang ở chế độ mô phỏng / chuyển khoản thủ công."**
- Bảng: Mã nội bộ, Đơn, Loại (Đặt cọc / Thanh toán còn lại / Hoàn tiền / Giải ngân / Phí nền tảng), Số tiền, Trạng thái, Mã đối soát ngân hàng, Thời điểm thanh toán. Lọc loại, trạng thái, ngày.
- Hành động (FINANCE, SUPER_ADMIN):
  - DAT_COC PENDING: **"Xác nhận đã nhận cọc"** — nhập mã đối soát (unique), số tiền thực nhận → `DepositService::markSucceeded()` (03 §9.2).
  - GIAI_NGAN PENDING: **"Đã chuyển khoản"** (SUCCEEDED, nhập mã đối soát) / **"Thất bại"** (FAILED, lý do — số dư được trả lại).
  - HOAN_TIEN PENDING: **"Đã hoàn tiền"** (SUCCEEDED; giao dịch cọc gốc → REFUNDED).
- Mọi hành động có xác nhận; ghi `du_lieu_webhook.admin_action = {admin_id, at, note}`.

### 3.7. Đánh giá — `ReviewResource`
- Bảng: Đơn, Người đánh giá → Người được đánh giá, Điểm tổng (sao), 3 điểm tiêu chí, Nhận xét (rút gọn), Ngày. Lọc "Dưới 3 sao".
- Hành động **"Ẩn đánh giá"** / **"Hiện lại"** (cần thêm cột `bi_an boolean default false` + `ly_do_an` — migration bổ sung, ghi vào 02_DATABASE khi làm). Ẩn xong gọi `CaregiverRatingService::refresh()` (đánh giá ẩn không tính điểm).

### 3.8. Địa giới — `ProvinceResource`, `WardResource`
CRUD đơn giản, bật/tắt `dang_hoat_dong`. Import CSV tùy chọn.

---

## 4. Yêu cầu chung cho Filament

- Mọi Resource khai báo `canViewAny/canCreate/canEdit/canDelete` theo ma trận §1 (dùng Policy `App\Policies\Admin\*`).
- Action có `->requiresConfirmation()` và gọi Service (không viết logic trong closure).
- Hành động ảnh hưởng dữ liệu ghi log `Log::channel('admin')` (admin_id, hành động, đối tượng) — không ghi dữ liệu nhạy cảm.
- Không N+1: dùng `->with()` / `modifyQueryUsing`.
- Nhãn tiếng Việt toàn bộ; ngày `d/m/Y H:i`.

## 5. Checklist QA quyền admin (Việt Trung phụ trách)

1. Chưa đăng nhập vào `/admin/*` → về trang login.
2. Tài khoản `is_active = false` → không đăng nhập được.
3. Token của phụ huynh/người giữ trẻ không vào được `/admin`; tài khoản admin không gọi được `/api/*` riêng tư.
4. MODERATOR không thấy số tiền, không thấy Resource giao dịch, không khóa được tài khoản.
5. FINANCE không duyệt được KYC, không mở được file KYC (kể cả gõ URL trực tiếp).
6. ADMIN không tạo/sửa được SUPER_ADMIN, không tự nâng quyền.
7. URL file KYC hết hạn sau 60 giây; sửa chữ ký → 403.
8. Duyệt KYC đồng thời bởi 2 admin → chỉ 1 thành công, người kia nhận "Hồ sơ này đã được xử lý trước đó."
9. Xác nhận cọc 2 lần cùng mã đối soát → lần 2 bị chặn.
10. Thống kê dashboard khớp với truy vấn SQL kiểm tra thủ công.
