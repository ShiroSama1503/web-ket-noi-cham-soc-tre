import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";
import { SearchView } from "./SearchView";

export const metadata: Metadata = { title: "Tìm người giữ trẻ" };

/** 05 §6.1 — công khai. */
export default function ParentSearchPage() {
  return (
    <PageContainer>
      <div className="mb-6">
        <span className="rounded-full bg-teal-50 px-4 py-1.5 text-sm font-semibold text-teal-700 ring-1 ring-teal-200">Bộ lọc tìm kiếm thông minh</span>
        <h1 className="mt-4 text-3xl sm:text-4xl">Tìm Người Giữ Trẻ & Gia Sư Kỹ Năng</h1>
      </div>
      <Suspense fallback={<LoadingState />}>
        <SearchView />
      </Suspense>
    </PageContainer>
  );
}
