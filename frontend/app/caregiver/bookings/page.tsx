import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { CaregiverBookingsView } from "./CaregiverBookingsView";

export const metadata: Metadata = { title: "Yêu cầu đặt lịch" };

/** 05 §7.4 — ?tab=cho | sap-toi | dinh-ky | lich-su */
export default function CaregiverBookingsPage() {
  return (
    <PageContainer>
      <h1 className="mb-6 text-3xl sm:text-4xl">Yêu Cầu Đặt Lịch</h1>
      <Suspense fallback={<LoadingState />}>
        <CaregiverBookingsView />
      </Suspense>
    </PageContainer>
  );
}
