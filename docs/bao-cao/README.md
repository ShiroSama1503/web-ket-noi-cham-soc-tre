# Ảnh màn hình & mô tả chức năng — CareNest (frontend)

Ảnh chụp từ bản chạy thật trên dữ liệu demo (`php artisan migrate:fresh --seed`), màn hình 1280px (ảnh 25–26: điện thoại 375px).
Tạo lại ảnh: xem mục [Chụp lại ảnh](#chụp-lại-ảnh). Tài khoản demo: [README gốc](../../README.md#tài-khoản-demo-sau-migratefresh---seed).

## 1. Trang công khai (khách xem được)

| Ảnh | Màn hình | Chức năng chính |
|---|---|---|
| ![](anh/01-trang-chu.jpg) | **Trang chủ** `/` | Giới thiệu, 3 cam kết an toàn; "Hồ sơ nổi bật" và "Danh mục kỹ năng" lấy dữ liệu thật từ API (lưu đệm 5 phút) |
| ![](anh/02-dang-nhap.jpg) | **Đăng nhập** `/auth/login` | Báo đúng từng lỗi: sai mật khẩu, chưa xác nhận email (nút gửi lại), tài khoản bị khóa, mất mạng. Token lưu trong cookie httpOnly — JavaScript không đọc được |
| ![](anh/03-dang-ky.jpg) | **Đăng ký 2 bước** `/auth/register` | Thông tin cá nhân + chọn vai trò bằng thẻ lớn → tạo mật khẩu. Sau đăng ký phải xác nhận email |
| ![](anh/04-tim-kiem.jpg) | **Tìm kiếm** `/parent/search` | Lọc theo khu vực, kỹ năng, giá, loại dịch vụ, điểm; khối **"Tôi cần người vào…"** (thứ + buổi/giờ) → nhãn "✓ Phù hợp toàn bộ lịch bạn cần"; bộ lọc lưu trên URL; chọn 2–3 người để so sánh |
| ![](anh/05-ho-so-nguoi-giu-tre.jpg) | **Hồ sơ người giữ trẻ** `/parent/caregiver/[id]` | Kỹ năng, bảng giá, **thời gian làm việc** dạng thanh theo thứ (viền cam = khung phụ huynh cần), tab "Lịch 2 tuần tới" bấm giờ trống để đặt ngay, đánh giá |
| ![](anh/06-so-sanh.jpg) | **So sánh lịch** `/parent/compare` | Tối đa 3 người cạnh nhau trên cùng trục giờ, kỹ năng, gói & giá |
| ![](anh/07-chinh-sach-huy.jpg) | **Chính sách hủy** `/chinh-sach-huy` | Bảng 3 bậc phí hủy, giải thích CareNest giữ tiền (escrow) |

## 2. Phân hệ Phụ huynh

| Ảnh | Màn hình | Chức năng chính |
|---|---|---|
| ![](anh/08-ph-dat-lich.jpg) | **Đặt lịch 3 bước** `/parent/booking` | Chọn bé (hiện dị ứng), gói, **lịch tháng chỉ cho chọn ngày còn trống**, khoảng giờ trống, lặp lại hàng tuần 2–12 tuần (buổi bị loại gạch ngang kèm lý do) → yêu cầu & dặn dò → chi phí, **cọc 30% / trả toàn bộ**, chính sách hủy. Báo giá tính trực tiếp từ server |
| ![](anh/09-ph-don-dat-lich.jpg) | **Đơn đặt lịch** `/parent/bookings` | Tiến trình tiền 5 bước; **thanh toán**: trừ ví trước, phần còn lại hiện mã **VietQR** + nội dung chuyển khoản; hủy có xem trước phí & chọn nơi hoàn; xác nhận hoàn tất / báo cáo sự cố; thẻ lịch định kỳ thanh toán theo đợt |
| ![](anh/10-ph-ho-so-be.jpg) | **Hồ sơ của bé** `/parent/children` | Thêm/sửa trong hộp thoại; khối đỏ **cảnh báo dị ứng**, khối vàng lưu ý y tế; không xóa được bé đang có lịch |
| ![](anh/11-ph-nhat-ky.jpg) | **Nhật ký của con** `/parent/daily-log` | Dòng thời gian ảnh + ghi chú theo giờ do người giữ trẻ gửi; tự cập nhật 20 giây/lần; nút gọi người giữ trẻ khi đang trong ca |
| ![](anh/12-ph-danh-gia.jpg) | **Lịch sử hợp đồng & Đánh giá** `/parent/reviews` | Mỗi hợp đồng (ca lẻ hoặc cả lịch định kỳ) đánh giá **1 lần**, 3 tiêu chí sao, hạn 14 ngày, không sửa |
| ![](anh/13-ph-vi.jpg) | **Ví CareNest** `/parent/wallet` | Số dư, tiền đang giữ, nơi nhận tiền hoàn mặc định, tài khoản ngân hàng (che số), rút tiền, lịch sử ví |
| ![](anh/14-ph-tin-nhan.jpg) | **Tin nhắn** `/parent/chat` | Trò chuyện theo đơn, gửi ảnh, trạng thái "Đã xem"; cập nhật bằng polling 5 giây |

## 3. Phân hệ Người giữ trẻ

| Ảnh | Màn hình | Chức năng chính |
|---|---|---|
| ![](anh/15-gt-tong-quan.jpg) | **Tổng quan** `/caregiver` | Trạng thái KYC, checklist hoàn thiện hồ sơ, yêu cầu chờ, ca sắp tới, thu nhập tháng, ca hôm nay |
| ![](anh/16-gt-ho-so.jpg) | **Hồ sơ** `/caregiver/profile` | Sửa thông tin, kỹ năng (thêm/sửa/xóa), xem trước "Thời gian có thể làm việc" như phụ huynh thấy |
| ![](anh/17-gt-thoi-gian-lam-viec.jpg) | **Thời gian làm việc** `/caregiver/calendar` | Khung giờ từng thứ, thêm nhanh Sáng/Chiều/Tối/Cả ngày, sao chép, tự gộp khung chồng nhau, tạm ngưng nhận việc, cài đặt đặt trước |
| ![](anh/18-gt-lich-thuc-te.jpg) | **Lịch thực tế** (tab) | Tuần T2–CN: giờ làm việc, ca đã nhận, yêu cầu chờ, ngày nghỉ; "Nghỉ cả ngày" ngay trên lịch |
| ![](anh/19-gt-yeu-cau.jpg) | **Yêu cầu đặt lịch** `/caregiver/bookings` | 4 tab; chấp nhận (cảnh báo yêu cầu trùng giờ bị từ chối), từ chối kèm lý do, bắt đầu ca (khóa khi phụ huynh chưa trả đủ), kết thúc, hủy, báo phụ huynh vắng mặt, phản hồi khiếu nại; thực nhận sau phí 10% |
| ![](anh/20-gt-ho-so-gia-dinh.jpg) | **Hồ sơ gia đình & bé** `/caregiver/bookings/[id]` | Dị ứng (khối đỏ lớn), lưu ý y tế, dặn dò, địa chỉ + Google Maps, nút **Gọi phụ huynh khẩn cấp**, lịch sử trạng thái — chỉ hiện sau khi nhận ca |
| ![](anh/21-gt-nhat-ky-ca.jpg) | **Nhật ký ca làm** `/caregiver/daily-log` | Tối ưu điện thoại: chụp tối đa 4 ảnh (nén trước khi gửi), 7 loại hoạt động, dòng thời gian với vạch "Hiện tại" |
| ![](anh/22-gt-thu-nhap.jpg) | **Thu nhập & Ví** `/caregiver/earnings` | Số dư khả dụng / đang tạm giữ / chờ rút, thống kê tháng, biểu đồ 8 tuần, thu nhập theo ca, rút tiền về ngân hàng |
| ![](anh/23-gt-bang-gia.jpg) | **Bảng giá dịch vụ** `/caregiver/services` | Thêm/sửa gói, gắn kỹ năng, tạm tắt / bật lại |
| ![](anh/24-gt-kyc.jpg) | **Xác thực hồ sơ** `/caregiver/kyc` | Ảnh CCCD 2 mặt (kiểm tra định dạng, dung lượng, độ phân giải ngay trên trình duyệt), bằng cấp/chứng chỉ, thanh tiến trình tải lên, trạng thái từng giấy tờ |

## 4. Điện thoại (375px)

| Ảnh | Ghi chú |
|---|---|
| ![](anh/25-mobile-yeu-cau.jpg) | Thanh điều hướng chuyển xuống đáy (5 mục chính + "Thêm") |
| ![](anh/26-mobile-tim-kiem.jpg) | Bộ lọc thu gọn, thẻ 1 cột |

Mọi trang đều được kiểm tra tự động không tràn ngang ở 375px (`frontend/e2e/responsive.spec.ts`).

## Chụp lại ảnh

Backend chạy với DB seed sạch, frontend đang chạy (VD `npm run build && npm start`):

```bash
cd frontend
CHUP_MAN_HINH=1 E2E_BASE_URL=http://localhost:3000 npx playwright test e2e/screenshots.spec.ts --project=desktop
```

Ảnh được ghi đè vào `docs/bao-cao/anh/`.
