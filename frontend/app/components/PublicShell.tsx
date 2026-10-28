"use client";

import { usePathname } from "next/navigation";
import Footer from "@/components/Footer";

export default function PublicShell({
  children,
}: {
  children: React.ReactNode;
}) {
  const pathname = usePathname();
  const isAuthPage = pathname.startsWith("/auth");
  const isCaregiverPage = pathname.startsWith("/caregiver");

  if (isAuthPage || isCaregiverPage) {
    return <>{children}</>;
  }

  return <>{children}<Footer /></>;
}
