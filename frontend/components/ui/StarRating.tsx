"use client";

import { Star } from "lucide-react";
import { cn } from "./cn";

/** Sao 32px, chọn 1–5, có nhãn số. Không có `onChange` → chỉ hiển thị. */
export function StarRating({ value, onChange, size = 32, label = "Số sao" }: { value: number; onChange?: (v: number) => void; size?: number; label?: string }) {
  const sao = [1, 2, 3, 4, 5];
  if (!onChange) {
    return (
      <span className="inline-flex items-center gap-1" aria-label={`${value} trên 5 sao`}>
        {sao.map((s) => (
          <Star key={s} aria-hidden style={{ width: size, height: size }} className={s <= Math.round(value) ? "fill-amber-400 text-amber-400" : "text-slate-300"} />
        ))}
      </span>
    );
  }
  return (
    <div role="radiogroup" aria-label={label} className="flex items-center gap-1">
      {sao.map((s) => (
        <button
          key={s}
          type="button"
          role="radio"
          aria-checked={value === s}
          aria-label={`${s} sao`}
          onClick={() => onChange(s)}
          className="rounded-lg p-1 transition-transform hover:scale-110"
        >
          <Star aria-hidden style={{ width: size, height: size }} className={cn(s <= value ? "fill-amber-400 text-amber-400" : "text-slate-300")} />
        </button>
      ))}
      <span className="ml-2 text-lg font-semibold text-slate-800">{value > 0 ? `${value}/5` : "Chưa chọn"}</span>
    </div>
  );
}
