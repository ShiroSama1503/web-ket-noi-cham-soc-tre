import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { DailyLogView } from "./DailyLogView";

export const metadata: Metadata = { title: "Nhật ký ca làm" };

/** 05 §7.6 — tối ưu cho điện thoại. */
export default function DailyLogPage() {
  return (
    <PageContainer className="max-w-3xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Nhật Ký Ca Làm</h1>
      <Suspense fallback={<LoadingState />}>
        <DailyLogView />
      </Suspense>
    </PageContainer>
  );
}
