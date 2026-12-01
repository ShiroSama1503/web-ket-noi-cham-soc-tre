// Dữ liệu từng sơ đồ. Tên khóa = tên file PNG xuất ra.
const DIAGRAMS = {};

// ===================== KIẾN TRÚC =====================
DIAGRAMS['01-kien-truc-tong-quan'] = () => {
  const W = 1500, H = 975;
  const s = newSvg(W, H);
  title(s, W, 'Mô hình kiến trúc tổng quan của CareNest');

  box(s, 420, 58, 660, 70, 'Người dùng — trình duyệt web (máy tính, điện thoại)',
    'Phụ huynh  ·  Người giữ trẻ / Gia sư  ·  Quản trị viên', { fill: C.white });
  box(s, 470, 202, 560, 78, 'Cổng vào (reverse proxy)',
    'Chứng chỉ TLS · chỉ mở HTTPS ra Internet · chuyển tiếp theo đường dẫn', { fill: '#fff7ed', stroke: '#c2410c' });

  band(s, 40, 300, 1115, 655, '', { dash: '7 5', fill: 'none', stroke: C.line });
  txt(s, 60, 935, 'VÙNG MÁY CHỦ — mạng nội bộ, không truy cập trực tiếp từ Internet', { size: 13, weight: 700, anchor: 'start' });

  band(s, 60, 345, 1075, 165, 'LỚP 1 — TRÌNH BÀY');
  box(s, 80, 375, 500, 120, 'Ứng dụng web Next.js',
    'Giao diện cho phụ huynh và người giữ trẻ\nChặn trang theo vai trò trước khi hiển thị\nBFF: giữ token trong cookie httpOnly,\ngắn token khi chuyển yêu cầu sang API');
  box(s, 640, 375, 475, 120, 'Trang quản trị Filament (/admin)',
    'Chạy bên trong ứng dụng Laravel\nĐăng nhập bằng phiên riêng, 4 vai trò quản trị\nBảng, biểu mẫu, dashboard vận hành');

  band(s, 60, 540, 1075, 175, 'LỚP 2 — NGHIỆP VỤ');
  box(s, 80, 572, 640, 125, 'Laravel REST API',
    'Middleware → FormRequest → Controller → Policy → Service → JsonResource\nQuyền, giá, mọi khoản tiền và chuyển trạng thái đơn\nđều do lớp này quyết định\nThao tác nhiều bước chạy trong transaction', { fill: '#e0eef7', stroke: '#1d4ed8' });
  box(s, 765, 572, 350, 125, 'Tác vụ nền',
    'Hàng đợi + lịch chạy định kỳ\nHủy đơn quá hạn, tự giải ngân,\nđối soát hằng ngày, gửi email');

  band(s, 60, 745, 1075, 165, 'LỚP 3 — DỮ LIỆU');
  box(s, 80, 775, 500, 120, 'Cơ sở dữ liệu PostgreSQL',
    '28 bảng nghiệp vụ, thời gian lưu theo UTC\nKhóa chính, khóa ngoại, ràng buộc CHECK\nChặn hai ca trùng giờ ngay ở CSDL\nChỉ máy chủ ứng dụng được kết nối', { fill: '#f5f3ff', stroke: '#6d28d9' });
  box(s, 625, 775, 490, 120, 'Kho lưu file',
    'Vùng công khai: ảnh đại diện\nVùng riêng tư: giấy tờ KYC, ảnh nhật ký ca,\nminh chứng khiếu nại\nFile riêng tư chỉ mở qua URL ký có hạn', { fill: '#f5f3ff', stroke: '#6d28d9' });

  band(s, 1180, 300, 300, 420, 'DỊCH VỤ BÊN NGOÀI', { fill: '#fffbeb', stroke: '#d6b25e' });
  box(s, 1200, 370, 260, 105, 'Ngân hàng / VietQR', 'Phụ huynh chuyển khoản\ntheo mã QR; webhook\nbáo tiền vào hệ thống', { fill: C.white });
  box(s, 1200, 582, 260, 105, 'Dịch vụ email (SMTP)', 'Xác nhận tài khoản,\nđặt lại mật khẩu,\nthông báo quan trọng', { fill: C.white });

  arrow(s, [[750, 128], [750, 202]], { label: 'HTTPS', lx: 750, ly: 164 });
  arrow(s, [[525, 280], [525, 375]], { label: '/  (trang ứng dụng)', lx: 525, ly: 326 });
  arrow(s, [[877, 280], [877, 375]], { label: '/admin', lx: 877, ly: 326 });
  arrow(s, [[1330, 370], [1330, 241], [1030, 241]], { label: 'webhook HTTPS', lx: 1180, ly: 241 });
  arrow(s, [[330, 495], [330, 572]], { label: 'gọi API nội bộ\nkèm Bearer token', lx: 330, ly: 533 });
  arrow(s, [[877, 495], [877, 524], [620, 524], [620, 572]], { label: 'dùng chung Service', lx: 748, ly: 524 });
  arrow(s, [[765, 634], [720, 634]]);
  arrow(s, [[1115, 634], [1200, 634]], { label: 'gửi email', lx: 1158, ly: 612 });
  arrow(s, [[330, 697], [330, 775]], { label: 'truy vấn qua ORM', lx: 330, ly: 736 });
  arrow(s, [[660, 697], [660, 775]], { label: 'đọc / ghi file', lx: 660, ly: 736 });
};

DIAGRAMS['02-luong-xu-ly-yeu-cau'] = () => {
  const W = 1560, H = 440;
  const s = newSvg(W, H);
  title(s, W, 'Luồng xử lý một yêu cầu từ trình duyệt đến cơ sở dữ liệu');
  const steps = [
    ['Trình duyệt', 'Người dùng thao tác\ntrên giao diện'],
    ['BFF Next.js', 'Lấy token từ cookie\nhttpOnly, gắn vào\nheader Authorization'],
    ['Middleware', 'Xác thực token,\nkiểm tra vai trò,\ngiới hạn tần suất'],
    ['FormRequest', 'Kiểm tra dữ liệu\nđầu vào, báo lỗi\ntiếng Việt (422)'],
    ['Controller', 'Nhận yêu cầu,\ngọi Service,\nkhông chứa nghiệp vụ'],
    ['Policy', 'Kiểm tra dữ liệu\ncó thuộc người\nđang yêu cầu (404)'],
    ['Service', 'Xử lý nghiệp vụ\ntrong transaction,\nkhóa dòng khi cần'],
    ['JsonResource', 'Định dạng JSON,\nẩn cột nhạy cảm'],
  ];
  const bw = 165, gap = 26, x0 = 30, y0 = 90;
  band(s, x0 + 2 * (bw + gap) - 14, 62, 6 * bw + 5 * gap + 28, 192, 'Máy chủ ứng dụng Laravel', { fill: '#f3f8fc' });
  steps.forEach(([h, b], i) => {
    const x = x0 + i * (bw + gap);
    box(s, x, y0 + 24, bw, 112, h, b, { fill: i < 2 ? C.white : C.fill });
    if (i) arrow(s, [[x - gap, y0 + 80], [x, y0 + 80]]);
  });
  const sx = x0 + 6 * (bw + gap);
  box(s, sx - 10, 300, bw + 20, 78, 'PostgreSQL', 'commit hoặc rollback\ntoàn bộ', { fill: '#f5f3ff', stroke: '#6d28d9' });
  arrow(s, [[sx + bw / 2, y0 + 136], [sx + bw / 2, 300]], { both: true });
  const ex = x0 + 7 * (bw + gap) + bw / 2;
  arrow(s, [[ex, y0 + 136], [ex, 415], [x0 + bw / 2, 415], [x0 + bw / 2, y0 + 136]], { dash: true, label: 'Phản hồi JSON thống nhất: { message, data, meta } khi thành công · { message, code, errors } khi lỗi', lx: 520, ly: 415 });
};
