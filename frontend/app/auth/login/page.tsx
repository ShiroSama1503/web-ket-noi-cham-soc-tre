"use client";

import { useState, useEffect, useLayoutEffect, Suspense } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import Link from "next/link";
import { createClient } from "@/lib/supabase/client";
import {
  ApplicationRoleError,
  authPageUrl,
  getOrCreateApplicationRole,
  postLoginPath,
} from "@/lib/auth-role";

/**
 * Lỗi cho thấy tài khoản không dùng được (phiên sai, bị khóa, thiếu hồ sơ / vai trò):
 * đăng xuất để người dùng đăng nhập lại. Lỗi mạng / máy chủ thì giữ phiên để thử lại.
 */
function isAccountError(error: unknown) {
  return error instanceof ApplicationRoleError && [401, 403, 404, 422].includes(error.status);
}

function LoginForm() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const requestedRedirect = searchParams.get("redirect");

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [showPassword, setShowPassword] = useState(false);

  // next.config.ts bật cacheComponents: khi chuyển trang, Next.js chỉ ẨN trang này
  // (React <Activity>) chứ không gỡ đi, nên state được giữ lại. Nếu không đặt lại, lần
  // quay lại sau (VD sau khi đăng xuất, hoặc bấm Back) nút vẫn "Đang đăng nhập..." và
  // bị khóa. Cleanup của useLayoutEffect chạy ngay khi trang bị ẩn.
  useLayoutEffect(() => {
    return () => {
      setLoading(false);
      setPassword("");
      setShowPassword(false);
      setError(null);
    };
  }, []);

  const callbackError = searchParams.get("error");
  const callbackErrorMessage =
    callbackError === "profile_failed"
      ? "Không thể tạo hồ sơ ứng dụng sau khi xác nhận email."
      : callbackError === "confirm_failed"
        ? "Liên kết xác nhận email không hợp lệ hoặc đã hết hạn."
        : null;
  const visibleError = error ?? callbackErrorMessage;

  const supabase = createClient();

  useEffect(() => {
    supabase.auth.getSession().then(({ data: { session } }) => {
      if (session) {
        getOrCreateApplicationRole(session, session.user.email ?? "")
          .then((role) => {
            if (role) router.replace(postLoginPath(role, requestedRedirect));
          })
          .catch(async (caughtError) => {
            if (isAccountError(caughtError)) await supabase.auth.signOut();
            setError(
              caughtError instanceof Error
                ? caughtError.message
                : "Không thể xác định vai trò tài khoản.",
            );
          });
      }
    });
  }, [requestedRedirect, router, supabase.auth]);

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);

    let data: Awaited<ReturnType<typeof supabase.auth.signInWithPassword>>["data"];
    let authError: { message: string } | null;
    try {
      ({ data, error: authError } = await supabase.auth.signInWithPassword({
        email: email.trim(),
        password,
      }));
    } catch {
      // signInWithPassword có thể ném lỗi (mất mạng, Supabase không phản hồi) thay vì trả về
      // `error`; nếu không bắt, nút sẽ kẹt ở trạng thái "Đang đăng nhập..." mãi.
      setError("Không kết nối được máy chủ đăng nhập. Vui lòng kiểm tra mạng rồi thử lại.");
      setLoading(false);
      return;
    }

    if (authError) {
      setError(
        authError.message.includes("Invalid login credentials")
          ? "Email hoặc mật khẩu không đúng."
          : authError.message.includes("Email not confirmed")
          ? "Email chưa được xác nhận. Vui lòng kiểm tra hộp thư hoặc tắt tính năng 'Confirm email' trong Supabase Auth Settings khi test local."
          : `Đăng nhập thất bại: ${authError.message}`
      );
      setLoading(false);
      return;
    }

    try {
      if (!data.user || !data.session) {
        throw new Error("Supabase không trả về phiên đăng nhập hợp lệ.");
      }
      const role = await getOrCreateApplicationRole(data.session, data.user.email ?? email.trim());
      // replace (không quay lại trang đăng nhập bằng nút Back). Không gọi router.refresh()
      // ngay sau đó: refresh tải lại trang hiện tại (đăng nhập) và có thể hủy lệnh chuyển
      // trang, làm nút "Đang đăng nhập..." xoay mãi. Ứng dụng không đọc phiên ở server
      // nên không cần refresh.
      router.replace(postLoginPath(role, requestedRedirect));
    } catch (caughtError) {
      if (isAccountError(caughtError)) await supabase.auth.signOut();
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Không thể xác định vai trò tài khoản.",
      );
      setLoading(false);
    }
  };

  return (
    <div className="w-full max-w-md">
      {/* Logo */}
      <div className="text-center mb-8">
        <Link href="/" className="inline-flex w-16 h-16 rounded-2xl bg-teal-600 items-center justify-center shadow-lg mb-4 hover:bg-teal-700 transition">
          <svg className="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
          </svg>
        </Link>
        <Link href="/" className="block text-sm font-semibold text-teal-700 hover:text-teal-800 mb-3">
          Về trang chủ
        </Link>
        <h1 className="text-2xl font-extrabold text-slate-900">Đăng nhập CareNest</h1>
        <p className="text-slate-500 mt-1 text-base">Dành cho phụ huynh và người giữ trẻ</p>
      </div>

      {/* Card */}
      <div className="bg-white rounded-3xl shadow-sm border border-slate-200 p-8">
        {visibleError && (
          <div className="mb-5 flex items-start gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm leading-relaxed">
            <svg className="w-5 h-5 flex-shrink-0 mt-0.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>{visibleError}</div>
          </div>
        )}

        <form onSubmit={handleLogin} className="space-y-5">
          {/* Email */}
          <div>
            <label className="block text-sm font-semibold text-slate-700 mb-1.5" htmlFor="email">
              Email
            </label>
            <input
              id="email"
              type="email"
              autoComplete="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="nguoigiu@email.com"
              className="w-full h-12 px-4 rounded-xl border border-slate-300 bg-white text-slate-900 placeholder-slate-400 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
            />
          </div>

          {/* Password */}
          <div>
            <div className="flex items-center justify-between mb-1.5">
              <label className="block text-sm font-semibold text-slate-700" htmlFor="password">
                Mật khẩu
              </label>
              <Link href="/auth/forgot-password" className="text-sm text-teal-600 hover:text-teal-700 font-medium">
                Quên mật khẩu?
              </Link>
            </div>
            <div className="relative">
              <input
                id="password"
                type={showPassword ? "text" : "password"}
                autoComplete="current-password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full h-12 px-4 pr-12 rounded-xl border border-slate-300 bg-white text-slate-900 placeholder-slate-400 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
              />
              <button
                type="button"
                onClick={() => setShowPassword(!showPassword)}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition p-1"
                aria-label={showPassword ? "Ẩn mật khẩu" : "Hiện mật khẩu"}
              >
                {showPassword ? (
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                  </svg>
                ) : (
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                )}
              </button>
            </div>
          </div>

          {/* Submit */}
          <button
            type="submit"
            disabled={loading}
            className="w-full h-12 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:bg-teal-300 text-white font-bold text-base transition-colors flex items-center justify-center gap-2 cursor-pointer"
          >
            {loading ? (
              <>
                <svg className="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Đang đăng nhập...
              </>
            ) : (
              "Đăng nhập"
            )}
          </button>
        </form>

        <div className="mt-6 text-center text-sm text-slate-500">
          Chưa có tài khoản?{" "}
          <Link href={authPageUrl("register", requestedRedirect)} className="text-teal-600 hover:text-teal-700 font-semibold">
            Đăng ký ngay
          </Link>
        </div>
      </div>

      <p className="text-center text-xs text-slate-400 mt-6">© 2025 CareNest — An toàn, uy tín, tận tâm</p>
    </div>
  );
}

export default function LoginPage() {
  return (
    <div className="min-h-screen bg-gradient-to-br from-teal-50 via-white to-slate-50 flex items-center justify-center p-4">
      <Suspense fallback={<div className="w-full max-w-md h-96 bg-white rounded-3xl animate-pulse" />}>
        <LoginForm />
      </Suspense>
    </div>
  );
}
