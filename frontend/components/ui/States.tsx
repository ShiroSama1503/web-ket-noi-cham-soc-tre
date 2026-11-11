import { CircleAlert, Inbox } from "lucide-react";
import type { ReactNode } from "react";
import { cn } from "./cn";
import { Spinner } from "./Spinner";

/** 05 §8 — bắt buộc cho mọi màn hình lấy dữ liệu. */
export function LoadingState({ text = "Đang tải...", className }: { text?: string; className?: string }) {
  return (
    <div role="status" className={cn("flex items-center justify-center gap-3 py-12 text-slate-600", className)}>
      <Spinner className="size-6 text-teal-600" />
      <span>{text}</span>
    </div>
  );
}

export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden className={cn("animate-pulse-soft rounded-2xl bg-slate-200/70", className)} />;
}

export function EmptyState({ title, description, action, icon }: { title: string; description?: ReactNode; action?: ReactNode; icon?: ReactNode }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
      <div className="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-500">{icon ?? <Inbox aria-hidden className="size-7" />}</div>
      <p className="text-lg font-semibold text-slate-900">{title}</p>
      {description && <p className="max-w-md text-slate-600">{description}</p>}
      {action && <div className="mt-2">{action}</div>}
    </div>
  );
}

/** Lỗi KHÔNG hiển thị như danh sách rỗng; luôn có nút "Thử lại" khi có `onRetry` / `retry`. */
export function ErrorState({ message, retry }: { message: string; retry?: ReactNode }) {
  return (
    <div role="alert" className="flex flex-col items-center gap-3 rounded-3xl border border-rose-200 bg-rose-50 px-6 py-10 text-center">
      <CircleAlert aria-hidden className="size-8 text-rose-600" />
      <p className="max-w-lg font-medium text-rose-800">{message}</p>
      {retry}
    </div>
  );
}
