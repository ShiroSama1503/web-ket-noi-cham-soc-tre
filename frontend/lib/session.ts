/**
 * Phiên đăng nhập (01 §4.1, 05 §4.3). Dùng được ở cả server lẫn client — không chứa secret.
 * - `carenest_token`: token Sanctum, cookie httpOnly — JavaScript trình duyệt KHÔNG đọc được.
 * - `carenest_role`: vai trò, cookie thường — chỉ để UI/proxy điều hướng, KHÔNG dùng cho bảo mật.
 */
import type { VaiTro } from "./types";

export const COOKIE_TOKEN = "carenest_token";
export const COOKIE_ROLE = "carenest_role";
export const SESSION_MAX_AGE = 60 * 60 * 24 * 7; // 7 ngày — khớp SANCTUM_TOKEN_EXPIRATION_MINUTES

/** Trang mặc định sau đăng nhập theo vai trò. */
export const TRANG_CHU_VAI_TRO: Record<VaiTro, string> = {
  PHU_HUYNH: "/parent/search",
  NGUOI_GIU_TRE: "/caregiver",
};

export const TIEN_TO_VAI_TRO: Record<VaiTro, string> = {
  PHU_HUYNH: "/parent",
  NGUOI_GIU_TRE: "/caregiver",
};

export function laVaiTro(value: string | undefined | null): value is VaiTro {
  return value === "PHU_HUYNH" || value === "NGUOI_GIU_TRE";
}

/**
 * `?redirect=` chỉ được dùng nếu là đường dẫn nội bộ thuộc đúng phân hệ của vai trò (05 §4.3);
 * chặn open-redirect kiểu "//evil.com" hoặc "https://…".
 */
export function redirectHopLe(vaiTro: VaiTro, redirect: string | null | undefined): string {
  const tienTo = TIEN_TO_VAI_TRO[vaiTro];
  if (redirect && redirect.startsWith("/") && !redirect.startsWith("//") && (redirect === tienTo || redirect.startsWith(`${tienTo}/`))) {
    return redirect;
  }
  return TRANG_CHU_VAI_TRO[vaiTro];
}
