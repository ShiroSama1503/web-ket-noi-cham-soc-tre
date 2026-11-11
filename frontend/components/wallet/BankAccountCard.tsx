"use client";

import { Landmark, Pencil } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Input } from "@/components/ui/Field";
import { ApiError, apiFetch } from "@/lib/api";
import type { WalletInfo } from "@/lib/types";

/** Thẻ "Tài khoản nhận tiền" (05 §7.7, §6.11) — dùng chung 2 phân hệ. */
export function BankAccountCard({ bank, onSaved }: { bank: WalletInfo["bank"]; onSaved: (msg: string) => void }) {
  const [sua, setSua] = useState(false);
  const [f, setF] = useState({ ten_ngan_hang: bank.ten_ngan_hang ?? "", chu_tai_khoan: bank.chu_tai_khoan ?? "", so_tai_khoan: "" });
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    const thieu: Record<string, string> = {};
    if (!f.ten_ngan_hang.trim()) thieu.ten_ngan_hang = "Vui lòng nhập tên ngân hàng.";
    if (!f.chu_tai_khoan.trim()) thieu.chu_tai_khoan = "Vui lòng nhập tên chủ tài khoản.";
    if (!/^\d{6,20}$/.test(f.so_tai_khoan.replace(/\s/g, ""))) thieu.so_tai_khoan = "Số tài khoản gồm 6–20 chữ số.";
    if (Object.keys(thieu).length) return setLoi(thieu);
    setDangGui(true);
    try {
      const r = await apiFetch<{ message: string }>("wallet/bank-account", {
        method: "PATCH",
        body: { ten_ngan_hang: f.ten_ngan_hang.trim(), chu_tai_khoan: f.chu_tai_khoan.trim().toUpperCase(), so_tai_khoan: f.so_tai_khoan.replace(/\s/g, "") },
      });
      setSua(false);
      setF((x) => ({ ...x, so_tai_khoan: "" }));
      onSaved(r.message ?? "Đã lưu tài khoản ngân hàng.");
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)])));
      else setLoiChung(err instanceof ApiError ? err.message : "Không lưu được tài khoản.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <Card>
      <div className="mb-3 flex items-center justify-between gap-3">
        <h2 className="flex items-center gap-2 text-xl"><Landmark aria-hidden className="size-6 text-teal-600" />Tài khoản nhận tiền</h2>
        {!sua && <Button variant="secondary" size="sm" icon={<Pencil className="size-4" />} onClick={() => setSua(true)}>Sửa</Button>}
      </div>
      {sua ? (
        <form onSubmit={luu} className="flex flex-col gap-4" noValidate>
          {loiChung && <Banner tone="error">{loiChung}</Banner>}
          <Input label="Ngân hàng" required placeholder="VD: Vietcombank" value={f.ten_ngan_hang} onChange={(e) => setF({ ...f, ten_ngan_hang: e.target.value })} error={loi.ten_ngan_hang} />
          <Input label="Chủ tài khoản" required placeholder="NGUYEN THI AN" value={f.chu_tai_khoan} onChange={(e) => setF({ ...f, chu_tai_khoan: e.target.value })} error={loi.chu_tai_khoan} />
          <Input label="Số tài khoản" required inputMode="numeric" autoComplete="off" value={f.so_tai_khoan} onChange={(e) => setF({ ...f, so_tai_khoan: e.target.value.replace(/[^\d\s]/g, "") })} error={loi.so_tai_khoan} hint="Được mã hóa khi lưu; chỉ hiển thị 4 số cuối." />
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setSua(false)} disabled={dangGui}>Hủy</Button>
            <Button type="submit" loading={dangGui} loadingText="Đang lưu...">Lưu thông tin</Button>
          </div>
        </form>
      ) : bank.has_account_number ? (
        <dl className="grid gap-1 text-slate-700">
          <div><dt className="inline text-slate-500">Ngân hàng: </dt><dd className="inline font-semibold text-slate-900">{bank.ten_ngan_hang}</dd></div>
          <div><dt className="inline text-slate-500">Chủ tài khoản: </dt><dd className="inline font-semibold text-slate-900">{bank.chu_tai_khoan}</dd></div>
          <div><dt className="inline text-slate-500">Số tài khoản: </dt><dd className="inline font-semibold tabular-nums text-slate-900">{bank.so_tai_khoan_masked}</dd></div>
        </dl>
      ) : (
        <p className="text-slate-600">Chưa có tài khoản ngân hàng. Thêm tài khoản để rút tiền.</p>
      )}
    </Card>
  );
}
