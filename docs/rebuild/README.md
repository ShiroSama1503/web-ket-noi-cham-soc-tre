# CareNest — Bộ tài liệu REBUILD

Bộ tài liệu này đủ để **xây lại toàn bộ ứng dụng từ đầu** (không dùng lại code cũ), chạy trên **PostgreSQL local**, giữ nguyên:
- **Thiết kế** giao diện (design system, bố cục, nhãn tiếng Việt, từng màn hình),
- **Chức năng & logic nghiệp vụ** (đặt lịch, cọc 30%, lịch rảnh, KYC, nhật ký, thu nhập…),
- **Phân công vai trò** của 4 thành viên.

## Thay đổi lớn so với bản cũ

| Bản cũ | Bản rebuild |
|---|---|
| PostgreSQL trên Supabase, chạy SQL tay, không dùng migration | PostgreSQL 16 local (Docker), **Laravel migrations + seeders** |
| Supabase Auth (JWT) + `nguoi_dung.auth_id` | **Laravel Sanctum** — email/mật khẩu, xác nhận email, quên mật khẩu (Mailpit) |
| Supabase Storage (bucket private) | Laravel Filesystem disk `private` + **URL ký có hạn** |
| Row Level Security | Kiểm tra quyền hoàn toàn ở Laravel (middleware + Policy) |
| Toàn bộ API viết trong `routes/api.php` | Controller + FormRequest + Service + Policy + Resource |
| Chat, đánh giá, thông báo, bắt đầu/kết thúc ca, xác nhận cọc chỉ là giao diện mẫu hoặc chưa có | Được đặc tả đầy đủ để làm thật (đánh dấu **[MỚI]**) |

## Thứ tự đọc

| # | File | Nội dung | Ai cần đọc kỹ |
|---|---|---|---|
| 1 | [01_KIEN_TRUC_VA_CAI_DAT.md](01_KIEN_TRUC_VA_CAI_DAT.md) | Sản phẩm, stack, kiến trúc, xác thực, cấu trúc thư mục, `.env`, cách chạy, quy ước code | Cả nhóm |
| 2 | [02_DATABASE.md](02_DATABASE.md) | Cài PostgreSQL local, 22 bảng, ràng buộc, thứ tự migration, dữ liệu seed | Trưởng nhóm, Việt Trung |
| 3 | [03_NGHIEP_VU.md](03_NGHIEP_VU.md) | **Mọi quy tắc nghiệp vụ**: tài khoản, KYC, lịch rảnh, đặt lịch, tính tiền, máy trạng thái, thanh toán, nhật ký, đánh giá, chat, thông báo | **Cả nhóm** |
| 4 | [04_API_CONTRACT.md](04_API_CONTRACT.md) | Endpoint, request/response, mã lỗi | Trưởng nhóm, Trung Cần, Hồng Phúc |
| 5 | [05_THIET_KE_UI.md](05_THIET_KE_UI.md) | Design system + đặc tả từng màn hình phụ huynh / người giữ trẻ | Trung Cần, Hồng Phúc |
| 6 | [06_ADMIN_FILAMENT.md](06_ADMIN_FILAMENT.md) | Ma trận quyền admin, dashboard, từng Resource, checklist QA admin | Việt Trung |
| 7 | [07_PHAN_CONG.md](07_PHAN_CONG.md) | Vai trò, đầu việc từng người theo tuần, MVP, Git, Definition of Done | Cả nhóm |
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
2. Phí nền tảng (`PLATFORM_FEE_PERCENT`): giữ 0% như bản cũ hay áp dụng 10%? (03 §9.3)
3. Nhật ký ca có chỉ cho ghi khi IN_PROGRESS không, sau khi đã có nút "Bắt đầu ca"? (03 §10.1)
4. Chat dùng polling (mặc định) hay đầu tư Laravel Reverb WebSocket? (03 §12)
