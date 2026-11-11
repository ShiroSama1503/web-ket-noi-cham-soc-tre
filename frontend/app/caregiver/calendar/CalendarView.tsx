"use client";

import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { cn } from "@/components/ui/cn";
import { BlockedTimesTab } from "./BlockedTimesTab";
import { RealCalendarTab } from "./RealCalendarTab";
import { WorkScheduleTab } from "./WorkScheduleTab";

const TABS = [
  { key: "lam-viec", nhan: "Thời gian làm việc" },
  { key: "thuc-te", nhan: "Lịch thực tế" },
  { key: "nghi", nhan: "Ngày nghỉ" },
] as const;

export function CalendarView() {
  const params = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const tab = TABS.some((t) => t.key === params.get("tab")) ? params.get("tab")! : "lam-viec";

  return (
    <div className="flex flex-col gap-6">
      <div role="tablist" aria-label="Lịch làm việc" className="flex gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1 sm:w-fit">
        {TABS.map((t) => (
          <button
            key={t.key}
            role="tab"
            type="button"
            aria-selected={tab === t.key}
            onClick={() => router.replace(`${pathname}?tab=${t.key}`, { scroll: false })}
            className={cn("h-12 shrink-0 rounded-xl px-5 font-semibold", tab === t.key ? "bg-white text-teal-700 shadow-sm" : "text-slate-600 hover:text-slate-900")}
          >
            {t.nhan}
          </button>
        ))}
      </div>
      {tab === "lam-viec" && <WorkScheduleTab />}
      {tab === "thuc-te" && <RealCalendarTab />}
      {tab === "nghi" && <BlockedTimesTab />}
    </div>
  );
}
