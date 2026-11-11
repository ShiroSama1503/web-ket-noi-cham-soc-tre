import { HeartPulse, TriangleAlert } from "lucide-react";
import type { ReactNode } from "react";

/** 05 §3 — không bao giờ ẩn trong tooltip. */
export function AllergyAlert({ children }: { children: ReactNode }) {
  return (
    <div role="note" className="flex gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
      <TriangleAlert aria-hidden className="mt-0.5 size-6 shrink-0" />
      <div>
        <p className="font-bold">Cảnh báo dị ứng & Thực phẩm kiêng cữ</p>
        <div className="mt-1 text-base">{children}</div>
      </div>
    </div>
  );
}

export function MedicalNote({ children }: { children: ReactNode }) {
  return (
    <div role="note" className="flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
      <HeartPulse aria-hidden className="mt-0.5 size-6 shrink-0" />
      <div>
        <p className="font-bold">Lưu ý bệnh nền & Y tế</p>
        <div className="mt-1 text-base">{children}</div>
      </div>
    </div>
  );
}
