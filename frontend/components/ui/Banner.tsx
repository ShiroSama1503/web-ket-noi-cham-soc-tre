"use client";

import { CircleCheck, CircleAlert, Info, TriangleAlert, X } from "lucide-react";
import { useEffect, type ReactNode } from "react";
import { cn } from "./cn";

type Tone = "success" | "error" | "info" | "warning";

const TONE: Record<Tone, { cls: string; icon: ReactNode }> = {
  success: { cls: "border-green-200 bg-green-50 text-green-800", icon: <CircleCheck aria-hidden className="size-6 shrink-0" /> },
  error: { cls: "border-rose-200 bg-rose-50 text-rose-800", icon: <CircleAlert aria-hidden className="size-6 shrink-0" /> },
  info: { cls: "border-teal-200 bg-teal-50 text-teal-800", icon: <Info aria-hidden className="size-6 shrink-0" /> },
  warning: { cls: "border-amber-200 bg-amber-50 text-amber-900", icon: <TriangleAlert aria-hidden className="size-6 shrink-0" /> },
};

/**
 * 05 §3 Toast/Banner — banner to ở đầu nội dung. Thành công tự ẩn sau 4 giây (khi có `onClose`);
 * lỗi không tự ẩn.
 */
export function Banner({ tone = "info", children, onClose, className }: { tone?: Tone; children: ReactNode; onClose?: () => void; className?: string }) {
  useEffect(() => {
    if (tone !== "success" || !onClose) return;
    const t = setTimeout(onClose, 4000);
    return () => clearTimeout(t);
  }, [tone, onClose]);

  const t = TONE[tone];
  return (
    <div role={tone === "error" ? "alert" : "status"} className={cn("flex items-start gap-3 rounded-2xl border p-4 text-base font-medium animate-fade-in-up", t.cls, className)}>
      {t.icon}
      <div className="flex-1">{children}</div>
      {onClose && (
        <button type="button" onClick={onClose} aria-label="Đóng thông báo" className="-m-1 grid size-9 place-items-center rounded-lg hover:bg-black/5">
          <X className="size-5" />
        </button>
      )}
    </div>
  );
}
