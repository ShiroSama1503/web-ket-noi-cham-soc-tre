/**
 * Kiểu dữ liệu khớp 04_API_CONTRACT.md — KHÔNG dùng `any`.
 * Đổi response ở backend ⇒ sửa 04 + file này trong cùng PR.
 */

export type VaiTro = "PHU_HUYNH" | "NGUOI_GIU_TRE";
export type TrangThaiTaiKhoan = "ACTIVE" | "SUSPENDED" | "INACTIVE";

export type TrangThaiDon =
  | "PENDING"
  | "ACCEPTED"
  | "CONFIRMED"
  | "REJECTED"
  | "IN_PROGRESS"
  | "WAITING_PARENT_CONFIRMATION"
  | "DISPUTED"
  | "COMPLETED"
  | "CANCELLED";

export type TrangThaiTamGiu =
  | "CHUA_THANH_TOAN"
  | "DA_COC"
  | "DA_THANH_TOAN_DU"
  | "CHO_GIAI_NGAN"
  | "TRANH_CHAP"
  | "DA_GIAI_NGAN"
  | "GIAI_NGAN_MOT_PHAN"
  | "DA_HOAN_TIEN"
  | "DA_XU_LY_HUY";

export type TrangThaiKyc = "NOT_SUBMITTED" | "PENDING" | "VERIFIED" | "REJECTED";
export type NhomKyNang = "CHAM_SOC" | "HOC_VAN" | "NGOAI_NGU" | "THE_THAO" | "NANG_KHIEU" | "KHAC";
export type MucDoKyNang = "CO_BAN" | "TRUNG_CAP" | "NANG_CAO" | "CHUYEN_NGHIEP";
export type LoaiDichVu = "CHAM_SOC" | "GIA_SU" | "KY_NANG" | "KET_HOP";
export type DonViTinh = "THEO_GIO" | "THEO_NGAY" | "THEO_BUOI";
export type GioiTinh = "NAM" | "NU" | "KHAC" | "CHUA_RO";
export type NhomMau = "A" | "B" | "AB" | "O" | "CHUA_RO";
export type LoaiNhatKy = "BAT_DAU_CA" | "CAP_NHAT" | "AN_UONG" | "HOC_TAP" | "SUC_KHOE" | "KET_THUC_CA" | "KHAC";
export type PhuongThucThanhToan = "COC" | "TOAN_BO";
export type Buoi = "SANG" | "CHIEU" | "TOI";

/** 04 §1.2 */
export interface ApiErrorBody {
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  [extra: string]: unknown;
}

/** 04 §1.1 — danh sách có phân trang */
export interface PageMeta {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
}

export interface Paginated<T> {
  data: T[];
  meta: PageMeta;
}

/** Danh sách không phân trang (danh mục, địa giới) */
export interface Listed<T> {
  count: number;
  data: T[];
}

/** Đối tượng `user` dùng chung (04 §2.2) */
export interface User {
  id: number;
  ho_ten: string;
  email: string;
  so_dien_thoai: string | null;
  vai_tro: VaiTro;
  trang_thai: TrangThaiTaiKhoan;
  email_verified_at: string | null;
  anh_dai_dien_url: string | null;
  so_thong_bao_chua_doc: number;
}

export interface SkillCategory {
  id: number;
  ten: string;
  ma_slug: string | null;
  nhom_ky_nang: NhomKyNang;
  mo_ta: string | null;
  bieu_tuong: string | null;
}

export interface Province {
  id: number;
  ten: string;
}

export interface PricingPackage {
  id: number;
  ten_goi_dich_vu: string;
  loai_dich_vu: LoaiDichVu;
  don_vi_tinh: DonViTinh;
  don_gia: number;
  mo_ta: string | null;
}

export interface ScheduleMatch {
  dap_ung: number;
  tong: number;
  chi_tiet: { thu: number; can: string; dap_ung: boolean }[];
}

/** Thẻ người giữ trẻ công khai (04 §2.5) */
export interface CaregiverCard {
  id: number;
  ho_ten: string;
  anh_dai_dien_url: string | null;
  gioi_thieu: string | null;
  kinh_nghiem_nam: number;
  dia_chi_lam_viec: string | null;
  ten_tinh_thanh: string | null;
  ten_phuong_xa: string | null;
  diem_danh_gia_tb: number;
  so_luot_danh_gia: number;
  trang_thai_kyc: TrangThaiKyc;
  hourly_rate: number | null;
  trang_thai_nhan_viec: "DANG_NHAN" | "TAM_NGUNG";
  tam_ngung_den: string | null;
  schedule_chips: string[];
  skills: { skill_id: number; ten: string; nhom_ky_nang: NhomKyNang; muc_do: MucDoKyNang | null }[];
  pricing_packages: PricingPackage[];
  schedule_match?: ScheduleMatch;
}

/** Thông báo trong ứng dụng (04 §2.13) */
export interface AppNotification {
  id: number;
  loai_thong_bao: string;
  tieu_de: string;
  noi_dung: string;
  don_dat_lich_id: number | null;
  du_lieu: Record<string, unknown> | null;
  da_doc_luc: string | null;
  created_at: string;
}

export interface NotificationPage extends Paginated<AppNotification> {
  meta: PageMeta & { unread_count: number };
}

export interface Ward {
  id: number;
  ten: string;
}

/** 04 §2.4 */
export interface Child {
  id: number;
  ho_ten: string;
  ngay_sinh: string | null;
  tuoi_hien_thi: string | null;
  gioi_tinh: GioiTinh | null;
  nhom_mau: NhomMau | null;
  di_ung: string | null;
  tinh_cach: string | null;
  so_thich: string | null;
  luu_y_dac_biet: string | null;
  created_at: string;
}

/** 04 §2.3 — profile phụ huynh */
export interface ParentProfile {
  id: number;
  dia_chi_chi_tiet: string | null;
  tinh_thanh_id: number | null;
  phuong_xa_id: number | null;
  ten_tinh_thanh: string | null;
  ten_phuong_xa: string | null;
}

export interface ProfileResponse<P = ParentProfile> {
  data: { user: User; profile: P };
}

/** 04 §2.5 — work_schedule đầy đủ */
export interface WorkSchedule {
  trang_thai_nhan_viec: "DANG_NHAN" | "TAM_NGUNG";
  tam_ngung_den: string | null;
  ghi_chu_lich: string | null;
  dat_truoc_toi_thieu_gio: number;
  dat_truoc_toi_da_tuan: number;
  nghi_giua_ca_phut?: number;
  khung_gio: { thu: number; bat_dau: string; ket_thuc: string }[];
  buoi_theo_thu: Record<string, Buoi[]>;
  tom_tat: string;
  chips: string[];
  tong_gio_tuan: number;
}

export interface PublicReview {
  id: number;
  so_sao: number;
  diem_an_toan: number;
  diem_chuyen_mon: number;
  diem_thai_do: number;
  nhan_xet: string | null;
  created_at: string;
  ten_phu_huynh: string;
}

export interface CaregiverSkillDetail {
  id: number;
  ten: string;
  nhom_ky_nang: NhomKyNang;
  bieu_tuong: string | null;
  muc_do: MucDoKyNang | null;
  kinh_nghiem_nam: number | null;
  mo_ta_kinh_nghiem: string | null;
}

export interface CaregiverDetail {
  caregiver: CaregiverCard;
  skills: CaregiverSkillDetail[];
  pricing_packages: PricingPackage[];
  reviews: PublicReview[];
  work_schedule: WorkSchedule;
}

export interface FreeDay {
  ngay: string;
  thu: number;
  con_trong: { start: string; end: string }[];
  nghi: boolean;
}

export type CompareItem = CaregiverCard & { work_schedule: WorkSchedule };

/** 04 §2.3 — profile người giữ trẻ */
export interface CaregiverProfile {
  id: number;
  tinh_thanh_id: number | null;
  phuong_xa_id: number | null;
  ten_tinh_thanh: string | null;
  ten_phuong_xa: string | null;
  gioi_thieu: string | null;
  kinh_nghiem_nam: number | null;
  dia_chi_lam_viec: string | null;
  trang_thai_kyc: TrangThaiKyc;
  diem_danh_gia_tb: number;
  so_luot_danh_gia: number;
  so_ca_hoan_thanh: number;
  gia_thap_nhat: number | null;
  trang_thai_nhan_viec: "DANG_NHAN" | "TAM_NGUNG";
  tam_ngung_den: string | null;
}

/** Kỹ năng trong hồ sơ của mình — `id` là id dòng ky_nang_nguoi_giu_tre */
export interface OwnSkill {
  id: number;
  danh_muc_ky_nang_id: number;
  ten: string;
  nhom_ky_nang: NhomKyNang;
  bieu_tuong: string | null;
  muc_do: MucDoKyNang | null;
  kinh_nghiem_nam: number | null;
  mo_ta_kinh_nghiem: string | null;
}

export interface CaregiverProfileResponse {
  data: { user: User; profile: CaregiverProfile; skills: OwnSkill[] };
}

/** 04 §2.9 — gói dịch vụ của mình */
export interface ServicePackage extends PricingPackage {
  danh_muc_ky_nang_id: number | null;
  ten_ky_nang: string | null;
  dang_hoat_dong: boolean;
  created_at: string;
}

export interface CalendarBooking {
  id: number;
  ten_tre: string;
  ten_phuong_xa: string | null;
  gio: string;
  trang_thai: TrangThaiDon;
  lich_dinh_ky_id: number | null;
}

export interface BlockedTime {
  id: number;
  ca_ngay: boolean;
  ly_do: string | null;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
}

/** 04 §2.9 — GET /caregiver/calendar */
export interface CalendarDay {
  ngay: string;
  thu: number;
  khung_gio: { start: string; end: string }[];
  con_trong: { start: string; end: string }[];
  don_da_nhan: CalendarBooking[];
  yeu_cau_cho: CalendarBooking[];
  nghi: BlockedTime[];
}

export type LoaiGiayTo = "CCCD_MAT_TRUOC" | "CCCD_MAT_SAU" | "BANG_CAP" | "CHUNG_CHI" | "LY_LICH" | "KHAC";
export type TrangThaiDuyet = "PENDING" | "APPROVED" | "REJECTED";

export interface KycDocument {
  id: number;
  loai_giay_to: LoaiGiayTo;
  ten_giay_to: string;
  ky_nang_nguoi_giu_tre_id: number | null;
  trang_thai_duyet: TrangThaiDuyet;
  ly_do_tu_choi: string | null;
  thoi_diem_duyet: string | null;
  created_at: string;
}

export interface KycInfo {
  status: TrangThaiKyc;
  ly_do_huy_xac_minh: string | null;
  documents: KycDocument[];
}

/** 04 §2.10 */
export interface Earnings {
  summary: {
    so_du_kha_dung: number;
    dang_tam_giu: number;
    cho_rut: number;
    thang: { thang: string; so_ca: number; thu_lao_gop: number; phi_nen_tang: number; boi_thuong_huy: number; thuc_nhan: number };
  };
  weekly: { week_start: string; thuc_nhan: number }[];
  transactions: {
    booking_id: number;
    date: string;
    ten_tre: string;
    ten_goi: string;
    thu_lao: number;
    phi_nen_tang: number;
    thuc_nhan: number;
    trang_thai?: TrangThaiDon;
    trang_thai_tam_giu: TrangThaiTamGiu;
  }[];
}

/** 04 §2.6 — đơn đặt lịch (dạng người giữ trẻ / phụ huynh thấy) */
export interface Booking {
  id: number;
  trang_thai: TrangThaiDon;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  dia_chi_cham_soc: string | null;
  ghi_chu_yeu_cau: string | null;
  ly_do_tu_choi: string | null;
  ly_do_huy: string | null;
  ten_goi_dich_vu_snapshot: string;
  loai_dich_vu_snapshot: LoaiDichVu;
  don_vi_tinh_snapshot: DonViTinh;
  don_gia_snapshot: number;
  so_luong_tinh_tien: number;
  tong_tien: number;
  ty_le_coc: number;
  tien_coc: number;
  phuong_thuc_thanh_toan: PhuongThucThanhToan;
  trang_thai_tam_giu: TrangThaiTamGiu;
  so_tien_da_tra: number;
  khoan_can_tra: { loai: string; so_tien: number; han: string | null; noi_dung_chuyen_khoan: string } | null;
  han_phan_hoi: string | null;
  han_khieu_nai: string | null;
  phi_huy: number | null;
  so_tien_hoan: number | null;
  ben_huy: string | null;
  khieu_nai_id: number | null;
  phu_huynh: { ten: string; so_dien_thoai: string | null };
  nguoi_giu_tre: { id: number; ten: string; so_dien_thoai: string | null; anh_dai_dien_url: string | null };
  tre: { id: number; ho_ten: string; tuoi_hien_thi: string | null; gioi_tinh: GioiTinh | null; di_ung: string | null; luu_y_dac_biet: string | null };
  lich_dinh_ky: { id: number; so_thu_tu_buoi: number; tong_so_buoi: number; trang_thai: string } | null;
  created_at: string;
  ty_le_phi_nen_tang?: number;
  phi_nen_tang?: number;
  tien_nguoi_giu_tre_nhan?: number;
  history?: { trang_thai_cu: TrangThaiDon | null; trang_thai_moi: TrangThaiDon; loai_tac_nhan: string; ly_do: string | null; created_at: string }[];
  can?: string[];
}

export type TrangThaiLichDinhKy = "CHO_XAC_NHAN" | "DANG_HIEU_LUC" | "DA_TU_CHOI" | "DA_HUY" | "DA_DUNG" | "HOAN_THANH";

export interface Series {
  id: number;
  ma: string;
  goi: { id: number; ten_goi_dich_vu: string };
  thu_trong_tuan: number;
  thu_text: string;
  gio: string;
  ngay_bat_dau: string;
  so_tuan: number;
  tong_so_buoi: number;
  so_buoi_hoan_thanh: number;
  trang_thai: TrangThaiLichDinhKy;
  ly_do: string | null;
  tre: { id: number; ho_ten: string };
  doi_phuong: { ten: string; anh_dai_dien_url: string | null };
  dot_thanh_toan_hien_tai: number | null;
  tong_tien_chuoi: number;
  buoi?: {
    id: number;
    so_thu_tu_buoi: number;
    dot_thanh_toan: number;
    trang_thai: TrangThaiDon;
    thoi_gian_bat_dau: string;
    thoi_gian_ket_thuc: string;
    tong_tien: number;
    so_tien_da_tra: number;
    trang_thai_tam_giu: TrangThaiTamGiu;
    ly_do_tu_choi: string | null;
    ly_do_huy: string | null;
    tien_nguoi_giu_tre_nhan?: number;
  }[];
  dot_thanh_toan?: { dot: number; so_buoi: number; so_tien: number; da_tra: number; han: string | null; trang_thai: string; noi_dung_chuyen_khoan?: string }[];
}

/** 04 §2.6 — GET /bookings/{id}/family-profile */
export interface FamilyProfile {
  booking: { id: number; trang_thai: TrangThaiDon; tong_tien: number; tien_nguoi_giu_tre_nhan: number; trang_thai_tam_giu: TrangThaiTamGiu };
  parent: { name: string; phone: string | null; emergencyPhone: string | null; address: string | null; mapUrl: string | null; note: string | null };
  children: { id: string; name: string; age: number | null; gender: string | null; bloodType: string | null; allergies: string[]; medicalNotes: string | null; personality: string | null; hobbies: string | null }[];
  shiftDate: string;
  shiftTime: string;
}

export interface CancelPreview {
  bac: "A" | "B" | "C" | "D" | null;
  phi_huy: number;
  so_tien_hoan: number;
  noi_nhan_hoan_tien: "VI" | "NGAN_HANG" | null;
  canh_bao_vi_pham?: boolean;
  giai_thich: string;
}

/** 04 §2.6 — khiếu nại */
export interface Dispute {
  id: number;
  don_dat_lich_id: number;
  loai: string;
  nhan_loai: string;
  mo_ta: string;
  la_nguoi_tao: boolean;
  minh_chung: { url: string; ben: string }[];
  phan_hoi_ben_kia: string | null;
  han_phan_hoi: string | null;
  muc_tieu_xu_ly: string | null;
  trang_thai: string;
  ket_qua: string | null;
  so_tien_hoan: number | null;
  ly_do_quyet_dinh: string | null;
  thoi_diem_giai_quyet: string | null;
  created_at: string;
}

/** 04 §2.8 */
export interface DailyLog {
  id: number;
  don_dat_lich_id: number;
  loai_nhat_ky: LoaiNhatKy;
  nhan_loai: string;
  noi_dung: string;
  thoi_diem: string;
  nguoi_gui: string;
  tep: { id: number; loai_tep: string; url: string; ten_tep_goc: string | null }[];
}

/** 04 §2.12 */
export interface Conversation {
  id: number;
  don_dat_lich_id: number | null;
  doi_phuong: { ten: string; anh_dai_dien_url: string | null; dang_truc_tuyen: boolean };
  tin_cuoi: { loai_tin_nhan: string; noi_dung: string | null; la_cua_toi: boolean; created_at: string } | null;
  so_chua_doc: number;
  updated_at: string;
}

export interface ChatMessage {
  id: number;
  la_cua_toi: boolean;
  loai_tin_nhan: "TEXT" | "IMAGE" | string;
  noi_dung: string | null;
  anh_url: string | null;
  da_doc_luc: string | null;
  created_at: string;
}

/** 04 §2.7 */
export interface WalletInfo {
  so_du_vi: number;
  dang_tam_giu: number;
  cho_rut: number;
  bank: { ten_ngan_hang: string | null; chu_tai_khoan: string | null; so_tai_khoan_masked: string | null; has_account_number: boolean };
  noi_nhan_hoan_tien?: "VI" | "NGAN_HANG";
}

export interface WalletTx {
  id: number;
  loai: string;
  nhan: string;
  so_tien: number;
  so_du_sau: number;
  don_dat_lich_id: number | null;
  ghi_chu: string | null;
  created_at: string;
}

/** 04 §2.11 — GET /reviews/mine */
export interface MyReview {
  id: number;
  diem_tong: number;
  diem_an_toan: number;
  diem_chuyen_mon: number;
  diem_thai_do: number;
  nhan_xet: string | null;
  don_dat_lich_id: number | null;
  lich_dinh_ky_id: number | null;
  created_at: string;
  ten_nguoi_giu_tre: string;
  ten_phu_huynh: string;
}

/** 04 §2.6 — POST /bookings/quote */
export interface Quote {
  goi: { id: number; ten_goi_dich_vu: string };
  gio_bat_dau: string;
  gio_ket_thuc: string;
  don_gia: number;
  don_vi_tinh: DonViTinh;
  phuong_thuc_thanh_toan: PhuongThucThanhToan;
  dia_chi_cham_soc: string | null;
  han_phan_hoi: string | null;
  buoi: { ngay: string; so_luong_tinh_tien: number; tong_tien: number; tien_coc: number; dot_thanh_toan?: number }[];
  skipped: { ngay: string; ly_do: string }[];
  chinh_sach_huy: { bac: string; dieu_kien: string; phi_phan_tram: number }[];
  so_du_vi: number;
  tong_tien?: number;
  tien_coc?: number;
  con_lai?: number;
  tong_chuoi?: number;
  dot_thanh_toan?: { dot: number; so_tien: number; han: string }[];
}

export interface CreateBookingResult {
  booking_id: number;
  series_id: number | null;
  booking_ids: number[];
  skipped: { ngay: string; ly_do: string }[];
  phuong_thuc_thanh_toan: PhuongThucThanhToan | null;
}

export interface PaymentAccount {
  bank_name: string;
  bank_bin: string;
  account_number: string;
  account_name: string;
}

/** 04 §2.6 — POST /bookings/{id}/pay, /recurring-bookings/{id}/pay */
export interface PayResult {
  da_tru_vi: number;
  con_phai_chuyen: number;
  noi_dung_chuyen_khoan: string | null;
  vietqr_url: string | null;
  han: string | null;
}

export type ParentBookingList = Paginated<Booking> & { payment_account: PaymentAccount; so_du_vi: number };

/** 04 §2.11 — GET /contracts */
export interface Contract {
  loai: "DON_LE" | "DINH_KY";
  id: number;
  ma: string;
  nguoi_giu_tre: { id: number; ten: string; anh_dai_dien_url: string | null };
  ten_goi_dich_vu: string;
  ten_tre: string;
  tu: string;
  den: string;
  so_buoi_hoan_thanh: number;
  tong_tien: number;
  trang_thai_chuoi: string | null;
  ket_thuc_luc: string | null;
  han_danh_gia: string | null;
  danh_gia: { id: number; diem_tong: number; diem_an_toan: number; diem_chuyen_mon: number; diem_thai_do: number; nhan_xet: string | null; created_at: string } | null;
  co_the_danh_gia: boolean;
}
