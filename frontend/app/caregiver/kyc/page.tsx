import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { KycView } from "./KycView";

export const metadata: Metadata = { title: "Xác thực hồ sơ" };

/** 05 §7.9 */
export default function KycPage() {
  return (
    <PageContainer className="max-w-4xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Xác Thực Hồ Sơ</h1>
      <KycView />
    </PageContainer>
  );
}
