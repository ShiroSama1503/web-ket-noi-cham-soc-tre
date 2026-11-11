import { Plus } from "lucide-react";
import type { Metadata } from "next";
import { Suspense } from "react";
import { PageContainer } from "@/components/layout/AppFrame";
import { LinkButton } from "@/components/ui/Button";
import { LoadingState } from "@/components/ui/States";
import { ParentBookingsView } from "./ParentBookingsView";

export const metadata: Metadata = { title: "Đơn đặt lịch" };

/** 05 §6.4 — ?tab=theo-doi|lich-su, ?id= cuộn tới đơn (từ thông báo). */
export default function ParentBookingsPage() {
  return (
    <PageContainer>
      <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-3xl sm:text-4xl">Đơn đặt lịch của tôi</h1>
        <LinkButton href="/parent/search" icon={<Plus className="size-5" />}>Đặt lịch mới</LinkButton>
      </div>
      <Suspense fallback={<LoadingState />}>
        <ParentBookingsView />
      </Suspense>
    </PageContainer>
  );
}
