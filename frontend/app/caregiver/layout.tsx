import { Suspense } from "react";
import CaregiverNav from "../components/CaregiverNav";

export default function CaregiverLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <div className="min-h-screen bg-slate-50 flex flex-col">
      <Suspense fallback={<div className="h-[72px] bg-white border-b border-slate-200" />}>
        <CaregiverNav />
      </Suspense>
      <main className="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8">
        {children}
      </main>
      <footer className="bg-white border-t border-slate-200 mt-auto">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
          <span>© 2025 BéYêu — Kết nối an toàn, chăm sóc tận tâm</span>
          <div className="flex items-center gap-2">
            <span>Hotline hỗ trợ khẩn:</span>
            <a
              href="tel:19001234"
              className="font-semibold text-teal-600 hover:text-teal-700 transition-colors"
            >
              1900 1234
            </a>
          </div>
        </div>
      </footer>
    </div>
  );
}
