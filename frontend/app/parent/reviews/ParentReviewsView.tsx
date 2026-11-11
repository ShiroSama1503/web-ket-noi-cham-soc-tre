"use client";

import { CircleCheck, Repeat, Star } from "lucide-react";
import { useState } from "react";
import { Avatar } from "@/components/ui/Avatar";
import { Badge } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Textarea } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { Money } from "@/components/ui/Money";
import { StarRating } from "@/components/ui/StarRating";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate } from "@/lib/format";
import type { Contract } from "@/lib/types";

const TIEU_CHI = [
  { k: "diem_an_toan", nhan: "Mức độ an toàn & Chu đáo" },
  { k: "diem_chuyen_mon", nhan: "Kỹ năng chuyên môn & Hướng dẫn học tập" },
  { k: "diem_thai_do", nhan: "Thái độ & Đúng giờ" },
] as const;
type Diem = Record<(typeof TIEU_CHI)[number]["k"], number>;

export function ParentReviewsView() {
  const [choDanhGia, setChoDanhGia] = useState(false);
  // /contracts không phân trang (04 §2.11): meta chỉ có total, cho_danh_gia.
  const ds = useApi<{ data: Contract[]; meta: { total: number; cho_danh_gia: number } }>("contracts", { chua_danh_gia: choDanhGia ? 1 : undefined });
  const [dangDanhGia, setDangDanhGia] = useState<Contract | null>(null);
  const [camOn, setCamOn] = useState(false);

  return (
    <div className="flex flex-col gap-5">
      {camOn && <Banner tone="success" onClose={() => setCamOn(false)}>Cảm Ơn Đánh Giá Của Bạn!</Banner>}
      <div role="tablist" aria-label="Lọc hợp đồng" className="flex gap-1 rounded-2xl bg-slate-100 p-1 sm:w-fit">
        {[{ v: false, nhan: "Tất cả" }, { v: true, nhan: "Chờ đánh giá" }].map((t) => (
          <button key={t.nhan} role="tab" type="button" aria-selected={choDanhGia === t.v} onClick={() => setChoDanhGia(t.v)}
            className={cn("h-12 flex-1 rounded-xl px-5 font-semibold sm:flex-none", choDanhGia === t.v ? "bg-white text-teal-700 shadow-sm" : "text-slate-600")}>
            {t.nhan}{t.v && ds.data && <span className="ml-1.5 rounded-full bg-orange-600 px-2 py-0.5 text-sm text-white">{ds.data.meta.cho_danh_gia}</span>}
          </button>
        ))}
      </div>

      {ds.error ? <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />
        : !ds.data ? <LoadingState />
        : ds.data.data.length === 0 ? <EmptyState title={choDanhGia ? "Không có hợp đồng nào chờ đánh giá." : "Chưa có hợp đồng nào kết thúc."} description="Sau khi ca lẻ hoàn thành hoặc lịch định kỳ kết thúc, bạn có thể đánh giá người giữ trẻ 1 lần." />
        : (
          <ul className={cn("flex flex-col gap-4", ds.refreshing && "opacity-60")}>
            {ds.data.data.map((c) => (
              <li key={`${c.loai}-${c.id}`}>
                <Card className="flex flex-col gap-3">
                  <div className="flex flex-wrap items-start gap-4">
                    <Avatar name={c.nguoi_giu_tre.ten} src={c.nguoi_giu_tre.anh_dai_dien_url} size={52} />
                    <div className="min-w-0 flex-1">
                      <p className="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-500">
                        {c.loai === "DINH_KY" ? `Lịch định kỳ ${c.ma}` : `Mã lịch hẹn ${c.ma}`}
                        {c.loai === "DINH_KY" && <Badge mau="indigo" icon={<Repeat className="size-4" />}>Định kỳ · {c.so_buoi_hoan_thanh} buổi</Badge>}
                      </p>
                      <p className="text-lg font-bold text-slate-900">{c.nguoi_giu_tre.ten}</p>
                      <p className="text-slate-700">{c.ten_goi_dich_vu} · bé {c.ten_tre} · {formatDate(c.tu)}{c.den.slice(0, 10) !== c.tu.slice(0, 10) ? ` – ${formatDate(c.den)}` : ""}</p>
                    </div>
                    <Money value={c.tong_tien} className="text-lg" />
                  </div>

                  {c.danh_gia ? (
                    <div className="rounded-2xl bg-slate-50 p-4">
                      <div className="flex flex-wrap items-center gap-3">
                        <StarRating value={c.danh_gia.diem_tong} size={22} />
                        <span className="font-semibold text-slate-900">{c.danh_gia.diem_tong.toFixed(1)} / 5</span>
                        <span className="text-sm text-slate-500">Đã gửi {formatDate(c.danh_gia.created_at)}</span>
                      </div>
                      {c.danh_gia.nhan_xet && <p className="mt-2 text-slate-700">{c.danh_gia.nhan_xet}</p>}
                    </div>
                  ) : c.co_the_danh_gia ? (
                    <div className="flex flex-wrap items-center gap-3">
                      <Button variant="accent" icon={<Star className="size-5" />} onClick={() => setDangDanhGia(c)}>Đánh giá</Button>
                      {c.han_danh_gia && <span className="font-semibold text-orange-700">Hạn đến {formatDate(c.han_danh_gia)}</span>}
                    </div>
                  ) : (
                    <p className="text-slate-500">Đã hết hạn đánh giá</p>
                  )}
                </Card>
              </li>
            ))}
          </ul>
        )}

      {dangDanhGia && (
        <ReviewForm c={dangDanhGia} onClose={() => setDangDanhGia(null)} onDone={() => { setDangDanhGia(null); setCamOn(true); ds.reload(); }} />
      )}
    </div>
  );
}

function ReviewForm({ c, onClose, onDone }: { c: Contract; onClose: () => void; onDone: () => void }) {
  const [diem, setDiem] = useState<Diem>({ diem_an_toan: 0, diem_chuyen_mon: 0, diem_thai_do: 0 });
  const [nhanXet, setNhanXet] = useState("");
  const [loi, setLoi] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const du = TIEU_CHI.every((t) => diem[t.k] > 0);
  const tb = du ? (diem.diem_an_toan + diem.diem_chuyen_mon + diem.diem_thai_do) / 3 : 0;

  const gui = async () => {
    if (!du) return setLoi("Vui lòng chấm đủ 3 tiêu chí.");
    setDangGui(true); setLoi(null);
    try {
      await apiFetch(c.loai === "DINH_KY" ? `recurring-bookings/${c.id}/review` : `bookings/${c.id}/review`, { body: { ...diem, nhan_xet: nhanXet.trim() || null } });
      onDone();
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không gửi được đánh giá.");
      setDangGui(false);
    }
  };

  return (
    <Modal open title={`Đánh giá ${c.nguoi_giu_tre.ten}`} onClose={onClose} busy={dangGui}
      footer={<><Button variant="secondary" onClick={onClose} disabled={dangGui}>Để sau</Button><Button size="lg" loading={dangGui} loadingText="Đang gửi..." disabled={!du} onClick={gui}>Gửi Đánh Giá Ngay</Button></>}>
      <div className="flex flex-col gap-5">
        <p className="text-slate-600">{c.loai === "DINH_KY" ? `Lịch định kỳ ${c.ma} · ${c.so_buoi_hoan_thanh} buổi` : `Ca ${c.ma}`} · {c.ten_goi_dich_vu}. Mỗi hợp đồng chỉ đánh giá 1 lần và không sửa được sau khi gửi.</p>
        {loi && <Banner tone="error">{loi}</Banner>}
        {TIEU_CHI.map((t) => (
          <div key={t.k}>
            <p className="mb-1 font-semibold text-slate-800">{t.nhan}</p>
            <StarRating value={diem[t.k]} onChange={(v) => setDiem({ ...diem, [t.k]: v })} label={t.nhan} />
          </div>
        ))}
        <p className={cn("rounded-2xl p-4 text-lg font-bold", du ? "bg-amber-50 text-amber-900" : "bg-slate-50 text-slate-500")}>
          Đánh giá chung: {du ? tb.toFixed(1) : "—"} / 5.0 ★
        </p>
        <Textarea label="Nhận xét chi tiết về người giữ trẻ" rows={4} maxLength={2000} placeholder="Cô có hòa đồng với bé không? Điểm bạn hài lòng nhất là gì?" value={nhanXet} onChange={(e) => setNhanXet(e.target.value)} />
        {du && <p className="flex items-center gap-2 text-sm text-green-700"><CircleCheck aria-hidden className="size-4" />Đã chấm đủ 3 tiêu chí</p>}
      </div>
    </Modal>
  );
}
