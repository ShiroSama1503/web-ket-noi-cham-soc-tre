"use client";

import { Camera, PhoneCall, Send, X } from "lucide-react";
import { useSearchParams } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Textarea } from "@/components/ui/Field";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { useNow } from "@/hooks/useNow";
import { usePolling } from "@/hooks/usePolling";
import { ApiError, apiUpload } from "@/lib/api";
import { formatDate, formatTime, isoWeekday } from "@/lib/format";
import { compressImage } from "@/lib/image";
import { LOAI_NHAT_KY, THU } from "@/lib/labels";
import type { Booking, DailyLog, LoaiNhatKy, Paginated } from "@/lib/types";

const LOAI_CHON: LoaiNhatKy[] = ["BAT_DAU_CA", "AN_UONG", "HOC_TAP", "SUC_KHOE", "CAP_NHAT", "KHAC", "KET_THUC_CA"];

export function DailyLogView() {
  const params = useSearchParams();
  const ds = useApi<Paginated<Booking>>("bookings", { status: "ACCEPTED,CONFIRMED,IN_PROGRESS", per_page: 50 });
  const [chon, setChon] = useState<string>(params.get("booking") ?? "");
  const cacCa = ds.data?.data ?? [];
  // Mặc định: ca đang diễn ra, nếu không có thì ca gần nhất.
  const caId = chon || String(cacCa.find((b) => b.trang_thai === "IN_PROGRESS")?.id ?? cacCa[cacCa.length - 1]?.id ?? "");
  const ca = cacCa.find((b) => String(b.id) === caId);

  if (ds.error) return <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />;
  if (!ds.data) return <LoadingState />;
  if (cacCa.length === 0) return <EmptyState title="Bạn chưa có ca làm nào đã được nhận để ghi nhật ký." />;

  return (
    <div className="flex flex-col gap-5">
      <div>
        <label htmlFor="ca-lam" className="mb-1.5 block font-semibold text-slate-800">Ca làm</label>
        <select id="ca-lam" value={caId} onChange={(e) => setChon(e.target.value)} className="h-12 w-full rounded-xl border-2 border-slate-200 bg-white px-3 text-base focus:border-teal-600 focus:outline-none">
          {cacCa.map((b) => (
            <option key={b.id} value={b.id}>
              #{b.id} · {b.tre.ho_ten} · {THU[isoWeekday(b.thoi_gian_bat_dau.slice(0, 10))].ngan} {formatDate(b.thoi_gian_bat_dau).slice(0, 5)} {formatTime(b.thoi_gian_bat_dau)}–{formatTime(b.thoi_gian_ket_thuc)}
            </option>
          ))}
        </select>
      </div>
      {ca && <CaPanel key={ca.id} ca={ca} />}
    </div>
  );
}

function CaPanel({ ca }: { ca: Booking }) {
  const logs = useApi<{ data: DailyLog[] }>("daily-logs", { booking_id: ca.id });
  const now = useNow(60_000);
  const [anh, setAnh] = useState<{ file: File; url: string }[]>([]);
  const [loai, setLoai] = useState<LoaiNhatKy | null>(null);
  const [moTa, setMoTa] = useState("");
  const [dangGui, setDangGui] = useState(false);
  const [dangNen, setDangNen] = useState(false);
  const [loi, setLoi] = useState<string | null>(null);
  const [thongBao, setThongBao] = useState<string | null>(null);
  usePolling(logs.reload, 60_000);
  // Thu hồi object URL khi rời trang (bỏ từng ảnh thì thu hồi ngay lúc bỏ).
  const anhRef = useRef(anh);
  useEffect(() => {
    anhRef.current = anh;
  });
  useEffect(() => () => anhRef.current.forEach((a) => URL.revokeObjectURL(a.url)), []);

  const bd = new Date(ca.thoi_gian_bat_dau).getTime();
  const kt = new Date(ca.thoi_gian_ket_thuc).getTime();
  const trongCa = ca.trang_thai === "IN_PROGRESS" || (now !== null && now >= bd && now <= kt);

  const themAnh = async (files: FileList | null) => {
    if (!files) return;
    setLoi(null);
    setDangNen(true);
    const moi = await Promise.all(Array.from(files).slice(0, 4 - anh.length).map(async (f) => {
      const n = await compressImage(f);
      return { file: n, url: URL.createObjectURL(n) };
    }));
    setDangNen(false);
    if (files.length > 4 - anh.length) setLoi("Mỗi nhật ký tối đa 4 ảnh.");
    setAnh((a) => [...a, ...moi]);
  };

  const gui = async () => {
    if (!loai || !moTa.trim()) return;
    setLoi(null);
    const fd = new FormData();
    fd.append("don_dat_lich_id", String(ca.id));
    fd.append("loai_nhat_ky", loai);
    fd.append("noi_dung", moTa.trim());
    anh.forEach((a) => fd.append("anh[]", a.file));
    setDangGui(true);
    try {
      await apiUpload("daily-logs", fd);
      setThongBao("Đã gửi nhật ký cho phụ huynh!");
      anh.forEach((a) => URL.revokeObjectURL(a.url));
      setAnh([]); setLoai(null); setMoTa("");
      logs.reload();
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được nhật ký.");
    } finally {
      setDangGui(false);
    }
  };

  const ds = logs.data?.data ?? [];
  // Vị trí vạch "Hiện tại": sau nhật ký cuối cùng có thời điểm ≤ bây giờ.
  const viTriHienTai = now !== null && trongCa ? ds.filter((l) => new Date(l.thoi_diem).getTime() <= now).length : -1;
  const vachHienTai = now !== null && (
    <li key="hien-tai" aria-label="Thời điểm hiện tại" className="relative flex items-center gap-2 py-1">
      <span className="absolute -left-[27px] size-3 rounded-full bg-orange-500 ring-4 ring-orange-100" />
      <span className="h-0.5 flex-1 bg-orange-400" />
      <span className="text-sm font-bold text-orange-600">{formatTime(new Date(now).toISOString())} — Hiện tại</span>
    </li>
  );

  return (
    <>
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
      <div className="flex flex-wrap items-center gap-3">
        {trongCa && <span className="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 font-semibold text-green-700 ring-1 ring-green-200"><span className="size-2.5 animate-pulse rounded-full bg-green-500" />Đang trong ca</span>}
        <span className="text-slate-600">Bé <strong className="text-slate-900">{ca.tre.ho_ten}</strong> · Phụ huynh {ca.phu_huynh.ten}</span>
      </div>

      <Card className="flex flex-col gap-5">
        <label className={cn("flex min-h-36 cursor-pointer flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed border-teal-300 bg-teal-50 p-6 text-center text-teal-800 hover:border-teal-500", (anh.length >= 4 || dangGui) && "pointer-events-none opacity-50")}>
          <Camera aria-hidden className="size-10" />
          <span className="text-lg font-bold">{dangNen ? "Đang xử lý ảnh..." : "Chụp ảnh & Tải lên"}</span>
          <span className="text-sm">Tối đa 4 ảnh · {anh.length}/4</span>
          <input type="file" accept="image/*" capture="environment" multiple className="sr-only" onChange={(e) => { void themAnh(e.target.files); e.target.value = ""; }} />
        </label>
        {anh.length > 0 && (
          <div className="grid grid-cols-4 gap-2">
            {anh.map((a, i) => (
              <div key={a.url} className="relative aspect-square overflow-hidden rounded-xl">
                {/* eslint-disable-next-line @next/next/no-img-element -- ảnh xem trước cục bộ */}
                <img src={a.url} alt={`Ảnh ${i + 1}`} className="size-full object-cover" />
                <button type="button" aria-label={`Bỏ ảnh ${i + 1}`} onClick={() => { URL.revokeObjectURL(a.url); setAnh((x) => x.filter((_, j) => j !== i)); }} className="absolute right-1 top-1 grid size-9 place-items-center rounded-full bg-white/90 text-rose-600 shadow"><X className="size-5" /></button>
              </div>
            ))}
          </div>
        )}

        <fieldset>
          <legend className="mb-2 font-semibold text-slate-800">Chọn hoạt động</legend>
          <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
            {LOAI_CHON.map((k) => (
              <button key={k} type="button" aria-pressed={loai === k} onClick={() => setLoai(k)}
                className={cn("flex min-h-16 flex-col items-center justify-center rounded-2xl font-semibold transition-colors", loai === k ? "bg-teal-600 text-white" : "bg-slate-50 text-slate-700 ring-1 ring-slate-200 hover:ring-teal-400")}>
                <span aria-hidden className="text-2xl">{LOAI_NHAT_KY[k].emoji}</span>
                {LOAI_NHAT_KY[k].nhan}
              </button>
            ))}
          </div>
        </fieldset>
        <Textarea label="Mô tả ngắn (1-2 câu)" rows={3} maxLength={5000} placeholder="Ví dụ: Bé ăn hết khẩu phần cơm và uống sữa..." value={moTa} onChange={(e) => setMoTa(e.target.value)} disabled={dangGui} />
        {loi && <Banner tone="error">{loi}</Banner>}
        <Button size="lg" icon={<Send className="size-5" />} disabled={!loai || !moTa.trim() || dangNen} loading={dangGui} loadingText="Đang gửi..." onClick={gui}>Gửi nhật ký cho phụ huynh</Button>
      </Card>

      {ca.phu_huynh.so_dien_thoai && (
        <a href={`tel:${ca.phu_huynh.so_dien_thoai}`} className="inline-flex h-14 items-center justify-center gap-2 rounded-2xl bg-rose-600 px-6 text-lg font-bold text-white shadow hover:bg-rose-700">
          <PhoneCall aria-hidden className="size-6" /> Gọi phụ huynh khẩn cấp
        </a>
      )}

      <section>
        <h2 className="mb-3 text-2xl">Dòng thời gian của ca</h2>
        {logs.error ? <ErrorState message={logs.error} retry={<Button onClick={logs.reload}>Thử lại</Button>} />
          : !logs.data ? <LoadingState />
          : ds.length === 0 ? (
            <>
              <EmptyState title="Chưa có nhật ký nào cho ca này. Bắt đầu cập nhật ngay!" />
              {viTriHienTai === 0 && <ol className="ml-4 mt-4 border-l-2 border-slate-200 pl-5">{vachHienTai}</ol>}
            </>
          ) : (
            <ol className="relative ml-4 flex flex-col gap-4 border-l-2 border-slate-200 pl-5">
              {ds.flatMap((l, i) => {
                const muc = (
                  <li key={l.id} className="relative">
                    <span aria-hidden className="absolute -left-[33px] grid size-6 place-items-center rounded-full bg-white text-base ring-2 ring-slate-200">{LOAI_NHAT_KY[l.loai_nhat_ky]?.emoji}</span>
                    <p className="font-bold text-slate-900">{formatTime(l.thoi_diem)} · {l.nhan_loai}</p>
                    <p className="text-slate-700">{l.noi_dung}</p>
                    {l.tep.length > 0 && (
                      <div className="mt-2 flex flex-wrap gap-2">
                        {l.tep.map((t) => (
                          <a key={t.id} href={t.url} target="_blank" rel="noopener noreferrer" className="block size-24 overflow-hidden rounded-xl border border-slate-200">
                            {/* eslint-disable-next-line @next/next/no-img-element -- URL ký có hạn */}
                            <img src={t.url} alt={t.ten_tep_goc ?? "Ảnh nhật ký"} className="size-full object-cover" />
                          </a>
                        ))}
                      </div>
                    )}
                    <p className="mt-1 text-xs text-slate-500">Đã gửi lúc {formatTime(l.thoi_diem)}</p>
                  </li>
                );
                return i + 1 === viTriHienTai ? [muc, vachHienTai] : [muc];
              })}
            </ol>
          )}
      </section>
    </>
  );
}
