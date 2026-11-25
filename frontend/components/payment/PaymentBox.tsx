"use client";

import { Check, Copy, QrCode, Wallet } from "lucide-react";
import { useState } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Money } from "@/components/ui/Money";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDateTime, formatMoney } from "@/lib/format";
import type { PayResult, PaymentAccount } from "@/lib/types";

/** QR tĩnh của tài khoản trung gian; phải khớp tài khoản trong config/carenest.php (BOOKING_PAYMENT_*). */
const ANH_QR = "/payment-qr.jpg";

/**
 * Khối thanh toán một khoản (05 §3 PaymentBox). Bấm "Thanh toán" → API trừ ví trước (nếu chọn),
 * phần còn lại hiện mã QR cố định của tài khoản trung gian + thông tin chuyển khoản.
 * Không tự xác nhận — quản trị viên đối chiếu sao kê rồi xác nhận thủ công (09 §2.3).
 */
export function PaymentBox({ tenKhoan, soTien, han, gapHan, soDuVi, taiKhoan, path, body, onPaid }: {
  tenKhoan: string;
  soTien: number;
  han: string | null;
  /** Còn < 1 giờ → hạn tô đỏ (nơi gọi tính sẵn để không đọc giờ khi render). */
  gapHan?: boolean;
  soDuVi: number;
  taiKhoan: PaymentAccount | null;
  path: string;
  body: Record<string, unknown>;
  onPaid: (msg: string) => void;
}) {
  const [dungVi, setDungVi] = useState(soDuVi > 0);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string | null>(null);
  const [kq, setKq] = useState<PayResult | null>(null);

  const tra = async () => {
    setDangGui(true); setLoi(null);
    try {
      const r = await apiFetch<{ message: string; data: PayResult }>(path, { body: { ...body, dung_vi: dungVi } });
      if (r.data.con_phai_chuyen === 0) onPaid(r.message);
      else setKq(r.data);
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không tạo được yêu cầu thanh toán.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <div className="flex flex-col gap-3 rounded-2xl border-2 border-orange-200 bg-orange-50/60 p-4">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <p className="font-bold text-slate-900">{tenKhoan}</p>
        <Money value={soTien} className="text-2xl" />
      </div>
      {han && <p className={cn("text-sm font-semibold", gapHan ? "text-rose-700" : "text-slate-700")}>Hạn thanh toán: {formatDateTime(han)}</p>}
      {loi && <Banner tone="error">{loi}</Banner>}

      {!kq ? (
        <>
          {soDuVi > 0 && (
            <label className="flex cursor-pointer items-center gap-3 font-medium text-slate-800">
              <input type="checkbox" className="size-5 accent-teal-600" checked={dungVi} onChange={(e) => setDungVi(e.target.checked)} />
              <Wallet aria-hidden className="size-5 text-teal-600" /> Dùng số dư ví ({formatMoney(soDuVi)})
            </label>
          )}
          <Button variant="accent" icon={<QrCode className="size-5" />} loading={dangGui} loadingText="Đang tạo mã..." onClick={tra}>
            {dungVi && soDuVi >= soTien ? "Thanh toán bằng ví" : "Thanh toán"}
          </Button>
        </>
      ) : (
        <div className="flex flex-col gap-3 sm:flex-row">
          {kq.vietqr_url && (
            // eslint-disable-next-line @next/next/no-img-element -- ảnh QR tĩnh trong public/
            <img src={ANH_QR} alt={`Mã VietQR chuyển ${formatMoney(kq.con_phai_chuyen)}`} width={594} height={912} className="h-auto w-56 shrink-0 self-center rounded-xl bg-white p-2 ring-1 ring-slate-200" />
          )}
          <div className="flex flex-1 flex-col gap-2">
            {kq.da_tru_vi > 0 && <p className="text-sm text-green-700">Đã trừ ví {formatMoney(kq.da_tru_vi)}.</p>}
            <p>Còn phải chuyển: <Money value={kq.con_phai_chuyen} className="text-xl" /></p>
            {taiKhoan && (
              <dl className="grid gap-1 text-slate-800">
                <Dong nhan="Ngân hàng" v={taiKhoan.bank_name} />
                <Dong nhan="Số tài khoản" v={taiKhoan.account_number} copy />
                <Dong nhan="Chủ tài khoản" v={taiKhoan.account_name} />
                {kq.noi_dung_chuyen_khoan && <Dong nhan="Nội dung" v={kq.noi_dung_chuyen_khoan} copy dam />}
              </dl>
            )}
            {kq.han && <p className="text-sm font-semibold text-slate-700">Chuyển trước {formatDateTime(kq.han)}</p>}
            <p className="text-sm text-slate-600">Quét mã không tự điền số tiền và nội dung, vui lòng nhập theo thông tin bên cạnh. Quản trị viên sẽ kiểm tra và xác nhận thủ công.</p>
          </div>
        </div>
      )}
    </div>
  );
}

function Dong({ nhan, v, copy, dam }: { nhan: string; v: string; copy?: boolean; dam?: boolean }) {
  const [daChep, setDaChep] = useState(false);
  return (
    <div className="flex flex-wrap items-center gap-2">
      <dt className="w-28 text-sm text-slate-500">{nhan}</dt>
      <dd className={cn("tabular-nums", dam ? "rounded-lg bg-white px-2 py-0.5 text-lg font-bold text-orange-700 ring-1 ring-orange-200" : "font-semibold")}>{v}</dd>
      {copy && (
        <button type="button" aria-label={`Sao chép ${nhan.toLowerCase()}`} onClick={() => { void navigator.clipboard?.writeText(v); setDaChep(true); setTimeout(() => setDaChep(false), 1500); }}
          className="grid size-10 place-items-center rounded-lg text-slate-600 hover:bg-white">
          {daChep ? <Check className="size-4 text-green-600" /> : <Copy className="size-4" />}
        </button>
      )}
    </div>
  );
}
