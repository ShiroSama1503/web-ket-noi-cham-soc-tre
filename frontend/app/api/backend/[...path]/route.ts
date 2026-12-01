/**
 * Proxy trình duyệt → Laravel (01 §4.1 bước 4, 05 §4.3).
 * Đọc cookie httpOnly, gắn `Authorization: Bearer`, giữ nguyên method / query / body (kể cả multipart),
 * trả nguyên status + body. Laravel vẫn kiểm tra quyền mọi request.
 */
import { NextResponse, type NextRequest } from "next/server";
import { laravelUrl } from "@/lib/api-server";
import { ipChuyenTiep } from "@/lib/client-ip";
import { COOKIE_ROLE, COOKIE_TOKEN } from "@/lib/session";
import { THONG_BAO_LOI_MANG } from "@/lib/api";

const TIMEOUT_MS = 25_000;
const HEADER_CHUYEN_TIEP = ["accept", "content-type", "accept-language"];

async function proxy(request: NextRequest, ctx: RouteContext<"/api/backend/[...path]">) {
  const { path } = await ctx.params;
  // Mã hóa lại từng đoạn — chặn "..", "%2F" lách sang endpoint khác.
  if (path.some((p) => p === "." || p === "..")) {
    return NextResponse.json({ message: "Đường dẫn không hợp lệ." }, { status: 400 });
  }
  const dich = new URL(laravelUrl(path.map(encodeURIComponent).join("/")));
  dich.search = request.nextUrl.search;

  const headers = new Headers();
  for (const ten of HEADER_CHUYEN_TIEP) {
    const v = request.headers.get(ten);
    if (v) headers.set(ten, v);
  }
  if (!headers.has("accept")) headers.set("accept", "application/json");
  const ip = ipChuyenTiep(request.headers);
  if (ip) headers.set("x-forwarded-for", ip);

  const token = request.cookies.get(COOKIE_TOKEN)?.value;
  if (token) headers.set("authorization", `Bearer ${token}`);

  const coBody = !["GET", "HEAD"].includes(request.method);

  let res: Response;
  try {
    res = await fetch(dich, {
      method: request.method,
      headers,
      body: coBody ? await request.arrayBuffer() : undefined,
      signal: AbortSignal.timeout(TIMEOUT_MS),
      cache: "no-store",
      redirect: "manual",
    });
  } catch {
    return NextResponse.json({ message: THONG_BAO_LOI_MANG, code: "NETWORK" }, { status: 502 });
  }

  const out = new NextResponse(res.status === 204 ? null : await res.arrayBuffer(), { status: res.status });
  const ct = res.headers.get("content-type");
  if (ct) out.headers.set("content-type", ct);
  const cd = res.headers.get("content-disposition");
  if (cd) out.headers.set("content-disposition", cd);
  out.headers.set("cache-control", "no-store");

  // Token hết hạn / bị thu hồi → bỏ cookie để proxy.ts không coi là còn đăng nhập.
  if (res.status === 401 && token) {
    out.cookies.delete(COOKIE_TOKEN);
    out.cookies.delete(COOKIE_ROLE);
  }
  return out;
}

export { proxy as GET, proxy as POST, proxy as PUT, proxy as PATCH, proxy as DELETE };
