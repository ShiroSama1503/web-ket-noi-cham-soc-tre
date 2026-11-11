"use client";

import { Copy, Plus, X } from "lucide-react";
import { io } from "next/cache";
import { use, useState } from "react";
import { WorkScheduleBars } from "@/components/caregiver/WorkScheduleBars";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Input } from "@/components/ui/Field";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate, todayVN } from "@/lib/format";
import { THU } from "@/lib/labels";
import { phut } from "@/lib/need";
import type { WorkSchedule } from "@/lib/types";

type Khung = { bd: string; kt: string };
type TheoThu = Record<number, Khung[]>;
const NGAY = [1, 2, 3, 4, 5, 6, 7];
const GIO = Array.from({ length: 49 }, (_, i) => `${String(Math.floor(i / 2)).padStart(2, "0")}:${i % 2 ? "30" : "00"}`);
const NHANH = [
  { nhan: "☀ Sáng", bd: "07:00", kt: "11:30" },
  { nhan: "🌤 Chiều", bd: "13:00", kt: "17:30" },
  { nhan: "🌙 Tối", bd: "18:00", kt: "22:00" },
  { nhan: "Cả ngày", bd: "07:00", kt: "21:00" },
];
const tenThu = (t: number) => (t === 7 ? "CN" : `Thứ ${t + 1}`);

/** Gộp khung chồng nhau / liền nhau; trả số lần gộp. */
function gop(ds: Khung[]): [Khung[], number] {
  const s = [...ds].sort((a, b) => phut(a.bd) - phut(b.bd));
  const out: Khung[] = [];
  let lan = 0;
  for (const k of s) {
    const cuoi = out[out.length - 1];
    if (cuoi && phut(k.bd) <= phut(cuoi.kt)) {
      if (phut(k.kt) > phut(cuoi.kt)) cuoi.kt = k.kt;
      lan++;
    } else out.push({ ...k });
  }
  return [out, lan];
}

export function WorkScheduleTab() {
  use(io());
  const api = useApi<{ data: WorkSchedule }>("caregiver/work-schedule");
  if (api.error) return <ErrorState message={api.error} retry={<Button onClick={api.reload}>Thử lại</Button>} />;
  if (!api.data) return <LoadingState />;
  return <Editor ws={api.data.data} onSaved={(ws) => api.setData({ data: ws })} />;
}

function Editor({ ws, onSaved }: { ws: WorkSchedule; onSaved: (ws: WorkSchedule) => void }) {
  const [khung, setKhung] = useState<TheoThu>(() => {
    const o: TheoThu = { 1: [], 2: [], 3: [], 4: [], 5: [], 6: [], 7: [] };
    for (const k of ws.khung_gio) o[k.thu].push({ bd: k.bat_dau, kt: k.ket_thuc });
    return o;
  });
  const [nhanViec, setNhanViec] = useState(ws.trang_thai_nhan_viec);
  const [tamNgungDen, setTamNgungDen] = useState(ws.tam_ngung_den ?? "");
  const [ghiChu, setGhiChu] = useState(ws.ghi_chu_lich ?? "");
  const [toiThieu, setToiThieu] = useState(String(ws.dat_truoc_toi_thieu_gio));
  const [toiDa, setToiDa] = useState(String(ws.dat_truoc_toi_da_tuan));
  const [nghiGiua, setNghiGiua] = useState(String(ws.nghi_giua_ca_phut ?? 30));
  const [ngayApDung, setNgayApDung] = useState<number[]>([1, 2, 3, 4, 5]);
  const [themO, setThemO] = useState<{ thu: number; bd: string; kt: string } | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [ketQua, setKetQua] = useState<{ ok?: string; gop?: string; warning?: string; affected?: { id: number; ngay: string; gio_bat_dau: string; gio_ket_thuc: string }[]; loi?: string } | null>(null);

  const tongKhung = NGAY.reduce((n, t) => n + khung[t].length, 0);
  const tongGio = NGAY.reduce((n, t) => n + khung[t].reduce((m, k) => m + (phut(k.kt) - phut(k.bd)) / 60, 0), 0);

  const them = (thu: number, k: Khung) => setKhung((o) => ({ ...o, [thu]: [...o[thu], k] }));
  const themNhanh = (k: Khung) => setKhung((o) => {
    const moi = { ...o };
    for (const t of ngayApDung) moi[t] = [...moi[t], k];
    return moi;
  });
  const saoChepThu2 = () => setKhung((o) => {
    const moi = { ...o };
    for (const t of NGAY) if (t !== 1 && ngayApDung.includes(t)) moi[t] = o[1].map((k) => ({ ...k }));
    return moi;
  });

  const luu = async () => {
    setKetQua(null);
    const gopMsg: string[] = [];
    const daGop: TheoThu = { ...khung };
    for (const t of NGAY) {
      const sai = khung[t].find((k) => phut(k.kt) <= phut(k.bd));
      if (sai) return setKetQua({ loi: `${tenThu(t)}: khung ${sai.bd}–${sai.kt} có giờ kết thúc không sau giờ bắt đầu.` });
      const [ds, lan] = gop(khung[t]);
      daGop[t] = ds;
      if (lan) gopMsg.push(`Đã gộp ${lan + 1} khung chồng nhau ở ${tenThu(t)}`);
    }
    if (nhanViec === "TAM_NGUNG" && !tamNgungDen) return setKetQua({ loi: "Vui lòng chọn ngày tạm ngưng đến." });
    setDangGui(true);
    try {
      const r = await apiFetch<{ message: string; data: WorkSchedule; warning?: string; affected_bookings?: { id: number; ngay: string; gio_bat_dau: string; gio_ket_thuc: string }[] }>("caregiver/work-schedule", {
        method: "PUT",
        body: {
          khung_gio: NGAY.flatMap((t) => daGop[t].map((k) => ({ thu: t, bat_dau: k.bd, ket_thuc: k.kt }))),
          trang_thai_nhan_viec: nhanViec,
          tam_ngung_den: nhanViec === "TAM_NGUNG" ? tamNgungDen : null,
          ghi_chu_lich: ghiChu.trim() || null,
          dat_truoc_toi_thieu_gio: Number(toiThieu),
          dat_truoc_toi_da_tuan: Number(toiDa),
          nghi_giua_ca_phut: Number(nghiGiua),
        },
      });
      setKhung(daGop);
      setKetQua({ ok: r.message, gop: gopMsg.join(" · ") || undefined, warning: r.warning, affected: r.affected_bookings });
      onSaved(r.data);
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (e) {
      setKetQua({ loi: e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không lưu được thời gian làm việc." });
    } finally {
      setDangGui(false);
    }
  };

  return (
    <div className="flex flex-col gap-6">
      {ketQua?.ok && <Banner tone="success" onClose={() => setKetQua((k) => (k ? { ...k, ok: undefined } : k))}>{ketQua.ok}{ketQua.gop ? ` (${ketQua.gop}.)` : ""}</Banner>}
      {ketQua?.warning && (
        <Banner tone="warning">
          <p>{ketQua.affected?.length ?? 0} lịch hẹn đã nhận nằm ngoài thời gian làm việc mới — các lịch hẹn này vẫn giữ nguyên.</p>
          <ul className="mt-1 list-disc pl-5 font-normal">{ketQua.affected?.map((a) => <li key={a.id}>Ca #{a.id} · {formatDate(a.ngay)} · {a.gio_bat_dau}–{a.gio_ket_thuc}</li>)}</ul>
        </Banner>
      )}
      {ketQua?.loi && <Banner tone="error">{ketQua.loi}</Banner>}

      <Card className="flex flex-col gap-4">
        <h2 className="text-xl">Tình trạng nhận việc</h2>
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
          <label className="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 px-4 has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50">
            <input type="radio" name="nhan-viec" className="size-5 accent-teal-600" checked={nhanViec === "DANG_NHAN"} onChange={() => setNhanViec("DANG_NHAN")} />
            <span className="font-semibold">Đang nhận việc</span>
          </label>
          <label className="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 px-4 has-[:checked]:border-slate-500 has-[:checked]:bg-slate-50">
            <input type="radio" name="nhan-viec" className="size-5 accent-slate-600" checked={nhanViec === "TAM_NGUNG"} onChange={() => setNhanViec("TAM_NGUNG")} />
            <span className="font-semibold">Tạm ngưng đến</span>
            <input type="date" aria-label="Tạm ngưng đến ngày" min={todayVN()} value={tamNgungDen} disabled={nhanViec !== "TAM_NGUNG"} onChange={(e) => setTamNgungDen(e.target.value)} className="h-10 rounded-lg border-2 border-slate-200 px-2 disabled:opacity-50" />
          </label>
        </div>
      </Card>

      <Card className="flex flex-col gap-4">
        <h2 className="text-xl">Khung giờ theo từng thứ</h2>
        {tongKhung === 0 && <EmptyState title="Hãy cho phụ huynh biết bạn có thể làm việc vào lúc nào." description="Dùng các nút “Thêm nhanh” bên dưới hoặc “+ Thêm khung” ở từng thứ." />}
        <ul className="divide-y divide-slate-100">
          {NGAY.map((t) => (
            <li key={t} className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center">
              <span className="w-20 shrink-0 font-bold text-slate-900">{tenThu(t)}</span>
              <div className="flex flex-1 flex-wrap items-center gap-2">
                {khung[t].length === 0 && <span className="text-slate-500">Không làm việc</span>}
                {khung[t].map((k, i) => (
                  <span key={`${k.bd}-${i}`} className="inline-flex h-11 items-center gap-1 rounded-xl bg-green-50 pl-3 font-semibold text-green-800 ring-1 ring-green-200">
                    {k.bd} – {k.kt}
                    <button type="button" aria-label={`Xóa khung ${k.bd}–${k.kt} ${THU[t].day}`} onClick={() => setKhung((o) => ({ ...o, [t]: o[t].filter((_, j) => j !== i) }))} className="grid size-11 place-items-center rounded-xl hover:bg-green-100"><X className="size-4" /></button>
                  </span>
                ))}
                {themO?.thu === t ? (
                  <span className="inline-flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-1">
                    <select aria-label="Giờ bắt đầu" value={themO.bd} onChange={(e) => setThemO({ ...themO, bd: e.target.value })} className="h-11 rounded-lg border-2 border-slate-200 px-2">{GIO.slice(0, -1).map((g) => <option key={g}>{g}</option>)}</select>
                    –
                    <select aria-label="Giờ kết thúc" value={themO.kt} onChange={(e) => setThemO({ ...themO, kt: e.target.value })} className="h-11 rounded-lg border-2 border-slate-200 px-2">{GIO.slice(1).map((g) => <option key={g}>{g}</option>)}</select>
                    <Button size="sm" disabled={phut(themO.kt) <= phut(themO.bd)} onClick={() => { them(t, { bd: themO.bd, kt: themO.kt }); setThemO(null); }}>Thêm</Button>
                    <Button size="sm" variant="ghost" onClick={() => setThemO(null)}>Hủy</Button>
                  </span>
                ) : (
                  <Button size="sm" variant="secondary" icon={<Plus className="size-4" />} onClick={() => setThemO({ thu: t, bd: "08:00", kt: "12:00" })}>Thêm khung</Button>
                )}
              </div>
              {khung[t].length > 0 && (
                <label className="flex items-center gap-2 text-sm text-slate-600">
                  <input type="checkbox" className="size-5" checked={false} onChange={() => setKhung((o) => ({ ...o, [t]: [] }))} /> Không làm việc
                </label>
              )}
            </li>
          ))}
        </ul>

        <div className="rounded-2xl bg-slate-50 p-4">
          <p className="font-semibold text-slate-900">Thêm nhanh</p>
          <div className="mt-2 flex flex-wrap gap-2">
            {NHANH.map((n) => (
              <Button key={n.nhan} variant="secondary" size="sm" onClick={() => themNhanh({ bd: n.bd, kt: n.kt })}>{n.nhan} {n.bd}–{n.kt}</Button>
            ))}
          </div>
          <p className="mt-3 text-sm font-semibold text-slate-700">→ áp dụng cho:</p>
          <div className="mt-1 flex flex-wrap gap-2">
            {NGAY.map((t) => (
              <button key={t} type="button" aria-pressed={ngayApDung.includes(t)} onClick={() => setNgayApDung((d) => (d.includes(t) ? d.filter((x) => x !== t) : [...d, t]))}
                className={cn("h-11 min-w-11 rounded-xl px-3 font-bold", ngayApDung.includes(t) ? "bg-teal-600 text-white" : "bg-white text-slate-700 ring-1 ring-slate-200")}>
                {THU[t].ngan}
              </button>
            ))}
          </div>
          <Button variant="ghost" size="sm" className="mt-3" icon={<Copy className="size-4" />} disabled={khung[1].length === 0} onClick={saoChepThu2}>Sao chép Thứ 2 sang các ngày đã chọn</Button>
        </div>
      </Card>

      <Card className="grid gap-5 sm:grid-cols-2">
        <Input label="Ghi chú lịch" className="sm:col-span-2" maxLength={255} placeholder="Có thể làm tối muộn nếu báo trước 1 ngày" value={ghiChu} onChange={(e) => setGhiChu(e.target.value)} />
        <Input label="Nhận đặt trước tối thiểu (giờ)" type="number" min={0} max={72} value={toiThieu} onChange={(e) => setToiThieu(e.target.value)} />
        <Input label="Nhận đặt trước tối đa (tuần)" type="number" min={1} max={12} value={toiDa} onChange={(e) => setToiDa(e.target.value)} />
        <Input label="Nghỉ giữa 2 ca (phút)" type="number" min={0} max={120} step={15} value={nghiGiua} onChange={(e) => setNghiGiua(e.target.value)} hint="Bội số của 15 phút." />
      </Card>

      <Card>
        <h2 className="text-xl">Xem trước — phụ huynh sẽ thấy như thế này</h2>
        <p className="mt-2 rounded-2xl bg-slate-50 p-4 font-medium text-slate-900">“{ws.tom_tat}” <span className="text-slate-500">({Math.round(tongGio * 10) / 10} giờ/tuần)</span></p>
        <p className="mt-1 text-sm text-slate-500">Câu tóm tắt cập nhật sau khi lưu; thanh bên dưới cập nhật ngay.</p>
        <div className="mt-4">
          <WorkScheduleBars khungGio={NGAY.flatMap((t) => gop(khung[t])[0].map((k) => ({ thu: t, bat_dau: k.bd, ket_thuc: k.kt })))} />
        </div>
      </Card>

      <div className="flex justify-end">
        <Button size="lg" loading={dangGui} loadingText="Đang lưu..." onClick={luu}>Lưu thời gian làm việc</Button>
      </div>
    </div>
  );
}
