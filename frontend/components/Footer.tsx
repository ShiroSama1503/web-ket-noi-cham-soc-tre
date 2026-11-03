"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Heart, ShieldCheck } from "lucide-react";

export default function Footer() {
  const pathname = usePathname();

  // If in caregiver section, let CaregiverLayout handle its own footer
  if (pathname.startsWith("/caregiver")) {
    return null;
  }

  return (
    <footer className="mt-auto border-t border-slate-200 bg-white">
      <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 gap-8 md:grid-cols-3">
          {/* Col 1: Brand Info */}
          <div className="space-y-4 md:col-span-1">
            <Link href="/" className="flex items-center gap-2.5">
              <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-600 border border-teal-200">
                <Heart className="w-5 h-5 fill-teal-600 text-teal-600" />
              </span>
              <span className="text-xl font-bold tracking-tight text-slate-900">
                CareNest
              </span>
            </Link>
            <p className="text-sm leading-6 text-slate-600">
              Nền tảng kết nối Phụ huynh với Người giữ trẻ, Gia sư và Chuyên viên kỹ năng đã qua kiểm duyệt lý lịch & bằng cấp.
            </p>
            <div className="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 text-xs font-semibold border border-emerald-200">
              <ShieldCheck className="w-4 h-4 text-emerald-600" />
              Bảo chứng an toàn & KYC minh bạch
            </div>
          </div>

          {/* Col 2: Phụ huynh */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-slate-900">
              Dành cho Phụ huynh
            </h3>
            <ul className="mt-4 space-y-2.5 text-sm text-slate-600">
              <li>
                <Link href="/parent/search" className="hover:text-teal-700 transition">
                  Tìm người giữ trẻ theo khu vực
                </Link>
              </li>
              <li>
                <Link href="/parent/children" className="hover:text-teal-700 transition">
                  Quản lý hồ sơ bé & ghi chú dị ứng
                </Link>
              </li>
              <li>
                <Link href="/parent/booking" className="hover:text-teal-700 transition">
                  Quy trình đặt lịch & cọc 30%
                </Link>
              </li>
              <li>
                <Link href="/parent/daily-log" className="hover:text-teal-700 transition">
                  Theo dõi nhật ký ca làm trực tiếp
                </Link>
              </li>
            </ul>
          </div>

          {/* Col 3: Người giữ trẻ */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-slate-900">
              Dành cho Người giữ trẻ
            </h3>
            <ul className="mt-4 space-y-2.5 text-sm text-slate-600">
              <li>
                <Link href="/caregiver/kyc" className="hover:text-teal-700 transition">
                  Đăng ký chuyên môn & Tải CCCD
                </Link>
              </li>
              <li>
                <Link href="/caregiver/calendar" className="hover:text-teal-700 transition">
                  Quản lý lịch rảnh / bận theo tuần
                </Link>
              </li>
              <li>
                <Link href="/caregiver/bookings" className="hover:text-teal-700 transition">
                  Xem và phản hồi yêu cầu đặt lịch
                </Link>
              </li>
              <li>
                <Link href="/caregiver/income" className="hover:text-teal-700 transition">
                  Theo dõi thu nhập & sao kê ví
                </Link>
              </li>
            </ul>
          </div>

        </div>

        <div className="mt-8 border-t border-slate-200 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
          <p>© 2026 CareNest — Web kết nối Phụ huynh và Người giữ trẻ.</p>
          <div className="flex gap-4">
            <span className="hover:text-slate-800 cursor-pointer">Điều khoản dịch vụ</span>
            <span className="hover:text-slate-800 cursor-pointer">Chính sách bảo mật</span>
            <span className="hover:text-slate-800 cursor-pointer">Quy chuẩn an toàn</span>
          </div>
        </div>
      </div>
    </footer>
  );
}
