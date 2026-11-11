import { THU } from "@/lib/labels";
import type { ScheduleMatch } from "@/lib/types";

/** "✓ Phù hợp toàn bộ lịch bạn cần" (xanh) / "Phù hợp 2/3 khung" (amber) + "Không rảnh: T5 tối". */
export function ScheduleMatchBadge({ match }: { match: ScheduleMatch }) {
  if (match.tong === 0) return null;
  if (match.dap_ung === match.tong) {
    return <p className="rounded-xl bg-green-50 px-3 py-2 text-sm font-semibold text-green-800 ring-1 ring-green-200">✓ Phù hợp toàn bộ lịch bạn cần</p>;
  }
  const thieu = match.chi_tiet.filter((c) => !c.dap_ung).map((c) => `${THU[c.thu].ngan} ${c.can.toLowerCase()}`);
  return (
    <p className="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">
      <span className="font-semibold">Phù hợp {match.dap_ung}/{match.tong} khung</span>
      {thieu.length > 0 && <span className="block">Không rảnh: {thieu.join(", ")}</span>}
    </p>
  );
}
