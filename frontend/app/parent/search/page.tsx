import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { EmptyState } from "@/components/ui/States";

export const metadata: Metadata = { title: "Tìm người giữ trẻ" };

/** Tạm — trang tìm kiếm đầy đủ (05 §6.1) làm ở tuần sau. */
export default function ParentSearchPage() {
  return (
    <PageContainer>
      <h1 className="mb-6 text-3xl">Tìm người giữ trẻ</h1>
      <EmptyState title="Trang tìm kiếm đang được hoàn thiện" description="Bộ lọc theo khu vực, kỹ năng, giá và thời gian rảnh sẽ có ở bản tiếp theo." />
    </PageContainer>
  );
}
