/** Menu theo vai trò (05 §4.2). `chinh` = hiện trên thanh tab mobile (tối đa 5), phần còn lại vào "Thêm". */
import type { VaiTro } from "@/lib/types";

export type IconName =
  | "home" | "search" | "user" | "baby" | "calendarCheck" | "notebook" | "message" | "star" | "wallet"
  | "layout" | "calendar" | "inbox" | "coins" | "tags" | "shield" | "login";

export interface MenuItem {
  href: string;
  nhan: string;
  icon: IconName;
  chinh?: boolean;
  /** Chỉ active khi khớp chính xác (VD "/caregiver" không active cho "/caregiver/kyc"). */
  exact?: boolean;
}

const TRANG_CHU: MenuItem = { href: "/", nhan: "Trang chủ", icon: "home", exact: true };

export const MENU: Record<VaiTro | "KHACH", MenuItem[]> = {
  KHACH: [
    { ...TRANG_CHU, chinh: true },
    { href: "/parent/search", nhan: "Tìm người giữ trẻ", icon: "search", chinh: true },
    { href: "/auth/login", nhan: "Đăng nhập", icon: "login", chinh: true },
  ],
  PHU_HUYNH: [
    TRANG_CHU,
    { href: "/parent/search", nhan: "Tìm người giữ trẻ", icon: "search", chinh: true },
    { href: "/parent/profile", nhan: "Hồ sơ tài khoản", icon: "user" },
    { href: "/parent/children", nhan: "Hồ sơ của bé", icon: "baby" },
    { href: "/parent/bookings", nhan: "Đơn đặt lịch", icon: "calendarCheck", chinh: true },
    { href: "/parent/daily-log", nhan: "Nhật ký của con", icon: "notebook", chinh: true },
    { href: "/parent/chat", nhan: "Tin nhắn", icon: "message", chinh: true },
    { href: "/parent/reviews", nhan: "Đánh giá", icon: "star" },
    { href: "/parent/wallet", nhan: "Ví CareNest", icon: "wallet", chinh: true },
  ],
  NGUOI_GIU_TRE: [
    TRANG_CHU,
    { href: "/caregiver", nhan: "Tổng quan", icon: "layout", exact: true, chinh: true },
    { href: "/caregiver/profile", nhan: "Hồ sơ", icon: "user" },
    { href: "/caregiver/calendar", nhan: "Lịch làm việc", icon: "calendar", chinh: true },
    { href: "/caregiver/bookings", nhan: "Yêu cầu đặt lịch", icon: "inbox", chinh: true },
    { href: "/caregiver/daily-log", nhan: "Nhật ký ca làm", icon: "notebook", chinh: true },
    { href: "/caregiver/earnings", nhan: "Thu nhập & Ví", icon: "coins", chinh: true },
    { href: "/caregiver/services", nhan: "Bảng giá dịch vụ", icon: "tags" },
    { href: "/caregiver/kyc", nhan: "Xác thực hồ sơ", icon: "shield" },
    { href: "/caregiver/chat", nhan: "Tin nhắn", icon: "message" },
    { href: "/caregiver/reviews", nhan: "Đánh giá", icon: "star" },
  ],
};

/** Active = khớp chính xác hoặc là tiền tố + "/" (05 §4.1). */
export function laActive(item: MenuItem, pathname: string): boolean {
  if (pathname === item.href) return true;
  return !item.exact && item.href !== "/" && pathname.startsWith(`${item.href}/`);
}
