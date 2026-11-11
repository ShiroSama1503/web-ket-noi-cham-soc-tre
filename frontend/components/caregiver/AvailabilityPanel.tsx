"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Button } from "@/components/ui/Button";
import { ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate, weekdayName } from "@/lib/format";
import { docNeed, khungCan, thuCan } from "@/lib/need";
import type { FreeDay, ScheduleMatch, WorkSchedule } from "@/lib/types";
import { ScheduleMatchBadge } from "./ScheduleMatchBadge";
import { WorkScheduleBars } from "./WorkScheduleBars";

/** Khối "Thời gian có thể làm việc" (05 §6.2): tóm tắt + tab Lịch tuần / Lịch 2 tuần tới. */
export function AvailabilityPanel({ caregiverId, schedule, needQs, match, bookingBase }: {
  caregiverId: number;
  schedule: WorkSchedule;
  needQs: string;
  match?: ScheduleMatch | null;
  /** Link đặt lịch gốc (đã gồm caregiverId); null = đang tạm ngưng nhận việc. */
  bookingBase: string | null;
}) {
  const need = docNeed(new URLSearchParams(needQs));
  const [tab, setTab] = useState<"tuan" | "2tuan">("tuan");
  const [ngay, setNgay] = useState<{ data?: FreeDay[]; loi?: string; lan: number } | null>(null);
  const [lan, setLan] = useState(0);

  useEffect(() => {
    if (tab !== "2tuan") return;
    const ac = new AbortController();
    apiFetch<{ data: FreeDay[] }>(`caregivers/${caregiverId}/free-time`, { signal: ac.signal })
      .then((r) => setNgay({ data: r.data, lan }))
      .catch((e) => !ac.signal.aborted && setNgay({ loi: e instanceof ApiError ? e.message : "Không tải được lịch trống.", lan }));
    return () => ac.abort();
  }, [tab, caregiverId, lan]);

  const dangNhan = schedule.trang_thai_nhan_viec === "DANG_NHAN";

  return (
    <section className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-2xl">Thời gian có thể làm việc</h2>
        <span className={cn("inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-semibold", dangNhan ? "bg-green-50 text-green-700" : "bg-slate-100 text-slate-600")}>
          <span aria-hidden className={cn("size-2.5 rounded-full", dangNhan ? "bg-green-500" : "bg-slate-400")} />
          {dangNhan ? "Đang nhận việc" : `Tạm ngưng nhận việc${schedule.tam_ngung_den ? ` đến ${formatDate(schedule.tam_ngung_den).slice(0, 5)}` : ""}`}
        </span>
      </div>
      <p className="mt-3 rounded-2xl bg-slate-50 p-4 text-lg font-medium text-slate-900">“{schedule.tom_tat}”</p>
      {match && <div className="mt-3"><ScheduleMatchBadge match={match} /></div>}

      <div role="tablist" aria-label="Kiểu xem lịch" className="mt-5 inline-flex rounded-xl bg-slate-100 p-1">
        {([["tuan", "Lịch tuần"], ["2tuan", "Lịch 2 tuần tới"]] as const).map(([k, nhan]) => (
          <button key={k} role="tab" type="button" aria-selected={tab === k} onClick={() => setTab(k)}
            className={cn("h-11 rounded-lg px-4 font-semibold", tab === k ? "bg-white text-teal-700 shadow-sm" : "text-slate-600")}>
            {nhan}
          </button>
        ))}
      </div>

      <div className="mt-5">
        {tab === "tuan" ? (
          <WorkScheduleBars khungGio={schedule.khung_gio} canThu={thuCan(need)} canKhung={khungCan(need)} />
        ) : !ngay || ngay.lan !== lan ? (
          <LoadingState text="Đang tải lịch trống..." />
        ) : ngay.loi ? (
          <ErrorState message={ngay.loi} retry={<Button onClick={() => setLan((n) => n + 1)}>Thử lại</Button>} />
        ) : (
          <ul className="divide-y divide-slate-100">
            {ngay.data!.map((d) => (
              <li key={d.ngay} className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center">
                <span className="w-44 shrink-0 font-semibold text-slate-900">{weekdayName(d.thu)} {formatDate(d.ngay).slice(0, 5)}</span>
                {d.nghi ? (
                  <span className="text-slate-500">Nghỉ</span>
                ) : d.con_trong.length === 0 ? (
                  <span className="text-slate-500">Đã kín lịch</span>
                ) : (
                  <span className="flex flex-wrap items-center gap-2">
                    <span className="text-slate-600">Còn trống</span>
                    {d.con_trong.map((k) =>
                      bookingBase ? (
                        <Link key={k.start} href={`${bookingBase}&date=${d.ngay}&from=${k.start}&to=${k.end}`}
                          className="rounded-xl bg-green-50 px-3 py-2 font-semibold text-green-800 ring-1 ring-green-200 hover:bg-green-100">
                          {k.start}–{k.end}
                        </Link>
                      ) : (
                        <span key={k.start} className="rounded-xl bg-slate-50 px-3 py-2 font-semibold text-slate-700">{k.start}–{k.end}</span>
                      ),
                    )}
                  </span>
                )}
              </li>
            ))}
          </ul>
        )}
      </div>

      {(schedule.ghi_chu_lich || schedule.dat_truoc_toi_thieu_gio > 0) && (
        <p className="mt-5 rounded-2xl bg-amber-50 p-4 text-amber-900">
          📝 {[schedule.ghi_chu_lich, schedule.dat_truoc_toi_thieu_gio > 0 && `Cần đặt trước ít nhất ${schedule.dat_truoc_toi_thieu_gio} giờ`].filter(Boolean).join(" · ")}
        </p>
      )}
      {tab === "2tuan" && bookingBase && <p className="mt-3 text-sm text-slate-500">Bấm vào một khoảng trống để đặt lịch với ngày giờ đó.</p>}
    </section>
  );
}
