import { Check } from "lucide-react";
import { cn } from "./cn";

/** Thanh tiến trình to: số bước + nhãn. `current` tính từ 1. */
export function Stepper({ steps, current }: { steps: string[]; current: number }) {
  return (
    <div>
      <p className="mb-2 text-sm font-semibold text-teal-700">Bước {current}/{steps.length}</p>
      <ol className="flex gap-2">
        {steps.map((nhan, i) => {
          const so = i + 1;
          const xong = so < current;
          const dang = so === current;
          return (
            <li key={nhan} className="flex flex-1 flex-col gap-2" aria-current={dang ? "step" : undefined}>
              <span className={cn("h-2 rounded-full", xong || dang ? "bg-teal-600" : "bg-slate-200")} />
              <span className={cn("flex items-center gap-1.5 text-sm font-semibold", dang ? "text-slate-900" : "text-slate-500")}>
                <span className={cn("grid size-6 place-items-center rounded-full text-xs", xong ? "bg-teal-600 text-white" : dang ? "bg-teal-50 text-teal-700 ring-1 ring-teal-200" : "bg-slate-100")}>
                  {xong ? <Check aria-hidden className="size-4" /> : so}
                </span>
                {nhan}
              </span>
            </li>
          );
        })}
      </ol>
    </div>
  );
}
