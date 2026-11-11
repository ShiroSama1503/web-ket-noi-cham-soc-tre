/**
 * Định dạng hiển thị chung (03 §15). Ngày giờ luôn hiển thị theo giờ Việt Nam.
 * Backend trả ISO-8601 có offset (VD "2026-11-20T08:00:00+07:00").
 */
import { THU } from "./labels";

const TZ = "Asia/Ho_Chi_Minh";
const tien = new Intl.NumberFormat("vi-VN");

/** 120000 → "120.000 đ" */
export function formatMoney(soTien: number | null | undefined): string {
  return soTien == null ? "—" : `${tien.format(soTien)} đ`;
}

const dinhDangNgayGio = new Intl.DateTimeFormat("vi-VN", {
  timeZone: TZ, day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit", hour12: false,
});
const dinhDangNgay = new Intl.DateTimeFormat("vi-VN", { timeZone: TZ, day: "2-digit", month: "2-digit", year: "numeric" });
const dinhDangGio = new Intl.DateTimeFormat("vi-VN", { timeZone: TZ, hour: "2-digit", minute: "2-digit", hour12: false });

function phan(dinhDang: Intl.DateTimeFormat, iso: string): Record<string, string> {
  return Object.fromEntries(dinhDang.formatToParts(new Date(iso)).map((p) => [p.type, p.value]));
}

/** → "20/11/2026 08:00" */
export function formatDateTime(iso: string | null | undefined): string {
  if (!iso) return "—";
  const p = phan(dinhDangNgayGio, iso);
  return `${p.day}/${p.month}/${p.year} ${p.hour}:${p.minute}`;
}

/** → "20/11/2026"; nhận cả "YYYY-MM-DD" */
export function formatDate(isoOrDate: string | null | undefined): string {
  if (!isoOrDate) return "—";
  if (/^\d{4}-\d{2}-\d{2}$/.test(isoOrDate)) {
    const [y, m, d] = isoOrDate.split("-");
    return `${d}/${m}/${y}`;
  }
  const p = phan(dinhDangNgay, isoOrDate);
  return `${p.day}/${p.month}/${p.year}`;
}

/** → "08:00" */
export function formatTime(iso: string | null | undefined): string {
  if (!iso) return "—";
  const p = phan(dinhDangGio, iso);
  return `${p.hour}:${p.minute}`;
}

/** ISO 1..7 → "Thứ Hai" … "Chủ Nhật" */
export function weekdayName(thu: number): string {
  return THU[thu]?.day ?? "";
}

/** "4.9 ★ (42 nhận xét)" | "Chưa có đánh giá" */
export function formatRating(diem: number, soLuot: number): string {
  return soLuot > 0 ? `${diem.toFixed(1)} ★ (${soLuot} nhận xét)` : "Chưa có đánh giá";
}

/** Chữ cái đầu cho avatar: "Nguyễn Thị An" → "NA" */
export function initials(hoTen: string): string {
  const tu = hoTen.trim().split(/\s+/);
  return ((tu[0]?.[0] ?? "") + (tu.length > 1 ? tu[tu.length - 1][0] : "")).toUpperCase();
}

/** Hôm nay theo giờ Việt Nam, dạng "YYYY-MM-DD". */
export function todayVN(): string {
  return new Intl.DateTimeFormat("en-CA", { timeZone: TZ }).format(new Date());
}

/** "YYYY-MM-DD" ± n ngày (không phụ thuộc múi giờ máy). */
export function addDays(ngay: string, n: number): string {
  const d = new Date(`${ngay}T00:00:00Z`);
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

/** Thứ ISO (1 = Thứ Hai … 7 = Chủ Nhật) của "YYYY-MM-DD". */
export function isoWeekday(ngay: string): number {
  const w = new Date(`${ngay}T00:00:00Z`).getUTCDay();
  return w === 0 ? 7 : w;
}

/**
 * Tuổi hiển thị — khớp TreNhoService::tuoiHienThi: so theo ngày lịch; chưa tới sinh nhật năm nay
 * thì chưa tính thêm tuổi; dưới 1 tuổi → "N tháng tuổi".
 */
export function tuoiHienThi(ngaySinh: string | null | undefined, homNay: string): string | null {
  if (!ngaySinh) return null;
  const [y1, m1, d1] = ngaySinh.slice(0, 10).split("-").map(Number);
  const [y2, m2, d2] = homNay.slice(0, 10).split("-").map(Number);
  let thang = (y2 - y1) * 12 + (m2 - m1) - (d2 < d1 ? 1 : 0);
  if (thang < 0) thang = 0;
  const nam = Math.floor(thang / 12);
  if (nam >= 1) return `${nam} tuổi`;
  return thang < 1 ? "Dưới 1 tháng tuổi" : `${thang} tháng tuổi`;
}
