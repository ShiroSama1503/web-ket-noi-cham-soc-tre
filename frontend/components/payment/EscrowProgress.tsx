import { ShieldCheck } from "lucide-react";
import { cn } from "@/components/ui/cn";
import type { TrangThaiTamGiu } from "@/lib/types";

const BUOC = ["Chờ thanh toán", "Đã cọc", "Đã thanh toán đủ", "CareNest đang giữ", "Đã chuyển cho người giữ trẻ"];
const VI_TRI: Partial<Record<TrangThaiTamGiu, number>> = { CHUA_THANH_TOAN: 0, DA_COC: 1, DA_THANH_TOAN_DU: 2, CHO_GIAI_NGAN: 3, DA_GIAI_NGAN: 4 };

/** 05 §3 EscrowProgress — 5 bước; nhánh khiếu nại (amber) / hoàn tiền (slate). */
export function EscrowProgress({ trangThai }: { trangThai: TrangThaiTamGiu }) {
  const nhanh = trangThai === "TRANH_CHAP" ? { nhan: "Đang xử lý khiếu nại", cls: "bg-amber-50 text-amber-900 ring-amber-200" }
    : trangThai === "GIAI_NGAN_MOT_PHAN" ? { nhan: "Đã giải quyết khiếu nại", cls: "bg-slate-100 text-slate-700 ring-slate-200" }
    : trangThai === "DA_HOAN_TIEN" ? { nhan: "Đã hoàn tiền", cls: "bg-slate-100 text-slate-700 ring-slate-200" }
    : trangThai === "DA_XU_LY_HUY" ? { nhan: "Đã xử lý hủy", cls: "bg-slate-100 text-slate-700 ring-slate-200" } : null;
  const i = VI_TRI[trangThai] ?? -1;
  return (
    <div className="flex flex-col gap-2">
      <p className="flex items-center gap-1.5 text-sm font-semibold text-teal-800"><ShieldCheck aria-hidden className="size-4" />Tiền được CareNest giữ an toàn</p>
      {nhanh ? (
        <p className={cn("w-fit rounded-full px-3 py-1 text-sm font-semibold ring-1", nhanh.cls)}>{nhanh.nhan}</p>
      ) : (
        <ol className="flex flex-col gap-1 sm:flex-row sm:gap-0" aria-label="Tiến trình thanh toán">
          {BUOC.map((b, k) => (
            <li key={b} aria-current={k === i ? "step" : undefined} className="flex flex-1 items-center gap-2 sm:flex-col sm:items-start sm:gap-1">
              <span className={cn("h-1.5 w-6 rounded-full sm:w-full", k <= i ? "bg-teal-600" : "bg-slate-200")} />
              <span className={cn("text-xs", k === i ? "font-bold text-teal-800" : k < i ? "text-slate-600" : "text-slate-400")}>{b}</span>
            </li>
          ))}
        </ol>
      )}
    </div>
  );
}
