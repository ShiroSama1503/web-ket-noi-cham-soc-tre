/**
 * MỌI bảng nhãn tiếng Việt cho enum — một nguồn duy nhất (01 §5). Không lặp nhãn ở từng trang.
 * Khớp backend app/Enums/* và 03_NGHIEP_VU (§3.3, §4.4, §8.6, §10).
 */
import type {
  Buoi,
  DonViTinh,
  GioiTinh,
  LoaiDichVu,
  LoaiNhatKy,
  MucDoKyNang,
  NhomKyNang,
  NhomMau,
  PhuongThucThanhToan,
  TrangThaiDon,
  TrangThaiKyc,
  TrangThaiTamGiu,
  VaiTro,
} from "./types";

export const VAI_TRO: Record<VaiTro, string> = {
  PHU_HUYNH: "Phụ huynh",
  NGUOI_GIU_TRE: "Người giữ trẻ / Gia sư",
};

/** 03 §8.6 — nhãn theo phía người xem + màu (tên màu Tailwind). */
export const TRANG_THAI_DON: Record<TrangThaiDon, { phuHuynh: string; moTa: string; nguoiGiuTre: string; mau: string }> = {
  PENDING: { phuHuynh: "Chờ người giữ trẻ xác nhận", moTa: "Người giữ trẻ chưa phản hồi yêu cầu.", nguoiGiuTre: "Chờ xử lý", mau: "orange" },
  ACCEPTED: { phuHuynh: "Đã nhận, chờ thanh toán", moTa: "Người giữ trẻ đã nhận ca. Hãy thanh toán để giữ chỗ.", nguoiGiuTre: "Đã chấp nhận — chờ phụ huynh thanh toán", mau: "teal" },
  CONFIRMED: { phuHuynh: "Đã giữ chỗ", moTa: "Đã cọc (còn phần còn lại cần trả trước giờ bắt đầu) hoặc đã thanh toán đủ.", nguoiGiuTre: "Đã giữ chỗ", mau: "emerald" },
  IN_PROGRESS: { phuHuynh: "Đang diễn ra", moTa: "Ca làm đang diễn ra.", nguoiGiuTre: "Đang trong ca", mau: "blue" },
  WAITING_PARENT_CONFIRMATION: { phuHuynh: "Chờ bạn xác nhận hoàn tất", moTa: "Người giữ trẻ đã kết thúc ca. Xác nhận hoặc báo sự cố trong 24 giờ.", nguoiGiuTre: "Chờ phụ huynh xác nhận", mau: "indigo" },
  DISPUTED: { phuHuynh: "Đang xử lý khiếu nại", moTa: "CareNest đang xem xét. Tiền vẫn được giữ an toàn.", nguoiGiuTre: "Đang có khiếu nại", mau: "amber" },
  COMPLETED: { phuHuynh: "Hoàn thành", moTa: "Ca làm đã hoàn thành.", nguoiGiuTre: "Hoàn thành — đã nhận tiền", mau: "slate" },
  REJECTED: { phuHuynh: "Bị từ chối", moTa: "Người giữ trẻ đã từ chối yêu cầu.", nguoiGiuTre: "Đã từ chối", mau: "rose" },
  CANCELLED: { phuHuynh: "Đã hủy", moTa: "Yêu cầu đã được hủy.", nguoiGiuTre: "Đã hủy", mau: "slate" },
};

export const TRANG_THAI_TAM_GIU: Record<TrangThaiTamGiu, string> = {
  CHUA_THANH_TOAN: "Chờ thanh toán",
  DA_COC: "Đã cọc",
  DA_THANH_TOAN_DU: "Đã thanh toán đủ",
  CHO_GIAI_NGAN: "CareNest đang giữ tiền",
  TRANH_CHAP: "Đang tạm giữ do khiếu nại",
  DA_GIAI_NGAN: "Đã chuyển cho người giữ trẻ",
  GIAI_NGAN_MOT_PHAN: "Đã giải quyết khiếu nại",
  DA_HOAN_TIEN: "Đã hoàn tiền",
  DA_XU_LY_HUY: "Đã xử lý hủy",
};

/** 05 §7.2 / §6.x — pill KYC */
export const TRANG_THAI_KYC: Record<TrangThaiKyc, { nhan: string; mau: string }> = {
  NOT_SUBMITTED: { nhan: "Chưa gửi hồ sơ xác thực", mau: "slate" },
  PENDING: { nhan: "Hồ sơ đang chờ Admin duyệt (Dự kiến 24h)", mau: "orange" },
  VERIFIED: { nhan: "Đã xác thực hồ sơ & Bằng cấp", mau: "blue" },
  REJECTED: { nhan: "Hồ sơ bị từ chối - Vui lòng cập nhật lại", mau: "rose" },
};

export const NHOM_KY_NANG: Record<NhomKyNang, string> = {
  CHAM_SOC: "Chăm sóc",
  HOC_VAN: "Học vấn",
  NGOAI_NGU: "Ngoại ngữ",
  THE_THAO: "Thể thao",
  NANG_KHIEU: "Năng khiếu",
  KHAC: "Khác",
};

export const MUC_DO_KY_NANG: Record<MucDoKyNang, string> = {
  CO_BAN: "Cơ bản",
  TRUNG_CAP: "Trung cấp",
  NANG_CAO: "Nâng cao",
  CHUYEN_NGHIEP: "Chuyên nghiệp",
};

export const LOAI_DICH_VU: Record<LoaiDichVu, string> = {
  CHAM_SOC: "Chăm sóc trẻ",
  GIA_SU: "Gia sư",
  KY_NANG: "Kỹ năng",
  KET_HOP: "Kết hợp",
};

/** Hậu tố giá: "120.000 đ/giờ" */
export const DON_VI_TINH: Record<DonViTinh, { nhan: string; hauTo: string }> = {
  THEO_GIO: { nhan: "Theo giờ", hauTo: "/giờ" },
  THEO_NGAY: { nhan: "Theo ngày", hauTo: "/ngày" },
  THEO_BUOI: { nhan: "Theo buổi", hauTo: "/buổi" },
};

export const GIOI_TINH: Record<GioiTinh, string> = {
  NAM: "Bé trai",
  NU: "Bé gái",
  KHAC: "Khác",
  CHUA_RO: "Chưa rõ",
};

export const NHOM_MAU: Record<NhomMau, string> = { A: "A", B: "B", AB: "AB", O: "O", CHUA_RO: "Chưa rõ" };

/** 03 §10.1 — quick tags nhật ký */
export const LOAI_NHAT_KY: Record<LoaiNhatKy, { nhan: string; emoji: string }> = {
  BAT_DAU_CA: { nhan: "Bắt đầu ca", emoji: "🟢" },
  AN_UONG: { nhan: "Bữa ăn", emoji: "🍱" },
  HOC_TAP: { nhan: "Học tập", emoji: "📚" },
  SUC_KHOE: { nhan: "Sức khỏe", emoji: "🩺" },
  CAP_NHAT: { nhan: "Cập nhật", emoji: "📝" },
  KHAC: { nhan: "Khác", emoji: "🎨" },
  KET_THUC_CA: { nhan: "Kết thúc ca", emoji: "🏁" },
};

export const PHUONG_THUC_THANH_TOAN: Record<PhuongThucThanhToan, string> = {
  COC: "Đặt cọc 30%",
  TOAN_BO: "Thanh toán toàn bộ",
};

export const BUOI: Record<Buoi, string> = { SANG: "Sáng", CHIEU: "Chiều", TOI: "Tối" };

/** ISO 1 = Thứ Hai … 7 = Chủ Nhật */
export const THU: Record<number, { day: string; ngan: string }> = {
  1: { day: "Thứ Hai", ngan: "T2" },
  2: { day: "Thứ Ba", ngan: "T3" },
  3: { day: "Thứ Tư", ngan: "T4" },
  4: { day: "Thứ Năm", ngan: "T5" },
  5: { day: "Thứ Sáu", ngan: "T6" },
  6: { day: "Thứ Bảy", ngan: "T7" },
  7: { day: "Chủ Nhật", ngan: "CN" },
};

/** Lớp Tailwind cho pill theo tên màu (khai báo đầy đủ để Tailwind quét được). */
export const MAU_PILL: Record<string, string> = {
  orange: "bg-orange-50 text-orange-700 ring-orange-200",
  teal: "bg-teal-50 text-teal-700 ring-teal-200",
  emerald: "bg-emerald-50 text-emerald-700 ring-emerald-200",
  blue: "bg-blue-50 text-blue-700 ring-blue-200",
  indigo: "bg-indigo-50 text-indigo-700 ring-indigo-200",
  amber: "bg-amber-50 text-amber-800 ring-amber-200",
  rose: "bg-rose-50 text-rose-700 ring-rose-200",
  slate: "bg-slate-100 text-slate-700 ring-slate-200",
};

export const LOAI_GIAY_TO: Record<string, string> = {
  CCCD_MAT_TRUOC: "CCCD mặt trước",
  CCCD_MAT_SAU: "CCCD mặt sau",
  BANG_CAP: "Bằng cấp",
  CHUNG_CHI: "Chứng chỉ",
  LY_LICH: "Lý lịch",
  KHAC: "Khác",
};

export const TRANG_THAI_DUYET: Record<string, { nhan: string; mau: string }> = {
  PENDING: { nhan: "Chờ duyệt", mau: "orange" },
  APPROVED: { nhan: "Đã duyệt", mau: "emerald" },
  REJECTED: { nhan: "Bị từ chối", mau: "rose" },
};

/** 05 §7.2 — màu pill mức độ kỹ năng */
export const MAU_MUC_DO: Record<string, string> = {
  CHUYEN_NGHIEP: "teal",
  NANG_CAO: "indigo",
  TRUNG_CAP: "blue",
  CO_BAN: "slate",
};

/** 05 §7.4 — nhãn thanh toán của phụ huynh, phía người giữ trẻ nhìn thấy */
export const THANH_TOAN_PHIA_GT: Record<string, { nhan: string; mau: string }> = {
  CHUA_THANH_TOAN: { nhan: "Chờ phụ huynh thanh toán", mau: "orange" },
  DA_COC: { nhan: "Đã cọc", mau: "teal" },
  DA_THANH_TOAN_DU: { nhan: "Đã thanh toán đủ — sẵn sàng", mau: "emerald" },
  CHO_GIAI_NGAN: { nhan: "CareNest đang giữ", mau: "blue" },
  TRANH_CHAP: { nhan: "Đang tạm giữ do khiếu nại", mau: "amber" },
  DA_GIAI_NGAN: { nhan: "Đã nhận tiền", mau: "emerald" },
  GIAI_NGAN_MOT_PHAN: { nhan: "Đã giải quyết khiếu nại", mau: "slate" },
  DA_HOAN_TIEN: { nhan: "Đã hoàn tiền cho phụ huynh", mau: "slate" },
  DA_XU_LY_HUY: { nhan: "Đã xử lý hủy", mau: "slate" },
};

/** 03 §8.6 — lý do từ chối gợi sẵn */
export const LY_DO_TU_CHOI = [
  "Bận việc đột xuất",
  "Khoảng cách quá xa",
  "Không phù hợp kỹ năng yêu cầu",
  "Đã nhận ca khác cùng thời điểm",
  "Lý do cá nhân khác",
];

export const TRANG_THAI_CHUOI: Record<string, { nhan: string; mau: string }> = {
  CHO_XAC_NHAN: { nhan: "Chờ xác nhận", mau: "orange" },
  DANG_HIEU_LUC: { nhan: "Đang hiệu lực", mau: "emerald" },
  DA_TU_CHOI: { nhan: "Đã từ chối", mau: "rose" },
  DA_HUY: { nhan: "Đã hủy", mau: "slate" },
  DA_DUNG: { nhan: "Đã dừng", mau: "slate" },
  HOAN_THANH: { nhan: "Hoàn thành", mau: "slate" },
};
