# PHÂN CÔNG CÔNG VIỆC DỰ ÁN

## 1. Thông tin chung

- **Tên đề tài:** Xây dựng hệ thống Website kết nối Phụ huynh và Người giữ trẻ kết hợp Gia sư, Hướng dẫn kỹ năng.
- **Repository:** https://github.com/jovee112/web-ket-noi-cham-soc-tre
- **Nhánh tích hợp:** `develop`
- **Nhánh ổn định:** `main`
- **Công nghệ:** Next.js, React, Tailwind CSS, Laravel REST API, Laravel Filament, PostgreSQL trên Supabase, Supabase Auth và Supabase Storage.

> Đây là kế hoạch phân công ban đầu. Phạm vi, hạn hoàn thành và mức độ ưu tiên nên được cả nhóm thống nhất và cập nhật khi cần.

## 2. Phân công theo thành viên

### Thành viên 1 — Trưởng nhóm / System Architect / Backend Core

**Phụ trách chính:** kiến trúc hệ thống, Backend Laravel, tích hợp và kiểm soát chất lượng.

**Công việc cụ thể**
1. Duy trì kiến trúc tổng thể và thống nhất cách Frontend gọi Laravel REST API.
2. Quản lý repository GitHub, nhánh `develop`, review Pull Request và điều phối tích hợp.
3. Hoàn thiện API dùng chung: health check, danh mục kỹ năng, xác thực access token Supabase và các API nền tảng cần thiết.
4. Xây dựng Backend cho quy trình đặt lịch:
   - Kiểm tra dữ liệu đầu vào và trạng thái tài khoản.
   - Kiểm tra lịch rảnh và lịch nghỉ của người giữ trẻ.
   - Ngăn đặt lịch trùng bằng xử lý giao dịch cơ sở dữ liệu phù hợp.
   - Lưu trạng thái đơn và lịch sử thay đổi trạng thái.
5. Xây dựng cơ chế cấp quyền truy cập tệp riêng tư bằng Signed URL khi cần.
6. Thống nhất hợp đồng API với Frontend: endpoint, HTTP method, request, response và mã lỗi.
7. Kiểm thử tích hợp Backend, sửa lỗi và hỗ trợ thành viên xử lý vấn đề kỹ thuật.

**Sản phẩm bàn giao**
- API có thể chạy và được kiểm tra bằng công cụ gọi API.
- Tài liệu endpoint và ví dụ request/response.
- Xử lý đặt lịch và kiểm soát dữ liệu phía máy chủ.
- Pull Request được review và thay đổi được tích hợp vào `develop`.

### Thành viên 2 — Nguyễn Lại Trung Cần / Frontend Phụ huynh

**Phụ trách chính:** giao diện và trải nghiệm sử dụng dành cho phụ huynh bằng Next.js.

**Công việc cụ thể**
1. Xây dựng bố cục, điều hướng và giao diện responsive cho phân hệ phụ huynh.
2. Xây dựng giao diện đăng nhập/đăng ký theo luồng Supabase Auth đã thống nhất.
3. Xây dựng màn hình hồ sơ phụ huynh và quản lý thông tin trẻ nhỏ.
4. Xây dựng trang tìm kiếm người giữ trẻ:
   - Hiển thị danh sách và thông tin cơ bản.
   - Lọc theo kỹ năng và địa bàn khi API hỗ trợ.
   - Hiển thị trạng thái rỗng, đang tải và lỗi API.
5. Xây dựng trang chi tiết người giữ trẻ, thông tin kỹ năng, kinh nghiệm và đánh giá khi có dữ liệu.
6. Xây dựng giao diện chọn thời gian và gửi yêu cầu đặt lịch theo hợp đồng API.
7. Kiểm tra giao diện trên các kích thước màn hình và xử lý lỗi hiển thị.

**Sản phẩm bàn giao**
- Các trang và thành phần UI của phân hệ phụ huynh.
- Kết nối API thực tế, không chỉ dùng dữ liệu giả trong bản bàn giao.
- Trạng thái loading/empty/error cho các màn hình lấy dữ liệu.
- Hướng dẫn chạy và mô tả chức năng đã hoàn thành.

### Thành viên 3 — Dương Hồng Phúc / Frontend Người giữ trẻ và Real-time

**Phụ trách chính:** giao diện người giữ trẻ và phối hợp chức năng thời gian thực.

**Công việc cụ thể**
1. Xây dựng bố cục và điều hướng cho phân hệ người giữ trẻ.
2. Xây dựng màn hình hồ sơ chuyên môn: giới thiệu, kinh nghiệm, địa bàn và kỹ năng.
3. Xây dựng giao diện khai báo kỹ năng, mức độ và kinh nghiệm theo dữ liệu Backend hỗ trợ.
4. Xây dựng màn hình lịch rảnh theo tuần và giao diện cập nhật lịch.
5. Xây dựng giao diện xem yêu cầu đặt lịch, chi tiết đơn và cập nhật trạng thái nếu được phân quyền.
6. Xây dựng nhật ký ca làm: xem thông tin ca, ghi nội dung và hiển thị tệp đính kèm khi API hỗ trợ.
7. Phối hợp với trưởng nhóm để thống nhất xác thực, quyền truy cập dữ liệu và tích hợp tính năng thời gian thực.
8. Kiểm tra các trạng thái chưa có dữ liệu, đang tải và lỗi.

**Sản phẩm bàn giao**
- Các trang và thành phần UI của phân hệ người giữ trẻ.
- Kết nối API theo hợp đồng đã thống nhất.
- Các luồng lịch rảnh, yêu cầu đặt lịch và nhật ký ca được kiểm tra.
- Ghi rõ tính năng thời gian thực đã hoàn thành và phần còn phụ thuộc Backend.

### Thành viên 4 — Hoàng Việt Trung / Admin Dashboard và Tester

**Phụ trách chính:** giao diện quản trị bằng Laravel Filament và kiểm thử.

**Công việc cụ thể**
1. Xây dựng Admin Dashboard bằng Laravel Filament.
2. Xây dựng chức năng quản lý tài khoản và trạng thái tài khoản theo quyền quản trị.
3. Xây dựng màn hình xem và duyệt hồ sơ xác thực (KYC): danh sách, chi tiết, trạng thái và lý do từ chối nếu nghiệp vụ hỗ trợ.
4. Xây dựng chức năng quản lý danh mục kỹ năng.
5. Xây dựng màn hình quản lý dữ liệu hoặc đơn đặt lịch cần thiết theo phạm vi đã thống nhất.
6. Kiểm tra phân quyền quản trị; không để người dùng thông thường truy cập chức năng admin.
7. Lập danh sách kiểm thử cho API và luồng nghiệp vụ chính.
8. Ghi nhận lỗi theo mẫu: bước tái hiện, kết quả thực tế, kết quả mong đợi và mức độ ảnh hưởng.
9. Phối hợp với trưởng nhóm kiểm thử hồi quy sau khi tích hợp.

**Sản phẩm bàn giao**
- Các trang quản trị và tài nguyên Filament.
- Kiểm tra phân quyền các thao tác quản trị.
- Danh sách test case, kết quả kiểm thử và danh sách lỗi.
- Báo cáo chức năng đạt/chưa đạt trước khi nghiệm thu.

## 3. Quy tắc phối hợp

- **Backend là nguồn xác thực nghiệp vụ:** Frontend không tự quyết định quyền truy cập, trạng thái KYC hoặc tính hợp lệ của đơn đặt lịch.
- Không tự ý đổi cấu trúc API; nếu cần thay đổi request/response, hãy trao đổi với người phụ trách Backend.
- Không tự ý đổi schema Supabase. Thay đổi bảng, cột, constraint, RLS hoặc quan hệ cần được thống nhất và ghi lại trong tài liệu SQL.
- **Không chạy `php artisan migrate` trên database Supabase hiện có nếu chưa được trưởng nhóm xác nhận**, vì schema đã được tạo thủ công và có thể xung đột với migration mặc định.
- Không đưa `.env`, `frontend/.env.local`, access token, mật khẩu hoặc khóa bí mật lên GitHub. Chỉ commit file mẫu như `.env.example` với giá trị giả hoặc để trống.
- Tệp KYC và dữ liệu riêng tư phải được bảo vệ theo quyền truy cập; không chuyển bucket riêng tư thành public chỉ để tiện kiểm thử.
- Thành viên cần báo sớm khi bị chặn bởi API hoặc schema.

## 4. Quy trình GitHub

### Quy ước nhánh

- `main`: phiên bản ổn định đã được kiểm tra.
- `develop`: nhánh tích hợp chung.
- Mỗi thành viên tạo nhánh tính năng từ `develop`, ví dụ:
  - `feature/phu-huynh-booking`
  - `feature/bao-mau-daily-log`
  - `feature/admin-kyc`
  - `feature/backend-booking-api`

### Quy trình làm việc

1. Cập nhật `develop` trước khi bắt đầu:
   ```bash
   git switch develop
   git pull origin develop
   ```
2. Tạo nhánh tính năng:
   ```bash
   git switch -c feature/ten-chuc-nang
   ```
3. Chỉ sửa các file thuộc phạm vi được giao; commit theo từng phần nhỏ có ý nghĩa.
4. Đẩy nhánh lên GitHub:
   ```bash
   git push -u origin feature/ten-chuc-nang
   ```
5. Tạo Pull Request từ nhánh tính năng vào `develop`.
6. Mô tả chức năng, cách kiểm thử và các thay đổi API/schema; thêm ảnh giao diện nếu phù hợp.
7. Trưởng nhóm review, yêu cầu sửa nếu cần, rồi mới merge.
8. Không push trực tiếp lên `main`; ưu tiên Pull Request cho `develop`.
9. Sau khi merge, cập nhật nhánh làm việc từ `develop` trước khi bắt đầu tính năng tiếp theo.

## 5. Tiêu chí hoàn thành chức năng

- [ ] Đúng phạm vi và yêu cầu đã thống nhất.
- [ ] Có trạng thái loading, rỗng và lỗi cho giao diện lấy dữ liệu khi cần.
- [ ] API kiểm tra dữ liệu đầu vào và quyền truy cập phía máy chủ.
- [ ] Không làm lộ dữ liệu tài khoản khác hoặc tệp riêng tư.
- [ ] Đã kiểm thử luồng thành công và các trường hợp lỗi quan trọng.
- [ ] Không làm hỏng chức năng đã có.
- [ ] Code đã được commit lên nhánh tính năng và gửi Pull Request.
- [ ] Pull Request có mô tả và đã được review trước khi merge.

## 6. Báo cáo tiến độ

Mỗi thành viên cập nhật theo mẫu:

- **Đã hoàn thành:** chức năng cụ thể và link Pull Request/commit.
- **Đang làm:** công việc tiếp theo và dự kiến hoàn thành.
- **Đang bị chặn:** lỗi, API hoặc quyết định đang chờ.
- **Cần hỗ trợ:** người hoặc phân hệ cần phối hợp.

Trưởng nhóm điều phối phụ thuộc giữa Frontend và Backend, ưu tiên xử lý các vấn đề chặn tiến độ, review code và xác nhận bản tích hợp.

## 7. Lưu ý cuối

Tài liệu này là bản phân công làm việc ban đầu. Các chức năng chi tiết, thời hạn và mức độ ưu tiên cần được nhóm thống nhất; không mặc định một chức năng đã hoàn thành chỉ vì đã có giao diện.
