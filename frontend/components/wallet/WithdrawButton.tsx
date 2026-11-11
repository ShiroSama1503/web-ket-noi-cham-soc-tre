"use client";

import { ArrowDownToLine } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Input } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { ApiError, apiFetch } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import type { WalletInfo } from "@/lib/types";

const TOI_THIEU = 10_000;
const so = new Intl.NumberFormat("vi-VN");

/** Nút "Rút tiền về ngân hàng" + modal số tiền + ConfirmDialog (05 §7.7). */
export function WithdrawButton({ wallet, onDone }: { wallet: WalletInfo; onDone: (msg: string) => void }) {
  const [mo, setMo] = useState(false);
  const [xacNhan, setXacNhan] = useState(false);
  const [soTien, setSoTien] = useState("");
  const [loi, setLoi] = useState<string>();
  const [dangGui, setDangGui] = useState(false);
  const khoa = !wallet.bank.has_account_number || wallet.so_du_vi < TOI_THIEU;
  const n = Number(soTien || 0);

  const tiep = () => {
    if (n < TOI_THIEU) return setLoi(`Số tiền rút tối thiểu ${formatMoney(TOI_THIEU)}.`);
    if (n > wallet.so_du_vi) return setLoi("Số tiền vượt quá số dư khả dụng.");
    setLoi(undefined);
    setMo(false);
    setXacNhan(true);
  };

  const gui = async () => {
    setDangGui(true); setLoi(undefined);
    try {
      const r = await apiFetch<{ message: string }>("wallet/withdraw", { body: { amount: n } });
      setXacNhan(false);
      setSoTien("");
      onDone(r.message ?? "Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý.");
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không rút được tiền.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <>
      <Button variant="accent" size="lg" icon={<ArrowDownToLine className="size-5" />} disabled={khoa} onClick={() => { setLoi(undefined); setMo(true); }}>Rút tiền về ngân hàng</Button>
      {khoa && <p className="text-sm text-slate-500">{!wallet.bank.has_account_number ? "Thêm tài khoản ngân hàng để rút tiền." : `Cần số dư tối thiểu ${formatMoney(TOI_THIEU)}.`}</p>}
      <Modal open={mo} title="Rút tiền về ngân hàng" onClose={() => setMo(false)}
        footer={<><Button variant="secondary" onClick={() => setMo(false)}>Hủy</Button><Button variant="accent" onClick={tiep}>Tiếp tục</Button></>}>
        <div className="flex flex-col gap-4">
          <p>Số dư khả dụng: <strong className="text-green-700">{formatMoney(wallet.so_du_vi)}</strong></p>
          <Input label="Số tiền muốn rút" required inputMode="numeric" placeholder="Tối thiểu 10.000đ" value={soTien ? so.format(n) : ""} onChange={(e) => setSoTien(e.target.value.replace(/\D/g, "").slice(0, 12))} error={loi} />
          <Button variant="ghost" className="w-fit" onClick={() => setSoTien(String(wallet.so_du_vi))}>Rút toàn bộ</Button>
          <p className="text-sm text-slate-600">Về {wallet.bank.ten_ngan_hang} · {wallet.bank.so_tai_khoan_masked}. Xử lý trong 1–3 ngày làm việc.</p>
        </div>
      </Modal>
      <ConfirmDialog open={xacNhan} title={`Rút ${formatMoney(n)}?`} description={`Tiền sẽ được chuyển về ${wallet.bank.ten_ngan_hang} ${wallet.bank.so_tai_khoan_masked} trong 1–3 ngày làm việc.`}
        cancelText="Chưa rút" confirmText="Xác nhận rút tiền" confirmVariant="accent" loading={dangGui} error={loi} onCancel={() => setXacNhan(false)} onConfirm={gui} />
    </>
  );
}
