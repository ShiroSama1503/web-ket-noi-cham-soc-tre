"use client";

import { Bell, CheckCheck, X } from "lucide-react";
import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import { Button } from "@/components/ui/Button";
import { ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDateTime } from "@/lib/format";
import { usePolling } from "@/hooks/usePolling";
import type { AppNotification, NotificationPage, VaiTro } from "@/lib/types";

/** Chuông thông báo (05 §4.1, 04 §2.13): số chưa đọc + bảng 20 thông báo gần nhất. */
export function NotificationBell({ vaiTro, soChuaDoc }: { vaiTro: VaiTro; soChuaDoc: number }) {
  const [mo, setMo] = useState(false);
  const [chuaDoc, setChuaDoc] = useState(soChuaDoc);
  const [ds, setDs] = useState<AppNotification[] | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const panel = useRef<HTMLDivElement>(null);

  const tai = useCallback(async () => {
    setLoi(null);
    try {
      const res = await apiFetch<NotificationPage>("notifications", { query: { per_page: 20 } });
      setDs(res.data);
      setChuaDoc(res.meta.unread_count);
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không tải được thông báo.");
    }
  }, []);

  // Polling 60 giây: cập nhật số chưa đọc (07 §2.3 A); khi bảng đang mở thì tải lại cả danh sách.
  usePolling(async () => {
    if (mo) return tai();
    const r = await apiFetch<NotificationPage>("notifications", { query: { per_page: 1 } }).catch(() => null);
    if (r) setChuaDoc(r.meta.unread_count);
  }, 60_000);

  useEffect(() => {
    if (!mo) return;
    const dong = (e: KeyboardEvent) => e.key === "Escape" && setMo(false);
    const ngoai = (e: MouseEvent) => panel.current && !panel.current.contains(e.target as Node) && setMo(false);
    document.addEventListener("keydown", dong);
    document.addEventListener("mousedown", ngoai);
    return () => {
      document.removeEventListener("keydown", dong);
      document.removeEventListener("mousedown", ngoai);
    };
  }, [mo]);

  const docHet = async () => {
    await apiFetch("notifications/read-all", { method: "PATCH" }).catch(() => undefined);
    setChuaDoc(0);
    setDs((d) => d?.map((n) => ({ ...n, da_doc_luc: n.da_doc_luc ?? new Date().toISOString() })) ?? null);
  };

  const doc = (n: AppNotification) => {
    if (n.da_doc_luc) return;
    setChuaDoc((c) => Math.max(0, c - 1));
    void apiFetch(`notifications/${n.id}/read`, { method: "PATCH" }).catch(() => undefined);
  };

  const lienKet = (n: AppNotification) =>
    n.don_dat_lich_id == null ? null : vaiTro === "PHU_HUYNH" ? `/parent/bookings?id=${n.don_dat_lich_id}` : `/caregiver/bookings/${n.don_dat_lich_id}`;

  return (
    <div className="relative" ref={panel}>
      <button
        type="button"
        onClick={() => {
          if (!mo) void tai();
          setMo(!mo);
        }}
        aria-expanded={mo}
        aria-label={chuaDoc > 0 ? `Thông báo, ${chuaDoc} chưa đọc` : "Thông báo"}
        className="relative grid size-12 place-items-center rounded-xl text-slate-600 hover:bg-teal-50 hover:text-teal-700"
      >
        <Bell className="size-6" />
        {chuaDoc > 0 && (
          <span className="absolute right-1 top-1 grid min-w-5 place-items-center rounded-full bg-orange-600 px-1 text-[11px] font-bold leading-5 text-white">
            {chuaDoc > 99 ? "99+" : chuaDoc}
          </span>
        )}
      </button>

      {mo && (
        <div className="fixed inset-x-2 top-16 z-50 max-h-[75vh] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl md:absolute md:inset-x-auto md:bottom-0 md:left-16 md:top-auto md:w-96 animate-fade-in-up">
          <div className="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <p className="text-lg font-bold text-slate-900">Thông báo</p>
            <div className="flex items-center gap-1">
              {chuaDoc > 0 && (
                <Button variant="ghost" size="sm" icon={<CheckCheck className="size-4" />} onClick={docHet}>Đọc tất cả</Button>
              )}
              <button type="button" onClick={() => setMo(false)} aria-label="Đóng" className="grid size-10 place-items-center rounded-lg hover:bg-slate-100">
                <X className="size-5" />
              </button>
            </div>
          </div>
          <div className="max-h-[calc(75vh-4rem)] overflow-y-auto">
            {loi ? (
              <div className="p-3"><ErrorState message={loi} retry={<Button size="sm" onClick={tai}>Thử lại</Button>} /></div>
            ) : ds === null ? (
              <LoadingState />
            ) : ds.length === 0 ? (
              <p className="px-4 py-10 text-center text-slate-600">Bạn chưa có thông báo nào.</p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {ds.map((n) => {
                  const href = lienKet(n);
                  const noiDung = (
                    <>
                      <p className={cn("text-base text-slate-900", !n.da_doc_luc && "font-bold")}>{n.tieu_de}</p>
                      <p className="mt-0.5 text-sm text-slate-600">{n.noi_dung}</p>
                      <p className="mt-1 text-xs text-slate-500">{formatDateTime(n.created_at)}</p>
                    </>
                  );
                  const cls = cn("block px-4 py-3 hover:bg-slate-50", !n.da_doc_luc && "bg-teal-50/50");
                  return (
                    <li key={n.id}>
                      {href ? (
                        <Link href={href} className={cls} onClick={() => { doc(n); setMo(false); }}>{noiDung}</Link>
                      ) : (
                        <button type="button" className={cn(cls, "w-full text-left")} onClick={() => doc(n)}>{noiDung}</button>
                      )}
                    </li>
                  );
                })}
              </ul>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
