import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { ChildrenView } from "./ChildrenView";

export const metadata: Metadata = { title: "Hồ sơ của bé" };

export default function ChildrenPage() {
  return (
    <PageContainer>
      <ChildrenView />
    </PageContainer>
  );
}
