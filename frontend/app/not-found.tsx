import { LinkButton } from "@/components/ui/Button";

export default function NotFound() {
  return (
    <div className="flex min-h-dvh flex-col items-center justify-center gap-4 px-6 text-center">
      <p className="text-6xl font-bold text-teal-600">404</p>
      <h1 className="text-3xl">Không tìm thấy trang</h1>
      <p className="max-w-md text-slate-600">Trang bạn tìm không tồn tại hoặc đã được chuyển đi.</p>
      <LinkButton href="/" size="lg">Về trang chủ</LinkButton>
    </div>
  );
}
