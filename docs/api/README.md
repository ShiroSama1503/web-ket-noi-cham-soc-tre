# Bộ request API — Bruno

Thư mục [`carenest/`](carenest/) là collection [Bruno](https://www.usebruno.com/) (mã nguồn mở, lưu request dạng file văn bản nên commit được vào git). Không chứa token thật.

## Cách dùng

1. Cài Bruno (desktop) → **Open Collection** → chọn thư mục `docs/api/carenest`.
2. Góc trên bên phải chọn môi trường **Local**. Sửa `webhookSecret` cho trùng `PAYMENT_WEBHOOK_SECRET` trong `backend/.env` (mặc định `change-me`).
3. Backend phải đang chạy với dữ liệu demo: `php artisan migrate:fresh --seed` rồi `php artisan serve`.
4. Chạy **`02 Xác thực` → 01, 02** trước: token phụ huynh / người giữ trẻ tự lưu vào `token_ph`, `token_gt`.

## Luồng demo (`06 Luồng đặt lịch`, chạy theo thứ tự)

| # | Request | Kết quả |
|---|---|---|
| 01 | PH báo giá | Tự chọn ngày T2–T6 cách hôm nay ≥ 3 ngày, ca tối 18:00–21:00 với `caregiver1` → 360.000 đ, cọc 108.000 đ |
| 02 | PH gửi yêu cầu | Lưu `booking_id` |
| 03 | GT chấp nhận | Đơn ACCEPTED, có khoản cọc cần trả |
| 05 | Ngân hàng báo có tiền (webhook) | `ket_qua: AP_DUNG` → đơn CONFIRMED |
| 06 | PH trả phần còn lại bằng ví | Trừ ví trước, thiếu thì trả VietQR phần còn lại |
| 07–10 | Xem trước phí hủy, hồ sơ gia đình, danh sách | |

`07 Vận hành`: nhật ký, chat (lưu `conversation_id`), thông báo, đánh giá. `08 Ví`: số dư, lịch sử, rút tiền.

## Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Phụ huynh | `parent1@demo.local`, `parent2@demo.local` | `Demo@123456` |
| Người giữ trẻ (đã xác minh) | `caregiver1@demo.local` (bảo mẫu), `caregiver2@demo.local` (gia sư) | `Demo@123456` |
| Người giữ trẻ chờ duyệt KYC / chưa nộp | `caregiver3@demo.local`, `caregiver4@demo.local` | `Demo@123456` |
| Admin (Filament `/admin`) | `superadmin@`, `admin@`, `moderator@`, `finance@carenest.local` | `Password@12345` |

Id cố định sau khi seed: người giữ trẻ `caregiver1` = 1, bé "Trần Minh Khang" (của `parent1`) = 1, gói "Trông trẻ theo giờ" = 1.

Thêm request mới: đặt vào đúng thư mục theo mục của [04_API_CONTRACT.md](../rebuild/04_API_CONTRACT.md). Không lưu token thật vào file.
