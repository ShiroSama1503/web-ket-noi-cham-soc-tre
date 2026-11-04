// Logic đặt lịch dùng chung cho phía phụ huynh.
// Công thức tính tiền và kiểm tra lịch rảnh phải khớp với POST /api/bookings
// (backend/laravel/routes/api.php) để số tiền hiển thị đúng bằng số tiền bị tính.

import type {
  BookingStatusCode,
  PricingPackage,
  WeeklyAvailabilitySlot,
} from "@/lib/api";

export const BUSINESS_TIMEZONE = "Asia/Ho_Chi_Minh";
// Việt Nam không dùng giờ mùa hè nên offset cố định.
export const VIETNAM_UTC_OFFSET = "+07:00";
export const DEPOSIT_RATE = 30; // %

export const WEEKDAY_LABELS: Record<number, string> = {
  1: "Thứ Hai",
  2: "Thứ Ba",
  3: "Thứ Tư",
  4: "Thứ Năm",
  5: "Thứ Sáu",
  6: "Thứ Bảy",
  7: "Chủ Nhật",
};

export const UNIT_LABELS: Record<string, string> = {
  THEO_GIO: "giờ",
  THEO_NGAY: "ngày",
  THEO_BUOI: "buổi",
};

export function unitLabel(unit: string) {
  return UNIT_LABELS[unit] ?? unit;
}

/** "HH:mm" -> số phút trong ngày. */
export function toMinutes(time: string) {
  const [h, m] = time.split(":").map(Number);
  return h * 60 + m;
}

/** Ngày hôm nay theo giờ Việt Nam, dạng YYYY-MM-DD (dùng cho input type=date). */
export function todayInVietnam() {
  return new Intl.DateTimeFormat("en-CA", { timeZone: BUSINESS_TIMEZONE }).format(new Date());
}

/** Giờ hiện tại theo giờ Việt Nam, dạng HH:mm. */
export function nowTimeInVietnam() {
  return new Intl.DateTimeFormat("en-GB", {
    timeZone: BUSINESS_TIMEZONE,
    hour: "2-digit",
    minute: "2-digit",
    hourCycle: "h23",
  }).format(new Date());
}

/** Thứ trong tuần theo ISO (1 = Thứ Hai ... 7 = Chủ Nhật) của chuỗi YYYY-MM-DD. */
export function isoWeekday(date: string) {
  const [y, m, d] = date.split("-").map(Number);
  const day = new Date(Date.UTC(y, m - 1, d)).getUTCDay();
  return day === 0 ? 7 : day;
}

/** Các ô rảnh có hiệu lực vào ngày `date`, đã sắp xếp theo giờ bắt đầu. */
export function slotsForDate(slots: WeeklyAvailabilitySlot[], date: string) {
  const weekday = isoWeekday(date);
  return slots
    .filter((slot) => slot.day === weekday)
    .filter((slot) => !slot.valid_from || slot.valid_from.slice(0, 10) <= date)
    .filter((slot) => !slot.valid_to || slot.valid_to.slice(0, 10) >= date)
    .sort((a, b) => a.start.localeCompare(b.start));
}

/** Gộp các ô rảnh liền nhau thành các khoảng liên tục, VD 08:00-10:00 + 10:00-12:00 -> 08:00-12:00. */
export function mergeSlots(slots: Array<{ start: string; end: string }>) {
  const sorted = [...slots].sort((a, b) => a.start.localeCompare(b.start));
  const merged: Array<{ start: string; end: string }> = [];
  for (const slot of sorted) {
    const last = merged[merged.length - 1];
    if (last && slot.start <= last.end) {
      if (slot.end > last.end) last.end = slot.end;
    } else {
      merged.push({ start: slot.start, end: slot.end });
    }
  }
  return merged;
}

/** Các ô rảnh liên tiếp có phủ kín [start, end] không (giống kiểm tra ở backend). */
export function isCoveredByAvailability(
  slots: WeeklyAvailabilitySlot[],
  date: string,
  start: string,
  end: string,
) {
  let coveredUntil = start;
  for (const slot of slotsForDate(slots, date)) {
    if (slot.end <= start || slot.start >= end) continue;
    if (slot.start > coveredUntil) break;
    if (slot.end > coveredUntil) coveredUntil = slot.end;
  }
  return coveredUntil >= end;
}

export interface PriceBreakdown {
  quantity: number;
  unitPrice: number;
  total: number;
  deposit: number;
  remaining: number;
}

/** Tính tiền giống backend: theo giờ thì số giờ làm tròn 2 chữ số, theo ngày/buổi thì số lượng = 1. */
export function calculatePrice(
  pricing: PricingPackage | undefined,
  start: string,
  end: string,
): PriceBreakdown {
  const unitPrice = Number(pricing?.don_gia || 0);
  const minutes = start && end ? toMinutes(end) - toMinutes(start) : 0;
  if (!pricing || minutes <= 0) {
    return { quantity: 0, unitPrice, total: 0, deposit: 0, remaining: 0 };
  }
  const quantity =
    pricing.don_vi_tinh === "THEO_GIO" ? Math.round((minutes / 60) * 100) / 100 : 1;
  const total = Math.round(quantity * unitPrice);
  const deposit = Math.round((total * DEPOSIT_RATE) / 100);
  return { quantity, unitPrice, total, deposit, remaining: total - deposit };
}

export function formatVnd(value: number | string | null | undefined) {
  return `${Number(value || 0).toLocaleString("vi-VN")} đ`;
}

export const BOOKING_STATUS_LABELS: Record<
  BookingStatusCode,
  { label: string; className: string; description: string }
> = {
  PENDING: {
    label: "Chờ người giữ trẻ xác nhận",
    className: "bg-orange-50 text-orange-700 border-orange-200",
    description: "Người giữ trẻ chưa phản hồi yêu cầu.",
  },
  ACCEPTED: {
    label: "Đã nhận, chờ cọc",
    className: "bg-teal-50 text-teal-700 border-teal-200",
    description: "Người giữ trẻ đã nhận ca. Hãy chuyển khoản cọc để giữ chỗ.",
  },
  CONFIRMED: {
    label: "Đã xác nhận cọc",
    className: "bg-emerald-50 text-emerald-700 border-emerald-200",
    description: "Ca làm đã được giữ chỗ.",
  },
  IN_PROGRESS: {
    label: "Đang diễn ra",
    className: "bg-blue-50 text-blue-700 border-blue-200",
    description: "Ca làm đang diễn ra.",
  },
  WAITING_PARENT_CONFIRMATION: {
    label: "Chờ bạn xác nhận hoàn tất",
    className: "bg-indigo-50 text-indigo-700 border-indigo-200",
    description: "Người giữ trẻ đã kết thúc ca.",
  },
  COMPLETED: {
    label: "Hoàn thành",
    className: "bg-slate-100 text-slate-700 border-slate-200",
    description: "Ca làm đã hoàn thành.",
  },
  REJECTED: {
    label: "Bị từ chối",
    className: "bg-rose-50 text-rose-700 border-rose-200",
    description: "Người giữ trẻ đã từ chối yêu cầu.",
  },
  CANCELLED: {
    label: "Đã hủy",
    className: "bg-slate-100 text-slate-500 border-slate-200",
    description: "Yêu cầu đã được hủy.",
  },
};

/** Trạng thái phụ huynh còn được tự hủy (khớp PATCH /bookings/{id}/cancel). */
export const CANCELLABLE_STATUSES: BookingStatusCode[] = ["PENDING", "ACCEPTED"];
