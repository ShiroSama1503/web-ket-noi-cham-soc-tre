// app/auth/confirm/route.ts
// Xử lý email confirmation link từ Supabase
import { createClient } from "@/lib/supabase/server";
import {
  createApplicationProfile,
  getRoleHome,
  normalizeApplicationRole,
} from "@/lib/auth-role";
import { type EmailOtpType } from "@supabase/supabase-js";
import { type NextRequest, NextResponse } from "next/server";

export async function GET(request: NextRequest) {
  const { searchParams } = new URL(request.url);
  const token_hash = searchParams.get("token_hash");
  const type = searchParams.get("type") as EmailOtpType | null;
  const requestedNext = searchParams.get("next");

  if (token_hash && type) {
    const supabase = await createClient();
    const { data, error } = await supabase.auth.verifyOtp({ type, token_hash });

    if (!error && data.session) {
      const metadata = data.session.user.user_metadata ?? {};
      const role = normalizeApplicationRole(metadata.vai_tro ?? metadata.role);
      const name =
        metadata.ho_ten ?? metadata.full_name ?? data.session.user.email ?? "";
      const phone =
        typeof metadata.so_dien_thoai === "string"
          ? metadata.so_dien_thoai.trim()
          : undefined;

      if (role && name) {
        try {
          await createApplicationProfile(
            data.session.access_token,
            name,
            role,
            phone,
          );
        } catch {
          return NextResponse.redirect(
            new URL("/auth/login?error=profile_failed", request.url),
          );
        }
      }

      const next =
        requestedNext &&
        ((role === "PHU_HUYNH" && requestedNext.startsWith("/parent/")) ||
          (role === "NGUOI_GIU_TRE" &&
            requestedNext.startsWith("/caregiver/")))
          ? requestedNext
          : role
            ? getRoleHome(role)
            : "/auth";
      return NextResponse.redirect(new URL(next, request.url));
    }
  }

  // Xác nhận thất bại
  return NextResponse.redirect(new URL("/auth/login?error=confirm_failed", request.url));
}
