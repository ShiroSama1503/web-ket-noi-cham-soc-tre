import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { EarningsView } from "./EarningsView";

export const metadata: Metadata = { title: "Thu nhập & Ví" };

/** 05 §7.7 */
export default function EarningsPage() {
  return (
    <PageContainer>
      <h1 className="mb-2 text-3xl sm:text-4xl">Thu nhập & Ví</h1>
      <p className="mb-6 text-slate-600">CareNest giữ tiền của phụ huynh và chuyển vào ví của bạn sau khi ca hoàn thành. Phí nền tảng 10% đã được trừ.</p>
      <Suspense fallback={<LoadingState />}>
        <EarningsView />
      </Suspense>
    </PageContainer>
  );
}
