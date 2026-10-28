"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { FormEvent, useState } from "react";
import { ArrowLeft, Heart, LoaderCircle, LogIn, UserPlus } from "lucide-react";
import { createSupabaseBrowserClient } from "@/lib/supabase";

type AuthMode = "login" | "signup";
type ApplicationRole = "PHU_HUYNH" | "NGUOI_GIU_TRE";

export default function AuthPage() {
  const router = useRouter();
  const [mode, setMode] = useState<AuthMode>("login");
  const [name, setName] = useState("");
  const [role, setRole] = useState<ApplicationRole>("PHU_HUYNH");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  async function createApplicationProfile(accessToken: string) {
    const apiBase = (
      process.env.NEXT_PUBLIC_LARAVEL_API_URL ||
      process.env.LARAVEL_API_URL ||
      "http://127.0.0.1:8000"
    ).replace(/\/+$/, "");
    const response = await fetch(`${apiBase}/api/auth/profile`, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${accessToken}`,
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ name, role }),
    });

    if (!response.ok) {
      const result = (await response.json().catch(() => null)) as {
        message?: string;
      } | null;
      throw new Error(result?.message || "Không thể tạo hồ sơ ứng dụng.");
    }
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError("");
    setMessage("");
    setLoading(true);

    try {
      const supabase = createSupabaseBrowserClient();
      const result =
        mode === "login"
          ? await supabase.auth.signInWithPassword({ email, password })
          : await supabase.auth.signUp({
              email,
              password,
              options: {
                data: {
                  full_name: name,
                  role,
                },
              },
            });

      if (result.error) {
        throw result.error;
      }

      if (mode === "signup") {
        if (result.data.session) {
          await createApplicationProfile(result.data.session.access_token);
          setMessage("Đăng ký thành công. Bạn có thể bắt đầu sử dụng dịch vụ.");
        } else {
          setMessage(
            "Đăng ký thành công. Hãy kiểm tra email để xác nhận tài khoản trước khi đăng nhập.",
          );
        }
      } else {
        router.push("/");
      }
    } catch (caughtError) {
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Đã xảy ra lỗi. Vui lòng thử lại.",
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
            <h1 className="mt-4 text-2xl font-bold text-slate-900">
              {mode === "login" ? "Chào mừng trở lại" : "Tạo tài khoản mới"}
            </h1>
            <p className="mt-2 text-sm leading-6 text-slate-600">
              {mode === "login"
                ? "Đăng nhập để quản lý hồ sơ và lịch chăm sóc."
                : "Tham gia Kết Nối Chăm Sóc Trẻ an toàn và minh bạch."}
            </p>
          </div>

          <div className="mb-6 grid grid-cols-2 rounded-xl bg-slate-100 p-1">
            <button
              type="button"
              onClick={() => setMode("login")}
              className={`min-h-12 rounded-lg text-sm font-bold ${
                mode === "login" ? "bg-white text-teal-700 shadow-sm" : "text-slate-600"
              }`}
            >
              Đăng nhập
            </button>
            <button
              type="button"
              onClick={() => setMode("signup")}
              className={`min-h-12 rounded-lg text-sm font-bold ${
                mode === "signup" ? "bg-white text-teal-700 shadow-sm" : "text-slate-600"
              }`}
            >
              Đăng ký
            </button>
          </div>

          <form onSubmit={handleSubmit} className="space-y-5">
            {mode === "signup" && (
              <>
                <label className="block">
                  <span className="mb-2 block text-base font-semibold text-slate-800">
                    Họ và tên
                  </span>
                  <input
                    required
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    className="h-12 w-full rounded-xl border-2 border-slate-200 px-4 text-base outline-none focus:border-teal-600"
                    placeholder="Ví dụ: Nguyễn Minh Anh"
                  />
                </label>
                <label className="block">
                  <span className="mb-2 block text-base font-semibold text-slate-800">
                    Bạn tham gia với vai trò
                  </span>
                  <select
                    value={role}
                    onChange={(event) => setRole(event.target.value as ApplicationRole)}
                    className="h-12 w-full rounded-xl border-2 border-slate-200 bg-white px-4 text-base outline-none focus:border-teal-600"
                  >
                    <option value="PHU_HUYNH">Phụ huynh</option>
                    <option value="NGUOI_GIU_TRE">Người giữ trẻ / Gia sư</option>
                  </select>
                </label>
              </>
            )}

            <label className="block">
              <span className="mb-2 block text-base font-semibold text-slate-800">
                Email
              </span>
              <input
                required
                type="email"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                className="h-12 w-full rounded-xl border-2 border-slate-200 px-4 text-base outline-none focus:border-teal-600"
                placeholder="ban@example.com"
              />
            </label>

            <label className="block">
              <span className="mb-2 block text-base font-semibold text-slate-800">
                Mật khẩu
              </span>
              <input
                required
                minLength={8}
                type="password"
                value={password}
                onChange={(event) => setPassword(event.target.value)}
                className="h-12 w-full rounded-xl border-2 border-slate-200 px-4 text-base outline-none focus:border-teal-600"
                placeholder="Tối thiểu 8 ký tự"
              />
            </label>

            {error && (
              <p role="alert" className="rounded-xl bg-rose-50 p-4 text-sm font-medium text-rose-700">
                {error}
              </p>
            )}
            {message && (
              <p role="status" className="rounded-xl bg-teal-50 p-4 text-sm font-medium text-teal-800">
                {message}
              </p>
            )}

            <button
              type="submit"
              disabled={loading}
              className="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-6 text-base font-bold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {loading ? (
                <LoaderCircle className="h-5 w-5 animate-spin" />
              ) : mode === "login" ? (
                <LogIn className="h-5 w-5" />
              ) : (
                <UserPlus className="h-5 w-5" />
              )}
              {mode === "login" ? "Đăng nhập" : "Tạo tài khoản"}
            </button>
          </form>
        </section>
      </div>
    </main>
  );
}
