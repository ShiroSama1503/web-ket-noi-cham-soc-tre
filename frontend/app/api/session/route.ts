/**
 * Phiên đăng nhập phía server (01 §4.1).
 * POST   → gọi Laravel /auth/login, đặt cookie httpOnly `carenest_token` + `carenest_role`. Token KHÔNG trả về trình duyệt.
 * DELETE → gọi Laravel /auth/logout (nếu còn token) rồi xóa 2 cookie.
 */
import { cookies } from "next/headers";
import { NextResponse, type NextRequest } from "next/server";
import { laravelUrl } from "@/lib/api-server";
import { ipChuyenTiep } from "@/lib/client-ip";
import { COOKIE_ROLE, COOKIE_TOKEN, SESSION_MAX_AGE } from "@/lib/session";
import type { User } from "@/lib/types";

const LOI_MANG = "Không kết nối được máy chủ đăng nhập. Vui lòng kiểm tra mạng rồi thử lại.";

function forwardHeaders(request: NextRequest): Record<string, string> {
  const h: Record<string, string> = { Accept: "application/json", "Content-Type": "application/json" };
  const ip = ipChuyenTiep(request.headers);
  if (ip) h["X-Forwarded-For"] = ip;
  return h;
}

export async function POST(request: NextRequest) {
  const input = (await request.json().catch(() => null)) as { email?: unknown; mat_khau?: unknown } | null;

  let res: Response;
  try {
    res = await fetch(laravelUrl("auth/login"), {
      method: "POST",
      headers: forwardHeaders(request),
      body: JSON.stringify({ email: input?.email ?? "", mat_khau: input?.mat_khau ?? "" }),
      signal: AbortSignal.timeout(15_000),
      cache: "no-store",
    });
  } catch {
    return NextResponse.json({ message: LOI_MANG, code: "NETWORK" }, { status: 502 });
  }

  const body = (await res.json().catch(() => null)) as { data?: { token: string; expires_at: string | null; user: User } } | null;
  if (!res.ok || !body?.data?.token) {
    return NextResponse.json(body ?? { message: "Hệ thống đang gặp sự cố, vui lòng thử lại." }, { status: res.ok ? 502 : res.status });
  }

  const { token, user } = body.data;
  const jar = await cookies();
  // `secure` theo giao thức thật của request (sau proxy: x-forwarded-proto) — đặt cứng theo NODE_ENV
  // làm trình duyệt bỏ cookie khi chạy bản build qua http (demo local).
  const secure = (request.headers.get("x-forwarded-proto") ?? request.nextUrl.protocol.replace(":", "")) === "https";
  jar.set(COOKIE_TOKEN, token, { httpOnly: true, sameSite: "lax", secure, path: "/", maxAge: SESSION_MAX_AGE });
  jar.set(COOKIE_ROLE, user.vai_tro, { httpOnly: false, sameSite: "lax", secure, path: "/", maxAge: SESSION_MAX_AGE });

  return NextResponse.json({ data: { user } });
}

export async function DELETE() {
  const jar = await cookies();
  const token = jar.get(COOKIE_TOKEN)?.value;

  if (token) {
    // Thu hồi token phía Laravel; lỗi mạng vẫn xóa cookie để người dùng thoát được.
    await fetch(laravelUrl("auth/logout"), {
      method: "POST",
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
      signal: AbortSignal.timeout(8_000),
      cache: "no-store",
    }).catch(() => undefined);
  }

  jar.delete(COOKIE_TOKEN);
  jar.delete(COOKIE_ROLE);
  return NextResponse.json({ message: "Đã đăng xuất." });
}
