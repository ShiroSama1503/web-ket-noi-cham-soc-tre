"use client";

import { FormEvent, useEffect, useState } from "react";
import { getCaregiverIncome, updateCaregiverBankAccount } from "@/lib/api";

const money = (value: number) => `${value.toLocaleString("vi-VN")}đ`;

export default function CaregiverIncomePage() {
  const [data, setData] = useState<Awaited<ReturnType<typeof getCaregiverIncome>> | null>(null);
  const [bank, setBank] = useState({ ten_ngan_hang: "", chu_tai_khoan: "", so_tai_khoan: "" });
  const [error, setError] = useState<string | null>(null);
  const [saved, setSaved] = useState(false);
  const [editingBank, setEditingBank] = useState(false);
  const [savingBank, setSavingBank] = useState(false);

  useEffect(() => {
    getCaregiverIncome().then(result => {
      setData(result);
      setBank({ ten_ngan_hang: result.bank.ten_ngan_hang ?? "", chu_tai_khoan: result.bank.chu_tai_khoan ?? "", so_tai_khoan: result.bank.so_tai_khoan ?? "" });
    }).catch(e => setError(e instanceof Error ? e.message : "Không thể tải thu nhập."));
  }, []);

  async function saveBank(e: FormEvent) {
    e.preventDefault(); setError(null); setSavingBank(true);
    try {
      await updateCaregiverBankAccount(bank);
      const result = await getCaregiverIncome();
      setData(result);
      setBank({ ten_ngan_hang: result.bank.ten_ngan_hang ?? "", chu_tai_khoan: result.bank.chu_tai_khoan ?? "", so_tai_khoan: result.bank.so_tai_khoan ?? "" });
      setSaved(true);
      setEditingBank(false);
      window.setTimeout(() => setSaved(false), 3000);
    }
    catch (e) { setError(e instanceof Error ? e.message : "Không thể lưu tài khoản ngân hàng."); }
    finally { setSavingBank(false); }
  }

  if (!data) return <div className="p-8 text-slate-500">{error || "Đang tải dữ liệu..."}</div>;
  return <div className="animate-fade-in-up">
    <div className="mb-8"><h1 className="text-3xl font-bold text-slate-900">Thu nhập & giao dịch</h1><p className="mt-1 text-slate-500">Theo dõi thu nhập và thông tin nhận thanh toán.</p></div>
    {error && <div role="alert" className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">{error}</div>}
    {saved && <div className="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4 font-semibold text-green-700">Đã lưu tài khoản ngân hàng.</div>}
    <div className="mb-8 grid gap-6 sm:grid-cols-3">{[["Đã hoàn thành", data.summary.completed_jobs], ["Tổng doanh thu", money(data.summary.gross_amount)], ["Đã thanh toán", money(data.summary.paid_amount)]].map(([label, value]) => <div key={String(label)} className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"><p className="text-sm text-slate-500">{label}</p><p className="mt-2 text-3xl font-bold text-teal-700">{value}</p></div>)}</div>
    <div className="grid gap-8 lg:grid-cols-3">
      {!editingBank ? <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"><div className="mb-5 flex items-center justify-between"><h2 className="text-xl font-bold">Tài khoản nhận tiền</h2><button type="button" onClick={() => setEditingBank(true)} className="rounded-xl border border-teal-200 px-4 py-2 text-sm font-bold text-teal-700 hover:bg-teal-50">Sửa</button></div><label className="mb-4 block text-sm font-semibold">Tên ngân hàng<input readOnly value={bank.ten_ngan_hang || "Chưa cập nhật"} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-slate-50 px-3 font-normal text-slate-700" /></label><label className="mb-4 block text-sm font-semibold">Chủ tài khoản<input readOnly value={bank.chu_tai_khoan || "Chưa cập nhật"} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-slate-50 px-3 font-normal text-slate-700" /></label><label className="block text-sm font-semibold">Số tài khoản<input readOnly value={bank.so_tai_khoan || "Chưa cập nhật"} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-slate-50 px-3 font-normal text-slate-700" /></label></div> : <form onSubmit={saveBank} className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"><h2 className="mb-5 text-xl font-bold">Chỉnh sửa tài khoản nhận tiền</h2><label className="mb-4 block text-sm font-semibold">Tên ngân hàng<input required value={bank.ten_ngan_hang} onChange={e => setBank({...bank, ten_ngan_hang: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label><label className="mb-4 block text-sm font-semibold">Chủ tài khoản<input required value={bank.chu_tai_khoan} onChange={e => setBank({...bank, chu_tai_khoan: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label><label className="mb-4 block text-sm font-semibold">Số tài khoản<input required value={bank.so_tai_khoan} onChange={e => setBank({...bank, so_tai_khoan: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label><div className="flex gap-3"><button type="button" onClick={() => { setEditingBank(false); setBank({ ten_ngan_hang: data.bank.ten_ngan_hang ?? "", chu_tai_khoan: data.bank.chu_tai_khoan ?? "", so_tai_khoan: data.bank.so_tai_khoan ?? "" }); }} className="rounded-xl border border-slate-200 px-5 py-2.5 font-bold text-slate-700">Hủy</button>      <button disabled={savingBank} className="rounded-xl bg-teal-600 px-5 py-2.5 font-bold text-white disabled:opacity-60">{savingBank ? "Đang lưu..." : "Lưu thông tin"}</button></div></form>}
      <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm lg:col-span-2"><h2 className="border-b border-slate-100 px-6 py-5 text-xl font-bold">Lịch sử ca hoàn thành</h2>{data.transactions.length === 0 ? <p className="p-8 text-center text-slate-500">Chưa có dữ liệu giao dịch.</p> : <div className="divide-y divide-slate-100">{data.transactions.map(tx => <div key={tx.id} className="flex items-center justify-between gap-4 px-6 py-4"><div><p className="font-semibold">{tx.ten_goi_dich_vu_snapshot}</p><p className="text-sm text-slate-500">{tx.parent_name} · {new Date(tx.date).toLocaleDateString("vi-VN")}</p></div><strong className="text-green-600">{money(Number(tx.gross_amount))}</strong></div>)}</div>}</div>
    </div>
  </div>;
}
