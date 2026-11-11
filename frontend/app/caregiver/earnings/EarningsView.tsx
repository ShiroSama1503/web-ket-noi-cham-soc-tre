"use client";

import { useState } from "react";
import { BankAccountCard } from "@/components/wallet/BankAccountCard";
import { WithdrawButton } from "@/components/wallet/WithdrawButton";
import { Badge } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Money } from "@/components/ui/Money";
import { Pagination } from "@/components/ui/Pagination";
import { EmptyState, ErrorState, LoadingState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { addDays, formatDate, formatDateTime, formatMoney } from "@/lib/format";
import type { Earnings, Paginated, WalletInfo, WalletTx } from "@/lib/types";

/** Trạng thái thu nhập theo ca (05 §7.7). */
function trangThaiCa(t: Earnings["transactions"][number]): { nhan: string; mau: string } {
  if (t.trang_thai_tam_giu === "DA_GIAI_NGAN" || t.trang_thai_tam_giu === "GIAI_NGAN_MOT_PHAN") return { nhan: "Đã vào ví", mau: "emerald" };
  if (t.trang_thai_tam_giu === "TRANH_CHAP" || t.trang_thai === "DISPUTED") return { nhan: "Đang khiếu nại", mau: "amber" };
  if (t.trang_thai === "CANCELLED") return { nhan: "Đã hủy", mau: "slate" };
  return { nhan: "Đang tạm giữ", mau: "blue" };
}

function cacThang(hienTai: string, n = 6): string[] {
  const [y, m] = hienTai.split("-").map(Number);
  return Array.from({ length: n }, (_, i) => {
    const d = new Date(Date.UTC(y, m - 1 - i, 1));
    return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, "0")}`;
  });
}

export function EarningsView() {
  const [thang, setThang] = useState<string | undefined>(undefined);
  const tn = useApi<{ data: Earnings }>("caregiver/earnings", thang ? { month: thang } : undefined);
  const vi = useApi<{ data: WalletInfo }>("wallet");
  const [trangVi, setTrangVi] = useState(1);
  const ls = useApi<Paginated<WalletTx>>("wallet/transactions", { page: trangVi });
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [thangGoc, setThangGoc] = useState<string | null>(null);
  if (tn.data && !thangGoc) setThangGoc(tn.data.data.summary.thang.thang);

  const xong = (m: string) => { setThongBao(m); tn.reload(); vi.reload(); ls.reload(); };

  if (tn.error) return <ErrorState message={tn.error} retry={<Button onClick={tn.reload}>Thử lại</Button>} />;
  if (!tn.data) return <LoadingState />;
  const { summary, weekly, transactions } = tn.data.data;

  // 8 tuần gần nhất (điền 0 cho tuần không có thu nhập).
  const tuanCuoi = weekly.length ? weekly[weekly.length - 1].week_start : null;
  const tuan = tuanCuoi ? Array.from({ length: 8 }, (_, i) => {
    const ws = addDays(tuanCuoi, (i - 7) * 7);
    return { ws, v: weekly.find((w) => w.week_start === ws)?.thuc_nhan ?? 0 };
  }) : [];
  const max = Math.max(1, ...tuan.map((t) => t.v));

  return (
    <div className="flex flex-col gap-6">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      <div className="grid gap-4 sm:grid-cols-3">
        <Kpi nhan="Số dư khả dụng" giaTri={<Money value={summary.so_du_kha_dung} tone="duong" className="text-3xl" />} moTa="Rút được ngay" />
        <Kpi nhan="Đang tạm giữ" giaTri={<Money value={summary.dang_tam_giu} plain className="text-3xl font-bold text-slate-900" />} moTa="Sẽ vào ví khi ca hoàn thành" />
        <Kpi nhan="Đang chờ rút" giaTri={<Money value={summary.cho_rut} plain className="text-3xl font-bold text-slate-900" />} moTa="Đang chuyển về ngân hàng" />
      </div>

      <div className="grid gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <Card>
          <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-2xl">Tháng này</h2>
            <select aria-label="Chọn tháng" value={thang ?? summary.thang.thang} onChange={(e) => setThang(e.target.value)} className="h-12 rounded-xl border-2 border-slate-200 bg-white px-3">
              {cacThang(thangGoc ?? summary.thang.thang).map((m) => <option key={m} value={m}>Tháng {m.slice(5)}/{m.slice(0, 4)}</option>)}
            </select>
          </div>
          <dl className={cn("grid grid-cols-2 gap-3", tn.refreshing && "opacity-60")}>
            <Dong nhan="Số ca hoàn thành" v={String(summary.thang.so_ca)} />
            <Dong nhan="Thù lao gộp" v={formatMoney(summary.thang.thu_lao_gop)} />
            <Dong nhan="Phí nền tảng (10%)" v={`− ${formatMoney(summary.thang.phi_nen_tang)}`} />
            <Dong nhan="Bồi thường hủy" v={`+ ${formatMoney(summary.thang.boi_thuong_huy)}`} />
            <div className="col-span-2 rounded-2xl bg-green-50 p-4"><dt className="text-sm font-semibold text-green-800">Thực nhận</dt><dd className="text-3xl font-bold text-green-700">{formatMoney(summary.thang.thuc_nhan)}</dd></div>
          </dl>
        </Card>

        <Card>
          <h2 className="mb-4 text-2xl">Thực nhận 8 tuần gần đây</h2>
          {tuan.length === 0 ? <p className="text-slate-600">Chưa có thu nhập.</p> : (
            <div className="flex h-48 items-end gap-2" role="img" aria-label={`Thu nhập theo tuần: ${tuan.map((t) => `tuần ${formatDate(t.ws).slice(0, 5)} ${formatMoney(t.v)}`).join(", ")}`}>
              {tuan.map((t) => (
                <div key={t.ws} className="flex h-full flex-1 flex-col items-center justify-end gap-1">
                  {t.v > 0 && <span className="text-[10px] font-semibold text-slate-600">{Math.round(t.v / 1000)}k</span>}
                  <div className="w-full rounded-t-lg bg-teal-500" style={{ height: `${Math.max(2, (t.v / max) * 100)}%`, opacity: t.v ? 1 : 0.25 }} />
                  <span className="text-[10px] text-slate-500">{formatDate(t.ws).slice(0, 5)}</span>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        {vi.error ? <ErrorState message={vi.error} retry={<Button onClick={vi.reload}>Thử lại</Button>} /> : !vi.data ? <Skeleton className="h-40" /> : (
          <>
            <BankAccountCard bank={vi.data.data.bank} onSaved={xong} />
            <Card className="flex flex-col items-start justify-center gap-3">
              <p className="text-slate-600">Số dư khả dụng</p>
              <Money value={vi.data.data.so_du_vi} tone="duong" className="text-4xl" />
              <WithdrawButton wallet={vi.data.data} onDone={xong} />
            </Card>
          </>
        )}
      </div>

      <Card>
        <h2 className="mb-4 text-2xl">Thu nhập theo ca</h2>
        {transactions.length === 0 ? <EmptyState title="Chưa có ca nào trong tháng" /> : (
          <>
            <table className="hidden w-full text-left md:table">
              <thead className="text-sm text-slate-500"><tr><th className="py-2">Ngày</th><th>Bé</th><th>Gói</th><th className="text-right">Thù lao</th><th className="text-right">Phí</th><th className="text-right">Thực nhận</th><th className="pl-4">Trạng thái</th></tr></thead>
              <tbody className="divide-y divide-slate-100">
                {transactions.map((t) => {
                  const s = trangThaiCa(t);
                  return (
                    <tr key={t.booking_id}>
                      <td className="py-3">{formatDate(t.date)}</td><td>{t.ten_tre}</td><td className="text-slate-600">{t.ten_goi}</td>
                      <td className="text-right tabular-nums">{formatMoney(t.thu_lao)}</td><td className="text-right tabular-nums text-slate-600">−{formatMoney(t.phi_nen_tang)}</td>
                      <td className="text-right font-bold tabular-nums text-green-700">{formatMoney(t.thuc_nhan)}</td><td className="pl-4"><Badge mau={s.mau}>{s.nhan}</Badge></td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
            <ul className="flex flex-col gap-3 md:hidden">
              {transactions.map((t) => {
                const s = trangThaiCa(t);
                return (
                  <li key={t.booking_id} className="rounded-2xl border border-slate-200 p-4">
                    <div className="flex items-center justify-between"><span className="font-bold text-slate-900">{formatDate(t.date)} · {t.ten_tre}</span><Badge mau={s.mau}>{s.nhan}</Badge></div>
                    <p className="text-sm text-slate-600">{t.ten_goi} · Thù lao {formatMoney(t.thu_lao)} · Phí {formatMoney(t.phi_nen_tang)}</p>
                    <p className="font-bold text-green-700">Thực nhận {formatMoney(t.thuc_nhan)}</p>
                  </li>
                );
              })}
            </ul>
          </>
        )}
      </Card>

      <Card>
        <h2 className="mb-4 text-2xl">Lịch sử ví</h2>
        {ls.error ? <ErrorState message={ls.error} retry={<Button onClick={ls.reload}>Thử lại</Button>} /> : !ls.data ? <Skeleton className="h-32" /> : ls.data.data.length === 0 ? <p className="text-slate-600">Chưa có biến động.</p> : (
          <>
            <ul className="divide-y divide-slate-100">
              {ls.data.data.map((g) => (
                <li key={g.id} className="flex items-center gap-3 py-3">
                  <div className="flex-1">
                    <p className="font-semibold text-slate-900">{g.nhan}{g.don_dat_lich_id ? ` · Ca #${g.don_dat_lich_id}` : ""}</p>
                    <p className="text-sm text-slate-500">{formatDateTime(g.created_at)}{g.ghi_chu ? ` · ${g.ghi_chu}` : ""}</p>
                  </div>
                  <div className="text-right">
                    <p className={cn("font-bold tabular-nums", g.so_tien >= 0 ? "text-green-700" : "text-rose-700")}>{g.so_tien >= 0 ? "+" : "−"}{formatMoney(Math.abs(g.so_tien))}</p>
                    <p className="text-xs text-slate-500">Số dư {formatMoney(g.so_du_sau)}</p>
                  </div>
                </li>
              ))}
            </ul>
            <div className="mt-3"><Pagination page={ls.data.meta.current_page} lastPage={ls.data.meta.last_page} onChange={setTrangVi} /></div>
          </>
        )}
      </Card>
    </div>
  );
}

function Kpi({ nhan, giaTri, moTa }: { nhan: string; giaTri: React.ReactNode; moTa: string }) {
  return <Card><p className="font-semibold text-slate-600">{nhan}</p><div className="mt-1">{giaTri}</div><p className="mt-1 text-sm text-slate-500">{moTa}</p></Card>;
}
function Dong({ nhan, v }: { nhan: string; v: string }) {
  return <div className="rounded-2xl bg-slate-50 p-4"><dt className="text-sm text-slate-500">{nhan}</dt><dd className="text-xl font-bold text-slate-900">{v}</dd></div>;
}
