# CareNest — Đầu việc của Trưởng nhóm: nội dung, cách làm, cách báo cáo

> Tài liệu học tập để trình bày với giảng viên. Đối chiếu [07_PHAN_CONG.md](../rebuild/07_PHAN_CONG.md) §2.1, [PHAN_CONG_VA_TIEN_DO.md](PHAN_CONG_VA_TIEN_DO.md) §3.1 và code thực tế trên nhánh `rebuild` (26/11/2026).
> Mỗi đầu việc có 4 phần: **Làm gì** · **Vì sao** · **Làm thế nào (file chính)** · **Câu giảng viên có thể hỏi**.

---

## Bảng thuật ngữ (đọc trước)

Giải thích ngắn các thuật ngữ công nghệ thông tin xuất hiện trong tài liệu, nhóm theo chủ đề. Ví dụ lấy từ chính dự án CareNest.

### 1. Quản lý mã nguồn và quy trình nhóm

| Thuật ngữ | Giải thích |
|---|---|
| **Repo (repository)** | Kho chứa toàn bộ mã nguồn và lịch sử thay đổi của dự án, quản lý bằng Git. |
| **Git** | Công cụ quản lý phiên bản: lưu lại mọi lần sửa code, ai sửa, sửa gì, lúc nào. |
| **Commit** | Một lần "chốt" thay đổi vào lịch sử Git, có mã định danh (ví dụ `065740b`) và mô tả. |
| **Branch (nhánh)** | Một dòng phát triển riêng. `main` là bản ổn định, `develop` là bản tích hợp, `rebuild` và `feature/...` là nhánh làm việc. |
| **Merge** | Gộp thay đổi của một nhánh vào nhánh khác. |
| **Conflict (xung đột)** | Khi hai nhánh cùng sửa một chỗ, Git không tự gộp được, người phải chọn giữ bản nào. |
| **PR (Pull Request)** | Yêu cầu gộp nhánh của mình vào nhánh chung, kèm mô tả để người khác **review** (xem xét, góp ý) trước khi merge. |
| **Tag / Release** | Gắn nhãn phiên bản cho một commit (ví dụ `v1.0.0`) để đánh dấu bản phát hành chính thức. |
| **CI (Continuous Integration)** | Tự động chạy kiểm tra (định dạng code, test) mỗi khi đẩy code lên. Dự án dùng **GitHub Actions**. "CI xanh" nghĩa là mọi kiểm tra đều đạt. |
| **MVP (Minimum Viable Product)** | Phiên bản tối thiểu đủ chức năng chính để dùng và demo. |
| **Docs / API contract** | Tài liệu mô tả trước dữ liệu gửi đi – nhận về của từng API, để frontend và backend làm song song mà vẫn khớp nhau. |

### 2. Kiến trúc và công nghệ

| Thuật ngữ | Giải thích |
|---|---|
| **Frontend** | Phần người dùng nhìn thấy và thao tác trên trình duyệt. Dự án dùng **Next.js** (framework React). |
| **Backend** | Phần chạy trên máy chủ: xử lý nghiệp vụ, lưu dữ liệu, trả kết quả cho frontend. Dự án dùng **Laravel** (framework PHP). |
| **Framework** | Bộ khung có sẵn cấu trúc và công cụ, giúp viết ứng dụng nhanh và theo quy ước chung. |
| **Database (CSDL)** | Nơi lưu dữ liệu có cấu trúc. Dự án dùng **PostgreSQL** (hệ quản trị CSDL quan hệ). |
| **Filament** | Thư viện của Laravel để dựng nhanh trang quản trị (`/admin`). |
| **Docker / container** | Docker đóng gói phần mềm (ví dụ PostgreSQL) thành **container** chạy giống nhau trên mọi máy. `docker-compose.yml` khai báo các container cần chạy. |
| **Volume** | Vùng lưu dữ liệu của container, để dữ liệu không mất khi container tắt. |
| **Healthcheck** | Lệnh kiểm tra định kỳ xem dịch vụ đã sẵn sàng chưa (ví dụ `pg_isready` cho PostgreSQL). |
| **Mailpit / SMTP** | SMTP là giao thức gửi email. Mailpit là máy chủ email giả khi phát triển: bắt mọi email hệ thống gửi để xem, không gửi ra ngoài thật. |
| **Proxy / reverse proxy** | Máy chủ trung gian chuyển tiếp request. Next.js chuyển `/api/backend/*` sang Laravel nên trình duyệt chỉ nói chuyện với một địa chỉ. |
| **Kiến trúc nhiều lớp** | Chia code theo trách nhiệm: Route → Request (kiểm tra dữ liệu) → Controller → Service (nghiệp vụ) → Model (dữ liệu). |
| **Config / `.env`** | File cấu hình. `.env` chứa giá trị riêng từng máy (mật khẩu DB, khóa bí mật), **không** đưa lên Git. |
| **Polling** | Frontend cứ vài giây hỏi server "có gì mới không". Đơn giản nhưng không tức thời. |
| **WebSocket / realtime** | Kết nối mở liên tục, server chủ động đẩy dữ liệu mới về ngay. Dự án chưa dùng, để hướng phát triển. |

### 3. API và giao tiếp web

| Thuật ngữ | Giải thích |
|---|---|
| **API** | Giao diện để chương trình gọi nhau. Ở đây là các đường dẫn backend cung cấp cho frontend, trả dữ liệu dạng JSON. |
| **Route / endpoint** | Một đường dẫn API cụ thể kèm phương thức, ví dụ `GET /api/bookings`, `PATCH /wallet/bank-account`. |
| **HTTP method** | `GET` (đọc), `POST` (tạo), `PATCH`/`PUT` (sửa), `DELETE` (xóa). "Route ghi" là các route không phải GET. |
| **JSON** | Định dạng văn bản trao đổi dữ liệu, ví dụ `{"message": "...", "code": "NOT_FOUND"}`. |
| **Request / Response** | Yêu cầu gửi đến server và kết quả server trả về. |
| **Mã trạng thái HTTP** | Số cho biết kết quả: **200** thành công · **401** chưa đăng nhập/hết phiên · **403** không có quyền · **404** không tìm thấy · **409** xung đột (ví dụ trùng lịch) · **422** dữ liệu không hợp lệ · **429** gửi quá nhiều request · **500** lỗi máy chủ. |
| **Middleware** | Lớp kiểm tra chạy **trước** khi vào controller, ví dụ kiểm tra đã đăng nhập, đúng vai trò. |
| **Controller** | Nơi nhận request, gọi Service xử lý rồi trả response. |
| **Service** | Lớp chứa logic nghiệp vụ (tính tiền, hủy đơn…), dùng chung cho API, trang admin và lệnh tự động. |
| **Validation (FormRequest)** | Kiểm tra dữ liệu gửi lên có hợp lệ không (bắt buộc, đúng định dạng, trong khoảng cho phép). |
| **JsonResource** | Lớp định dạng dữ liệu trả về, chọn trường nào được hiển thị, ẩn trường nhạy cảm. |
| **Webhook** | Hệ thống bên ngoài (ví dụ ngân hàng) chủ động gọi vào API của mình để báo sự kiện (có tiền vào). |
| **Stack trace** | Chi tiết kỹ thuật của lỗi (file, dòng code). Không được lộ ra người dùng khi chạy thật. |

### 4. Cơ sở dữ liệu

| Thuật ngữ | Giải thích |
|---|---|
| **Bảng / bản ghi / cột** | Bảng giống một sheet Excel; mỗi dòng là một bản ghi, mỗi cột là một thuộc tính. |
| **Schema** | Thiết kế cấu trúc CSDL: có những bảng nào, cột nào, ràng buộc gì. |
| **Migration** | File code mô tả cách tạo/sửa bảng. Chạy `migrate` để dựng CSDL giống nhau trên mọi máy; `migrate:fresh` xóa sạch và dựng lại. |
| **Seeder** | Code sinh dữ liệu mẫu (tài khoản demo, tỉnh thành, đơn mẫu). `--seed` là chạy seeder sau khi migrate. |
| **Model / ORM (Eloquent)** | ORM ánh xạ bảng thành lớp trong code: thao tác với đối tượng `DonDatLich` thay vì viết SQL tay. |
| **Quan hệ (relationship)** | Liên kết giữa các bảng, ví dụ một phụ huynh có nhiều đơn. |
| **Khóa chính / khóa ngoại (PK / FK)** | Khóa chính định danh duy nhất một bản ghi (`id`). Khóa ngoại trỏ sang bản ghi bảng khác và bảo đảm bản ghi đó tồn tại. **FK kép** là khóa ngoại gồm 2 cột. |
| **Ràng buộc CHECK** | Điều kiện DB tự kiểm tra khi ghi, ví dụ giờ bắt đầu phải trước giờ kết thúc. |
| **Ràng buộc EXCLUDE** | Ràng buộc riêng của PostgreSQL: cấm hai bản ghi "xung đột" với nhau theo điều kiện, ở đây là hai ca chồng giờ của cùng một người. |
| **Index / GiST** | Index là "mục lục" giúp tìm nhanh. GiST là loại index hỗ trợ so sánh khoảng thời gian chồng nhau. |
| **Extension `btree_gist`** | Tiện ích mở rộng của PostgreSQL, cho phép dùng phép `=` trên cột số trong index GiST. |
| **`tstzrange`** | Kiểu dữ liệu "khoảng thời gian có múi giờ". `'[)'` là khoảng nửa mở: tính điểm đầu, không tính điểm cuối. |
| **Transaction** | Nhóm thao tác DB "hoặc thành công hết, hoặc không có gì xảy ra". Ví dụ trừ ví và tạo giao dịch phải đi cùng nhau. |
| **Khóa bản ghi (lock)** | Tạm khóa dòng dữ liệu đang xử lý để thao tác khác phải chờ, tránh hai người sửa cùng lúc. |
| **Race condition** | Lỗi khi hai thao tác chạy đồng thời và kết quả sai do thứ tự xen kẽ, ví dụ hai người cùng nhận một khung giờ. |
| **SQLSTATE `23P01`** | Mã lỗi PostgreSQL trả về khi vi phạm ràng buộc EXCLUDE. |
| **Soft delete (xóa mềm)** | Không xóa hẳn bản ghi, chỉ đánh dấu thời điểm xóa; dữ liệu cũ (đơn đã đặt) vẫn còn tham chiếu được. |
| **Snapshot** | Chép giá trị tại một thời điểm vào bản ghi, ví dụ đơn lưu đơn giá và tỷ lệ phí lúc đặt. |
| **N+1 query / lazy loading** | Lazy loading là chỉ truy vấn dữ liệu liên quan khi cần. Lấy 1 danh sách rồi mỗi dòng lại truy vấn thêm 1 lần sẽ thành N+1 truy vấn, làm chậm hệ thống. Dự án bật cảnh báo để phát hiện sớm. |
| **Collation (`vi-x-icu`)** | Quy tắc so sánh và sắp xếp chuỗi theo ngôn ngữ, để tên tiếng Việt có dấu xếp đúng thứ tự. |
| **Enum** | Kiểu dữ liệu có tập giá trị cố định, ví dụ trạng thái đơn chỉ là `PENDING`, `ACCEPTED`… |

### 5. Bảo mật và xác thực

| Thuật ngữ | Giải thích |
|---|---|
| **Xác thực (authentication)** | Xác minh "bạn là ai" (đăng nhập). |
| **Phân quyền (authorization)** | Xác định "bạn được làm gì" (vai trò phụ huynh, người giữ trẻ, admin). |
| **Ownership** | Kiểm tra dữ liệu có thuộc về người đang đăng nhập không, ví dụ không xem được đơn của người khác. |
| **Truy cập chéo** | Lỗ hổng khi người A đọc hoặc sửa được dữ liệu của người B bằng cách đổi `id` trên đường dẫn. |
| **Sanctum / token** | Sanctum là thư viện xác thực của Laravel. Đăng nhập xong server cấp **token** (chuỗi bí mật có hạn); frontend gửi kèm header `Authorization: Bearer <token>` ở mọi request. |
| **Session** | Phiên đăng nhập lưu ở server, dùng cho trang admin Filament. |
| **Rate limit** | Giới hạn số request trong một khoảng thời gian, chống dò mật khẩu và spam. |
| **CORS** | Quy tắc của trình duyệt cho phép trang web ở tên miền nào được gọi API. |
| **Trusted proxy / IP thật** | Khai báo proxy tin cậy để server đọc đúng IP người dùng từ header `X-Forwarded-For`. |
| **KYC (Know Your Customer)** | Quy trình xác minh danh tính: người giữ trẻ nộp CCCD, bằng cấp để admin duyệt. |
| **Signed URL (URL ký)** | Đường dẫn kèm chữ ký số và thời hạn; sửa một ký tự hoặc quá hạn là bị từ chối. |
| **HMAC / `APP_KEY`** | HMAC là cách tạo chữ ký từ nội dung và một khóa bí mật. `APP_KEY` là khóa bí mật của ứng dụng Laravel. |
| **Mã hóa (encryption)** | Biến dữ liệu thành dạng không đọc được nếu không có khóa. Số tài khoản ngân hàng được mã hóa khi lưu. |
| **Path traversal** | Kiểu tấn công dùng `..` trong đường dẫn để đọc file ngoài thư mục cho phép. |
| **Cache-Control `no-store`** | Header yêu cầu trình duyệt không lưu lại file, tránh để lại ảnh CCCD trên máy. |
| **Lỗ hổng thư viện / audit** | `composer audit`, `npm audit` kiểm tra thư viện bên thứ ba có lỗi bảo mật đã công bố không. |

### 6. Nghiệp vụ thanh toán

| Thuật ngữ | Giải thích |
|---|---|
| **Escrow (tạm giữ)** | Nền tảng giữ tiền của phụ huynh, chỉ chuyển cho người giữ trẻ sau khi ca hoàn tất. |
| **Giải ngân** | Chuyển tiền đang tạm giữ sang ví người giữ trẻ (đã trừ phí). |
| **Phí nền tảng** | Phần trăm nền tảng thu trên mỗi ca (10%). |
| **Ví / sổ cái (ledger)** | Ví không lưu một con số rồi sửa trực tiếp, mà ghi từng dòng cộng/trừ (biến động); số dư là tổng các dòng. |
| **Đối soát (reconciliation)** | Đối chiếu tổng tiền vào với tổng tiền đang giữ, đã trả, đã hoàn, phí; lệch khác 0 là có sai sót. |
| **VietQR** | Chuẩn mã QR chuyển khoản liên ngân hàng tại Việt Nam. |
| **Máy trạng thái (state machine)** | Mô hình quy định đơn được chuyển từ trạng thái nào sang trạng thái nào, ai được chuyển. |

### 7. Kiểm thử và chất lượng

| Thuật ngữ | Giải thích |
|---|---|
| **Unit test** | Kiểm tra một hàm, một lớp nhỏ riêng lẻ. |
| **Feature test** | Kiểm tra một API từ đầu đến cuối phía backend: gửi request, kiểm tra response và dữ liệu trong DB. |
| **E2E test (End-to-End)** | Mô phỏng người dùng thật bấm trên trình duyệt qua toàn bộ hệ thống. Dự án dùng **Playwright**. |
| **PHPUnit / Vitest** | Công cụ chạy test cho PHP (backend) và cho JavaScript/TypeScript (frontend). |
| **Assertion** | Một câu kiểm tra trong test, ví dụ "mã trả về phải là 403". Một test có thể chứa nhiều assertion. |
| **Smoke test** | Test nhanh các luồng cơ bản để chắc hệ thống "chạy được". |
| **Regression test (hồi quy)** | Chạy lại test cũ sau khi sửa code để chắc không làm hỏng chức năng đã có. |
| **`RefreshDatabase`** | Cơ chế dựng lại CSDL sạch cho mỗi test, để các test không ảnh hưởng nhau. |
| **Pint / ESLint / lint** | Công cụ kiểm tra và chuẩn hóa định dạng, quy tắc viết code (Pint cho PHP, ESLint cho JS/TS). |
| **Typecheck** | Kiểm tra lỗi kiểu dữ liệu của TypeScript trước khi chạy. |
| **Build production** | Đóng gói frontend thành bản tối ưu để chạy thật. |
| **Độ phủ test (coverage)** | Tỷ lệ phần code hoặc route đã có test kiểm tra. |
| **Mức lỗi Blocker / Critical / Major / Minor** | Từ nặng đến nhẹ: không chạy được · sai quyền/lộ dữ liệu/sai tiền · chức năng chính lỗi · lỗi giao diện. |

### 8. Vận hành

| Thuật ngữ | Giải thích |
|---|---|
| **Scheduler / cron** | Bộ lập lịch chạy lệnh tự động theo chu kỳ (5 phút, 1 giờ, 1 giờ sáng hằng ngày). |
| **Artisan command** | Lệnh dòng lệnh của Laravel, ví dụ `php artisan bookings:auto-complete`. |
| **Log** | Nhật ký hệ thống ghi lại lỗi và sự kiện để tra cứu khi có sự cố. |
| **Debug mode** | Chế độ phát triển hiển thị chi tiết lỗi; phải tắt khi chạy thật. |
| **Timezone / UTC** | UTC là giờ chuẩn quốc tế. CSDL lưu theo UTC, hiển thị theo giờ Việt Nam (UTC+7) để tránh lệch giờ. |

---

## 0. Tóm tắt một phút (để mở đầu khi báo cáo)

- **Vai trò:** kiến trúc, backend Laravel, database PostgreSQL, tích hợp và phát hành. Là người duy nhất merge vào `develop`/`main`.
- **Tiến độ:** 21/24 đầu việc xong (88%). 3 đầu việc còn mở đều thuộc giai đoạn tích hợp & phát hành (tuần 5–6), đã làm một phần.
- **Con số nói được ngay:**
  - 31 migration (25 bảng nghiệp vụ + hạ tầng), 7 seeder, ~93 route API (85 route nghiệp vụ được test gọi tới).
  - ~30 Service nghiệp vụ trong `backend/app/Services/`, 7 lệnh chạy định kỳ.
  - PHPUnit 248/248 test xanh, 1.744 assertion; E2E Playwright 16/16; CI GitHub Actions chạy Pint + test trên PostgreSQL 16 thật.
- **Điểm kỹ thuật đáng nói nhất:** chống đặt trùng lịch bằng ràng buộc `EXCLUDE` của PostgreSQL; tiền đi qua **escrow** (tạm giữ → giải ngân trừ phí 10%); chính sách hủy 4 bậc; "chụp" (snapshot) giá và tham số vào đơn để đổi cấu hình không ảnh hưởng đơn cũ.

---

## 1. Kiến trúc tổng thể (phải nắm trước khi đi vào từng việc)

```
Trình duyệt ──► Next.js 16 (frontend/) ──proxy /api/backend/*──► Laravel 13 API (backend/) ──► PostgreSQL 16
                                                                     │
                                         Filament v5 (/admin) ◄──────┘   Mailpit (email dev)
```

- **Backend chia 4 lớp** — đây là quy ước trưởng nhóm đặt ra để cả nhóm dùng chung:
  1. `routes/api.php` — khai báo đường dẫn + middleware (`auth:sanctum`, `app.role:...`).
  2. `Http/Requests/*` — **validation** (FormRequest), không để controller tự kiểm tra dữ liệu.
  3. `Http/Controllers/Api/*` — mỏng, chỉ nhận request, gọi Service, trả `JsonResource`.
  4. `Services/*` — **toàn bộ nghiệp vụ** (tính tiền, chuyển trạng thái, hủy, ví…). Admin (Filament) và API **gọi chung** Service này, không ai viết lại logic.
- **Tài liệu điều khiển code:** `docs/rebuild/02_DATABASE.md` (schema), `03_NGHIEP_VU.md` (quy tắc), `04_API_CONTRACT.md` (request/response), `09_THANH_TOAN_ESCROW.md` (tiền). Muốn đổi API phải sửa contract trước, trưởng nhóm duyệt.
- **Lỗi trả về thống nhất** (04 §1.2): mọi lỗi API có dạng `{message, code}` tiếng Việt — cấu hình tập trung ở [bootstrap/app.php](../../backend/bootstrap/app.php). Ví dụ: 401 `UNAUTHENTICATED`, 403 `FORBIDDEN`, 404 `NOT_FOUND` (không phân biệt "không tồn tại" với "không phải của bạn" để không lộ dữ liệu), 500 không lộ stack trace khi tắt debug.

**Câu hỏi có thể gặp:** *Vì sao tách Service mà không viết thẳng trong Controller?* → Vì cùng một nghiệp vụ (ví dụ hủy đơn) được gọi từ API phụ huynh, API người giữ trẻ, trang admin và lệnh tự động. Viết một chỗ thì chỉ test một chỗ, sửa một chỗ.

---

## 2. Nhóm A — Nền tảng (tuần 1) · 8/8 ✅

### A1. Cấu trúc repo + Docker
- **Làm gì:** tạo nhánh `rebuild` với `backend/`, `frontend/`, `docs/`, `docker-compose.yml`.
- **Cách làm:** [docker-compose.yml](../../docker-compose.yml) chạy 2 dịch vụ: `postgres:16-alpine` (có healthcheck `pg_isready`, volume `pgdata`) và `mailpit` (bắt email gửi đi, xem ở `localhost:8025`). Lệnh: `docker compose up -d`.
- **Hỏi:** *Sao dùng Docker cho DB?* → Mọi thành viên có cùng phiên bản PostgreSQL, không phải cài tay; CI cũng dùng PostgreSQL 16 nên kết quả test giống máy cá nhân.

### A2. Laravel 13 + Sanctum + Filament v5; pgsql, CORS, rate limit, tiếng Việt
- **Rate limit** ([AppServiceProvider.php](../../backend/app/Providers/AppServiceProvider.php)): API chung 120 request/phút; đăng ký và quên mật khẩu 3 lần/phút theo IP; đăng nhập sai nhiều lần bị khóa tạm theo cặp email + IP ([AuthService.php](../../backend/app/Services/AuthService.php) hàm `dangNhap`).
- **Tham số nghiệp vụ** gom vào [config/carenest.php](../../backend/config/carenest.php) (cọc 30%, phí nền tảng 10%, mốc hủy 24h/4h, phí hủy 15%/30%, thời gian khiếu nại 24h…). Code chỉ đọc `config('carenest.*')`, không gọi `env()` rải rác.
- **Proxy tin cậy:** Next.js đứng trước Laravel nên phải `trustProxies` để `$request->ip()` là IP thật của người dùng (phục vụ rate limit).

### A3. Migration 25 bảng (EXCLUDE, CHECK, FK kép)
- **File:** `backend/database/migrations/` — 22 migration gốc + 9 migration bổ sung ngày 11–12/11.
- **3 kỹ thuật cần giải thích được:**
  1. **CHECK constraint:** chặn giá trị sai ngay ở DB, ví dụ trạng thái chỉ thuộc danh sách cho phép, `thoi_gian_bat_dau < thoi_gian_ket_thuc`.
  2. **EXCLUDE USING GIST — chống trùng ca** (file `..._000014_create_don_dat_lich_table.php`):
     ```sql
     EXCLUDE USING GIST (
       nguoi_giu_tre_id WITH =,
       tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)') WITH &&
     ) WHERE (trang_thai IN ('ACCEPTED','CONFIRMED','IN_PROGRESS','WAITING_PARENT_CONFIRMATION'))
     ```
     Nghĩa: cùng một người giữ trẻ thì không được có 2 đơn **đã nhận** mà khoảng thời gian chồng lên nhau (`&&`). Đơn `PENDING` được chồng nhau (phụ huynh nhiều nhà cùng gửi yêu cầu). Cần extension `btree_gist` (migration `000001`) để dùng `=` trên cột số trong index GiST. `'[)'` = khoảng nửa mở, nên ca 8–10h và ca 10–12h **không** bị tính là trùng.
  3. **FK kép (khóa ngoại 2 cột):** ví dụ đơn có FK `(tre_nho_id, phu_huynh_id)` → `tre_nho(id, phu_huynh_id)`, nên DB từ chối nếu trẻ không thuộc đúng phụ huynh của đơn; tương tự `(bang_gia_dich_vu_id, nguoi_giu_tre_id)` (gói giá phải của đúng người giữ trẻ), `(phuong_xa_id, tinh_thanh_id)` (phường phải thuộc đúng tỉnh). Blueprint của Laravel không hỗ trợ trực tiếp nên viết bằng `DB::statement(...)`.
- **Hỏi:** *Sao không kiểm tra trùng lịch bằng code là đủ?* → Hai người giữ trẻ bấm "Chấp nhận" cùng lúc (race condition) thì code kiểm tra xong đều thấy trống và cùng ghi. Ràng buộc ở DB là chốt chặn cuối cùng, không thể vượt qua. Code vẫn kiểm tra trước để báo lỗi thân thiện, còn DB bảo đảm tính đúng.

### A4. Seeder dữ liệu demo
- `backend/database/seeders/`: `AdminUserSeeder`, `DemoAccountSeeder`, `DemoBookingSeeder`, `LocationSeeder` (tỉnh/phường), `SkillCategorySeeder`, `WorkScheduleSeeder`.
- Chạy `php artisan migrate:fresh --seed` là có ngay hệ thống đầy đủ dữ liệu để demo. Có `SeederTest` kiểm tra seeder chạy sạch.

### A5. Enum, Model + quan hệ, JsonResource
- `app/Enums/` (~30 enum): trạng thái đơn, trạng thái tạm giữ tiền, loại giao dịch, vai trò… Dùng enum PHP thay chuỗi trần để tránh gõ sai.
- `app/Models/` dùng tên tiếng Việt khớp bảng (`DonDatLich`, `NguoiGiuTre`, `GiaoDichThanhToan`…). Bật `Model::preventLazyLoading()` khi không ở production để phát hiện lỗi **N+1 query** sớm.
- `app/Http/Resources/` định dạng JSON trả về, ẩn trường nhạy cảm.

### A6. `/health`, danh mục, địa giới
- API công khai: kiểm tra hệ thống sống, danh mục kỹ năng, tỉnh/thành – phường/xã (`HeThongController`). Sắp xếp tên tiếng Việt theo collation `vi-x-icu`.

### A7. Xác thực
- **Luồng:** đăng ký → email xác nhận (Mailpit) → đăng nhập → nhận **token Sanctum** (có hạn) → gửi kèm header `Authorization: Bearer` cho mọi request. Có đăng xuất (thu hồi token), `me`, quên/đặt lại/đổi mật khẩu.
- **Phân quyền 2 lớp:**
  1. `auth:sanctum` — đã đăng nhập chưa.
  2. Middleware `app.role` ([EnsureAppRole.php](../../backend/app/Http/Middleware/EnsureAppRole.php)) — tài khoản còn hoạt động không, có đúng vai trò `PHU_HUYNH` / `NGUOI_GIU_TRE` không. Dùng: `->middleware('app.role:PHU_HUYNH')`.
- **Lớp thứ 3 — ownership:** trong Service luôn kiểm tra bản ghi có thuộc người đang đăng nhập không (không tin id do frontend gửi).
- Admin dùng bảng `users` riêng + session của Filament, tách hẳn khỏi người dùng ứng dụng (`nguoi_dung`).

### A8. Bàn giao cho frontend
- Tài khoản demo ghi trong README gốc. Bộ request Bruno đã bỏ (11/11), thay bằng feature test backend và E2E Playwright.

---

## 3. Nhóm B — Hồ sơ & tìm kiếm (tuần 2) · 5/5 ✅

| Đầu việc | File chính | Ý cần nói |
|---|---|---|
| Hồ sơ PH/GT, avatar, kỹ năng, hồ sơ trẻ | `HoSoService`, `KyNangService`, `TreNhoService` | Hồ sơ trẻ **xóa mềm** (soft delete) và **chặn xóa** khi trẻ đang có đơn hoạt động |
| Tìm kiếm server-side + chi tiết, giờ trống, so sánh | `CaregiverSearchService`, `NguoiGiuTreCongKhaiController` | Lọc ở server (không tải hết về client), có phân trang; so sánh tối đa 3 người |
| Bảng giá, thời gian làm việc, lịch nghỉ | `BangGiaService`, `WorkScheduleService`, `LichNghiService` | Khung giờ trùng/kề nhau được **gộp**; khai báo nghỉ thì **tự từ chối** đơn PENDING rơi vào khoảng nghỉ |
| `freeRanges()` + bộ lọc "Tôi cần người vào…" | `WorkScheduleService::freeRanges()` | Giờ trống thực tế = thời gian làm việc − đơn đã nhận − ngày nghỉ − thời gian nghỉ giữa ca; trả về mức **phù hợp toàn bộ / một phần** |
| KYC + URL ký | `KycService`, `PrivateFileService` | File CCCD/bằng cấp lưu ở ổ **private**; chỉ xem qua URL có chữ ký, hết hạn sau 60 giây |

**Cách hoạt động của file riêng tư:** backend kiểm tra quyền → sinh URL ký (`signedUrl($duongDan, 60)`) → trình duyệt gọi `GET /api/files/private/{path}?expires&signature`. Middleware `signed` của Laravel từ chối nếu chữ ký sai hoặc hết hạn (403). [FileRiengTuController.php](../../backend/app/Http/Controllers/Api/FileRiengTuController.php) còn chặn `..` (path traversal) và gửi header `no-store` để trình duyệt không lưu cache.

**Hỏi:** *Người ngoài copy được link ảnh CCCD thì sao?* → Link chỉ sống 60 giây và gắn chữ ký HMAC theo `APP_KEY`; sửa một ký tự là 403. Nhóm QA đã thử: hợp lệ 200, sửa chữ ký 403, sau 61 giây 403.

---

## 4. Nhóm C — Đặt lịch & tiền (tuần 3, trọng tâm) · 5/5 ✅

### C1. Tính giá và tạo đơn — `PricingService`, `BookingService::create`, `/bookings/quote`
- [PricingService::tinh()](../../backend/app/Services/PricingService.php): tính số giờ × đơn giá (hoặc giá trọn gói), tiền cọc 30%, phí nền tảng 10%, tiền người giữ trẻ thực nhận.
- **Snapshot:** đơn lưu lại tên gói, đơn giá, tỷ lệ cọc, tỷ lệ phí, mốc hủy, thời gian khiếu nại **tại lúc đặt**. Admin đổi cấu hình sau đó không làm thay đổi tiền của đơn cũ.
- Khi tạo đơn kiểm tra: nằm trong thời gian làm việc, không vào ngày nghỉ, đủ thời gian nghỉ giữa ca, đủ thời gian đặt trước.
- **Tiền dùng số nguyên (VND)**, không dùng số thực, để tránh sai số làm tròn.

### C2. Lịch định kỳ hàng tuần
- Tạo chuỗi tối đa 12 tuần; buổi nào không khả dụng thì **bỏ qua và báo trước** cho phụ huynh xem. Người giữ trẻ chấp nhận/từ chối **cả chuỗi**. Thanh toán theo **đợt 4 buổi**; lệnh `bookings:series-next-payment` tạo yêu cầu đợt kế. Logic nằm rải ở `BookingService`, `BookingStatusService`, `CancellationService`, `PaymentService`.

### C3. Máy trạng thái đơn — `BookingStatusService`
```
PENDING ──chấp nhận──► ACCEPTED ──đủ tiền──► CONFIRMED ──bắt đầu ca──► IN_PROGRESS
   │                      │                     │                          │ kết thúc ca
   ├─từ chối─► REJECTED    └──────hủy───────────┴──► CANCELLED              ▼
   └─hết hạn/trùng─► REJECTED/CANCELLED                    WAITING_PARENT_CONFIRMATION
                                                              │ xác nhận / tự hoàn tất   │ báo sự cố
                                                              ▼                          ▼
                                                          COMPLETED  ◄──admin xử lý── DISPUTED
```
- Mỗi lần chuyển trạng thái đều ghi **lịch sử** (`lich_su_trang_thai_don`: ai, lúc nào, từ đâu sang đâu) và chạy trong `DB::transaction`.
- **Tự từ chối yêu cầu trùng giờ:** khi người giữ trẻ chấp nhận 1 đơn, các đơn PENDING khác chồng giờ bị từ chối tự động với lý do rõ ràng.
- **Bắt lỗi 23P01:** nếu hai thao tác chấp nhận chạy đồng thời, DB ném lỗi vi phạm EXCLUDE (mã SQLSTATE `23P01`); service bắt lỗi này và trả **409 Conflict** với thông báo tiếng Việt thay vì lỗi 500 ([BookingStatusService.php:569](../../backend/app/Services/BookingStatusService.php:569)).

### C4. Ẩn dữ liệu theo trạng thái
- Dị ứng, lưu ý y tế của trẻ chỉ hiển thị cho phụ huynh và người giữ trẻ **của đúng ca**, theo bảng 03 §3.5. Đã rà 103/103 điểm kiểm tra dữ liệu nhạy cảm đạt.
- **Hạn chế đã biết (cần nói thật):** địa chỉ và ghi chú chăm sóc hiển thị cho người giữ trẻ của đơn ở mọi trạng thái; ghi chú là ô tự do nên có thể chứa thông tin riêng.

### C5. Tiền: thanh toán, escrow, hủy/hoàn, ví, khiếu nại
**Luồng tiền một đơn bình thường:**
1. Phụ huynh trả cọc 30% hoặc toàn bộ (chuyển khoản qua QR, hoặc trừ ví) → tiền vào trạng thái **tạm giữ** (escrow), chưa đến tay người giữ trẻ.
2. Trả nốt phần còn lại trước giờ ca → đơn `CONFIRMED`. Chưa đủ tiền thì người giữ trẻ không bấm được "Bắt đầu ca".
3. Ca kết thúc → phụ huynh xác nhận, hoặc sau 24h không khiếu nại thì hệ thống tự hoàn tất (`bookings:auto-complete`).
4. **Giải ngân** ([EscrowService::giaiNgan()](../../backend/app/Services/EscrowService.php)): thực nhận = tổng tiền − phí 10% → cộng vào ví người giữ trẻ; ghi giao dịch nội bộ `GIAI_NGAN` và `PHI_NEN_TANG`. Có chặn giải ngân 2 lần và chặn giải ngân khi tiền trong escrow khác tổng tiền.

**Chính sách hủy 4 bậc** ([CancellationService::tinhPhi()](../../backend/app/Services/CancellationService.php)):

| Bậc | Điều kiện | Phí |
|:-:|---|:-:|
| A | Đơn còn PENDING | 0% |
| B | Còn ≥ 24h trước ca | 0% |
| C | Còn 4h – 24h | 15% tổng tiền |
| D | Còn < 4h | 30% tổng tiền |

Phí không vượt quá số tiền đã trả. Phụ huynh xem trước phí (`/cancel-preview`) và chọn nơi nhận hoàn: **ví** (vào ngay) hoặc **ngân hàng** (tạo lệnh chờ bộ phận Tài chính xác nhận). Người giữ trẻ hủy hoặc không đến → phụ huynh được hoàn 100%.

**Ví** (`WalletService`): mọi thay đổi số dư ghi vào **sổ biến động** (`bien_dong_vi`) thay vì sửa trực tiếp con số — số dư luôn tính lại được, đối soát được. Rút tiền tối thiểu 10.000đ, tạo lệnh chờ admin duyệt. Số tài khoản ngân hàng **mã hóa** trong DB (cast `encrypted`), khi hiển thị chỉ còn vài số cuối.

**Khiếu nại** (`DisputeService`): phụ huynh báo sự cố → đơn `DISPUTED`, tiền bị giữ lại → admin quyết định giải ngân toàn bộ / một phần / hoàn toàn bộ.

**Thanh toán thực tế hiện tại (đổi ngày 25/11):** dùng ảnh QR tĩnh của tài khoản trung gian, quản trị viên xác nhận tiền vào thủ công; webhook ngân hàng có sẵn nhưng mặc định tắt. Không tích hợp cổng thanh toán thật — ghi vào "Hướng phát triển".

**Lệnh chạy định kỳ** ([routes/console.php](../../backend/routes/console.php), chạy bằng `php artisan schedule:work`):

| Lệnh | Tần suất | Việc |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | Hủy đơn quá hạn thanh toán, đơn không được phản hồi |
| `bookings:auto-complete` | 15 phút | Tự hoàn tất + giải ngân khi hết 24h khiếu nại |
| `bookings:remind-upcoming` | 15 phút | Nhắc ca sắp tới |
| `payments:remind` | 15 phút | Nhắc thanh toán |
| `bookings:series-next-payment` | 1 giờ | Tạo yêu cầu đợt kế của lịch định kỳ |
| `ratings:recalculate` | 1 giờ | Tính lại điểm đánh giá |
| `payments:reconcile` | 01:00 hằng ngày | Đối soát: tổng tiền vào = tạm giữ + đã giải ngân + phí + đã hoàn |

**Hỏi:** *Làm sao bảo đảm không mất/thừa tiền?* → (1) Mọi thao tác tiền chạy trong transaction, có khóa bản ghi; (2) ví là sổ cái, không sửa số dư trực tiếp; (3) lệnh đối soát hằng ngày ghi kết quả vào `ket_qua_doi_soat`, admin xem được độ lệch; khi chạy thử kịch bản demo, độ lệch bằng 0.

---

## 5. Nhóm D — Vận hành (tuần 4) · 3/3 ✅

| Đầu việc | File chính | Ý cần nói |
|---|---|---|
| Nhật ký ca + ảnh; API thu nhập & ví; tài khoản ngân hàng mã hóa; API khiếu nại | `NhatKyService`, `ThuNhapService`, `WalletService`, `DisputeService` | Ảnh nhật ký lưu private, xem qua URL ký |
| Đánh giá + tính điểm | `ReviewService`, `CaregiverRatingService`, `ratings:recalculate` | Đánh giá theo "hợp đồng": 1 đơn lẻ đã COMPLETED, hoặc 1 chuỗi định kỳ đã kết thúc có ≥ 1 buổi COMPLETED; 3 tiêu chí; admin ẩn/hiện được |
| Chat + thông báo | `ChatService`, `NotificationService` | Thông báo gắn vào mọi sự kiện nghiệp vụ (03 §13); frontend lấy bằng **polling** (không phải realtime) |

---

## 6. Nhóm E — Tích hợp & phát hành (tuần 5–6) · 0/3 xong, cả 3 đang làm

### E1. Review PR; kiểm tra bảo mật, N+1, lỗi 500 — 🟡
- **Đã làm:** test truy cập chéo (người A sửa dữ liệu người B → 404) và test **quét phân quyền toàn bộ route** ([PhanQuyenApiTest.php](../../backend/tests/Feature/PhanQuyenApiTest.php)); thử cố ý tạo lỗ hổng giả để chắc test bắt được. Rà dữ liệu nhạy cảm 103/103 đạt. Bật phát hiện lazy load, sửa lazy load trong seeder và trang khiếu nại admin. Vá lỗ hổng thư viện (`composer audit`, `npm audit` sạch). Review commit `f4ce98c`, `065740b`.
- **Còn thiếu:** lịch sử git chỉ thấy 1 PR được merge, phần lớn commit đi thẳng vào `rebuild` → chưa đúng quy trình "review mọi PR". Thao tác admin chưa thử bằng tay: duyệt KYC, hủy đơn, hoàn tiền, khóa tài khoản. Sắp xếp tiếng Việt ở danh mục kỹ năng/admin chưa kiểm.

### E2. Feature test cho toàn bộ API — 🟡
- **Đã có:** 85/85 route được gọi và có ca thành công; 69/69 route cần đăng nhập có ca bị từ chối; **35/49** route ghi dữ liệu có ca dữ liệu sai.
- **Còn thiếu:** 14 route ghi chưa có ca dữ liệu sai (ưu tiên `PATCH /wallet/bank-account`); chưa đối chiếu từng yêu cầu 08 §2.
- **Cách test:** PHPUnit chạy trên PostgreSQL thật (không SQLite, vì cần `EXCLUDE`, `tstzrange`), `RefreshDatabase` dựng lại DB mỗi test; cố định `APP_TIMEZONE=UTC`, `APP_LOCALE=vi` trong `phpunit.xml`. CI ([.github/workflows/backend.yml](../../.github/workflows/backend.yml)): `pint --test` + `php artisan test` với service `postgres:16`.

### E3. README, kịch bản demo, release `v1.0.0` — 🟡
- **Đã có:** README chạy dự án, [KICH_BAN_DEMO.md](KICH_BAN_DEMO.md) (chạy thử bằng script phần A, B, C đạt, đối soát lệch 0).
- **Còn thiếu:** người trình bày chưa tự tập; `rebuild` chưa merge vào `main` (hơn 95 commit); `origin/develop` có 1 commit cũ gây conflict; chưa gắn tag.

### Kế hoạch hoàn tất (thứ tự đề xuất)
1. Bổ sung test dữ liệu sai cho 14 route còn thiếu.
2. Thử tay 4 thao tác admin còn lại, xem log.
3. Xử lý conflict `develop`, mở PR `rebuild → develop → main`, CI xanh, gắn tag `v1.0.0`.
4. Cả nhóm tập kịch bản demo.

---

## 7. Gợi ý cấu trúc phần trình bày với giảng viên (5–7 phút)

1. **Vai trò & phạm vi** (30s) — mục 0.
2. **Kiến trúc** (1 phút) — sơ đồ mục 1, giải thích 4 lớp và vì sao tách Service.
3. **Ba điểm kỹ thuật chính** (3 phút):
   - Chống trùng lịch: EXCLUDE + bắt 23P01 → 409.
   - Tiền: escrow, phí 10%, hủy 4 bậc, ví dạng sổ cái, đối soát.
   - Bảo mật: Sanctum + `app.role` + ownership; file private URL ký 60s; tài khoản ngân hàng mã hóa; lỗi 404 không lộ dữ liệu.
4. **Chất lượng** (1 phút): 248 test, E2E 16/16, CI, audit thư viện sạch.
5. **Còn tồn tại & kế hoạch** (1 phút): nói thật 3 đầu việc nhóm E và hạn chế địa chỉ/ghi chú, thanh toán xác nhận thủ công.

### Câu hỏi khó nên chuẩn bị
| Câu hỏi | Trả lời gợi ý |
|---|---|
| Nếu 2 phụ huynh đặt cùng giờ một người? | Cả hai đơn PENDING đều hợp lệ. Người giữ trẻ chấp nhận 1 đơn → đơn kia tự bị từ chối. Nếu chấp nhận đồng thời, DB chỉ cho 1 thành công, cái còn lại nhận 409. |
| Admin đổi phí nền tảng từ 10% lên 15% thì đơn cũ sao? | Không đổi — đơn đã snapshot tỷ lệ lúc đặt. Có bảng lịch sử thay đổi cài đặt thanh toán. |
| Tiền người giữ trẻ nhận lúc nào? | Sau khi phụ huynh xác nhận hoặc hết 24h không khiếu nại; thực nhận đã trừ 10%. |
| Vì sao dùng polling thay vì WebSocket? | Đơn giản, đủ cho MVP; chuông 60s, chat 5–15s, dừng khi tab ẩn. WebSocket (Laravel Reverb) để hướng phát triển. |
| Sao biết code không có lỗ hổng phân quyền? | Có test quét toàn bộ route: route cần đăng nhập mà không có token phải bị từ chối; đã thử gỡ middleware giả lập và test bắt được. |
| Thanh toán có thật không? | QR tĩnh vào tài khoản trung gian, admin xác nhận thủ công. Chưa tích hợp cổng thanh toán (VNPay/MoMo) — hướng phát triển. |

---

## 8. Tự học: thứ tự đọc code đề xuất

1. [docs/rebuild/03_NGHIEP_VU.md](../rebuild/03_NGHIEP_VU.md) và [09_THANH_TOAN_ESCROW.md](../rebuild/09_THANH_TOAN_ESCROW.md) — hiểu quy tắc trước.
2. [backend/routes/api.php](../../backend/routes/api.php) — xem có những API nào, middleware nào.
3. Migration `..._000014_create_don_dat_lich_table.php` — bảng trung tâm.
4. `PricingService` → `BookingService` → `BookingStatusService` → `PaymentService` → `EscrowService` → `CancellationService` → `WalletService`.
5. Chạy thử: `docker compose up -d`, `php artisan migrate:fresh --seed`, `php artisan test --filter=PhanQuyenApiTest`, rồi đi theo [KICH_BAN_DEMO.md](KICH_BAN_DEMO.md).
