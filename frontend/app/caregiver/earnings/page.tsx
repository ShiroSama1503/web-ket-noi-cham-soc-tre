"use client";

import { FormEvent, useEffect, useState } from "react";
import { getCaregiverEarnings, withdrawCaregiverEarnings } from "@/lib/api";

const money = (value: number) => `${value.toLocaleString("vi-VN")} đ`;

export default function CaregiverEarningsPage() {
  const [data, setData] = useState<Awaited<ReturnType<typeof getCaregiverEarnings>> | null>(null);
  const [amount, setAmount] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [open, setOpen] = useState(false);
  const [withdrawing, setWithdrawing] = useState(false);

  async function load() {
    try { setData(await getCaregiverEarnings()); } catch (e) { setError(e instanceof Error ? e.message : "Không thể tải thu nhập."); }
  }
  useEffect(() => {
    let active = true;
    getCaregiverEarnings().then(result => { if (active) setData(result); }).catch(e => {
      if (active) setError(e instanceof Error ? e.message : "Không thể tải thu nhập.");
    });
    return () => { active = false; };
  }, []);

  async function submit(e: FormEvent) {
    e.preventDefault(); setError(null); setMessage(null);
    const value = Number(amount.replace(/[^\d]/g, ""));
    if (!Number.isFinite(value) || value <= 0) { setError("Vui lòng nhập số tiền hợp lệ."); return; }
    if (!data || value > data.summary.available_balance) { setError("Số tiền rút vượt quá số dư khả dụng."); return; }
    try {
      setWithdrawing(true);
      const result = await withdrawCaregiverEarnings(value);
      setMessage(result.message); setOpen(false); setAmount(""); await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Không thể gửi yêu cầu rút tiền."); }
    finally { setWithdrawing(false); }
  }

  if (!data) return <div className="p-8 text-slate-500">{error || "Đang tải dữ liệu..."}</div>;
  const bankLabel = data.bank.has_account_number
    ? `${data.bank.ten_ngan_hang} - ${data.bank.chu_tai_khoan}`
    : "Chưa cập nhật tài khoản ngân hàng";

  return <div className="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 lg:px-8">
    <div className="mx-auto max-w-6xl">
      <div className="mb-8 flex flex-col justify-between gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-center">
        <div><h1 className="text-3xl font-extrabold text-slate-900">Quản lý thu nhập & doanh thu</h1><p className="mt-1 text-slate-600">Số liệu lấy từ các ca đã hoàn thành và giao dịch quyết toán.</p></div>
        <button disabled={!data.bank.has_account_number || data.summary.available_balance < 10000} onClick={() => setOpen(true)} className="rounded-xl bg-teal-600 px-6 py-3 font-bold text-white disabled:cursor-not-allowed disabled:bg-slate-300">Rút tiền về ngân hàng</button>
      </div>
      {error && <div role="alert" className="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 font-semibold text-rose-700">{error}</div>}
      {message && <div role="status" className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-semibold text-emerald-700">{message}</div>}
      <div className="mb-8 grid gap-6 md:grid-cols-3">
        <div className="rounded-3xl border bg-white p-6"><p className="text-sm text-slate-500">Tổng doanh thu</p><p className="mt-2 text-3xl font-bold text-teal-700">{money(data.summary.gross_amount)}</p></div>
        <div className="rounded-3xl border bg-white p-6"><p className="text-sm text-slate-500">Số dư khả dụng</p><p className="mt-2 text-3xl font-bold text-orange-600">{money(data.summary.available_balance)}</p></div>
        <div className="rounded-3xl border bg-white p-6"><p className="text-sm text-slate-500">Đang chờ xử lý</p><p className="mt-2 text-3xl font-bold text-amber-600">{money(data.summary.pending_payout)}</p></div>
      </div>
      <div className="mb-8 rounded-3xl border bg-white p-6"><h2 className="text-xl font-bold">Ngân hàng nhận tiền</h2><p className="mt-2 text-slate-600">{bankLabel}</p>{!data.bank.has_account_number && <p className="mt-2 text-sm text-rose-600">Vui lòng cập nhật tài khoản tại trang Thu nhập trước khi rút.</p>}</div>
      <div className="overflow-hidden rounded-3xl border bg-white"><h2 className="border-b px-6 py-5 text-xl font-bold">Các ca được tính vào số dư</h2>{data.transactions.length === 0 ? <p className="p-8 text-center text-slate-500">Chưa có ca hoàn thành.</p> : <div className="divide-y">{data.transactions.map(tx => <div key={tx.id} className="flex items-center justify-between gap-4 px-6 py-4"><div><p className="font-semibold">{tx.service_name}</p><p className="text-sm text-slate-500">{new Date(tx.date).toLocaleDateString("vi-VN")}</p></div><div className="text-right"><p className="font-bold">{money(tx.amount)}</p><p className="text-xs text-slate-500">Đã giữ lệnh rút: {money(tx.reserved_amount)}</p></div></div>)}</div>}</div>
      {open && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"><form onSubmit={submit} className="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl"><h2 className="text-xl font-bold">Rút tiền về tài khoản</h2><p className="text-sm text-slate-600">Nhận tiền tại: <strong>{bankLabel}</strong></p><p className="text-sm text-slate-600">Số dư khả dụng: <strong>{money(data.summary.available_balance)}</strong></p><label className="block text-sm font-semibold">Số tiền muốn rút<input required disabled={withdrawing} inputMode="numeric" value={amount} onChange={e => setAmount(e.target.value)} placeholder="Tối thiểu 10.000đ" className="mt-2 h-12 w-full rounded-xl border px-3" /></label><p className="text-xs text-slate-500">Yêu cầu sẽ ở trạng thái chờ xử lý cho đến khi bộ phận tài chính đối soát.</p><div className="flex gap-3"><button type="button" disabled={withdrawing} onClick={() => setOpen(false)} className="flex-1 rounded-xl border py-3 font-bold disabled:opacity-60">Hủy</button><button disabled={withdrawing} type="submit" className="flex-1 rounded-xl bg-teal-600 py-3 font-bold text-white disabled:opacity-60">{withdrawing ? "Đang gửi..." : "Gửi yêu cầu"}</button></div></form></div>}
    </div>
  </div>;
}
