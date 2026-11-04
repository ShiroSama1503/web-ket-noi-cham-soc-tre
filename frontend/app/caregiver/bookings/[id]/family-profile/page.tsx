


export const instant = false;

import { Suspense } from "react";
import FamilyProfileClient from "./family-profile-client";

export default async function FamilyProfilePage({
  params,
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
      <FamilyProfileClient id={resolved.id} />
    </Suspense>
  );
}
