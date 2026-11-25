# 09 — THANH TOÁN, TẠM GIỮ TIỀN (ESCROW), HỦY & HOÀN TIỀN, PHÍ NỀN TẢNG

> File này là **nguồn duy nhất** cho mọi quy tắc liên quan đến tiền. 03_NGHIEP_VU chỉ tham chiếu tới đây.
> Thanh toán vẫn là **chuyển khoản thủ công / webhook mô phỏng** (chưa tích hợp cổng thật). Mọi màn hình phải ghi rõ điều này. Không thu thập thông tin thẻ.
> Ký hiệu: **[GIỮ]** hành vi bản cũ · **[SỬA]** thay đổi hành vi bản cũ · **[MỚI]** chưa có trong bản cũ.

---

## 1. Nguyên tắc

1. **Tiền của phụ huynh luôn đi vào tài khoản trung gian của nền tảng**, không bao giờ chuyển thẳng cho người giữ trẻ. [GIỮ: cọc đã chuyển vào tài khoản nền tảng]
2. Tiền được **tạm giữ (escrow)** theo từng đơn. Chỉ **giải ngân** cho người giữ trẻ khi ca đã hoàn thành và hết thời gian khiếu nại.
3. Trước khi ca bắt đầu, **toàn bộ tiền ca phải nằm trong escrow** — người giữ trẻ chỉ đến làm khi chắc chắn được trả.
4. Hủy lịch theo **biểu phí công khai** (§5); phí hủy bù đắp cho người giữ trẻ.
5. Nền tảng tự trích **phí nền tảng** (§6) khi giải ngân.
6. Mọi biến động tiền đều ghi sổ (`giao_dich_thanh_toan`, `bien_dong_vi`) trong transaction, khóa dòng; đối soát được bằng tổng (§9).
7. Tất cả số tiền là **số nguyên VND**, làm tròn `round()` ở từng bước; phần chênh do làm tròn thuộc về người giữ trẻ.

---

## 2. Phương thức thanh toán của một đơn [MỚI]

Phụ huynh chọn ở bước 3 của trang đặt lịch:

| Phương thức | Cách trả | Khi nào xác nhận lịch (CONFIRMED) |
|---|---|---|
| **Đặt cọc** `COC` | ① Cọc `ty_le_coc`% (mặc định **30%**, cấu hình 20–30) · ② Phần còn lại trước giờ bắt đầu | Khi cọc vào escrow |
| **Thanh toán toàn bộ** `TOAN_BO` | Trả 100% một lần | Khi đủ 100% vào escrow |

Lịch định kỳ: luôn **thanh toán toàn bộ theo đợt** 4 buổi (§7).

### 2.1. Hạn thanh toán
Yêu cầu thanh toán chỉ được tạo **sau khi người giữ trẻ chấp nhận** [SỬA — bản cũ bắt chuyển cọc ngay khi gửi yêu cầu, dễ phải hoàn tiền khi bị từ chối].

| Khoản | Hạn | Quá hạn |
|---|---|---|
| Cọc (`COC`) hoặc toàn bộ (`TOAN_BO`) | `min(thời điểm chấp nhận + 24 giờ, giờ bắt đầu − 2 giờ)` (`BOOKING_DEPOSIT_DEADLINE_HOURS=24`, `BOOKING_BALANCE_DUE_HOURS=2`) | Đơn → CANCELLED (SYSTEM, *"Hệ thống tự hủy: quá hạn thanh toán."*), không mất phí (chưa có tiền) [GIỮ logic tự hủy] |
| Phần còn lại (`COC`) | Giờ bắt đầu − **2 giờ** | Đơn → CANCELLED (SYSTEM), coi như **phụ huynh hủy sát giờ**: áp dụng biểu phí §5 (bậc < 4 giờ), phần còn lại của tiền đã trả được hoàn |

Nhắc thanh toán: thông báo khi tạo yêu cầu, khi còn 6 giờ đến hạn, khi còn 1 giờ đến hạn (`payments:remind`, mỗi mốc 1 lần / yêu cầu — đánh dấu qua `thong_bao.du_lieu {giao_dich_id, moc}`; nếu đã nhắc mốc 1 giờ thì không nhắc lại mốc 6 giờ).

Yêu cầu chưa được chấp nhận cũng hết hạn: PENDING quá `min(tạo + 24 giờ, giờ bắt đầu − 2 giờ)` → CANCELLED (SYSTEM, *"Người giữ trẻ chưa phản hồi kịp."*), phụ huynh được gợi ý người khác phù hợp lịch. [MỚI]

### 2.2. Nguồn tiền
- **Chuyển khoản VietQR** đến tài khoản nền tảng, nội dung:

  | Khoản | Nội dung chuyển khoản |
  |---|---|
  | Cọc đơn #12 | `COC 12` [GIỮ] |
  | Phần còn lại đơn #12 | `CL 12` |
  | Toàn bộ đơn #12 | `TT 12` |
  | Đợt 2 của lịch định kỳ #DK5 | `DK5 D2` |

  Ảnh QR hiển thị: ảnh **tĩnh** `frontend/public/payment-qr.jpg` của tài khoản trung gian (không chứa số tiền, nội dung — phụ huynh nhập tay). Đổi tài khoản thì phải đổi cả ảnh và `BOOKING_PAYMENT_*`. API vẫn trả `vietqr_url` (`https://img.vietqr.io/image/<BANK_BIN>-<ACCOUNT>-compact2.png?amount=…&addInfo=…&accountName=…`) nhưng giao diện không dùng làm ảnh.
- **Số dư ví CareNest** (§4): checkbox "Dùng số dư ví (đang có X đ)". Ví đủ → thanh toán ngay, không cần chuyển khoản. Ví thiếu → trừ hết ví, chuyển khoản phần thiếu (QR hiện đúng số còn thiếu).

### 2.3. Ghi nhận tiền vào (SUPER_ADMIN / FINANCE xác nhận thủ công; webhook chỉ để kiểm thử) [GIỮ + SỬA]
Vận hành: admin đối chiếu sao kê → Giao dịch → "Xác nhận đã nhận tiền" trên yêu cầu đang chờ (mã đối soát không trùng, số tiền thực nhận, ghi chú). Hạn thanh toán vẫn áp dụng. Webhook mặc định tắt (khóa trống).

`PaymentService::nhanChuyenKhoan(noi_dung, so_tien, ma_doi_soat)`:
1. `ma_doi_soat_ngan_hang` UNIQUE ⇒ webhook gửi trùng bị bỏ qua (idempotent). [GIỮ]
2. Tìm khoản đang chờ theo nội dung. Không tìm thấy / đơn đã hủy → toàn bộ tiền **vào ví phụ huynh** (nhận diện qua nội dung; không nhận diện được → giao dịch `CHUA_XAC_DINH` để FINANCE xử lý tay).
3. Số tiền ≥ khoản cần → áp vào đơn, **phần dư vào ví** phụ huynh. Số tiền < khoản cần → **toàn bộ vào ví**, thông báo *"Bạn đã chuyển X đ, còn thiếu Y đ. Bấm 'Thanh toán bằng ví' để hoàn tất."*
4. Áp vào đơn: giao dịch `SUCCEEDED`, tăng `don_dat_lich.so_tien_da_tra`, cập nhật `trang_thai_tam_giu`; nếu đủ điều kiện → chuyển trạng thái đơn (§3).

---

## 3. Vòng đời tiền của một đơn (escrow)

`don_dat_lich.trang_thai_tam_giu`:

```
CHUA_THANH_TOAN ──cọc──► DA_COC ──phần còn lại──► DA_THANH_TOAN_DU
        └──────────────── toàn bộ ─────────────────────┘
                                                       │ ca kết thúc
                                                       ▼
                                              CHO_GIAI_NGAN ──(khiếu nại)──► TRANH_CHAP
                                                       │                        │ admin xử lý
                                                       ▼                        ▼
                                                 DA_GIAI_NGAN        DA_GIAI_NGAN / GIAI_NGAN_MOT_PHAN / DA_HOAN_TIEN
Hủy ở bất kỳ bước nào trước khi ca bắt đầu ──► DA_XU_LY_HUY (đã chia: hoàn tiền + phí hủy)
```

Gắn với trạng thái đơn (03 §8.6):

| Trạng thái đơn | Điều kiện tiền |
|---|---|
| ACCEPTED → CONFIRMED | `COC`: cọc vào escrow · `TOAN_BO`: đủ 100% |
| CONFIRMED → IN_PROGRESS ("Bắt đầu ca") | **Bắt buộc `DA_THANH_TOAN_DU`**. Nếu chưa đủ: nút bị khóa, hiển thị *"Phụ huynh chưa hoàn tất thanh toán. Vui lòng chưa bắt đầu ca."* |
| IN_PROGRESS → WAITING_PARENT_CONFIRMATION | người giữ trẻ "Kết thúc ca" = **bên người giữ trẻ xác nhận hoàn thành**; escrow → `CHO_GIAI_NGAN` |
| WAITING_PARENT_CONFIRMATION → COMPLETED | phụ huynh "Xác nhận hoàn tất" **hoặc** hết **thời gian khiếu nại 24 giờ** (`ESCROW_COMPLAINT_HOURS=24`) không phản hồi → **giải ngân ngay** (§3.1) |
| WAITING_PARENT_CONFIRMATION → **DISPUTED** [MỚI] | phụ huynh bấm "Báo cáo sự cố" trong thời gian khiếu nại → escrow `TRANH_CHAP`, **đóng băng** đến khi admin xử lý (§8) |

### 3.1. Giải ngân (`EscrowService::release`)
Trong 1 transaction, khóa đơn:
```
phi_nen_tang      = round(tong_tien × ty_le_phi_nen_tang / 100)     (snapshot lúc tạo đơn)
tien_nguoi_giu_tre = tong_tien − phi_nen_tang
```
- Giao dịch `GIAI_NGAN` (`NOI_BO`, SUCCEEDED, người nhận = người giữ trẻ, số tiền = `tien_nguoi_giu_tre`).
- Giao dịch `PHI_NEN_TANG` (`NOI_BO`, SUCCEEDED, số tiền = `phi_nen_tang`).
- `bien_dong_vi` +`tien_nguoi_giu_tre` cho người giữ trẻ (loại `THU_NHAP_CA_LAM`) → tiền vào **số dư khả dụng**, rút được ngay.
- Escrow → `DA_GIAI_NGAN`, ghi `thoi_diem_giai_ngan`. Thông báo cả hai bên.
- Idempotent: đơn đã `DA_GIAI_NGAN` thì không làm gì.

> [SỬA] Bản cũ tính "số dư khả dụng" bằng cách cộng `tong_tien` các đơn COMPLETED rồi trừ phần đã "giữ chỗ" từng đơn. Bản mới dùng **ví có sổ biến động**: đơn chỉ cộng vào ví khi giải ngân; rút tiền trừ ví. Đơn giản, đối soát được, không cần thuật toán phân bổ.

---

## 4. Ví CareNest [MỚI]

- Mỗi `nguoi_dung` (phụ huynh và người giữ trẻ) có **một ví**: `nguoi_dung.so_du_vi` (số dư cache) + sổ `bien_dong_vi` (mọi lần cộng/trừ, kèm `so_du_sau`). Cập nhật số dư và ghi sổ trong cùng transaction, khóa dòng `nguoi_dung`. Số dư không bao giờ âm (CHECK + kiểm tra).
- **Phụ huynh**: nhận tiền hoàn, tiền chuyển dư/thiếu; dùng để thanh toán đơn sau ("bảo lưu số dư"); có thể **yêu cầu rút về ngân hàng** (FINANCE duyệt, như người giữ trẻ).
- **Người giữ trẻ**: nhận thu nhập ca (đã trừ phí) và phí hủy được bồi thường; **rút về ngân hàng** (§6.2).
- Loại biến động: `NAP_TU_CHUYEN_KHOAN` · `THANH_TOAN_DON` (−) · `HOAN_TIEN` · `THU_NHAP_CA_LAM` · `BOI_THUONG_HUY` · `RUT_TIEN` (−) · `HOAN_RUT_TIEN` (rút thất bại, +) · `DIEU_CHINH_ADMIN` (±, bắt buộc ghi chú, chỉ SUPER_ADMIN/FINANCE).

---

## 5. Chính sách hủy lịch & hoàn tiền [MỚI — bản cũ chỉ cho hủy khi chưa cọc]

### 5.1. Phụ huynh hủy (hoặc bị hủy do không trả phần còn lại / vắng mặt)
Tính theo **thời gian còn lại đến giờ bắt đầu** tại thời điểm hủy. Phí tính trên **tổng tiền ca** (`tong_tien`), không vượt quá số tiền đã trả.

| Bậc | Thời điểm hủy | Phí hủy | Phụ huynh nhận lại |
|---|---|---|---|
| A | Đơn chưa được chấp nhận (PENDING) | 0 | 100% đã trả (thường là 0) |
| B | Còn **≥ 24 giờ** | **0** | **100%** đã trả |
| C | Còn **4 – 24 giờ** | **15%** tổng tiền (= 50% tiền cọc 30%) | phần còn lại |
| D | Còn **< 4 giờ**, hoặc quá hạn trả phần còn lại, hoặc **phụ huynh vắng mặt** (người giữ trẻ báo "Phụ huynh không có mặt" sau giờ bắt đầu 30 phút, kèm ảnh check-in tại địa chỉ) | **30%** tổng tiền (= 100% tiền cọc) | phần còn lại |

Cấu hình: `CANCEL_FREE_HOURS=24`, `CANCEL_LATE_HOURS=4`, `CANCEL_FEE_LATE_PERCENT=15`, `CANCEL_FEE_VERY_LATE_PERCENT=30`. Bảng này hiển thị **công khai** ở trang đặt lịch, trang đơn và chân trang ("Chính sách hủy lịch").

Phân chia phí hủy: người giữ trẻ nhận `phi_huy − round(phi_huy × ty_le_phi_nen_tang / 100)` vào ví (loại `BOI_THUONG_HUY`); phần phí nền tảng ghi `PHI_NEN_TANG`.

Ví dụ: ca 3 giờ × 120.000 đ = 360.000 đ, đã trả toàn bộ, hủy trước 6 giờ (bậc C):
phí hủy 54.000 đ → người giữ trẻ nhận 48.600 đ, nền tảng 5.400 đ (phí 10%) → phụ huynh được hoàn 306.000 đ.

### 5.2. Người giữ trẻ hủy, hệ thống hủy, sự cố
| Trường hợp | Phụ huynh nhận lại | Ghi chú |
|---|---|---|
| Người giữ trẻ hủy đơn đã nhận (ACCEPTED/CONFIRMED) — bắt buộc lý do | **100%** | Hủy < 24 giờ ghi dấu vi phạm trong lịch sử trạng thái (§9.4); admin tự xem xét, không cảnh báo tự động |
| **Người giữ trẻ không đến** (phụ huynh báo sau giờ bắt đầu 30 phút) | **100%** | Mở khiếu nại tự động loại `KHONG_DEN`, ghi vi phạm |
| Admin hủy / sự cố hệ thống | **100%** | Lý do bắt buộc, tác nhân ADMIN/SYSTEM |
| Người giữ trẻ từ chối / yêu cầu hết hạn | 100% (nếu đã trả) | |

### 5.3. Nơi nhận tiền hoàn
- Mặc định theo cài đặt hồ sơ phụ huynh `noi_nhan_hoan_tien`:
  - **`VI`** (mặc định) — vào ví CareNest **ngay lập tức**, tự động.
  - **`NGAN_HANG`** — tạo giao dịch `HOAN_TIEN` PENDING về tài khoản ngân hàng phụ huynh đã khai (hoặc tài khoản nguồn ghi nhận từ webhook); FINANCE chuyển khoản và xác nhận (cam kết 1–3 ngày làm việc).
- Khi hủy, hộp xác nhận cho chọn lại nơi nhận cho lần hoàn này.
- Hoàn tiền **tự động** (không cần ai duyệt) khi về ví; về ngân hàng thì tạo lệnh chờ FINANCE.

### 5.4. Xem trước khi hủy
`GET /bookings/{id}/cancel-preview` trả `{bac, phi_huy, so_tien_hoan, noi_nhan_hoan_tien, giai_thich}`. Hộp xác nhận hủy **luôn** hiển thị câu, VD: *"Bạn hủy trước giờ bắt đầu 6 giờ. Phí hủy 54.000 đ (15%) được chuyển cho người giữ trẻ để bù thời gian. Bạn được hoàn 306.000 đ vào ví CareNest."*

### 5.5. Hủy buổi trong lịch định kỳ
Áp dụng §5.1–5.3 cho **từng buổi** theo số tiền của buổi đó. "Hủy các buổi còn lại" = áp dụng cho từng buổi chưa diễn ra; hiển thị tổng phí và tổng hoàn trước khi xác nhận.

---

## 6. Phí nền tảng & rút tiền

### 6.1. Phí nền tảng (commission) [SỬA — bản cũ mặc định 0%]
- `PLATFORM_FEE_PERCENT` mặc định **10**, cho phép **10–15**. Admin SUPER_ADMIN đổi trong trang cài đặt Filament; giá trị mới chỉ áp dụng cho **đơn tạo sau đó** (đơn lưu `ty_le_phi_nen_tang` snapshot).
- Trích khi giải ngân (§3.1) và khi chia phí hủy (§5.1). Không thu phí trên tiền hoàn cho phụ huynh.
- Người giữ trẻ luôn thấy rõ: *"Thù lao ca: 360.000 đ · Phí nền tảng 10%: 36.000 đ · Bạn thực nhận: 324.000 đ"* — ở thẻ yêu cầu, chi tiết đơn, trang thu nhập.
- Phụ huynh **không** trả thêm phí (giá niêm yết đã gồm phí).

### 6.2. Rút tiền (payout) [GIỮ quy tắc + SỬA cách tính]
- Rút từ **số dư ví** (người giữ trẻ hoặc phụ huynh).
- Phải có đủ tên ngân hàng, chủ tài khoản, số tài khoản → nếu thiếu 422 *"Vui lòng cập nhật tài khoản ngân hàng trước khi rút tiền."* [GIỮ]
- Tối thiểu **10.000 đ** → 422 *"Số tiền rút tối thiểu là 10.000đ."* [GIỮ]; vượt số dư → 422 *"Số tiền rút vượt quá số dư khả dụng."* [GIỮ]
- Trong transaction: trừ ví (`RUT_TIEN`), tạo giao dịch `RUT_TIEN` (`BANK_TRANSFER`, `PAYOUT-<uuid>`, PENDING) → 202 *"Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý."* [GIỮ]
- FINANCE: "Đã chuyển khoản" (SUCCEEDED, nhập mã đối soát) hoặc "Thất bại" (FAILED, lý do → cộng lại ví `HOAN_RUT_TIEN`).
- Số tài khoản lưu mã hóa, API chỉ trả số đã che (`•••• 6789`). [GIỮ ý định của bản cũ]

---

## 7. Lịch định kỳ [SỬA — thay "cọc theo đợt"]

- Thanh toán **toàn bộ theo đợt** 4 buổi (`BOOKING_SERIES_PAYMENT_WEEKS=4`): số tiền đợt = Σ `tong_tien` các buổi chưa hủy của đợt. Một lần chuyển khoản (`DK<id> D<đợt>`) hoặc trả bằng ví.
- Hạn đợt 1: `min(chấp nhận chuỗi + 24 giờ, buổi đầu − 2 giờ)`. Hạn đợt k ≥ 2: 48 giờ trước buổi đầu tiên của đợt; yêu cầu thanh toán đợt k tạo khi còn 7 ngày (`bookings:series-next-payment`).
- Quá hạn đợt k → buổi đợt k và mọi buổi sau → CANCELLED (SYSTEM, chưa có tiền nên không phí); chuỗi → `DA_DUNG`.
- Mỗi buổi có escrow riêng: tiền đợt được **chia về từng buổi** khi nhận; mỗi buổi giải ngân / hủy / khiếu nại độc lập.

---

## 8. Khiếu nại & tranh chấp [MỚI]

- **Ai, khi nào:** phụ huynh trong thời gian khiếu nại (từ "Kết thúc ca" đến hết 24 giờ, khi đơn ở WAITING_PARENT_CONFIRMATION); hoặc ngay trong ca với loại `AN_TOAN` (khẩn cấp, admin được thông báo ngay). Người giữ trẻ được mở khiếu nại loại `THANH_TOAN` hoặc `PHU_HUYNH_VANG_MAT`.
- Nội dung: loại (`KHONG_DEN`, `DEN_TRE`, `CHAT_LUONG`, `AN_TOAN`, `PHU_HUYNH_VANG_MAT`, `THANH_TOAN`, `KHAC`), mô tả bắt buộc (≥ 20 ký tự), tối đa 4 ảnh minh chứng (disk private).
- Mở khiếu nại → đơn **DISPUTED**, escrow **TRANH_CHAP** (không tự giải ngân), thông báo bên kia + admin. Bên kia có 24 giờ để phản hồi (ghi vào khiếu nại).
- Admin (SUPER_ADMIN/ADMIN/MODERATOR) xem nhật ký ca, ảnh, tin nhắn liên quan rồi quyết định — FINANCE thực thi phần tiền nếu về ngân hàng:

| Quyết định | Kết quả tiền | Trạng thái đơn |
|---|---|---|
| Giải ngân toàn bộ | §3.1 | COMPLETED |
| Giải ngân một phần (nhập số tiền hoàn cho phụ huynh X) | hoàn X cho phụ huynh, phần `tong_tien − X` giải ngân (trừ phí trên phần này) | COMPLETED |
| Hoàn toàn bộ | 100% về phụ huynh | CANCELLED (ADMIN) |

- Quyết định bắt buộc ghi lý do, lưu `admin_xu_ly_id`, gửi thông báo cả hai bên. Mục tiêu xử lý trong 72 giờ (hiển thị cho người dùng).

Quy ước triển khai (`DisputeService`):
- **Ai mở được khi nào:** phụ huynh — WAITING_PARENT_CONFIRMATION trong 24 giờ sau "Kết thúc ca" (loại `KHONG_DEN, DEN_TRE, CHAT_LUONG, AN_TOAN, THANH_TOAN, KHAC`), hoặc IN_PROGRESS chỉ với `AN_TOAN`; người giữ trẻ — IN_PROGRESS / WAITING với `THANH_TOAN`, `PHU_HUYNH_VANG_MAT`. Mỗi đơn tối đa 1 khiếu nại chưa giải quyết.
- **Ảnh:** `minh_chung = [{duong_dan, ben: NGUOI_TAO|BEN_KIA}]`, tối đa 4 ảnh **tính chung cả hai bên**, disk private `khieu-nai/{don_id}/…`, xem qua URL ký 10 phút. Bên kia phản hồi **một lần** trong 24 giờ.
- **Thông báo admin:** chuông Filament cho SUPER_ADMIN/ADMIN/MODERATOR; `AN_TOAN` có tiêu đề "🚨 KHẨN". Thông báo Filament đi qua queue → cần chạy `php artisan queue:work`.
- **Admin:** `nhanXuLy()` (MO → DANG_XU_LY), `quyetDinh()` cho đơn DISPUTED (bảng trên), `dong()` cho bản ghi vắng mặt.
- **Báo vắng mặt** (`POST /bookings/{id}/report-no-show`, sau giờ bắt đầu ≥ 30 phút): phụ huynh báo người giữ trẻ không đến (chỉ khi CONFIRMED) → CANCELLED, hoàn 100%, `ben_huy = NGUOI_GIU_TRE`, lịch sử ghi dấu `[VI_PHAM_KHONG_DEN]`; người giữ trẻ báo phụ huynh vắng mặt (CONFIRMED / IN_PROGRESS, **bắt buộc ≥ 1 ảnh check-in**) → CANCELLED, phí bậc D, `ben_huy = PHU_HUYNH`. Cả hai tạo 1 khiếu nại (`KHONG_DEN` / `PHU_HUYNH_VANG_MAT`, trạng thái MO) lưu minh chứng để admin xem xét — tiền đã xử lý ngay nên admin chỉ **đóng** kèm lý do.

---

## 9. Sổ giao dịch & đối soát

### 9.1. Loại giao dịch (`giao_dich_thanh_toan.loai_giao_dich`)
| Loại | Chiều | Nhà cung cấp | Ghi chú |
|---|---|---|---|
| `DAT_COC` | vào | `QR_WEBHOOK` / `VI_CARENEST` / `MANUAL` | [GIỮ] |
| `THANH_TOAN_CON_LAI` | vào | như trên | [GIỮ tên, nay được dùng thật] |
| `THANH_TOAN_TOAN_BO` | vào | như trên | [MỚI] |
| `HOAN_TIEN` | ra phụ huynh | `VI_CARENEST` (tức thì) / `BANK_TRANSFER` (FINANCE) | [GIỮ] |
| `GIAI_NGAN` | nội bộ → ví người giữ trẻ | `NOI_BO` | [SỬA nghĩa] Bản cũ dùng `GIAI_NGAN` cho rút tiền ngân hàng; nay là giải ngân escrow |
| `PHI_NEN_TANG` | nội bộ → doanh thu | `NOI_BO` | [GIỮ] |
| `BOI_THUONG_HUY` | nội bộ → ví người giữ trẻ | `NOI_BO` | [MỚI] phần phí hủy người giữ trẻ nhận |
| `RUT_TIEN` | ra ngân hàng | `BANK_TRANSFER` | [MỚI] thay `GIAI_NGAN` cũ |
| `NAP_VI` | vào ví (tiền dư/không khớp) | `QR_WEBHOOK` | [MỚI] |

### 9.2. Bất biến (kiểm tra bằng lệnh `payments:reconcile` mỗi ngày + test)
Với mỗi đơn đã kết thúc tiền (`DA_GIAI_NGAN`, `GIAI_NGAN_MOT_PHAN`, `DA_HOAN_TIEN`, `DA_XU_LY_HUY`):
```
Σ tiền vào (DAT_COC + THANH_TOAN_CON_LAI + THANH_TOAN_TOAN_BO, SUCCEEDED, gồm phần trả bằng ví)
  = GIAI_NGAN + BOI_THUONG_HUY + PHI_NEN_TANG + HOAN_TIEN
```
Với đơn đang giữ: `so_tien_da_tra = Σ tiền vào SUCCEEDED`. Với mỗi ví: `so_du_vi = Σ bien_dong_vi.so_tien` và ≥ 0.
Tiền đang tạm giữ toàn hệ thống = Σ `so_tien_da_tra` các đơn có escrow `DA_COC | DA_THANH_TOAN_DU | CHO_GIAI_NGAN | TRANH_CHAP`. Lệch → ghi log `payments` + thông báo SUPER_ADMIN/FINANCE.

### 9.3. Cấu hình (`.env`)
```env
BOOKING_DEPOSIT_PERCENT=30
BOOKING_DEPOSIT_DEADLINE_HOURS=24
BOOKING_BALANCE_DUE_HOURS=2
BOOKING_SERIES_PAYMENT_WEEKS=4
ESCROW_COMPLAINT_HOURS=24
CANCEL_FREE_HOURS=24
CANCEL_LATE_HOURS=4
CANCEL_FEE_LATE_PERCENT=15
CANCEL_FEE_VERY_LATE_PERCENT=30
PLATFORM_FEE_PERCENT=10
WITHDRAW_MIN_AMOUNT=10000
NO_SHOW_REPORT_AFTER_MINUTES=30
```

---

## 9.4. Quy ước triển khai (PaymentService, EscrowService, CancellationService, WalletService)

- **Yêu cầu thanh toán** = 1 giao dịch `PENDING` cho khoản đang cần trả (mã `DEP-…`, nội dung lưu trong `du_lieu_webhook.noi_dung_chuyen_khoan`): tạo khi người giữ trẻ chấp nhận (khoản đầu), khi đủ cọc (`CL`), khi chấp nhận chuỗi (đợt đầu) và bởi `bookings:series-next-payment` (đợt sau). Đơn vào CANCELLED/REJECTED → yêu cầu → `CANCELLED`.
- **Trả một phần bằng ví**: giao dịch `SUCCEEDED` riêng (`VI_CARENEST`) + giảm `so_tien` của yêu cầu; tiền áp ngay vào `so_tien_da_tra`. Ví đủ → yêu cầu được thay bằng giao dịch ví (yêu cầu → `CANCELLED`).
- **Trạng thái escrow theo ngưỡng**: `so_tien_da_tra ≥ tien_coc` (COC) → `DA_COC` + CONFIRMED; `≥ tong_tien` → `DA_THANH_TOAN_DU`.
- **Đợt của chuỗi**: tiền đến ở cấp đợt (`lich_dinh_ky_id` + `dot_thanh_toan`, không gắn đơn); khi đủ, mỗi buổi nhận 1 giao dịch **phân bổ** `THANH_TOAN_TOAN_BO` / `NOI_BO` (`ESC-…`) gắn `don_dat_lich_id` — bất biến §9.2 kiểm theo từng đơn. Đợt bị hủy khi chưa đủ (quá hạn) → phần đã trả ở cấp đợt được hoàn về ví.
- **Quá hạn khoản đầu** mà đã trả một phần bằng ví → hủy không phí, hoàn hết số đã trả về ví.
- **Hoàn về ngân hàng** đang `PENDING` vẫn tính là tiền ra khi đối soát (đã cam kết).
- **Vi phạm hủy < 24 giờ** của người giữ trẻ [Chốt 11/11/2026 — giữ cách này, không thêm bảng]: ghi dấu `[VI_PHAM_HUY_DUOI_24H]` vào `lich_su_trang_thai_don.ly_do` (lý do hiển thị cho phụ huynh không có dấu). Admin tra cứu bằng bộ lọc lịch sử trạng thái; **không** có cảnh báo tự động "≥ 3 lần/30 ngày" và không tự khóa tài khoản — admin tự xem xét.
- Khóa theo thứ tự cố định: chuỗi → đơn → yêu cầu → ví (`nguoi_dung`).
- `payments:reconcile` [Chốt 11/11/2026]: mỗi lần chạy lưu 1 dòng `ket_qua_doi_soat` (`khop`, `so_lech`, `chi_tiet[]`, `tien_dang_tam_giu`); lệch → **thông báo Filament** (bảng `notifications`, chuông trong panel, polling 60 giây) cho mọi SUPER_ADMIN/FINANCE đang hoạt động, ghi log `[payments]`, mã thoát ≠ 0.

---

## 10. Màn hình liên quan (chi tiết giao diện ở 05)

| Nơi | Nội dung tiền phải hiển thị |
|---|---|
| Đặt lịch – bước 3 | Chọn **Đặt cọc 30%** / **Thanh toán toàn bộ**; bảng chi phí; "Thanh toán sau khi người giữ trẻ chấp nhận"; **bảng chính sách hủy**; câu giải thích escrow: *"Tiền được CareNest giữ an toàn và chỉ chuyển cho người giữ trẻ sau khi ca hoàn thành."* |
| Đơn của tôi (phụ huynh) | Thanh tiến trình tiền: *Chờ thanh toán → Đã cọc → Đã thanh toán đủ → CareNest đang giữ → Đã chuyển cho người giữ trẻ*; khối thanh toán khoản đang cần (QR, nội dung, hạn, "Dùng số dư ví"); nút Hủy (mở xem trước §5.4); trong thời gian khiếu nại: "Xác nhận hoàn tất" và "Báo cáo sự cố" |
| Ví CareNest (`/parent/wallet`) | Số dư, lịch sử biến động, nơi nhận tiền hoàn mặc định, tài khoản ngân hàng, rút về ngân hàng |
| Yêu cầu / đơn (người giữ trẻ) | Thù lao, phí nền tảng, thực nhận; trạng thái thanh toán của phụ huynh; khóa "Bắt đầu ca" nếu chưa đủ tiền; "Phụ huynh không có mặt" |
| Thu nhập (người giữ trẻ) | **Số dư khả dụng**, **Đang tạm giữ** (ca đã nhận/đã làm chưa giải ngân), **Chờ rút**, tổng thu nhập tháng (gộp, phí, thực nhận), lịch sử biến động ví |
| Admin | §06: tiền đang tạm giữ, doanh thu phí, phí hủy, hoàn tiền & rút tiền chờ xử lý, khiếu nại |
