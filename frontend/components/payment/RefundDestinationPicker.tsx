import { Landmark, Wallet } from "lucide-react";
import { cn } from "@/components/ui/cn";

/** 05 §3 — chọn nơi nhận tiền hoàn. */
export function RefundDestinationPicker({ value, onChange, coNganHang }: { value: "VI" | "NGAN_HANG"; onChange: (v: "VI" | "NGAN_HANG") => void; coNganHang: boolean }) {
  const the = (v: "VI" | "NGAN_HANG", icon: React.ReactNode, tieuDe: string, moTa: string, tat?: boolean) => (
    <button type="button" role="radio" aria-checked={value === v} disabled={tat} onClick={() => onChange(v)}
      className={cn("flex items-start gap-3 rounded-2xl border-2 p-4 text-left", value === v ? "border-teal-600 bg-teal-50" : "border-slate-200 bg-white hover:border-teal-300", tat && "cursor-not-allowed opacity-50")}>
      <span className="mt-0.5 text-teal-600">{icon}</span>
      <span><span className="block font-bold text-slate-900">{tieuDe}</span><span className="text-sm text-slate-600">{moTa}</span></span>
    </button>
  );
  return (
    <div role="radiogroup" aria-label="Nơi nhận tiền hoàn" className="grid gap-3 sm:grid-cols-2">
      {the("VI", <Wallet className="size-6" />, "Hoàn vào ví CareNest", "Ngay lập tức")}
      {the("NGAN_HANG", <Landmark className="size-6" />, "Hoàn về tài khoản ngân hàng", coNganHang ? "1–3 ngày làm việc" : "Cần thêm tài khoản ngân hàng ở trang Ví", !coNganHang)}
    </div>
  );
}
