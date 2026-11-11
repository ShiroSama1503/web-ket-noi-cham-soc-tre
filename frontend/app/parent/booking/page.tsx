import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { BookingWizard } from "./BookingWizard";

export const metadata: Metadata = { title: "Đặt lịch" };

/** 05 §6.3 — ?caregiverId=&date=&from=&to= */
export default function BookingPage() {
  return (
    <PageContainer className="max-w-4xl">
      <Suspense fallback={<LoadingState />}>
        <BookingWizard />
      </Suspense>
    </PageContainer>
  );
}
