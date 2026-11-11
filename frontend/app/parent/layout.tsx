import { AppFrame } from "@/components/layout/AppFrame";

export default function ParentLayout({ children }: LayoutProps<"/parent">) {
  return <AppFrame>{children}</AppFrame>;
}
