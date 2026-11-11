import type { Metadata } from "next";
import { Suspense } from "react";
import { LoadingState } from "@/components/ui/States";
import { PageContainer } from "@/components/layout/AppFrame";
import { CaregiverOverview } from "./CaregiverOverview";

export const metadata: Metadata = { title: "Tổng quan" };

/** 05 §7.1 */
export default function CaregiverHomePage() {
  return (
    <PageContainer>
      <Suspense fallback={<LoadingState />}>
        <CaregiverOverview />
      </Suspense>
    </PageContainer>
  );
}
