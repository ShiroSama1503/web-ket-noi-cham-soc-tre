import { formatMoney } from "@/lib/format";
import { cn } from "./cn";

/** "120.000 đ" — giá dùng orange đậm (05 §3). `hauTo` VD "/giờ". */
export function Money({ value, hauTo, className, plain }: { value: number | null | undefined; hauTo?: string; className?: string; plain?: boolean }) {
  return (
    <span className={cn(!plain && "font-bold text-orange-600", "tabular-nums", className)}>
      {formatMoney(value)}
      {hauTo && value != null && <span className="text-sm font-medium text-slate-500">{hauTo}</span>}
    </span>
  );
}
