import { ShieldAlert, ShieldCheck, ShieldEllipsis, ShieldX } from "lucide-react";
import type { ReactNode } from "react";
import { LinkButton } from "@/components/ui/Button";
import { cn } from "@/components/ui/cn";
import type { TrangThaiKyc } from "@/lib/types";

/** 05 §7.9 — banner 4 trạng thái KYC; `action` = có nút đi tới /caregiver/kyc. */
export function KycBanner({ status, lyDo, action = true, children }: { status: TrangThaiKyc; lyDo?: string | null; action?: boolean; children?: ReactNode }) {
  const cfg = {
    NOT_SUBMITTED: { cls: "border-slate-200 bg-slate-50 text-slate-800", icon: ShieldAlert, tieuDe: "Chưa nộp hồ sơ", moTa: "Vui lòng hoàn thành xác thực để bắt đầu nhận ca làm.", nut: "Nộp hồ sơ xác thực" },
    PENDING: { cls: "border-orange-200 bg-orange-50 text-orange-900", icon: ShieldEllipsis, tieuDe: "Hồ sơ đang chờ Admin duyệt", moTa: "Dự kiến trong vòng 24 giờ làm việc.", nut: "Xem hồ sơ đã nộp" },
    VERIFIED: { cls: "border-blue-200 bg-blue-50 text-blue-900", icon: ShieldCheck, tieuDe: "Đã xác thực hồ sơ & Bằng cấp", moTa: "Hồ sơ của bạn đang hiển thị với phụ huynh.", nut: "" },
    REJECTED: { cls: "border-rose-200 bg-rose-50 text-rose-900", icon: ShieldX, tieuDe: "Hồ sơ bị từ chối", moTa: "Vui lòng xem lý do và nộp lại toàn bộ giấy tờ.", nut: "Cập nhật & nộp lại" },
  }[status];
  const Icon = cfg.icon;
  return (
    <div className={cn("flex flex-col gap-3 rounded-3xl border p-5 sm:flex-row sm:items-center", cfg.cls)}>
      <Icon aria-hidden className="size-10 shrink-0" />
      <div className="flex-1">
        <p className="text-lg font-bold">{cfg.tieuDe}</p>
        <p>{lyDo ? `Lý do: ${lyDo}` : cfg.moTa}</p>
        {children}
      </div>
      {action && cfg.nut && <LinkButton href="/caregiver/kyc" variant={status === "REJECTED" ? "danger" : "primary"}>{cfg.nut}</LinkButton>}
    </div>
  );
}
