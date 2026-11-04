
export const instant = false;

import { Suspense } from "react";
import CaregiverParentChildDetailClient from "./detail-client";

export default async function CaregiverParentChildDetailPage({
  params
}: {
  params: Promise<{ id: string }>;
}) {
  const resolved = await params;
  return (
    <Suspense
      fallback={
        <div className="min-h-screen bg-slate-50 py-16 text-center text-slate-500">
          Đang tải hồ sơ phụ huynh và bé...
        </div>
      }
    >
      <CaregiverParentChildDetailClient id={resolved.id} />
    </Suspense>
  );
}
