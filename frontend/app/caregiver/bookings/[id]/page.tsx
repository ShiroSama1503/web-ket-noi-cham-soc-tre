import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { FamilyProfileView } from "./FamilyProfileView";

export const metadata: Metadata = { title: "Hồ sơ gia đình & bé" };

/** 05 §7.5 */
export default function CaregiverBookingDetailPage({ params }: PageProps<"/caregiver/bookings/[id]">) {
  return (
    <PageContainer className="max-w-5xl">
      <Suspense fallback={<LoadingState />}>
        <Noi params={params} />
      </Suspense>
    </PageContainer>
  );
}

async function Noi({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^\d+$/.test(id)) notFound();
  return <FamilyProfileView id={Number(id)} />;
}
