# CareNest — Các luồng trong hệ thống

> Tài liệu ghi lại **toàn bộ các luồng** (nghiệp vụ và kỹ thuật) của CareNest: ai làm, gọi API nào, hệ thống kiểm tra gì, trạng thái đổi ra sao.
> Nguồn: mã nguồn `backend/routes/api.php`, `app/Services/*`, `frontend/app/*`, `proxy.ts` và tài liệu thiết kế `docs/rebuild/03_NGHIEP_VU.md`, `09_THANH_TOAN_ESCROW.md`.
> Sơ đồ viết bằng Mermaid, xem trực tiếp được trên GitHub hoặc VS Code (cài extension Mermaid).

---

## Mục lục

- [0. Tác nhân và quy ước](#0-tác-nhân-và-quy-ước)
- [A. Luồng kỹ thuật nền](#a-luồng-kỹ-thuật-nền)
  - [A1. Một request đi qua hệ thống](#a1-một-request-đi-qua-hệ-thống)
  - [A2. Bảo vệ route và phân quyền](#a2-bảo-vệ-route-và-phân-quyền)
  - [A3. Xem file riêng tư](#a3-xem-file-riêng-tư)
  - [A4. Polling cập nhật dữ liệu](#a4-polling-cập-nhật-dữ-liệu)
- [B. Tài khoản](#b-tài-khoản)
  - [B1. Đăng ký và xác nhận email](#b1-đăng-ký-và-xác-nhận-email)
  - [B2. Đăng nhập](#b2-đăng-nhập)
  - [B3. Đăng xuất](#b3-đăng-xuất)
  - [B4. Quên và đặt lại mật khẩu](#b4-quên-và-đặt-lại-mật-khẩu)
  - [B5. Đổi mật khẩu, cập nhật hồ sơ, ảnh đại diện](#b5-đổi-mật-khẩu-cập-nhật-hồ-sơ-ảnh-đại-diện)
- [C. Phụ huynh chuẩn bị](#c-phụ-huynh-chuẩn-bị)
  - [C1. Quản lý hồ sơ trẻ](#c1-quản-lý-hồ-sơ-trẻ)
  - [C2. Tìm kiếm người giữ trẻ](#c2-tìm-kiếm-người-giữ-trẻ)
  - [C3. So sánh và xem hồ sơ công khai](#c3-so-sánh-và-xem-hồ-sơ-công-khai)
- [D. Người giữ trẻ chuẩn bị](#d-người-giữ-trẻ-chuẩn-bị)
  - [D1. Hồ sơ và kỹ năng](#d1-hồ-sơ-và-kỹ-năng)
  - [D2. Bảng giá dịch vụ](#d2-bảng-giá-dịch-vụ)
  - [D3. Lịch làm việc](#d3-lịch-làm-việc)
  - [D4. Báo nghỉ](#d4-báo-nghỉ)
  - [D5. Nộp KYC](#d5-nộp-kyc)
- [E. Đặt lịch](#e-đặt-lịch)
  - [E1. Đặt lịch một lần](#e1-đặt-lịch-một-lần)
  - [E2. Đặt lịch định kỳ hàng tuần](#e2-đặt-lịch-định-kỳ-hàng-tuần)
  - [E3. Người giữ trẻ phản hồi đơn](#e3-người-giữ-trẻ-phản-hồi-đơn)
- [F. Thanh toán và tạm giữ tiền](#f-thanh-toán-và-tạm-giữ-tiền)
  - [F1. Thanh toán đơn](#f1-thanh-toán-đơn)
  - [F2. Ghi nhận tiền vào](#f2-ghi-nhận-tiền-vào)
  - [F3. Thanh toán theo đợt của lịch định kỳ](#f3-thanh-toán-theo-đợt-của-lịch-định-kỳ)
  - [F4. Vòng đời tiền (escrow)](#f4-vòng-đời-tiền-escrow)
- [G. Thực hiện ca](#g-thực-hiện-ca)
  - [G1. Bắt đầu ca](#g1-bắt-đầu-ca)
  - [G2. Ghi và xem nhật ký ca](#g2-ghi-và-xem-nhật-ký-ca)
  - [G3. Kết thúc ca](#g3-kết-thúc-ca)
  - [G4. Xác nhận hoàn tất và giải ngân](#g4-xác-nhận-hoàn-tất-và-giải-ngân)
- [H. Hủy lịch và hoàn tiền](#h-hủy-lịch-và-hoàn-tiền)
  - [H1. Phụ huynh hủy](#h1-phụ-huynh-hủy)
  - [H2. Người giữ trẻ hủy](#h2-người-giữ-trẻ-hủy)
  - [H3. Hệ thống và admin hủy](#h3-hệ-thống-và-admin-hủy)
  - [H4. Hủy lịch định kỳ](#h4-hủy-lịch-định-kỳ)
- [I. Vắng mặt và khiếu nại](#i-vắng-mặt-và-khiếu-nại)
  - [I1. Báo vắng mặt](#i1-báo-vắng-mặt)
  - [I2. Mở khiếu nại](#i2-mở-khiếu-nại)
  - [I3. Phản hồi và xử lý khiếu nại](#i3-phản-hồi-và-xử-lý-khiếu-nại)
- [J. Ví và rút tiền](#j-ví-và-rút-tiền)
- [K. Đánh giá](#k-đánh-giá)
- [L. Trò chuyện](#l-trò-chuyện)
- [M. Thông báo](#m-thông-báo)
- [N. Quản trị (Filament)](#n-quản-trị-filament)
- [O. Tác vụ nền tự động](#o-tác-vụ-nền-tự-động)
- [P. Máy trạng thái tổng hợp](#p-máy-trạng-thái-tổng-hợp)

---

## 0. Tác nhân và quy ước

| Tác nhân | Đăng nhập ở | Mã |
|---|---|---|
| Khách | — (chưa đăng nhập) | — |
| Phụ huynh | Next.js `/auth/login` | `PHU_HUYNH` |
| Người giữ trẻ / gia sư | Next.js `/auth/login` | `NGUOI_GIU_TRE` |
| Quản trị viên | Filament `/admin/login` | `SUPER_ADMIN`, `ADMIN`, `MODERATOR`, `FINANCE` |
| Hệ thống | Scheduler, webhook | `SYSTEM` |

Quy ước chung cho mọi luồng:
- **Thời gian nghiệp vụ** theo giờ Việt Nam. DB lưu UTC. Thứ tính theo chuẩn ISO: 1 = Thứ Hai … 7 = Chủ Nhật.
- **Không tin dữ liệu từ frontend** về `user_id`, vai trò, giá tiền. Backend luôn lấy người dùng từ token rồi tra DB.
- **Không phải của mình → 404** (không lộ sự tồn tại). Sai trạng thái → **409**. Dữ liệu không hợp lệ → **422**.
- Mọi luồng có nhiều bước ghi DB đều chạy trong **transaction** và **khóa dòng** (`lockForUpdate`).
- Mỗi lần đơn đổi trạng thái: ghi `lich_su_trang_thai_don` (ai đổi, lý do) và tạo `thong_bao` cho bên còn lại.

---

## A. Luồng kỹ thuật nền

### A1. Một request đi qua hệ thống

```mermaid
sequenceDiagram
    participant B as Trình duyệt
    participant N as Next.js (BFF)
    participant L as Laravel API
    participant D as PostgreSQL
    B->>N: fetch /api/backend/bookings (kèm cookie carenest_token)
    N->>N: đọc cookie httpOnly, gắn Authorization: Bearer
    N->>L: GET /api/bookings
    L->>L: throttle:api → auth:sanctum → app.role:PHU_HUYNH,NGUOI_GIU_TRE
    L->>L: FormRequest validate → Controller → Service
    L->>D: truy vấn (transaction + lockForUpdate nếu ghi)
    D-->>L: dữ liệu
    L-->>N: JSON (JsonResource ẩn trường nhạy cảm)
    N-->>B: trả nguyên status + JSON
```

- Server Component của Next.js gọi Laravel trực tiếp từ server (`lib/api-server.ts`), không qua BFF.
- File upload (multipart) cũng đi qua BFF, giữ nguyên method, query, body.
- `X-Forwarded-For` chỉ được chuyển tiếp khi bật `TRUST_FORWARDED_FOR=1`.

### A2. Bảo vệ route và phân quyền

Ba lớp kiểm tra, từ ngoài vào trong:

1. **`proxy.ts` (Next.js), chỉ để cải thiện trải nghiệm:**
   - Áp dụng cho `/parent/*`, `/caregiver/*`.
   - Trừ 3 trang công khai cho khách: `/parent/search`, `/parent/compare`, `/parent/caregiver/{id}`.
   - Thiếu cookie token hoặc vai trò → chuyển về `/auth/login?redirect=<trang đang mở>`.
   - Vào nhầm phân hệ (phụ huynh mở `/caregiver`) → chuyển về trang chủ của vai trò mình.
2. **`auth:sanctum` (Laravel):** thiếu, sai hoặc hết hạn token → 401 *"Phiên đăng nhập đã hết hạn…"*.
3. **`app.role:<VAI_TRO>` (Laravel, `EnsureAppRole`):**
   - Tài khoản không ACTIVE → 403.
   - Sai vai trò → 403 *"Bạn không có quyền thực hiện chức năng này."*.

Trong Service còn kiểm tra **quyền sở hữu** (đơn, bé, hội thoại phải thuộc người đang đăng nhập).

### A3. Xem file riêng tư

Áp dụng cho ảnh CCCD/chứng chỉ (KYC), ảnh nhật ký ca, ảnh chat, ảnh minh chứng khiếu nại.

1. File được lưu vào disk `private` với tên UUID, sau khi kiểm tra MIME thật.
2. Khi cần hiển thị: Service kiểm tra người xem có quyền không, rồi mới gọi `PrivateFileService::signedUrl()` sinh link có hạn:
   - KYC: **60 giây**, chỉ admin có quyền duyệt KYC.
   - Nhật ký, chat, khiếu nại: **600 giây**, chỉ hai bên của đơn hoặc hội thoại.
3. Trình duyệt mở `GET /api/files/private/{path}?signature=...`. Middleware `signed` từ chối link sai chữ ký hoặc đã hết hạn.
4. API không bao giờ trả đường dẫn lưu trữ thô.

### A4. Polling cập nhật dữ liệu

Hệ thống **không dùng WebSocket**. Giao diện tự gọi lại API theo chu kỳ (hook `usePolling`):
- Áp dụng cho hội thoại đang mở (5 giây), nhật ký ca, chuông thông báo.
- Polling dừng khi tab bị ẩn và chạy lại ngay khi người dùng quay lại tab.
- Không gọi chồng khi request trước chưa xong.

---

## B. Tài khoản

### B1. Đăng ký và xác nhận email

**API:** `POST /api/auth/register` (3 lần/phút/IP)

1. Người dùng nhập:
   - họ tên;
   - email (lưu chữ thường, duy nhất);
   - mật khẩu (≥ 8 ký tự, có chữ và số) và nhập lại mật khẩu;
   - vai trò `PHU_HUYNH` hoặc `NGUOI_GIU_TRE` (chọn một lần, không đổi được);
   - số điện thoại (tùy chọn).
2. Trong 1 transaction:
   - Tạo `nguoi_dung` (ACTIVE, chưa xác nhận email).
   - Tạo `phu_huynh`, hoặc tạo `nguoi_giu_tre` với KYC = `NOT_SUBMITTED`.
3. Số điện thoại được chuẩn hóa (bỏ dấu cách, chấm, gạch). Nếu sai định dạng hoặc đã có người dùng thì **vẫn tạo tài khoản**, để trống số và trả `warning`.
4. Gửi email xác nhận qua queue (link có chữ ký, hết hạn 60 phút). Môi trường dev xem email tại Mailpit.
5. Người dùng bấm link → `GET /api/auth/email/verify/{id}/{hash}` → đánh dấu đã xác nhận.
6. Gửi lại email: `POST /api/auth/email/resend`.

### B2. Đăng nhập

```mermaid
sequenceDiagram
    participant U as Người dùng
    participant F as /auth/login (Next)
    participant S as /api/session (Next server)
    participant L as Laravel /api/auth/login
    U->>F: email + mật khẩu
    F->>S: POST
    S->>L: POST (chuyển tiếp IP nếu được tin)
    L->>L: kiểm tra giới hạn sai, Hash::check, email đã xác nhận, ACTIVE
    L-->>S: token Sanctum (7 ngày) + user
    S->>S: set cookie carenest_token (httpOnly) + carenest_role
    S-->>F: vai trò
    F->>U: chuyển tới /parent hoặc /caregiver (hoặc trang redirect)
```

Các trường hợp bị từ chối:

| Tình huống | Kết quả |
|---|---|
| Sai email hoặc mật khẩu | 401, thông báo chung *"Email hoặc mật khẩu không đúng."*. Vẫn chạy so khớp hash khi email không tồn tại để không lộ email qua thời gian phản hồi |
| Sai quá 5 lần/phút (email + IP) hoặc quá 20 lần/15 phút (theo email) | 429 |
| Chưa xác nhận email | 403 `EMAIL_NOT_VERIFIED`, kèm nút gửi lại |
| Tài khoản bị khóa | 403 `ACCOUNT_INACTIVE`, kèm lý do khóa |

Đăng nhập thành công: xóa bộ đếm lần sai, cập nhật `lan_dang_nhap_cuoi`.

### B3. Đăng xuất

`DELETE /api/session` (Next) → gọi `POST /api/auth/logout` thu hồi token hiện tại → xóa 2 cookie → về trang đăng nhập.

### B4. Quên và đặt lại mật khẩu

1. `POST /api/auth/forgot-password` (email): **luôn trả 200** với cùng một thông báo, dù email có tồn tại hay không.
2. Nếu email tồn tại: gửi link `/auth/reset-password?token=…&email=…`, hết hạn 60 phút.
3. `POST /api/auth/reset-password` (token, email, mật khẩu mới): đổi mật khẩu và **thu hồi mọi token cũ** (đăng xuất mọi thiết bị).

Giới hạn: 3 lần/phút/IP cho cả 3 API (quên mật khẩu, đặt lại, gửi lại email).

### B5. Đổi mật khẩu, cập nhật hồ sơ, ảnh đại diện

| Việc | API | Ghi chú |
|---|---|---|
| Đổi mật khẩu | `PATCH /api/auth/password` | Cần mật khẩu hiện tại |
| Xem hồ sơ của mình | `GET /api/auth/me`, `GET /api/auth/profile` | — |
| Sửa hồ sơ | `PATCH /api/auth/profile` | Phụ huynh: họ tên, SĐT, địa chỉ mặc định, tỉnh/phường. Người giữ trẻ: thêm giới thiệu, số năm kinh nghiệm, địa chỉ làm việc |
| Ảnh đại diện | `POST /api/auth/avatar` | Lưu disk `public` |

Khác với lúc đăng ký: khi cập nhật hồ sơ, SĐT sai hoặc trùng sẽ trả **422**. Chọn phường không thuộc tỉnh đã chọn cũng trả 422.

---

## C. Phụ huynh chuẩn bị

### C1. Quản lý hồ sơ trẻ

**API:** `GET/POST /api/children`, `PUT/DELETE /api/children/{id}`. Giao diện: `/parent/children`.

- **Trường thông tin:** họ tên, ngày sinh (không ở tương lai), giới tính, nhóm máu, dị ứng, tính cách, sở thích, lưu ý đặc biệt.
- Chỉ phụ huynh sở hữu mới xem và sửa được. Bé của người khác → 404.
- **Xóa:** xóa mềm (soft delete).
  - Bé đang có đơn chưa kết thúc → 409 *"Bé đang có lịch hẹn chưa hoàn tất…"*.
  - Đơn cũ vẫn hiện tên bé đã xóa.
- **Người giữ trẻ xem thông tin bé:**
  - Chỉ thấy **đúng bé của đơn**, không thấy các bé khác trong gia đình.
  - Dị ứng, lưu ý y tế, tính cách chỉ hiện từ khi đơn đã được nhận (ACCEPTED trở đi).
  - Khi đơn còn PENDING chỉ thấy tên, tuổi, giới tính.

### C2. Tìm kiếm người giữ trẻ

**API:** `GET /api/caregivers` (công khai). Giao diện: `/parent/search`, khách cũng dùng được.

1. **Điều kiện xuất hiện trong kết quả:** tài khoản ACTIVE, vai trò người giữ trẻ, KYC = **VERIFIED**.
2. **Bộ lọc:**
   - từ khóa (họ tên, giới thiệu, địa chỉ);
   - kỹ năng;
   - tỉnh và phường;
   - khoảng giá (so với giá thấp nhất trong các gói đang bán);
   - loại dịch vụ;
   - điểm đánh giá tối thiểu.
3. **Bộ lọc "Tôi cần người vào…"** theo lịch:
   - Chọn thứ + buổi (Sáng/Chiều/Tối), hoặc thứ + giờ cụ thể.
   - Tùy chọn "chỉ hiện người còn trống trong 2 tuần tới".
   - Server tính `schedule_match` cho từng người (đáp ứng k/n khung) và hiện nhãn *"Phù hợp toàn bộ lịch bạn cần"* hoặc *"Phù hợp 2/3 khung"*.
4. **Sắp xếp:**
   - Mặc định: điểm đánh giá, rồi số lượt đánh giá.
   - Tùy chọn: giá tăng/giảm, kinh nghiệm, phù hợp lịch nhất.
   - Người đang tạm ngưng nhận việc luôn xếp cuối.
5. **Phân trang:** mặc định 12, tối đa 50 mỗi trang.

### C3. So sánh và xem hồ sơ công khai

- **So sánh:** tick tối đa **3** người → `/parent/compare` → `GET /api/caregivers/compare`. Lưới lịch tuần đặt cạnh nhau (khung phụ huynh cần được tô nổi bật), kèm giá, điểm, kinh nghiệm.
- **Hồ sơ chi tiết:** `GET /api/caregivers/{id}`.
  - Gồm: giới thiệu, kỹ năng, gói giá, đánh giá, lịch làm việc và tóm tắt lịch.
  - **Không** trả email, SĐT, ngân hàng, giấy tờ KYC.
- **Lịch 2 tuần tới:** `GET /api/caregivers/{id}/free-time?from=&to=`. Chỉ trả khoảng giờ còn trống, không lộ thông tin đơn hay gia đình nào.
- Từ hồ sơ bấm **"Đặt lịch"** → `/parent/booking`. Khách sẽ được yêu cầu đăng nhập ở bước này.

---

## D. Người giữ trẻ chuẩn bị

### D1. Hồ sơ và kỹ năng

**API kỹ năng:** `POST /api/caregiver/skills`, `PUT/DELETE /api/caregiver/skills/{id}`.

- **Thêm kỹ năng:**
  - Chọn kỹ năng từ danh mục đang hoạt động.
  - Khai báo mức độ (Cơ bản / Trung cấp / Nâng cao / Chuyên nghiệp), số năm kinh nghiệm, mô tả.
  - Trùng kỹ năng đã có → 409.
- **Sửa kỹ năng:** chỉ sửa được mức độ, số năm kinh nghiệm, mô tả.
- **Xóa kỹ năng:** bị chặn (409) nếu đang có giấy tờ KYC hoặc gói giá gắn với kỹ năng đó.
- Trang tổng quan `/caregiver` hiện checklist **"đủ điều kiện nhận việc"**: KYC đã xác minh, có gói giá, có lịch làm việc.

### D2. Bảng giá dịch vụ

**API:** `GET/POST /api/caregiver/services`, `PUT /api/caregiver/services/{id}`. Giao diện: `/caregiver/services`.

- **Mỗi gói gồm:**
  - tên gói;
  - loại dịch vụ: Chăm sóc / Gia sư / Kỹ năng / Kết hợp;
  - đơn vị tính: theo giờ / theo ngày / theo buổi;
  - đơn giá (> 0);
  - mô tả;
  - kỹ năng gắn kèm (tùy chọn, phải có trong hồ sơ).
- Không xóa gói, chỉ **bật/tắt**.
- Đổi giá **không ảnh hưởng đơn đã tạo**, vì đơn lưu bản sao (snapshot) giá tại thời điểm đặt.

### D3. Lịch làm việc

**API:** `GET/PUT /api/caregiver/work-schedule`, `GET /api/caregiver/calendar`. Giao diện: `/caregiver/calendar`, tab Lịch làm việc.

1. **Khai báo:** mỗi thứ có 0..n khung giờ, bước 30 phút. Có mẫu nhanh (Sáng / Chiều / Tối / Cả ngày) và nút "Áp dụng cho các ngày khác".
2. **Gửi lên:** gửi **toàn bộ** lịch tuần. Server kiểm tra, **gộp** các khung chồng hoặc nối nhau, rồi thay lịch cũ trong 1 transaction.
3. **Cảnh báo:** nếu có đơn đã nhận trong tương lai nằm ngoài lịch mới → trả `warning` và danh sách đơn đó. Các đơn **vẫn giữ nguyên**.
4. **Thông tin kèm theo:**
   - tình trạng nhận việc: Đang nhận / Tạm ngưng (đến ngày);
   - ghi chú lịch;
   - đặt trước tối thiểu (giờ) và tối đa (tuần);
   - thời gian nghỉ giữa 2 ca (phút).
5. **Giờ còn trống thực tế** (dùng chung cho hồ sơ, bộ lọc, form đặt lịch và kiểm tra khi tạo đơn):

   ```
   còn trống(ngày D) = khung làm việc của thứ đó
                     − các ca đã nhận (nới thêm thời gian nghỉ giữa ca)
                     − lịch nghỉ
                     − khoảng trước mốc "đặt trước tối thiểu"
   ```

   Tạm ngưng nhận việc → không có giờ trống.
6. **Lịch thực tế** (`/calendar`): xem các ca đã nhận trên lịch.

### D4. Báo nghỉ

**API:** `GET/POST /api/caregiver/blocked-times`, `DELETE /api/caregiver/blocked-times/{id}`.

- **3 kiểu báo nghỉ:** cả ngày, theo giờ trong một ngày, nhiều ngày liền.
- **Trùng ca đã nhận** → 422 *"Khoảng nghỉ trùng với ca đã được xác nhận."*.
- **Trùng đơn PENDING** → vẫn cho tạo lịch nghỉ. Các đơn PENDING đó **tự chuyển REJECTED** (SYSTEM) và phụ huynh được thông báo.
- Không tạo được khoảng nghỉ đã qua.
- Hồ sơ công khai hiện chữ "Nghỉ", không hiện lý do.

### D5. Nộp KYC

**API:** `GET/POST /api/caregiver/kyc`. Giao diện: `/caregiver/kyc`.

```mermaid
stateDiagram-v2
    [*] --> NOT_SUBMITTED
    NOT_SUBMITTED --> PENDING: nộp hồ sơ
    PENDING --> VERIFIED: admin duyệt đủ giấy tờ
    PENDING --> REJECTED: admin từ chối 1 giấy tờ
    REJECTED --> PENDING: nộp lại toàn bộ
    VERIFIED --> REJECTED: admin hủy xác minh
```

1. **Hồ sơ cần nộp:**
   - Bắt buộc: CCCD mặt trước và mặt sau (jpg/png, ≤ 5 MB mỗi file).
   - Tùy chọn: tối đa 5 bằng cấp hoặc chứng chỉ (jpg/png/pdf, ≤ 10 MB mỗi file), mỗi cái có thể gắn với 1 kỹ năng.
2. **Khi nào được nộp:** chỉ khi đang `NOT_SUBMITTED` hoặc `REJECTED`. Đang PENDING hoặc VERIFIED → 409.
3. **Nộp lại sau khi bị từ chối:** xóa **toàn bộ** giấy tờ cũ, kể cả giấy tờ đã duyệt, rồi lưu bộ mới.
4. **Lưu trữ:** file lưu vào disk private `kyc/{id}/{uuid}`. Lỗi giữa chừng thì xóa cả file lẫn bản ghi đã tạo.
5. **Duyệt:** admin duyệt từng giấy tờ (xem [N](#n-quản-trị-filament)).
6. **Khi chưa VERIFIED:**
   - Không xuất hiện trong tìm kiếm và không nhận được đơn mới.
   - Vẫn được chuẩn bị hồ sơ, kỹ năng, giá, lịch.
   - Nếu mất VERIFIED khi đang có đơn: các đơn đã có vẫn chạy tiếp.

---

## E. Đặt lịch

### E1. Đặt lịch một lần

**Giao diện:** `/parent/booking` (`BookingWizard`, nhiều bước).
**API:** `POST /api/bookings/quote` (xem trước chi phí) → `POST /api/bookings` (tạo đơn).

```mermaid
flowchart LR
    A[Chọn người giữ trẻ] --> B[Chọn bé]
    B --> C[Chọn gói dịch vụ]
    C --> D[Chọn ngày còn trống<br/>và giờ bắt đầu–kết thúc]
    D --> E[Một lần / Lặp hàng tuần]
    E --> F[Địa chỉ + ghi chú]
    F --> G[Chọn Cọc 30% / Trả toàn bộ<br/>xem chi phí + chính sách hủy]
    G --> H[Gửi yêu cầu → PENDING]
```

**Các bước kiểm tra phía server (theo thứ tự):**

| # | Kiểm tra | Lỗi |
|---|---|---|
| 1 | Kiểu dữ liệu hợp lệ | 422 |
| 2 | Kết thúc sau bắt đầu, cùng một ngày, bước 30 phút, tối thiểu 60 phút | 422 |
| 3 | Người giữ trẻ ACTIVE và VERIFIED | 404 |
| 4 | Người giữ trẻ đang nhận việc (không tạm ngưng) | 422 |
| 5 | Nằm trong khoảng đặt trước tối thiểu / tối đa | 422 |
| 6 | Có địa chỉ chăm sóc (trống thì lấy địa chỉ mặc định của phụ huynh) | 422 |
| 7 | Bé thuộc phụ huynh và chưa bị xóa | 404 |
| 8 | Gói giá thuộc người giữ trẻ và đang bán | 422 |
| 9 | Khoảng đặt **nằm trọn trong một khung làm việc** | 422 |
| 10 | Không trùng lịch nghỉ | 409 |
| 11 | Không trùng ca đã nhận (tính cả thời gian nghỉ giữa ca) | 409 |
| 12 | Phụ huynh chưa gửi yêu cầu trùng (cùng người, cùng bé, giao giờ) | 409 |
| 13 | Bé không có lịch khác giao giờ | 409 |

**Tính tiền** (server tính, frontend chỉ hiển thị):
- Số lượng tính tiền:
  - gói theo giờ: số phút / 60, làm tròn 2 chữ số;
  - gói theo ngày hoặc theo buổi: 1 đơn vị.
- `tong_tien` = số lượng × đơn giá.
- `tien_coc` = 30% `tong_tien`.
- Phí nền tảng 10% (snapshot vào đơn) và số tiền người giữ trẻ thực nhận được tính sẵn.

**Tạo đơn** (1 transaction, khóa `phu_huynh` rồi `nguoi_giu_tre`, chạy lại toàn bộ kiểm tra):
1. Tạo `don_dat_lich` trạng thái **PENDING**, tiền = `CHUA_THANH_TOAN`. Sao lưu tên gói, loại, đơn vị, đơn giá vào đơn.
2. Ghi lịch sử *"Phụ huynh tạo yêu cầu đặt lịch."*.
3. **Chưa tạo yêu cầu thanh toán.** Phụ huynh chỉ trả tiền sau khi người giữ trẻ chấp nhận, để không phải hoàn tiền nếu bị từ chối.
4. Thông báo `DON_MOI` cho người giữ trẻ.

### E2. Đặt lịch định kỳ hàng tuần

Dùng cho gia sư, lớp kỹ năng, trông trẻ cố định, VD *"Kèm Toán mỗi Thứ Ba 18:00–19:30 trong 8 tuần"*.

1. Phụ huynh chọn "Lặp lại hàng tuần" với **2–12 tuần**. Buổi k có ngày = ngày đầu + 7 × (k − 1).
2. `POST /api/bookings/quote` chạy kiểm tra cho **từng buổi**. Buổi không hợp lệ bị **bỏ qua**, trả về `skipped[]` kèm lý do để phụ huynh xem trước. Còn ít hơn 2 buổi hợp lệ → 422.
3. `POST /api/bookings` tạo trong 1 transaction:
   - `lich_dinh_ky` trạng thái `CHO_XAC_NHAN`;
   - N đơn PENDING, mỗi đơn có `so_thu_tu_buoi` và `dot_thanh_toan` = ⌈k/4⌉.
4. Người giữ trẻ chấp nhận hoặc từ chối **cả chuỗi** bằng 1 thao tác (xem E3).
5. Sau khi chấp nhận, các việc **hủy, bắt đầu ca, kết thúc ca, xác nhận, khiếu nại** thực hiện theo **từng buổi**. **Đánh giá** thực hiện một lần cho **cả chuỗi**.
6. **Trạng thái chuỗi:**
   - `HOAN_THANH`: mọi buổi đã kết thúc và có ≥ 1 buổi COMPLETED.
   - `DA_DUNG`: quá hạn thanh toán một đợt.
   - `DA_HUY`: phụ huynh hủy các buổi còn lại.

API chuỗi: `GET /api/recurring-bookings`, `GET /api/recurring-bookings/{id}`.

### E3. Người giữ trẻ phản hồi đơn

**Giao diện:** `/caregiver/bookings`.

**Đơn lẻ:** `PATCH /api/bookings/{id}/status`
- **Chấp nhận** (PENDING → ACCEPTED). Điều kiện:
  - đơn còn PENDING;
  - chưa hết hạn phản hồi;
  - chưa qua giờ bắt đầu;
  - không trùng ca đã nhận.

  Khi chấp nhận, trong cùng transaction:
  - Tạo **yêu cầu thanh toán**, hạn = `min(chấp nhận + 24 giờ, giờ bắt đầu − 2 giờ)`.
  - Mọi đơn PENDING khác của người giữ trẻ **giao giờ** với đơn này → REJECTED (SYSTEM), phụ huynh của các đơn đó nhận thông báo `YEU_CAU_TU_DONG_TU_CHOI`.
  - Ràng buộc `EXCLUDE` ở DB chặn lần cuối nếu vẫn trùng ca. Vi phạm → 409.
- **Từ chối** (PENDING → REJECTED): chọn lý do gợi sẵn hoặc tự nhập.

**Chuỗi định kỳ:** `PATCH /api/recurring-bookings/{id}/accept` hoặc `/reject`
- **Chấp nhận:**
  - Kiểm tra lại từng buổi. Buổi không còn hợp lệ → REJECTED (*"Trùng lịch tại thời điểm chấp nhận."*).
  - Các buổi còn lại → ACCEPTED. Chuỗi → `DANG_HIEU_LUC`.
  - Tạo yêu cầu thanh toán **đợt 1**.
- **Từ chối:** mọi buổi → REJECTED, chuỗi → `DA_TU_CHOI`.

**Không phản hồi:** PENDING quá `min(tạo + 24 giờ, giờ bắt đầu − 2 giờ)` → hệ thống tự hủy (CANCELLED, *"Người giữ trẻ chưa phản hồi kịp."*).

**Hồ sơ gia đình của ca:** `GET /api/bookings/{id}/family-profile`, chỉ người giữ trẻ của đơn xem được. Gồm:
- thông tin phụ huynh và SĐT khẩn cấp;
- địa chỉ chăm sóc và link Google Maps;
- thông tin **bé của đơn**: tuổi, giới tính, dị ứng, nhóm máu, lưu ý y tế, tính cách, sở thích;
- ngày và giờ ca.

---

## F. Thanh toán và tạm giữ tiền

Nguyên tắc: tiền của phụ huynh **luôn vào tài khoản trung gian của nền tảng**, được **tạm giữ (escrow)** theo từng đơn, và chỉ chuyển cho người giữ trẻ khi ca hoàn thành và hết thời gian khiếu nại.

### F1. Thanh toán đơn

**API:** `POST /api/bookings/{id}/pay`. Giao diện: khối `PaymentBox` trong `/parent/bookings`.

| Phương thức | Khoản 1 | Khoản 2 | Đơn được giữ chỗ (CONFIRMED) khi |
|---|---|---|---|
| Đặt cọc `COC` | Cọc 30%, nội dung `COC <mã đơn>` | Phần còn lại, nội dung `CL <mã đơn>`, hạn = giờ bắt đầu − 2 giờ | Cọc vào escrow |
| Trả toàn bộ `TOAN_BO` | 100%, nội dung `TT <mã đơn>` | — | Đủ 100% vào escrow |

**Hai nguồn tiền:**
1. **Chuyển khoản**: quét ảnh QR tĩnh của tài khoản trung gian, nhập đúng số tiền và nội dung.
2. **Số dư ví CareNest**: tick "Dùng số dư ví".
   - Ví đủ tiền → thanh toán ngay.
   - Ví thiếu → trừ hết ví, chuyển khoản phần còn thiếu.

**Nhắc thanh toán:** khi tạo yêu cầu, khi còn 6 giờ và khi còn 1 giờ đến hạn.

### F2. Ghi nhận tiền vào

**Hai cách ghi nhận:**
- **Vận hành thật:** SUPER_ADMIN hoặc FINANCE đối chiếu sao kê → Filament → Giao dịch → **"Xác nhận đã nhận tiền"** (nhập mã đối soát, số tiền thực nhận).
- **Kiểm thử:** webhook `POST /api/payments/webhook` với header `X-Webhook-Secret`. Mặc định tắt (khóa trống).

**Cả hai cách đều đi vào cùng hàm `PaymentService::nhanChuyenKhoan(noi_dung, so_tien, ma_doi_soat)`:**

```mermaid
flowchart TD
    A[Tiền vào + nội dung + mã đối soát] --> B{Mã đối soát đã có?}
    B -- Có --> X[Bỏ qua: chống xử lý trùng]
    B -- Chưa --> C{Tìm thấy khoản đang chờ<br/>theo nội dung?}
    C -- Không / đơn đã hủy --> W[Toàn bộ vào ví phụ huynh<br/>hoặc CHUA_XAC_DINH để FINANCE xử lý]
    C -- Có --> D{Số tiền ≥ khoản cần?}
    D -- Thiếu --> W2[Toàn bộ vào ví + báo còn thiếu<br/>→ phụ huynh bấm Thanh toán bằng ví]
    D -- Đủ/dư --> E[Áp vào đơn, phần dư vào ví]
    E --> F[Giao dịch SUCCEEDED, tăng so_tien_da_tra,<br/>cập nhật trạng thái tiền]
    F --> G{Đủ điều kiện?}
    G -- COC: đủ cọc / TOAN_BO: đủ 100% --> H[ACCEPTED → CONFIRMED<br/>thông báo cả hai bên]
    G -- COC: đủ cọc --> I[Tạo yêu cầu thanh toán phần còn lại CL]
```

### F3. Thanh toán theo đợt của lịch định kỳ

1. Lịch định kỳ luôn **trả toàn bộ theo đợt 4 buổi**. Số tiền đợt = tổng tiền các buổi chưa hủy trong đợt. Nội dung chuyển khoản: `DK<mã chuỗi> D<số đợt>`.
2. Hạn đợt 1 = `min(chấp nhận + 24 giờ, buổi đầu − 2 giờ)`. Hạn đợt k ≥ 2 = **48 giờ** trước buổi đầu của đợt.
3. Yêu cầu thanh toán đợt k được tạo tự động khi còn **7 ngày** đến buổi đầu của đợt (`bookings:series-next-payment`).
4. Khi nhận đủ tiền đợt, tiền được **chia về từng buổi**. Mỗi buổi có escrow riêng và giải ngân, hủy, khiếu nại độc lập.
5. Quá hạn đợt k → buổi của đợt k và mọi buổi sau → CANCELLED, không mất phí. Chuỗi → `DA_DUNG`. Tiền đã trả một phần được hoàn về ví.

API: `POST /api/recurring-bookings/{id}/pay`.

### F4. Vòng đời tiền (escrow)

```mermaid
stateDiagram-v2
    [*] --> CHUA_THANH_TOAN
    CHUA_THANH_TOAN --> DA_COC: đủ cọc (COC)
    DA_COC --> DA_THANH_TOAN_DU: trả phần còn lại
    CHUA_THANH_TOAN --> DA_THANH_TOAN_DU: trả toàn bộ
    DA_THANH_TOAN_DU --> CHO_GIAI_NGAN: kết thúc ca
    CHO_GIAI_NGAN --> DA_GIAI_NGAN: xác nhận / hết 24 giờ
    CHO_GIAI_NGAN --> TRANH_CHAP: khiếu nại
    TRANH_CHAP --> DA_GIAI_NGAN: admin: giải ngân toàn bộ
    TRANH_CHAP --> GIAI_NGAN_MOT_PHAN: admin: giải ngân một phần
    TRANH_CHAP --> DA_HOAN_TIEN: admin: hoàn toàn bộ
    CHUA_THANH_TOAN --> DA_XU_LY_HUY: hủy
    DA_COC --> DA_XU_LY_HUY: hủy (chia phí hủy + hoàn tiền)
    DA_THANH_TOAN_DU --> DA_XU_LY_HUY: hủy
```

**Bất biến được kiểm tra mỗi đêm** (`payments:reconcile`):
- Với đơn đã kết thúc tiền: tổng tiền vào = giải ngân + bồi thường hủy + phí nền tảng + hoàn tiền.
- Với mỗi ví: số dư = tổng các biến động, và không âm.

---

## G. Thực hiện ca

### G1. Bắt đầu ca

**API:** `PATCH /api/bookings/{id}/start` (người giữ trẻ). Đơn chuyển CONFIRMED → **IN_PROGRESS**.

Điều kiện:
- Tiền phải **đủ 100%** (`DA_THANH_TOAN_DU`). Nếu chưa đủ, nút bị khóa và hiện *"Phụ huynh chưa hoàn tất thanh toán. Vui lòng chưa bắt đầu ca."*.
- Thời điểm bấm nằm trong khoảng từ 30 phút trước giờ bắt đầu đến giờ kết thúc.

Kết quả:
- Ghi `thoi_diem_bat_dau_thuc_te`.
- Tự tạo nhật ký `BAT_DAU_CA`.
- Thông báo `CA_BAT_DAU` cho phụ huynh.

### G2. Ghi và xem nhật ký ca

**Ghi nhật ký** (người giữ trẻ, `/caregiver/daily-log`): `POST /api/daily-logs`
- Chỉ cho đơn của mình, ở trạng thái ACCEPTED, CONFIRMED hoặc IN_PROGRESS.
- **Loại nhật ký:** Bắt đầu ca · Bữa ăn · Học tập · Sức khỏe · Cập nhật · Khác · Kết thúc ca.
- Nội dung bắt buộc (≤ 5000 ký tự). Đính kèm tối đa **4 ảnh** (≤ 5 MB), lưu disk private.
- Mỗi nhật ký mới tạo thông báo `NHAT_KY_MOI` cho phụ huynh.

**Xem nhật ký** (`/parent/daily-log`, `/caregiver/daily-log`): `GET /api/daily-logs?booking_id=`
- Hiển thị timeline tăng dần theo thời gian. Ảnh mở bằng signed URL 10 phút.
- Phụ huynh có nút **"Gọi người giữ trẻ"** khi ca đang diễn ra.
- Dữ liệu tự làm mới bằng polling.

### G3. Kết thúc ca

**API:** `PATCH /api/bookings/{id}/finish`. Đơn chuyển IN_PROGRESS → **WAITING_PARENT_CONFIRMATION**.

Kết quả:
- Ghi `thoi_diem_ket_thuc_thuc_te` và tự tạo nhật ký `KET_THUC_CA`.
- Tiền chuyển sang `CHO_GIAI_NGAN`.
- Bắt đầu **thời gian khiếu nại 24 giờ**.
- Thông báo `CA_KET_THUC` cho phụ huynh.

### G4. Xác nhận hoàn tất và giải ngân

```mermaid
flowchart LR
    W[WAITING_PARENT_CONFIRMATION] -->|Phụ huynh bấm Xác nhận hoàn tất| C[COMPLETED]
    W -->|Hết 24 giờ, bookings:auto-complete| C
    W -->|Phụ huynh Báo cáo sự cố| D[DISPUTED]
    C --> R[Giải ngân]
```

- Phụ huynh: `PATCH /api/bookings/{id}/confirm-completion`.
- **Giải ngân** (`EscrowService::release`, 1 transaction, chỉ làm một lần cho mỗi đơn):
  - `phi_nen_tang` = `tong_tien` × tỉ lệ phí đã snapshot (mặc định 10%).
  - Người giữ trẻ nhận `tong_tien − phi_nen_tang` vào **ví** (`THU_NHAP_CA_LAM`), rút được ngay.
  - Ghi giao dịch `GIAI_NGAN` và `PHI_NEN_TANG`. Tiền chuyển sang `DA_GIAI_NGAN`.
  - Thông báo `DA_GIAI_NGAN`, ghi rõ thù lao, phí và số thực nhận.
- **Chuỗi định kỳ:** khi buổi cuối kết thúc, hệ thống đóng chuỗi (`HOAN_THANH` hoặc `DA_DUNG`).

---

## H. Hủy lịch và hoàn tiền

### H1. Phụ huynh hủy

**API:** `GET /api/bookings/{id}/cancel-preview` (xem trước) → `PATCH /api/bookings/{id}/cancel`.

Phụ huynh được hủy khi đơn đang PENDING, ACCEPTED hoặc CONFIRMED. Từ IN_PROGRESS trở đi không hủy được (409); khi đó dùng "Báo cáo sự cố".

**Biểu phí hủy** (tính trên tổng tiền ca, không vượt số tiền đã trả):

| Bậc | Thời điểm hủy | Phí hủy | Phụ huynh nhận lại |
|---|---|---|---|
| A | Đơn chưa được nhận (PENDING) | 0 | 100% đã trả |
| B | Còn ≥ 24 giờ | 0 | 100% |
| C | Còn 4 – 24 giờ | **15%** | phần còn lại |
| D | Còn < 4 giờ, hoặc quá hạn trả phần còn lại, hoặc phụ huynh vắng mặt | **30%** | phần còn lại |

- **Chia phí hủy:** người giữ trẻ nhận phí hủy trừ đi phí nền tảng (`BOI_THUONG_HUY`). Nền tảng giữ phần phí nền tảng.
- **Nơi nhận tiền hoàn:**
  - Mặc định theo cài đặt (`PATCH /api/wallet/refund-preference`); có thể chọn lại ngay khi hủy.
  - **Ví:** tiền vào ngay, tự động.
  - **Ngân hàng:** tạo lệnh `HOAN_TIEN` chờ FINANCE chuyển khoản.
- **Hộp xác nhận** luôn hiện câu giải thích cụ thể. VD: *"Bạn hủy trước giờ bắt đầu 6 giờ. Phí hủy 54.000 đ (15%)… Bạn được hoàn 306.000 đ vào ví CareNest."*
- Giao dịch đang chờ thanh toán của đơn → CANCELLED, để không đối soát nhầm.

### H2. Người giữ trẻ hủy

**API:** `PATCH /api/bookings/{id}/caregiver-cancel`. Áp dụng cho đơn ACCEPTED hoặc CONFIRMED.

- Bắt buộc nhập lý do.
- Phụ huynh được hoàn **100%**.
- Hủy khi còn dưới 24 giờ → ghi dấu vi phạm `[VI_PHAM_HUY_DUOI_24H]` vào lịch sử trạng thái. Admin theo dõi qua widget "người giữ trẻ hay hủy sát giờ".

### H3. Hệ thống và admin hủy

| Trường hợp | Tác nhân | Tiền |
|---|---|---|
| PENDING hết hạn phản hồi | SYSTEM | Chưa có tiền |
| ACCEPTED quá hạn cọc hoặc toàn bộ | SYSTEM | Không phí; tiền đã trả một phần qua ví được hoàn hết |
| CONFIRMED (cọc) quá hạn trả phần còn lại | SYSTEM | Áp dụng như phụ huynh hủy sát giờ (bậc D) |
| Quá hạn đợt của chuỗi | SYSTEM | Hủy đợt đó và mọi buổi sau, không phí |
| Admin hủy (SUPER_ADMIN/ADMIN, bắt buộc lý do) | ADMIN | Hoàn 100% |

### H4. Hủy lịch định kỳ

- **Hủy từng buổi:** như H1, tính theo tiền của buổi đó.
- **"Hủy các buổi còn lại":**
  - Xem trước bằng `GET /api/recurring-bookings/{id}/cancel-preview`, hiện tổng phí và tổng tiền hoàn.
  - Thực hiện bằng `PATCH /api/recurring-bookings/{id}/cancel`: áp biểu phí cho từng buổi chưa diễn ra. Chuỗi → `DA_HUY`.

---

## I. Vắng mặt và khiếu nại

### I1. Báo vắng mặt

**API:** `POST /api/bookings/{id}/report-no-show`. Chỉ dùng được khi đã qua giờ bắt đầu **≥ 30 phút**.

| Người báo | Điều kiện | Kết quả |
|---|---|---|
| Phụ huynh: *"Người giữ trẻ không đến"* | Đơn CONFIRMED | CANCELLED, **hoàn 100%**, ghi vi phạm `[VI_PHAM_KHONG_DEN]`, tạo khiếu nại `KHONG_DEN` |
| Người giữ trẻ: *"Phụ huynh không có mặt"* | Đơn CONFIRMED hoặc IN_PROGRESS, **bắt buộc ≥ 1 ảnh check-in** | CANCELLED, phí **bậc D (30%)**, tạo khiếu nại `PHU_HUYNH_VANG_MAT` |

Tiền được xử lý ngay. Khiếu nại sinh ra chỉ lưu minh chứng để admin xem xét rồi **đóng** kèm lý do.

### I2. Mở khiếu nại

**API:** `POST /api/bookings/{id}/disputes`.

| Người mở | Khi nào | Loại khiếu nại |
|---|---|---|
| Phụ huynh | Đơn WAITING_PARENT_CONFIRMATION, trong 24 giờ sau khi kết thúc ca | Không đến, Đến trễ, Chất lượng, An toàn, Thanh toán, Khác |
| Phụ huynh | **Trong ca** (IN_PROGRESS) | Chỉ **An toàn**: khẩn cấp, admin nhận thông báo "🚨 KHẨN" ngay |
| Người giữ trẻ | Đơn IN_PROGRESS hoặc WAITING_PARENT_CONFIRMATION | Thanh toán, Phụ huynh vắng mặt |

Yêu cầu:
- Mô tả ≥ 20 ký tự.
- Tối đa 4 ảnh minh chứng, **tính chung cho cả hai bên**.
- Mỗi đơn chỉ có 1 khiếu nại chưa giải quyết.

Kết quả: đơn → **DISPUTED**, tiền → **TRANH_CHAP** (đóng băng, không tự giải ngân). Thông báo bên kia và admin.

### I3. Phản hồi và xử lý khiếu nại

1. **Bên kia phản hồi:** `POST /api/disputes/{id}/response`, **một lần**, trong 24 giờ. Có thể kèm ảnh.
2. **Xem khiếu nại:** `GET /api/disputes/{id}`.
3. **Admin xử lý** (SUPER_ADMIN/ADMIN/MODERATOR) trên Filament:
   - **Nhận xử lý:** chuyển từ MO sang DANG_XU_LY.
   - Xem nhật ký ca, ảnh, tin nhắn liên quan.
   - **Ra quyết định** (bắt buộc ghi lý do; mục tiêu xử lý trong 72 giờ):

| Quyết định | Tiền | Đơn |
|---|---|---|
| Giải ngân toàn bộ | Như G4 | COMPLETED |
| Giải ngân một phần (hoàn X cho phụ huynh) | Hoàn X; phần còn lại giải ngân (trừ phí nền tảng) | COMPLETED |
| Hoàn toàn bộ | 100% về phụ huynh | CANCELLED |

4. Thông báo `KHIEU_NAI_DA_XU_LY` cho cả hai bên.

---

## J. Ví và rút tiền

**API:** `GET /api/wallet`, `GET /api/wallet/transactions`, `PATCH /api/wallet/bank-account`, `POST /api/wallet/withdraw`. Giao diện: `/parent/wallet`, `/caregiver/earnings`.

**Ví:**
- Mỗi tài khoản có 1 ví: `so_du_vi` cộng với sổ `bien_dong_vi` ghi mọi lần cộng/trừ. Số dư không bao giờ âm.
- **Phụ huynh** nhận vào ví: tiền hoàn, tiền chuyển dư hoặc thiếu. Số dư dùng để thanh toán đơn sau.
- **Người giữ trẻ** nhận vào ví: thu nhập ca (đã trừ phí) và bồi thường hủy.
- Trang thu nhập của người giữ trẻ hiện:
  - số dư khả dụng;
  - tiền đang tạm giữ;
  - tiền chờ rút;
  - thu nhập theo tháng (gộp, phí, thực nhận);
  - lịch sử biến động.

**Rút tiền:**

```mermaid
flowchart LR
    A[Khai tài khoản ngân hàng<br/>số TK được mã hóa] --> B[Nhập số tiền rút]
    B --> C{≥ 10.000 đ<br/>và ≤ số dư?}
    C -- Không --> E[422]
    C -- Có --> D[Trừ ví RUT_TIEN<br/>tạo giao dịch PENDING → 202]
    D --> F{FINANCE xử lý}
    F -- Đã chuyển khoản --> G[SUCCEEDED + mã đối soát<br/>thông báo RUT_TIEN_THANH_CONG]
    F -- Thất bại --> H[FAILED + lý do<br/>cộng lại ví HOAN_RUT_TIEN]
```

Chưa khai đủ tên ngân hàng, chủ tài khoản, số tài khoản → 422. API chỉ trả số tài khoản đã che (`•••• 6789`).

---

## K. Đánh giá

**API:** `GET /api/contracts` → `POST /api/bookings/{id}/review` hoặc `POST /api/recurring-bookings/{id}/review`. Xem đánh giá của mình: `GET /api/reviews/mine`.

1. **Hợp đồng được đánh giá** là một trong hai:
   - 1 đơn lẻ COMPLETED;
   - cả 1 chuỗi định kỳ đã kết thúc, có ≥ 1 buổi COMPLETED. Không đánh giá riêng từng buổi (409 `DANH_GIA_THEO_CHUOI`).
2. **Ai đánh giá:** chỉ phụ huynh đánh giá người giữ trẻ.
3. **Giới hạn:**
   - Mỗi hợp đồng 1 lần (ràng buộc UNIQUE ở DB); không sửa, không xóa.
   - Hạn **14 ngày** từ khi hợp đồng kết thúc. Quá hạn → 409 `HET_HAN_DANH_GIA`.
4. **Nội dung:** 3 tiêu chí 1–5 sao (An toàn & chu đáo, Chuyên môn, Thái độ & đúng giờ). Điểm tổng = trung bình làm tròn. Nhận xét ≤ 2000 ký tự.
5. **Sau khi gửi:**
   - Cập nhật ngay điểm trung bình và số lượt đánh giá của người giữ trẻ, trong cùng transaction.
   - Thông báo `DANH_GIA_MOI`.
   - `ratings:recalculate` đồng bộ lại mỗi giờ.
6. **Quản trị:** admin có thể ẩn đánh giá. Đánh giá dưới 3 sao hiện trong mục "cần chú ý" trên dashboard.

---

## L. Trò chuyện

**API:** `GET/POST /api/conversations`, `GET/POST /api/conversations/{id}/messages`, `PATCH /api/conversations/{id}/read`. Giao diện: `/parent/chat`, `/caregiver/chat`.

1. **Mở hội thoại:**
   - Mỗi cặp phụ huynh – người giữ trẻ có tối đa 1 hội thoại.
   - Chỉ mở được khi hai bên **đã có ít nhất 1 đơn với nhau**. Đơn đầu tiên được gắn làm ngữ cảnh.
2. **Đọc và gửi:**
   - Chỉ 2 thành viên đọc và gửi được.
   - Tin nhắn dạng chữ (≤ 2000 ký tự) hoặc ảnh (≤ 5 MB, disk private, xem bằng signed URL).
   - Giới hạn gửi **60 tin/phút**.
3. **Đã đọc:** khi mở hội thoại, đánh dấu đã đọc các tin của bên kia.
4. **Cập nhật:** bằng polling (5 giây khi đang mở hội thoại).
5. **Thông báo:** `TIN_NHAN_MOI` được gộp, tối đa 1 thông báo mỗi hội thoại trong 10 phút.

---

## M. Thông báo

**API:** `GET /api/notifications`, `PATCH /api/notifications/{id}/read`, `PATCH /api/notifications/read-all`. Giao diện: chuông `NotificationBell` trên thanh điều hướng (số chưa đọc, polling).

| Nhóm | Loại thông báo |
|---|---|
| Đơn | `DON_MOI`, `DON_DA_NHAN`, `DON_BI_TU_CHOI`, `DON_DA_HUY`, `YEU_CAU_TU_DONG_TU_CHOI`, `NHAC_LICH` (2 giờ trước ca) |
| Định kỳ | `DINH_KY_MOI`, `DINH_KY_DA_NHAN`, `DINH_KY_BI_TU_CHOI` |
| Tiền | `CAN_THANH_TOAN`, `NHAC_THANH_TOAN`, `DA_NHAN_TIEN`, `COC_DA_XAC_NHAN`, `DA_GIAI_NGAN`, `DA_HOAN_TIEN`, `RUT_TIEN_THANH_CONG`, `RUT_TIEN_THAT_BAI` |
| Ca làm | `CA_BAT_DAU`, `CA_KET_THUC`, `NHAT_KY_MOI` |
| Khiếu nại | `KHIEU_NAI_MOI`, `KHIEU_NAI_DA_XU_LY` |
| Tài khoản | `KYC_DA_DUYET`, `KYC_BI_TU_CHOI`, `TAI_KHOAN_BI_KHOA`, `DANH_GIA_MOI`, `TIN_NHAN_MOI` |

Trường `du_lieu` của thông báo chỉ chứa id liên quan (VD `{"booking_id": 12}`), không chứa dữ liệu nhạy cảm.

Admin nhận **thông báo Filament** (chuông trong panel) cho khiếu nại mới, khiếu nại khẩn và lệch đối soát. Các thông báo này đi qua queue, nên cần chạy `php artisan queue:work`.

---

## N. Quản trị (Filament)

Đăng nhập `/admin` bằng tài khoản bảng `users`. Điều kiện vào panel: `is_active = true` và có một trong 4 vai trò.

| Luồng | Ai | Các bước chính |
|---|---|---|
| **Duyệt KYC** | SUPER_ADMIN, ADMIN, MODERATOR | Mở giấy tờ (signed URL 60 giây) → **Duyệt** hoặc **Từ chối** (bắt buộc lý do) từng giấy tờ, có khóa dòng; giấy tờ đã xử lý → báo lỗi. Sau mỗi thao tác tính lại trạng thái người giữ trẻ: có giấy bị từ chối → REJECTED; mọi giấy đã duyệt và đủ 2 mặt CCCD → VERIFIED; còn lại → PENDING. Thông báo cho người giữ trẻ |
| **Hủy xác minh** | SUPER_ADMIN, ADMIN | VERIFIED → REJECTED, bắt buộc lý do. Người giữ trẻ phải nộp lại toàn bộ |
| **Khóa / mở tài khoản** | SUPER_ADMIN, ADMIN | Đổi sang SUSPENDED hoặc INACTIVE, bắt buộc lý do khóa → thu hồi mọi token, thông báo `TAI_KHOAN_BI_KHOA`. Request kế tiếp của người dùng bị 401 → về trang đăng nhập |
| **Xác nhận tiền vào** | SUPER_ADMIN, FINANCE | Đối chiếu sao kê → "Xác nhận đã nhận tiền" → chạy luồng F2 |
| **Hoàn tiền về ngân hàng** | FINANCE | Chuyển khoản cho phụ huynh → xác nhận lệnh `HOAN_TIEN` |
| **Xử lý rút tiền** | FINANCE | "Đã chuyển khoản" hoặc "Thất bại" (luồng J) |
| **Điều chỉnh ví** | SUPER_ADMIN, FINANCE | Cộng hoặc trừ ví (`DIEU_CHINH_ADMIN`), bắt buộc ghi chú |
| **Xử lý khiếu nại** | SUPER_ADMIN, ADMIN, MODERATOR | Luồng I3 |
| **Hủy đơn** | SUPER_ADMIN, ADMIN | ACCEPTED hoặc CONFIRMED → CANCELLED, hoàn 100% |
| **Ẩn đánh giá** | Theo quyền trong `QuyenAdmin` | Ẩn hoặc hiện đánh giá vi phạm |
| **Cài đặt phí nền tảng** | SUPER_ADMIN | Đổi tỉ lệ 10–15%, có lưu lịch sử. Chỉ áp dụng cho **đơn tạo sau** |
| **Danh mục** | Theo quyền | Kỹ năng, tỉnh/thành, phường/xã: thêm, sửa, bật/tắt |
| **Đối soát** | SUPER_ADMIN, FINANCE | Xem kết quả `payments:reconcile` mỗi đêm; lệch → chuông Filament |
| **Dashboard** | Tất cả admin | Số liệu tổng, biểu đồ đơn, đơn cần chú ý, đơn sắp tự hủy, người giữ trẻ hay hủy sát giờ, tình trạng đối soát |

---

## O. Tác vụ nền tự động

Chạy bằng `php artisan schedule:work`. Mỗi đơn được xử lý trong transaction riêng, khóa dòng rồi kiểm tra lại, nên chạy chồng vẫn an toàn.

| Lệnh | Chu kỳ | Luồng liên quan |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | E3 (hết hạn phản hồi), H3 (quá hạn thanh toán), F3 (quá hạn đợt) |
| `bookings:auto-complete` | 15 phút | G4: hết 24 giờ → COMPLETED + giải ngân |
| `bookings:series-next-payment` | 1 giờ | F3: tạo yêu cầu đợt kế tiếp khi còn 7 ngày |
| `payments:remind` | 15 phút | F1: nhắc khi còn 6 giờ / 1 giờ |
| `bookings:remind-upcoming` | 15 phút | `NHAC_LICH` cho hai bên 2 giờ trước ca |
| `ratings:recalculate` | 1 giờ | K: đồng bộ điểm đánh giá |
| `payments:reconcile` | 01:00 hằng ngày | F4: kiểm tra bất biến tiền, lưu `ket_qua_doi_soat`, báo lệch |
| `sanctum:prune-expired --hours=24` | 01:30 hằng ngày | B2: dọn token hết hạn |

Ngoài ra `php artisan queue:work` chạy các job trong hàng đợi: gửi email (B1, B4) và thông báo Filament (I, N).

---

## P. Máy trạng thái tổng hợp

### P1. Trạng thái đơn đặt lịch

```mermaid
stateDiagram-v2
    [*] --> PENDING: phụ huynh tạo
    PENDING --> ACCEPTED: người giữ trẻ chấp nhận
    PENDING --> REJECTED: từ chối / SYSTEM (trùng giờ, báo nghỉ)
    PENDING --> CANCELLED: phụ huynh hủy / hết hạn phản hồi
    ACCEPTED --> CONFIRMED: cọc hoặc toàn bộ vào escrow
    ACCEPTED --> CANCELLED: hủy / quá hạn thanh toán / admin
    CONFIRMED --> IN_PROGRESS: bắt đầu ca (đủ 100%)
    CONFIRMED --> CANCELLED: hủy / quá hạn phần còn lại / vắng mặt / admin
    IN_PROGRESS --> WAITING_PARENT_CONFIRMATION: kết thúc ca
    IN_PROGRESS --> CANCELLED: phụ huynh vắng mặt
    IN_PROGRESS --> DISPUTED: khiếu nại an toàn trong ca
    WAITING_PARENT_CONFIRMATION --> COMPLETED: xác nhận / hết 24 giờ
    WAITING_PARENT_CONFIRMATION --> DISPUTED: báo cáo sự cố
    DISPUTED --> COMPLETED: admin giải ngân toàn bộ / một phần
    DISPUTED --> CANCELLED: admin hoàn toàn bộ
    COMPLETED --> [*]
    REJECTED --> [*]
    CANCELLED --> [*]
```

Mọi chuyển trạng thái không có trong sơ đồ → **409**.

### P2. Trạng thái chuỗi định kỳ

```mermaid
stateDiagram-v2
    [*] --> CHO_XAC_NHAN: phụ huynh tạo
    CHO_XAC_NHAN --> DANG_HIEU_LUC: người giữ trẻ chấp nhận
    CHO_XAC_NHAN --> DA_TU_CHOI: từ chối / không còn buổi hợp lệ
    DANG_HIEU_LUC --> HOAN_THANH: mọi buổi kết thúc, ≥ 1 COMPLETED
    DANG_HIEU_LUC --> DA_DUNG: quá hạn thanh toán đợt
    DANG_HIEU_LUC --> DA_HUY: phụ huynh hủy các buổi còn lại
```

### P3. Trạng thái KYC

Xem sơ đồ ở [D5](#d5-nộp-kyc).

### P4. Trạng thái tiền (escrow)

Xem sơ đồ ở [F4](#f4-vòng-đời-tiền-escrow).
