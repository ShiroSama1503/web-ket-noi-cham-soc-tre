"use client";

import { useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, Check, LoaderCircle, LogOut, Pencil, X } from "lucide-react";
import { getAccountProfile, updateAccountProfile } from "@/lib/api";
import { createClient } from "@/lib/supabase/client";

export default function ParentProfilePage() {
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [address, setAddress] = useState("");
  const [email, setEmail] = useState("");
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [editing, setEditing] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const supabase = useMemo(() => createClient(), []);
  const router = useRouter();

  useEffect(() => {
    let active = true;
    getAccountProfile()
      .then((data) => {
        if (!active) return;
        setName(data.user.ho_ten);
        setPhone(data.user.so_dien_thoai ?? "");
        setEmail(data.user.email);
        setAddress(data.profile?.dia_chi_chi_tiet ?? "");
      })
      .catch((caughtError: unknown) => {
        if (active) {
          setError(
            caughtError instanceof Error
              ? caughtError.message
              : "Không thể tải hồ sơ tài khoản.",
          );
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  async function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setMessage(null);
    setError(null);
    try {
      await updateAccountProfile({
        ho_ten: name.trim(),
        so_dien_thoai: phone.trim(),
        dia_chi_chi_tiet: address.trim(),
      });
      setMessage("Đã cập nhật hồ sơ tài khoản.");
      setEditing(false);
    } catch (caughtError) {
      setError(
        caughtError instanceof Error
          ? caughtError.message
          : "Không thể cập nhật hồ sơ tài khoản.",
      );
    } finally {
      setSaving(false);
    }
  }

  async function handleSignOut() {
    setLoggingOut(true);
    setError(null);
    const { error: signOutError } = await supabase.auth.signOut();
    if (signOutError) {
      setError("Không thể đăng xuất. Vui lòng thử lại.");
      setLoggingOut(false);
      return;
    }
    // Không gọi router.refresh() ngay sau khi chuyển trang (có thể hủy lệnh chuyển trang).
    router.replace("/");
  }

  if (loading) {
    return (
      <div className="flex min-h-[50vh] items-center justify-center text-sm text-slate-500">
        Đang tải hồ sơ tài khoản...
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
          <Link
            href="/parent/search"
            className="inline-flex min-h-11 items-center gap-2 rounded-xl px-2 text-sm font-bold text-teal-700 transition hover:bg-teal-50 hover:text-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
          >
            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
            Về tìm người giữ trẻ
          </Link>
          <h1 className="mt-4 text-3xl font-extrabold text-slate-900">
            Hồ sơ tài khoản
          </h1>
          <p className="mt-1 text-slate-500">
            Xem thông tin tài khoản và thông tin liên hệ của bạn.
          </p>
        </div>
        <button
          type="button"
          onClick={handleSignOut}
          disabled={loggingOut}
          aria-busy={loggingOut}
          className="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-4 text-sm font-bold text-rose-600 shadow-sm transition hover:bg-rose-50 active:scale-[.98] disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 sm:w-auto"
        >
          {loggingOut ? (
            <LoaderCircle className="h-4 w-4 animate-spin" aria-hidden="true" />
          ) : (
            <LogOut className="h-4 w-4" aria-hidden="true" />
          )}
          {loggingOut ? "Đang đăng xuất..." : "Đăng xuất"}
        </button>
      </div>

      {message && (
        <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-700">
          {message}
        </div>
      )}
      {error && (
        <div className="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
          {error}
        </div>
      )}

      {!editing ? (
        <section className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <h2 className="text-xl font-bold text-slate-900">Thông tin tài khoản</h2>
          <dl className="mt-6 divide-y divide-slate-100">
            <div className="grid gap-1 py-4 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt className="text-sm font-semibold text-slate-500">Email</dt>
              <dd className="text-slate-800">{email || "Chưa cập nhật"}</dd>
            </div>
            <div className="grid gap-1 py-4 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt className="text-sm font-semibold text-slate-500">Họ và tên</dt>
              <dd className="text-slate-800">{name || "Chưa cập nhật"}</dd>
            </div>
            <div className="grid gap-1 py-4 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt className="text-sm font-semibold text-slate-500">Số điện thoại</dt>
              <dd className="text-slate-800">{phone || "Chưa cập nhật"}</dd>
            </div>
            <div className="grid gap-1 py-4 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt className="text-sm font-semibold text-slate-500">Địa chỉ chi tiết</dt>
              <dd className="whitespace-pre-wrap text-slate-800">{address || "Chưa cập nhật"}</dd>
            </div>
          </dl>
          <button
            type="button"
            onClick={() => {
              setMessage(null);
              setError(null);
              setEditing(true);
            }}
            className="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 font-bold text-white shadow-sm transition hover:bg-teal-700 active:scale-[.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
          >
            <Pencil className="h-4 w-4" aria-hidden="true" />
            Thay đổi thông tin tài khoản
          </button>
        </section>
      ) : (
        <form
          onSubmit={handleSubmit}
          className="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
        >
          <div className="flex items-center justify-between gap-3">
            <h2 className="text-xl font-bold text-slate-900">Thay đổi thông tin tài khoản</h2>
            <button
              type="button"
              onClick={() => setEditing(false)}
              className="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-bold text-slate-600 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2"
            >
              <X className="h-4 w-4" aria-hidden="true" />
              Hủy
            </button>
          </div>
        <label className="block text-sm font-semibold text-slate-700">
          Email
          <input
            value={email}
            readOnly
            className="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-slate-500"
          />
        </label>
        <label className="block text-sm font-semibold text-slate-700">
          Họ và tên
          <input
            required
            value={name}
            onChange={(event) => setName(event.target.value)}
            className="mt-2 h-12 w-full rounded-xl border border-slate-300 px-4 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-100"
          />
        </label>
        <label className="block text-sm font-semibold text-slate-700">
          Số điện thoại
          <input
            type="tel"
            inputMode="tel"
            maxLength={30}
            autoComplete="tel"
            value={phone}
            onChange={(event) => setPhone(event.target.value)}
            className="mt-2 h-12 w-full rounded-xl border border-slate-300 px-4 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-100"
          />
        </label>
        <label className="block text-sm font-semibold text-slate-700">
          Địa chỉ chi tiết
          <textarea
            rows={3}
            maxLength={255}
            value={address}
            onChange={(event) => setAddress(event.target.value)}
            className="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-100"
          />
        </label>
        <button
          type="submit"
          disabled={saving}
          aria-busy={saving}
          className="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 font-bold text-white shadow-sm transition hover:bg-teal-700 active:scale-[.99] disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
        >
          {saving ? (
            <>
              <LoaderCircle className="h-4 w-4 animate-spin" aria-hidden="true" />
              Đang lưu...
            </>
          ) : (
            <>
              <Check className="h-4 w-4" aria-hidden="true" />
              Lưu thay đổi
            </>
          )}
        </button>
        </form>
      )}
    </div>
  );
}
