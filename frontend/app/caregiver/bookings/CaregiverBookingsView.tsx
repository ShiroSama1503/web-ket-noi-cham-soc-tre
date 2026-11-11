"use client";

import { ChevronDown, MapPin, NotebookText, Phone, Repeat } from "lucide-react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useState } from "react";
import { BookingActions } from "@/components/caregiver/BookingActions";
import { Badge, StatusPill } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Input } from "@/components/ui/Field";
import { Money } from "@/components/ui/Money";
import { Pagination } from "@/components/ui/Pagination";
import { EmptyState, ErrorState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate, formatDateTime, formatMoney, formatTime, initials, weekdayName, isoWeekday } from "@/lib/format";
import { LY_DO_TU_CHOI, THANH_TOAN_PHIA_GT, TRANG_THAI_CHUOI } from "@/lib/labels";
import type { Booking, Paginated, Series } from "@/lib/types";

const TABS = [
  { key: "cho", nhan: "Chờ xử lý", status: "PENDING" },
  { key: "sap-toi", nhan: "Sắp tới", status: "ACCEPTED,CONFIRMED,IN_PROGRESS,WAITING_PARENT_CONFIRMATION,DISPUTED" },
  { key: "dinh-ky", nhan: "Lịch định kỳ", status: "" },
  { key: "lich-su", nhan: "Lịch sử", status: "COMPLETED,CANCELLED,REJECTED" },
] as const;

const trung = (a: Booking, b: Booking) => a.thoi_gian_bat_dau < b.thoi_gian_ket_thuc && b.thoi_gian_bat_dau < a.thoi_gian_ket_thuc;

export function CaregiverBookingsView() {
  const params = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const tab = TABS.find((t) => t.key === params.get("tab")) ?? TABS[0];
  const [tu, setTu] = useState(params.get("from") ?? "");
  const [den, setDen] = useState(params.get("to") ?? "");
  const [trang, setTrang] = useState(1);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const loc = { from: params.get("from") ?? undefined, to: params.get("to") ?? undefined };

  // Đếm cho nhãn tab + danh sách chờ (để tính yêu cầu trùng giờ).
  const cho = useApi<Paginated<Booking>>("bookings", { status: "PENDING", per_page: 50 });
  const chuoiCho = useApi<{ data: Series[] }>("recurring-bookings", { status: "CHO_XAC_NHAN" });
  const sapToi = useApi<Paginated<Booking>>("bookings", { status: TABS[1].status, per_page: 1 });
  const chuoi = useApi<{ data: Series[] }>("recurring-bookings");
  const lichSu = useApi<Paginated<Booking>>("bookings", { status: TABS[3].status, per_page: 1 });
  const ds = useApi<Paginated<Booking>>(tab.key === "dinh-ky" || tab.key === "cho" ? null : "bookings", { status: tab.status, per_page: 20, page: trang, ...loc });

  const choLe = (cho.data?.data ?? []).filter((b) => !b.lich_dinh_ky);
  const dem: Record<string, number | undefined> = {
    cho: cho.data && chuoiCho.data ? choLe.length + chuoiCho.data.data.length : undefined,
    "sap-toi": sapToi.data?.meta.total,
    "dinh-ky": chuoi.data?.data.length,
    "lich-su": lichSu.data?.meta.total,
  };

  const taiLai = (msg: string) => {
    setThongBao(msg);
    [cho, chuoiCho, sapToi, chuoi, lichSu, ds].forEach((x) => x.reload());
  };
  const doiTab = (k: string) => { setTrang(1); router.replace(`${pathname}?tab=${k}`, { scroll: false }); };
  const apDungLoc = () => {
    const q = new URLSearchParams(params.toString());
    if (tu) q.set("from", tu); else q.delete("from");
    if (den) q.set("to", den); else q.delete("to");
    setTrang(1);
    router.replace(`${pathname}?${q}`, { scroll: false });
  };

  return (
    <div className="flex flex-col gap-5">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
      <div role="tablist" aria-label="Loại yêu cầu" className="flex gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1 sm:w-fit">
        {TABS.map((t) => (
          <button key={t.key} role="tab" type="button" aria-selected={tab.key === t.key} onClick={() => doiTab(t.key)}
            className={cn("h-12 shrink-0 rounded-xl px-4 font-semibold", tab.key === t.key ? "bg-white text-teal-700 shadow-sm" : "text-slate-600 hover:text-slate-900")}>
            {t.nhan}{dem[t.key] !== undefined && <span className={cn("ml-1.5 rounded-full px-2 py-0.5 text-sm", t.key === "cho" && dem.cho ? "bg-orange-600 text-white" : "bg-slate-200 text-slate-700")}>{dem[t.key]}</span>}
          </button>
        ))}
      </div>

      {(tab.key === "sap-toi" || tab.key === "lich-su") && (
        <div className="flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200 sm:flex-row sm:items-end">
          <Input label="Từ ngày" type="date" value={tu} onChange={(e) => setTu(e.target.value)} />
          <Input label="Đến ngày" type="date" min={tu || undefined} value={den} onChange={(e) => setDen(e.target.value)} />
          <Button variant="secondary" onClick={apDungLoc}>Lọc theo ngày</Button>
          {(loc.from || loc.to) && <Button variant="ghost" onClick={() => { setTu(""); setDen(""); router.replace(`${pathname}?tab=${tab.key}`, { scroll: false }); }}>Bỏ lọc</Button>}
        </div>
      )}

      {tab.key === "cho" ? (
        cho.error || chuoiCho.error ? (
          <ErrorState message={(cho.error ?? chuoiCho.error)!} retry={<Button onClick={() => { cho.reload(); chuoiCho.reload(); }}>Thử lại</Button>} />
        ) : !cho.data || !chuoiCho.data ? (
          <Skeleton className="h-40 rounded-3xl" />
        ) : choLe.length + chuoiCho.data.data.length === 0 ? (
          <EmptyState title="Chưa có yêu cầu mới" description="Khi phụ huynh gửi yêu cầu đặt lịch, bạn sẽ thấy ở đây và nhận thông báo ở chuông." />
        ) : (
          <div className="flex flex-col gap-4">
            {chuoiCho.data.data.map((s) => <SeriesPendingCard key={s.id} s={s} onDone={taiLai} />)}
            {choLe.map((b) => (
              <BookingCard key={b.id} b={{ ...b, can: ["accept", "reject"] }} trungGio={choLe.filter((x) => x.id !== b.id && trung(x, b)).length} onDone={taiLai} />
            ))}
          </div>
        )
      ) : tab.key === "dinh-ky" ? (
        chuoi.error ? <ErrorState message={chuoi.error} retry={<Button onClick={chuoi.reload}>Thử lại</Button>} />
          : !chuoi.data ? <Skeleton className="h-40 rounded-3xl" />
          : chuoi.data.data.length === 0 ? <EmptyState title="Chưa có lịch định kỳ nào" />
          : <div className="flex flex-col gap-4">{chuoi.data.data.map((s) => <SeriesCard key={s.id} s={s} />)}</div>
      ) : ds.error ? (
        <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />
      ) : !ds.data ? (
        <Skeleton className="h-40 rounded-3xl" />
      ) : ds.data.data.length === 0 ? (
        <EmptyState title={tab.key === "sap-toi" ? "Chưa có ca sắp tới" : "Chưa có ca nào trong lịch sử"} />
      ) : (
        <div className={cn("flex flex-col gap-4", ds.refreshing && "opacity-60")}>
          {ds.data.data.map((b) => <BookingCard key={b.id} b={b} taiChiTiet={tab.key === "sap-toi"} onDone={taiLai} />)}
          <Pagination page={ds.data.meta.current_page} lastPage={ds.data.meta.last_page} onChange={setTrang} />
        </div>
      )}
    </div>
  );
}

/** Thẻ 1 đơn (mở rộng được). `taiChiTiet` → lấy chi tiết để biết `can[]` (hành động được phép). */
function BookingCard({ b: dau, trungGio = 0, taiChiTiet, onDone }: { b: Booking; trungGio?: number; taiChiTiet?: boolean; onDone: (m: string) => void }) {
  const [mo, setMo] = useState(false);
  const [ct, setCt] = useState<Booking | null>(null);
  useEffect(() => {
    if (!taiChiTiet && !mo) return;
    if (dau.trang_thai === "PENDING") return;
    const ac = new AbortController();
    apiFetch<{ data: Booking }>(`bookings/${dau.id}`, { signal: ac.signal }).then((r) => setCt(r.data)).catch(() => undefined);
    return () => ac.abort();
  }, [taiChiTiet, mo, dau.id, dau.trang_thai]);
  const b = ct ?? dau;
  const tt = THANH_TOAN_PHIA_GT[b.trang_thai_tam_giu];
  const thu = isoWeekday(b.thoi_gian_bat_dau.slice(0, 10));
  const [kyNang, ghiChu] = tachGhiChu(b.ghi_chu_yeu_cau);

  return (
    <article id={`don-${b.id}`} className="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
      <div className="flex gap-4">
        <span className="grid size-12 shrink-0 place-items-center rounded-full bg-orange-100 font-bold text-orange-800">{initials(b.phu_huynh.ten)}</span>
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className="text-lg font-bold text-slate-900">{b.phu_huynh.ten}</p>
            <StatusPill trangThai={b.trang_thai} vaiTro="NGUOI_GIU_TRE" />
            {b.lich_dinh_ky && <Badge mau="indigo" icon={<Repeat className="size-4" />}>Buổi {b.lich_dinh_ky.so_thu_tu_buoi}/{b.lich_dinh_ky.tong_so_buoi}</Badge>}
          </div>
          <p className="text-slate-700">Bé: <strong>{b.tre.ho_ten}</strong>{b.tre.tuoi_hien_thi ? ` (${b.tre.tuoi_hien_thi})` : ""} • {weekdayName(thu)}, {formatDate(b.thoi_gian_bat_dau)} • <strong>{formatTime(b.thoi_gian_bat_dau)} – {formatTime(b.thoi_gian_ket_thuc)}</strong></p>
          <p className="text-sm text-slate-600">{b.ten_goi_dich_vu_snapshot} · Thù lao {formatMoney(b.tong_tien)} · Phí nền tảng {b.ty_le_phi_nen_tang ?? 10}% · <span className="font-bold text-green-700">Thực nhận {formatMoney(b.tien_nguoi_giu_tre_nhan)}</span></p>
          {b.trang_thai !== "PENDING" && b.trang_thai !== "REJECTED" && b.trang_thai !== "CANCELLED" && tt && <div className="mt-1"><Badge mau={tt.mau}>{tt.nhan}</Badge></div>}
          {b.trang_thai === "PENDING" && b.han_phan_hoi && <p className="mt-1 text-sm font-semibold text-orange-700">Hạn phản hồi: {formatDateTime(b.han_phan_hoi)}</p>}
          {b.ly_do_tu_choi && <p className="mt-1 text-sm text-slate-600">Lý do từ chối: {b.ly_do_tu_choi}</p>}
          {b.ly_do_huy && <p className="mt-1 text-sm text-slate-600">Lý do hủy: {b.ly_do_huy}</p>}
        </div>
        <button type="button" aria-expanded={mo} aria-label={mo ? "Thu gọn" : "Xem thêm"} onClick={() => setMo(!mo)} className="grid size-12 shrink-0 place-items-center rounded-xl hover:bg-slate-100">
          <ChevronDown className={cn("size-6 transition-transform", mo && "rotate-180")} />
        </button>
      </div>

      {mo && (
        <dl className="mt-4 grid gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-2">
          <Muc icon={<MapPin className="size-5" />} nhan="Địa chỉ làm việc" giaTri={b.dia_chi_cham_soc} />
          <Muc icon={<Phone className="size-5" />} nhan="Liên hệ phụ huynh" giaTri={b.phu_huynh.so_dien_thoai ?? (b.trang_thai === "PENDING" ? "Hiện sau khi bạn chấp nhận" : null)} />
          {kyNang && <Muc icon={<span aria-hidden>🎯</span>} nhan="Kỹ năng yêu cầu" giaTri={kyNang} />}
          <Muc icon={<NotebookText className="size-5" />} nhan="Ghi chú từ phụ huynh" giaTri={ghiChu} />
          {b.khoan_can_tra?.han && <Muc icon={<span aria-hidden>⏰</span>} nhan="Hạn phụ huynh thanh toán" giaTri={`${formatMoney(b.khoan_can_tra.so_tien)} trước ${formatDateTime(b.khoan_can_tra.han)}`} />}
        </dl>
      )}

      <div className="mt-4 flex flex-col gap-3">
        {(b.can || b.trang_thai === "PENDING" || ["COMPLETED", "CANCELLED", "REJECTED"].includes(b.trang_thai)) ? (
          <BookingActions b={b} trungGio={trungGio} onDone={onDone} />
        ) : (
          <Skeleton className="h-12 w-64" />
        )}
      </div>
    </article>
  );
}

function Muc({ icon, nhan, giaTri }: { icon: React.ReactNode; nhan: string; giaTri: string | null }) {
  return (
    <div className="flex gap-2">
      <span className="mt-0.5 text-slate-500">{icon}</span>
      <div>
        <dt className="text-sm font-semibold text-slate-500">{nhan}</dt>
        <dd className={giaTri ? "text-slate-900" : "text-slate-500"}>{giaTri || "Không có"}</dd>
      </div>
    </div>
  );
}

/** Ghi chú dạng "Kỹ năng: A, B\n…" → tách dòng kỹ năng (05 §7.4). */
function tachGhiChu(g: string | null): [string | null, string | null] {
  if (!g) return [null, null];
  const m = g.match(/^\s*(?:🎯\s*)?Kỹ năng(?: yêu cầu)?\s*:\s*(.+)$/im);
  if (!m) return [null, g];
  return [m[1].trim(), g.replace(m[0], "").trim() || null];
}

/** Thẻ yêu cầu định kỳ đang chờ (05 §7.4). */
function SeriesPendingCard({ s, onDone }: { s: Series; onDone: (m: string) => void }) {
  const ct = useApi<{ data: Series }>(`recurring-bookings/${s.id}`);
  const [mo, setMo] = useState<null | "accept" | "reject">(null);
  const [lyDo, setLyDo] = useState(LY_DO_TU_CHOI[0]);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const buoi = ct.data?.data.buoi ?? [];
  const tongNhan = buoi.reduce((n, x) => n + (x.tien_nguoi_giu_tre_nhan ?? 0), 0);

  const gui = async (loai: "accept" | "reject") => {
    setDangGui(true); setLoi(undefined);
    try {
      const r = await apiFetch<{ message: string }>(`recurring-bookings/${s.id}/${loai}`, { method: "PATCH", body: loai === "reject" ? { reason: lyDo } : undefined });
      setMo(null);
      onDone(r.message ?? (loai === "accept" ? "Đã chấp nhận cả lịch." : "Đã từ chối lịch định kỳ."));
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không xử lý được.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <article className="rounded-3xl border-2 border-indigo-200 bg-white p-5 shadow-sm">
      <p className="flex flex-wrap items-center gap-2 text-lg font-bold text-slate-900">
        <Repeat aria-hidden className="size-5 text-indigo-600" />
        Yêu cầu định kỳ · {s.goi.ten_goi_dich_vu} · {s.thu_text} {s.gio} · {s.tong_so_buoi} buổi từ {formatDate(s.ngay_bat_dau).slice(0, 5)}
      </p>
      <p className="text-slate-700">Phụ huynh: <strong>{s.doi_phuong.ten}</strong> · Bé: <strong>{s.tre.ho_ten}</strong></p>
      <div className="mt-3 flex flex-wrap gap-2">
        {ct.loading ? <Skeleton className="h-10 w-full" /> : buoi.map((x) => (
          <span key={x.id} className={cn("rounded-xl px-3 py-1.5 text-sm font-semibold", x.trang_thai === "PENDING" ? "bg-indigo-50 text-indigo-800" : "bg-rose-50 text-rose-700 line-through")} title={x.ly_do_tu_choi ?? undefined}>
            {formatDate(x.thoi_gian_bat_dau).slice(0, 5)}{x.trang_thai !== "PENDING" && " · Sẽ bị loại"}
          </span>
        ))}
      </div>
      <p className="mt-3 text-slate-700">Tổng thù lao dự kiến cả chuỗi: <Money value={tongNhan || null} className="text-green-700" /> <span className="text-sm text-slate-500">(thực nhận sau phí)</span></p>
      <div className="mt-4 flex flex-wrap gap-2">
        <Button onClick={() => { setLoi(undefined); setMo("accept"); }}>Chấp nhận cả lịch</Button>
        <Button variant="dangerSoft" onClick={() => { setLoi(undefined); setMo("reject"); }}>Từ chối</Button>
      </div>
      <ConfirmDialog open={mo === "accept"} title="Chấp nhận cả lịch định kỳ?" description={`Bạn nhận ${s.tong_so_buoi} buổi ${s.thu_text} ${s.gio}. Phụ huynh sẽ thanh toán theo từng đợt 4 buổi.`}
        cancelText="Để sau" confirmText="Chấp nhận cả lịch" confirmVariant="primary" loading={dangGui} error={loi} onCancel={() => setMo(null)} onConfirm={() => gui("accept")} />
      <ConfirmDialog open={mo === "reject"} title="Từ chối lịch định kỳ" cancelText="Quay lại" confirmText="Từ chối" loading={dangGui} error={loi} onCancel={() => setMo(null)} onConfirm={() => gui("reject")}>
        <fieldset className="flex flex-col gap-2">
          {LY_DO_TU_CHOI.map((l) => (
            <label key={l} className="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 px-3 has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50">
              <input type="radio" name={`ly-do-chuoi-${s.id}`} className="size-5 accent-rose-600" checked={lyDo === l} onChange={() => setLyDo(l)} />{l}
            </label>
          ))}
        </fieldset>
      </ConfirmDialog>
    </article>
  );
}

/** Thẻ chuỗi (tab Lịch định kỳ). */
function SeriesCard({ s }: { s: Series }) {
  const [mo, setMo] = useState(false);
  const ct = useApi<{ data: Series }>(mo ? `recurring-bookings/${s.id}` : null);
  const t = TRANG_THAI_CHUOI[s.trang_thai];
  return (
    <article className="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
      <div className="flex gap-3">
        <div className="flex-1">
          <p className="flex flex-wrap items-center gap-2 text-lg font-bold text-slate-900">{s.ma} · {s.goi.ten_goi_dich_vu} <Badge mau={t.mau}>{t.nhan}</Badge></p>
          <p className="text-slate-700">{s.thu_text} hằng tuần {s.gio} · từ {formatDate(s.ngay_bat_dau)} · {s.so_tuan} tuần</p>
          <p className="text-slate-700">Phụ huynh {s.doi_phuong.ten} · Bé {s.tre.ho_ten} · Đã hoàn thành <strong>{s.so_buoi_hoan_thanh}/{s.tong_so_buoi}</strong> buổi</p>
          <div className="mt-2 h-2 max-w-sm overflow-hidden rounded-full bg-slate-100"><div className="h-full bg-teal-600" style={{ width: `${(s.so_buoi_hoan_thanh / Math.max(1, s.tong_so_buoi)) * 100}%` }} /></div>
        </div>
        <button type="button" aria-expanded={mo} aria-label={mo ? "Thu gọn" : "Xem các buổi"} onClick={() => setMo(!mo)} className="grid size-12 shrink-0 place-items-center rounded-xl hover:bg-slate-100">
          <ChevronDown className={cn("size-6 transition-transform", mo && "rotate-180")} />
        </button>
      </div>
      {mo && (
        <ul className="mt-4 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
          {ct.loading ? <li className="py-3"><Skeleton className="h-8" /></li> : (ct.data?.data.buoi ?? []).map((x) => (
            <li key={x.id} className="flex flex-wrap items-center gap-3 py-3">
              <span className="w-20 font-semibold text-slate-900">Buổi {x.so_thu_tu_buoi}</span>
              <span className="flex-1 text-slate-700">{formatDate(x.thoi_gian_bat_dau)} {formatTime(x.thoi_gian_bat_dau)}–{formatTime(x.thoi_gian_ket_thuc)}</span>
              <StatusPill trangThai={x.trang_thai} vaiTro="NGUOI_GIU_TRE" />
              {["ACCEPTED", "CONFIRMED", "IN_PROGRESS", "WAITING_PARENT_CONFIRMATION", "DISPUTED"].includes(x.trang_thai) && (
                <a href={`/caregiver/bookings/${x.id}`} className="font-semibold text-teal-700 hover:underline">Chi tiết</a>
              )}
            </li>
          ))}
        </ul>
      )}
    </article>
  );
}
