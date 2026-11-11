import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { CalendarView } from "./CalendarView";

export const metadata: Metadata = { title: "Lịch làm việc" };

/** 05 §7.3 — 3 tab; ?tab=lam-viec | thuc-te | nghi */
export default function CalendarPage() {
  return (
    <PageContainer>
      <h1 className="mb-6 text-3xl sm:text-4xl">Lịch Làm Việc</h1>
      <Suspense fallback={<LoadingState />}>
        <CalendarView />
      </Suspense>
    </PageContainer>
  );
}
