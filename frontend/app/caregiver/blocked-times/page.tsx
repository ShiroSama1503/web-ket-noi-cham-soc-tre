"use client";

import { FormEvent, useEffect, useState } from "react";
import { createCaregiverBlockedTime, deleteCaregiverBlockedTime, getCaregiverBlockedTimes, BlockedTime } from "@/lib/api";

export default function BlockedTimesPage() {
  const [items, setItems] = useState<BlockedTime[]>([]);
  const [start, setStart] = useState("");
  const [end, setEnd] = useState("");
  const [reason, setReason] = useState("");
  const [allDay, setAllDay] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [removingId, setRemovingId] = useState<number | null>(null);

  useEffect(() => {
    let active = true;
    getCaregiverBlockedTimes().then(data => { if (active) setItems(data); }).catch(e => { if (active) setError(e instanceof Error ? e.message : "Không thể tải lịch nghỉ."); });
    return () => { active = false; };
  }, []);
  async function submit(e: FormEvent) {
    e.preventDefault(); setError(null); setSaving(true);
    try { const item = await createCaregiverBlockedTime({ thoi_gian_bat_dau: start, thoi_gian_ket_thuc: end, ly_do: reason, ca_ngay: allDay }); setItems([...items, item]); setStart(""); setEnd(""); setReason(""); setAllDay(false); }
    catch (e) { setError(e instanceof Error ? e.message : "Không thể thêm lịch nghỉ."); }
    finally { setSaving(false); }
  }
  async function remove(id: number) { setRemovingId(id); setError(null); try { await deleteCaregiverBlockedTime(id); setItems(items.filter(item => item.id !== id)); } catch (e) { setError(e instanceof Error ? e.message : "Không thể xóa lịch nghỉ."); } finally { setRemovingId(null); } }
  return <div className="animate-fade-in-up"><div className="mb-8"><h1 className="text-3xl font-bold text-slate-900">Lịch nghỉ đột xuất</h1><p className="mt-1 text-slate-500">Đánh dấu thời gian bạn không thể nhận ca.</p></div>{error && <div role="alert" className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">{error}</div>}<form onSubmit={submit} className="mb-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"><div className="grid gap-4 sm:grid-cols-2"><label className="text-sm font-semibold">Bắt đầu<input required disabled={saving} type="datetime-local" value={start} onChange={e => setStart(e.target.value)} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label><label className="text-sm font-semibold">Kết thúc<input required disabled={saving} type="datetime-local" value={end} onChange={e => setEnd(e.target.value)} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label></div><label className="mt-4 block text-sm font-semibold">Lý do<textarea disabled={saving} value={reason} onChange={e => setReason(e.target.value)} rows={2} maxLength={500} className="mt-2 w-full rounded-xl border-2 border-slate-200 px-3 py-2 font-normal" /></label><label className="mt-4 flex items-center gap-2 text-sm font-semibold"><input disabled={saving} type="checkbox" checked={allDay} onChange={e => setAllDay(e.target.checked)} /> Nghỉ cả ngày</label><button disabled={saving} className="mt-4 rounded-xl bg-teal-600 px-5 py-2.5 font-bold text-white disabled:opacity-60">{saving ? "Đang thêm..." : "Thêm khoảng nghỉ"}</button></form><div className="space-y-3">{items.map(item => <div key={item.id} className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5"><div><p className="font-semibold">{new Date(item.thoi_gian_bat_dau).toLocaleString("vi-VN")} – {new Date(item.thoi_gian_ket_thuc).toLocaleString("vi-VN")}</p><p className="text-sm text-slate-500">{item.ly_do || "Không có lý do"}</p></div><button disabled={removingId !== null || saving} onClick={() => remove(item.id)} className="rounded-xl px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-60">{removingId === item.id ? "Đang xóa..." : "Xóa"}</button></div>)}</div></div>;
}
