import { ShieldCheck } from "lucide-react";
import type { ReactNode } from "react";
import { MAU_PILL, TRANG_THAI_DON, TRANG_THAI_KYC } from "@/lib/labels";
import type { TrangThaiDon, TrangThaiKyc, VaiTro } from "@/lib/types";
import { cn } from "./cn";

/** Pill trạng thái; `mau` là tên màu trong MAU_PILL (orange, teal, emerald, blue, indigo, amber, rose, slate). */
export function Badge({ mau = "slate", icon, children, className }: { mau?: string; icon?: ReactNode; children: ReactNode; className?: string }) {
  return (
    <span className={cn("inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset", MAU_PILL[mau] ?? MAU_PILL.slate, className)}>
      {icon}
      {children}
    </span>
  );
}

/** 03 §8.6 — nhãn theo phía người xem. */
export function StatusPill({ trangThai, vaiTro = "PHU_HUYNH" }: { trangThai: TrangThaiDon; vaiTro?: VaiTro }) {
  const t = TRANG_THAI_DON[trangThai];
  return <Badge mau={t.mau}>{vaiTro === "PHU_HUYNH" ? t.phuHuynh : t.nguoiGiuTre}</Badge>;
}

export function KycBadge({ trangThai = "VERIFIED" }: { trangThai?: TrangThaiKyc }) {
  const t = TRANG_THAI_KYC[trangThai];
  return (
    <Badge mau={t.mau} icon={trangThai === "VERIFIED" ? <ShieldCheck aria-hidden className="size-4" /> : undefined}>
      {t.nhan}
    </Badge>
  );
}

export function SkillTag({ children }: { children: ReactNode }) {
  return <span className="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1 text-sm font-medium text-slate-700">{children}</span>;
}
