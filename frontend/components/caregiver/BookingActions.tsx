"use client";

import { Ban, Camera, Check, CircleStop, Lock, MessageCircle, NotebookPen, Play, Scale, UserRoundX, X } from "lucide-react";
import Link from "next/link";
import { useEffect, useState, type ReactNode } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Textarea } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { LoadingState } from "@/components/ui/States";
import { ApiError, apiFetch, apiUpload } from "@/lib/api";
import { formatDateTime, formatMoney } from "@/lib/format";
import { LY_DO_TU_CHOI } from "@/lib/labels";
import type { Booking, CancelPreview, Dispute } from "@/lib/types";

type Mo = null | "accept" | "reject" | "start" | "finish" | "cancel" | "no-show" | "dispute";

/**
 * Hành động của người giữ trẻ trên 1 đơn (05 §7.4) — dựa vào `can[]` từ API (backend vẫn kiểm tra lại).
 * `trungGio` = số yêu cầu chờ khác trùng khung giờ (để cảnh báo khi chấp nhận).
 */
export function BookingActions({ b, trungGio = 0, onDone, compact }: { b: Booking; trungGio?: number; onDone: (msg: string) => void; compact?: boolean }) {
  const can = b.can ?? [];
  const [mo, setMo] = useState<Mo>(null);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const [lyDo, setLyDo] = useState(LY_DO_TU_CHOI[0]);
  const [lyDoKhac, setLyDoKhac] = useState("");
  const [tomTat, setTomTat] = useState("");
  const [xemHuy, setXemHuy] = useState<CancelPreview | null>(null);

  const moHop = (m: Mo) => { setLoi(undefined); setMo(m); };
  const dong = () => { if (!dangGui) setMo(null); };

  const goi = async (fn: () => Promise<{ message?: string }>, macDinh: string) => {
    setDangGui(true);
    setLoi(undefined);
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

  const moHuy = async () => {
    moHop("cancel");
    setXemHuy(null);
    try {
      setXemHuy((await apiFetch<{ data: CancelPreview }>(`bookings/${b.id}/cancel-preview`)).data);
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không tải được thông tin hủy.");
    }
  };

  const chuaTraDu = b.trang_thai === "CONFIRMED" && b.trang_thai_tam_giu !== "DA_THANH_TOAN_DU";
  const nut: ReactNode[] = [];
  if (can.includes("accept")) nut.push(<Button key="a" icon={<Check className="size-5" />} onClick={() => moHop("accept")}>Chấp nhận ca làm</Button>);
  if (can.includes("reject")) nut.push(<Button key="r" variant="dangerSoft" icon={<X className="size-5" />} onClick={() => moHop("reject")}>Từ chối</Button>);
  if (can.includes("start")) nut.push(<Button key="s" icon={<Play className="size-5" />} onClick={() => moHop("start")}>Bắt đầu ca</Button>);
  if (b.trang_thai === "CONFIRMED" && !can.includes("start"))
    nut.push(<Button key="sl" disabled icon={<Lock className="size-5" />}>Bắt đầu ca</Button>);
  if (b.trang_thai === "IN_PROGRESS") nut.push(<LinkButton key="n" href={`/caregiver/daily-log?booking=${b.id}`} icon={<NotebookPen className="size-5" />}>Ghi nhật ký</LinkButton>);
  if (can.includes("finish")) nut.push(<Button key="f" variant="accent" icon={<CircleStop className="size-5" />} onClick={() => moHop("finish")}>Kết thúc ca</Button>);
  if (b.trang_thai === "DISPUTED" && b.khieu_nai_id) nut.push(<Button key="d" variant="secondary" icon={<Scale className="size-5" />} onClick={() => moHop("dispute")}>Phản hồi khiếu nại</Button>);
  if (["ACCEPTED", "CONFIRMED", "IN_PROGRESS", "WAITING_PARENT_CONFIRMATION", "DISPUTED"].includes(b.trang_thai) && !compact)
    nut.push(<LinkButton key="h" href={`/caregiver/bookings/${b.id}`} variant="secondary">Xem hồ sơ gia đình & bé</LinkButton>);
  if (b.trang_thai !== "PENDING" && b.trang_thai !== "REJECTED")
    nut.push(<LinkButton key="m" href={`/caregiver/chat?booking=${b.id}`} variant="ghost" icon={<MessageCircle className="size-5" />}>Nhắn tin</LinkButton>);
  if (can.includes("report-no-show")) nut.push(<Button key="ns" variant="dangerSoft" icon={<UserRoundX className="size-5" />} onClick={() => moHop("no-show")}>Phụ huynh không có mặt</Button>);
  if (can.includes("caregiver-cancel")) nut.push(<Button key="c" variant="dangerSoft" icon={<Ban className="size-5" />} onClick={moHuy}>Hủy ca này</Button>);

  return (
    <>
      {chuaTraDu && <p className="rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900">Phụ huynh chưa hoàn tất thanh toán. Vui lòng chưa bắt đầu ca.</p>}
      {b.trang_thai === "CONFIRMED" && !chuaTraDu && !can.includes("start") && <p className="text-sm text-slate-600">“Bắt đầu ca” mở trong khung giờ của ca.</p>}
      {nut.length > 0 && <div className="flex flex-wrap gap-2">{nut}</div>}

      <ConfirmDialog
        open={mo === "accept"}
        title="Chấp nhận ca làm này?"
        description={
          <>
            <p>Phụ huynh sẽ được thông báo và thanh toán để giữ chỗ.</p>
            {trungGio > 0 && <p className="mt-2 font-semibold text-orange-700">{trungGio} yêu cầu khác cùng khung giờ sẽ được từ chối tự động.</p>}
          </>
        }
        cancelText="Để sau"
        confirmText="Chấp nhận"
        confirmVariant="primary"
        loading={dangGui}
        error={loi}
        onCancel={dong}
        onConfirm={() => goi(() => apiFetch(`bookings/${b.id}/status`, { method: "PATCH", body: { status: "ACCEPTED" } }), "Đã chấp nhận yêu cầu.")}
      />

      <ConfirmDialog
        open={mo === "reject"}
        title="Từ chối yêu cầu"
        cancelText="Quay lại"
        confirmText="Từ chối yêu cầu"
        loading={dangGui}
        error={loi}
        onCancel={dong}
        onConfirm={() => goi(() => apiFetch(`bookings/${b.id}/status`, { method: "PATCH", body: { status: "REJECTED", reason: lyDo === "Lý do cá nhân khác" && lyDoKhac.trim() ? lyDoKhac.trim() : lyDo } }), "Đã từ chối yêu cầu.")}
      >
        <fieldset className="flex flex-col gap-2">
          <legend className="mb-1 font-semibold text-slate-800">Lý do từ chối</legend>
          {LY_DO_TU_CHOI.map((l) => (
            <label key={l} className="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 px-3 has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50">
              <input type="radio" name={`ly-do-${b.id}`} className="size-5 accent-rose-600" checked={lyDo === l} onChange={() => setLyDo(l)} />
              {l}
            </label>
          ))}
          {lyDo === "Lý do cá nhân khác" && <Textarea label="Ghi rõ (không bắt buộc)" rows={2} maxLength={500} value={lyDoKhac} onChange={(e) => setLyDoKhac(e.target.value)} />}
        </fieldset>
      </ConfirmDialog>

      <ConfirmDialog
        open={mo === "start"}
        title="Bắt đầu ca làm?"
        description="Phụ huynh sẽ nhận thông báo ca đã bắt đầu. Hãy ghi nhật ký trong suốt ca."
        cancelText="Chưa bắt đầu"
        confirmText="Bắt đầu ca"
        confirmVariant="primary"
        loading={dangGui}
        error={loi}
        onCancel={dong}
        onConfirm={() => goi(() => apiFetch(`bookings/${b.id}/start`, { method: "PATCH" }), "Đã bắt đầu ca.")}
      />

      <ConfirmDialog
        open={mo === "finish"}
        title="Kết thúc ca làm?"
        description="Phụ huynh có 24 giờ để xác nhận. Tiền sẽ vào ví của bạn ngay khi phụ huynh xác nhận hoặc hết 24 giờ."
        cancelText="Chưa kết thúc"
        confirmText="Kết thúc ca"
        confirmVariant="accent"
        loading={dangGui}
        error={loi}
        onCancel={dong}
        onConfirm={() => goi(() => apiFetch(`bookings/${b.id}/finish`, { method: "PATCH", body: { tom_tat: tomTat.trim() || null } }), "Đã kết thúc ca.")}
      >
        <Textarea label="Tóm tắt ca (không bắt buộc)" rows={3} maxLength={2000} placeholder="Bé ăn ngoan, ngủ trưa 1 tiếng…" value={tomTat} onChange={(e) => setTomTat(e.target.value)} />
      </ConfirmDialog>

      <ConfirmDialog
        open={mo === "cancel"}
        title="Hủy ca này?"
        description={
          xemHuy ? (
            <>
              <p>{xemHuy.giai_thich}</p>
              {xemHuy.canh_bao_vi_pham && <p className="mt-2 rounded-xl bg-rose-50 p-3 font-semibold text-rose-700">Còn dưới 24 giờ đến giờ bắt đầu — hủy sát giờ sẽ được ghi nhận vào hồ sơ.</p>}
            </>
          ) : loi ? undefined : <LoadingState text="Đang kiểm tra..." className="py-4" />
        }
        cancelText="Giữ lại lịch này"
        confirmText="Đồng ý hủy"
        reason={{ label: "Lý do hủy (bắt buộc)", required: true, placeholder: "Phụ huynh sẽ thấy lý do này" }}
        loading={dangGui}
        error={loi}
        onCancel={dong}
        onConfirm={(r) => goi(() => apiFetch(`bookings/${b.id}/caregiver-cancel`, { method: "PATCH", body: { reason: r } }), "Đã hủy ca.")}
      />

      {mo === "no-show" && <NoShowModal bookingId={b.id} onClose={dong} onDone={(m) => { setMo(null); onDone(m); }} />}
      {mo === "dispute" && b.khieu_nai_id && <DisputeModal id={b.khieu_nai_id} onClose={dong} onDone={(m) => { setMo(null); onDone(m); }} />}
    </>
  );
}

function ChonAnh({ files, setFiles, max, batBuoc }: { files: File[]; setFiles: (f: File[]) => void; max: number; batBuoc?: boolean }) {
  return (
    <div>
      <p className="mb-2 font-semibold text-slate-800">Ảnh {batBuoc ? <span className="text-rose-600">*</span> : <span className="font-normal text-slate-500">(không bắt buộc)</span>} <span className="font-normal text-slate-500">— tối đa {max}</span></p>
      <div className="flex flex-wrap gap-2">
        {files.map((f, i) => (
          <span key={`${f.name}-${i}`} className="inline-flex h-11 items-center gap-1 rounded-xl bg-slate-100 pl-3 text-sm">
            <span className="max-w-40 truncate">{f.name}</span>
            <button type="button" aria-label={`Bỏ ${f.name}`} onClick={() => setFiles(files.filter((_, j) => j !== i))} className="grid size-11 place-items-center rounded-xl hover:bg-slate-200"><X className="size-4" /></button>
          </span>
        ))}
        {files.length < max && (
          <label className="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed border-slate-300 px-3 font-semibold text-slate-700 hover:border-teal-500">
            <Camera aria-hidden className="size-5" /> Chụp / chọn ảnh
            <input type="file" accept="image/*" capture="environment" multiple className="sr-only" onChange={(e) => { setFiles([...files, ...Array.from(e.target.files ?? [])].slice(0, max)); e.target.value = ""; }} />
          </label>
        )}
      </div>
    </div>
  );
}

function NoShowModal({ bookingId, onClose, onDone }: { bookingId: number; onClose: () => void; onDone: (m: string) => void }) {
  const [moTa, setMoTa] = useState("");
  const [anh, setAnh] = useState<File[]>([]);
  const [loi, setLoi] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);

  const gui = async () => {
    setLoi(null);
    if (anh.length === 0) return setLoi("Vui lòng chụp ít nhất 1 ảnh check-in tại địa chỉ.");
    if (moTa.trim().length < 20) return setLoi("Mô tả cần ít nhất 20 ký tự.");
    const fd = new FormData();
    fd.append("mo_ta", moTa.trim());
    anh.forEach((f) => fd.append("anh[]", f));
    setDangGui(true);
    try {
      const r = await apiUpload<{ message: string }>(`bookings/${bookingId}/report-no-show`, fd);
      onDone(r.message);
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được báo cáo.");
      setDangGui(false);
    }
  };

  return (
    <Modal open title="Phụ huynh không có mặt" onClose={onClose} busy={dangGui}
      footer={<><Button variant="secondary" onClick={onClose} disabled={dangGui}>Hủy</Button><Button variant="danger" loading={dangGui} loadingText="Đang gửi..." onClick={gui}>Gửi báo cáo</Button></>}>
      <div className="flex flex-col gap-4">
        <p className="text-slate-700">Chụp ảnh check-in tại địa chỉ và mô tả tình huống. Bạn sẽ nhận phí bồi thường theo chính sách hủy (bậc D); CareNest có thể xem xét lại nếu phụ huynh khiếu nại.</p>
        {loi && <Banner tone="error">{loi}</Banner>}
        <ChonAnh files={anh} setFiles={setAnh} max={4} batBuoc />
        <Textarea label="Mô tả" required rows={3} maxLength={2000} placeholder="Tôi đến lúc 08:00, gọi điện 3 lần nhưng không ai mở cửa…" value={moTa} onChange={(e) => setMoTa(e.target.value)} hint={`${moTa.trim().length}/20 ký tự tối thiểu`} />
      </div>
    </Modal>
  );
}

function DisputeModal({ id, onClose, onDone }: { id: number; onClose: () => void; onDone: (m: string) => void }) {
  const [kn, setKn] = useState<Dispute | null>(null);
  const [loiTai, setLoiTai] = useState<string | null>(null);
  const [hetHan, setHetHan] = useState(false);
  const [noiDung, setNoiDung] = useState("");
  const [anh, setAnh] = useState<File[]>([]);
  const [loi, setLoi] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);

  useEffect(() => {
    apiFetch<{ data: Dispute }>(`disputes/${id}`)
      .then((r) => {
        setKn(r.data);
        setHetHan(Boolean(r.data.han_phan_hoi && new Date(r.data.han_phan_hoi).getTime() < Date.now()));
      })
      .catch((e) => setLoiTai(e instanceof ApiError ? e.message : "Không tải được khiếu nại."));
  }, [id]);

  const duocPhanHoi = kn && !kn.la_nguoi_tao && !kn.phan_hoi_ben_kia && kn.trang_thai !== "DA_GIAI_QUYET" && !hetHan;
  const conAnh = kn ? Math.max(0, 4 - kn.minh_chung.length) : 0;

  const gui = async () => {
    setLoi(null);
    if (!noiDung.trim()) return setLoi("Vui lòng nhập nội dung phản hồi.");
    const fd = new FormData();
    fd.append("noi_dung", noiDung.trim());
    anh.forEach((f) => fd.append("anh[]", f));
    setDangGui(true);
    try {
      const r = await apiUpload<{ message: string }>(`disputes/${id}/response`, fd);
      onDone(r.message);
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được phản hồi.");
      setDangGui(false);
    }
  };

  return (
    <Modal open title="Khiếu nại của ca làm" onClose={onClose} busy={dangGui}
      footer={duocPhanHoi ? <><Button variant="secondary" onClick={onClose} disabled={dangGui}>Đóng</Button><Button loading={dangGui} loadingText="Đang gửi..." onClick={gui}>Gửi phản hồi</Button></> : <Button variant="secondary" onClick={onClose}>Đóng</Button>}>
      {loiTai ? <Banner tone="error">{loiTai}</Banner> : !kn ? <LoadingState /> : (
        <div className="flex flex-col gap-4">
          <div className="rounded-2xl bg-amber-50 p-4 text-amber-900">
            <p className="font-bold">{kn.nhan_loai}</p>
            <p className="mt-1 whitespace-pre-line">{kn.mo_ta}</p>
            <p className="mt-2 text-sm">Gửi lúc {formatDateTime(kn.created_at)}</p>
          </div>
          {kn.minh_chung.length > 0 && (
            <div className="flex flex-wrap gap-2">
              {kn.minh_chung.map((m, i) => (
                <Link key={i} href={m.url} target="_blank" className="block size-24 overflow-hidden rounded-xl border border-slate-200">
                  {/* eslint-disable-next-line @next/next/no-img-element -- URL ký có hạn từ Laravel */}
                  <img src={m.url} alt={`Minh chứng ${i + 1}`} className="size-full object-cover" />
                </Link>
              ))}
            </div>
          )}
          {kn.phan_hoi_ben_kia && <div className="rounded-2xl bg-slate-50 p-4"><p className="font-semibold text-slate-900">Phản hồi của bạn</p><p className="mt-1 whitespace-pre-line">{kn.phan_hoi_ben_kia}</p></div>}
          {kn.ket_qua && <Banner tone="info">Kết quả: {kn.ket_qua}{kn.so_tien_hoan ? ` — hoàn phụ huynh ${formatMoney(kn.so_tien_hoan)}` : ""}{kn.ly_do_quyet_dinh ? `. ${kn.ly_do_quyet_dinh}` : ""}</Banner>}
          {duocPhanHoi && (
            <>
              {kn.han_phan_hoi && <p className="font-semibold text-orange-700">Hạn phản hồi: {formatDateTime(kn.han_phan_hoi)}</p>}
              {loi && <Banner tone="error">{loi}</Banner>}
              <Textarea label="Nội dung phản hồi" required rows={4} maxLength={2000} value={noiDung} onChange={(e) => setNoiDung(e.target.value)} hint="Chỉ phản hồi được 1 lần. CareNest sẽ xem xét cả 2 phía." />
              {conAnh > 0 && <ChonAnh files={anh} setFiles={setAnh} max={conAnh} />}
            </>
          )}
          {!duocPhanHoi && !kn.phan_hoi_ben_kia && (
            <p className="text-slate-600">{hetHan && !kn.la_nguoi_tao ? "Đã hết thời gian phản hồi (24 giờ). " : ""}CareNest đang xem xét khiếu nại này.</p>
          )}
        </div>
      )}
    </Modal>
  );
}
