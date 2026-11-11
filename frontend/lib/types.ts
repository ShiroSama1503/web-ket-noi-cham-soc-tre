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
