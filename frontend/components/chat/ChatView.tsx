"use client";

import { ArrowLeft, ImagePlus, Search, Send } from "lucide-react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useCallback, useEffect, useRef, useState, type KeyboardEvent } from "react";
import { Avatar } from "@/components/ui/Avatar";
import { Button } from "@/components/ui/Button";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { usePolling } from "@/hooks/usePolling";
import { ApiError, apiFetch, apiUpload } from "@/lib/api";
import { formatDate, formatTime } from "@/lib/format";
import { compressImage } from "@/lib/image";
import type { ChatMessage, Conversation, VaiTro } from "@/lib/types";

/**
 * Tin nhắn dùng chung 2 phân hệ (05 §6.8, §7.11). POLLING: danh sách 15 giây, tin nhắn 5 giây
 * (không phải realtime). `?booking=` → mở/tạo hội thoại theo đơn.
 * Bong bóng của mình: phụ huynh teal, người giữ trẻ teal; của đối phương: trắng viền.
 */
export function ChatView({ vaiTro }: { vaiTro: VaiTro }) {
  const params = useSearchParams();
  const router = useRouter();
  const base = vaiTro === "PHU_HUYNH" ? "/parent/chat" : "/caregiver/chat";
  const ds = useApi<{ data: Conversation[] }>("conversations");
  const [dangMo, setDangMo] = useState<number | null>(params.get("c") ? Number(params.get("c")) : null);
  const [tim, setTim] = useState("");
  const [loiMo, setLoiMo] = useState<string | null>(null);
  usePolling(ds.reload, 15_000);

  // ?booking=ID → tạo / lấy hội thoại của đơn rồi mở.
  const booking = params.get("booking");
  useEffect(() => {
    if (!booking) return;
    apiFetch<{ data: { id: number } }>("conversations", { body: { booking_id: Number(booking) } })
      .then((r) => {
        setDangMo(r.data.id);
        ds.reload();
        router.replace(`${base}?c=${r.data.id}`, { scroll: false });
      })
      .catch((e) => setLoiMo(e instanceof ApiError ? e.message : "Không mở được cuộc trò chuyện."));
    // eslint-disable-next-line react-hooks/exhaustive-deps -- chỉ chạy khi ?booking đổi
  }, [booking]);

  const chon = (id: number) => {
    setDangMo(id);
    router.replace(`${base}?c=${id}`, { scroll: false });
  };

  const hoiThoai = ds.data?.data ?? [];
  const loc = hoiThoai.filter((c) => c.doi_phuong.ten.toLowerCase().includes(tim.trim().toLowerCase()));
  const hienTai = hoiThoai.find((c) => c.id === dangMo) ?? null;

  if (ds.error) return <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />;
  if (!ds.data) return <LoadingState />;

  return (
    <div className="flex flex-col gap-3">
      {loiMo && <ErrorState message={loiMo} />}
      <div className="grid h-[calc(100dvh-14rem)] min-h-[28rem] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm md:grid-cols-[320px_1fr]">
        {/* Danh sách */}
        <aside className={cn("flex min-h-0 flex-col border-r border-slate-200", dangMo !== null && "hidden md:flex")}>
          <div className="border-b border-slate-200 p-3">
            <label className="relative block">
              <span className="sr-only">Tìm cuộc trò chuyện</span>
              <Search aria-hidden className="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
              <input value={tim} onChange={(e) => setTim(e.target.value)} placeholder={vaiTro === "PHU_HUYNH" ? "Tìm người giữ trẻ..." : "Tìm phụ huynh..."} className="h-12 w-full rounded-xl border-2 border-slate-200 pl-10 pr-3 focus:border-teal-600 focus:outline-none" />
            </label>
          </div>
          {hoiThoai.length === 0 ? (
            <p className="p-5 text-slate-600">Chưa có cuộc trò chuyện nào. Bấm “Nhắn tin” trên một đơn đã được nhận để bắt đầu.</p>
          ) : (
            <ul className="flex-1 overflow-y-auto">
              {loc.map((c) => (
                <li key={c.id}>
                  <button type="button" onClick={() => chon(c.id)} aria-current={c.id === dangMo ? "true" : undefined}
                    className={cn("flex w-full items-center gap-3 px-3 py-3 text-left hover:bg-slate-50", c.id === dangMo && "bg-teal-50")}>
                    <span className="relative">
                      <Avatar name={c.doi_phuong.ten} src={c.doi_phuong.anh_dai_dien_url} size={48} />
                      {c.doi_phuong.dang_truc_tuyen && <span title="Đang trực tuyến" className="absolute bottom-0 right-0 size-3.5 rounded-full bg-green-500 ring-2 ring-white" />}
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="flex items-center justify-between gap-2">
                        <span className="truncate font-bold text-slate-900">{c.doi_phuong.ten}</span>
                        {c.tin_cuoi && <span className="shrink-0 text-xs text-slate-500">{formatTime(c.tin_cuoi.created_at)}</span>}
                      </span>
                      <span className="flex items-center justify-between gap-2">
                        <span className={cn("truncate text-sm", c.so_chua_doc ? "font-semibold text-slate-900" : "text-slate-600")}>
                          {c.tin_cuoi ? `${c.tin_cuoi.la_cua_toi ? "Bạn: " : ""}${c.tin_cuoi.noi_dung ?? ""}` : c.doi_phuong.dang_truc_tuyen ? "Đang trực tuyến" : "Chưa có tin nhắn"}
                        </span>
                        {c.so_chua_doc > 0 && <span className="grid min-w-6 place-items-center rounded-full bg-orange-600 px-1.5 text-xs font-bold leading-6 text-white">{c.so_chua_doc}</span>}
                      </span>
                    </span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </aside>

        {/* Khung chat */}
        <section className={cn("flex min-h-0 flex-col", dangMo === null && "hidden md:flex")}>
          {hienTai ? (
            <KhungChat key={hienTai.id} c={hienTai} vaiTro={vaiTro} onBack={() => { setDangMo(null); router.replace(base, { scroll: false }); }} onRead={ds.reload} />
          ) : (
            <div className="grid flex-1 place-items-center p-6"><EmptyState title="Chọn một cuộc trò chuyện" description="Tin nhắn được cập nhật tự động vài giây một lần." /></div>
          )}
        </section>
      </div>
    </div>
  );
}

function KhungChat({ c, vaiTro, onBack, onRead }: { c: Conversation; vaiTro: VaiTro; onBack: () => void; onRead: () => void }) {
  const [tin, setTin] = useState<ChatMessage[] | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const [noiDung, setNoiDung] = useState("");
  const [dangGui, setDangGui] = useState(false);
  const cuoi = useRef<HTMLDivElement>(null);
  const tinRef = useRef<ChatMessage[] | null>(null);

  const daDoc = useCallback(() => {
    void apiFetch(`conversations/${c.id}/read`, { method: "PATCH" }).then(onRead).catch(() => undefined);
  }, [c.id, onRead]);

  const tai = useCallback(async () => {
    const sau = tinRef.current?.[tinRef.current.length - 1]?.id;
    try {
      const r = await apiFetch<{ data: ChatMessage[] }>(`conversations/${c.id}/messages`, { query: sau ? { after_id: sau } : undefined });
      if (sau && r.data.length === 0) return;
      let moi = sau ? [...(tinRef.current ?? []), ...r.data] : r.data;
      // Đối phương vừa gửi tin → họ đang mở hội thoại: tải lại 50 tin gần nhất để cập nhật "Đã xem".
      if (sau && r.data.some((m) => !m.la_cua_toi)) {
        moi = (await apiFetch<{ data: ChatMessage[] }>(`conversations/${c.id}/messages`)).data;
      }
      tinRef.current = moi;
      setTin(moi);
      setLoi(null);
      if (r.data.some((m) => !m.la_cua_toi)) daDoc();
    } catch (e) {
      if (!tinRef.current) setLoi(e instanceof ApiError ? e.message : "Không tải được tin nhắn.");
    }
  }, [c.id, daDoc]);

  useEffect(() => {
    void tai();
  }, [tai]);
  usePolling(tai, 5_000);
  useEffect(() => {
    cuoi.current?.scrollIntoView({ block: "end" });
  }, [tin?.length]);

  const guiChu = async () => {
    const nd = noiDung.trim();
    if (!nd || dangGui) return;
    setDangGui(true);
    try {
      await apiFetch(`conversations/${c.id}/messages`, { body: { noi_dung: nd } });
      setNoiDung("");
      await tai();
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không gửi được tin nhắn.");
    } finally {
      setDangGui(false);
    }
  };

  const guiAnh = async (f: File | undefined) => {
    if (!f) return;
    setDangGui(true);
    try {
      const fd = new FormData();
      fd.append("anh", await compressImage(f));
      await apiUpload(`conversations/${c.id}/messages`, fd);
      await tai();
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được ảnh.");
    } finally {
      setDangGui(false);
    }
  };

  const phim = (e: KeyboardEvent<HTMLTextAreaElement>) => {
    if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing) {
      e.preventDefault();
      void guiChu();
    }
  };

  return (
    <>
      <header className="flex items-center gap-3 border-b border-slate-200 p-3">
        <button type="button" onClick={onBack} aria-label="Quay lại danh sách" className="grid size-12 place-items-center rounded-xl hover:bg-slate-100 md:hidden"><ArrowLeft className="size-6" /></button>
        <Avatar name={c.doi_phuong.ten} src={c.doi_phuong.anh_dai_dien_url} size={44} />
        <div className="min-w-0 flex-1">
          <p className="truncate text-lg font-bold text-slate-900">{c.doi_phuong.ten}</p>
          <p className="text-sm text-slate-600">
            {c.doi_phuong.dang_truc_tuyen ? <span className="font-semibold text-green-700">● Đang trực tuyến</span> : "Ngoại tuyến"}
            {c.don_dat_lich_id && (
              <> · <Link href={vaiTro === "PHU_HUYNH" ? `/parent/bookings?id=${c.don_dat_lich_id}` : `/caregiver/bookings/${c.don_dat_lich_id}`} className="font-semibold text-teal-700 hover:underline">Xem đơn #{c.don_dat_lich_id}</Link></>
            )}
          </p>
        </div>
      </header>

      <div className="flex-1 overflow-y-auto bg-slate-50 p-4" aria-live="polite">
        {loi && !tin ? <ErrorState message={loi} retry={<Button onClick={() => void tai()}>Thử lại</Button>} />
          : !tin ? <LoadingState />
          : tin.length === 0 ? <p className="py-10 text-center text-slate-500">Hãy gửi lời chào đầu tiên 👋</p>
          : (
            <ul className="flex flex-col gap-2">
              {tin.map((m, i) => {
                const ngay = formatDate(m.created_at);
                const tachNgay = i === 0 || ngay !== formatDate(tin[i - 1].created_at);
                return (
                  <li key={m.id} className="flex flex-col">
                    {tachNgay && <span className="my-2 self-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">{ngay}</span>}
                    <div className={cn("max-w-[80%] rounded-2xl px-4 py-2.5 text-base", m.la_cua_toi ? "self-end rounded-br-md bg-teal-600 text-white" : "self-start rounded-bl-md border border-slate-200 bg-white text-slate-800")}>
                      {m.anh_url ? (
                        <a href={m.anh_url} target="_blank" rel="noopener noreferrer" className="block">
                          {/* eslint-disable-next-line @next/next/no-img-element -- URL ký có hạn */}
                          <img src={m.anh_url} alt="Ảnh trong tin nhắn" className="max-h-60 rounded-xl" />
                        </a>
                      ) : (
                        <p className="whitespace-pre-line break-words">{m.noi_dung}</p>
                      )}
                      <p className={cn("mt-1 text-right text-xs", m.la_cua_toi ? "text-teal-100" : "text-slate-400")}>
                        {formatTime(m.created_at)}{m.la_cua_toi && m.da_doc_luc ? " · Đã xem" : ""}
                      </p>
                    </div>
                  </li>
                );
              })}
            </ul>
          )}
        <div ref={cuoi} />
      </div>

      <footer className="border-t border-slate-200 p-3">
        {loi && tin && <p role="alert" className="mb-2 text-sm font-medium text-rose-600">{loi}</p>}
        <div className="flex items-end gap-2">
          <label className={cn("grid size-12 shrink-0 cursor-pointer place-items-center rounded-xl text-slate-600 hover:bg-slate-100", dangGui && "pointer-events-none opacity-50")} aria-label="Gửi ảnh" title="Gửi ảnh">
            <ImagePlus className="size-6" />
            <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { void guiAnh(e.target.files?.[0]); e.target.value = ""; }} />
          </label>
          <textarea
            value={noiDung}
            onChange={(e) => setNoiDung(e.target.value)}
            onKeyDown={phim}
            rows={1}
            maxLength={2000}
            aria-label="Nội dung tin nhắn"
            placeholder={vaiTro === "PHU_HUYNH" ? "Nhập tin nhắn dặn dò bảo mẫu..." : "Nhập tin nhắn cho phụ huynh..."}
            className="max-h-32 min-h-12 flex-1 resize-none rounded-xl border-2 border-slate-200 px-4 py-2.5 focus:border-teal-600 focus:outline-none"
          />
          <Button icon={<Send className="size-5" />} loading={dangGui} disabled={!noiDung.trim()} onClick={() => void guiChu()}>Gửi</Button>
        </div>
        <p className="mt-1 text-xs text-slate-500">Enter để gửi · Shift+Enter để xuống dòng</p>
      </footer>
    </>
  );
}
