# CARENEST PROJECT SKILLS

## 1. Mục đích và phạm vi

Tài liệu này là bộ luật chung khi phát triển, review và tích hợp dự án CareNest - nền tảng kết nối phụ huynh với người giữ trẻ, gia sư và người hướng dẫn kỹ năng cho trẻ nhỏ.

Mọi thành viên phải đọc tài liệu này trước khi tạo tính năng mới. Khi code hiện tại, API contract, schema SQL và tài liệu có mâu thuẫn, phải dừng tích hợp phần bị ảnh hưởng và trao đổi với trưởng nhóm; không tự đoán hoặc âm thầm đổi hành vi.

## 2. Bối cảnh kỹ thuật bắt buộc

| Tầng | Công nghệ và quy ước |
|---|---|
| Frontend | Next.js 16, React 19, TypeScript, App Router, Tailwind CSS v4 |
| API/backend | Laravel 13, PHP >= 8.3, REST API, validation và JSON response |
| Admin | Laravel Filament 5, Livewire 4 |
| Database | PostgreSQL trên Supabase, schema nghiệp vụ gồm 22 bảng |
| Authentication | Supabase Auth và access token/JWT |
| Storage | Supabase Storage; KYC và dữ liệu riêng tư phải ở bucket private |
| Git | GitHub; `main` ổn định, `develop` tích hợp |

Luồng hệ thống chuẩn:

```text
Browser -> Next.js/React -> Laravel REST API -> PostgreSQL/Supabase
                                      -> Supabase Storage
Supabase Auth cung cấp danh tính; Laravel kiểm tra token và vai trò nghiệp vụ.
Filament là khu vực admin riêng, dùng tài khoản Laravel trong public.users.
```

## 3. Phân công và ranh giới sở hữu

### 3.1. Trưởng nhóm - kiến trúc, backend và tích hợp

- Sở hữu API, middleware xác thực/ủy quyền, nghiệp vụ đặt lịch, database, Storage, bảo mật và bản release.
- Duy trì API contract, kiến trúc, danh sách MVP và trạng thái tích hợp.
- Review các thay đổi ảnh hưởng schema, trạng thái nghiệp vụ, quyền truy cập hoặc dữ liệu nhạy cảm.
- Chịu trách nhiệm cuối cùng về tích hợp FE, BE, admin và kiểm thử end-to-end.

### 3.2. Nguyễn Lại Trung Cần - Frontend phụ huynh

- Sở hữu luồng tìm kiếm, xem hồ sơ người giữ trẻ, quản lý trẻ, đặt lịch, theo dõi đơn, nhật ký và đánh giá.
- Không tự sửa backend, schema hoặc quy tắc trạng thái đơn khi chưa thống nhất API contract.
- Phải xử lý đầy đủ loading, lỗi, rỗng, thành công, responsive và quyền truy cập.

### 3.3. Dương Hồng Phúc - Frontend người giữ trẻ/gia sư

- Sở hữu hồ sơ, kỹ năng, giá dịch vụ, lịch rảnh, yêu cầu đặt lịch, ca làm, nhật ký và thu nhập trong phạm vi MVP.
- Không tự thay đổi quy tắc KYC, trạng thái đơn, quyền xem hồ sơ gia đình hoặc dữ liệu nhạy cảm.
- Backend là nguồn quyết định cuối cùng đối với lịch trùng, quyền và trạng thái đơn.

### 3.4. Hoàng Việt Trung - Filament admin và QA quản trị

- Sở hữu dashboard, quản lý admin/user, KYC, danh mục, đơn, phản hồi và checklist quyền admin.
- Quyền admin phải được kiểm tra ở server/Filament, không chỉ ẩn nút trên giao diện.
- Không tự nâng quyền, xem file private hoặc sửa trạng thái nghiệp vụ trái quy trình.

### 3.5. Trách nhiệm chung

- Mỗi thành viên viết và chạy kiểm thử cho module mình phụ trách.
- Mỗi tính năng phải có trạng thái: `Chưa làm`, `Đang làm`, `Chờ review`, `Đã tích hợp`, `Đã kiểm thử`.
- Người tạo thay đổi chịu trách nhiệm xử lý lỗi do thay đổi đó gây ra và cập nhật tài liệu liên quan.

## 4. Luật dữ liệu, schema và bảo mật

1. Không tự ý đổi cấu trúc 22 bảng nghiệp vụ trên Supabase.
2. Thay đổi schema phải được trưởng nhóm duyệt, cập nhật `database/schema_v2_final.sql`, DBML/ERD và tài liệu liên quan trước khi chạy.
3. Không chạy `php artisan migrate` trên database Supabase đang sử dụng nếu chưa có kế hoạch migration được duyệt. Schema nghiệp vụ hiện được quản lý bằng SQL.
4. Không commit `.env`, `.env.local`, mật khẩu, access token, service role key, private storage key hoặc dữ liệu cá nhân thật.
5. Không dùng Supabase `service_role` key trong trình duyệt. FE chỉ dùng biến `NEXT_PUBLIC_*` được phép; secret chỉ ở server.
6. Không dùng dữ liệu trẻ em, CCCD, bằng cấp hoặc KYC thật để demo. Dùng dữ liệu giả lập và file mẫu không chứa thông tin thật.
7. Không trả về email, số điện thoại, địa chỉ chi tiết, giấy tờ KYC, thông tin ngân hàng hoặc dữ liệu nội bộ nếu endpoint không cần.
8. KYC, ảnh nhật ký, file trò chuyện và tài liệu riêng tư phải nằm trong private bucket. Chỉ cấp signed URL có thời hạn ngắn cho người có quyền.
9. Mọi truy vấn ghi dữ liệu phải xác minh ownership ở backend. Không tin `user_id`, `parent_id`, `caregiver_id` hoặc role do FE gửi lên.
10. Dữ liệu nhạy cảm của trẻ, đặc biệt dị ứng và lưu ý y tế, chỉ được hiển thị cho phụ huynh và người được phân công đúng ca.
11. Các thao tác quản trị ảnh hưởng tài khoản, KYC, danh mục hoặc trạng thái đơn phải có xác nhận và audit/log nếu schema hỗ trợ.

## 5. Quy tắc backend Laravel và API

### 5.1. Xác thực và phân quyền

- Endpoint riêng tư phải kiểm tra `Authorization: Bearer <access_token>`.
- `ValidateSupabaseToken` xác thực token với Supabase Auth và lấy `auth_id`.
- Ánh xạ `auth_id` sang `nguoi_dung.auth_id`; không dùng email làm khóa nhận diện.
- `EnsureApplicationRole` phải kiểm tra hồ sơ tồn tại, `trang_thai` đang hoạt động và `vai_tro` phù hợp.
- Các role ứng dụng chính: `PHU_HUYNH` và `NGUOI_GIU_TRE`.
- Tài khoản admin Filament ở `public.users` tách biệt với người dùng ứng dụng ở `public.nguoi_dung`.
- Không coi việc ẩn route/link ở FE là cơ chế bảo mật.

### 5.2. API contract

Trước khi FE tích hợp, endpoint phải được ghi rõ:

- Method, URL, yêu cầu đăng nhập và role.
- Request params/body, kiểu dữ liệu, giá trị cho phép và validation.
- Response thành công, tên field, kiểu dữ liệu và phân trang nếu có.
- Mã lỗi và thông báo cho `401`, `403`, `404`, `409`, `422`, `500`/`503`.
- Quy tắc ownership, trạng thái nghiệp vụ và dữ liệu được phép trả về.

Response phải nhất quán, ưu tiên dạng:

```json
{
  "message": "Mô tả kết quả",
  "data": {},
  "count": 0
}
```

- Không trả response thành công giả khi database/API lỗi.
- Không nuốt exception hoặc trả mảng rỗng như thể không có dữ liệu nếu request thất bại.
- Log lỗi server đủ ngữ cảnh nhưng không ghi token, mật khẩu, file KYC hoặc dữ liệu nhạy cảm.
- Danh sách phải có lọc, sắp xếp, phân trang hoặc giới hạn hợp lý; không tải toàn bộ dữ liệu không cần thiết.
- Dùng transaction cho thao tác nhiều bước như tạo đơn và dữ liệu thanh toán liên quan.
- Backend quyết định cuối cùng về lịch trùng, giá, tiền cọc, ownership, quyền và chuyển trạng thái.

### 5.3. Nghiệp vụ chính

- Chỉ hiển thị người giữ trẻ có tài khoản hoạt động và đủ điều kiện KYC theo quy tắc đã thống nhất.
- Không cho đặt lịch với người giữ trẻ không đủ điều kiện, gói giá ngừng hoạt động hoặc thời gian không hợp lệ.
- Không cho ghi đè ca đã xác nhận; xử lý xung đột ở backend, không chỉ cảnh báo ở FE.
- Lưu snapshot tên gói, loại dịch vụ và đơn giá tại thời điểm đặt lịch nếu schema hỗ trợ.
- Các chuyển trạng thái đơn phải có danh sách trạng thái hợp lệ và kiểm tra trạng thái hiện tại.
- Từ chối/hủy phải lưu lý do khi quy trình yêu cầu.
- Nhật ký ca chỉ do người được phân công hoặc role được cấp quyền tạo/xem.
- Thanh toán chưa tích hợp thật phải hiển thị rõ là mô phỏng, không được biểu diễn như giao dịch thành công.

### 5.4. Filament

- Dùng Resource/Page/Table/Form theo cấu trúc hiện có, không dồn toàn bộ logic vào view.
- Dashboard lấy số liệu thật từ database, không hard-code.
- Không cho admin thường tự nâng quyền thành `SUPER_ADMIN`.
- Tài liệu private chỉ mở qua signed URL hoặc cơ chế private đã được duyệt.
- Các hành động duyệt/từ chối KYC phải có lý do và cập nhật trạng thái hợp lệ.
- Trước khi tắt danh mục, kiểm tra dữ liệu đang tham chiếu.

## 6. Quy tắc frontend Next.js/React/TypeScript

### 6.1. Kiến trúc và dữ liệu

- Dùng App Router và giữ ranh giới Server Component/Client Component rõ ràng.
- Dùng `frontend/lib/api.ts` hoặc helper dùng chung để gọi API; không lặp logic lấy session/token ở từng page.
- Dùng `frontend/lib/supabase/client.ts` cho browser và `frontend/lib/supabase/server.ts` cho server.
- Không truy cập secret server-only từ client component.
- Khai báo interface/type cho request và response; không dùng `any` để né lỗi kiểu.
- FE không tự suy diễn JSON hoặc trạng thái; cập nhật type theo API contract.
- Sau mutation phải xử lý thành công, lỗi, loading và đồng bộ dữ liệu hiển thị.
- Không coi `catch` rồi trả `[]` là xử lý lỗi nếu API không khả dụng; phải hiển thị trạng thái lỗi hoặc thông báo phù hợp.

### 6.2. Bảo vệ route và quyền

- Route parent chỉ dành cho `PHU_HUYNH`; route caregiver chỉ dành cho `NGUOI_GIU_TRE`.
- RoleGuard chỉ cải thiện UX; backend vẫn phải kiểm tra quyền cho mọi request riêng tư.
- Khi hết session/token, đưa người dùng về luồng đăng nhập và thông báo rõ nguyên nhân.
- Không hiển thị thông tin gia đình, dị ứng, địa chỉ hoặc nhật ký nếu user không có quyền.

### 6.3. UI/UX

- Giao diện phải ấm áp, rõ ràng, dễ dùng cho phụ huynh trung niên/lớn tuổi.
- Nút và vùng chạm chính tối thiểu `48px` (`h-12`); label rõ nghĩa, không chỉ dùng icon.
- Body text tối thiểu `16px`; tránh font quá mảnh và tương phản thấp.
- Dùng design tokens hiện có: teal làm primary, orange cho accent, slate cho nền/chữ, green cho success, rose/red cho danger.
- Dùng `rounded-xl` cho input/button và `rounded-2xl`/`rounded-3xl` cho card/modal; ưu tiên border và shadow nhẹ.
- Mỗi màn hình phải có trạng thái loading, lỗi, không có dữ liệu, thành công và thao tác đang xử lý.
- Form phải có label phía trên, đánh dấu bắt buộc, validation tại chỗ và thông báo lỗi dễ hiểu.
- Cảnh báo dị ứng/y tế phải nổi bật, dễ đọc và không được ẩn sau tooltip.
- Responsive cho mobile và desktop; không để bảng, form hoặc modal tràn màn hình.
- Không hard-code số liệu, trạng thái, giá tiền hoặc nội dung đáng lẽ lấy từ API.

## 7. Git, review và quy trình tích hợp

1. Không commit trực tiếp lên `main`.
2. Tạo nhánh theo phạm vi, ví dụ:
   - `feature/backend-core`
   - `feature/backend-booking-api`
   - `feature/frontend-parent`
   - `feature/frontend-caregiver`
   - `feature/admin-filament`
3. Đồng bộ từ `develop` trước khi mở Pull Request.
4. Commit nhỏ, mô tả đúng mục đích; không trộn refactor lớn hoặc file sinh tự động vào tính năng.
5. Pull Request phải nêu phạm vi, API/schema ảnh hưởng, cách kiểm thử, ảnh UI nếu có và việc cần migration/config.
6. Không merge khi còn lỗi build/type/lint/test hoặc conflict chưa được hiểu rõ.
7. Mọi thay đổi API phải cập nhật contract; mọi thay đổi UI lớn phải đối chiếu `design.md`.
8. Không commit `vendor`, `node_modules`, `.next`, log, database local, file KYC hoặc file môi trường.

## 8. Kiểm thử bắt buộc

### Backend và API

- Token hợp lệ, thiếu, hết hạn và không hợp lệ.
- Hồ sơ ứng dụng chưa tồn tại, tài khoản bị khóa và sai role.
- Ownership: truy cập/sửa dữ liệu của user khác phải bị từ chối.
- Validation dữ liệu thiếu/sai kiểu/sai enum.
- Không tìm thấy tài nguyên và xung đột lịch.
- Chuyển trạng thái đơn hợp lệ và không hợp lệ.
- KYC pending/verified/rejected, signed URL và quyền admin.
- Database/API/Storage tạm thời không khả dụng phải trả lỗi rõ ràng.

### Frontend

- Đăng ký, xác nhận email, đăng nhập, đăng xuất và hết session.
- Parent: tìm kiếm -> xem hồ sơ -> chọn trẻ -> đặt lịch -> theo dõi -> đánh giá.
- Caregiver: hồ sơ/KYC -> kỹ năng/giá -> lịch rảnh -> xử lý đơn -> ca làm -> nhật ký.
- Admin: dashboard -> tài khoản -> KYC -> danh mục -> tra cứu đơn.
- Loading, empty, error, success, double-submit và responsive mobile/desktop.
- Không lộ dữ liệu private trong UI, URL, log trình duyệt hoặc response không cần thiết.

Lệnh kiểm tra tối thiểu:

```powershell
# Frontend
cd frontend
npm run lint
npm run build

# Backend
cd backend/laravel
php artisan test
```

Không chạy migration production như một bước kiểm thử. Dùng schema/test database hoặc môi trường được phê duyệt.

## 9. Definition of Done

Một tính năng chỉ được coi là hoàn thành khi:

- Đúng phạm vi MVP và đúng owner.
- API contract, quyền, ownership và dữ liệu trả về đã được thống nhất.
- Có validation ở server; FE có phản hồi lỗi và trạng thái tải.
- Không làm lộ secret hoặc dữ liệu riêng tư.
- Có kiểm thử phù hợp và đã chạy lint/build/test liên quan.
- Đã kiểm tra mobile/desktop nếu có UI.
- Không phá schema hoặc trạng thái nghiệp vụ hiện có.
- Đã review, tích hợp vào `develop` và ghi rõ phần chưa hoàn thành/mô phỏng.

## 10. Tài liệu tham chiếu

- [README.md](./README.md): tổng quan, kiến trúc, cấu trúc và stack.
- [PHAN_CONG_NHIEM_VU_TOAN_DU_AN_4_THANH_VIEN.md](./PHAN_CONG_NHIEM_VU_TOAN_DU_AN_4_THANH_VIEN.md): phân công và đầu ra từng thành viên.
- [design.md](./design.md): design system và chuẩn UI/UX.
- [DATABASE_SETUP.md](./DATABASE_SETUP.md): thiết lập PostgreSQL/Supabase, Auth và Storage.
- [database/schema_v2_final.sql](./database/schema_v2_final.sql): schema SQL chuẩn.
- [database/rls_policies.sql](./database/rls_policies.sql): chính sách RLS.

