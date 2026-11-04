"use client";

import { Suspense, useLayoutEffect, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import {
  ApplicationRole,
  authPageUrl,
  createApplicationProfile,
  postLoginPath,
  roleForPath,
} from "@/lib/auth-role";

export default function RegisterPage() {
  return (
    <Suspense fallback={<div className="min-h-screen bg-gradient-to-br from-teal-50 via-white to-slate-50" />}>
      <RegisterForm />
    </Suspense>
  );
}

function RegisterForm() {
  const router = useRouter();
  const supabase = createClient();
  // Trang cần quay lại sau khi đăng ký (VD người dùng bấm "Kênh Người Giữ Trẻ" khi chưa đăng nhập).
  const requestedRedirect = useSearchParams().get("redirect");

  const [step, setStep] = useState<1 | 2>(1);
  const [form, setForm] = useState({
    ho_ten: "",
    email: "",
    so_dien_thoai: "",
    password: "",
    confirmPassword: "",
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [role, setRole] = useState<ApplicationRole>(
    () => roleForPath(requestedRedirect) ?? "PHU_HUYNH",
  );

  // Đặt lại form khi Next.js ẩn trang này (cacheComponents giữ state qua <Activity>),
  // để lần quay lại không còn nút "đang xử lý", mật khẩu cũ hay màn "Đăng ký thành công".
  useLayoutEffect(() => {
    return () => {
      setLoading(false);
      setError(null);
      setSuccess(false);
      setShowPassword(false);
      setStep(1);
      setForm((prev) => ({ ...prev, password: "", confirmPassword: "" }));
    };
  }, []);

  const update = (field: string, value: string) =>
    setForm((prev) => ({ ...prev, [field]: value }));

  const handleStep1 = (e: React.FormEvent) => {
    e.preventDefault();
    if (!form.ho_ten.trim() || !form.email.trim() || !form.so_dien_thoai.trim()) {
      setError("Vui lòng điền đủ tất cả các trường thông tin.");
      return;
    }
    setError(null);
    setStep(2);
  };

  const handleRegister = async (e: React.FormEvent) => {
    e.preventDefault();
    if (form.password !== form.confirmPassword) {
      setError("Mật khẩu xác nhận không khớp.");
      return;
    }
    if (form.password.length < 8) {
      setError("Mật khẩu phải có ít nhất 8 ký tự.");
      return;
    }

    setLoading(true);
    setError(null);

    const redirectUrl =
      typeof window !== "undefined"
        ? `${window.location.origin}/auth/confirm${
            requestedRedirect && roleForPath(requestedRedirect)
              ? `?next=${encodeURIComponent(requestedRedirect)}`
              : ""
          }`
        : undefined;

    let signUpData: Awaited<ReturnType<typeof supabase.auth.signUp>>["data"];
    let authError: { message: string; status?: number } | null;
    try {
      ({ data: signUpData, error: authError } = await supabase.auth.signUp({
        email: form.email.trim(),
        password: form.password,
        options: {
          data: {
            ho_ten: form.ho_ten.trim(),
            so_dien_thoai: form.so_dien_thoai.trim(),
            vai_tro: role,
            role,
          },
          emailRedirectTo: redirectUrl,
        },
      }));
    } catch {
      // signUp có thể ném lỗi (mất mạng) thay vì trả về `error`: không để nút kẹt ở trạng thái chờ.
      setError("Không kết nối được máy chủ đăng ký. Vui lòng kiểm tra mạng rồi thử lại.");
      setLoading(false);
      return;
    }

    if (authError) {
      if (authError.message.includes("already registered") || authError.message.includes("User already registered")) {
        setError("Email này đã được đăng ký trên hệ thống. Vui lòng bấm Đăng nhập bên dưới hoặc dùng email khác.");
      } else if (authError.message.includes("rate limit") || authError.status === 429) {
        setError(
          "⚠️ Giới hạn gửi email của Supabase miễn phí đã chạm mức (3 email/giờ). Vui lòng vào trang quản trị Supabase Dashboard > Authentication > Providers > Email và TẮT tùy chọn 'Confirm email' để tạo tài khoản ngay lập tức mà không cần gửi mail."
        );
      } else {
        setError(`Đăng ký thất bại: ${authError.message}`);
      }
      setLoading(false);
      return;
    }

    // Nếu Confirm email trong Supabase đã tắt -> Supabase trả về session ngay lập tức
    if (signUpData?.session) {
      try {
        await createApplicationProfile(
          signUpData.session.access_token,
          form.ho_ten.trim(),
          role,
          form.so_dien_thoai.trim(),
        );
      } catch (caughtError) {
        setError(
          caughtError instanceof Error
            ? caughtError.message
            : "Không thể tạo hồ sơ ứng dụng.",
        );
        setLoading(false);
        return;
      }
      // Không gọi router.refresh() ngay sau khi chuyển trang (có thể hủy lệnh chuyển trang).
      router.replace(postLoginPath(role, requestedRedirect));
      return;
    }

    // Nếu Confirm email vẫn bật -> thông báo kiểm tra email
    setSuccess(true);
    setLoading(false);
  };

  if (success) {
    return (
      <div className="min-h-screen bg-gradient-to-br from-teal-50 via-white to-slate-50 flex items-center justify-center p-4">
        <div className="w-full max-w-md text-center bg-white rounded-3xl p-8 border border-slate-200 shadow-sm">
          <div className="w-20 h-20 rounded-full bg-teal-100 flex items-center justify-center mx-auto mb-6">
            <svg className="w-10 h-10 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <h2 className="text-2xl font-bold text-slate-900 mb-2">Đăng ký thành công!</h2>
          <p className="text-slate-600 mb-4 text-base leading-relaxed">
            Link xác nhận kích hoạt tài khoản đã được gửi đến <strong className="text-slate-900">{form.email}</strong>.
          </p>
          <div className="p-4 bg-amber-50 rounded-2xl border border-amber-200 text-amber-800 text-xs text-left mb-6 leading-relaxed">
            💡 <strong>Mẹo kiểm thử:</strong> Nếu không nhận được thư, hãy kiểm tra hòm thư Rác (Spam). Hoặc vào Supabase Dashboard &gt; Authentication &gt; Providers &gt; Email và tắt <strong>Confirm email</strong> để đăng ký không cần xác minh.
          </div>
          <Link
            href={authPageUrl("login", requestedRedirect)}
            className="inline-flex items-center justify-center w-full h-12 rounded-xl bg-teal-600 text-white font-bold hover:bg-teal-700 transition"
          >
            Đến trang đăng nhập →
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-teal-50 via-white to-slate-50 flex items-center justify-center p-4">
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
          <h1 className="text-2xl font-extrabold text-slate-900">Đăng ký tài khoản</h1>
          <p className="text-slate-500 mt-1">Bước {step}/2: {step === 1 ? "Thông tin cá nhân" : "Tạo mật khẩu"}</p>
        </div>

        {/* Progress */}
        <div className="flex gap-2 mb-6">
          {[1, 2].map((s) => (
            <div
              key={s}
              className={`h-1.5 flex-1 rounded-full transition-colors ${s <= step ? "bg-teal-500" : "bg-slate-200"}`}
            />
          ))}
        </div>

        <div className="bg-white rounded-3xl shadow-sm border border-slate-200 p-8">
          {error && (
            <div className="mb-5 flex items-start gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm leading-relaxed">
              <svg className="w-5 h-5 flex-shrink-0 mt-0.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <div>{error}</div>
            </div>
          )}

          {/* Bước 1 — Thông tin cá nhân */}
          {step === 1 && (
            <form onSubmit={handleStep1} className="space-y-5">
              <h2 className="text-lg font-bold text-slate-800 mb-1">Thông tin cá nhân</h2>

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5">Họ và tên</label>
                <input
                  type="text"
                  required
                  value={form.ho_ten}
                  onChange={(e) => update("ho_ten", e.target.value)}
                  placeholder="Nguyễn Thị An"
                  className="w-full h-12 px-4 rounded-xl border border-slate-300 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                />
              </div>

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                <input
                  type="email"
                  required
                  value={form.email}
                  onChange={(e) => update("email", e.target.value)}
                  placeholder="an.nguyen@email.com"
                  className="w-full h-12 px-4 rounded-xl border border-slate-300 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                />
              </div>

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5">Số điện thoại</label>
                <input
                  type="tel"
                  required
                  maxLength={20}
                  value={form.so_dien_thoai}
                  onChange={(e) => update("so_dien_thoai", e.target.value)}
                  placeholder="Nhập số điện thoại"
                  className="w-full h-12 px-4 rounded-xl border border-slate-300 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                />
              </div>

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5" htmlFor="role">
                  Vai trò sử dụng
                </label>
                <select
                  id="role"
                  value={role}
                  onChange={(e) => setRole(e.target.value as ApplicationRole)}
                  className="w-full h-12 px-4 rounded-xl border border-slate-300 bg-white text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                >
                  <option value="PHU_HUYNH">Phụ huynh</option>
                  <option value="NGUOI_GIU_TRE">Người giữ trẻ / Gia sư</option>
                </select>
              </div>

              <button
                type="submit"
                className="w-full h-12 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base transition-colors cursor-pointer"
              >
                Tiếp theo →
              </button>
            </form>
          )}

          {/* Bước 2 — Tạo mật khẩu */}
          {step === 2 && (
            <form onSubmit={handleRegister} className="space-y-5">
              <h2 className="text-lg font-bold text-slate-800 mb-1">Tạo mật khẩu</h2>

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5">Mật khẩu</label>
                <div className="relative">
                  <input
                    type={showPassword ? "text" : "password"}
                    required
                    minLength={8}
                    value={form.password}
                    onChange={(e) => update("password", e.target.value)}
                    placeholder="Ít nhất 8 ký tự"
                    className="w-full h-12 px-4 pr-12 rounded-xl border border-slate-300 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword(!showPassword)}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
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

              <div>
                <label className="block text-sm font-semibold text-slate-700 mb-1.5">Xác nhận mật khẩu</label>
                <input
                  type="password"
                  required
                  value={form.confirmPassword}
                  onChange={(e) => update("confirmPassword", e.target.value)}
                  placeholder="Nhập lại mật khẩu"
                  className="w-full h-12 px-4 rounded-xl border border-slate-300 text-base focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition"
                />
              </div>

              <div className="flex gap-3">
                <button
                  type="button"
                  onClick={() => { setStep(1); setError(null); }}
                  className="flex-1 h-12 rounded-xl border-2 border-slate-200 text-slate-700 font-bold text-base hover:border-slate-300 transition cursor-pointer"
                >
                  ← Quay lại
                </button>
                <button
                  type="submit"
                  disabled={loading}
                  className="flex-1 h-12 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:bg-teal-300 text-white font-bold text-base transition-colors flex items-center justify-center gap-2 cursor-pointer"
                >
                  {loading ? (
                    <>
                      <svg className="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                      </svg>
                      Đang xử lý...
                    </>
                  ) : "Đăng ký"}
                </button>
              </div>
            </form>
          )}

          <div className="mt-6 text-center text-sm text-slate-500">
            Đã có tài khoản?{" "}
            <Link href={authPageUrl("login", requestedRedirect)} className="text-teal-600 hover:text-teal-700 font-semibold">
              Đăng nhập
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
