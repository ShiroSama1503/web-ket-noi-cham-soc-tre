import { formatMoney } from "@/lib/format";
import { cn } from "./cn";

const TONE = { gia: "font-bold text-orange-600", duong: "font-bold text-green-700", thuong: "" } as const;

/**
 * "120.000 đ" (05 §3). `tone`: "gia" (mặc định — giá/tiền phải trả, orange), "duong" (thu nhập/số dư, xanh lá),
 * "thuong" (không tô màu). `plain` = "thuong" (giữ tương thích). `hauTo` VD "/giờ".
 */
export function Money({ value, hauTo, className, plain, tone = "gia" }: { value: number | null | undefined; hauTo?: string; className?: string; plain?: boolean; tone?: keyof typeof TONE }) {
  return (
    <span className={cn(TONE[plain ? "thuong" : tone], "tabular-nums", className)}>
      {formatMoney(value)}
      {hauTo && value != null && <span className="text-sm font-medium text-slate-500">{hauTo}</span>}
    </span>
  );
}
