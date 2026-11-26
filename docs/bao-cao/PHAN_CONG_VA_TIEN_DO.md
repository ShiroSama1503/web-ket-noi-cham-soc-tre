# CareNest — Phân công công việc & tiến độ từng thành viên

> **Cập nhật:** 26/11/2026
> **Nhánh:** `rebuild` — số liệu tính đến commit `065740b`; kiểm tra tự động chạy lại ngày 26/11/2026
> **Nguồn phân công:** [07_PHAN_CONG.md](../rebuild/07_PHAN_CONG.md)

**Ký hiệu:** ✅ Xong · 🟡 Làm một phần · ❌ Chưa làm / chưa có bằng chứng

**Cách đọc trạng thái:** ✅ là đầu việc đã được đánh dấu hoàn thành trong file phân công. Chúng tôi không nghiệm thu lại từng đầu việc. Kết quả kiểm tra tự động nằm ở mục 2. Riêng các đầu việc còn mở được đối chiếu thêm với repo.

---

## 1. Tổng quan

| Thành viên | Vai trò | Tổng đầu việc | Xong | Còn mở | Tỉ lệ |
|---|---|:-:|:-:|:-:|:-:|
| Thành viên 1 — Trưởng nhóm | Kiến trúc, Backend, Database, tích hợp & phát hành | 24 | 21 | 3 | 88% |
| Nguyễn Lại Trung Cần | Frontend Phụ huynh + UI dùng chung | 19 | 19 | 0 | 100% |
| Dương Hồng Phúc | Frontend Người giữ trẻ / Gia sư, cập nhật trực tiếp | 14 | 14 | 0 | 100% |
| Hoàng Việt Trung | Filament Admin & QA | 12 | 9 | 3 | 75% |
| **Cả nhóm** | | **69** | **63** | **6** | **91%** |

Tỉ lệ tính theo **số đầu việc**, không tính theo khối lượng. Phần còn mở chủ yếu là kiểm thử, QA và phát hành (tuần 5–6).

### Thay đổi trong đợt cập nhật 25–26/11/2026

| Thành viên | Thay đổi so với `ea7a7e5` | Tình trạng đầu việc còn mở |
|---|---|---|
| Trưởng nhóm | Thuộc phạm vi trưởng nhóm: sửa test và CI, cập nhật thư viện, chạy thử và E2E, đổi thanh toán sang QR tĩnh xác nhận thủ công, rà dữ liệu nhạy cảm, bổ sung test phân quyền, soạn kịch bản demo, sửa tài liệu, review commit của đồng đội | 3 mục đều đang làm dở, chưa mục nào đủ điều kiện đánh dấu xong |
| Nguyễn Lại Trung Cần | Không thấy commit mới trên `rebuild` | Không còn mục mở |
| Dương Hồng Phúc | `f4ce98c`: bổ sung E2E 3 trường hợp người giữ trẻ | Không còn mục mở |
| Hoàng Việt Trung | `065740b` (tài khoản `trungzzw`, ghép theo phạm vi Admin & QA): thông báo xung đột khi duyệt KYC, sửa test E2E phụ huynh, ghi kết quả QA | 3 mục đều làm một phần |

Cột "Thay đổi" xếp theo phạm vi công việc, không xác định người trực tiếp thực hiện. Công việc chưa commit hoặc chưa push của từng thành viên không được tính.

---

## 2. Kết quả kiểm tra tự động (26/11/2026, tại `065740b`)

| Kiểm tra | Kết quả |
|---|---|
| Backend — Pint (định dạng code) | ✅ Đạt |
| Backend — PHPUnit | ✅ 248/248 test, 1.744 assertion (xem ghi chú) |
| Frontend — ESLint | ✅ Đạt |
| Frontend — TypeScript typecheck | ✅ Đạt |
| Frontend — Vitest | ✅ 32/32 test (cần Node.js ≥ 22.12) |
| Frontend — build production | ✅ Đạt |
| E2E — Playwright (chạy trên máy, không nằm trong CI) | ✅ 16/16 đạt, 1 bỏ qua (test chụp màn hình), chạy với khóa webhook tạm trên dữ liệu vừa seed |
| CI GitHub — backend | 🟡 Được xác nhận xanh đến `3e5d184` (đã đỏ từ lần chạy #1 đến #15 và ở `92c26eb`; đạt từ `cb4ddf4`). Chưa xác nhận cho `de8d0da` và các commit sau |
| CI GitHub — frontend | 🟡 Được xác nhận xanh đến `2eb9295`. Chưa xác nhận cho các commit sau |
| `composer audit` | ✅ Không còn lỗ hổng được báo (sau khi vá `league/csv`) |
| `npm audit` | ✅ 0 lỗ hổng được báo (sau khi nâng `vitest` 5) |

**Ghi chú:** Pint, PHPUnit, ESLint, typecheck, Vitest, build và E2E được chạy lại trên một máy ngày 26/11/2026; log ứng dụng khi chạy E2E không có lỗi hay lazy load. Trạng thái CI ghi theo xác nhận của người kiểm tra trên tab Actions. Số liệu QA ở mục 3.4 là tại thời điểm người kiểm thử chạy, trên bản code cũ hơn. Muốn chạy trên máy cá nhân cần: extension PHP `gd`; `.env` đặt `APP_TIMEZONE=UTC`, `APP_LOCALE=vi` (file này không nằm trong git); Node.js ≥ 22.12. Kết quả `composer audit` và `npm audit` đúng tại thời điểm 25/11/2026.

---

## 3. Chi tiết từng thành viên

### 3.1. Thành viên 1 — Trưởng nhóm

- **Phạm vi sở hữu:** Docker/PostgreSQL, migrations, seeders, xác thực Sanctum, toàn bộ API và Service nghiệp vụ, lưu file, scheduler, review PR, release.
- **Nhánh Git theo kế hoạch:** `feature/backend-*`
- **Trách nhiệm riêng:** chịu trách nhiệm cuối về kiến trúc, schema, API contract và bản tích hợp. Là người duy nhất merge vào `develop`/`main`.

#### A. Nền tảng (tuần 1) — 8/8

| Đầu việc | Trạng thái |
|---|:-:|
| Tạo nhánh `rebuild`, cấu trúc `backend/`, `frontend/`, `docs/`, `docker-compose.yml` | ✅ |
| Cài Laravel 13, Sanctum, Filament v5; cấu hình pgsql, CORS, rate limit, `lang/vi` | ✅ |
| Migration 25 bảng và hạ tầng theo 02_DATABASE (EXCLUDE, CHECK, FK kép) | ✅ |
| Seeder dữ liệu demo | ✅ |
| Enum PHP, Model và quan hệ, `JsonResource` cơ bản | ✅ |
| `/health`, danh mục, địa giới | ✅ |
| Xác thực: đăng ký, xác nhận email, đăng nhập, đăng xuất, quên/đặt lại/đổi mật khẩu, middleware `app.role` | ✅ |
| Bàn giao tài khoản demo cho frontend | ✅ |

#### B. Hồ sơ & tìm kiếm (tuần 2) — 5/5

| Đầu việc | Trạng thái |
|---|:-:|
| Hồ sơ phụ huynh/người giữ trẻ, avatar, kỹ năng, hồ sơ trẻ (xóa mềm, chặn xóa) | ✅ |
| Tìm kiếm phía server đủ bộ lọc và phân trang; chi tiết công khai, giờ trống, so sánh | ✅ |
| Bảng giá, thời gian làm việc (`WorkScheduleService`), lịch nghỉ (tự từ chối đơn chờ) | ✅ |
| `freeRanges()`, bộ lọc "Tôi cần người vào…", `schedule_match`, lịch thực tế | ✅ |
| Nộp KYC, `KycService`, `PrivateFileService` (URL ký) | ✅ |

#### C. Đặt lịch & thanh toán (tuần 3) — 5/5

| Đầu việc | Trạng thái |
|---|:-:|
| `PricingService`, tạo đơn, API báo giá | ✅ |
| Lịch định kỳ: tạo chuỗi, chấp nhận/từ chối, hủy, thanh toán theo đợt 4 buổi | ✅ |
| `BookingStatusService`: máy trạng thái, tự từ chối yêu cầu trùng giờ, bắt lỗi trùng lịch | ✅ |
| Danh sách/chi tiết đơn có ẩn dữ liệu theo trạng thái, hồ sơ gia đình | ✅ |
| Thanh toán, escrow, hủy/hoàn tiền, ví, khiếu nại và các lệnh chạy định kỳ | ✅ |

Ghi chú: lịch định kỳ được xử lý trong `BookingService`, `BookingStatusService`, `CancellationService` và `PaymentService` (tài liệu đã sửa cho khớp code).

#### D. Vận hành (tuần 4) — 3/3

| Đầu việc | Trạng thái |
|---|:-:|
| Nhật ký ca kèm ảnh, API thu nhập và ví, tài khoản ngân hàng mã hóa, khiếu nại | ✅ |
| Đánh giá, `CaregiverRatingService`, lệnh `ratings:recalculate` | ✅ |
| Hội thoại, tin nhắn, thông báo gắn vào các sự kiện nghiệp vụ | ✅ |

#### E. Tích hợp & phát hành (tuần 5–6) — 0/3

| Đầu việc | Trạng thái | Hiện trạng trong repo |
|---|:-:|---|
| Review mọi PR; kiểm tra bảo mật, N+1, lỗi 500 | 🟡 | Đã rà truy cập chéo 08 §2.2, dữ liệu nhạy cảm 08 §2.7, cảnh báo thư viện; chạy thử và E2E không thấy lỗi ứng dụng hay lazy load ở luồng đã chạy. Đã review `f4ce98c`, `065740b` (commit thẳng, không qua PR). Đã thử một phần thao tác ghi trên admin. Lịch sử git chỉ thấy 1 PR được merge |
| Feature test cho toàn bộ API | 🟡 | Theo request ghi lại khi chạy test: 85/85 route được gọi và có ca thành công; 69/69 route cần đăng nhập có ca bị từ chối; 35/49 route ghi dữ liệu có ca dữ liệu sai. Đây là độ phủ theo route và mã trả về, chưa đối chiếu hết từng yêu cầu ở 08 §2 |
| README, kịch bản demo, release `v1.0.0` vào `main` | 🟡 | Đã có README và [KICH_BAN_DEMO.md](KICH_BAN_DEMO.md) (đã chạy thử bằng script; người trình bày chưa tự tập). Chưa có tag, `rebuild` chưa merge vào `main` (hơn 95 commit). `origin/develop` có 1 commit cũ gây conflict khi merge |

**Đã làm ngày 25/11/2026:**
- [x] Sửa lỗi múi giờ và locale khi test; cố định trong `phpunit.xml`
- [x] Bật phát hiện lazy load, sửa lỗi lazy load trong seeder demo
- [x] Thêm test `refund-preference` và test đặt lịch bằng gói giá của người giữ trẻ khác
- [x] Thêm CI frontend (`frontend.yml`)
- [x] Sửa tài liệu lệch code (tên service lịch định kỳ, lệnh đóng chuỗi, số kịch bản)
- [x] Sửa CI backend: thiếu `RefreshDatabase` ở `PricingAddressTest`; thứ tự tỉnh thành khác nhau giữa hai bản PostgreSQL (tỉnh, phường/xã nay sắp xếp theo `vi-x-icu`)
- [x] Vá `league/csv` 9.29.1; chạy `npm audit fix`
- [x] Nâng `vitest` 5 và `@types/node` 22; đổi yêu cầu thành Node.js ≥ 22.12 trong tài liệu cài đặt
- [x] Push và xác nhận CI backend, frontend đều xanh
- [x] Chạy thử với dữ liệu seed mới (đã sao lưu database trước đó): 184 lượt gọi API chỉ đọc đều trả 200; xem các trang admin, log không ghi nhận lỗi hay lazy load
- [x] Sửa helper E2E để chọn được ngày ở tháng sau; chạy E2E đạt 13/13
- [x] Thanh toán: ảnh QR tĩnh của tài khoản trung gian, quản trị viên xác nhận thủ công, webhook mặc định tắt; cập nhật tài liệu và báo cáo
- [x] Rà dữ liệu nhạy cảm theo 08 §2.7: 103/103 điểm kiểm tra đạt trên dữ liệu demo
- [x] Bổ sung trạng thái `DISPUTED` vào 03 §3.5 cho khớp code
- [x] Rà độ phủ test theo route; thêm test truy cập chéo và quét phân quyền toàn bộ route (đã thử tạo lỗ hổng giả lập, test phát hiện được)
- [x] Soạn kịch bản demo
- [x] Chạy thử kịch bản bằng script trên trình duyệt: các bước thao tác của phần A, B, C hoàn thành (có chạy tiếp từ bước script lỗi); đối soát tiền lệch 0
- [x] Sửa 2 lỗi mức Minor trên trang khiếu nại của admin: ô số tiền hoàn không hiện ngay khi chọn giải ngân một phần; lazy load sau thao tác. Thêm 2 test, chạy lại phần C: không còn cảnh báo

**Việc còn lại:**
- [ ] Thử trên giao diện admin các thao tác chưa chạy thử: duyệt KYC, hủy đơn, hoàn tiền, khóa tài khoản; xem lại log (đã thử: xác nhận tiền vào, duyệt rút tiền, giải ngân một phần)
- [ ] Review các thay đổi tiếp theo của đồng đội
- [ ] Kiểm tra thứ tự sắp xếp tiếng Việt ở danh mục kỹ năng và trang admin (chưa sửa)
- [ ] Bổ sung ca dữ liệu sai cho 14 route ghi còn thiếu (ưu tiên `PATCH /wallet/bank-account`); đối chiếu chi tiết với 08 §2
- [ ] Người trình bày tự tập kịch bản demo
- [ ] Merge vào `develop` → `main`, gắn tag `v1.0.0`

**Đã làm ngày 26/11/2026:**
- [x] Review `f4ce98c`, `065740b`: phần sửa duyệt KYC vẫn giữ kiểm tra quyền và chỉ xử lý giấy tờ đang chờ; chạy lại các kiểm tra tự động và E2E đều đạt
- [x] Gỡ 5 đoạn conflict còn sót trong file này (từ `065740b`)

**Góp ý không bắt buộc cho phần KYC:** theo code, nút "Từ chối" chưa được xử lý xung đột giống nút "Duyệt" (chưa chạy thử); chưa có test xung đột cho "Duyệt tất cả".

**Quyết định ngày 25/11/2026:**
- **Địa chỉ chăm sóc:** giữ nguyên. Người giữ trẻ của đơn xem được địa chỉ và ghi chú ở mọi trạng thái, kể cả đơn chờ, bị từ chối hoặc đã hủy (đúng 03 §8.7, §8.8). Đây là **hạn chế đã biết**: ghi chú là ô nhập tự do, có thể chứa thông tin riêng tư.
- **Thanh toán:** tài khoản trung gian và ảnh QR là tài khoản thật, màn hình không có nhãn "mô phỏng" (ngoại lệ đã ghi ở 07 §7). QR không tự điền số tiền và nội dung. Cần xác nhận trước hạn thanh toán, nếu không đơn có thể bị tự hủy.

---

### 3.2. Nguyễn Lại Trung Cần — Frontend Phụ huynh

- **Phạm vi sở hữu:** UI dùng chung (design system, layout, AppTaskbar, Footer), trang chủ, `/auth/*`, toàn bộ `/parent/*`.
- **Nhánh Git theo kế hoạch:** `feature/frontend-foundation`, `feature/frontend-parent-*`
- **Tiến độ:** 19/19 ✅

| Nhóm | Đầu việc | Trạng thái |
|---|---|:-:|
| A. Nền tảng UI | Next.js 16, TypeScript strict, Tailwind v4, design tokens, font | ✅ |
| | Bộ component `ui/` dùng chung | ✅ |
| | `lib/api.ts`, `format.ts`, `labels.ts`, `types.ts` | ✅ |
| | `/api/session`, proxy `/api/backend/*`, `proxy.ts` bảo vệ route | ✅ |
| | Layout: thanh điều hướng desktop và mobile, Footer, giao diện chuông thông báo | ✅ |
| B. Công khai & xác thực | Trang chủ 3 phần với dữ liệu thật | ✅ |
| | Đăng nhập, đăng ký 2 bước, quên/đặt lại mật khẩu | ✅ |
| C. Hồ sơ & tìm kiếm | Hồ sơ phụ huynh, hồ sơ bé (cảnh báo dị ứng) | ✅ |
| | Tìm kiếm (bộ lọc đồng bộ URL), chi tiết người giữ trẻ, so sánh lịch | ✅ |
| D. Đặt lịch | Wizard 3 bước, đặt lịch lặp hàng tuần, báo giá, VietQR | ✅ |
| | Cọc 30% hoặc trả toàn bộ, chính sách hủy, component thanh toán và escrow | ✅ |
| | Đơn của tôi: 2 tab, lịch định kỳ, thanh toán, hủy, báo sự cố, đặt lại | ✅ |
| | Ví phụ huynh, trang chính sách hủy | ✅ |
| E. Sau đặt lịch | Nhật ký của bé (timeline, ảnh, gọi khẩn cấp) | ✅ |
| | Đánh giá 3 tiêu chí | ✅ |
| | Chat (dùng component chung) | ✅ |
| F. Kiểm thử & bàn giao | Unit test Vitest | ✅ |
| | E2E luồng phụ huynh, responsive 375/768/1280 | ✅ (E2E chạy đạt ngày 25/11, xem mục 2) |
| | Ảnh chụp màn hình và mô tả chức năng trong `docs/bao-cao/` | ✅ |

**Việc còn lại:** không có đầu việc riêng còn mở. Vẫn tham gia kiểm thử tích hợp và sửa lỗi phần mình.

---

### 3.3. Dương Hồng Phúc — Frontend Người giữ trẻ / Gia sư

- **Phạm vi sở hữu:** toàn bộ `/caregiver/*`, cơ chế polling (chat, thông báo, nhật ký), component chat dùng chung.
- **Nhánh Git theo kế hoạch:** `feature/frontend-caregiver-*`, `feature/frontend-chat`
- **Tiến độ:** 14/14

| Nhóm | Đầu việc | Trạng thái |
|---|---|:-:|
| A. Nền tảng | Review `lib/*`, component chung; layout phân hệ người giữ trẻ | ✅ |
| | Hook `usePolling` (dừng khi tab ẩn hoặc khi rời trang) | ✅ |
| | Chuông thông báo: số chưa đọc, danh sách, đánh dấu đã đọc | ✅ |
| B. Hồ sơ chuyên môn | Tổng quan, checklist, hồ sơ và kỹ năng | ✅ |
| | Nộp KYC (kiểm tra file, tiến trình tải lên, trạng thái giấy tờ) | ✅ |
| | Bảng giá; lịch 3 tab (thời gian làm việc, lịch thực tế, ngày nghỉ) — chưa có kéo chọn vùng giờ | ✅ |
| C. Xử lý đơn | Danh sách đơn 4 tab, chấp nhận/từ chối, lịch định kỳ, bắt đầu/kết thúc ca | ✅ |
| | Hồ sơ gia đình và bé (dị ứng, Google Maps, gọi khẩn cấp) | ✅ |
| D. Ca làm & thu nhập | Nhật ký ca (mobile, chụp và nén ảnh, timeline) | ✅ |
| | Thu nhập, ví, rút tiền, trạng thái thanh toán, phản hồi khiếu nại | ✅ |
| | Chat dùng chung, trang chat, trang đánh giá | ✅ |
| E. Kiểm thử & bàn giao | Smoke E2E (đăng nhập, điều hướng, đăng xuất, hết phiên) | ✅ (chạy đạt ngày 26/11) |
| | E2E nghiệp vụ người giữ trẻ | ✅ (3/3 trường hợp; chạy lại đạt ngày 26/11) |
| | Ghi rõ phần dùng polling: chuông 60s, danh sách chat 15s, tin nhắn 5s, nhật ký 60s | ✅ |

**Đã hoàn thành ngày 25/11/2026** — bổ sung E2E trong `frontend/e2e/caregiver.spec.ts`:
- [x] Trường hợp KYC chưa được duyệt
- [x] Trường hợp đơn bị hủy sau khi người giữ trẻ chấp nhận, trước khi thanh toán
- [x] Trường hợp lịch trùng: tự từ chối yêu cầu còn lại khi chấp nhận đơn

---

### 3.4. Hoàng Việt Trung — Filament Admin & QA

- **Phạm vi sở hữu:** panel `/admin`, Policy admin, dashboard, mọi Resource, kế hoạch và thực thi kiểm thử, quản lý lỗi.
- **Nhánh Git theo kế hoạch:** `feature/admin-*`, `test/*`
- **Tiến độ:** 9/12 (phần xây dựng Admin 9/9; phần kiểm thử & QA: 3 mục đang làm một phần)

| Nhóm | Đầu việc | Trạng thái |
|---|---|:-:|
| A. Thiết lập | Panel `/admin`: theme, font, thương hiệu, tiếng Việt, kiểm soát truy cập | ✅ |
| | Policy admin theo ma trận quyền | ✅ |
| | Kế hoạch kiểm thử, mẫu báo lỗi, GitHub Project/Issues | 🟡 |
| B. Quản lý cơ bản | Quản lý tài khoản, người dùng ứng dụng (khóa/mở), danh mục kỹ năng, địa giới | ✅ |
| | Dashboard thẻ số liệu | ✅ |
| C. KYC & đơn | Duyệt KYC dạng Split View | ✅ |
| | Xem đơn và lịch định kỳ, lịch sử trạng thái, hủy đơn hoàn 100% | ✅ |
| D. Tài chính & nội dung | Giao dịch, ví, khiếu nại, cài đặt thanh toán | ✅ |
| | Widget tài chính và kết quả đối soát | ✅ |
| | Ẩn/hiện đánh giá, biểu đồ, bảng "Ca cần chú ý" | ✅ |
| E. QA toàn hệ thống | Checklist quyền admin (06 §5) và kịch bản tích hợp (08 §3) | 🟡 |
| | Kiểm thử hồi quy sau mỗi lần merge lớn, báo cáo đạt/chưa đạt | 🟡 |

**Việc còn lại:**
- [ ] Tạo GitHub Project và issue theo dõi (kế hoạch/mẫu đã có trong [08_KIEM_THU.md](../rebuild/08_KIEM_THU.md); đã kiểm tra và hiện repository chưa có issue; trạng thái Project chưa xác minh được)
- [ ] Hoàn tất các mục còn thiếu trong checklist quyền admin 06 §5
- [ ] Hoàn tất 16 kịch bản tích hợp 08 §3 (1–13, 7b, 11b, 11c); hiện mới xác minh một phần, chưa nghiệm thu toàn bộ
- [ ] Hoàn thiện báo cáo kiểm thử hồi quy sau khi chạy các kiểm tra thủ công

08 §7 đã ghi kết quả kiểm thử tự động cho một số phần Admin. Đây không thay thế checklist thủ công.

**Đối chiếu QA ngày 25/11/2026** (số liệu của người kiểm thử, tại thời điểm chạy; số test mới nhất xem mục 2):

| Hạng mục | Kết quả |
|---|---|
| Tuyến Admin | ✅ 32 route đăng ký được |
| Định dạng PHP | ✅ Pint đạt |
| CI backend | ✅ `3506582`: bước Pint và PHPUnit thành công |
| CI frontend | ✅ `304aec1`: lint, typecheck, Vitest và build thành công |
| PHPUnit trên máy này | ✅ 239/239 test, 1.498 assertions |
| PHPUnit mục tiêu Admin bổ sung | ✅ 52/52 test, 194 assertions: users/policies, ứng dụng, đối soát, tranh chấp, ví, KYC, dashboard, địa giới và đơn |
| Playwright E2E chạy lại trên DB E2E vừa seed sạch | ✅ 13 đạt, 1 skip |
| Feature test theo các luồng tích hợp | ✅ 127/127 test, 1.014 assertions: auth, tìm kiếm/ownership, đặt lịch/thanh toán, lịch, KYC, ca làm, tranh chấp và ví |
| Vitest trên máy này | ⏸ Chưa chạy được: Node 20.11.0, cần ≥ 22.12; CI đạt 32/32 |
| GitHub Issues | ❌ Repository hiện chưa có issue; mẫu báo lỗi có trong 08 §6 |
| Checklist quyền Admin 06 §5 | 🟡 Đã kiểm tra trực tiếp đăng nhập chưa xác thực/tài khoản inactive, ranh giới quyền Admin–Moderator–Finance, token người dùng ứng dụng vào Admin, link KYC hợp lệ/chữ ký sai/hết hạn, duyệt KYC đồng thời và số liệu dashboard đối chiếu SQL. Các mục quản trị SUPER_ADMIN, giao dịch trùng, phân quyền khiếu nại, KYC Finance và ví âm cũng đạt test tự động trong 52 test mục tiêu; chưa được chạy lại thủ công từng mục trên trình duyệt. |
| Kịch bản tích hợp 08 §3 | 🟡 Các luồng chính có bằng chứng từ E2E/feature tests; chưa thực hiện walkthrough thủ công đầy đủ 16 kịch bản. Riêng #13 đã xác minh trực tiếp trên browser backend mất kết nối, request chậm (loading/khóa input, một request) và API 401 (xóa phiên, chuyển về login đúng redirect). |

Kiểm thử trực tiếp cũng xác nhận thao tác duyệt KYC từ phiên cũ nhận thông báo xung đột và chỉ ghi nhận một lần duyệt; kiểm tra URL file KYC trả 200 khi hợp lệ, 403 khi sửa chữ ký và 403 sau 61 giây. Điều chỉnh ví thiếu ghi chú bị chặn. Các kết quả này không đồng nghĩa toàn bộ checklist hoặc 16 kịch bản tích hợp đã đạt. GitHub API trong phiên chỉ cho phép đọc Issues/Actions, không có thao tác tạo Project/Issue; vì vậy hạng mục tạo bảng theo dõi vẫn mở.

---

## 4. Việc cần làm trước nghiệm thu

| Thứ tự | Việc | Phụ trách |
|:-:|---|---|
| 1 | Mỗi người: bật `gd`; `.env` có `APP_TIMEZONE=UTC`, `APP_LOCALE=vi`; Node.js ≥ 22.12; chạy `composer install` (`backend/`) và `npm ci` (`frontend/`); cập nhật `BOOKING_PAYMENT_*` theo `.env.example`, để trống `PAYMENT_WEBHOOK_SECRET`, rồi `php artisan optimize:clear` | Cả nhóm |
| 2 | Chạy checklist quyền và 16 kịch bản tích hợp | Việt Trung |
| 3 | ✅ Bổ sung 3 trường hợp E2E người giữ trẻ; toàn bộ E2E chạy đạt ngày 26/11 | Hồng Phúc |
| 4 | Thử các thao tác admin còn lại (KYC, hủy đơn, hoàn tiền, khóa tài khoản); bổ sung test dữ liệu sai còn thiếu | Trưởng nhóm |
| 5 | Review PR của đồng đội, giữ CI xanh | Trưởng nhóm |
| 6 | Tự tập kịch bản demo | Trưởng nhóm điều phối, cả nhóm |
| 7 | Sửa lỗi Blocker/Critical, merge vào `develop` → `main`, gắn tag `v1.0.0` | Trưởng nhóm |

---

## 5. Đối chiếu với lịch sử Git

Bảng dưới ghi tổng số commit (gồm cả commit merge) trên `rebuild` từ sau commit `6f57de7` (bắt đầu làm lại) đến `ea7a7e5`.

| Tài khoản Git | Số commit | Nội dung chính |
|---|:-:|---|
| `Fr1eren` | 30 | Phần lớn backend và frontend (cả phụ huynh và người giữ trẻ), một số sửa lỗi admin |
| `trungzzw` | 4 | Phần Filament Admin, merge nhánh `AD`, popup giao dịch và đăng nhập admin |
| `Phuc` | 1 | Smoke E2E cho phân hệ người giữ trẻ |

### Commit ngày 25/11/2026 (sau `ea7a7e5`, tính đến `065740b`)

Cả 14 commit dưới đây gồm: 12 đứng tên `jovee112`, 1 đứng tên `Phuc`, 1 đứng tên `trungzzw`.

| Commit | Nội dung |
|---|---|
| `92c26eb` | Cấu hình test, phát hiện lazy load, bổ sung test, CI frontend, file tiến độ |
| `515c320` | Thêm tài liệu danh sách chức năng và slide báo cáo |
| `cb4ddf4` | Sửa CI backend |
| `3506582` | Vá `league/csv`, `npm audit fix` |
| `6dcb201` | Nâng `vitest` 5, yêu cầu Node.js ≥ 22.12 |
| `17ff7b3` | Cập nhật tiến độ |
| `304aec1` | Sửa helper E2E để chọn ngày ở tháng sau |
| `2eb9295` | QR tĩnh, xác nhận thanh toán thủ công, tắt webhook mặc định |
| `4592c64` | Cập nhật tiến độ, tài liệu §3.5 |
| `3e5d184` | Test truy cập chéo và quét phân quyền |
| `1d326f9` | Kịch bản demo, cập nhật tiến độ |
| `de8d0da` | Sửa trang khiếu nại admin, cập nhật kịch bản demo |
| `f4ce98c` | (`Phuc`) E2E cho 3 trường hợp người giữ trẻ còn thiếu |
| `065740b` | (`trungzzw`) Thông báo xung đột khi duyệt KYC đã được xử lý; kết quả QA |

**Lưu ý:**
- Repo không ghi tài khoản nào thuộc thành viên nào, nên file này không tự gán.
- Số commit không phản ánh đầy đủ đóng góp (ví dụ làm chung máy, nhờ người khác commit). Nhóm nên xác nhận và ghi rõ ai làm phần nào, nhất là khi giảng viên chấm qua lịch sử Git.
- Bảng xác nhận phân công ở 07 §10 còn để trống chữ ký.
