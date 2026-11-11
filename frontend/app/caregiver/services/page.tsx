import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { ServicesView } from "./ServicesView";

export const metadata: Metadata = { title: "Bảng giá dịch vụ" };

/** 05 §7.8 */
export default function ServicesPage() {
  return (
    <PageContainer className="max-w-5xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Gói dịch vụ & bảng giá</h1>
      <ServicesView />
    </PageContainer>
  );
}
