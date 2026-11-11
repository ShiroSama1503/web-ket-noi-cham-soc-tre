import { Suspense, type ReactNode } from "react";
import { Footer } from "./Footer";
import { Taskbar, TaskbarFallback } from "./Taskbar";

/**
 * Khung ứng dụng (05 §4.1): taskbar 88px (mobile: tab dưới) + nội dung + Footer tùy phân hệ.
 * Taskbar đọc cookie nên nằm trong Suspense — phần còn lại của trang vẫn prerender được.
 */
export function AppFrame({ children, footer = true }: { children: ReactNode; footer?: boolean }) {
  return (
    <>
      <Suspense fallback={<TaskbarFallback />}>
        <Taskbar />
      </Suspense>
      <div className="flex min-h-dvh flex-col pb-20 pt-16 md:pb-0 md:pl-[88px] md:pt-0">
        <main className="flex-1">{children}</main>
        {footer && <Footer />}
      </div>
    </>
  );
}

/** Vùng nội dung chuẩn: max-w-7xl mx-auto px-6 py-8. */
export function PageContainer({ children, className = "" }: { children: ReactNode; className?: string }) {
  return <div className={`mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 ${className}`}>{children}</div>;
}
