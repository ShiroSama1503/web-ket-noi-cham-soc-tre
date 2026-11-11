import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { ParentReviewsView } from "./ParentReviewsView";

export const metadata: Metadata = { title: "Đánh giá" };

/** 05 §6.9 — chốt 11/11/2026: đánh giá 1 lần / hợp đồng (đơn lẻ hoặc cả lịch định kỳ), không sửa. */
export default function ParentReviewsPage() {
  return (
    <PageContainer className="max-w-4xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Lịch sử hợp đồng & Đánh giá</h1>
      <ParentReviewsView />
    </PageContainer>
  );
}
