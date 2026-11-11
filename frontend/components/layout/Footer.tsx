import { PhoneCall, ShieldCheck } from "lucide-react";
import Link from "next/link";
import { Logo } from "@/components/ui/Logo";

/** 05 §4.1 — chỉ ở trang công khai và phân hệ phụ huynh. */
export function Footer() {
  const hotline = process.env.NEXT_PUBLIC_SUPPORT_HOTLINE ?? "1900 1234";
  return (
    <footer className="mt-16 border-t border-slate-200 bg-white">
      <div className="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:grid-cols-3">
        <div className="flex flex-col gap-4">
          <Logo />
          <p className="text-slate-600">Nền tảng kết nối Phụ huynh với Người giữ trẻ, Gia sư và Chuyên viên kỹ năng đã qua kiểm duyệt lý lịch & bằng cấp.</p>
          <span className="inline-flex w-fit items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-700 ring-1 ring-blue-200">
            <ShieldCheck aria-hidden className="size-4" /> Bảo chứng an toàn & KYC minh bạch
          </span>
        </div>
        <FooterCol
          tieuDe="Dành cho Phụ huynh"
          muc={[
            "Tìm người giữ trẻ theo khu vực",
            "Quản lý hồ sơ bé & ghi chú dị ứng",
            "Quy trình đặt lịch & cọc 30%",
            "CareNest giữ tiền đến khi ca hoàn thành",
            "Theo dõi nhật ký ca làm trực tiếp",
          ]}
        />
        <FooterCol
          tieuDe="Dành cho Người giữ trẻ"
          muc={[
            "Đăng ký chuyên môn & Tải CCCD",
            "Khai báo thời gian làm việc & lịch nghỉ",
            "Xem và phản hồi yêu cầu đặt lịch",
            "Theo dõi thu nhập & sao kê ví",
          ]}
        />
      </div>
      <div className="border-t border-slate-200">
        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-6 py-6 text-sm text-slate-600 lg:flex-row lg:items-center lg:justify-between">
          <p>© 2026 CareNest — Web kết nối Phụ huynh và Người giữ trẻ.</p>
          <nav aria-label="Chính sách" className="flex flex-wrap gap-x-4 gap-y-2">
            <span>Điều khoản dịch vụ</span>
            <span>Chính sách bảo mật</span>
            <span>Quy chuẩn an toàn</span>
            <Link href="/chinh-sach-huy" className="font-semibold text-teal-700 hover:underline">Chính sách hủy lịch & hoàn tiền</Link>
          </nav>
          <a href={`tel:${hotline.replace(/\s/g, "")}`} className="inline-flex items-center gap-2 font-semibold text-rose-700">
            <PhoneCall aria-hidden className="size-4" /> Hotline hỗ trợ khẩn cấp: {hotline}
          </a>
        </div>
      </div>
    </footer>
  );
}

function FooterCol({ tieuDe, muc }: { tieuDe: string; muc: string[] }) {
  return (
    <div>
      <p className="mb-3 text-lg font-bold text-slate-900">{tieuDe}</p>
      <ul className="flex flex-col gap-2 text-slate-600">
        {muc.map((m) => <li key={m}>{m}</li>)}
      </ul>
    </div>
  );
}
