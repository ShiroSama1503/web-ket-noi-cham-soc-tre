// ===================== ERD =====================
// a = bảng phía "một" (được tham chiếu), b = bảng phía "nhiều" (chứa khóa ngoại `col`).
const REF = (id, x, y, h) => ({ id, x, y, h, ref: true });
const PK = ['id', 'bigint', 'PK'];
const FK = (name) => [name, 'bigint', 'FK'];

DIAGRAMS['08-erd-tai-khoan-ho-so'] = () => erd({
  w: 1820, h: 1110, title: 'ERD phần 1 — Tài khoản, hồ sơ, kỹ năng, KYC, bảng giá và lịch làm việc',
  tables: [
    { id: 'nguoi_dung', x: 430, y: 70, cols: [PK, ['email', 'varchar', 'UQ'], ['mat_khau', 'varchar (băm)'], ['vai_tro', 'varchar'], ['trang_thai', 'varchar'], ['so_du_vi', 'numeric']] },
    { id: 'users', x: 40, y: 400, cols: [PK, ['email', 'varchar', 'UQ'], ['role', 'varchar'], ['is_active', 'boolean']] },
    { id: 'nguoi_giu_tre', x: 400, y: 330, cols: [PK, ['nguoi_dung_id', 'bigint', 'FK, UQ'], FK('tinh_thanh_id'), FK('phuong_xa_id'), FK('admin_huy_xac_minh_id'), ['trang_thai_kyc', 'varchar'], ['diem_danh_gia_tb', 'numeric']] },
    { id: 'tinh_thanh', x: 850, y: 330, cols: [PK, ['ten', 'varchar']] },
    { id: 'phuong_xa', x: 850, y: 475, cols: [PK, FK('tinh_thanh_id'), ['ten', 'varchar']] },
    { id: 'phu_huynh', x: 1200, y: 330, cols: [PK, ['nguoi_dung_id', 'bigint', 'FK, UQ'], FK('tinh_thanh_id'), FK('phuong_xa_id'), ['so_tai_khoan_ma_hoa', 'text']] },
    { id: 'tre_nho', x: 1580, y: 330, cols: [PK, FK('phu_huynh_id'), ['ho_ten', 'varchar'], ['ngay_sinh', 'date'], ['di_ung', 'text']] },
    { id: 'bang_cap_xac_thuc', x: 40, y: 720, cols: [PK, FK('nguoi_giu_tre_id'), FK('ky_nang_nguoi_giu_tre_id'), FK('admin_duyet_id'), ['loai_giay_to', 'varchar'], ['trang_thai_duyet', 'varchar']] },
    { id: 'ky_nang_nguoi_giu_tre', x: 440, y: 720, cols: [PK, FK('nguoi_giu_tre_id'), FK('danh_muc_ky_nang_id'), ['muc_do', 'varchar']] },
    { id: 'bang_gia_dich_vu', x: 830, y: 720, cols: [PK, FK('nguoi_giu_tre_id'), FK('danh_muc_ky_nang_id'), ['loai_dich_vu', 'varchar'], ['don_gia', 'numeric']] },
    { id: 'lich_lam_viec', x: 1200, y: 720, cols: [PK, FK('nguoi_giu_tre_id'), ['thu_trong_tuan', 'smallint'], ['gio_bat_dau', 'time'], ['gio_ket_thuc', 'time']] },
    { id: 'lich_nghi_dot_xuat', x: 1500, y: 720, cols: [PK, FK('nguoi_giu_tre_id'), ['thoi_gian_bat_dau', 'timestamptz'], ['thoi_gian_ket_thuc', 'timestamptz']] },
    { id: 'danh_muc_ky_nang', x: 620, y: 980, cols: [PK, ['ten', 'varchar', 'UQ'], ['nhom_ky_nang', 'varchar']] },
  ],
  rels: [
    { a: 'nguoi_dung', b: 'nguoi_giu_tre', ca: 'one', cb: 'zone', sa: 'b', sb: 't' },
    { a: 'nguoi_dung', b: 'phu_huynh', ca: 'one', cb: 'zone', sa: 'r', sb: 't', fb: 0.3 },
    { a: 'tinh_thanh', b: 'phuong_xa', ca: 'one', cb: 'zmany', sa: 'b', sb: 't' },
    { a: 'tinh_thanh', b: 'nguoi_giu_tre', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'tinh_thanh_id' },
    { a: 'phuong_xa', b: 'nguoi_giu_tre', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'phuong_xa_id' },
    { a: 'tinh_thanh', b: 'phu_huynh', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'tinh_thanh_id' },
    { a: 'phuong_xa', b: 'phu_huynh', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'phuong_xa_id' },
    { a: 'users', b: 'nguoi_giu_tre', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'admin_huy_xac_minh_id', label: 'hủy xác minh' },
    { a: 'users', b: 'bang_cap_xac_thuc', ca: 'zone', cb: 'zmany', sa: 'b', sb: 't', fa: 0.5, fb: 0.2, label: 'admin duyệt' },
    { a: 'phu_huynh', b: 'tre_nho', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'phu_huynh_id' },
    { a: 'nguoi_giu_tre', b: 'bang_cap_xac_thuc', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.08, fb: 0.6, my: 656 },
    { a: 'nguoi_giu_tre', b: 'ky_nang_nguoi_giu_tre', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.32, fb: 0.5, my: 676 },
    { a: 'nguoi_giu_tre', b: 'bang_gia_dich_vu', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.56, fb: 0.4, my: 636 },
    { a: 'nguoi_giu_tre', b: 'lich_lam_viec', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.78, fb: 0.4, my: 616 },
    { a: 'nguoi_giu_tre', b: 'lich_nghi_dot_xuat', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.94, fb: 0.4, my: 596 },
    { a: 'ky_nang_nguoi_giu_tre', b: 'bang_cap_xac_thuc', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'ky_nang_nguoi_giu_tre_id' },
    { a: 'danh_muc_ky_nang', b: 'ky_nang_nguoi_giu_tre', ca: 'one', cb: 'zmany', sa: 't', sb: 'b', fa: 0.3 },
    { a: 'danh_muc_ky_nang', b: 'bang_gia_dich_vu', ca: 'zone', cb: 'zmany', sa: 't', sb: 'b', fa: 0.75, fb: 0.4 },
  ],
  legend: { x: 1200, y: 960 },
});

DIAGRAMS['09-erd-dat-lich-ca-lam'] = () => erd({
  w: 1800, h: 780, title: 'ERD phần 2 — Đặt lịch, lịch định kỳ, lịch sử trạng thái và nhật ký ca',
  tables: [
    { id: 'lich_dinh_ky', x: 40, y: 90, cols: [PK, FK('phu_huynh_id'), FK('nguoi_giu_tre_id'), FK('tre_nho_id'), FK('bang_gia_dich_vu_id'), ['thu_trong_tuan', 'smallint'], ['ngay_bat_dau', 'date'], ['so_tuan', 'smallint'], ['trang_thai', 'varchar']] },
    REF('phu_huynh', 470, 105), REF('nguoi_giu_tre', 470, 175), REF('tre_nho', 470, 245), REF('bang_gia_dich_vu', 470, 315),
    { id: 'don_dat_lich', x: 790, y: 90, cols: [PK, FK('phu_huynh_id'), FK('nguoi_giu_tre_id'), FK('tre_nho_id'), FK('bang_gia_dich_vu_id'), FK('lich_dinh_ky_id'), ['trang_thai', 'varchar'], ['thoi_gian_bat_dau', 'timestamptz'], ['thoi_gian_ket_thuc', 'timestamptz'], ['don_gia_snapshot', 'numeric'], ['tong_tien', 'numeric'], ['tien_coc', 'numeric'], ['so_tien_da_tra', 'numeric'], ['trang_thai_tam_giu', 'varchar']] },
    { id: 'lich_su_trang_thai_don', x: 1230, y: 90, cols: [PK, FK('don_dat_lich_id'), FK('nguoi_dung_id'), FK('admin_id'), ['trang_thai_cu', 'varchar'], ['trang_thai_moi', 'varchar'], ['loai_tac_nhan', 'varchar']] },
    REF('nguoi_dung', 1620, 140), REF('users', 1620, 210),
    { id: 'nhat_ky_ca_lam', x: 1230, y: 380, cols: [PK, FK('don_dat_lich_id'), FK('nguoi_dung_id'), ['loai_nhat_ky', 'varchar'], ['noi_dung', 'text'], ['thoi_diem', 'timestamptz']] },
    { id: 'nhat_ky_tep', x: 1230, y: 620, cols: [PK, FK('nhat_ky_ca_lam_id'), ['loai_tep', 'varchar'], ['duong_dan_storage', 'text']] },
  ],
  rels: [
    ...['phu_huynh', 'nguoi_giu_tre', 'tre_nho', 'bang_gia_dich_vu'].flatMap((t) => [
      { a: t, b: 'lich_dinh_ky', ca: 'one', cb: 'zmany', sa: 'l', sb: 'r', col: t + '_id' },
      { a: t, b: 'don_dat_lich', ca: t === 'bang_gia_dich_vu' ? 'zone' : 'one', cb: 'zmany', sa: 'r', sb: 'l', col: t + '_id' },
    ]),
    { a: 'lich_dinh_ky', b: 'don_dat_lich', ca: 'zone', cb: 'zmany', sa: 'b', sb: 'l', fa: 0.5, col: 'lich_dinh_ky_id', via: [[190, 470], [740, 470], [740, 241]], label: 'sinh ra các buổi', lpos: [460, 470] },
    { a: 'don_dat_lich', b: 'lich_su_trang_thai_don', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'don_dat_lich_id' },
    { a: 'don_dat_lich', b: 'nhat_ky_ca_lam', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'don_dat_lich_id' },
    { a: 'nguoi_dung', b: 'lich_su_trang_thai_don', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'nguoi_dung_id' },
    { a: 'users', b: 'lich_su_trang_thai_don', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'admin_id' },
    { a: 'nguoi_dung', b: 'nhat_ky_ca_lam', ca: 'one', cb: 'zmany', sa: 'r', sb: 'r', col: 'nguoi_dung_id', label: 'người ghi' },
    { a: 'nhat_ky_ca_lam', b: 'nhat_ky_tep', ca: 'one', cb: 'zmany', sa: 'b', sb: 't' },
  ],
  legend: { x: 40, y: 560 },
});

DIAGRAMS['10-erd-thanh-toan-vi'] = () => erd({
  w: 1540, h: 880, title: 'ERD phần 3 — Thanh toán, ví, cài đặt phí và đối soát',
  tables: [
    REF('nguoi_dung', 40, 160, 80), REF('users', 40, 535),
    { id: 'giao_dich_thanh_toan', x: 480, y: 70, cols: [PK, FK('don_dat_lich_id'), FK('lich_dinh_ky_id'), FK('nguoi_thanh_toan_id'), FK('nguoi_nhan_id'), ['loai_giao_dich', 'varchar'], ['ma_giao_dich_noi_bo', 'varchar', 'UQ'], ['ma_doi_soat_ngan_hang', 'varchar', 'UQ'], ['so_tien', 'numeric'], ['trang_thai', 'varchar']] },
    { id: 'bien_dong_vi', x: 480, y: 420, cols: [PK, FK('nguoi_dung_id'), FK('don_dat_lich_id'), FK('giao_dich_thanh_toan_id'), FK('admin_id'), ['loai', 'varchar'], ['so_tien', 'numeric'], ['so_du_sau', 'numeric']] },
    REF('don_dat_lich', 1100, 100), REF('lich_dinh_ky', 1100, 200),
    { id: 'lich_su_cai_dat_thanh_toan', x: 40, y: 720, cols: [PK, FK('admin_id'), ['ty_le_coc', 'numeric'], ['ty_le_phi_nen_tang', 'numeric'], ['created_at', 'timestamptz']] },
    { id: 'cai_dat_thanh_toan', x: 520, y: 720, cols: [PK, ['ty_le_coc', 'numeric'], ['ty_le_phi_nen_tang', 'numeric'], ['ty_le_phi_huy_muon', 'numeric'], ['ty_le_phi_huy_sat_gio', 'numeric']] },
    { id: 'ket_qua_doi_soat', x: 1000, y: 720, cols: [PK, ['thoi_diem', 'timestamptz'], ['khop', 'boolean'], ['so_lech', 'integer'], ['tien_dang_tam_giu', 'numeric']] },
  ],
  rels: [
    { a: 'nguoi_dung', b: 'giao_dich_thanh_toan', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'nguoi_thanh_toan_id', mx: 330, label: 'người trả', lpos: [270, 177] },
    { a: 'nguoi_dung', b: 'giao_dich_thanh_toan', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'nguoi_nhan_id', mx: 400, label: 'người nhận', lpos: [400, 225] },
    { a: 'nguoi_dung', b: 'bien_dong_vi', ca: 'one', cb: 'zmany', sa: 'b', sb: 'l', fa: 0.5, col: 'nguoi_dung_id', label: 'chủ ví' },
    { a: 'users', b: 'bien_dong_vi', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'admin_id', label: 'admin điều chỉnh' },
    { a: 'users', b: 'lich_su_cai_dat_thanh_toan', ca: 'zone', cb: 'zmany', sa: 'b', sb: 't', fb: 0.3, label: 'admin thay đổi' },
    { a: 'don_dat_lich', b: 'giao_dich_thanh_toan', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'don_dat_lich_id' },
    { a: 'lich_dinh_ky', b: 'giao_dich_thanh_toan', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'lich_dinh_ky_id' },
    { a: 'don_dat_lich', b: 'bien_dong_vi', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'r', col: 'don_dat_lich_id' },
    { a: 'giao_dich_thanh_toan', b: 'bien_dong_vi', ca: 'zone', cb: 'zmany', sa: 'b', sb: 't' },
  ],
  legend: { x: 1150, y: 540 },
});

DIAGRAMS['11-erd-sau-ca-giao-tiep'] = () => erd({
  w: 1780, h: 1090, title: 'ERD phần 4 — Khiếu nại, đánh giá, trò chuyện và thông báo',
  tables: [
    REF('phu_huynh', 40, 120), REF('nguoi_giu_tre', 40, 190), REF('lich_dinh_ky', 40, 330), REF('don_dat_lich', 40, 580, 90),
    { id: 'cuoc_tro_chuyen', x: 480, y: 70, cols: [PK, FK('phu_huynh_id'), FK('nguoi_giu_tre_id'), FK('don_dat_lich_id')] },
    { id: 'tin_nhan', x: 900, y: 70, cols: [PK, FK('cuoc_tro_chuyen_id'), FK('nguoi_dung_id'), ['loai_tin_nhan', 'varchar'], ['noi_dung', 'text'], ['da_doc_luc', 'timestamptz']] },
    { id: 'danh_gia_phan_hoi', x: 480, y: 330, cols: [PK, FK('don_dat_lich_id'), FK('lich_dinh_ky_id'), FK('nguoi_danh_gia_id'), FK('nguoi_duoc_danh_gia_id'), ['diem_tong', 'smallint'], ['bi_an', 'boolean']] },
    { id: 'khieu_nai', x: 480, y: 640, cols: [PK, FK('don_dat_lich_id'), FK('nguoi_tao_id'), FK('admin_xu_ly_id'), ['loai', 'varchar'], ['trang_thai', 'varchar'], ['ket_qua', 'varchar'], ['so_tien_hoan', 'numeric']] },
    REF('nguoi_dung', 1360, 400, 90),
    { id: 'thong_bao', x: 1440, y: 600, cols: [PK, FK('nguoi_dung_id'), FK('don_dat_lich_id'), ['loai_thong_bao', 'varchar'], ['tieu_de', 'varchar'], ['da_doc_luc', 'timestamptz']] },
    REF('users', 1360, 960),
  ],
  rels: [
    { a: 'phu_huynh', b: 'cuoc_tro_chuyen', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'phu_huynh_id' },
    { a: 'nguoi_giu_tre', b: 'cuoc_tro_chuyen', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'nguoi_giu_tre_id' },
    { a: 'don_dat_lich', b: 'cuoc_tro_chuyen', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'don_dat_lich_id', via: [[420, 600], [420, 177]], fa: 0.2 },
    { a: 'cuoc_tro_chuyen', b: 'tin_nhan', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'cuoc_tro_chuyen_id' },
    { a: 'nguoi_dung', b: 'tin_nhan', ca: 'one', cb: 'zmany', sa: 't', sb: 'r', fa: 0.5, col: 'nguoi_dung_id', label: 'người gửi' },
    { a: 'don_dat_lich', b: 'danh_gia_phan_hoi', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'don_dat_lich_id', mx: 380 },
    { a: 'lich_dinh_ky', b: 'danh_gia_phan_hoi', ca: 'zone', cb: 'zmany', sa: 'r', sb: 'l', col: 'lich_dinh_ky_id', mx: 300 },
    { a: 'nguoi_dung', b: 'danh_gia_phan_hoi', ca: 'one', cb: 'zmany', sa: 'l', sb: 'r', col: 'nguoi_danh_gia_id', mx: 1000, label: 'người đánh giá', lpos: [1180, 405] },
    { a: 'nguoi_dung', b: 'danh_gia_phan_hoi', ca: 'one', cb: 'zmany', sa: 'l', sb: 'r', col: 'nguoi_duoc_danh_gia_id', mx: 1060, label: 'người được đánh giá', lpos: [1200, 488] },
    { a: 'don_dat_lich', b: 'khieu_nai', ca: 'one', cb: 'zmany', sa: 'r', sb: 'l', col: 'don_dat_lich_id', mx: 340 },
    { a: 'nguoi_dung', b: 'khieu_nai', ca: 'one', cb: 'zmany', sa: 'b', sb: 'r', fa: 0.2, col: 'nguoi_tao_id', label: 'người tạo' },
    { a: 'users', b: 'khieu_nai', ca: 'zone', cb: 'zmany', sa: 'l', sb: 'r', col: 'admin_xu_ly_id', label: 'admin xử lý' },
    { a: 'nguoi_dung', b: 'thong_bao', ca: 'one', cb: 'zmany', sa: 'b', sb: 't', fa: 0.85, fb: 0.15 },
    { a: 'don_dat_lich', b: 'thong_bao', ca: 'zone', cb: 'zmany', sa: 'b', sb: 'b', fa: 0.3, fb: 0.5, via: [[85, 910]] },
  ],
  legend: { x: 40, y: 945 },
});
