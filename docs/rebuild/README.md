# CareNest — Bộ tài liệu REBUILD

Bộ tài liệu này đủ để **xây lại toàn bộ ứng dụng từ đầu** (không dùng lại code cũ), chạy trên **PostgreSQL local**, giữ nguyên:
- **Thiết kế** giao diện (design system, bố cục, nhãn tiếng Việt, từng màn hình),
- **Chức năng & logic nghiệp vụ** (đặt lịch, cọc 30%, KYC, nhật ký, thu nhập…) — phần **tiền** được mở rộng thành mô hình **giữ tiền trung gian (escrow)** có chính sách hủy, hoàn tiền, ví và phí nền tảng; — riêng phần **lịch làm việc** được thiết kế lại thành **thông tin hồ sơ "Thời gian có thể làm việc"** để phụ huynh lọc, so sánh và chọn người phù hợp,
- **Phân công vai trò** của 4 thành viên.

## Thay đổi lớn so với bản cũ

| Bản cũ | Bản rebuild |
|---|---|
| PostgreSQL trên Supabase, chạy SQL tay, không dùng migration | PostgreSQL 16 local (Docker), **Laravel migrations + seeders** |
| Supabase Auth (JWT) + `nguoi_dung.auth_id` | **Laravel Sanctum** — email/mật khẩu, xác nhận email, quên mật khẩu (Mailpit) |
| Supabase Storage (bucket private) | Laravel Filesystem disk `private` + **URL ký có hạn** |
| Row Level Security | Kiểm tra quyền hoàn toàn ở Laravel (middleware + Policy) |
| Toàn bộ API viết trong `routes/api.php` | Controller + FormRequest + Service + Policy + Resource |
| Lịch rảnh = lưới ô 2 giờ (06–20h); phụ huynh tự chọn giờ; ô có đơn bị khóa cho mọi tuần | **Thời gian làm việc là thông tin hồ sơ**: người giữ trẻ khai các khung giờ tự do theo từng thứ (VD "T2–T6: 07:30–11:30, 18:00–22:00"), tình trạng nhận việc, ghi chú lịch. Phụ huynh lọc "Tôi cần người vào T3, T5 · Tối", thấy độ phù hợp lịch, **so sánh lịch tối đa 3 người**, xem "Lịch 2 tuần tới"; đặt giờ nằm trong khung đó, một lần hoặc **lặp hàng tuần** (thanh toán theo đợt 4 buổi). Đơn đã đặt không khóa lịch hồ sơ; yêu cầu trùng giờ tự bị từ chối khi một yêu cầu được nhận |
| Chỉ có cọc 30% chuyển khoản; không có cơ chế giữ tiền, phí nền tảng 0%, chỉ hủy được khi chưa cọc | **Escrow**: phụ huynh chọn cọc 30% hoặc trả toàn bộ, chỉ trả sau khi người giữ trẻ chấp nhận; đủ 100% trước giờ bắt đầu; CareNest giữ tiền đến khi ca hoàn thành + hết 24 giờ khiếu nại rồi mới giải ngân; **biểu phí hủy** 3 bậc (≥24h 0% · 4–24h 15% · <4h 30%), phí hủy bồi thường cho người giữ trẻ; **ví CareNest** nhận hoàn tiền / thu nhập; **phí nền tảng 10%** trích khi giải ngân; khiếu nại & admin xử lý tranh chấp; đối soát tự động (file **09**) |
| Chat, đánh giá, thông báo, bắt đầu/kết thúc ca, xác nhận cọc chỉ là giao diện mẫu hoặc chưa có | Được đặc tả đầy đủ để làm thật (đánh dấu **[MỚI]**) |

## Thứ tự đọc

| # | File | Nội dung | Ai cần đọc kỹ |
|---|---|---|---|
| 1 | [01_KIEN_TRUC_VA_CAI_DAT.md](01_KIEN_TRUC_VA_CAI_DAT.md) | Sản phẩm, stack, kiến trúc, xác thực, cấu trúc thư mục, `.env`, cách chạy, quy ước code | Cả nhóm |
| 2 | [02_DATABASE.md](02_DATABASE.md) | Cài PostgreSQL local, 25 bảng, ràng buộc, thứ tự migration, dữ liệu seed | Trưởng nhóm, Việt Trung |
| 3 | [03_NGHIEP_VU.md](03_NGHIEP_VU.md) | **Mọi quy tắc nghiệp vụ**: tài khoản, KYC, thời gian làm việc & tìm theo lịch, đặt lịch một lần / định kỳ, tính tiền, máy trạng thái, nhật ký, đánh giá, chat, thông báo | **Cả nhóm** |
| 4 | [04_API_CONTRACT.md](04_API_CONTRACT.md) | Endpoint, request/response, mã lỗi | Trưởng nhóm, Trung Cần, Hồng Phúc |
| 5 | [05_THIET_KE_UI.md](05_THIET_KE_UI.md) | Design system + đặc tả từng màn hình phụ huynh / người giữ trẻ | Trung Cần, Hồng Phúc |
| 6 | [06_ADMIN_FILAMENT.md](06_ADMIN_FILAMENT.md) | Ma trận quyền admin, dashboard, từng Resource, checklist QA admin | Việt Trung |
| 7 | [07_PHAN_CONG.md](07_PHAN_CONG.md) | Vai trò, đầu việc từng người theo tuần, MVP, Git, Definition of Done | Cả nhóm |
| 9 | [09_THANH_TOAN_ESCROW.md](09_THANH_TOAN_ESCROW.md) | **Mọi quy tắc tiền**: phương thức & hạn thanh toán, escrow & giải ngân, ví, chính sách hủy & hoàn tiền, phí nền tảng, rút tiền, khiếu nại, sổ giao dịch & đối soát | Trưởng nhóm, Việt Trung (admin tài chính), cả nhóm đọc §1–§6 |
| 8 | [08_KIEM_THU.md](08_KIEM_THU.md) | Unit/feature/E2E test, 13 kịch bản tích hợp, mẫu báo lỗi | Cả nhóm |

## Ký hiệu dùng trong tài liệu

- **[GIỮ]** — logic bản cũ đã chạy đúng, phải giữ nguyên hành vi.
- **[SỬA]** — bản cũ có nhưng sai/thiếu; làm theo mô tả mới.
- **[MỚI]** — bản cũ chưa có hoặc chỉ là giao diện mẫu; bổ sung để luồng nghiệp vụ khép kín.
- `§x.y` — tham chiếu mục trong tài liệu khác, VD "03 §8.2" = 03_NGHIEP_VU.md mục 8.2.

## Bắt đầu nhanh (khi đã có code)

```bash
docker compose up -d
cd backend && composer install && cp .env.example .env && php artisan key:generate \
  && php artisan migrate:fresh --seed && php artisan storage:link && php artisan serve
cd frontend && npm install && cp .env.example .env.local && npm run dev
```

## Quy tắc giữ tài liệu sống

Tài liệu là **nguồn sự thật**. Code khác tài liệu → sửa một trong hai trong cùng PR. Không merge PR đổi schema/API/UI lớn mà không cập nhật file tương ứng.

## Những điểm nhóm cần chốt sớm

1. Người giữ trẻ có được xem dị ứng/y tế của bé khi đơn còn PENDING không? (Tài liệu đang đề xuất: **không**, chỉ từ ACCEPTED — 03 §3.5.)
2. Phí nền tảng: đang đặt **10%** (cho phép 10–15%, 09 §6.1). Phụ huynh không trả thêm phí — giá niêm yết đã gồm phí. Nhóm xác nhận mức và cách hiển thị.
3. Nhật ký ca có chỉ cho ghi khi IN_PROGRESS không, sau khi đã có nút "Bắt đầu ca"? (03 §10.1)
4. Chat dùng polling (mặc định) hay đầu tư Laravel Reverb WebSocket? (03 §12)
5. Lịch định kỳ: **thanh toán toàn bộ theo đợt 4 buổi** (09 §7); hủy từng buổi theo cùng biểu phí; người giữ trẻ **đổi thời gian làm việc không ảnh hưởng đơn đã đặt** (03 §7.1).
7. **Biểu phí hủy** đang đề xuất: ≥ 24 giờ miễn phí · 4–24 giờ 15% tổng tiền (= nửa tiền cọc) · < 4 giờ / vắng mặt / không trả phần còn lại 30% (= toàn bộ cọc) — 09 §5.1. Nhóm chốt mốc giờ và %.
8. **Phần còn lại** của đơn đặt cọc phải trả **trước giờ bắt đầu 2 giờ**, không trả thì lịch tự hủy và mất phí hủy (09 §2.1). Cách khác (trả sau khi xong ca) đơn giản hơn cho phụ huynh nhưng không đảm bảo người giữ trẻ được trả — tài liệu chọn cách an toàn.
9. **Thời gian khiếu nại** 24 giờ sau khi kết thúc ca; hết thời gian là tự giải ngân (09 §3, §8).
10. Hoàn tiền mặc định **vào ví CareNest** (tức thì); phụ huynh có thể chọn về ngân hàng (FINANCE chuyển tay, 1–3 ngày) — 09 §5.3.
6. Có cần **ca qua đêm** (VD 20:00 → 07:00 hôm sau) không? Hiện ca phải nằm trong 1 ngày.
