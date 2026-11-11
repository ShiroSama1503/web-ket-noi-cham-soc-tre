import type { Metadata } from "next";
import { Suspense } from "react";
import { ChatView } from "@/components/chat/ChatView";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";

export const metadata: Metadata = { title: "Tin nhắn" };

/** 05 §7.11 */
export default function CaregiverChatPage() {
  return (
    <PageContainer>
      <h1 className="mb-4 text-3xl sm:text-4xl">Tin nhắn</h1>
      <Suspense fallback={<LoadingState />}>
        <ChatView vaiTro="NGUOI_GIU_TRE" />
      </Suspense>
    </PageContainer>
  );
}
