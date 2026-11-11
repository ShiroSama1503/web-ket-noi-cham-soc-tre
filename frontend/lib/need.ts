/**
 * Nhu cầu lịch "Tôi cần người vào…" (05 §6.1, 03 §7.4) — đọc/ghi URL query `need_*`
 * để mang theo giữa trang tìm kiếm → hồ sơ → so sánh → đặt lịch.
 */
import type { Buoi } from "./types";

export interface Need {
  days: number[];
  part: Buoi | null;
  from: string | null;
  to: string | null;
  freeOnly: boolean;
}

export const NEED_TRONG: Need = { days: [], part: null, from: null, to: null, freeOnly: false };

/** Khung giờ của từng buổi (phút) — khớp WorkScheduleService::BUOI. */
export const KHUNG_BUOI: Record<Buoi, [number, number]> = { SANG: [360, 720], CHIEU: [720, 1080], TOI: [1080, 1440] };

const GIO = /^(([01]\d|2[0-3]):[0-5]\d|24:00)$/;

export function docNeed(q: URLSearchParams): Need {
  const days = (q.get("need_days") ?? "")
    .split(",")
    .map(Number)
    .filter((d) => d >= 1 && d <= 7);
  const part = q.get("need_part");
  const from = q.get("need_from");
  const to = q.get("need_to");
  return {
    days: [...new Set(days)].sort(),
    part: part === "SANG" || part === "CHIEU" || part === "TOI" ? part : null,
    from: from && GIO.test(from) ? from : null,
    to: to && GIO.test(to) ? to : null,
    freeOnly: q.get("free_only") === "1",
  };
}

export function coNeed(n: Need): boolean {
  return n.days.length > 0 || n.part !== null || (n.from !== null && n.to !== null);
}

/** Ghi need vào query (xóa khóa cũ trước). */
export function ghiNeed(q: URLSearchParams, n: Need): URLSearchParams {
  for (const k of ["need_days", "need_part", "need_from", "need_to", "free_only"]) q.delete(k);
  if (n.days.length) q.set("need_days", n.days.join(","));
  if (n.part) q.set("need_part", n.part);
  else if (n.from && n.to) {
    q.set("need_from", n.from);
    q.set("need_to", n.to);
  }
  if (n.freeOnly && coNeed(n)) q.set("free_only", "1");
  return q;
}

export function needQuery(n: Need): string {
  return ghiNeed(new URLSearchParams(), n).toString();
}

export function phut(hhmm: string): number {
  const [h, m] = hhmm.split(":").map(Number);
  return h * 60 + m;
}

/** Khung cần (phút) để vẽ viền cam; null nếu chỉ chọn thứ. */
export function khungCan(n: Need): [number, number] | null {
  if (n.part) return KHUNG_BUOI[n.part];
  if (n.from && n.to) return [phut(n.from), phut(n.to)];
  return null;
}

/** Thứ cần: chỉ chọn buổi/giờ mà không chọn thứ → cả tuần (giống backend). */
export function thuCan(n: Need): number[] {
  return n.days.length ? n.days : coNeed(n) ? [1, 2, 3, 4, 5, 6, 7] : [];
}
