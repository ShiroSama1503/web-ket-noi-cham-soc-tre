/**
 * Bảo vệ route (05 §4.3) — Next 16: `middleware.ts` đã đổi tên thành `proxy.ts`.
 * Chỉ là trải nghiệm: backend vẫn kiểm tra quyền mọi request.
 */
import { NextResponse, type NextRequest } from "next/server";
import { COOKIE_ROLE, COOKIE_TOKEN, TIEN_TO_VAI_TRO, TRANG_CHU_VAI_TRO, laVaiTro } from "@/lib/session";

/** Trang công khai trong /parent (05 §6.1): khách xem được, chỉ bước đặt lịch mới cần đăng nhập. */
const CONG_KHAI = [/^\/parent\/search\/?$/, /^\/parent\/compare\/?$/, /^\/parent\/caregiver\/[^/]+\/?$/];

export function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  if (CONG_KHAI.some((r) => r.test(pathname))) return NextResponse.next();

  const token = request.cookies.get(COOKIE_TOKEN)?.value;
  const vaiTro = request.cookies.get(COOKIE_ROLE)?.value;

  if (!token || !laVaiTro(vaiTro)) {
    const login = new URL("/auth/login", request.url);
    login.searchParams.set("redirect", pathname + search);
    return NextResponse.redirect(login);
  }

  const tienTo = TIEN_TO_VAI_TRO[vaiTro];
  if (pathname !== tienTo && !pathname.startsWith(`${tienTo}/`)) {
    return NextResponse.redirect(new URL(TRANG_CHU_VAI_TRO[vaiTro], request.url));
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/parent", "/parent/:path*", "/caregiver", "/caregiver/:path*"],
};
