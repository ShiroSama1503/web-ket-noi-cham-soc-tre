"use client";

import { Minus, Plus, ShieldCheck } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { RefundDestinationPicker } from "@/components/payment/RefundDestinationPicker";
import { BankAccountCard } from "@/components/wallet/BankAccountCard";
import { WithdrawButton } from "@/components/wallet/WithdrawButton";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Money } from "@/components/ui/Money";
import { Pagination } from "@/components/ui/Pagination";
import { ErrorState, LoadingState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDateTime, formatMoney } from "@/lib/format";
import type { Paginated, WalletInfo, WalletTx } from "@/lib/types";

export function ParentWalletView() {
  const vi = useApi<{ data: WalletInfo }>("wallet");
  const [trang, setTrang] = useState(1);
  const ls = useApi<Paginated<WalletTx>>("wallet/transactions", { page: trang });
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const [dangLuu, setDangLuu] = useState(false);

  if (vi.error) return <ErrorState message={vi.error} retry={<Button onClick={vi.reload}>Thử lại</Button>} />;
  if (!vi.data) return <LoadingState />;
  const w = vi.data.data;
  const xong = (m: string) => { setThongBao(m); vi.reload(); ls.reload(); };

  const doiNoiNhan = async (v: "VI" | "NGAN_HANG") => {
    setDangLuu(true); setLoi(null);
    try {
      const r = await apiFetch<{ message?: string }>("wallet/refund-preference", { method: "PATCH", body: { noi_nhan_hoan_tien: v } });
      vi.setData({ data: { ...w, noi_nhan_hoan_tien: v } });
      setThongBao(r.message ?? "Đã lưu nơi nhận tiền hoàn.");
    } catch (e) {
      setLoi(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không lưu được.");
    } finally {
      setDangLuu(false);
    }
  };

  return (
    <div className="flex flex-col gap-6">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
      {loi && <Banner tone="error" onClose={() => setLoi(null)}>{loi}</Banner>}

      <Card className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p className="font-semibold text-slate-600">Số dư ví</p>
          <Money value={w.so_du_vi} tone="duong" className="text-4xl" />
          <p className="mt-1 flex items-center gap-1.5 text-slate-600"><ShieldCheck aria-hidden className="size-5 text-teal-600" />Đang được CareNest giữ cho các lịch sắp tới: <strong>{formatMoney(w.dang_tam_giu)}</strong></p>
          {w.cho_rut > 0 && <p className="text-slate-600">Đang chờ rút về ngân hàng: <strong>{formatMoney(w.cho_rut)}</strong></p>}
        </div>
        <div className="flex flex-col gap-1"><WithdrawButton wallet={w} onDone={xong} /></div>
      </Card>

      <Card className={cn("flex flex-col gap-3", dangLuu && "opacity-60")}>
        <h2 className="text-xl">Nơi nhận tiền hoàn mặc định</h2>
        <RefundDestinationPicker value={w.noi_nhan_hoan_tien ?? "VI"} onChange={(v) => v !== w.noi_nhan_hoan_tien && void doiNoiNhan(v)} coNganHang={w.bank.has_account_number} />
      </Card>

      <BankAccountCard bank={w.bank} onSaved={xong} />

      <Card>
        <h2 className="mb-4 text-2xl">Lịch sử ví</h2>
        {ls.error ? <ErrorState message={ls.error} retry={<Button onClick={ls.reload}>Thử lại</Button>} /> : !ls.data ? <Skeleton className="h-32" /> : ls.data.data.length === 0 ? <p className="text-slate-600">Chưa có biến động.</p> : (
          <>
            <ul className="divide-y divide-slate-100">
              {ls.data.data.map((g) => {
                const cong = g.so_tien >= 0;
                return (
                  <li key={g.id} className="flex items-center gap-3 py-3">
                    <span className={cn("grid size-10 shrink-0 place-items-center rounded-full", cong ? "bg-green-50 text-green-700" : "bg-rose-50 text-rose-700")}>{cong ? <Plus className="size-5" /> : <Minus className="size-5" />}</span>
                    <div className="min-w-0 flex-1">
                      <p className="font-semibold text-slate-900">
                        {g.nhan}{g.don_dat_lich_id && <> · <Link href={`/parent/bookings?id=${g.don_dat_lich_id}`} className="text-teal-700 hover:underline">đơn #{g.don_dat_lich_id}</Link></>}
                      </p>
                      <p className="text-sm text-slate-500">{formatDateTime(g.created_at)}{g.ghi_chu ? ` · ${g.ghi_chu}` : ""}</p>
                    </div>
                    <div className="text-right">
                      <p className={cn("font-bold tabular-nums", cong ? "text-green-700" : "text-rose-700")}>{cong ? "+" : "−"}{formatMoney(Math.abs(g.so_tien))}</p>
                      <p className="text-xs text-slate-500">Số dư {formatMoney(g.so_du_sau)}</p>
                    </div>
                  </li>
                );
              })}
            </ul>
            <div className="mt-3"><Pagination page={ls.data.meta.current_page} lastPage={ls.data.meta.last_page} onChange={setTrang} /></div>
          </>
        )}
      </Card>
    </div>
  );
}
