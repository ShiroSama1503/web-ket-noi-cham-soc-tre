/**
 * Logic thuần của đặt lịch (08 §5) — tách khỏi component để test được.
 * Tiền chỉ để HIỂN THỊ tạm tính; số chính thức luôn lấy từ POST /bookings/quote.
 */
import type { DonViTinh } from "./types";

export const PHUT_TOI_THIEU = 60; // BOOKING_MIN_MINUTES
export const BUOC_PHUT = 30;

/** 480 → "08:00" */
export function gio(p: number): string {
  return `${String(Math.floor(p / 60)).padStart(2, "0")}:${String(p % 60).padStart(2, "0")}`;
}

/** "08:30" → 510 */
export function phutCua(hhmm: string): number {
  const [h, m] = hhmm.split(":").map(Number);
  return h * 60 + m;
}

/** Các mốc bước 30 phút trong [tu, den] (làm tròn lên mốc 30 phút đầu tiên). */
export function cacMoc(tu: number, den: number, buoc = BUOC_PHUT): number[] {
  const out: number[] = [];
  for (let p = Math.ceil(tu / buoc) * buoc; p <= den; p += buoc) out.push(p);
  return out;
}

/** Giờ bắt đầu hợp lệ trong 1 khoảng trống: còn đủ ≥ 60 phút trước khi khoảng kết thúc. */
export function gioBatDauHopLe(khoang: { start: string; end: string }): string[] {
  return cacMoc(phutCua(khoang.start), phutCua(khoang.end) - PHUT_TOI_THIEU).map(gio);
}

/** Giờ kết thúc hợp lệ: từ bắt đầu + 60 phút tới hết khoảng trống. */
export function gioKetThucHopLe(khoang: { start: string; end: string }, batDau: string): string[] {
  return cacMoc(phutCua(batDau) + PHUT_TOI_THIEU, phutCua(khoang.end)).map(gio);
}

/** PHP round() làm tròn .5 ra xa số 0 — với số dương giống Math.round; giữ 2 chữ số như backend. */
const round2 = (x: number) => Math.round((x + Number.EPSILON) * 100) / 100;

/**
 * Tạm tính 1 buổi — khớp PricingService::tinh (03 §8.4): THEO_GIO tính theo giờ (2 chữ số thập phân),
 * THEO_BUOI / THEO_NGAY tính 1 đơn vị; làm tròn ở từng bước.
 */
export function tamTinh(donGia: number, donVi: DonViTinh, soPhut: number, tyLeCoc = 30, tyLePhi = 10) {
  const soLuong = donVi === "THEO_GIO" ? round2(soPhut / 60) : 1;
  const tongTien = Math.round(soLuong * donGia);
  const phiNenTang = Math.round((tongTien * tyLePhi) / 100);
  return { soLuong, tongTien, tienCoc: Math.round((tongTien * tyLeCoc) / 100), phiNenTang, thucNhan: tongTien - phiNenTang };
}

export interface Buoc1 {
  treId: number | null;
  goiId: number | null;
  ngay: string | null;
  tu: string | null;
  den: string | null;
  diaChi: string;
}

/** Danh sách lỗi bước 1 (05 §6.3) — rỗng nghĩa là đủ dữ liệu cơ bản (lỗi lịch do báo giá trả về thêm sau). */
export function loiBuoc1(v: Buoc1): string[] {
  const l: string[] = [];
  if (!v.treId) l.push("Chọn bé cần chăm sóc.");
  if (!v.goiId) l.push("Chọn gói dịch vụ.");
  if (!v.ngay) l.push("Chọn ngày làm việc.");
  if (!v.tu || !v.den) l.push("Chọn giờ bắt đầu và giờ kết thúc.");
  else if (phutCua(v.den) <= phutCua(v.tu)) l.push("Giờ kết thúc phải sau giờ bắt đầu.");
  else if (phutCua(v.den) - phutCua(v.tu) < PHUT_TOI_THIEU) l.push("Ca làm tối thiểu 1 giờ.");
  if (!v.diaChi.trim()) l.push("Nhập địa chỉ chăm sóc trẻ.");
  return l;
}

/** `ghi_chu_yeu_cau` gửi lên = "Kỹ năng mong muốn: a, b" + xuống dòng + ghi chú (bỏ phần trống). */
export function ghepGhiChu(kyNang: string[], ghiChu: string): string | null {
  const s = [kyNang.length ? `Kỹ năng mong muốn: ${kyNang.join(", ")}` : "", ghiChu.trim()].filter(Boolean).join("\n");
  return s || null;
}
