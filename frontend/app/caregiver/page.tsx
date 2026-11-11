import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { EmptyState } from "@/components/ui/States";

export const metadata: Metadata = { title: "Tổng quan" };

/** Tạm — trang tổng quan người giữ trẻ (05 §7.1) làm ở tuần sau. */
export default function CaregiverHomePage() {
  return (
    <PageContainer>
      <h1 className="mb-6 text-3xl">Tổng quan</h1>
      <EmptyState title="Trang tổng quan đang được hoàn thiện" description="Lịch hôm nay, yêu cầu mới và thu nhập sẽ hiển thị tại đây." />
    </PageContainer>
  );
}
