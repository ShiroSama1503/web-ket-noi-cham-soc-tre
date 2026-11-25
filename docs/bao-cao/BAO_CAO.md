# BÁO CÁO ĐỒ ÁN

## CareNest — Website kết nối Phụ huynh với Người giữ trẻ & Gia sư

| | |
|---|---|
| Trường / Khoa | *(điền)* |
| Học phần | *(điền)* |
| Giảng viên hướng dẫn | *(điền)* |
| Nhóm thực hiện | Thành viên 1 *(điền họ tên)* — Trưởng nhóm, Backend & Database · Nguyễn Lại Trung Cần — Frontend Phụ huynh · Dương Hồng Phúc — Frontend Người giữ trẻ · Hoàng Việt Trung — Filament Admin & QA |
| Thời gian | *(điền)* |

---

## MỤC LỤC

- [Lời mở đầu](#lời-mở-đầu)
- [Chương 1. Tổng quan đề tài](#chương-1-tổng-quan-đề-tài)
- [Chương 2. Cơ sở lý thuyết và công nghệ](#chương-2-cơ-sở-lý-thuyết-và-công-nghệ)
- [Chương 3. Phân tích yêu cầu](#chương-3-phân-tích-yêu-cầu)
- [Chương 4. Thiết kế hệ thống](#chương-4-thiết-kế-hệ-thống)
- [Chương 5. Cài đặt và kết quả](#chương-5-cài-đặt-và-kết-quả)
- [Chương 6. Kiểm thử](#chương-6-kiểm-thử)
- [Chương 7. Kết luận và hướng phát triển](#chương-7-kết-luận-và-hướng-phát-triển)
- [Phụ lục](#phụ-lục)

---

## Lời mở đầu

Nhu cầu tìm người trông trẻ, gia sư hay người dạy kỹ năng cho con ngày càng lớn ở các gia đình đô thị, nhưng việc tìm kiếm hiện nay chủ yếu dựa vào người quen, hội nhóm mạng xã hội hoặc trung tâm môi giới. Phụ huynh khó kiểm chứng lý lịch người nhận việc, khó biết người đó rảnh vào giờ nào, và thường phải chuyển tiền trực tiếp mà không có gì bảo đảm. Ngược lại, người giữ trẻ cũng gặp rủi ro bị hủy lịch sát giờ hoặc không được thanh toán.

Nhóm xây dựng **CareNest** để giải quyết các vấn đề đó: một nền tảng web nơi người giữ trẻ được **xác minh danh tính (KYC)**, công khai **thời gian có thể làm việc**, và mọi khoản tiền đi qua cơ chế **giữ tiền trung gian (escrow)** — nền tảng chỉ chuyển tiền cho người giữ trẻ sau khi ca hoàn thành, kèm chính sách hủy minh bạch bảo vệ cả hai bên.

Báo cáo trình bày quá trình phân tích, thiết kế, cài đặt và kiểm thử hệ thống.

---

## Chương 1. Tổng quan đề tài

### 1.1. Lý do chọn đề tài

- Thiếu kênh tin cậy để phụ huynh tìm người chăm sóc trẻ 0–12 tuổi đã được xác minh.
- Thông tin lịch rảnh của người giữ trẻ không được công khai, phụ huynh phải hỏi từng người.
- Giao dịch trực tiếp giữa hai bên không có bảo đảm: phụ huynh sợ mất tiền, người giữ trẻ sợ bị hủy hoặc không được trả.
- Phụ huynh không theo dõi được con trong ca làm việc.

### 1.2. Mục tiêu

1. Xây dựng website cho **ba nhóm người dùng**: phụ huynh, người giữ trẻ / gia sư và quản trị viên.
2. Cho phép phụ huynh **tìm, lọc theo lịch cần, so sánh** và đặt lịch một lần hoặc lặp lại hàng tuần.
3. Xây dựng mô hình **thanh toán escrow**: đặt cọc 30% hoặc trả toàn bộ, biểu phí hủy 3 bậc, ví nội bộ, phí nền tảng 10%, khiếu nại.
4. Hỗ trợ vận hành ca làm: bắt đầu / kết thúc ca, nhật ký có ảnh, trò chuyện, thông báo, đánh giá.
5. Cung cấp trang quản trị để duyệt KYC, xử lý tiền, khiếu nại và đối soát tự động.

### 1.3. Phạm vi

| Trong phạm vi | Ngoài phạm vi (hướng phát triển) |
|---|---|
| Đăng ký, xác nhận email, đăng nhập, quên mật khẩu | Ứng dụng di động gốc |
| Hồ sơ phụ huynh, hồ sơ bé (dị ứng, y tế), hồ sơ người giữ trẻ, kỹ năng, bảng giá | Cổng thanh toán thật (đang chuyển khoản qua QR tĩnh, quản trị viên xác nhận thủ công) |
| KYC nộp và duyệt | Xác thực OTP số điện thoại, đăng nhập Google |
| Tìm kiếm, lọc theo lịch, so sánh tối đa 3 người | Chat thời gian thực bằng WebSocket |
| Đặt lịch một lần / định kỳ 2–12 tuần | Ca qua đêm |
| Escrow, ví, hủy & hoàn tiền, rút tiền, khiếu nại, đối soát | |
| Nhật ký ca, chat 1-1, thông báo, đánh giá | |
| Trang quản trị Filament với 4 vai trò | |

### 1.4. Đối tượng sử dụng

| Đối tượng | Mô tả |
|---|---|
| Phụ huynh | Người có con 0–12 tuổi cần người trông, kèm học hoặc dạy kỹ năng |
| Người giữ trẻ / gia sư | Bảo mẫu, gia sư, người dạy năng khiếu muốn nhận việc |
| Quản trị viên | Nhân viên vận hành nền tảng, chia 4 vai trò: Super Admin, Admin, Kiểm duyệt viên, Tài chính |

### 1.5. Phương pháp thực hiện

- Làm việc nhóm 4 người theo 6 giai đoạn một tuần: Nền tảng → Hồ sơ & tìm kiếm → Đặt lịch & tiền → Vận hành → Tích hợp & test → Đóng gói & demo.
- **Tài liệu là nguồn sự thật**: bộ đặc tả `docs/rebuild/` (kiến trúc, database, nghiệp vụ, API contract, UI, admin, kiểm thử, thanh toán) được viết trước; đổi schema / API phải cập nhật tài liệu trong cùng Pull Request.
- Quy trình Git: nhánh `feature/*`, Pull Request có review, CI tự chạy kiểm thử.

---

## Chương 2. Cơ sở lý thuyết và công nghệ

### 2.1. Công nghệ sử dụng

| Tầng | Công nghệ | Vai trò trong dự án |
|---|---|---|
| Frontend | **Next.js 16** (App Router), **React 19**, TypeScript strict, **Tailwind CSS 4**, lucide-react | Giao diện phụ huynh và người giữ trẻ, Server Components, proxy API |
| Backend | **Laravel 13**, PHP ≥ 8.3 | REST API, nghiệp vụ, tác vụ nền |
| Xác thực | **Laravel Sanctum** | Token Bearer cho người dùng ứng dụng |
| Quản trị | **Filament v5** (Livewire 4) | Trang `/admin`: bảng, form, dashboard, phân quyền |
| Cơ sở dữ liệu | **PostgreSQL 16**, extension `btree_gist` | Lưu dữ liệu, ràng buộc chống trùng ca |
| Email | SMTP qua Mailpit (local) | Xác nhận email, đặt lại mật khẩu |
| Hạ tầng | Docker Compose | Chạy PostgreSQL và Mailpit giống nhau trên máy mọi thành viên |
| Kiểm thử | PHPUnit/Pest, Vitest, Playwright | Unit, feature, E2E |
| CI | GitHub Actions | Kiểm tra định dạng code và chạy test trên mỗi push / PR |

### 2.2. Mô hình Client – Server và REST API

Trình duyệt chỉ giao tiếp với Next.js. Next.js chuyển tiếp request tới Laravel qua route `/api/backend/*`, gắn token lấy từ cookie httpOnly. Laravel trả JSON theo hợp đồng API thống nhất (`{ message, data, meta }` khi thành công, `{ message, code, errors }` khi lỗi) với các mã HTTP chuẩn: 401, 403, 404, 409, 422, 429.

### 2.3. Kiến trúc phân lớp trong Laravel

Mỗi request đi qua: **Middleware** (`auth:sanctum`, kiểm tra vai trò) → **FormRequest** (validate, thông báo tiếng Việt) → **Controller** (mỏng) → **Service** (nghiệp vụ, transaction) → **Policy** (quyền sở hữu) → **JsonResource** (định dạng response, ẩn cột nhạy cảm). Cách tách lớp này giúp Filament và API dùng chung một lớp Service, không viết lại logic.

### 2.4. Giữ tiền trung gian (escrow)

Escrow là cơ chế bên thứ ba giữ tiền của người mua cho đến khi người bán hoàn thành nghĩa vụ. Trong CareNest:

- Tiền của phụ huynh luôn chuyển vào tài khoản của nền tảng, không chuyển thẳng cho người giữ trẻ.
- Tiền chỉ **giải ngân** khi ca hoàn thành và hết 24 giờ khiếu nại (hoặc phụ huynh xác nhận sớm).
- Mọi biến động tiền được ghi sổ (sổ giao dịch, sổ ví) nên có thể **đối soát** bằng phép cộng.

### 2.5. Xử lý đồng thời trong cơ sở dữ liệu

- **Transaction và khóa dòng** (`SELECT … FOR UPDATE`): khi hai người cùng thao tác trên một đơn hoặc một ví, chỉ một người được xử lý tại một thời điểm; trạng thái được kiểm tra lại sau khi khóa.
- **Ràng buộc EXCLUDE của PostgreSQL** với `btree_gist` và kiểu `tstzrange`: cơ sở dữ liệu từ chối hai ca đã nhận của cùng một người giữ trẻ có khoảng thời gian giao nhau — lớp bảo vệ cuối cùng kể cả khi code có lỗi.
- **Idempotent**: một khoản tiền vào (cùng mã đối soát) không được ghi nhận hai lần; giải ngân gọi hai lần không cộng tiền hai lần.

---

## Chương 3. Phân tích yêu cầu

### 3.1. Tác nhân

| Tác nhân | Mô tả | Đăng nhập |
|---|---|---|
| Khách | Người chưa đăng nhập | — |
| Phụ huynh | Vai trò `PHU_HUYNH` | Next.js `/auth/login`, token Sanctum |
| Người giữ trẻ | Vai trò `NGUOI_GIU_TRE` | Next.js `/auth/login`, token Sanctum |
| Quản trị viên | 4 vai trò: `SUPER_ADMIN`, `ADMIN`, `MODERATOR`, `FINANCE` | Filament `/admin/login`, session |
| Hệ thống | Tác vụ nền theo lịch | — |

### 3.2. Sơ đồ ca sử dụng tổng quát

```mermaid
flowchart LR
    K([Khách])
    PH([Phụ huynh])
    GT([Người giữ trẻ])
    AD([Quản trị viên])
    HT([Hệ thống])

    subgraph CN[CareNest]
        UC1[Đăng ký / Đăng nhập]
        UC2[Tìm kiếm, lọc theo lịch, so sánh]
        UC3[Quản lý hồ sơ bé]
        UC4[Đặt lịch một lần / định kỳ]
        UC5[Thanh toán, hủy, ví]
        UC6[Theo dõi nhật ký ca]
        UC7[Xác nhận hoàn tất / Khiếu nại]
        UC8[Đánh giá]
        UC9[Trò chuyện, thông báo]
        UC10[Hồ sơ, kỹ năng, bảng giá]
        UC11[Nộp KYC]
        UC12[Khai báo thời gian làm việc, báo nghỉ]
        UC13[Nhận / từ chối yêu cầu]
        UC14[Bắt đầu, kết thúc ca, ghi nhật ký]
        UC15[Thu nhập, rút tiền]
        UC16[Duyệt KYC]
        UC17[Xử lý tiền, đối soát]
        UC18[Xử lý khiếu nại]
        UC19[Quản lý tài khoản, danh mục]
        UC20[Tự hủy đơn quá hạn, tự giải ngân, nhắc lịch]
    end

    K --> UC1 & UC2
    PH --> UC2 & UC3 & UC4 & UC5 & UC6 & UC7 & UC8 & UC9
    GT --> UC9 & UC10 & UC11 & UC12 & UC13 & UC14 & UC15
    AD --> UC16 & UC17 & UC18 & UC19
    HT --> UC20
```

### 3.3. Yêu cầu chức năng

#### Phụ huynh

| Mã | Chức năng | Mô tả |
|---|---|---|
| PH-01 | Hồ sơ bé | Thêm / sửa / xóa mềm hồ sơ bé: ngày sinh, giới tính, nhóm máu, dị ứng, tính cách, sở thích, lưu ý đặc biệt. Không xóa được bé đang có lịch |
| PH-02 | Tìm kiếm | Chỉ hiện người giữ trẻ đã xác minh; lọc khu vực, kỹ năng, giá, loại dịch vụ, điểm; phân trang 12 / trang |
| PH-03 | Lọc theo lịch cần | "Tôi cần người vào T3, T5 · Tối" hoặc giờ cụ thể; hiện độ phù hợp "Phù hợp 2/3 khung"; tùy chọn chỉ người còn trống 2 tuần tới |
| PH-04 | So sánh | Tối đa 3 người trên cùng trục giờ |
| PH-05 | Đặt lịch | Một lần hoặc lặp hàng tuần 2–12 tuần; giờ bước 30 phút, tối thiểu 1 giờ, nằm trong thời gian làm việc; chọn cọc 30% hoặc trả toàn bộ |
| PH-06 | Thanh toán | Sau khi người giữ trẻ chấp nhận; VietQR hoặc trừ ví |
| PH-07 | Hủy lịch | Xem trước phí hủy và số tiền hoàn trước khi xác nhận |
| PH-08 | Theo dõi ca | Dòng thời gian nhật ký có ảnh, nút gọi người giữ trẻ khi đang trong ca |
| PH-09 | Xác nhận / khiếu nại | Trong 24 giờ sau ca: xác nhận hoàn tất hoặc báo cáo sự cố |
| PH-10 | Đánh giá | Mỗi hợp đồng 1 lần, 3 tiêu chí sao, trong 14 ngày |
| PH-11 | Ví | Số dư, lịch sử, nơi nhận tiền hoàn, rút về ngân hàng |

#### Người giữ trẻ

| Mã | Chức năng | Mô tả |
|---|---|---|
| GT-01 | Hồ sơ & kỹ năng | Giới thiệu, kinh nghiệm, khu vực, kỹ năng theo 4 mức độ |
| GT-02 | KYC | CCCD 2 mặt (bắt buộc) + tối đa 5 bằng cấp / chứng chỉ |
| GT-03 | Bảng giá | Gói theo giờ / ngày / buổi, bật/tắt, không xóa |
| GT-04 | Thời gian làm việc | Khung giờ từng thứ bước 30 phút, tự gộp khung chồng nhau; tạm ngưng nhận việc; đặt trước tối thiểu / tối đa; nghỉ giữa 2 ca |
| GT-05 | Báo nghỉ | Cả ngày, theo giờ, nhiều ngày; yêu cầu chờ trùng giờ tự bị từ chối |
| GT-06 | Xử lý yêu cầu | Chấp nhận / từ chối đơn lẻ hoặc cả chuỗi bằng 1 thao tác |
| GT-07 | Ca làm | Bắt đầu ca (chỉ khi phụ huynh đã trả đủ), ghi nhật ký tối đa 4 ảnh, kết thúc ca |
| GT-08 | Báo vắng mặt | Báo phụ huynh vắng mặt sau 30 phút, kèm ảnh check-in |
| GT-09 | Thu nhập | Số dư khả dụng, đang tạm giữ, chờ rút; rút tối thiểu 10.000 đ |

#### Quản trị viên

| Mã | Chức năng | Vai trò được phép |
|---|---|---|
| AD-01 | Dashboard vận hành / tài chính | Vận hành: Super Admin, Admin, Kiểm duyệt; tài chính: Super Admin, Admin, Tài chính |
| AD-02 | Quản lý tài khoản quản trị | Super Admin, Admin |
| AD-03 | Khóa / mở khóa người dùng | Super Admin, Admin |
| AD-04 | Duyệt / từ chối KYC | Super Admin, Admin, Kiểm duyệt |
| AD-05 | Tra cứu đơn, hủy đơn hoàn 100% | Tra cứu: tất cả; hủy: Super Admin, Admin |
| AD-06 | Xác nhận tiền vào, duyệt rút tiền, hoàn tiền | Super Admin, Tài chính |
| AD-07 | Quyết định khiếu nại | Super Admin, Admin, Kiểm duyệt (Tài chính chỉ xem) |
| AD-08 | Cài đặt phí nền tảng, biểu phí hủy | Super Admin |
| AD-09 | Danh mục kỹ năng, địa giới, ẩn đánh giá | Super Admin, Admin (Kiểm duyệt: kỹ năng, đánh giá) |

### 3.4. Yêu cầu phi chức năng

| Nhóm | Yêu cầu |
|---|---|
| Bảo mật | Token trong cookie httpOnly; quyền kiểm tra ở server; truy cập dữ liệu người khác trả 404; file riêng tư chỉ mở qua URL ký có hạn (60 giây với KYC, 10 phút với ảnh nhật ký); số tài khoản ngân hàng mã hóa; không log mật khẩu, token, dữ liệu y tế |
| Quyền riêng tư của trẻ | Người giữ trẻ chỉ thấy dị ứng / y tế của đúng bé trong đơn, và chỉ sau khi đã nhận đơn |
| Chống lạm dụng | 120 request / phút; đăng nhập sai 5 lần / phút bị chặn; 60 tin nhắn / phút |
| Toàn vẹn | Transaction, khóa dòng, ràng buộc EXCLUDE; đối soát tiền tự động mỗi ngày |
| Thời gian | Giờ nghiệp vụ Việt Nam, cơ sở dữ liệu lưu UTC |
| Khả dụng | Chữ ≥ 16px, vùng bấm ≥ 48px, giao diện tiếng Việt hoàn toàn; không tràn ngang trên điện thoại 375px |
| Bảo trì | Tài liệu là nguồn sự thật; CI chạy test trên mỗi PR |

### 3.5. Đặc tả một số ca sử dụng chính

#### UC — Đặt lịch

| Mục | Nội dung |
|---|---|
| Tác nhân | Phụ huynh |
| Điều kiện trước | Đã đăng nhập, có ít nhất 1 hồ sơ bé; người giữ trẻ đã xác minh và đang nhận việc |
| Luồng chính | 1. Chọn người giữ trẻ → 2. Chọn bé, gói dịch vụ → 3. Chọn ngày (chỉ ngày còn trống bấm được) và giờ trong khoảng trống → 4. Chọn một lần hoặc lặp N tuần → 5. Xác nhận địa chỉ, ghi chú → 6. Chọn cọc 30% / trả toàn bộ, xem báo giá từ server → 7. Gửi yêu cầu |
| Kết quả | Đơn ở trạng thái **Chờ nhận** (`PENDING`); người giữ trẻ nhận thông báo. Chưa tạo khoản thanh toán |
| Ngoại lệ | Server kiểm tra 13 điều kiện: giờ hợp lệ, bước 30 phút, ≥ 60 phút, trong 1 ngày; người giữ trẻ đã xác minh, không tạm ngưng; thời gian đặt trước; có địa chỉ; bé và gói thuộc đúng chủ; nằm trong khung làm việc; không trùng lịch nghỉ, ca đã nhận, lịch khác của bé, yêu cầu trùng của chính phụ huynh. Với chuỗi, buổi không hợp lệ bị bỏ qua kèm lý do; còn dưới 2 buổi thì báo lỗi |

#### UC — Thanh toán

| Mục | Nội dung |
|---|---|
| Tác nhân | Phụ huynh, Tài chính / Super Admin, Hệ thống |
| Điều kiện trước | Người giữ trẻ đã chấp nhận đơn (`ACCEPTED`) |
| Luồng chính | 1. Phụ huynh mở khoản cần trả → 2. Chọn "Dùng số dư ví" (nếu có) → 3. Phần còn thiếu hiện mã VietQR tĩnh của tài khoản trung gian, kèm số tiền và nội dung `COC <mã đơn>` / `TT <mã đơn>` để phụ huynh tự nhập → 4. Quản trị viên đối chiếu sao kê, bấm "Xác nhận đã nhận tiền" → 5. Hệ thống ghi nhận, đơn chuyển **Đã giữ chỗ** (`CONFIRMED`) |
| Hạn | Khoản đầu: sớm hơn giữa (chấp nhận + 24 giờ) và (giờ bắt đầu − 2 giờ). Phần còn lại của đơn cọc: giờ bắt đầu − 2 giờ |
| Ngoại lệ | Chuyển thiếu → toàn bộ vào ví, báo số còn thiếu; chuyển dư → phần dư vào ví; nội dung không khớp → Tài chính xử lý tay; quá hạn → hệ thống tự hủy |

#### UC — Hủy lịch

| Mục | Nội dung |
|---|---|
| Tác nhân | Phụ huynh |
| Luồng chính | 1. Bấm Hủy → 2. Hệ thống trả bản xem trước: bậc phí, phí hủy, số tiền hoàn, nơi nhận → 3. Phụ huynh chọn nơi nhận (ví / ngân hàng), xác nhận |
| Quy tắc | Bậc A (chưa nhận) và B (còn ≥ 24 giờ): 0% · C (4–24 giờ): 15% tổng tiền · D (< 4 giờ, quá hạn phần còn lại, vắng mặt): 30%. Phí hủy chuyển cho người giữ trẻ sau khi trừ phí nền tảng |
| Ngoại lệ | Ca đã bắt đầu thì không tự hủy được, phải dùng "Báo cáo sự cố" |

#### UC — Duyệt KYC

| Mục | Nội dung |
|---|---|
| Tác nhân | Super Admin, Admin, Kiểm duyệt viên |
| Luồng chính | 1. Mở danh sách "Chờ duyệt" → 2. Màn hình chia đôi: ảnh giấy tờ bên trái, thông tin ứng viên bên phải → 3. Duyệt hoặc từ chối từng giấy tờ (từ chối bắt buộc lý do) |
| Kết quả | Có 1 giấy bị từ chối → hồ sơ **Bị từ chối**; mọi giấy được duyệt và đủ 2 mặt CCCD → **Đã xác minh**, người giữ trẻ xuất hiện trong tìm kiếm. Người giữ trẻ nhận thông báo |

#### UC — Khiếu nại

| Mục | Nội dung |
|---|---|
| Tác nhân | Phụ huynh, Người giữ trẻ, Quản trị viên |
| Luồng chính | 1. Phụ huynh báo cáo sự cố trong 24 giờ sau ca (mô tả ≥ 20 ký tự, tối đa 4 ảnh) → 2. Đơn chuyển **Đang khiếu nại**, tiền bị đóng băng → 3. Người giữ trẻ phản hồi 1 lần trong 24 giờ → 4. Admin xem nhật ký ca, ảnh, tin nhắn → 5. Quyết định |
| Quyết định | Giải ngân toàn bộ → Hoàn thành · Giải ngân một phần (hoàn X cho phụ huynh) → Hoàn thành · Hoàn toàn bộ → Đã hủy. Mục tiêu xử lý trong 72 giờ |

---

## Chương 4. Thiết kế hệ thống

### 4.1. Kiến trúc tổng thể

```mermaid
flowchart TB
    B[Trình duyệt<br/>Phụ huynh · Người giữ trẻ · Quản trị viên]
    subgraph FE[Next.js 16 :3000]
        P[proxy.ts — chặn route theo vai trò]
        S[/api/session — đặt cookie httpOnly/]
        X[/api/backend/* — gắn Bearer token/]
    end
    F[Filament Admin /admin<br/>session cookie, bảng users]
    subgraph BE[Laravel 13 :8000]
        API[auth:sanctum → app.role → FormRequest → Controller → Service → Policy → JsonResource]
    end
    DB[(PostgreSQL 16)]
    FS[(Lưu file<br/>public · private)]
    M[Mailpit SMTP]
    Q[Queue + Scheduler]

    B --> FE
    B --> F
    X -->|HTTP + Bearer| API
    F -->|dùng chung Service| API
    API --> DB & FS & M
    Q --> API
```

Nguyên tắc thiết kế:

1. Trình duyệt **không bao giờ** truy cập trực tiếp cơ sở dữ liệu hay file riêng tư.
2. Backend quyết định quyền, giá, mọi khoản tiền, trùng lịch và chuyển trạng thái; frontend chỉ hiển thị.
3. Người dùng ứng dụng và quản trị viên là hai hệ tài khoản, hai bảng, hai cơ chế đăng nhập.
4. Thao tác nhiều bước nằm trong transaction; đổi trạng thái thì khóa dòng.

### 4.2. Thiết kế cơ sở dữ liệu

Cơ sở dữ liệu gồm **28 bảng nghiệp vụ**, tạo bằng 31 migration. Quy ước: tên bảng / cột tiếng Việt không dấu dạng `snake_case`; thời gian `TIMESTAMPTZ` lưu UTC; tiền `NUMERIC(14,0)` (VND không phần lẻ); enum là `VARCHAR` + `CHECK`; dữ liệu nghiệp vụ không xóa cứng.

#### Sơ đồ quan hệ thực thể (rút gọn)

```mermaid
erDiagram
    NGUOI_DUNG ||--o| PHU_HUYNH : "là"
    NGUOI_DUNG ||--o| NGUOI_GIU_TRE : "là"
    NGUOI_DUNG ||--o{ BIEN_DONG_VI : "có sổ ví"
    NGUOI_DUNG ||--o{ THONG_BAO : "nhận"
    PHU_HUYNH ||--o{ TRE_NHO : "có"
    PHU_HUYNH ||--o{ DON_DAT_LICH : "đặt"
    NGUOI_GIU_TRE ||--o{ DON_DAT_LICH : "nhận"
    NGUOI_GIU_TRE ||--o{ KY_NANG_NGUOI_GIU_TRE : "có"
    DANH_MUC_KY_NANG ||--o{ KY_NANG_NGUOI_GIU_TRE : "thuộc"
    NGUOI_GIU_TRE ||--o{ BANG_CAP_XAC_THUC : "nộp KYC"
    NGUOI_GIU_TRE ||--o{ BANG_GIA_DICH_VU : "niêm yết"
    NGUOI_GIU_TRE ||--o{ LICH_LAM_VIEC : "khai báo"
    NGUOI_GIU_TRE ||--o{ LICH_NGHI_DOT_XUAT : "báo nghỉ"
    TRE_NHO ||--o{ DON_DAT_LICH : "được chăm sóc"
    LICH_DINH_KY ||--o{ DON_DAT_LICH : "gồm các buổi"
    DON_DAT_LICH ||--o{ LICH_SU_TRANG_THAI_DON : "ghi vết"
    DON_DAT_LICH ||--o{ NHAT_KY_CA_LAM : "có"
    NHAT_KY_CA_LAM ||--o{ NHAT_KY_TEP : "đính kèm"
    DON_DAT_LICH ||--o{ GIAO_DICH_THANH_TOAN : "phát sinh"
    DON_DAT_LICH ||--o{ KHIEU_NAI : "bị khiếu nại"
    DON_DAT_LICH ||--o{ DANH_GIA_PHAN_HOI : "được đánh giá"
    CUOC_TRO_CHUYEN ||--o{ TIN_NHAN : "chứa"
    TINH_THANH ||--o{ PHUONG_XA : "gồm"

    DON_DAT_LICH {
        bigint id PK
        varchar trang_thai
        timestamptz thoi_gian_bat_dau
        timestamptz thoi_gian_ket_thuc
        numeric tong_tien
        numeric tien_coc
        varchar phuong_thuc_thanh_toan
        varchar trang_thai_tam_giu
        numeric so_tien_da_tra
        numeric phi_nen_tang
    }
    NGUOI_GIU_TRE {
        bigint id PK
        varchar trang_thai_kyc
        varchar tinh_trang_nhan_viec
        numeric diem_danh_gia_tb
    }
    GIAO_DICH_THANH_TOAN {
        bigint id PK
        varchar loai_giao_dich
        varchar trang_thai
        numeric so_tien
        varchar ma_doi_soat_ngan_hang UK
    }
```

#### Danh sách bảng

| Nhóm | Bảng |
|---|---|
| Tài khoản | `users` (quản trị), `nguoi_dung` (ứng dụng) |
| Hồ sơ | `phu_huynh`, `nguoi_giu_tre`, `tre_nho` |
| Địa giới | `tinh_thanh`, `phuong_xa` |
| Kỹ năng, KYC, giá | `danh_muc_ky_nang`, `ky_nang_nguoi_giu_tre`, `bang_cap_xac_thuc`, `bang_gia_dich_vu` |
| Lịch | `lich_lam_viec`, `lich_nghi_dot_xuat`, `lich_dinh_ky` |
| Đơn | `don_dat_lich`, `lich_su_trang_thai_don` |
| Trong ca | `nhat_ky_ca_lam`, `nhat_ky_tep` |
| Tiền | `giao_dich_thanh_toan`, `bien_dong_vi`, `cai_dat_thanh_toan`, `lich_su_cai_dat_thanh_toan`, `ket_qua_doi_soat` |
| Sau ca | `khieu_nai`, `danh_gia_phan_hoi` |
| Giao tiếp | `cuoc_tro_chuyen`, `tin_nhan`, `thong_bao` |

#### Ràng buộc đáng chú ý

```sql
-- Một người giữ trẻ không thể có hai ca đã nhận giao nhau về thời gian
ALTER TABLE don_dat_lich
  ADD CONSTRAINT don_dat_lich_khong_trung_lich
  EXCLUDE USING GIST (
    nguoi_giu_tre_id WITH =,
    tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)') WITH &&
  )
  WHERE (trang_thai IN ('ACCEPTED','CONFIRMED','IN_PROGRESS','WAITING_PARENT_CONFIRMATION'));
```

- Khóa ngoại kép `(tre_nho_id, phu_huynh_id)` bảo đảm bé thuộc đúng phụ huynh; `(bang_gia_dich_vu_id, nguoi_giu_tre_id)` bảo đảm gói thuộc đúng người giữ trẻ.
- `0 ≤ so_tien_da_tra ≤ tong_tien`; số dư ví không âm.
- Đơn lưu **snapshot** tên gói, đơn giá, tỷ lệ cọc, tỷ lệ phí nền tảng lúc tạo — đổi giá hay đổi cài đặt sau này không ảnh hưởng đơn cũ.

### 4.3. Máy trạng thái đơn đặt lịch

```mermaid
stateDiagram-v2
    [*] --> PENDING: Phụ huynh gửi yêu cầu
    PENDING --> ACCEPTED: Người giữ trẻ chấp nhận
    PENDING --> REJECTED: Từ chối / trùng giờ / báo nghỉ
    PENDING --> CANCELLED: Hết hạn phản hồi / phụ huynh hủy
    ACCEPTED --> CONFIRMED: Đã cọc 30% hoặc trả đủ
    ACCEPTED --> CANCELLED: Quá hạn thanh toán / hủy
    CONFIRMED --> IN_PROGRESS: Bắt đầu ca (đã đủ 100%)
    CONFIRMED --> CANCELLED: Hủy theo biểu phí / vắng mặt
    IN_PROGRESS --> WAITING_PARENT_CONFIRMATION: Kết thúc ca
    IN_PROGRESS --> CANCELLED: Phụ huynh vắng mặt
    WAITING_PARENT_CONFIRMATION --> COMPLETED: Xác nhận / hết 24 giờ
    WAITING_PARENT_CONFIRMATION --> DISPUTED: Báo cáo sự cố
    DISPUTED --> COMPLETED: Admin giải ngân toàn bộ / một phần
    DISPUTED --> CANCELLED: Admin hoàn toàn bộ
    COMPLETED --> [*]
    REJECTED --> [*]
    CANCELLED --> [*]
```

| Mã | Nhãn phụ huynh thấy | Nhãn người giữ trẻ thấy |
|---|---|---|
| PENDING | Chờ người giữ trẻ xác nhận | Chờ xử lý |
| ACCEPTED | Đã nhận, chờ thanh toán | Đã chấp nhận — chờ phụ huynh thanh toán |
| CONFIRMED | Đã giữ chỗ | Đã giữ chỗ |
| IN_PROGRESS | Đang diễn ra | Đang trong ca |
| WAITING_PARENT_CONFIRMATION | Chờ bạn xác nhận hoàn tất | Chờ phụ huynh xác nhận |
| DISPUTED | Đang xử lý khiếu nại | Đang có khiếu nại |
| COMPLETED | Hoàn thành | Hoàn thành — đã nhận tiền |
| REJECTED | Bị từ chối | Đã từ chối |
| CANCELLED | Đã hủy | Đã hủy |

Mọi chuyển trạng thái không có trong sơ đồ bị từ chối với mã 409 và mọi chuyển hợp lệ được ghi vào `lich_su_trang_thai_don` kèm tác nhân (người dùng, hệ thống, admin).

### 4.4. Thiết kế nghiệp vụ tiền

#### Tính tiền

- Gói theo giờ: `số lượng = số phút / 60`; gói theo ngày / buổi: `số lượng = 1`.
- `Tổng tiền = số lượng × đơn giá`; `Tiền cọc = 30% × tổng tiền`.
- Khi giải ngân: `Phí nền tảng = 10% × tổng tiền`; người giữ trẻ nhận phần còn lại.

**Ví dụ:** ca 3 giờ × 120.000 đ = **360.000 đ** → cọc 108.000 đ → khi hoàn thành, phí nền tảng 36.000 đ, người giữ trẻ nhận **324.000 đ** vào ví.

#### Vòng đời tiền trong escrow

```mermaid
flowchart LR
    A[Chờ thanh toán] -->|cọc| B[Đã cọc]
    B -->|phần còn lại| C[Đã thanh toán đủ]
    A -->|trả toàn bộ| C
    C -->|kết thúc ca| D[CareNest đang giữ<br/>24 giờ khiếu nại]
    D -->|xác nhận / hết hạn| E[Đã chuyển cho người giữ trẻ]
    D -->|khiếu nại| F[Tạm giữ do khiếu nại]
    F -->|admin quyết định| G[Giải ngân / một phần / hoàn tiền]
    A & B & C -->|hủy trước ca| H[Đã xử lý hủy<br/>phí hủy + hoàn tiền]
```

#### Biểu phí hủy

| Bậc | Thời điểm phụ huynh hủy | Phí hủy (trên tổng tiền) |
|---|---|---|
| A | Đơn chưa được chấp nhận | 0% |
| B | Còn ≥ 24 giờ đến giờ bắt đầu | 0% |
| C | Còn 4–24 giờ | 15% |
| D | Còn < 4 giờ, quá hạn trả phần còn lại, hoặc vắng mặt | 30% |

Người giữ trẻ hủy, không đến, admin hủy hay sự cố hệ thống: phụ huynh được hoàn **100%**. Tiền hoàn mặc định vào ví CareNest ngay lập tức; nếu chọn ngân hàng, bộ phận Tài chính chuyển trong 1–3 ngày làm việc.

**Ví dụ:** đơn 360.000 đ đã trả đủ, hủy trước 6 giờ (bậc C): phí hủy 54.000 đ → người giữ trẻ nhận 48.600 đ, nền tảng 5.400 đ → phụ huynh được hoàn 306.000 đ.

#### Đối soát

Với mỗi đơn đã kết thúc tiền:

```
Tổng tiền vào (cọc + phần còn lại + toàn bộ) = Giải ngân + Bồi thường hủy + Phí nền tảng + Hoàn tiền
```

Với mỗi ví: số dư = tổng các dòng biến động ví. Lệnh `payments:reconcile` chạy 01:00 mỗi ngày, lưu kết quả và báo cho Super Admin / Tài chính nếu lệch.

### 4.5. Biểu đồ tuần tự: đặt lịch → thanh toán → giải ngân

```mermaid
sequenceDiagram
    actor PH as Phụ huynh
    participant FE as Next.js
    participant API as Laravel API
    participant DB as PostgreSQL
    actor GT as Người giữ trẻ
    actor AD as Tài chính / Super Admin

    PH->>FE: Chọn ca, gửi yêu cầu
    FE->>API: POST /bookings (Bearer)
    API->>DB: Khóa dòng, kiểm tra 13 điều kiện, tạo đơn PENDING
    API-->>GT: Thông báo "Bạn có yêu cầu đặt lịch mới"
    GT->>API: PATCH /bookings/{id}/status (chấp nhận)
    API->>DB: ACCEPTED, từ chối yêu cầu trùng giờ, tạo khoản cần trả
    API-->>PH: Thông báo cần thanh toán
    PH->>AD: Chuyển khoản qua QR, nội dung "COC 12" (đối chiếu sao kê)
    AD->>API: Trang quản trị: Xác nhận đã nhận tiền
    API->>DB: Ghi giao dịch, CONFIRMED
    GT->>API: Bắt đầu ca → ghi nhật ký → kết thúc ca
    API->>DB: IN_PROGRESS → WAITING_PARENT_CONFIRMATION
    PH->>API: PATCH /bookings/{id}/confirm-completion
    API->>DB: COMPLETED, giải ngân vào ví người giữ trẻ (trừ 10%)
```

### 4.6. Thiết kế API

Base URL `/api`, dữ liệu JSON. Các nhóm endpoint chính:

| Nhóm | Endpoint tiêu biểu | Quyền |
|---|---|---|
| Hệ thống | `GET /health`, `/skills/categories`, `/locations/provinces`, `/locations/wards` | Công khai |
| Tìm kiếm | `GET /caregivers`, `/caregivers/{id}`, `/caregivers/{id}/free-time`, `/caregivers/compare` | Công khai |
| Xác thực | `POST /auth/register`, `/auth/login`, `/auth/logout`, `/auth/forgot-password`, `/auth/reset-password` | Công khai / đã đăng nhập |
| Hồ sơ bé | `GET/POST /children`, `PUT/DELETE /children/{id}` | Phụ huynh |
| Đặt lịch | `POST /bookings/quote`, `POST /bookings`, `POST /bookings/{id}/pay`, `PATCH /bookings/{id}/cancel`, `PATCH /bookings/{id}/confirm-completion` | Phụ huynh |
| Xử lý ca | `PATCH /bookings/{id}/status`, `/start`, `/finish`, `/caregiver-cancel`; `GET /bookings/{id}/family-profile` | Người giữ trẻ |
| Lịch định kỳ | `GET /recurring-bookings`, `PATCH /recurring-bookings/{id}/accept`, `/reject`, `/cancel`, `POST .../pay` | Theo vai trò |
| Khiếu nại | `POST /bookings/{id}/disputes`, `/report-no-show`, `POST /disputes/{id}/response` | Cả hai |
| Ví | `GET /wallet`, `/wallet/transactions`, `POST /wallet/withdraw`, `PATCH /wallet/bank-account` | Cả hai |
| Webhook (chỉ dùng kiểm thử, mặc định tắt) | `POST /payments/webhook` | Header bí mật |
| Đánh giá | `GET /contracts`, `POST /bookings/{id}/review`, `POST /recurring-bookings/{id}/review` | Phụ huynh |
| Vận hành | `/daily-logs`, `/conversations`, `/notifications`, `/caregiver/earnings` | Theo vai trò |
| Người giữ trẻ | `/caregiver/skills`, `/services`, `/work-schedule`, `/calendar`, `/blocked-times`, `/kyc` | Người giữ trẻ |
| File riêng tư | `GET /files/private/{path}` | URL ký có hạn |

Chi tiết request / response: [`docs/rebuild/04_API_CONTRACT.md`](../rebuild/04_API_CONTRACT.md).

### 4.7. Tác vụ nền

| Lệnh | Chu kỳ | Việc làm |
|---|---|---|
| `bookings:expire-unpaid` | 5 phút | Hủy đơn quá hạn phản hồi / quá hạn thanh toán |
| `bookings:auto-complete` | 15 phút | Hết 24 giờ khiếu nại → hoàn thành và giải ngân |
| `payments:remind` | 15 phút | Nhắc thanh toán khi còn 6 giờ và 1 giờ |
| `bookings:remind-upcoming` | 15 phút | Nhắc hai bên 2 giờ trước ca |
| `bookings:series-next-payment` | 1 giờ | Tạo khoản thanh toán đợt kế tiếp của lịch định kỳ |
| `ratings:recalculate` | 1 giờ | Đồng bộ điểm đánh giá trung bình |
| `payments:reconcile` | 01:00 hằng ngày | Đối soát bất biến tiền |

### 4.8. Thiết kế giao diện

Ngôn ngữ thiết kế: **ấm áp, rõ ràng, thân thiện với phụ huynh lớn tuổi**.

| Thành phần | Quy định |
|---|---|
| Màu chính | Xanh ngọc `#0D9488` (nút chính, logo) |
| Màu phụ | Cam `#EA580C` (tiền, đặt cọc, nút "Gửi yêu cầu đặt lịch") |
| Màu cảnh báo | Đỏ `#DC2626` cho hủy và **cảnh báo dị ứng**; vàng cho lưu ý y tế |
| Font | Be Vietnam Pro, chữ thân 16px |
| Kích thước | Vùng bấm tối thiểu 48px; nút và ô nhập bo góc `rounded-xl` |
| Hành động nhạy cảm | Luôn có hộp thoại xác nhận tiếng Việt (không dùng `window.confirm`) |
| Điện thoại | Thanh điều hướng chuyển xuống đáy màn hình; thẻ 1 cột |

Trang quản trị dùng Filament với màu chủ đạo Teal, font Be Vietnam Pro, giao diện tiếng Việt.

---

## Chương 5. Cài đặt và kết quả

### 5.1. Cấu trúc mã nguồn

```
web-ket-noi-cham-soc-tre/
├── docker-compose.yml          # PostgreSQL 16 + Mailpit
├── docs/rebuild/               # Bộ đặc tả (nguồn sự thật)
├── docs/bao-cao/               # Báo cáo, ảnh màn hình
├── backend/                    # Laravel 13
│   ├── app/Enums/              # 31 enum: trạng thái đơn, KYC, loại giao dịch…
│   ├── app/Models/             # 28 model Eloquent
│   ├── app/Services/           # 33 service nghiệp vụ
│   ├── app/Http/Controllers/Api, Requests/, Resources/
│   ├── app/Policies/Admin/     # Phân quyền quản trị
│   ├── app/Filament/           # 14 Resource + 6 Widget
│   ├── app/Console/Commands/   # 7 tác vụ nền
│   ├── database/migrations/    # 31 migration
│   └── tests/                  # Unit + Feature
└── frontend/                   # Next.js 16
    ├── app/(site)/, auth/, parent/, caregiver/
    ├── app/api/session, api/backend/[...path]
    ├── components/, lib/
    ├── tests/unit/             # Vitest
    └── e2e/                    # Playwright
```

### 5.2. Trang công khai

| Màn hình | Mô tả |
|---|---|
| ![Trang chủ](anh/01-trang-chu.jpg) | **Trang chủ** — giới thiệu, 3 cam kết an toàn; "Hồ sơ nổi bật" và "Danh mục kỹ năng" lấy dữ liệu thật từ API |
| ![Đăng nhập](anh/02-dang-nhap.jpg) | **Đăng nhập** — báo đúng từng lỗi: sai mật khẩu, chưa xác nhận email (có nút gửi lại), tài khoản bị khóa, mất mạng |
| ![Đăng ký](anh/03-dang-ky.jpg) | **Đăng ký 2 bước** — thông tin cá nhân và chọn vai trò bằng thẻ lớn → tạo mật khẩu → xác nhận email |
| ![Tìm kiếm](anh/04-tim-kiem.jpg) | **Tìm kiếm** — lọc theo khu vực, kỹ năng, giá, loại dịch vụ, điểm; khối "Tôi cần người vào…" cho nhãn "✓ Phù hợp toàn bộ lịch bạn cần" |
| ![Hồ sơ người giữ trẻ](anh/05-ho-so-nguoi-giu-tre.jpg) | **Hồ sơ người giữ trẻ** — kỹ năng, bảng giá, thời gian làm việc dạng thanh theo thứ, tab "Lịch 2 tuần tới" bấm giờ trống để đặt ngay |
| ![So sánh](anh/06-so-sanh.jpg) | **So sánh lịch** — tối đa 3 người trên cùng trục giờ |
| ![Chính sách hủy](anh/07-chinh-sach-huy.jpg) | **Chính sách hủy** — bảng 3 bậc phí, giải thích cơ chế giữ tiền |

### 5.3. Phân hệ Phụ huynh

| Màn hình | Mô tả |
|---|---|
| ![Đặt lịch](anh/08-ph-dat-lich.jpg) | **Đặt lịch 3 bước** — chọn bé (hiện dị ứng), gói, lịch tháng chỉ cho chọn ngày còn trống, lặp lại 2–12 tuần (buổi bị loại gạch ngang kèm lý do), cọc 30% / trả toàn bộ, báo giá tính từ server |
| ![Đơn đặt lịch](anh/09-ph-don-dat-lich.jpg) | **Đơn đặt lịch** — tiến trình tiền 5 bước; thanh toán trừ ví trước, phần còn lại hiện mã VietQR; hủy có xem trước phí; xác nhận hoàn tất / báo sự cố |
| ![Hồ sơ bé](anh/10-ph-ho-so-be.jpg) | **Hồ sơ của bé** — khối đỏ cảnh báo dị ứng, khối vàng lưu ý y tế |
| ![Nhật ký](anh/11-ph-nhat-ky.jpg) | **Nhật ký của con** — dòng thời gian ảnh và ghi chú theo giờ, tự cập nhật 20 giây/lần |
| ![Đánh giá](anh/12-ph-danh-gia.jpg) | **Lịch sử hợp đồng & đánh giá** — mỗi hợp đồng đánh giá 1 lần, 3 tiêu chí sao |
| ![Ví](anh/13-ph-vi.jpg) | **Ví CareNest** — số dư, nơi nhận tiền hoàn, tài khoản ngân hàng (che số), rút tiền |
| ![Tin nhắn](anh/14-ph-tin-nhan.jpg) | **Tin nhắn** — trò chuyện theo đơn, gửi ảnh, trạng thái "Đã xem" |

### 5.4. Phân hệ Người giữ trẻ

| Màn hình | Mô tả |
|---|---|
| ![Tổng quan](anh/15-gt-tong-quan.jpg) | **Tổng quan** — trạng thái KYC, checklist hồ sơ, yêu cầu chờ, ca sắp tới, thu nhập tháng |
| ![Hồ sơ](anh/16-gt-ho-so.jpg) | **Hồ sơ** — thông tin, kỹ năng, xem trước thời gian làm việc như phụ huynh thấy |
| ![Thời gian làm việc](anh/17-gt-thoi-gian-lam-viec.jpg) | **Thời gian làm việc** — khung giờ từng thứ, thêm nhanh Sáng / Chiều / Tối / Cả ngày, tự gộp khung chồng nhau, tạm ngưng nhận việc |
| ![Lịch thực tế](anh/18-gt-lich-thuc-te.jpg) | **Lịch thực tế** — tuần T2–CN: giờ làm việc, ca đã nhận, yêu cầu chờ, ngày nghỉ |
| ![Yêu cầu](anh/19-gt-yeu-cau.jpg) | **Yêu cầu đặt lịch** — chấp nhận, từ chối kèm lý do, bắt đầu ca (khóa khi phụ huynh chưa trả đủ), kết thúc, báo vắng mặt; hiện thực nhận sau phí 10% |
| ![Hồ sơ gia đình](anh/20-gt-ho-so-gia-dinh.jpg) | **Hồ sơ gia đình & bé** — dị ứng, lưu ý y tế, địa chỉ + Google Maps, nút gọi phụ huynh; chỉ hiện sau khi nhận ca |
| ![Nhật ký ca](anh/21-gt-nhat-ky-ca.jpg) | **Nhật ký ca làm** — tối ưu điện thoại, chụp tối đa 4 ảnh (nén trước khi gửi), 7 loại hoạt động |
| ![Thu nhập](anh/22-gt-thu-nhap.jpg) | **Thu nhập & ví** — số dư khả dụng / đang tạm giữ / chờ rút, biểu đồ 8 tuần, rút tiền |
| ![Bảng giá](anh/23-gt-bang-gia.jpg) | **Bảng giá dịch vụ** — thêm / sửa gói, gắn kỹ năng, bật / tắt |
| ![KYC](anh/24-gt-kyc.jpg) | **Xác thực hồ sơ** — CCCD 2 mặt (kiểm tra định dạng, dung lượng ngay trên trình duyệt), bằng cấp, trạng thái từng giấy tờ |

### 5.5. Giao diện điện thoại (375px)

| Màn hình | Mô tả |
|---|---|
| ![Mobile yêu cầu](anh/25-mobile-yeu-cau.jpg) | Thanh điều hướng chuyển xuống đáy (5 mục chính + "Thêm") |
| ![Mobile tìm kiếm](anh/26-mobile-tim-kiem.jpg) | Bộ lọc thu gọn, thẻ 1 cột |

### 5.6. Trang quản trị (Filament `/admin`)

| Chức năng | Mô tả |
|---|---|
| Dashboard | Thẻ số liệu vận hành (người dùng, KYC chờ duyệt, đơn trong tháng) và tài chính (GMV, tiền đang tạm giữ, doanh thu phí, phí hủy, số dư ví, lệnh chờ xử lý); biểu đồ số đơn theo ngày; bảng "Ca cần chú ý", "Đơn sắp tự hủy", "Người giữ trẻ hủy sát giờ nhiều"; kết quả đối soát gần nhất |
| Tài khoản quản trị | Tạo / sửa tài khoản 4 vai trò; Admin không sửa được Super Admin; không ai tự hạ quyền |
| Người dùng ứng dụng | Tab Phụ huynh / Người giữ trẻ; xem chi tiết; khóa / mở khóa kèm lý do; gửi thông báo hệ thống |
| Kiểm duyệt KYC | Màn hình chia đôi: ảnh giấy tờ (URL ký 60 giây) và thông tin ứng viên; duyệt / từ chối từng giấy, "Phê duyệt tất cả", "Hủy xác minh" |
| Đơn & lịch định kỳ | Tra cứu, timeline lịch sử trạng thái, khối tiền của đơn, "Hủy đơn & hoàn 100%" |
| Giao dịch | Xác nhận đã nhận tiền, gán tiền chưa xác định, duyệt rút tiền, xác nhận hoàn tiền về ngân hàng |
| Ví | Tra cứu số dư, lịch sử; điều chỉnh số dư bắt buộc ghi chú |
| Khiếu nại | Màn hình chia đôi: minh chứng, nhật ký ca, tin nhắn; quyết định giải ngân toàn bộ / một phần / hoàn toàn bộ |
| Cài đặt thanh toán | Tỷ lệ cọc, phí nền tảng, biểu phí hủy, thời gian khiếu nại; lưu lịch sử thay đổi |
| Đối soát | Lịch sử các lần chạy, chi tiết điểm lệch |
| Danh mục | Kỹ năng, tỉnh/thành, phường/xã; ẩn đánh giá vi phạm |

*(Chèn ảnh chụp màn hình trang quản trị nếu cần — thư mục `anh/` hiện chưa có ảnh admin.)*

---

## Chương 6. Kiểm thử

### 6.1. Chiến lược

| Mức | Công cụ | Phạm vi |
|---|---|---|
| Unit | PHPUnit / Pest | Các service: tính giờ Việt Nam, chuẩn hóa số điện thoại, tính tiền, địa chỉ, phân quyền admin |
| Feature (API) | PHPUnit / Pest trên PostgreSQL thật | Xác thực, phân quyền, truy cập chéo, đặt lịch, máy trạng thái, thanh toán, hủy, khiếu nại, KYC, lịch, đối soát, Filament Resource |
| Unit frontend | Vitest | Định dạng tiền / ngày / tuổi, tính tiền hiển thị, lời gọi API |
| E2E | Playwright | Luồng phụ huynh, người giữ trẻ, lịch định kỳ, hủy lịch, giao diện 375px |
| Thủ công | Kịch bản tích hợp | 13 kịch bản trước mỗi buổi demo |

Test backend chạy trên cơ sở dữ liệu PostgreSQL riêng `carenest_test`, **không dùng SQLite**, vì hệ thống dựa vào `btree_gist`, `EXCLUDE`, `tstzrange`, `ILIKE`. Các test liên quan thời gian cố định "bây giờ" bằng `Carbon::setTestNow()`.

### 6.2. Kết quả kiểm thử tự động

Chạy ngày 18/11/2026 trên nhánh `rebuild`:

| Bộ test | Số file | Kết quả |
|---|---|---|
| Backend (`php artisan test`) | 38 file (5 Unit, 33 Feature) | **233 test đạt, 1.478 assertion**, 41 giây |
| Frontend unit (`npx vitest run`) | 4 file | **32 test đạt** |
| E2E Playwright | 7 spec: `parent`, `caregiver`, `caregiver-smoke`, `recurring`, `cancel`, `responsive`, `screenshots` | Chạy với dữ liệu seed sạch (xem Phụ lục) |

Một số nhóm test backend tiêu biểu:

| File test | Nội dung kiểm tra |
|---|---|
| `Auth/DangKyTest`, `DangNhapTest`, `MatKhauTest` | Đăng ký, đăng nhập, sai mật khẩu 401, chưa xác nhận email 403, khóa tài khoản, đặt lại mật khẩu thu hồi token |
| `PhuHuynh/TreNhoTest` | Truy cập bé của phụ huynh khác trả 404; xóa mềm, chặn khi đang có đơn |
| `DatLich/TaoDonTest` | Từng điều kiện khi tạo đơn, đơn định kỳ bỏ qua buổi không hợp lệ |
| `DatLich/XuLyDonTest` | Chấp nhận / từ chối, tự từ chối yêu cầu trùng giờ, chuyển trạng thái sai trả 409 |
| `DatLich/ThanhToanTest` | Webhook đúng / sai secret, gửi trùng, chuyển thiếu / dư vào ví, trả bằng ví |
| `DatLich/KhieuNaiTest` | Mở khiếu nại, báo vắng mặt, admin giải ngân một phần ra đúng số |
| `DatLich/DanhGiaTest` | Đánh giá theo hợp đồng, 1 lần, hạn 14 ngày |
| `NguoiGiuTre/WorkScheduleServiceTest` | Gộp khung giờ, tóm tắt lịch, giờ còn trống quanh nửa đêm |
| `Kyc/*` | Nộp, nộp lại, duyệt, từ chối, URL ký hết hạn |
| `DoiSoatTest` | Đối soát khớp sau các kịch bản tiền; báo lệch |
| `RateLimitTest` | Mỗi người dùng một bộ đếm dù cùng IP proxy |
| `*ResourceTest` | Quyền của từng vai trò admin trên từng Resource Filament |

### 6.3. Kịch bản kiểm thử tích hợp (thủ công)

| # | Kịch bản | Kết quả mong đợi |
|---|---|---|
| 1 | Đăng nhập & phân quyền | Mỗi vai trò vào đúng khu vực; phụ huynh gõ URL `/caregiver/*` bị chuyển hướng |
| 2 | Tìm kiếm | Lọc đúng; người chưa xác minh không xuất hiện |
| 3 | Hồ sơ trẻ | Phụ huynh A không đọc / sửa được bé của phụ huynh B |
| 4 | Đặt lịch | Đơn xuất hiện ở người giữ trẻ và admin; có thông báo |
| 5 | Xử lý đơn | Chấp nhận / từ chối; lịch sử trạng thái đầy đủ |
| 6 | Tiền & ca làm | Cọc 30% → không bắt đầu được ca → trả phần còn lại → bắt đầu ca → nhật ký có ảnh → kết thúc → xác nhận → ví người giữ trẻ +thực nhận → rút tiền → đánh giá; đối soát khớp |
| 7 | Thời gian làm việc | Khai "T2–T6 sáng" → lọc "T3 · Tối" không phù hợp, "T3 · Sáng" phù hợp; báo nghỉ làm yêu cầu chờ bị từ chối |
| 7b | Định kỳ | Đặt 8 tuần (1 tuần nghỉ → 7 buổi) → chấp nhận cả lịch → trả đợt 1 → hủy 1 buổi trước 24 giờ hoàn 100%, trước 10 giờ mất 15% |
| 8 | Nhật ký ca | Người ngoài ca không xem / thêm được |
| 9 | KYC | Link file KYC không mở được khi hết hạn hoặc chưa đăng nhập admin |
| 10 | Quản trị | Kiểm duyệt viên duyệt KYC được nhưng không thấy giao dịch; Tài chính ngược lại |
| 11 | Hết hạn thanh toán | Quá hạn khoản đầu → hủy không phí; quá hạn phần còn lại → mất cọc, người giữ trẻ được bồi thường |
| 11b | Khiếu nại | Báo sự cố → tiền không tự giải ngân → admin giải ngân một phần → hai ví đúng số |
| 11c | Không đến | Người giữ trẻ không đến → hoàn 100%; phụ huynh vắng mặt → bồi thường bậc D |
| 12 | Ví & rút tiền | Rút thất bại → ví được cộng lại; rút lại thành công |
| 13 | Lỗi hệ thống | Tắt backend → hiện "Không kết nối được máy chủ…", không hiện danh sách rỗng |

---

## Chương 7. Kết luận và hướng phát triển

### 7.1. Kết quả đạt được

- Hoàn thành website với **3 phân hệ**: phụ huynh (11 trang), người giữ trẻ (12 trang), quản trị (14 Resource, 6 Widget), cùng 6 trang công khai và xác thực.
- Xây dựng **mô hình lịch làm việc là thông tin hồ sơ**: phụ huynh lọc theo lịch mình cần, thấy độ phù hợp, so sánh tối đa 3 người, xem "Lịch 2 tuần tới".
- Hiện thực đầy đủ **cơ chế escrow**: cọc 30% / trả toàn bộ, biểu phí hủy 3 bậc, ví nội bộ, phí nền tảng 10%, rút tiền, khiếu nại, đối soát tự động hằng ngày.
- Đặt lịch **định kỳ hàng tuần** với thanh toán theo đợt 4 buổi.
- Bảo vệ dữ liệu ở nhiều lớp: phân quyền server, URL ký có hạn, mã hóa số tài khoản, ràng buộc chống trùng ca ở cấp cơ sở dữ liệu.
- **233 test backend và 32 test frontend** đều đạt; CI tự chạy trên mỗi push / PR.

### 7.2. Hạn chế

- Chưa tích hợp cổng thanh toán thật: QR tĩnh không tự điền số tiền, nội dung; tiền vào do quản trị viên xác nhận thủ công.
- Chat và thông báo dùng **polling** (5–30 giây), chưa phải thời gian thực.
- Chưa hỗ trợ ca qua đêm; chưa có ứng dụng di động gốc.
- Chưa có xác thực số điện thoại bằng OTP.

### 7.3. Hướng phát triển

1. Tích hợp cổng thanh toán thật (VNPay, MoMo hoặc API ngân hàng) thay cho xác nhận thủ công.
2. Chuyển chat và thông báo sang WebSocket (Laravel Reverb).
3. Hỗ trợ ca qua đêm và gợi ý người giữ trẻ theo khoảng cách địa lý.
4. Đăng nhập Google, xác thực OTP số điện thoại.
5. Ứng dụng di động cho người giữ trẻ (chụp ảnh nhật ký, check-in định vị).

---

## Phụ lục

### A. Hướng dẫn cài đặt

```bash
# 1. Hạ tầng: PostgreSQL :5432, Mailpit :8025
docker compose up -d

# 2. Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

# 3. Tiến trình nền (2 terminal riêng, trong backend/)
php artisan queue:work
php artisan schedule:work

# 4. Frontend (Node.js ≥ 22.12)
cd frontend
npm install
cp .env.example .env.local
npm run dev        # http://localhost:3000
```

Kiểm tra: `http://127.0.0.1:8000/api/health` trả `{"status":"ok","database":"connected"}`.

### B. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Phụ huynh | `parent1@demo.local`, `parent2@demo.local` | `Demo@123456` |
| Người giữ trẻ đã xác minh | `caregiver1@demo.local` (bảo mẫu), `caregiver2@demo.local` (gia sư) | `Demo@123456` |
| Người giữ trẻ chờ duyệt / chưa nộp KYC | `caregiver3@demo.local`, `caregiver4@demo.local` | `Demo@123456` |
| Quản trị (`/admin`) | `superadmin@`, `admin@`, `moderator@`, `finance@carenest.local` | `Password@12345` |

### C. Chạy kiểm thử

```bash
cd backend
./vendor/bin/pint --test
php artisan test

cd frontend
npm run lint && npm run typecheck && npm test && npm run build
npm run test:e2e   # cần backend seed sạch
```

### D. Tài liệu tham khảo

1. Bộ đặc tả dự án: [`docs/rebuild/`](../rebuild/README.md) — kiến trúc, database, nghiệp vụ, API, UI, admin, phân công, kiểm thử, thanh toán.
2. Laravel Documentation — https://laravel.com/docs
3. Laravel Sanctum — https://laravel.com/docs/sanctum
4. Filament Documentation — https://filamentphp.com/docs
5. Next.js Documentation — https://nextjs.org/docs
6. PostgreSQL Documentation: Exclusion Constraints, `btree_gist`, Range Types — https://www.postgresql.org/docs/16/
7. Tailwind CSS Documentation — https://tailwindcss.com/docs
8. Playwright Documentation — https://playwright.dev
9. VietQR — chuẩn mã QR chuyển khoản liên ngân hàng Việt Nam — https://vietqr.io
