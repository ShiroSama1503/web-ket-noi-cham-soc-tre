"use client";

import Link from "next/link";
import { FormEvent, useState } from "react";
import { ArrowLeft, Heart, LoaderCircle } from "lucide-react";
import { createSupabaseBrowserClient } from "@/lib/supabase";

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setMessage("");
    setError("");
    setLoading(true);

    try {
      const supabase = createSupabaseBrowserClient();
      const { error: resetError } = await supabase.auth.resetPasswordForEmail(email, {
        redirectTo: `${window.location.origin}/auth/confirm?next=/auth/reset-password`,
      });

      if (resetError) throw resetError;
      setMessage("Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu.");
    } catch (caughtError) {
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Không thể gửi yêu cầu. Vui lòng thử lại.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="min-h-screen bg-slate-50 px-4 py-10 sm:py-16">
      <div className="mx-auto max-w-md">
        <Link
          href="/"
          className="mb-8 inline-flex min-h-12 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-slate-700 hover:bg-white"
        >
          <ArrowLeft className="h-5 w-5" />
          Về trang chủ
        </Link>

        <section className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <div className="mb-8 text-center">
            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
              <Heart className="h-7 w-7 fill-teal-600" />
            </div>
            <h1 className="mt-4 text-2xl font-bold text-slate-900">Quên mật khẩu</h1>
            <p className="mt-2 text-sm leading-6 text-slate-600">
              Nhập email để nhận liên kết đặt lại mật khẩu.
            </p>
          </div>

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
              <label htmlFor="email" className="mb-1.5 block text-sm font-semibold text-slate-700">
                Email
              </label>
              <input
                id="email"
                type="email"
                required
                autoComplete="email"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                placeholder="email@example.com"
                className="h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500"
              />
            </div>
            <button
              type="submit"
              disabled={loading}
              className="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 text-base font-bold text-white transition-colors hover:bg-teal-700 disabled:bg-teal-300"
            >
              {loading && <LoaderCircle className="h-5 w-5 animate-spin" />}
              {loading ? "Đang gửi..." : "Gửi liên kết đặt lại mật khẩu"}
            </button>
          </form>

          <p className="mt-6 text-center text-sm text-slate-500">
            Đã nhớ mật khẩu?{" "}
            <Link href="/auth/login" className="font-semibold text-teal-600 hover:text-teal-700">
              Đăng nhập
            </Link>
          </p>
        </section>
      </div>
    </main>
  );
}
