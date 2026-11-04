// app/auth/confirm/route.ts
// Xử lý link xác nhận email và link đặt lại mật khẩu từ Supabase.
// Hỗ trợ cả 2 dạng link:
//  - ?token_hash=...&type=...  (mẫu email dùng token_hash)
//  - ?code=...                 (luồng PKCE mặc định của @supabase/ssr)
import { createClient } from "@/lib/supabase/server";
import {
  createApplicationProfile,
  getRoleHome,
  normalizeApplicationRole,
} from "@/lib/auth-role";
import { type EmailOtpType, type Session } from "@supabase/supabase-js";
import { type NextRequest, NextResponse } from "next/server";

const RESET_PASSWORD_PATH = "/auth/reset-password";

export async function GET(request: NextRequest) {
  const { searchParams } = new URL(request.url);
  const token_hash = searchParams.get("token_hash");
  const code = searchParams.get("code");
  const type = searchParams.get("type") as EmailOtpType | null;
  const requestedNext = searchParams.get("next");

  const supabase = await createClient();
  let session: Session | null = null;

  if (token_hash && type) {
    const { data, error } = await supabase.auth.verifyOtp({ type, token_hash });
    if (!error) session = data.session;
  } else if (code) {
    const { data, error } = await supabase.auth.exchangeCodeForSession(code);
    if (!error) session = data.session;
  }

  if (!session) {
    return NextResponse.redirect(
      new URL("/auth/login?error=confirm_failed", request.url),
    );
  }

  // Link khôi phục mật khẩu: chuyển tới trang đặt mật khẩu mới.
  if (type === "recovery" || requestedNext === RESET_PASSWORD_PATH) {
    return NextResponse.redirect(new URL(RESET_PASSWORD_PATH, request.url));
  }

  const metadata = session.user.user_metadata ?? {};
  const role = normalizeApplicationRole(metadata.vai_tro ?? metadata.role);
  const name = metadata.ho_ten ?? metadata.full_name ?? session.user.email ?? "";
  const phone =
    typeof metadata.so_dien_thoai === "string"
      ? metadata.so_dien_thoai.trim()
      : undefined;

  if (role && name) {
    try {
      await createApplicationProfile(session.access_token, name, role, phone);
    } catch {
      return NextResponse.redirect(
        new URL("/auth/login?error=profile_failed", request.url),
      );
    }
  }

  const next =
    requestedNext &&
    ((role === "PHU_HUYNH" && requestedNext.startsWith("/parent/")) ||
      (role === "NGUOI_GIU_TRE" && requestedNext.startsWith("/caregiver/")))
      ? requestedNext
      : role
        ? getRoleHome(role)
        : "/auth";
  return NextResponse.redirect(new URL(next, request.url));
}
