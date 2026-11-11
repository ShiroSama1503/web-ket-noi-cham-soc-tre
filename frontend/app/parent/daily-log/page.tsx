import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { ParentDailyLogView } from "./ParentDailyLogView";

export const metadata: Metadata = { title: "Nhật ký của con" };

/** 05 §6.7 — ?booking_id= chọn sẵn ca. */
export default function ParentDailyLogPage() {
  return (
    <PageContainer className="max-w-3xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Nhật Ký Chăm Bé Hôm Nay</h1>
      <Suspense fallback={<LoadingState />}>
        <ParentDailyLogView />
      </Suspense>
    </PageContainer>
  );
}
