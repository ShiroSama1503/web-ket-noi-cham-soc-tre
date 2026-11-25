# Kịch Bản & Cấu Trúc Slide Báo Cáo Dự Án CareNest (Thiết Kế Cho Canva)

> **Mục đích:** Dùng để tạo bộ slide thuyết trình bài tập lớn / báo cáo tiến độ môn học trên Canva.  
> **Chủ đề thiết kế (Design Theme):**  
> - **Tone màu chủ đạo:** Xanh Teal (`#0D9488` / `#14B8A6`), Xanh bạc hà (`#CCFBF1`), Trắng (`#FFFFFF`), Đen than (`#0F172A`), Điểm nhấn Cam đất (`#F97316`).  
> - **Font chữ khuyên dùng trên Canva:** *Be Vietnam Pro* (Tiêu đề: Bold/Semi-bold; Nội dung: Regular/Medium).  
> - **Phong cách:** Hiện đại, sạch sẽ, đáng tin cậy, phù hợp với lĩnh vực chăm sóc gia đình & công nghệ giáo dục.

---

## MỤC LỤC BỘ SLIDE (Tổng cộng 14 Slides)

1. [Slide 1: Trang tiêu đề & Giới thiệu thành viên](#slide-1-trang-tiêu-đề--giới-thiệu-thành-viên)
2. [Slide 2: Đặt vấn đề & Nỗi đau thị trường](#slide-2-đặt-vấn-đề--nỗi-đau-thị-trường)
3. [Slide 3: Giải pháp CareNest & Giá trị cốt lõi](#slide-3-giải-pháp-carenest--giá-trị-cốt-lõi)
4. [Slide 4: Kiến trúc hệ thống & Công nghệ (Tech Stack)](#slide-4-kiến-trúc-hệ-thống--công-nghệ-tech-stack)
5. [Slide 5: Phân hệ Phụ huynh (Parent Experience)](#slide-5-phân-hệ-phụ-huynh-parent-experience)
6. [Slide 6: Phân hệ Người giữ trẻ (Caregiver Management)](#slide-6-phân-hệ-người-giữ-trẻ-caregiver-management)
7. [Slide 7: Hệ thống Đặt lịch & Chống trùng ca tuyệt đối](#slide-7-hệ-thống-đặt-lịch--chống-trùng-ca-tuyệt-đối)
8. [Slide 8: Cơ chế Ký quỹ Escrow & Thanh toán an toàn](#slide-8-cơ-chế-ký-quỹ-escrow--thanh-toán-an-toàn)
9. [Slide 9: Trang Quản trị Hệ thống (Filament Admin Panel)](#slide-9-trang-quản-trị-hệ-thống-filament-admin-panel)
10. [Slide 10: Tương tác, Nhật ký ca làm & Đánh giá](#slide-10-tương-tác-nhật-ký-ca-làm--đánh-giá)
11. [Slide 11: Kết quả Kiểm thử & Đảm bảo chất lượng (QA)](#slide-11-kết-quả-kiểm-thử--đảm-bảo-chất-lượng-qa)
12. [Slide 12: Đánh giá tiến độ hoàn thành (MVP Checklist)](#slide-12-đánh-giá-tiến-độ-hoàn-thành-mvp-checklist)
13. [Slide 13: Định hướng công việc tiếp theo & Mở rộng](#slide-13-định-hướng-công-việc-tiếp-theo--mở-rộng)
14. [Slide 14: Lời cảm ơn & Hỏi đáp (Q&A)](#slide-14-lời-cảm-ơn--hỏi-đáp-qa)

---

### Slide 1: Trang Tiêu Đề & Giới Thiệu Thành Viên

- **Bố cục Canva:** Bố cục bìa hiện đại 2 mảng màu (trái Teal đậm, phải trắng), có logo hoặc hình gia đình/trẻ em.
- **Tiêu đề chính:** **CareNest**
- **Tiêu đề phụ:** Nền Tảng Kết Nối Phụ Huynh Với Người Giữ Trẻ & Gia Sư Thông Minh
- **Tagline:** *"An toàn cho bé — An tâm cho cha mẹ — Công bằng cho người chăm sóc"*
- **Thông tin nhóm:**
  - **Môn học:** Chuyên đề Công nghệ Thông tin / Phát triển Ứng dụng Web
  - **Giáo viên hướng dẫn:** [Tên Giảng Viên]
  - **Nhóm thực hiện (4 thành viên):**
    1. **Thành viên 1 (Trưởng nhóm):** Kiến trúc, Backend Laravel 13, DB PostgreSQL & Escrow Engine
    2. **Nguyễn Lại Trung Cần:** Frontend Phụ huynh, Design System & UI dùng chung
    3. **Dương Hồng Phúc:** Frontend Người giữ trẻ, Cơ chế Polling & Nhật ký ca
    4. **Hoàng Việt Trung:** Filament Admin Panel, Quản lý Tranh chấp & QA Kiểm thử
- **Speaker Notes (Lời thoại):**  
  *"Kính chào thầy cô và các bạn. Hôm nay nhóm xin đại diện báo cáo đề tài 'CareNest - Nền tảng kết nối Phụ huynh với Người giữ trẻ và Gia sư'. Bài báo cáo hôm nay sẽ tập trung vào các chức năng cốt lõi đã hoàn thiện, tiến độ kiểm thử và định hướng phát triển tiếp theo của dự án."*

---

### Slide 2: Đặt Vấn Đề & Nỗi Đau Thị Trường

- **Bố cục Canva:** 3 Thẻ so sánh (Problem Cards) màu nền xám nhạt với icon đỏ/cam cảnh báo.
- **Tiêu đề Slide:** **Bối Cảnh & Vấn Đề Thực Tiễn**
- **3 Nỗi đau lớn:**
  1. **Nỗi lo an toàn & chất lượng:**
     - Phụ huynh khó xác minh danh tính, bằng cấp, chứng chỉ và lý lịch tư pháp của người nhận chăm sóc con.
  2. **Lịch làm việc không khớp & Đặt trùng lịch:**
     - Tìm kiếm thủ công qua hội nhóm tốn thời gian; thường xuyên phát sinh tình huống hủy ca sát giờ hoặc nhận trùng giờ giữa các gia đình.
  3. **Rủi ro tài chính & Tranh chấp:**
     - Thiếu cơ chế giữ tiền trung gian: Phụ huynh sợ cọc mất tiền; Người giữ trẻ sợ làm xong không được nhận thù lao hoặc bị trừ vô lý.
- **Dữ liệu nổi bật (Callout Box):**  
  > *Hơn 70% phụ huynh đô thị có nhu cầu tìm người giữ trẻ theo giờ/theo buổi nhưng lo ngại rủi ro về độ tin cậy và sự cam kết thời gian.*
- **Speaker Notes:**  
  *"Thưa thầy cô, việc tìm người chăm sóc trẻ hiện nay chủ yếu qua trung gian môi giới hoặc các hội nhóm mạng xã hội, để lại ba khoảng trống lớn: thiếu xác minh danh tính, quản lý lịch làm việc manh mún dẫn đến hủy ca, và không có cơ chế bảo vệ tiền thanh toán của cả hai bên."*

---

### Slide 3: Giải Pháp CareNest & Giá Trị Cốt Lõi

- **Bố cục Canva:** Trung tâm là mockup màn hình trang chủ CareNest, bao quanh bởi 4 khối icon tính năng chính (Feature Grid).
- **Tiêu đề Slide:** **Giải Pháp CareNest — Toàn Diện & Minh Bạch**
- **4 Trụ cột giải pháp:**
  - 🛡️ **Xác minh KYC Nghiêm ngặt:** CCCD 2 mặt, chứng chỉ sư phạm/y tế được kiểm duyệt thủ công 2 cột qua hệ thống Admin.
  - ⏱️ **Lịch làm việc linh hoạt (Work Schedule):** Tự động phát hiện giờ trống, hỗ trợ đặt ca lẻ và định kỳ 2–12 tuần, loại trừ ngày nghỉ thông minh.
  - 🔒 **Ký quỹ trung gian (Escrow):** Tiền được hệ thống CareNest tạm giữ; chỉ giải ngân sau khi phụ huynh xác nhận hài lòng hoặc sau 24h không có khiếu nại.
  - 📱 **Nhật ký ca làm trực quan (Daily Log):** Cập nhật hình ảnh và hoạt động (ăn, ngủ, học, thuốc) theo thời gian thực để cha mẹ an tâm tuyệt đối.
- **Speaker Notes:**  
  *"CareNest giải quyết bài toán trên bằng mô hình khép kín: từ khâu tìm kiếm thông minh theo giờ cần, ký quỹ thanh toán an toàn, cho đến giám sát nhật ký từng hoạt động trong ca làm việc."*

---

### Slide 4: Kiến Trúc Hệ Thống & Công Nghệ (Tech Stack)

- **Bố cục Canva:** Sơ đồ kiến trúc 3 tầng (Frontend — API/Backend — Infrastructure/DB).
- **Tiêu đề Slide:** **Kiến Trúc Kỹ Thuật Độc Lập & Hiện Đại**
- **Nội dung các tầng:**
  - **Tầng Frontend:**
    - Next.js 16 (App Router), React 19, Tailwind CSS v4, TypeScript nghiêm ngặt.
    - Bảo mật: Cookie HttpOnly Proxy (`/api/backend/*`), hoàn toàn ẩn token phía client để phòng chống XSS.
  - **Tầng Backend API & Quản trị:**
    - Laravel 13, Laravel Sanctum, Filament v5 (Admin tiếng Việt).
    - Service Layer chuyên biệt: `BookingService`, `EscrowService`, `KycService`, `WorkScheduleService`...
  - **Tầng Cơ sở dữ liệu & Hạ tầng:**
    - PostgreSQL 16 (Docker) với extension `btree_gist` để xử lý ràng buộc thời gian `EXCLUDE USING gist`.
    - Mailpit (giả lập gửi email xác thực/đặt lại mật khẩu), Private Storage lưu file CCCD/bằng cấp có ký URL 60s.
- **Speaker Notes:**  
  *"Về kiến trúc kỹ thuật, nhóm tách biệt hoàn toàn giữa Frontend Next.js và Backend Laravel. Việc sử dụng PostgreSQL 16 cùng extension btree_gist là điểm then chốt giúp hệ thống chống xung đột lịch từ tận tầng cơ sở dữ liệu."*

---

### Slide 5: Phân Hệ Phụ Huynh (Parent Experience)

- **Bố cục Canva:** 2 Cột: Bên trái liệt kê tính năng dạng gạch đầu dòng có icon; bên phải là ảnh chụp màn hình UI thật (`anh/04-tim-kiem.jpg` hoặc `anh/08-ph-dat-lich.jpg`).
- **Tiêu đề Slide:** **Trải Nghiệm Phụ Huynh — Trực Quan & Tiện Lợi**
- **Các tính năng nổi bật:**
  - 🔍 **Tìm kiếm theo nhu cầu:** Khối lọc *"Tôi cần người vào..."* (chọn thứ + buổi); hệ thống tính toán và gắn nhãn **"✓ Phù hợp toàn bộ lịch bạn cần"**.
  - ⚖️ **So sánh đối đầu:** Đặt tối đa 3 người giữ trẻ lên cùng một biểu đồ giờ làm việc và bảng giá.
  - 👶 **Hồ sơ bé an toàn:** Quản lý dị ứng (khối cảnh báo đỏ) và lưu ý y tế; chỉ người giữ trẻ của ca được nhận mới xem được.
  - 📅 **Wizard Đặt lịch 3 bước:** Chỉ hiển thị ngày/giờ còn trống thực tế; hỗ trợ đặt lịch định kỳ lặp lại hàng tuần (2–12 tuần).
  - 👛 **Ví CareNest:** Quản lý số dư, theo dõi tiền đang tạm giữ và rút tiền về ngân hàng.
- **Speaker Notes:**  
  *"Giao diện phụ huynh được thiết kế tinh giản. Điểm đặc biệt nhất là tính năng lọc theo khung giờ cần: phụ huynh chỉ cần chọn 'Thứ 3 và Thứ 5 buổi tối', CareNest sẽ tự động rà soát lịch làm việc của tất cả ứng viên và xếp hạng người phù hợp nhất lên đầu."*

---

### Slide 6: Phân Hệ Người Giữ Trẻ (Caregiver Management)

- **Bố cục Canva:** 2 Cột: Trái là ảnh chụp màn hình lịch làm việc / nhật ký ca (`anh/17-gt-thoi-gian-lam-viec.jpg`); Phải là các khối tính năng chuyên môn.
- **Tiêu đề Slide:** **Trải Nghiệm Người Giữ Trẻ — Chủ Động & Minh Bạch**
- **Các tính năng nổi bật:**
  - 🕒 **Khai báo Thời gian làm việc:** Cài đặt giờ làm cho từng thứ trong tuần, sao chép lịch nhanh, thiết lập thời gian nghỉ giữa 2 ca liên tiếp.
  - 🌴 **Đăng ký ngày nghỉ:** Tự động phát hiện và từ chối các yêu cầu đang chờ nếu người giữ trẻ bật nghỉ đột xuất.
  - 📄 **Nộp hồ sơ KYC bảo mật:** Tải ảnh CCCD 2 mặt & bằng cấp; kiểm tra kích thước/độ phân giải ngay tại trình duyệt client.
  - 📋 **Quản lý đơn & Bảng giá:** Xem yêu cầu, chấp nhận ca lẻ / cả chuỗi định kỳ; tự động từ chối các đơn trùng giờ.
  - 💰 **Ví thu nhập & Rút tiền:** Theo dõi rõ ràng công thức: *Thù lao dịch vụ − 10% Phí nền tảng = Số tiền thực nhận*.
- **Speaker Notes:**  
  *"Đối với người giữ trẻ, họ được trao quyền tự chủ tuyệt đối về lịch làm việc và bảng giá. Mọi thông tin thu nhập đều minh bạch sau khi trừ 10% phí sàn, tiền có thể rút về ngân hàng bất kỳ lúc nào."*

---

### Slide 7: Hệ Thống Đặt Lịch & Chống Trùng Ca Tuyệt Đối

- **Bố cục Canva:** Sơ đồ máy trạng thái (State Diagram) từ PENDING đến COMPLETED / CANCELLED.
- **Tiêu đề Slide:** **Cỗ Máy Trạng Thái Đặt Lịch (Booking Engine)**
- **Vòng đời trạng thái:**
  1. `PENDING`: Phụ huynh gửi yêu cầu → Người giữ trẻ có tối đa 24h phản hồi.
  2. `ACCEPTED`: Người giữ trẻ nhận lời → Hệ thống tạo lệnh thanh toán VietQR / Trừ ví.
  3. `CONFIRMED`: Phụ huynh cọc 30% hoặc trả đủ 100% → Lịch chính thức được chốt.
  4. `IN_PROGRESS`: Đến giờ bắt đầu ca làm.
  5. `WAITING_CONFIRMATION`: Kết thúc ca làm → Phụ huynh có 24h nghiệm thu hoặc mở khiếu nại.
  6. `COMPLETED`: Giải ngân tiền ký quỹ vào ví người giữ trẻ.
- **Cơ chế chống trùng lịch 2 lớp:**
  - **Lớp 1 (Ứng dụng):** Service tự động từ chối mọi yêu cầu PENDING khác bị đè khung giờ ngay khi 1 đơn được ACCEPTED.
  - **Lớp 2 (Database):** Ràng buộc `EXCLUDE USING gist (nguoi_giu_tre_id WITH =, thoi_gian_ca WITH &&)` chặn đứng tình trạng Race Condition nếu có 2 yêu cầu bấm đồng thời.
- **Speaker Notes:**  
  *"Để giải quyết bài toán cốt lõi là chống nhận trùng ca, nhóm xây dựng cơ chế 2 lớp. Kể cả khi có 2 phụ huynh cùng bấm xác nhận tại một mili-giây, ràng buộc EXCLUDE của PostgreSQL cũng sẽ bảo đảm chỉ có đúng 1 giao dịch thành công."*

---

### Slide 8: Cơ Chế Ký Quỹ Escrow & Thanh Toán An Toàn

- **Bố cục Canva:** Sơ đồ dòng tiền 3 bước (Tiền vào → Escrow tạm giữ → Giải ngân / Hoàn tiền) kèm bảng chính sách hủy.
- **Tiêu đề Slide:** **Mô Hình Ký Quỹ Escrow & Chính Sách Hủy 3 Bậc**
- **Luồng dòng tiền Escrow:**
  - **Bước 1 (Thanh toán):** Phụ huynh chọn Đặt cọc 30% hoặc Thanh toán 100% qua mã VietQR tự động hoặc Ví CareNest.
  - **Bước 2 (Tạm giữ):** Tiền nằm trong tài khoản Escrow CareNest, không ai được tự ý rút trước khi ca kết thúc.
  - **Bước 3 (Giải ngân):** Sau khi phụ huynh bấm "Hài lòng" hoặc hết 24h tự động, 90% thù lao chuyển thẳng vào ví người giữ trẻ, 10% doanh thu phí sàn.
- **Biểu phí hủy công bằng (3 bậc):**
  - 🟢 **Bậc B (≥ 24 giờ trước ca):** Hủy miễn phí, hoàn lại 100% tiền đã trả.
  - 🟡 **Bậc C (4 – 24 giờ trước ca):** Phí phạt 15% thù lao (bồi thường một phần cho đối phương).
  - 🔴 **Bậc D (< 4 giờ trước ca):** Phí phạt 30% thù lao (bồi thường sát giờ).
  - *Người giữ trẻ tự ý hủy: Phụ huynh luôn được hoàn 100% và ghi nhận lỗi vi phạm lên admin.*
- **Speaker Notes:**  
  *"Cơ chế Escrow của CareNest đảm bảo quyền lợi cân bằng. Nếu phụ huynh hủy sát giờ dưới 4 tiếng, người giữ trẻ vẫn được bồi thường thỏa đáng vì đã từ chối cơ hội nhận việc khác."*

---

### Slide 9: Trang Quản Trị Hệ Thống (Filament Admin Panel)

- **Bố cục Canva:** 2 Cột: Trái là ảnh chụp màn hình trang kiểm duyệt KYC hoặc Dashboard (`anh/01-trang-chu.jpg` / admin screenshots); Phải là 4 vai trò và bảng kiểm duyệt.
- **Tiêu đề Slide:** **Hệ Thống Quản Trị Vận Hành (Laravel Filament)**
- **Phân quyền 4 cấp bậc (RBAC):**
  - 👑 **Super Admin:** Toàn quyền cấu hình phí sàn, địa giới và tài khoản nội bộ.
  - 🛠️ **Admin:** Vận hành tổng thể, khóa/mở khóa tài khoản vi phạm, hủy đơn khẩn cấp.
  - 📋 **Moderator:** Kiểm duyệt KYC và ẩn các đánh giá tiêu cực/vi phạm nội quy.
  - 💼 **Finance:** Duyệt lệnh rút tiền, đối soát giao dịch ngân hàng tự động (`payments:reconcile`).
- **Tính năng KYC Split-View độc đáo:**
  - Màn hình 2 cột: Cột trái xem ảnh CCCD 2 mặt & bằng cấp (hỗ trợ zoom); cột phải đối chiếu thông tin khai báo để duyệt nhanh hoặc cấp huy hiệu **Verified Badge**.
- **Speaker Notes:**  
  *"Trang quản trị được xây dựng trên Laravel Filament với giao diện tiếng Việt hoàn toàn. Giao diện duyệt KYC Split-View cho phép cán bộ kiểm duyệt đối chiếu ảnh căn cước công dân và thông tin ứng viên cạnh nhau chỉ trong vài giây."*

---

### Slide 10: Tương Tác, Nhật Ký Ca Làm & Đánh Giá

- **Bố cục Canva:** 3 Cột thẻ tính năng có hình minh họa (Chat — Nhật ký Daily Log — Đánh giá Reviews).
- **Tiêu đề Slide:** **Vận Hành Trong Ca & Trải Nghiệm Khách Hàng**
- **3 Module tương tác:**
  1. 📸 **Nhật ký ca làm (Daily Log):**
     - Người giữ trẻ chụp ảnh trực tiếp từ điện thoại (hệ thống tự nén ảnh giảm dung lượng).
     - Phân loại theo 7 nhóm hoạt động: *Ăn uống, Ngủ trưa, Học bài, Vui chơi, Uống thuốc, Vệ sinh, Khác*.
     - Phụ huynh theo dõi timeline cập nhật trực tiếp kèm nút gọi điện khẩn cấp.
  2. 💬 **Trò chuyện 1-1 (Chat):**
     - Nhắn tin gắn theo mã đơn đặt lịch, gửi ảnh, kiểm tra trạng thái đã xem.
     - Cơ chế polling 5 giây tiết kiệm tài nguyên, tự tạm dừng khi tab trình duyệt bị ẩn.
  3. ⭐ **Đánh giá theo Hợp đồng (Reviews):**
     - Đánh giá 1 lần duy nhất cho mỗi hợp đồng (tránh spam đánh giá); chấm 3 tiêu chí: *Đúng giờ, Thái độ, Chuyên môn*; thời hạn 14 ngày.
- **Speaker Notes:**  
  *"Trong suốt thời gian diễn ra ca làm, cha mẹ có thể mở ứng dụng bất cứ lúc nào để xem ảnh con ăn hay ngủ qua dòng nhật ký ca, mang lại sự yên tâm tối đa."*

---

### Slide 11: Kết Quả Kiểm Thử & Đảm Bảo Chất Lượng (QA)

- **Bố cục Canva:** Bảng số liệu lớn (Big Numbers Grid) màu xanh thành công (Green metrics).
- **Tiêu đề Slide:** **Kiểm Thử Nghiêm Ngặt & Đảm Bảo Chất Lượng**
- **Các số liệu kiểm thử thực tế:**
  - 🎯 **100% Type-Safe:** `npm run typecheck` đạt **0 lỗi** trên toàn bộ dự án Next.js 16.
  - 🧪 **32 / 32 Unit Tests FE:** 100% bài test đơn vị Vitest cho quy trình đặt lịch, API client và format tiền/ngày vượt qua.
  - 🚀 **33 / 33 Routes Prerender:** Build sản phẩm `next build` biên dịch thành công toàn bộ 33 trang và API proxy.
  - ⚙️ **131 API & Admin Routes:** Khởi tạo sạch sẽ không xung đột.
  - 🛡️ **36 / 36 Logic Unit Tests BE:** 110 assertions vượt qua (múi giờ Việt Nam, mã hóa SĐT, ma trận quyền Admin).
  - 🗄️ **31 Database Migrations:** 25 bảng chính + bảng đối soát, lịch sử cài đặt sẵn sàng.
- **Speaker Notes:**  
  *"Chất lượng mã nguồn được bảo đảm bằng quy trình kiểm thử tự động. Toàn bộ 32 unit test frontend và 36 test nghiệp vụ backend đều đạt 100%, không còn bất kỳ lỗi cú pháp hay xung đột kiểu dữ liệu nào."*

---

### Slide 12: Đánh Giá Tiến Độ Hoàn Thành (MVP Checklist)

- **Bố cục Canva:** Bảng đối chiếu tiến độ phân công của 4 thành viên (Progress Table) với các dấu tick xanh.
- **Tiêu đề Slide:** **Đánh Giá Tiến Độ Hoàn Thành Đề Tài**
- **Tiến độ theo nhóm thành viên:**
  - ✅ **Trưởng nhóm (Backend & Kiến trúc):** Hoàn thành 100% API, Service nghiệp vụ, Ký quỹ Escrow, 31 migrations và Scheduler nền.
  - ✅ **Nguyễn Lại Trung Cần (Frontend Phụ huynh):** Hoàn thành Design System, Layout, Trang chủ, Auth, Wizard đặt lịch, Hồ sơ trẻ, Ví và Review.
  - ✅ **Dương Hồng Phúc (Frontend Người giữ trẻ):** Hoàn thành Thời gian làm việc (Calendar), Bảng giá, KYC, Xử lý đơn, Daily Log mobile và Chat.
  - ✅ **Hoàng Việt Trung (Filament Admin & QA):** Hoàn thành Dashboard, Split-view KYC, Quản trị đơn, Tranh chấp tài chính, Đối soát và Kế hoạch kiểm thử.
- **Đánh giá chung:** Đạt **100% mục tiêu giai đoạn MVP** theo đúng cam kết trong tài liệu thiết kế.
- **Speaker Notes:**  
  *"Đến thời điểm hiện tại, cả 4 thành viên trong nhóm đều đã hoàn thành 100% các đầu việc được phân công, các chức năng đã liên kết thông suốt từ giao diện người dùng đến cơ sở dữ liệu."*

---

### Slide 13: Định Hướng Công Việc Tiếp Theo & Mở Rộng

- **Bố cục Canva:** 2 Cột Timeline: Trái là "Giai đoạn Nghiệm thu (Ngắn hạn)", Phải là "Định hướng Tương lai (Dài hạn)".
- **Tiêu đề Slide:** **Kế Hoạch Tiếp Theo & Hướng Phát Triển**
- **1. Kế hoạch ngắn hạn (Trước nghiệm thu khóa luận/đồ án):**
  - Chạy toàn bộ kịch bản kiểm thử tự động đầu cuối (End-to-End Test với Playwright) trên cơ sở dữ liệu sạch.
  - Thực hiện kiểm thử tải (Stress test / Benchmark) các API đặt lịch để đo độ trễ khi có nhiều request đồng thời.
  - Quay video kịch bản demo mẫu và hoàn thiện báo cáo bản in.
- **2. Hướng phát triển dài hạn (Post-MVP Roadmap):**
  - 💳 **Cổng thanh toán thực:** Tích hợp trực tiếp cổng Napas 24/7 VietQR PRO hoặc VNPay / PayOS.
  - 🆔 **Xác thực tự động AI:** Tích hợp OCR quét CCCD và nhận diện khuôn mặt tự động qua VNPT eKYC / FPT.AI.
  - ⚡ **WebSocket thời gian thực:** Chuyển đổi polling sang Laravel Reverb cho chat và thông báo tức thì.
  - 📱 **Mobile Native App:** Đóng gói ứng dụng di động React Native cho iOS & Android kèm Push Notifications.
  - 🤖 **Gợi ý AI:** Thuật toán Machine Learning gợi ý người giữ trẻ tối ưu dựa trên sở thích gia đình và lịch sử ca làm.
- **Speaker Notes:**  
  *"Trong các tuần tới, nhóm sẽ tập trung chạy kiểm thử E2E và tối ưu hiệu năng. Về lâu dài, dự án hoàn toàn có tiềm năng thương mại hóa khi tích hợp thêm cổng thanh toán thật Napas và xác thực CCCD bằng AI."*

---

### Slide 14: Lời Cảm Ơn & Hỏi Đáp (Q&A)

- **Bố cục Canva:** Bố cục kết thúc trang trọng, logo CareNest ở giữa, thông tin liên hệ nhóm và lời cảm ơn.
- **Nội dung:**
  - **CareNest** — Kết Nối Chăm Sóc Trẻ An Toàn & Tin Cậy
  - **"Xin chân thành cảm ơn Thầy Cô và các bạn đã lắng nghe!"**
  - **Q&A:** Nhóm sẵn sàng lắng nghe ý kiến đóng góp và giải đáp câu hỏi của Hội đồng.
- **Speaker Notes:**  
  *"Nhóm xin chân thành cảm ơn thầy cô và các bạn đã chú ý theo dõi. Rất mong nhận được những góp ý quý báu để dự án hoàn thiện hơn nữa. Xin mời thầy cô đặt câu hỏi cho nhóm!"*

---

## GỢI Ý CÁCH NHẬP NHANH VÀO CANVA

1. **Cách 1 (Import tài liệu vào Canva):**  
   - Truy cập [Canva.com](https://www.canva.com) → Bấm nút **Tạo thiết kế (Create a design)** → Chọn **Nhập tệp (Import file)** → Tải file markdown hoặc copy nội dung các slide vào Magic Studio / Canva Docs để chuyển đổi thành Slide tự động (Docs to Decks).
2. **Cách 2 (Chọn mẫu thuyết trình sẵn có):**  
   - Tìm kiếm từ khóa: `Tech Pitch Deck`, `Mobile App Presentation`, `Modern Teal Presentation`.
   - Copy tiêu đề, bullet points và lời thoại tương ứng của từng slide trong file này vào template bạn chọn.
3. **Hình ảnh minh họa:**  
   - Các ảnh chụp màn hình UI thật đã có sẵn trong thư mục dự án tại [`docs/bao-cao/anh/`](file:///e:/Chuy%C3%AAn%20%C4%91%E1%BB%81%20CNTT/BTL/Web/web-ket-noi-cham-soc-tre/docs/bao-cao/anh/) (gồm 26 ảnh chất lượng cao các màn hình tìm kiếm, đặt lịch, hồ sơ bé, nhật ký, admin split-view...).

