import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { ParentWalletView } from "./ParentWalletView";

export const metadata: Metadata = { title: "Ví CareNest" };

/** 05 §6.11 */
export default function ParentWalletPage() {
  return (
    <PageContainer className="max-w-5xl">
      <h1 className="mb-2 text-3xl sm:text-4xl">Ví CareNest</h1>
      <p className="mb-6 text-slate-600">Số dư ví dùng để thanh toán các lịch hẹn sau. Bạn có thể rút về ngân hàng bất cứ lúc nào.</p>
      <ParentWalletView />
    </PageContainer>
  );
}
