
export const instant = false;

import { Suspense } from "react";
import CaregiverDetailClient from "./detail-client";

export default async function CaregiverDetailPage({
  params
}: {
  params: Promise<{ id: string }>;
}) {
  const resolved = await params;
  return (
    <Suspense
      fallback={
        <div className="min-h-screen bg-slate-50 py-16 text-center text-slate-500">
          Đang tải thông tin người giữ trẻ...
        </div>
      }
    >
      <CaregiverDetailClient id={resolved.id} />
    </Suspense>
  );
}
