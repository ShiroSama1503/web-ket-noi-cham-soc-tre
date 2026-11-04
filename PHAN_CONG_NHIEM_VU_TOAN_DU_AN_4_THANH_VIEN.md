# BẢNG PHÂN CÔNG NHIỆM VỤ TOÀN DỰ ÁN – NHÓM 4 THÀNH VIÊN

**Đề tài:** Xây dựng Website kết nối Phụ huynh với Người giữ trẻ, Gia sư và Người hướng dẫn kỹ năng  
**Mục tiêu:** Hoàn thiện sản phẩm có thể trình diễn end-to-end, có giao diện cho Phụ huynh, Người giữ trẻ/Gia sư, trang quản trị, API, cơ sở dữ liệu, kiểm thử và tài liệu bàn giao.

> Tài liệu này là kế hoạch phân công từ giai đoạn hiện tại đến khi nghiệm thu. Những nội dung ghi là “cần hoàn thiện” không được hiểu là đã triển khai xong. Trưởng nhóm cập nhật trạng thái thực tế sau mỗi lần tích hợp.

---

## 1. Thông tin kỹ thuật và nguyên tắc chung

| Hạng mục | Công nghệ / quy ước |
|---|---|
| Frontend | Next.js, React, TypeScript, Tailwind CSS |
| Backend API | Laravel REST API |
| Trang quản trị | Laravel Filament (thành viên phụ trách cần kiểm tra/cài đặt và triển khai thực tế) |
| Cơ sở dữ liệu | PostgreSQL trên Supabase |
| Xác thực người dùng | Supabase Auth; `nguoi_dung.auth_id` liên kết `auth.users.id` |
| Tài khoản quản trị | Bảng `public.users` của Laravel/Filament, tách biệt với `public.nguoi_dung` |
| Lưu trữ tệp | Supabase Storage; các bucket KYC, ảnh nhật ký, tệp trò chuyện đặt ở chế độ private |
| Quản lý mã nguồn | GitHub; `main` là bản ổn định, `develop` là nhánh tích hợp |

### Các nguyên tắc bắt buộc

1. **Không tự ý thay đổi cấu trúc 22 bảng nghiệp vụ trên Supabase.** Mọi thay đổi schema phải được trưởng nhóm rà soát, thống nhất và cập nhật tài liệu SQL/ERD trước khi chạy.
2. **Không chạy `php artisan migrate` trên database Supabase đang sử dụng** nếu chưa có kế hoạch migration được duyệt. Schema hiện tại đã được tạo thủ công.
3. Không đưa `.env`, `.env.local`, mật khẩu, Supabase `service_role` key, access token hoặc thông tin cá nhân thật lên GitHub.
4. Không dùng `service_role` key ở trình duyệt. Frontend chỉ sử dụng cấu hình public được phép; API phải kiểm tra token và quyền truy cập ở server.
5. Không dùng dữ liệu trẻ em hoặc hồ sơ KYC thật khi demo. Dùng dữ liệu giả lập, không tải giấy tờ tùy thân thật lên môi trường demo.
6. Không commit trực tiếp lên `main`. Mọi tính năng phải đi qua nhánh riêng và Pull Request vào `develop`.
7. Mỗi chức năng phải có trạng thái rõ ràng: **Chưa làm / Đang làm / Chờ review / Đã tích hợp / Đã kiểm thử**.
8. Người phụ trách frontend không tự giả định cấu trúc JSON API. Phải thống nhất API contract với trưởng nhóm trước khi tích hợp.

---

## 2. Phân công tổng thể 4 thành viên

| Thành viên | Vai trò chính | Phạm vi chịu trách nhiệm | Nhánh Git gợi ý |
|---|---|---|---|
| **Thành viên 1 – Trưởng nhóm (bạn)** | Kiến trúc, Backend Laravel, Supabase, tích hợp và quản lý tiến độ | API, xác thực/ủy quyền, nghiệp vụ đặt lịch, dữ liệu, bảo mật, review PR, tích hợp và phát hành | `feature/backend-core`, `feature/backend-booking-api` |
| **Nguyễn Lại Trung Cần** | Frontend Phụ huynh | Giao diện và luồng sử dụng của phụ huynh: tìm kiếm, xem hồ sơ, quản lý trẻ, đặt lịch, theo dõi đơn, đánh giá | `feature/frontend-parent` |
| **Dương Hồng Phúc** | Frontend Người giữ trẻ/Gia sư | Giao diện người cung cấp dịch vụ: hồ sơ, kỹ năng, giá, lịch rảnh, yêu cầu đặt lịch, nhật ký ca | `feature/frontend-caregiver` |
| **Hoàng Việt Trung** | Trang quản trị Filament và kiểm thử quản trị | Dashboard quản trị, người dùng, KYC, danh mục, đơn đặt lịch, phản hồi, báo cáo và kiểm thử chức năng | `feature/admin-filament` |

### Ranh giới trách nhiệm

- Trưởng nhóm chịu trách nhiệm cuối cùng về kiến trúc, API, database, xác thực, nghiệp vụ và bản tích hợp.
- Trung Cần sở hữu trải nghiệm người dùng phía phụ huynh; không sửa logic backend hoặc schema nếu chưa trao đổi.
- Hồng Phúc sở hữu trải nghiệm người dùng phía người giữ trẻ/gia sư; không tự sửa quy tắc trạng thái đơn hoặc dữ liệu nhạy cảm.
- Việt Trung sở hữu trải nghiệm quản trị; quyền admin phải được kiểm tra ở backend/Filament, không chỉ ẩn nút ở giao diện.
- Cả 4 thành viên đều phải viết kiểm thử cho module mình phụ trách, hỗ trợ kiểm thử tích hợp và sửa lỗi do module mình gây ra.

---

# 3. Nhiệm vụ chi tiết theo từng thành viên

## 3.1. Thành viên 1 – Trưởng nhóm: Kiến trúc, Backend Laravel, Supabase và tích hợp

### A. Quản lý dự án và kiến trúc

- [ ] Rà soát repository, nhánh `main`/`develop`, cấu trúc `frontend` và `backend/laravel`.
- [ ] Kiểm tra trạng thái hiện tại của Laravel, Next.js, Supabase Auth, kết nối PostgreSQL, Storage và RLS.
- [ ] Cập nhật sơ đồ kiến trúc tổng thể: Frontend → Laravel API → PostgreSQL/Supabase; Supabase Auth; Storage; Filament.
- [ ] Chốt danh sách chức năng MVP, chức năng chưa làm và chức năng chỉ mô phỏng trong buổi demo.
- [ ] Viết hoặc cập nhật API contract: endpoint, method, request, response, mã lỗi, điều kiện xác thực.
- [ ] Tổ chức họp ngắn định kỳ; giao đầu việc, theo dõi tiến độ, xử lý xung đột và xác nhận tiêu chí nghiệm thu.

**Đầu ra:** `docs/ARCHITECTURE.md`, `docs/API_CONTRACT.md`, sơ đồ kiến trúc và danh sách chức năng MVP.

### B. Backend nền tảng và xác thực

- [ ] Kiểm tra cấu hình Laravel và kết nối PostgreSQL hiện có; không chạy migration phá vỡ schema.
- [ ] Hoàn thiện middleware xác thực Supabase access token cho các API cần đăng nhập.
- [ ] Ánh xạ token `sub`/Auth user ID sang `nguoi_dung.auth_id`.
- [ ] Kiểm tra tài khoản có tồn tại, trạng thái tài khoản có được phép hoạt động và vai trò nghiệp vụ có phù hợp không.
- [ ] Chuẩn hóa response JSON và lỗi: chưa đăng nhập, token hết hạn, không có quyền, dữ liệu không hợp lệ, không tìm thấy.
- [ ] Tách rõ tài khoản Supabase Auth của phụ huynh/người giữ trẻ với tài khoản Laravel admin trong `public.users`.
- [ ] Viết kiểm thử cho middleware: token hợp lệ, token không hợp lệ, tài khoản thiếu hồ sơ, tài khoản bị khóa.

**Đầu ra:** Middleware hoạt động, API bảo vệ đúng, tài liệu luồng đăng nhập và kiểm thử xác thực.

### C. API danh mục, tìm kiếm và hồ sơ

- [ ] Hoàn thiện API lấy danh mục kỹ năng đang hoạt động.
- [ ] Hoàn thiện API danh sách người giữ trẻ/gia sư đủ điều kiện hiển thị: tài khoản hoạt động và trạng thái KYC theo quy tắc đã thống nhất.
- [ ] Hỗ trợ bộ lọc theo kỹ năng, địa điểm và các tiêu chí được chốt trong MVP.
- [ ] Hỗ trợ phân trang, sắp xếp và giới hạn số bản ghi để tránh tải toàn bộ dữ liệu.
- [ ] Hoàn thiện API chi tiết hồ sơ người giữ trẻ/gia sư, kỹ năng, chứng nhận được phép công khai, giá dịch vụ và khu vực hoạt động.
- [ ] Kiểm soát dữ liệu riêng tư: không trả về email, số điện thoại, giấy tờ KYC hoặc thông tin nội bộ khi chưa được phép.
- [ ] Viết dữ liệu response mẫu và kiểm thử API.

**Đầu ra:** Các endpoint danh mục, danh sách, bộ lọc và chi tiết hồ sơ; API contract được cập nhật.

### D. API hồ sơ phụ huynh và trẻ nhỏ

- [ ] Xây dựng API xem/cập nhật hồ sơ phụ huynh.
- [ ] Xây dựng API thêm, xem, sửa, xóa mềm hồ sơ trẻ nhỏ theo đúng quyền sở hữu của phụ huynh.
- [ ] Kiểm tra mọi thao tác trẻ nhỏ đều gắn với phụ huynh hiện tại; không cho phụ huynh đọc/sửa hồ sơ của người khác.
- [ ] Chỉ trả dữ liệu nhạy cảm của trẻ cho người dùng có quan hệ và mục đích hợp lệ theo quy tắc dự án.
- [ ] Kiểm thử truy cập chéo giữa hai tài khoản phụ huynh.

**Đầu ra:** API hồ sơ phụ huynh/trẻ nhỏ và kiểm thử phân quyền.

### E. Nghiệp vụ đặt lịch – module trọng tâm

- [ ] Thống nhất luồng đặt lịch: chọn người cung cấp dịch vụ → chọn trẻ → chọn gói dịch vụ → chọn thời gian → xác nhận yêu cầu.
- [ ] Kiểm tra người đặt lịch là phụ huynh hợp lệ và có quyền sử dụng hồ sơ trẻ đã chọn.
- [ ] Kiểm tra người giữ trẻ đủ điều kiện nhận đơn và giá dịch vụ còn hiệu lực.
- [ ] Kiểm tra lịch rảnh, lịch nghỉ và xung đột thời gian ở backend; không chỉ kiểm tra trên giao diện.
- [ ] Tính tiền, tiền cọc và snapshot đơn giá ở server; không tin giá do frontend gửi lên.
- [ ] Tạo đơn đặt lịch và bản ghi lịch sử trạng thái tương ứng.
- [ ] Xây dựng API danh sách/chi tiết đơn cho phụ huynh và người giữ trẻ, giới hạn dữ liệu theo vai trò.
- [ ] Xử lý các hành động được thống nhất cho MVP: xác nhận, từ chối, hủy và cập nhật trạng thái ca.
- [ ] Chặn chuyển trạng thái không hợp lệ; ghi nhận người thực hiện và thời điểm thay đổi.
- [ ] Viết kiểm thử tình huống đặt hai đơn trùng thời gian, người dùng không có quyền, giá thay đổi và trạng thái không hợp lệ.

**Đầu ra:** API đặt lịch hoạt động xuyên suốt, quy tắc trạng thái được tài liệu hóa và có kiểm thử.

### F. API nhật ký, đánh giá, thông báo và trò chuyện

- [ ] Xây dựng API tạo/xem nhật ký ca làm theo đơn đặt lịch.
- [ ] Kiểm tra người ghi nhật ký có thuộc ca làm đó; không cho tài khoản ngoài cuộc xem nhật ký.
- [ ] Xây dựng API đánh giá sau khi đơn đạt điều kiện hoàn thành; mỗi đánh giá phải liên kết đúng đơn và người dùng.
- [ ] Xây dựng API thông báo cơ bản khi có yêu cầu đặt lịch, xác nhận, từ chối, hủy hoặc hoàn thành.
- [ ] Nếu phạm vi thời gian cho phép: triển khai API hội thoại/tin nhắn, kiểm tra thành viên hội thoại trước khi đọc/gửi.
- [ ] Nếu chưa triển khai realtime, ghi rõ trong báo cáo là cập nhật thông thường hoặc mô phỏng; không mô tả là realtime hoàn chỉnh.

**Đầu ra:** Nhật ký, đánh giá, thông báo và phần trò chuyện theo phạm vi MVP đã chốt.

### G. Tích hợp, bảo mật, kiểm thử và phát hành

- [ ] Hỗ trợ hai frontend và Filament tích hợp API theo hợp đồng.
- [ ] Kiểm tra RLS, quyền API, quyền Storage và khả năng truy cập chéo tài khoản.
- [ ] Kiểm tra upload/download tệp private bằng cơ chế URL có thời hạn hoặc API trung gian phù hợp.
- [ ] Rà soát log, lỗi 500, truy vấn N+1, phân trang và các dữ liệu nhạy cảm bị lộ.
- [ ] Chuẩn bị dữ liệu demo ổn định, tài khoản demo theo vai trò và kịch bản chạy thử.
- [ ] Review tất cả Pull Request trước khi merge vào `develop`.
- [ ] Chỉ merge `develop` sang `main` khi đã kiểm thử chấp nhận.
- [ ] Viết hướng dẫn chạy backend, cấu hình môi trường và xử lý lỗi thường gặp.

**Đầu ra cuối:** Backend ổn định, API có tài liệu, kiểm thử chính, bản release và hướng dẫn cài đặt.

---

## 3.2. Nguyễn Lại Trung Cần – Frontend Phụ huynh

### A. Phân tích và thiết kế giao diện

- [ ] Rà soát luồng nghiệp vụ của phụ huynh và API contract do trưởng nhóm cung cấp.
- [ ] Lập danh sách màn hình, trạng thái tải dữ liệu, không có dữ liệu, lỗi và chưa đăng nhập.
- [ ] Thiết kế giao diện đồng nhất: header, footer, menu, nút, form, modal, thông báo và component dùng chung.
- [ ] Đảm bảo responsive trên desktop, tablet và mobile.
- [ ] Không hard-code dữ liệu giả vào giao diện khi API đã sẵn sàng; dùng mock riêng có thể tắt khi tích hợp.

**Đầu ra:** Danh sách màn hình và bộ component giao diện phụ huynh.

### B. Trang công khai và tìm người cung cấp dịch vụ

- [ ] Hoàn thiện trang chủ giới thiệu dịch vụ và điều hướng đến chức năng tìm kiếm.
- [ ] Hiển thị danh mục kỹ năng lấy từ API.
- [ ] Xây dựng trang danh sách người giữ trẻ/gia sư.
- [ ] Làm bộ lọc theo kỹ năng, khu vực và tiêu chí đã thống nhất.
- [ ] Làm tìm kiếm, phân trang, trạng thái đang tải, lỗi API và không có kết quả.
- [ ] Xây dựng thẻ hồ sơ: ảnh đại diện, tên hiển thị, kỹ năng, kinh nghiệm, mức giá và trạng thái xác minh được phép công khai.
- [ ] Xây dựng trang chi tiết hồ sơ, bảng giá và lịch rảnh được phép hiển thị.

**Đầu ra:** Phụ huynh có thể tìm kiếm, lọc và xem chi tiết người cung cấp dịch vụ.

### C. Đăng nhập và hồ sơ phụ huynh

- [ ] Tích hợp giao diện đăng ký/đăng nhập/đăng xuất với Supabase Auth theo hướng dẫn thống nhất.
- [ ] Lưu và gửi access token đúng cách khi gọi API bảo vệ.
- [ ] Làm trang thông tin cá nhân và cập nhật hồ sơ phụ huynh.
- [ ] Làm danh sách hồ sơ trẻ nhỏ.
- [ ] Làm form thêm/sửa hồ sơ trẻ với validate rõ ràng và cảnh báo dữ liệu nhạy cảm.
- [ ] Xử lý trường hợp phiên đăng nhập hết hạn hoặc tài khoản bị khóa.

**Đầu ra:** Phụ huynh có thể đăng nhập và quản lý hồ sơ của mình cùng hồ sơ trẻ.

### D. Luồng đặt lịch

- [ ] Xây dựng form chọn trẻ, người cung cấp dịch vụ, gói dịch vụ, thời gian và ghi chú.
- [ ] Hiển thị giá và chi phí dự kiến từ API; ghi rõ giá cuối cùng do server xác nhận.
- [ ] Hiển thị cảnh báo khi lịch không còn trống hoặc dữ liệu thay đổi.
- [ ] Gửi yêu cầu đặt lịch qua API; không tự tạo đơn chỉ ở frontend.
- [ ] Xây dựng trang xác nhận kết quả đặt lịch và mã đơn.
- [ ] Xây dựng danh sách đơn và chi tiết đơn cho phụ huynh.
- [ ] Hiển thị trạng thái theo đúng dữ liệu backend; chỉ cung cấp hành động hủy khi backend cho phép.

**Đầu ra:** Hoàn thiện luồng phụ huynh tạo và theo dõi đơn đặt lịch.

### E. Thanh toán, trò chuyện, đánh giá và thông báo

- [ ] Hiển thị trạng thái thanh toán và số tiền backend trả về.
- [ ] Nếu chưa có cổng thanh toán thật, chỉ hiển thị trạng thái thanh toán mô phỏng; không thu thập thông tin thẻ.
- [ ] Làm giao diện xem hội thoại và gửi tin nhắn theo API được cung cấp, nếu module chat nằm trong MVP.
- [ ] Làm form đánh giá sau khi đơn đủ điều kiện hoàn thành.
- [ ] Làm danh sách thông báo và đánh dấu đã đọc nếu API hỗ trợ.
- [ ] Hiển thị nhật ký ca làm mà phụ huynh có quyền xem.

**Đầu ra:** Các chức năng sau đặt lịch hoạt động theo phạm vi MVP.

### F. Kiểm thử, sửa lỗi và bàn giao

- [ ] Kiểm thử luồng phụ huynh từ trang chủ đến đặt lịch và xem trạng thái đơn.
- [ ] Kiểm thử form thiếu dữ liệu, dữ liệu sai, API lỗi, token hết hạn và mạng chậm.
- [ ] Kiểm tra giao diện responsive, lỗi tràn chữ và thao tác bàn phím cơ bản.
- [ ] Gửi trưởng nhóm danh sách API đang sử dụng và các lỗi frontend cần backend hỗ trợ.
- [ ] Viết hướng dẫn ngắn về các trang và component phụ huynh.
- [ ] Hoàn thiện Pull Request, xử lý review và xác nhận không còn lỗi blocker.

**Đầu ra cuối:** Module Phụ huynh tích hợp hoàn chỉnh, responsive và có kịch bản kiểm thử.

---

## 3.3. Dương Hồng Phúc – Frontend Người giữ trẻ/Gia sư

### A. Phân tích và thiết kế giao diện

- [ ] Rà soát API contract và luồng làm việc của người giữ trẻ/gia sư.
- [ ] Thiết kế dashboard riêng sau đăng nhập, menu chức năng và component dùng chung.
- [ ] Phân biệt rõ hồ sơ chưa hoàn thiện, đang chờ KYC, đã xác minh và bị từ chối.
- [ ] Thiết kế responsive và các trạng thái tải/lỗi/không có dữ liệu.

**Đầu ra:** Bộ giao diện nền tảng cho người cung cấp dịch vụ.

### B. Hồ sơ cá nhân và thông tin chuyên môn

- [ ] Làm trang xem/cập nhật thông tin cá nhân.
- [ ] Làm form mô tả kinh nghiệm, giới thiệu bản thân và khu vực cung cấp dịch vụ.
- [ ] Làm màn hình quản lý kỹ năng/chuyên môn: chăm sóc trẻ, gia sư, hướng dẫn kỹ năng theo danh mục hệ thống.
- [ ] Làm màn hình xem trạng thái KYC và hướng dẫn bổ sung hồ sơ.
- [ ] Nếu có upload chứng từ, gọi đúng API/Storage flow đã thống nhất; không để bucket KYC thành public.
- [ ] Hiển thị lỗi upload, giới hạn loại tệp/dung lượng và tiến trình tải lên.

**Đầu ra:** Người cung cấp dịch vụ quản lý được hồ sơ và thông tin chuyên môn.

### C. Giá dịch vụ và lịch rảnh

- [ ] Làm màn hình tạo/sửa/ngừng cung cấp gói dịch vụ.
- [ ] Cho phép chọn loại dịch vụ, đơn vị tính và giá theo các giá trị backend hỗ trợ.
- [ ] Làm màn hình cấu hình lịch rảnh hàng tuần.
- [ ] Làm màn hình khai báo ngày nghỉ đột xuất.
- [ ] Hiển thị cảnh báo nếu lịch mới xung đột với đơn đã xác nhận; backend là nơi quyết định hợp lệ cuối cùng.
- [ ] Làm trang xem lịch tổng hợp nếu API đáp ứng.

**Đầu ra:** Người giữ trẻ/gia sư quản lý được bảng giá và lịch nhận việc.

### D. Quản lý yêu cầu đặt lịch

- [ ] Làm danh sách yêu cầu đặt lịch mới, đã xác nhận, bị từ chối, đã hủy và đã hoàn thành.
- [ ] Làm trang chi tiết đơn: thông tin thời gian, dịch vụ, trẻ và ghi chú trong phạm vi được phép truy cập.
- [ ] Làm thao tác xác nhận/từ chối theo đúng trạng thái backend hỗ trợ.
- [ ] Làm thao tác cập nhật trạng thái ca làm nếu được backend cho phép.
- [ ] Làm giao diện lịch sử đơn và lọc theo trạng thái/ngày.
- [ ] Hiển thị cảnh báo khi đơn đã bị người khác cập nhật hoặc không còn hợp lệ.

**Đầu ra:** Người cung cấp dịch vụ xử lý được yêu cầu đặt lịch.

### E. Nhật ký ca làm và trao đổi

- [ ] Làm màn hình bắt đầu/kết thúc ca theo điều kiện nghiệp vụ đã thống nhất.
- [ ] Làm form nhật ký: nội dung chăm sóc, hoạt động, ghi chú và tệp đính kèm nếu được hỗ trợ.
- [ ] Hiển thị lịch sử nhật ký theo từng ca.
- [ ] Đảm bảo chỉ người được phân công mới xem hoặc tạo nhật ký cho ca tương ứng.
- [ ] Nếu có chat, làm danh sách cuộc trò chuyện và màn hình nhắn tin; kiểm tra lỗi gửi và trạng thái tin nhắn.
- [ ] Làm khu vực xem đánh giá/phản hồi của phụ huynh nếu backend cung cấp.

**Đầu ra:** Hoàn thiện quản lý ca làm và nhật ký chăm sóc theo phạm vi MVP.

### F. Kiểm thử và bàn giao

- [ ] Kiểm thử toàn bộ luồng người cung cấp dịch vụ: hồ sơ → kỹ năng/giá → lịch rảnh → nhận đơn → thực hiện ca → nhật ký.
- [ ] Kiểm thử KYC chưa duyệt, hồ sơ bị từ chối, lịch trùng, đơn bị hủy và người dùng không có quyền.
- [ ] Kiểm tra hiển thị trên mobile và desktop.
- [ ] Ghi rõ các tính năng chưa hoàn thành hoặc chỉ là giao diện mẫu.
- [ ] Hoàn thiện Pull Request, xử lý review và tài liệu hướng dẫn sử dụng.

**Đầu ra cuối:** Module Người giữ trẻ/Gia sư được tích hợp, có kiểm thử và sẵn sàng demo.

---

## 3.4. Hoàng Việt Trung – Laravel Filament Admin, quản trị hệ thống và QA

### A. Kiểm tra và thiết lập Filament

- [ ] Kiểm tra phiên bản Laravel/PHP và trạng thái package Filament bằng Composer.
- [ ] Nếu Filament chưa được cài, trao đổi trưởng nhóm trước khi cài đặt để tránh xung đột phiên bản Laravel/PHP.
- [ ] Xác định đường dẫn panel admin và cách đăng nhập.
- [ ] Tách rõ bảng `public.users` (quản trị viên Laravel/Filament) với `public.nguoi_dung` (phụ huynh/người giữ trẻ).
- [ ] Cấu hình quyền truy cập panel ở server; không chỉ dựa vào việc ẩn link admin.
- [ ] Thống nhất các vai trò admin thực tế với trưởng nhóm. Chỉ tạo các vai trò như Super Admin/Admin/Moderator/Finance khi dự án có quy tắc quyền rõ ràng.

**Đầu ra:** Filament hoạt động, đăng nhập quản trị an toàn và tách biệt với Supabase Auth người dùng thông thường.

### B. Dashboard quản trị

- [ ] Xây dựng dashboard tổng quan.
- [ ] Hiển thị số tài khoản, phụ huynh, người giữ trẻ, đơn đặt lịch và trạng thái KYC.
- [ ] Hiển thị thống kê theo dữ liệu thực từ database, không hard-code số liệu.
- [ ] Có bộ lọc thời gian nếu phù hợp và không làm truy vấn quá nặng.
- [ ] Kiểm tra các thống kê không hiển thị thông tin nhạy cảm không cần thiết.

**Đầu ra:** Dashboard quản trị đọc số liệu thực tế.

### C. Quản lý tài khoản và hồ sơ

- [ ] Tạo Resource quản lý tài khoản admin trong `users` theo quyền được cấp.
- [ ] Tạo Resource xem/quản lý tài khoản ứng dụng `nguoi_dung`.
- [ ] Tạo màn hình hồ sơ phụ huynh và người giữ trẻ; ưu tiên tra cứu, lọc và khóa/mở khóa theo quy tắc nghiệp vụ.
- [ ] Không cho admin thông thường tự nâng quyền lên Super Admin.
- [ ] Có xác nhận trước hành động khóa tài khoản hoặc thao tác ảnh hưởng dữ liệu.
- [ ] Ghi lại người thực hiện và thời gian với các thao tác quản trị quan trọng nếu schema/log hiện tại hỗ trợ.

**Đầu ra:** Admin quản lý được tài khoản và hồ sơ qua Filament.

### D. Quản lý KYC và danh mục

- [ ] Tạo Resource quản lý trạng thái KYC của người giữ trẻ/gia sư.
- [ ] Cho phép xem thông tin/chứng từ theo quyền; chỉ lấy tệp qua signed URL hoặc cơ chế truy cập private đã thống nhất.
- [ ] Thực hiện duyệt/từ chối KYC theo luồng có lý do và cập nhật trạng thái hợp lệ.
- [ ] Tạo Resource danh mục kỹ năng: thêm, sửa, bật/tắt theo quyền.
- [ ] Kiểm tra các danh mục đang được hồ sơ sử dụng trước khi ngừng hoặc thay đổi.
- [ ] Không đưa đường dẫn công khai tới giấy tờ cá nhân lên giao diện.

**Đầu ra:** Quy trình duyệt KYC và quản lý danh mục có thể thao tác được.

### E. Quản lý đơn, giao dịch, phản hồi và nội dung quản trị

- [ ] Tạo trang tra cứu đơn đặt lịch và xem lịch sử trạng thái.
- [ ] Tạo trang tra cứu giao dịch thanh toán; nếu thanh toán chưa tích hợp thật, hiển thị rõ là dữ liệu mô phỏng.
- [ ] Tạo trang xem đánh giá/phản hồi và lọc nội dung cần xử lý.
- [ ] Tạo trang tra cứu thông báo/hội thoại khi được phân quyền và cần cho MVP.
- [ ] Không tự chỉnh trực tiếp trạng thái đơn trái quy trình; thao tác admin phải có quy tắc và audit phù hợp.
- [ ] Nếu không đủ thời gian, ưu tiên tra cứu và quản lý an toàn các module trọng yếu trước khi làm biểu đồ nâng cao.

**Đầu ra:** Trang quản trị có thể giám sát các hoạt động chính của hệ thống.

### F. Kiểm thử chất lượng và bàn giao

- [ ] Viết checklist kiểm thử quyền admin theo vai trò.
- [ ] Kiểm thử người không đăng nhập không thể truy cập panel.
- [ ] Kiểm thử admin không đủ quyền không thể mở chức năng hoặc sửa dữ liệu ngoài phạm vi.
- [ ] Kiểm thử danh sách, bộ lọc, tìm kiếm, form validate và thao tác xóa/ngừng hoạt động.
- [ ] Phối hợp trưởng nhóm kiểm thử toàn bộ luồng tích hợp từ frontend đến database.
- [ ] Viết tài liệu đăng nhập, mô tả các mục quản trị và quyền tương ứng.
- [ ] Hoàn thiện Pull Request và sửa các lỗi phát hiện trong nghiệm thu.

**Đầu ra cuối:** Trang quản trị Filament có phân quyền, quản lý được dữ liệu chính và có checklist QA.

---

# 4. Kế hoạch triển khai theo giai đoạn đến cuối dự án

> Các giai đoạn dưới đây là thứ tự phụ thuộc. Nhóm có thể làm song song các phần giao diện sau khi API contract được thống nhất. Không gắn ngày cố định vì thời hạn nộp bài chưa được cung cấp.

| Giai đoạn | Trưởng nhóm | Trung Cần | Hồng Phúc | Việt Trung | Điều kiện chuyển giai đoạn |
|---|---|---|---|---|---|
| **1. Rà soát và chốt phạm vi** | Kiểm tra repo, database, API, xác định MVP | Liệt kê màn hình phụ huynh | Liệt kê màn hình người giữ trẻ | Kiểm tra Filament và phạm vi admin | Có backlog, sơ đồ và API contract bản đầu |
| **2. Nền tảng và xác thực** | Hoàn thiện middleware, API nền, dữ liệu demo | Tích hợp đăng nhập và layout phụ huynh | Tích hợp layout/dashboard người giữ trẻ | Thiết lập panel và quyền admin | Ba nhóm tài khoản được phân luồng đúng |
| **3. Hồ sơ và tìm kiếm** | API danh mục, hồ sơ, bộ lọc, hồ sơ trẻ | Trang danh sách, chi tiết, quản lý trẻ | Hồ sơ, kỹ năng, giá và lịch rảnh | Quản lý tài khoản, danh mục, KYC | Có thể tạo/cập nhật hồ sơ và tìm kiếm bằng API thật |
| **4. Đặt lịch và vận hành** | API đặt lịch, trạng thái, lịch sử, nhật ký | Luồng tạo và theo dõi đơn | Nhận/từ chối đơn, lịch làm, nhật ký | Tra cứu đơn và trạng thái trong admin | Một đơn đi được từ phụ huynh tới người cung cấp dịch vụ |
| **5. Hoàn thiện module phụ trợ** | API đánh giá, thông báo, chat/thanh toán theo phạm vi | Giao diện đánh giá, thông báo, thanh toán/chat | Nhật ký, chat, đánh giá | Quản lý phản hồi, giao dịch, thống kê | Các module phụ trợ hoạt động hoặc được ghi rõ giới hạn |
| **6. Tích hợp và kiểm thử** | Review PR, sửa backend, kiểm thử bảo mật | Kiểm thử luồng phụ huynh, sửa UI | Kiểm thử luồng người giữ trẻ, sửa UI | Kiểm thử quyền và nghiệp vụ admin | Không còn lỗi blocker/critical |
| **7. Đóng gói, báo cáo và demo** | Release, hướng dẫn chạy, kịch bản demo | Chụp ảnh và mô tả chức năng phụ huynh | Chụp ảnh và mô tả chức năng người giữ trẻ | Tài liệu admin, checklist test | Có bản chạy ổn định, báo cáo và phân công/đóng góp |

---

# 5. Quy trình GitHub và làm việc trong VS Code

## 5.1. Quy ước nhánh

- `main`: bản ổn định để nộp/demo.
- `develop`: nhánh tích hợp chung.
- `feature/backend-core`: backend nền tảng và xác thực.
- `feature/backend-booking-api`: nghiệp vụ đặt lịch.
- `feature/frontend-parent`: giao diện phụ huynh.
- `feature/frontend-caregiver`: giao diện người giữ trẻ/gia sư.
- `feature/admin-filament`: trang quản trị Filament.
- Có thể tạo nhánh `bugfix/...` khi sửa lỗi.

## 5.2. Quy trình mỗi thành viên

```bash
# Cập nhật nhánh tích hợp
 git switch develop
 git pull origin develop

# Tạo nhánh làm việc riêng (đổi tên theo nhiệm vụ)
 git switch -c feature/ten-nhiem-vu

# Sau khi hoàn thành và tự kiểm tra
 git status
 git add .
 git commit -m "feat: mô tả chức năng đã làm"
 git push -u origin feature/ten-nhiem-vu
```

Sau đó tạo Pull Request từ nhánh feature vào `develop`, mô tả chức năng, cách kiểm thử, ảnh chụp giao diện (nếu có), file/schema bị ảnh hưởng và các điểm còn thiếu. Trưởng nhóm review trước khi merge.

## 5.3. Quy tắc commit gợi ý

- `feat:` thêm chức năng.
- `fix:` sửa lỗi.
- `docs:` cập nhật tài liệu.
- `test:` thêm/sửa kiểm thử.
- `refactor:` tái cấu trúc không đổi chức năng.
- `chore:` cấu hình/công việc kỹ thuật.

---

# 6. Tiêu chí nghiệm thu chung (Definition of Done)

Một chức năng chỉ được coi là hoàn thành khi đáp ứng đủ các điều kiện phù hợp:

- [ ] Có giao diện hoặc API đúng với phạm vi đã thống nhất.
- [ ] Dữ liệu lấy từ API/database thật; không còn dữ liệu mock vô tình xuất hiện trong bản demo.
- [ ] Có kiểm tra dữ liệu đầu vào ở frontend và backend; backend là lớp kiểm tra cuối cùng.
- [ ] Có xác thực và phân quyền; người dùng không truy cập chéo dữ liệu của người khác.
- [ ] Có xử lý trạng thái tải, lỗi, dữ liệu rỗng và thao tác thành công.
- [ ] Không làm lộ token, mật khẩu, service role key hoặc thông tin nhạy cảm.
- [ ] Đã tự kiểm thử và ghi cách tái hiện lỗi còn tồn tại.
- [ ] Code đã được push lên nhánh feature và tạo Pull Request.
- [ ] Đã được review, merge vào `develop` và kiểm tra lại sau merge.
- [ ] Tài liệu/API contract được cập nhật nếu có thay đổi.

### Mức độ lỗi khi nghiệm thu

- **Blocker:** Không chạy được hệ thống hoặc không thể thực hiện luồng chính.
- **Critical:** Lỗi phân quyền, lộ dữ liệu, sai dữ liệu nghiệp vụ nghiêm trọng hoặc đặt lịch sai.
- **Major:** Chức năng chính không hoạt động trong một số trường hợp thông thường.
- **Minor:** Lỗi giao diện hoặc trải nghiệm không ngăn cản luồng chính.

Chỉ phát hành/nộp bản cuối khi không còn lỗi Blocker/Critical chưa xử lý. Các lỗi Minor còn lại phải được ghi nhận.

---

# 7. Kịch bản kiểm thử tích hợp bắt buộc

1. **Đăng nhập và phân quyền:** Phụ huynh, người giữ trẻ và admin đăng nhập đúng khu vực; người dùng không thể truy cập panel admin.
2. **Tìm kiếm:** Phụ huynh xem danh mục, tìm người giữ trẻ/gia sư, lọc và mở chi tiết hồ sơ.
3. **Hồ sơ trẻ:** Phụ huynh A không thể đọc hoặc chỉnh sửa hồ sơ trẻ thuộc phụ huynh B.
4. **Đặt lịch:** Phụ huynh tạo yêu cầu; dữ liệu xuất hiện ở giao diện người giữ trẻ và trang admin.
5. **Xử lý đơn:** Người giữ trẻ xác nhận/từ chối; phụ huynh nhìn thấy trạng thái mới; lịch sử trạng thái được ghi nhận.
6. **Lịch rảnh:** Không cho tạo đơn trùng lịch đã bị chiếm hoặc ngày nghỉ theo quy tắc backend.
7. **Nhật ký ca:** Người không thuộc ca không thể xem hoặc thêm nhật ký.
8. **KYC:** Hồ sơ chưa xác minh không được hiển thị như đã xác minh; tài liệu KYC không thể truy cập công khai.
9. **Quản trị:** Admin đúng quyền có thể duyệt KYC và quản lý danh mục; tài khoản không đủ quyền không thể thực hiện.
10. **Lỗi hệ thống:** Kiểm tra token hết hạn, API lỗi, dữ liệu đầu vào sai, mạng chậm và dữ liệu rỗng.

---

# 8. Tài liệu và sản phẩm phải bàn giao cuối dự án

| Sản phẩm bàn giao | Người chịu trách nhiệm chính | Người phối hợp |
|---|---|---|
| Source code frontend phụ huynh | Nguyễn Lại Trung Cần | Trưởng nhóm |
| Source code frontend người giữ trẻ/gia sư | Dương Hồng Phúc | Trưởng nhóm |
| Source code Laravel API và cấu hình tích hợp | Trưởng nhóm | Cả nhóm |
| Trang quản trị Filament | Hoàng Việt Trung | Trưởng nhóm |
| Tài liệu kiến trúc và API contract | Trưởng nhóm | Cả nhóm |
| ERD, mô tả database và thay đổi schema (nếu có) | Trưởng nhóm | Việt Trung |
| Hướng dẫn cài đặt/chạy dự án | Trưởng nhóm | Cả nhóm |
| Kịch bản và kết quả kiểm thử | Việt Trung điều phối | Cả nhóm |
| Ảnh chụp màn hình, mô tả chức năng | Mỗi người phần mình | Cả nhóm |
| Báo cáo tổng kết, hạn chế, hướng phát triển | Trưởng nhóm điều phối | Cả nhóm |
| Kịch bản thuyết trình/demo | Trưởng nhóm điều phối | Cả nhóm |

### Cấu trúc tài liệu gợi ý trong repository

```text
web-ket-noi-cham-soc-tre/
├── backend/
│   └── laravel/
├── frontend/
├── docs/
│   ├── PHAN_CONG_NHIEM_VU_TOAN_DU_AN_4_THANH_VIEN.md
│   ├── ARCHITECTURE.md
│   ├── API_CONTRACT.md
│   ├── DATABASE.md
│   ├── TEST_PLAN.md
│   ├── USER_GUIDE.md
│   └── DEMO_SCRIPT.md
└── README.md
```

---

# 9. Mẫu cập nhật tiến độ hàng tuần

Mỗi thành viên cập nhật theo mẫu sau trong nhóm chat hoặc GitHub Project:

```text
THÀNH VIÊN:
MODULE PHỤ TRÁCH:

1. ĐÃ HOÀN THÀNH:
- [ ] ...

2. ĐANG THỰC HIỆN:
- [ ] ...

3. CHƯA THỰC HIỆN:
- [ ] ...

4. LINK BRANCH / PULL REQUEST:
- ...

5. LỖI HOẶC VƯỚNG MẮC:
- ...

6. CẦN THÀNH VIÊN KHÁC HỖ TRỢ:
- ...

7. KẾ HOẠCH TIẾP THEO:
- [ ] ...
```

---

# 10. Xác nhận phân công

| Thành viên | Phạm vi đã nhận | Xác nhận |
|---|---|---|
| Thành viên 1 – Trưởng nhóm | Kiến trúc, Backend, Supabase, tích hợp và phát hành | __________________ |
| Nguyễn Lại Trung Cần | Frontend Phụ huynh | __________________ |
| Dương Hồng Phúc | Frontend Người giữ trẻ/Gia sư | __________________ |
| Hoàng Việt Trung | Laravel Filament Admin và QA | __________________ |

**Nguyên tắc cuối cùng:** Mỗi thành viên chịu trách nhiệm đến khi module của mình được tích hợp vào `develop`, kiểm thử đạt và tài liệu bàn giao hoàn chỉnh; không kết thúc nhiệm vụ chỉ vì đã viết xong giao diện hoặc code trên máy cá nhân.
