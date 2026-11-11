import { AppFrame } from "@/components/layout/AppFrame";

/** Phân hệ người giữ trẻ không có Footer (05 §7). */
export default function CaregiverLayout({ children }: LayoutProps<"/caregiver">) {
  return <AppFrame footer={false}>{children}</AppFrame>;
}
