import { Heart } from "lucide-react";
import { cn } from "./cn";

export function LogoMark({ className }: { className?: string }) {
  return (
    <span className={cn("grid size-11 place-items-center rounded-2xl bg-teal-600 text-white shadow-sm", className)}>
      <Heart aria-hidden className="size-6 fill-white" />
    </span>
  );
}

export function Logo() {
  return (
    <span className="inline-flex items-center gap-2.5">
      <LogoMark />
      <span className="text-2xl font-bold text-slate-900">Care<span className="text-teal-600">Nest</span></span>
    </span>
  );
}
