import { AppFrame } from "@/components/layout/AppFrame";

export default function SiteLayout({ children }: { children: React.ReactNode }) {
  return <AppFrame>{children}</AppFrame>;
}
