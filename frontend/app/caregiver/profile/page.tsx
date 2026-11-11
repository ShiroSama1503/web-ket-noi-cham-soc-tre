import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { CaregiverProfileView } from "./CaregiverProfileView";

export const metadata: Metadata = { title: "Hồ sơ" };

/** 05 §7.2 */
export default function CaregiverProfilePage() {
  return (
    <PageContainer>
      <CaregiverProfileView />
    </PageContainer>
  );
}
