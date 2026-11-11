import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { ParentProfileView } from "./ParentProfileView";

export const metadata: Metadata = { title: "Hồ sơ tài khoản" };

export default function ParentProfilePage() {
  return (
    <PageContainer className="max-w-4xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Hồ sơ tài khoản</h1>
      <ParentProfileView />
    </PageContainer>
  );
}
