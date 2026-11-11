import { ArrowLeft } from "lucide-react";
import Link from "next/link";
import { Logo } from "@/components/ui/Logo";

/** Trang xác thực: thẻ giữa màn hình, nền gradient teal-50 → trắng, không taskbar/Footer (05 §5.2). */
export default function AuthLayout({ children }: LayoutProps<"/auth">) {
  return (
    <div className="flex min-h-dvh flex-col items-center bg-gradient-to-b from-teal-50 to-white px-4 py-8">
      <div className="flex w-full max-w-lg items-center justify-between">
        <Link href="/" aria-label="CareNest — Trang chủ"><Logo /></Link>
        <Link href="/" className="inline-flex h-12 items-center gap-1.5 rounded-xl px-3 font-semibold text-slate-700 hover:bg-white">
          <ArrowLeft aria-hidden className="size-5" /> Về trang chủ
        </Link>
      </div>
      <main className="my-auto w-full max-w-lg py-8">{children}</main>
      <p className="text-sm text-slate-500">© CareNest — An toàn, uy tín, tận tâm</p>
    </div>
  );
}
