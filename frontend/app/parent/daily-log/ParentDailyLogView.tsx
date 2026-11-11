"use client";

import { MessageCircle, PhoneCall, RefreshCw } from "lucide-react";
import { useSearchParams } from "next/navigation";
import { useState } from "react";
import { Button, LinkButton } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Input } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { useApi } from "@/hooks/useApi";
import { usePolling } from "@/hooks/usePolling";
import { formatDate, formatTime, isoWeekday } from "@/lib/format";
import { LOAI_NHAT_KY, THU } from "@/lib/labels";
import type { Booking, DailyLog, Paginated } from "@/lib/types";

const CO_NHAT_KY = "ACCEPTED,CONFIRMED,IN_PROGRESS,WAITING_PARENT_CONFIRMATION,DISPUTED,COMPLETED";

export function ParentDailyLogView() {
  const params = useSearchParams();
  const ds = useApi<Paginated<Booking>>("bookings", { status: CO_NHAT_KY, per_page: 50 });
  const [chon, setChon] = useState(params.get("booking_id") ?? "");
  const cacCa = ds.data?.data ?? [];
  const caId = chon || String(cacCa.find((b) => b.trang_thai === "IN_PROGRESS")?.id ?? cacCa[0]?.id ?? "");
  const ca = cacCa.find((b) => String(b.id) === caId);

  if (ds.error) return <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />;
  if (!ds.data) return <LoadingState />;
  if (cacCa.length === 0) return <EmptyState title="Chưa có ca làm nào để xem nhật ký" description="Nhật ký xuất hiện khi người giữ trẻ đã nhận ca và bắt đầu cập nhật." action={<LinkButton href="/parent/bookings">Xem đơn của tôi</LinkButton>} />;

  return (
    <div className="flex flex-col gap-5">
      <div>
        <label htmlFor="ca" className="mb-1.5 block font-semibold text-slate-800">Ca làm</label>
        <select id="ca" value={caId} onChange={(e) => setChon(e.target.value)} className="h-12 w-full rounded-xl border-2 border-slate-200 bg-white px-3 focus:border-teal-600 focus:outline-none">
          {cacCa.map((b) => (
            <option key={b.id} value={b.id}>
              #{b.id} · bé {b.tre.ho_ten} · {b.nguoi_giu_tre.ten} · {THU[isoWeekday(b.thoi_gian_bat_dau.slice(0, 10))].ngan} {formatDate(b.thoi_gian_bat_dau).slice(0, 5)} {formatTime(b.thoi_gian_bat_dau)}–{formatTime(b.thoi_gian_ket_thuc)}
            </option>
          ))}
        </select>
      </div>
      {ca && <CaPanel key={ca.id} ca={ca} />}
    </div>
  );
}

function CaPanel({ ca }: { ca: Booking }) {
  const [ngay, setNgay] = useState("");
  const logs = useApi<{ data: DailyLog[] }>("daily-logs", { booking_id: ca.id, date: ngay || undefined });
  const [xemAnh, setXemAnh] = useState<{ url: string; ten: string } | null>(null);
  const dangChamSoc = ca.trang_thai === "IN_PROGRESS";
  usePolling(logs.reload, 20_000);
  const lanCuoi = logs.loadedAt ? new Date(logs.loadedAt).toISOString() : null;

  const ds = logs.data?.data ?? [];
  return (
    <>
      <div className="flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200 sm:flex-row sm:items-end sm:justify-between">
        <div className="flex flex-col gap-2">
          {dangChamSoc ? (
            <span className="inline-flex w-fit items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 font-semibold text-green-700 ring-1 ring-green-200"><span className="size-2.5 animate-pulse rounded-full bg-green-500" />Đang chăm sóc bé</span>
          ) : (
            <span className="w-fit rounded-full bg-slate-100 px-3 py-1.5 font-semibold text-slate-600">Chưa có ca làm đang diễn ra</span>
          )}
          <span className="flex items-center gap-1.5 text-sm text-slate-500">
            <RefreshCw aria-hidden className="size-4" /> Cập nhật trực tiếp (20 giây/lần){lanCuoi ? ` · lần tải gần nhất ${formatTime(lanCuoi)}` : ""}
          </span>
        </div>
        <div className="flex items-end gap-2">
          <Input label="Ngày" type="date" value={ngay} onChange={(e) => setNgay(e.target.value)} />
          {ngay && <Button variant="ghost" onClick={() => setNgay("")}>Tất cả</Button>}
        </div>
      </div>

      <LinkButton href={`/parent/chat?booking=${ca.id}`} variant="secondary" icon={<MessageCircle className="size-5" />} className="w-fit">Nhắn tin với bảo mẫu</LinkButton>

      <Card>
        {logs.error ? <ErrorState message={logs.error} retry={<Button onClick={logs.reload}>Thử lại</Button>} />
          : !logs.data ? <LoadingState />
          : ds.length === 0 ? <EmptyState title={ngay ? "Chưa có nhật ký cho ngày đã chọn." : "Chưa có nhật ký cho ca này."} />
          : (
            <ol className="relative ml-6 flex flex-col gap-6 border-l-2 border-teal-100 pl-6">
              {ds.map((l) => (
                <li key={l.id} className="relative">
                  <span aria-hidden className="absolute -left-[42px] grid size-9 place-items-center rounded-full bg-white text-xl ring-2 ring-teal-200">{LOAI_NHAT_KY[l.loai_nhat_ky]?.emoji}</span>
                  <p className="text-2xl font-bold text-slate-900">{formatTime(l.thoi_diem)}</p>
                  <p className="font-semibold text-teal-800">{l.nhan_loai}</p>
                  <p className="mt-1 whitespace-pre-line text-slate-800">{l.noi_dung}</p>
                  {l.tep.length > 0 && (
                    <div className="mt-2 flex flex-wrap gap-2">
                      {l.tep.map((t) => (
                        <button key={t.id} type="button" onClick={() => setXemAnh({ url: t.url, ten: t.ten_tep_goc ?? "Ảnh nhật ký" })} className="size-28 overflow-hidden rounded-xl border border-slate-200 hover:ring-2 hover:ring-teal-400" aria-label="Xem ảnh lớn">
                          {/* eslint-disable-next-line @next/next/no-img-element -- URL ký có hạn */}
                          <img src={t.url} alt={t.ten_tep_goc ?? "Ảnh nhật ký"} className="size-full object-cover" />
                        </button>
                      ))}
                    </div>
                  )}
                  <p className="mt-1 text-sm text-slate-500">Người cập nhật: {l.nguoi_gui} · {formatDate(l.thoi_diem)}</p>
                </li>
              ))}
            </ol>
          )}
      </Card>

      {dangChamSoc && ca.nguoi_giu_tre.so_dien_thoai && (
        <a href={`tel:${ca.nguoi_giu_tre.so_dien_thoai}`} className="fixed bottom-20 right-4 z-30 inline-flex h-14 items-center gap-2 rounded-full bg-rose-600 px-6 font-bold text-white shadow-xl hover:bg-rose-700 md:bottom-6">
          <PhoneCall aria-hidden className="size-6" /> Gọi Người Giữ Trẻ
        </a>
      )}

      <Modal open={xemAnh !== null} title={xemAnh?.ten ?? ""} onClose={() => setXemAnh(null)}>
        {/* eslint-disable-next-line @next/next/no-img-element -- URL ký có hạn */}
        {xemAnh && <img src={xemAnh.url} alt={xemAnh.ten} className="mx-auto max-h-[70dvh] rounded-xl" />}
      </Modal>
    </>
  );
}
