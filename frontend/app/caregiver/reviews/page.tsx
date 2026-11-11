import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { CaregiverReviewsView } from "./CaregiverReviewsView";

export const metadata: Metadata = { title: "Đánh giá" };

/** 05 §7.11 — đánh giá nhận được; người giữ trẻ không đánh giá phụ huynh (chốt 11/11/2026). */
export default function CaregiverReviewsPage() {
  return (
    <PageContainer className="max-w-4xl">
      <h1 className="mb-6 text-3xl sm:text-4xl">Đánh giá từ phụ huynh</h1>
      <CaregiverReviewsView />
    </PageContainer>
  );
}
