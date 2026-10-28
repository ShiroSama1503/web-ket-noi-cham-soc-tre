import RoleGuard from "../components/RoleGuard";

export default function ParentLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return <RoleGuard role="PHU_HUYNH">{children}</RoleGuard>;
}
