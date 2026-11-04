"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { FormEvent, useEffect, useState } from "react";
import { ArrowLeft, KeyRound, LoaderCircle } from "lucide-react";
import { createSupabaseBrowserClient } from "@/lib/supabase";

const MIN_PASSWORD_LENGTH = 8;

export default function ResetPasswordPage() {
  const router = useRouter();
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [loading, setLoading] = useState(false);
  const [hasSession, setHasSession] = useState<boolean | null>(null);

  // Trang này chỉ dùng được khi đã đi qua link khôi phục trong email
  // (route /auth/confirm đã tạo phiên đăng nhập tạm thời).
  useEffect(() => {
    let active = true;
    createSupabaseBrowserClient()
      .auth.getUser()
      .then(({ data }) => {
        if (active) setHasSession(Boolean(data.user));
      })
      .catch(() => {
        if (active) setHasSession(false);
      });
    return () => {
      active = false;
    };
  }, []);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError("");
    setMessage("");

    if (password.length < MIN_PASSWORD_LENGTH) {
      setError(`Mật khẩu phải có ít nhất ${MIN_PASSWORD_LENGTH} ký tự.`);
      return;
    }
    if (password !== confirmPassword) {
      setError("Mật khẩu nhập lại không khớp.");
      return;
    }

    setLoading(true);
    try {
      const supabase = createSupabaseBrowserClient();
      const { error: updateError } = await supabase.auth.updateUser({ password });
      if (updateError) throw updateError;

      // Đăng xuất để người dùng đăng nhập lại bằng mật khẩu mới.
      await supabase.auth.signOut();
      setMessage("Đã đổi mật khẩu thành công. Đang chuyển tới trang đăng nhập...");
      setTimeout(() => router.replace("/auth/login"), 1500);
    } catch (caughtError) {
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Không thể đổi mật khẩu. Vui lòng thử lại.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="min-h-screen bg-slate-50 px-4 py-10 sm:py-16">
      <div className="mx-auto max-w-md">
        <Link
          href="/auth/login"
          className="mb-8 inline-flex min-h-12 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-slate-700 hover:bg-white"
        >
          <ArrowLeft className="h-5 w-5" />
          Về trang đăng nhập
        </Link>

        <section className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <div className="mb-8 text-center">
            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
              <KeyRound className="h-7 w-7" />
            </div>
            <h1 className="mt-4 text-2xl font-bold text-slate-900">Đặt mật khẩu mới</h1>
            <p className="mt-2 text-sm leading-6 text-slate-600">
              Nhập mật khẩu mới cho tài khoản của bạn.
            </p>
          </div>

          {hasSession === null && (
            <div className="flex justify-center py-6 text-slate-500">
              <LoaderCircle className="h-6 w-6 animate-spin" />
            </div>
          )}

          {hasSession === false && (
            <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
              Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.{" "}
              <Link href="/auth/forgot-password" className="font-semibold underline">
                Gửi lại liên kết
              </Link>
              .
            </div>
          )}

          {hasSession && (
            <>
              {message && (
                <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                  {message}
                </div>
              )}
              {error && (
                <div className="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                  {error}
                </div>
              )}

              <form onSubmit={handleSubmit} className="space-y-5">
                <div>
                  <label htmlFor="password" className="mb-1.5 block text-sm font-semibold text-slate-700">
                    Mật khẩu mới
                  </label>
                  <input
                    id="password"
                    type="password"
                    required
                    minLength={MIN_PASSWORD_LENGTH}
                    autoComplete="new-password"
                    value={password}
                    onChange={(event) => setPassword(event.target.value)}
                    className="h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label htmlFor="confirm-password" className="mb-1.5 block text-sm font-semibold text-slate-700">
                    Nhập lại mật khẩu mới
                  </label>
                  <input
                    id="confirm-password"
                    type="password"
                    required
                    minLength={MIN_PASSWORD_LENGTH}
                    autoComplete="new-password"
                    value={confirmPassword}
                    onChange={(event) => setConfirmPassword(event.target.value)}
                    className="h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <button
                  type="submit"
                  disabled={loading || Boolean(message)}
                  className="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 text-base font-bold text-white transition-colors hover:bg-teal-700 disabled:bg-teal-300"
                >
                  {loading && <LoaderCircle className="h-5 w-5 animate-spin" />}
                  {loading ? "Đang lưu..." : "Lưu mật khẩu mới"}
                </button>
              </form>
            </>
          )}
        </section>
      </div>
    </main>
  );
}
