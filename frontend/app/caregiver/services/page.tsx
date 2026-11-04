"use client";

import { FormEvent, useEffect, useState } from "react";
import { CaregiverService, getCaregiverServices, saveCaregiverService } from "@/lib/api";

const initial = {
  danh_muc_ky_nang_id: null as number | null,
  ten_goi_dich_vu: "",
  loai_dich_vu: "CHAM_SOC",
  mo_ta: "",
  don_vi_tinh: "THEO_GIO",
  don_gia: "",
};

export default function CaregiverServicesPage() {
  const [services, setServices] = useState<CaregiverService[]>([]);
  const [form, setForm] = useState(initial);
  const [editing, setEditing] = useState<number | undefined>();
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [togglingId, setTogglingId] = useState<number | null>(null);

  async function load() {
    try { setServices(await getCaregiverServices()); }
    catch (e) { setError(e instanceof Error ? e.message : "Không thể tải gói dịch vụ."); }
  }
  useEffect(() => {
    let active = true;
    getCaregiverServices().then(data => { if (active) setServices(data); }).catch(e => { if (active) setError(e instanceof Error ? e.message : "Không thể tải gói dịch vụ."); });
    return () => { active = false; };
  }, []);

  function edit(service: CaregiverService) {
    setEditing(service.id);
    setForm({ ...service, don_gia: String(service.don_gia), mo_ta: service.mo_ta ?? "" });
  }
  function reset() { setEditing(undefined); setForm(initial); }

  async function submit(event: FormEvent) {
    event.preventDefault(); setSaving(true); setError(null);
    try {
      await saveCaregiverService({ ...form, don_gia: Number(form.don_gia) }, editing);
      reset(); await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Không thể lưu gói dịch vụ."); }
    finally { setSaving(false); }
  }

  async function toggle(service: CaregiverService) {
    setTogglingId(service.id);
    setError(null);
    try {
      await saveCaregiverService({ ...service, don_gia: Number(service.don_gia), mo_ta: service.mo_ta ?? "" }, service.id);
      await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Không thể cập nhật trạng thái."); }
    finally { setTogglingId(null); }
  }

  return <div className="animate-fade-in-up">
    <div className="mb-8"><h1 className="text-3xl font-bold text-slate-900">Gói dịch vụ & bảng giá</h1><p className="mt-1 text-slate-500">Thiết lập dịch vụ để phụ huynh có thể đặt lịch.</p></div>
    {error && <div role="alert" className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">{error}</div>}
    <form onSubmit={submit} className="mb-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
      <h2 className="mb-5 text-xl font-bold">{editing ? "Sửa gói dịch vụ" : "Thêm gói dịch vụ"}</h2>
      <div className="grid gap-4 sm:grid-cols-2">
        <label className="text-sm font-semibold">Tên gói<input required maxLength={180} value={form.ten_goi_dich_vu} onChange={e => setForm({...form, ten_goi_dich_vu: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label>
        <label className="text-sm font-semibold">Loại dịch vụ<select value={form.loai_dich_vu} onChange={e => setForm({...form, loai_dich_vu: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal"><option value="CHAM_SOC">Chăm sóc</option><option value="GIA_SU">Gia sư</option><option value="KY_NANG">Kỹ năng</option><option value="KET_HOP">Kết hợp</option></select></label>
        <label className="text-sm font-semibold">Đơn vị tính<select value={form.don_vi_tinh} onChange={e => setForm({...form, don_vi_tinh: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal"><option value="THEO_GIO">Theo giờ</option><option value="THEO_BUOI">Theo buổi</option><option value="THEO_NGAY">Theo ngày</option></select></label>
        <label className="text-sm font-semibold">Đơn giá (VND)<input required type="number" min="1" value={form.don_gia} onChange={e => setForm({...form, don_gia: e.target.value})} className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal" /></label>
      </div>
      <label className="mt-4 block text-sm font-semibold">Mô tả<textarea value={form.mo_ta} onChange={e => setForm({...form, mo_ta: e.target.value})} maxLength={2000} rows={3} className="mt-2 w-full rounded-xl border-2 border-slate-200 px-3 py-2 font-normal" /></label>
      <div className="mt-4 flex gap-3"><button disabled={saving} className="rounded-xl bg-teal-600 px-5 py-2.5 font-bold text-white disabled:opacity-60">{saving ? (editing ? "Đang sửa..." : "Đang thêm...") : editing ? "Lưu thay đổi" : "Thêm gói"}</button>{editing && <button type="button" onClick={reset} disabled={saving} className="rounded-xl px-5 py-2.5 font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-60">Hủy</button>}</div>
    </form>
    <div className="space-y-4">{services.map(service => <div key={service.id} className="flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between"><div><div className="flex items-center gap-3"><h3 className="font-bold text-slate-900">{service.ten_goi_dich_vu}</h3><span className={`rounded-full px-3 py-1 text-xs font-semibold ${service.dang_hoat_dong ? "bg-green-50 text-green-700" : "bg-slate-100 text-slate-500"}`}>{service.dang_hoat_dong ? "Đang hoạt động" : "Tạm tắt"}</span></div><p className="mt-1 text-sm text-slate-500">{service.mo_ta || "Chưa có mô tả"}</p><p className="mt-2 font-bold text-orange-600">{Number(service.don_gia).toLocaleString("vi-VN")}đ / {service.don_vi_tinh.replace("THEO_", "").toLowerCase()}</p></div><div className="flex gap-2"><button onClick={() => edit(service)} disabled={togglingId !== null || saving} className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold disabled:opacity-60">Sửa</button><button onClick={() => toggle({...service, dang_hoat_dong: !service.dang_hoat_dong})} disabled={togglingId !== null || saving} className="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold disabled:opacity-60">{togglingId === service.id ? "Đang cập nhật..." : service.dang_hoat_dong ? "Tạm tắt" : "Bật lại"}</button></div></div>)}</div>
  </div>;
}
