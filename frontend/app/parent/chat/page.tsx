import type { Metadata } from "next";
import { Suspense } from "react";
import { ChatView } from "@/components/chat/ChatView";
import { PageContainer } from "@/components/layout/AppFrame";
import { LoadingState } from "@/components/ui/States";

export const metadata: Metadata = { title: "Tin nhắn" };

/** 05 §6.8 */
export default function ParentChatPage() {
  return (
    <PageContainer>
      <h1 className="mb-4 text-3xl sm:text-4xl">Tin nhắn</h1>
      <Suspense fallback={<LoadingState />}>
        <ChatView vaiTro="PHU_HUYNH" />
      </Suspense>
    </PageContainer>
  );
}
