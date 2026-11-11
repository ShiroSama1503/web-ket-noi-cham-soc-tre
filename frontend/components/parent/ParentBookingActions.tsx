"use client";

import { Ban, CalendarPlus, CircleCheck, MessageCircle, NotebookText, Star, TriangleAlert, UserRoundSearch, UserRoundX, X, Camera } from "lucide-react";
import { useEffect, useState, type ReactNode } from "react";
import { RefundDestinationPicker } from "@/components/payment/RefundDestinationPicker";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { CancelPolicyTable, type BacHuy } from "@/components/ui/CancelPolicyTable";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Textarea } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch, apiUpload } from "@/lib/api";
import { addDays, formatDateTime, formatMoney, formatTime } from "@/lib/format";
import type { Booking, CancelPreview, Dispute } from "@/lib/types";

const LOAI_SU_CO = [
  { v: "DEN_TRE", nhan: "Đến trễ" },
  { v: "CHAT_LUONG", nhan: "Chất lượng chăm sóc" },
  { v: "AN_TOAN", nhan: "An toàn của bé" },
  { v: "KHAC", nhan: "Khác" },
];

/** Hành động của phụ huynh trên 1 đơn (05 §6.4), theo `can[]`. */
export function ParentBookingActions({ b, coNganHang, onDone }: { b: Booking; coNganHang: boolean; onDone: (m: string) => void }) {
  const can = b.can ?? [];
  const [mo, setMo] = useState<null | "cancel" | "confirm" | "dispute" | "no-show">(null);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const [xem, setXem] = useState<CancelPreview | null>(null);
  const [noiNhan, setNoiNhan] = useState<"VI" | "NGAN_HANG">("VI");

  const moHuy = async () => {
    setLoi(undefined); setXem(null); setMo("cancel");
    try {
      const r = (await apiFetch<{ data: CancelPreview }>(`bookings/${b.id}/cancel-preview`)).data;
      setXem(r);
      setNoiNhan(r.noi_nhan_hoan_tien ?? "VI");
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không tải được thông tin hủy.");
    }
  };

  const goi = async (fn: () => Promise<{ message?: string }>, macDinh: string) => {
    setDangGui(true); setLoi(undefined);
    try {
      const r = await fn();
      setMo(null);
      onDone(r.message ?? macDinh);
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
    } finally {
      setDangGui(false);
    }
  };

  // "Đặt lại": cùng người giữ trẻ, cùng thứ & giờ ở tuần kế tiếp sau ca cũ.
  const ngayCu = b.thoi_gian_bat_dau.slice(0, 10);
  const datLai = `/parent/booking?caregiverId=${b.nguoi_giu_tre.id}&date=${addDays(ngayCu, 7)}&from=${formatTime(b.thoi_gian_bat_dau)}&to=${formatTime(b.thoi_gian_ket_thuc)}`;

  const nut: ReactNode[] = [];
  if (can.includes("confirm-completion")) nut.push(<Button key="ok" icon={<CircleCheck className="size-5" />} onClick={() => { setLoi(undefined); setMo("confirm"); }}>Xác nhận đã hoàn tất ca</Button>);
  if (can.includes("dispute")) nut.push(<Button key="dp" variant="dangerSoft" icon={<TriangleAlert className="size-5" />} onClick={() => { setLoi(undefined); setMo("dispute"); }}>{b.trang_thai === "IN_PROGRESS" ? "Báo sự cố an toàn" : "Báo cáo sự cố"}</Button>);
  if (can.includes("review")) nut.push(<LinkButton key="rv" href="/parent/reviews" variant="accent" icon={<Star className="size-5" />}>Đánh giá</LinkButton>);
  if (b.trang_thai === "COMPLETED") nut.push(<LinkButton key="dl" href={datLai} variant="secondary" icon={<CalendarPlus className="size-5" />}>Đặt lại</LinkButton>);
  nut.push(<LinkButton key="xem" href={`/parent/caregiver/${b.nguoi_giu_tre.id}`} variant="ghost" icon={<UserRoundSearch className="size-5" />}>Xem người giữ trẻ</LinkButton>);
  if (!["PENDING", "REJECTED"].includes(b.trang_thai) && !(b.trang_thai === "CANCELLED" && !b.so_tien_da_tra)) {
    nut.push(<LinkButton key="nk" href={`/parent/daily-log?booking_id=${b.id}`} variant="ghost" icon={<NotebookText className="size-5" />}>Nhật ký ca làm</LinkButton>);
    nut.push(<LinkButton key="tn" href={`/parent/chat?booking=${b.id}`} variant="ghost" icon={<MessageCircle className="size-5" />}>Nhắn tin</LinkButton>);
  }
  if (can.includes("report-no-show")) nut.push(<Button key="ns" variant="dangerSoft" icon={<UserRoundX className="size-5" />} onClick={() => { setLoi(undefined); setMo("no-show"); }}>Người giữ trẻ không đến</Button>);
  if (can.includes("cancel")) nut.push(<Button key="c" variant="dangerSoft" icon={<Ban className="size-5" />} onClick={moHuy}>Hủy đơn</Button>);

  return (
    <>
      <div className="flex flex-wrap gap-2">{nut}</div>

      <ConfirmDialog
        open={mo === "cancel"}
        title={`Hủy đơn #${b.id}?`}
        description={xem ? <p>{xem.giai_thich}</p> : loi ? undefined : <LoadingState text="Đang tính phí hủy..." className="py-4" />}
        reason={{ label: "Lý do hủy (không bắt buộc)" }}
        loading={dangGui}
        error={loi}
        onCancel={() => !dangGui && setMo(null)}
        onConfirm={(r) => goi(() => apiFetch(`bookings/${b.id}/cancel`, { method: "PATCH", body: { reason: r || null, noi_nhan_hoan_tien: xem && xem.so_tien_hoan > 0 ? noiNhan : undefined } }), "Đã hủy đơn.")}
      >
        {xem && (
          <>
            <CancelPolicyTable hienTai={(xem.bac ?? undefined) as BacHuy | undefined} />
            {xem.so_tien_hoan > 0 && (
              <div>
                <p className="mb-2 font-semibold text-slate-800">Nhận {formatMoney(xem.so_tien_hoan)} tiền hoàn về:</p>
                <RefundDestinationPicker value={noiNhan} onChange={setNoiNhan} coNganHang={coNganHang} />
              </div>
            )}
          </>
        )}
      </ConfirmDialog>

      <ConfirmDialog
        open={mo === "confirm"}
        title="Xác nhận ca đã hoàn tất?"
        description="CareNest sẽ chuyển tiền cho người giữ trẻ. Nếu có vấn đề, hãy chọn “Báo cáo sự cố” thay vì xác nhận."
        cancelText="Chưa xác nhận"
        confirmText="Xác nhận hoàn tất"
        confirmVariant="primary"
        loading={dangGui}
        error={loi}
        onCancel={() => setMo(null)}
        onConfirm={() => goi(() => apiFetch(`bookings/${b.id}/confirm-completion`, { method: "PATCH" }), "Đã xác nhận hoàn tất ca.")}
      />

      {mo === "dispute" && <SuCoModal b={b} chiAnToan={b.trang_thai === "IN_PROGRESS"} onClose={() => setMo(null)} onDone={(m) => { setMo(null); onDone(m); }} />}
      {mo === "no-show" && <NoShowModal id={b.id} onClose={() => setMo(null)} onDone={(m) => { setMo(null); onDone(m); }} />}
    </>
  );
}

function ChonAnh({ files, setFiles }: { files: File[]; setFiles: (f: File[]) => void }) {
  return (
    <div className="flex flex-wrap gap-2">
      {files.map((f, i) => (
        <span key={`${f.name}-${i}`} className="inline-flex h-11 items-center gap-1 rounded-xl bg-slate-100 pl-3 text-sm">
          <span className="max-w-40 truncate">{f.name}</span>
          <button type="button" aria-label={`Bỏ ${f.name}`} onClick={() => setFiles(files.filter((_, j) => j !== i))} className="grid size-11 place-items-center rounded-xl hover:bg-slate-200"><X className="size-4" /></button>
        </span>
      ))}
      {files.length < 4 && (
        <label className="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed border-slate-300 px-3 font-semibold text-slate-700 hover:border-teal-500">
          <Camera aria-hidden className="size-5" /> Thêm ảnh ({files.length}/4)
          <input type="file" accept="image/jpeg,image/png,image/webp" multiple className="sr-only" onChange={(e) => { setFiles([...files, ...Array.from(e.target.files ?? [])].slice(0, 4)); e.target.value = ""; }} />
        </label>
      )}
    </div>
  );
}

function SuCoModal({ b, chiAnToan, onClose, onDone }: { b: Booking; chiAnToan: boolean; onClose: () => void; onDone: (m: string) => void }) {
  const [loai, setLoai] = useState(chiAnToan ? "AN_TOAN" : "CHAT_LUONG");
  const [moTa, setMoTa] = useState("");
  const [anh, setAnh] = useState<File[]>([]);
  const [loi, setLoi] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const gui = async () => {
    if (moTa.trim().length < 20) return setLoi("Mô tả cần ít nhất 20 ký tự.");
    const fd = new FormData();
    fd.append("loai", loai);
    fd.append("mo_ta", moTa.trim());
    anh.forEach((f) => fd.append("anh[]", f));
    setDangGui(true); setLoi(null);
    try {
      const r = await apiUpload<{ message: string }>(`bookings/${b.id}/disputes`, fd);
      onDone(r.message);
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được báo cáo.");
      setDangGui(false);
    }
  };
  return (
    <Modal open title="Báo cáo sự cố" onClose={onClose} busy={dangGui}
      footer={<><Button variant="secondary" onClick={onClose} disabled={dangGui}>Hủy</Button><Button variant="danger" loading={dangGui} loadingText="Đang gửi..." onClick={gui}>Gửi báo cáo</Button></>}>
      <div className="flex flex-col gap-4">
        <Banner tone="info">Tiền sẽ được giữ lại cho đến khi CareNest xử lý xong (tối đa 72 giờ).</Banner>
        {loi && <Banner tone="error">{loi}</Banner>}
        <fieldset className="grid gap-2 sm:grid-cols-2">
          <legend className="mb-2 font-semibold text-slate-800">Loại sự cố</legend>
          {LOAI_SU_CO.filter((l) => !chiAnToan || l.v === "AN_TOAN").map((l) => (
            <label key={l.v} className="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 px-3 has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50">
              <input type="radio" name="loai-su-co" className="size-5 accent-rose-600" checked={loai === l.v} onChange={() => setLoai(l.v)} />{l.nhan}
            </label>
          ))}
        </fieldset>
        <Textarea label="Mô tả" required rows={4} maxLength={2000} value={moTa} onChange={(e) => setMoTa(e.target.value)} hint={`${moTa.trim().length}/20 ký tự tối thiểu`} />
        <div><p className="mb-2 font-semibold text-slate-800">Ảnh minh chứng <span className="font-normal text-slate-500">(không bắt buộc)</span></p><ChonAnh files={anh} setFiles={setAnh} /></div>
      </div>
    </Modal>
  );
}

function NoShowModal({ id, onClose, onDone }: { id: number; onClose: () => void; onDone: (m: string) => void }) {
  const [moTa, setMoTa] = useState("");
  const [loi, setLoi] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const gui = async () => {
    if (moTa.trim().length < 20) return setLoi("Mô tả cần ít nhất 20 ký tự.");
    const fd = new FormData();
    fd.append("mo_ta", moTa.trim());
    setDangGui(true); setLoi(null);
    try {
      const r = await apiUpload<{ message: string }>(`bookings/${id}/report-no-show`, fd);
      onDone(r.message);
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được báo cáo.");
      setDangGui(false);
    }
  };
  return (
    <Modal open title="Người giữ trẻ không đến" onClose={onClose} busy={dangGui}
      footer={<><Button variant="secondary" onClick={onClose} disabled={dangGui}>Hủy</Button><Button variant="danger" loading={dangGui} loadingText="Đang gửi..." onClick={gui}>Gửi báo cáo</Button></>}>
      <div className="flex flex-col gap-4">
        <p>Bạn sẽ được <strong>hoàn 100%</strong> số tiền đã thanh toán và CareNest mở khiếu nại để xem xét.</p>
        {loi && <Banner tone="error">{loi}</Banner>}
        <Textarea label="Mô tả" required rows={4} maxLength={2000} placeholder="Đã quá giờ bắt đầu 40 phút, tôi gọi nhưng không liên lạc được…" value={moTa} onChange={(e) => setMoTa(e.target.value)} hint={`${moTa.trim().length}/20 ký tự tối thiểu`} />
      </div>
    </Modal>
  );
}

/** Thẻ "Đang xử lý khiếu nại #id" (05 §6.4). */
export function DisputeInfo({ id }: { id: number }) {
  const [kn, setKn] = useState<Dispute | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  useEffect(() => {
    apiFetch<{ data: Dispute }>(`disputes/${id}`).then((r) => setKn(r.data)).catch((e) => setLoi(e instanceof ApiError ? e.message : "Không tải được khiếu nại."));
  }, [id]);
  if (loi) return <p className="text-sm text-rose-700">{loi}</p>;
  if (!kn) return <LoadingState text="Đang tải khiếu nại..." className="py-3" />;
  return (
    <div className={cn("rounded-2xl p-4", kn.ket_qua ? "bg-slate-50" : "bg-amber-50 text-amber-950")}>
      <p className="font-bold">Khiếu nại #{kn.id} · {kn.nhan_loai}</p>
      <p className="mt-1 whitespace-pre-line text-sm">{kn.mo_ta}</p>
      <p className="mt-2 text-sm"><strong>Phản hồi của người giữ trẻ: </strong>{kn.phan_hoi_ben_kia ?? (kn.han_phan_hoi ? `chưa có (hạn ${formatDateTime(kn.han_phan_hoi)})` : "chưa có")}</p>
      {kn.ket_qua ? (
        <p className="mt-2 text-sm"><strong>Quyết định: </strong>{kn.ket_qua}{kn.so_tien_hoan ? ` — hoàn ${formatMoney(kn.so_tien_hoan)}` : ""}{kn.ly_do_quyet_dinh ? `. ${kn.ly_do_quyet_dinh}` : ""}</p>
      ) : (
        <p className="mt-2 text-sm font-semibold">CareNest đang xem xét. Tiền vẫn được giữ an toàn.</p>
      )}
    </div>
  );
}
