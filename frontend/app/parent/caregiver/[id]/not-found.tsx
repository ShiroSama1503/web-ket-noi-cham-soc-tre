import { LinkButton } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/States";

export default function CaregiverNotFound() {
  return (
    <div className="mx-auto max-w-3xl px-4 py-12">
      <EmptyState title="Không tìm thấy hồ sơ người giữ trẻ." description="Hồ sơ có thể đã tạm ẩn hoặc không còn hoạt động." action={<LinkButton href="/parent/search">Tìm người giữ trẻ khác</LinkButton>} />
    </div>
  );
}
