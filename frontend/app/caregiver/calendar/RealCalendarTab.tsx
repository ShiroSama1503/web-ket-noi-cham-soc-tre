"use client";

import { CalendarOff, ChevronLeft, ChevronRight } from "lucide-react";
import Link from "next/link";
import { io } from "next/cache";
import { use, useState } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { ErrorState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { addDays, formatDate, formatTime, isoWeekday, todayVN, weekdayName } from "@/lib/format";
import { TRANG_THAI_DON } from "@/lib/labels";
import type { CalendarDay } from "@/lib/types";

/** Tab "Lịch thực tế" (05 §7.3) — theo tuần T2–CN. Desktop 7 cột, mobile danh sách theo ngày. */
export function RealCalendarTab() {
  use(io());
  const homNay = todayVN();
  const [dauTuan, setDauTuan] = useState(() => addDays(homNay, 1 - isoWeekday(homNay)));
  const cuoiTuan = addDays(dauTuan, 6);
  const lich = useApi<{ data: CalendarDay[] }>("caregiver/calendar", { from: dauTuan, to: cuoiTuan });
  const [nghi, setNghi] = useState<CalendarDay | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const [thongBao, setThongBao] = useState<string | null>(null);

  const nghiCaNgay = async () => {
    if (!nghi) return;
    setDangGui(true); setLoi(undefined);
    try {
      const r = await apiFetch<{ message: string }>("caregiver/blocked-times", { body: { thoi_gian_bat_dau: nghi.ngay, ca_ngay: true } });
      setThongBao(r.message);
      setNghi(null);
      lich.reload();
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không thêm được ngày nghỉ.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <div className="flex flex-col gap-4">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <p className="text-lg font-bold text-slate-900">{formatDate(dauTuan)} – {formatDate(cuoiTuan)}</p>
        <div className="flex gap-2">
          <Button variant="secondary" size="sm" icon={<ChevronLeft className="size-4" />} onClick={() => setDauTuan((d) => addDays(d, -7))}>Tuần trước</Button>
          <Button variant="secondary" size="sm" onClick={() => setDauTuan(addDays(homNay, 1 - isoWeekday(homNay)))}>Tuần này</Button>
          <Button variant="secondary" size="sm" onClick={() => setDauTuan((d) => addDays(d, 7))}>Tuần sau <ChevronRight aria-hidden className="size-4" /></Button>
        </div>
      </div>

      {lich.error ? (
        <ErrorState message={lich.error} retry={<Button onClick={lich.reload}>Thử lại</Button>} />
      ) : !lich.data ? (
        <div className="grid gap-3 lg:grid-cols-7">{Array.from({ length: 7 }, (_, i) => <Skeleton key={i} className="h-48" />)}</div>
      ) : (
        <div className={cn("grid gap-3 lg:grid-cols-7", lich.refreshing && "opacity-60")}>
          {lich.data.data.map((d) => {
            const qua = d.ngay < homNay;
            const coNghiCaNgay = d.nghi.some((n) => n.ca_ngay);
            return (
              <section key={d.ngay} aria-label={`${weekdayName(d.thu)} ${formatDate(d.ngay)}`} className={cn("flex flex-col gap-2 rounded-2xl border bg-white p-3", d.ngay === homNay ? "border-teal-500 ring-2 ring-teal-100" : "border-slate-200", qua && "opacity-70")}>
                <header className="flex items-center justify-between gap-2 lg:flex-col lg:items-start">
                  <p className="font-bold text-slate-900">{weekdayName(d.thu)} <span className="font-normal text-slate-500">{formatDate(d.ngay).slice(0, 5)}</span></p>
                  {!qua && !coNghiCaNgay && (
                    <button type="button" onClick={() => { setLoi(undefined); setNghi(d); }} className="inline-flex min-h-10 items-center gap-1 rounded-lg px-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                      <CalendarOff aria-hidden className="size-4" /> Nghỉ cả ngày
                    </button>
                  )}
                </header>
                {d.khung_gio.length === 0 && d.don_da_nhan.length === 0 && d.nghi.length === 0 && <p className="text-sm text-slate-500">Không làm việc</p>}
                {d.khung_gio.map((k) => (
                  <p key={k.start} className="rounded-lg bg-green-50 px-2 py-1 text-sm text-green-800">Làm việc {k.start}–{k.end}</p>
                ))}
                {d.nghi.map((n) => (
                  <p key={n.id} className="rounded-lg bg-[repeating-linear-gradient(135deg,#f1f5f9,#f1f5f9_6px,#e2e8f0_6px,#e2e8f0_12px)] px-2 py-1 text-sm font-semibold text-slate-700">
                    Nghỉ {n.ca_ngay ? "cả ngày" : `${formatTime(n.thoi_gian_bat_dau)}–${formatTime(n.thoi_gian_ket_thuc)}`}{n.ly_do ? ` · ${n.ly_do}` : ""}
                  </p>
                ))}
                {d.don_da_nhan.map((b) => (
                  <Link key={b.id} href={`/caregiver/bookings/${b.id}`} className="rounded-xl bg-teal-700 px-3 py-2 text-sm text-white hover:bg-teal-800">
                    <span className="block font-bold">{b.gio}</span>
                    <span className="block">Bé {b.ten_tre}{b.ten_phuong_xa ? ` · ${b.ten_phuong_xa}` : ""}</span>
                    <span className="block text-xs text-teal-100">{TRANG_THAI_DON[b.trang_thai].nguoiGiuTre}</span>
                  </Link>
                ))}
                {d.yeu_cau_cho.map((b) => (
                  <Link key={b.id} href={`/caregiver/bookings?tab=cho#don-${b.id}`} className="rounded-xl border-2 border-orange-300 bg-[repeating-linear-gradient(135deg,#fff7ed,#fff7ed_6px,#ffedd5_6px,#ffedd5_12px)] px-3 py-2 text-sm text-orange-900 hover:border-orange-500">
                    <span className="block font-bold">{b.gio} · Yêu cầu mới</span>
                    <span className="block">Bé {b.ten_tre} — bấm để xử lý</span>
                  </Link>
                ))}
              </section>
            );
          })}
        </div>
      )}

      <div className="flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600" aria-label="Chú thích màu">
        <span className="inline-flex items-center gap-2"><span className="size-4 rounded bg-green-100 ring-1 ring-green-200" />Thời gian làm việc</span>
        <span className="inline-flex items-center gap-2"><span className="size-4 rounded bg-teal-700" />Ca đã nhận</span>
        <span className="inline-flex items-center gap-2"><span className="size-4 rounded border-2 border-orange-300 bg-orange-100" />Yêu cầu chờ xử lý</span>
        <span className="inline-flex items-center gap-2"><span className="size-4 rounded bg-slate-300" />Nghỉ</span>
      </div>

      <ConfirmDialog
        open={nghi !== null}
        title={nghi ? `Nghỉ cả ngày ${weekdayName(nghi.thu)} ${formatDate(nghi.ngay)}?` : ""}
        description={
          nghi && (
            <>
              <p>Phụ huynh sẽ không đặt được lịch với bạn trong ngày này.</p>
              {nghi.yeu_cau_cho.length > 0 && <p className="mt-2 font-semibold text-orange-700">{nghi.yeu_cau_cho.length} yêu cầu đang chờ trong ngày sẽ được từ chối tự động.</p>}
              {nghi.don_da_nhan.length > 0 && <p className="mt-2 font-semibold text-rose-700">Ngày này đã có {nghi.don_da_nhan.length} ca đã nhận — hệ thống sẽ không cho nghỉ trùng ca. Hãy hủy ca trước nếu thật sự cần nghỉ.</p>}
            </>
          )
        }
        cancelText="Không nghỉ"
        confirmText="Đồng ý nghỉ"
        loading={dangGui}
        error={loi}
        onCancel={() => setNghi(null)}
        onConfirm={nghiCaNgay}
      />
    </div>
  );
}
