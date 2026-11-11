import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { CompareView } from "./CompareView";

export const metadata: Metadata = { title: "So sánh lịch người giữ trẻ" };

/** 05 §6.10 — công khai. */
export default function ComparePage() {
  return (
    <PageContainer>
      <h1 className="mb-6 text-3xl sm:text-4xl">So sánh lịch người giữ trẻ</h1>
      <Suspense fallback={<LoadingState />}>
        <CompareView />
      </Suspense>
    </PageContainer>
  );
}
