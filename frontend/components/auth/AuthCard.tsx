import type { ReactNode } from "react";

export function AuthCard({ title, subtitle, children }: { title: string; subtitle?: ReactNode; children: ReactNode }) {
  return (
    <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 animate-fade-in-up">
      <h1 className="text-3xl">{title}</h1>
      {subtitle && <p className="mt-2 text-slate-600">{subtitle}</p>}
      <div className="mt-6">{children}</div>
    </div>
  );
}

export function AuthFallback() {
  return <div aria-hidden className="h-[28rem] rounded-3xl border border-slate-200 bg-white shadow-sm animate-pulse-soft" />;
}
