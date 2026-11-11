import { BadgeCheck } from "lucide-react";
import { initials } from "@/lib/format";
import { cn } from "./cn";

/** Ảnh chân dung tròn; không có ảnh → 2 chữ cái đầu. `verified` → tick xanh KYC. */
export function Avatar({ name, src, size = 64, verified, className }: { name: string; src?: string | null; size?: number; verified?: boolean; className?: string }) {
  return (
    <span className={cn("relative inline-block shrink-0", className)} style={{ width: size, height: size }}>
      {src ? (
        // eslint-disable-next-line @next/next/no-img-element -- ảnh do Laravel phục vụ, kích thước nhỏ
        <img src={src} alt={`Ảnh của ${name}`} className="size-full rounded-full object-cover ring-2 ring-white" />
      ) : (
        <span className="grid size-full place-items-center rounded-full bg-teal-100 font-bold text-teal-800 ring-2 ring-white" style={{ fontSize: size * 0.34 }}>
          {initials(name)}
        </span>
      )}
      {verified && (
        <span className="absolute -bottom-0.5 -right-0.5 grid place-items-center rounded-full bg-white" title="Đã xác thực hồ sơ">
          <BadgeCheck aria-label="Đã xác thực" className="fill-blue-600 text-white" style={{ width: size * 0.34, height: size * 0.34 }} />
        </span>
      )}
    </span>
  );
}
