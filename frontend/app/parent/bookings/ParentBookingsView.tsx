"use client";

import { ChevronDown, Repeat } from "lucide-react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useState } from "react";
import { DisputeInfo, ParentBookingActions } from "@/components/parent/ParentBookingActions";
import { EscrowProgress } from "@/components/payment/EscrowProgress";
import { PaymentBox } from "@/components/payment/PaymentBox";
import { RefundDestinationPicker } from "@/components/payment/RefundDestinationPicker";
import { Avatar } from "@/components/ui/Avatar";
import { Badge, StatusPill } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Pagination } from "@/components/ui/Pagination";
import { EmptyState, ErrorState, LoadingState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { useNow } from "@/hooks/useNow";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate, formatDateTime, formatMoney, formatTime, isoWeekday, weekdayName } from "@/lib/format";
import { DON_VI_TINH, TRANG_THAI_CHUOI, TRANG_THAI_DON } from "@/lib/labels";
import type { Booking, ParentBookingList, PaymentAccount, Series, WalletInfo } from "@/lib/types";

const TABS = [
  { key: "theo-doi", nhan: "Đang theo dõi", status: "PENDING,ACCEPTED,CONFIRMED,IN_PROGRESS,WAITING_PARENT_CONFIRMATION,DISPUTED" },
  { key: "lich-su", nhan: "Lịch sử", status: "COMPLETED,CANCELLED,REJECTED" },
] as const;
const TEN_KHOAN: Record<string, string> = { COC: "Tiền cọc 30%", CON_LAI: "Phần còn lại", TOAN_BO: "Thanh toán toàn bộ" };
const CHUOI_DANG = ["CHO_XAC_NHAN", "DANG_HIEU_LUC"];

export function ParentBookingsView() {
  const params = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const tab = TABS.find((t) => t.key === params.get("tab")) ?? TABS[0];
  const [trang, setTrang] = useState(1);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const now = useNow(60_000);

  const ds = useApi<ParentBookingList>("bookings", { status: tab.status, per_page: 20, page: trang });
  const demKhac = useApi<ParentBookingList>("bookings", { status: TABS.find((t) => t.key !== tab.key)!.status, per_page: 1 });
  const chuoi = useApi<{ data: Series[] }>("recurring-bookings");
  const vi = useApi<{ data: WalletInfo }>("wallet");

  const taiLai = (m: string) => { setThongBao(m); ds.reload(); demKhac.reload(); chuoi.reload(); vi.reload(); window.scrollTo({ top: 0, behavior: "smooth" }); };
  const highlight = params.get("id");
  useEffect(() => {
    if (!highlight || !ds.data) return;
    document.getElementById(`don-${highlight}`)?.scrollIntoView({ behavior: "smooth", block: "center" });
  }, [highlight, ds.data]);

  const le = (ds.data?.data ?? []).filter((b) => !b.lich_dinh_ky);
  const cacChuoi = (chuoi.data?.data ?? []).filter((s) => (tab.key === "theo-doi") === CHUOI_DANG.includes(s.trang_thai));
  const dem = (k: string) => (k === tab.key ? (ds.data ? le.length + cacChuoi.length : undefined) : demKhac.data?.meta.total);
  const taiKhoan = ds.data?.payment_account ?? null;
  const soDuVi = ds.data?.so_du_vi ?? 0;
  const coNganHang = Boolean(vi.data?.data.bank.has_account_number);

  // Banner cam: còn < 6 giờ tới hạn trả phần còn lại (05 §6.4).
  const gap = now === null ? [] : le.filter((b) => b.khoan_can_tra?.loai === "CON_LAI" && b.khoan_can_tra.han && new Date(b.khoan_can_tra.han).getTime() - now < 6 * 3600_000);

  return (
    <div className="flex flex-col gap-5">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
      {gap.map((b) => (
        <Banner key={b.id} tone="warning">Bạn cần thanh toán {formatMoney(b.khoan_can_tra!.so_tien)} trước {formatTime(b.khoan_can_tra!.han)} để giữ lịch #{b.id}, nếu không lịch sẽ tự hủy và mất phí hủy.</Banner>
      ))}

      <div role="tablist" aria-label="Loại đơn" className="flex gap-1 rounded-2xl bg-slate-100 p-1 sm:w-fit">
        {TABS.map((t) => (
          <button key={t.key} role="tab" type="button" aria-selected={tab.key === t.key} onClick={() => { setTrang(1); router.replace(`${pathname}?tab=${t.key}`, { scroll: false }); }}
            className={cn("h-12 flex-1 rounded-xl px-5 font-semibold sm:flex-none", tab.key === t.key ? "bg-white text-teal-700 shadow-sm" : "text-slate-600")}>
            {t.nhan}{dem(t.key) !== undefined && <span className="ml-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-sm text-slate-700">{dem(t.key)}</span>}
          </button>
        ))}
      </div>

      {ds.error ? <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />
        : !ds.data || !chuoi.data ? <Skeleton className="h-48 rounded-3xl" />
        : le.length + cacChuoi.length === 0 ? <EmptyState title={tab.key === "theo-doi" ? "Bạn chưa có đơn nào đang theo dõi." : "Chưa có đơn nào trong lịch sử."} />
        : (
          <div className={cn("flex flex-col gap-4", ds.refreshing && "opacity-60")}>
            {cacChuoi.map((s) => <SeriesCard key={s.id} s={s} taiKhoan={taiKhoan} soDuVi={soDuVi} coNganHang={coNganHang} onDone={taiLai} />)}
            {le.map((b) => <BookingCard key={b.id} b={b} noiBat={highlight === String(b.id)} taiKhoan={taiKhoan} soDuVi={soDuVi} coNganHang={coNganHang} now={now} onDone={taiLai} />)}
            <Pagination page={ds.data.meta.current_page} lastPage={ds.data.meta.last_page} onChange={setTrang} />
          </div>
        )}
    </div>
  );
}

interface CardProps { taiKhoan: PaymentAccount | null; soDuVi: number; coNganHang: boolean; onDone: (m: string) => void }

function BookingCard({ b: dau, noiBat, taiKhoan, soDuVi, coNganHang, now, onDone }: CardProps & { b: Booking; noiBat: boolean; now: number | null }) {
  const [ct, setCt] = useState<Booking | null>(null);
  useEffect(() => {
    const ac = new AbortController();
    apiFetch<{ data: Booking }>(`bookings/${dau.id}`, { signal: ac.signal }).then((r) => setCt(r.data)).catch(() => undefined);
    return () => ac.abort();
  }, [dau.id, dau.trang_thai, dau.so_tien_da_tra]);
  const b = ct ?? dau;
  const t = TRANG_THAI_DON[b.trang_thai];
  const k = b.khoan_can_tra;

  return (
    <article id={`don-${b.id}`} className={cn("flex flex-col gap-4 rounded-3xl border bg-white p-5 shadow-sm", noiBat ? "border-teal-500 ring-4 ring-teal-100" : "border-slate-200")}>
      <div className="flex flex-wrap items-start gap-4">
        <Avatar name={b.nguoi_giu_tre.ten} src={b.nguoi_giu_tre.anh_dai_dien_url} size={52} />
        <div className="min-w-0 flex-1">
          <p className="text-sm font-semibold text-slate-500">Mã lịch hẹn #{b.id}</p>
          <p className="text-lg font-bold text-slate-900">{b.nguoi_giu_tre.ten} • bé {b.tre.ho_ten}</p>
          <p className="text-slate-700">{weekdayName(isoWeekday(b.thoi_gian_bat_dau.slice(0, 10)))}, {formatDate(b.thoi_gian_bat_dau)} • {formatTime(b.thoi_gian_bat_dau)} – {formatTime(b.thoi_gian_ket_thuc)}</p>
        </div>
        <div className="flex flex-col items-end gap-1">
          <StatusPill trangThai={b.trang_thai} />
          <span className="max-w-60 text-right text-sm text-slate-600">{t.moTa}</span>
        </div>
      </div>

      {b.dia_chi_cham_soc && <p className="text-slate-700">📍 {b.dia_chi_cham_soc}</p>}
      {b.ly_do_tu_choi && <p className="text-slate-700">Lý do từ chối: {b.ly_do_tu_choi}</p>}
      {b.ly_do_huy && <p className="text-slate-700">Lý do hủy: {b.ly_do_huy}</p>}

      <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <O nhan="Gói" v={b.ten_goi_dich_vu_snapshot} />
        <O nhan="Số lượng" v={`${b.so_luong_tinh_tien} ${DON_VI_TINH[b.don_vi_tinh_snapshot].hauTo.slice(1)}`} />
        <O nhan="Tổng tiền" v={formatMoney(b.tong_tien)} dam />
        <O nhan="Đã trả" v={formatMoney(b.so_tien_da_tra)} />
      </dl>
      {!["PENDING", "REJECTED"].includes(b.trang_thai) && <EscrowProgress trangThai={b.trang_thai_tam_giu} />}
      {b.trang_thai === "CANCELLED" && (b.phi_huy != null || b.so_tien_hoan != null) && (
        <p className="rounded-xl bg-slate-50 p-3 text-slate-700">Phí hủy {formatMoney(b.phi_huy ?? 0)} · Đã hoàn {formatMoney(b.so_tien_hoan ?? 0)}</p>
      )}
      {b.ghi_chu_yeu_cau && <p className="whitespace-pre-line rounded-xl bg-slate-50 p-3 text-slate-700">{b.ghi_chu_yeu_cau}</p>}

      {b.trang_thai === "WAITING_PARENT_CONFIRMATION" && (
        <div className="rounded-2xl border-2 border-indigo-200 bg-indigo-50 p-4 text-indigo-950">
          <p className="font-bold">Ca đã kết thúc{b.history?.length ? ` lúc ${formatTime(b.history[b.history.length - 1].created_at)}` : ""}. Vui lòng xác nhận{b.han_khieu_nai ? ` trước ${formatDateTime(b.han_khieu_nai)}` : ""}.</p>
          <p className="text-sm">Không xác nhận và không báo sự cố thì sau 24 giờ CareNest tự chuyển tiền cho người giữ trẻ.</p>
        </div>
      )}
      {b.trang_thai === "DISPUTED" && b.khieu_nai_id && <DisputeInfo id={b.khieu_nai_id} />}

      {k && b.can?.includes("pay") && (
        <PaymentBox
          tenKhoan={TEN_KHOAN[k.loai] ?? "Khoản cần trả"}
          soTien={k.so_tien}
          han={k.han}
          gapHan={Boolean(k.han && now !== null && new Date(k.han).getTime() - now < 3600_000)}
          soDuVi={soDuVi}
          taiKhoan={taiKhoan}
          path={`bookings/${b.id}/pay`}
          body={{ khoan: k.loai }}
          onPaid={onDone}
        />
      )}

      {b.can ? <ParentBookingActions b={b} coNganHang={coNganHang} onDone={onDone} /> : <Skeleton className="h-12 w-72" />}
    </article>
  );
}

function O({ nhan, v, dam }: { nhan: string; v: string; dam?: boolean }) {
  return <div className="rounded-xl bg-slate-50 p-3"><dt className="text-sm text-slate-500">{nhan}</dt><dd className={dam ? "font-bold text-orange-600" : "font-semibold text-slate-900"}>{v}</dd></div>;
}

function SeriesCard({ s, taiKhoan, soDuVi, coNganHang, onDone }: CardProps & { s: Series }) {
  const ct = useApi<{ data: Series }>(`recurring-bookings/${s.id}`);
  const [mo, setMo] = useState(false);
  const [huy, setHuy] = useState<null | { sessions: { id: number; ngay: string; phi_huy: number; so_tien_hoan: number }[]; tong_phi: number; tong_hoan: number }>(null);
  const [moHuy, setMoHuy] = useState(false);
  const [noiNhan, setNoiNhan] = useState<"VI" | "NGAN_HANG">("VI");
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const t = TRANG_THAI_CHUOI[s.trang_thai];
  const chi = ct.data?.data;
  const dotCan = chi?.dot_thanh_toan?.find((d) => d.trang_thai === "CHO_THANH_TOAN");

  const xemHuy = async () => {
    setLoi(undefined); setHuy(null); setMoHuy(true);
    try {
      setHuy((await apiFetch<{ data: NonNullable<typeof huy> }>(`recurring-bookings/${s.id}/cancel-preview`)).data);
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không tải được thông tin hủy.");
    }
  };
  const xacNhanHuy = async (r: string) => {
    setDangGui(true); setLoi(undefined);
    try {
      const kq = await apiFetch<{ message?: string }>(`recurring-bookings/${s.id}/cancel`, { method: "PATCH", body: { reason: r || null, noi_nhan_hoan_tien: noiNhan } });
      setMoHuy(false);
      onDone(kq.message ?? "Đã hủy các buổi còn lại.");
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không hủy được.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <article className="flex flex-col gap-4 rounded-3xl border-2 border-indigo-200 bg-white p-5 shadow-sm">
      <div className="flex flex-wrap items-start gap-3">
        <div className="min-w-0 flex-1">
          <p className="flex flex-wrap items-center gap-2 text-lg font-bold text-slate-900"><Repeat aria-hidden className="size-5 text-indigo-600" />Lịch định kỳ #{s.ma} · {s.goi.ten_goi_dich_vu} · {s.thu_text} {s.gio}</p>
          <p className="text-slate-700">{s.doi_phuong.ten} • bé {s.tre.ho_ten} · từ {formatDate(s.ngay_bat_dau)}</p>
        </div>
        <Badge mau={t.mau}>{s.trang_thai === "DANG_HIEU_LUC" ? "Đang diễn ra" : t.nhan}</Badge>
      </div>
      <div>
        <p className="text-sm font-semibold text-slate-700">{s.so_buoi_hoan_thanh}/{s.tong_so_buoi} buổi đã hoàn thành</p>
        <div className="mt-1 h-2.5 max-w-md overflow-hidden rounded-full bg-slate-100"><div className="h-full bg-teal-600" style={{ width: `${(s.so_buoi_hoan_thanh / Math.max(1, s.tong_so_buoi)) * 100}%` }} /></div>
      </div>

      {dotCan && (
        <PaymentBox tenKhoan={`Đợt ${dotCan.dot} (${dotCan.so_buoi} buổi)`} soTien={dotCan.so_tien - dotCan.da_tra} han={dotCan.han} soDuVi={soDuVi} taiKhoan={taiKhoan}
          path={`recurring-bookings/${s.id}/pay`} body={{ dot: dotCan.dot }} onPaid={onDone} />
      )}

      <div className="flex flex-wrap gap-2">
        <Button variant="secondary" icon={<ChevronDown className={cn("size-5 transition-transform", mo && "rotate-180")} />} onClick={() => setMo(!mo)}>{mo ? "Thu gọn" : "Xem các buổi"}</Button>
        {CHUOI_DANG.includes(s.trang_thai) && <Button variant="dangerSoft" onClick={xemHuy}>Hủy các buổi còn lại</Button>}
      </div>

      {mo && (
        ct.loading ? <LoadingState /> : (
          <ul className="divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
            {chi?.buoi?.map((x) => (
              <li key={x.id} className="flex flex-wrap items-center gap-3 py-3">
                <span className="w-16 font-semibold text-slate-900">Buổi {x.so_thu_tu_buoi}</span>
                <span className="flex-1 text-slate-700">{formatDate(x.thoi_gian_bat_dau)} {formatTime(x.thoi_gian_bat_dau)}–{formatTime(x.thoi_gian_ket_thuc)} · Đợt {x.dot_thanh_toan}</span>
                <StatusPill trangThai={x.trang_thai} />
                <a href={`/parent/bookings?tab=${["COMPLETED", "CANCELLED", "REJECTED"].includes(x.trang_thai) ? "lich-su" : "theo-doi"}&id=${x.id}`} className="text-sm font-semibold text-teal-700 hover:underline">Chi tiết</a>
              </li>
            ))}
          </ul>
        )
      )}

      <ConfirmDialog
        open={moHuy}
        title="Hủy các buổi còn lại?"
        description={huy ? (
          <div className="flex flex-col gap-2">
            <ul className="max-h-48 overflow-y-auto rounded-xl bg-slate-50 p-3 text-sm">
              {huy.sessions.map((x) => <li key={x.id}>{formatDate(x.ngay)} — phí {formatMoney(x.phi_huy)}, hoàn {formatMoney(x.so_tien_hoan)}</li>)}
            </ul>
            <p>Tổng phí hủy <strong>{formatMoney(huy.tong_phi)}</strong> · Tổng hoàn <strong className="text-green-700">{formatMoney(huy.tong_hoan)}</strong></p>
            <p className="text-sm text-slate-600">Buổi còn dưới 24 giờ có thể chịu phí theo chính sách; các buổi đã diễn ra không bị ảnh hưởng.</p>
          </div>
        ) : loi ? undefined : <LoadingState className="py-4" />}
        reason={{ label: "Lý do hủy (không bắt buộc)" }}
        loading={dangGui}
        error={loi}
        onCancel={() => !dangGui && setMoHuy(false)}
        onConfirm={xacNhanHuy}
      >
        {huy && huy.tong_hoan > 0 && <RefundDestinationPicker value={noiNhan} onChange={setNoiNhan} coNganHang={coNganHang} />}
      </ConfirmDialog>
    </article>
  );
}
