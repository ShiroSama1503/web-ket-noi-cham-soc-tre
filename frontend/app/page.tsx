export const instant = false;

import Link from "next/link";
import { Suspense } from "react";
import { connection } from "next/server";
import {
  Search,
  Baby,
  CalendarCheck,
  ShieldCheck,
  Star,
  Camera,
  MessageSquare,
  Users,
  Calendar,
  ClipboardList,
  TrendingUp,
} from "lucide-react";
import ScrollReveal from "./components/ScrollReveal";

type SkillCategory = {
  id: number;
  ten: string;
  ma_slug: string | null;
  nhom_ky_nang: string;
  mo_ta: string | null;
};

type CategoriesResult = {
  count: number;
  data: SkillCategory[];
  error: boolean;
};

// Danh mục kỹ năng ít thay đổi: nhớ trong bộ nhớ server một lúc để trang chủ
// không phải gọi Laravel (~1,5–2 giây qua Supabase) ở mỗi lượt truy cập.
// Chỉ nhớ kết quả thành công; lỗi sẽ được thử lại ở lượt sau.
const CATEGORIES_TTL_MS = 5 * 60 * 1000;
const CATEGORIES_TIMEOUT_MS = 4000;
let categoriesCache: { expiresAt: number; result: CategoriesResult } | null = null;

async function getCategories(): Promise<CategoriesResult> {
  if (categoriesCache && categoriesCache.expiresAt > Date.now()) {
    return categoriesCache.result;
  }

  const apiBase = (
    process.env.LARAVEL_API_URL || "http://127.0.0.1:8000"
  ).replace(/\/+$/, "");

  try {
    const response = await fetch(`${apiBase}/api/skills/categories`, {
      cache: "no-store",
      // Backend chậm / chưa chạy thì không để trang chủ treo.
      signal: AbortSignal.timeout(CATEGORIES_TIMEOUT_MS),
    });

    if (!response.ok) {
      return { count: 0, data: [], error: true };
    }

    const result = (await response.json()) as {
      count?: number;
      data?: SkillCategory[];
    };

    const data = Array.isArray(result.data) ? result.data : [];
    const success: CategoriesResult = { count: data.length, data, error: false };
    categoriesCache = { expiresAt: Date.now() + CATEGORIES_TTL_MS, result: success };
    return success;
  } catch {
    return { count: 0, data: [], error: true };
  }
}

/**
 * Khối danh mục kỹ năng. Được bọc trong <Suspense> nên phần còn lại của trang chủ
 * (tĩnh) hiển thị ngay, còn khối này tải sau.
 * connection(): chỉ chạy khi có request thật, không chạy lúc `next build`
 * (tránh lưu cứng trạng thái lỗi vào HTML tĩnh khi backend chưa chạy lúc build).
 */
async function SkillCategoryGrid() {
  await connection();
  const result = await getCategories();

  if (result.data.length === 0) {
    return (
      <div className="rounded-3xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center text-slate-600">
        {result.error
          ? "Chưa tải được danh mục kỹ năng. Vui lòng thử lại sau."
          : "Chưa có danh mục kỹ năng hoạt động."}
      </div>
    );
  }

  return (
    <ScrollReveal className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3" delay={100}>
      {result.data.map((cat, idx) => (
        <div
          key={cat.id}
          className="p-6 rounded-3xl bg-slate-50 border border-slate-200 hover:border-teal-300 hover:shadow-md transition group"
        >
          <span className="w-10 h-10 rounded-xl bg-teal-100/70 text-teal-800 text-sm font-bold flex items-center justify-center mb-4">
            {String(idx + 1).padStart(2, "0")}
          </span>
          <h3 className="text-lg font-bold text-slate-900 group-hover:text-teal-700 transition">
            {cat.ten}
          </h3>
          <p className="mt-2 text-sm text-slate-600 leading-relaxed">
            {cat.mo_ta}
          </p>
          <div className="mt-4 pt-4 border-t border-slate-200/60 flex items-center justify-between text-xs font-bold text-teal-700">
            <Link href={`/parent/search?skill=${encodeURIComponent(cat.ten)}`}>
              Tìm bảo mẫu kỹ năng này →
            </Link>
          </div>
        </div>
      ))}
    </ScrollReveal>
  );
}

function SkillCategoryGridFallback() {
  return (
    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3" aria-busy="true" aria-label="Đang tải danh mục kỹ năng">
      {[0, 1, 2].map((i) => (
        <div key={i} className="h-48 rounded-3xl bg-slate-100 border border-slate-200 animate-pulse" />
      ))}
    </div>
  );
}

export default function Home() {

  return (
    <main className="min-h-screen overflow-x-hidden bg-slate-50 text-slate-800">
      {/* HERO SECTION */}
      <section
        id="gioi-thieu"
        className="relative flex min-h-[calc(100vh-1rem)] scroll-mt-6 items-center overflow-hidden border-b border-slate-200 bg-slate-50 py-16 sm:py-20"
      >
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-[url('/home-hero.svg')] bg-cover bg-center"
        />
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-gradient-to-r from-white/95 via-white/80 to-white/30"
        />
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <ScrollReveal className="relative grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
            {/* Cột trái: Tiêu đề & Kêu gọi hành động */}
            <div className="lg:col-span-7 space-y-6">
              <div className="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-white/80 px-4 py-2 text-sm font-bold text-teal-800 shadow-sm backdrop-blur-sm">
                <ShieldCheck className="w-4 h-4 text-teal-700" />
                100% Bảo mẫu & Gia sư xác thực CCCD & Bằng Sư Phạm
              </div>

              <h1 className="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-[1.15]">
                Để mỗi ngày của trẻ là một ngày{" "}
                <span className="text-teal-600 decoration-teal-300">
                  lớn khôn an toàn.
                </span>
              </h1>

              <p className="max-w-2xl text-lg leading-relaxed text-slate-700 sm:text-xl">
                Nền tảng kết nối Phụ huynh với Người giữ trẻ, Gia sư kỹ năng và Huấn luyện viên thể chất. Minh bạch lý lịch, bảo vệ quyền lợi bằng hợp đồng điện tử và nhật ký ca làm trực tiếp.
              </p>

              {/* Nhóm nút chính to bản chuẩn WCAG AAA */}
              <div className="flex flex-wrap gap-4 pt-2">
                <Link
                  href="/parent/search"
                  className="flex h-14 items-center gap-2 rounded-2xl bg-teal-600 px-8 text-base font-bold text-white shadow-md transition hover:bg-teal-700 hover:shadow-lg sm:text-lg"
                >
                  <Search className="w-5 h-5" />
                  Tìm Người Giữ Trẻ Ngay
                </Link>

                <Link
                  href="/caregiver/bookings"
                  className="flex h-14 items-center gap-2 rounded-2xl border-2 border-slate-300 bg-white/90 px-8 text-base font-bold text-slate-800 shadow-sm backdrop-blur-sm transition hover:bg-white hover:shadow-md sm:text-lg"
                >
                  Kênh Người Giữ Trẻ →
                </Link>
              </div>

              {/* 3 Cam kết an toàn */}
              <div className="pt-6 border-t border-slate-200/80 flex flex-wrap gap-6 text-sm font-semibold text-slate-600">
                <span className="flex items-center gap-1.5">
                  <span className="text-teal-600 font-black">✓</span> Xác thực lý lịch tư pháp
                </span>
                <span className="flex items-center gap-1.5">
                  <span className="text-teal-600 font-black">✓</span> Cọc 30% giữ lịch qua VietQR
                </span>
                <span className="flex items-center gap-1.5">
                  <span className="text-teal-600 font-black">✓</span> Theo dõi ảnh nhật ký theo giờ
                </span>
              </div>
            </div>

            {/* Cột phải: Hồ sơ nổi bật từ dữ liệu thực */}
            <div className="lg:col-span-5">
              <div className="rounded-3xl bg-white p-7 sm:p-8 border-2 border-slate-200 shadow-xl space-y-6">
                <div className="flex items-center justify-between">
                  <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    <ShieldCheck className="w-4 h-4 text-blue-600" />
                    Hồ sơ nổi bật
                  </span>
                </div>

                <p className="text-sm text-slate-600 leading-relaxed">
                  Hồ sơ người giữ trẻ sẽ xuất hiện khi dữ liệu đã được phê duyệt.
                </p>
                <Link
                  href="/parent/search"
                  className="h-11 px-5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-xs transition inline-flex items-center gap-1.5"
                >
                  <Search className="w-4 h-4" />
                  Tìm hồ sơ đang hoạt động
                </Link>
              </div>
            </div>
          </ScrollReveal>
        </div>
      </section>

      {/* QUICK LAUNCH TIỆN ÍCH DÀNH CHO CẢ 2 PHÂN HỆ */}
      <section
        id="tinh-nang"
        className="mx-auto max-w-7xl scroll-mt-6 px-4 py-20 sm:px-6 lg:px-8"
      >
        <ScrollReveal className="mx-auto mb-12 max-w-3xl text-center">
          <span className="text-xs font-extrabold uppercase tracking-widest text-teal-700 bg-teal-50 px-3 py-1 rounded-full border border-teal-200">
            Hệ sinh thái tính năng
          </span>
          <h2 className="mt-3 text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Trải Nghiệm Toàn Diện Cho Gia Đình & Người Giữ Trẻ
          </h2>
          <p className="mt-3 text-base text-slate-600">
            Dễ dàng truy cập nhanh các màn hình chức năng đã được xây dựng theo chuẩn trải nghiệm người dùng cao cấp.
          </p>
        </ScrollReveal>

        <ScrollReveal className="grid grid-cols-1 gap-8 md:grid-cols-2" delay={100}>
          {/* Cụm 1: Phân hệ Phụ huynh */}
          <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
            <div className="flex items-center gap-3 pb-3 border-b border-slate-100">
              <div className="w-12 h-12 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold text-2xl">
                👨‍👩‍👧
              </div>
              <div>
                <h3 className="text-xl font-extrabold text-slate-900">
                  Phân Hệ Phụ Huynh
                </h3>
                <p className="text-xs text-slate-500">
                  An tâm giám sát, chọn bảo mẫu chuẩn và theo dõi bé
                </p>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Link
                href="/parent/search"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <Search className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Tìm kiếm & Bộ lọc
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Lọc theo giá, kỹ năng, quận huyện
                </span>
              </Link>

              <Link
                href="/parent/children"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <Baby className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Hồ sơ trẻ nhỏ
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Cảnh báo dị ứng, thói quen dỗ bé
                </span>
              </Link>

              <Link
                href="/parent/search"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <CalendarCheck className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Đặt lịch & Cọc VietQR
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Quy trình 3 bước minh bạch chi phí
                </span>
              </Link>

              <Link
                href="/parent/daily-log"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <Camera className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Nhật ký hoạt động
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Timeline ảnh ăn ngủ học tập theo giờ
                </span>
              </Link>

              <Link
                href="/parent/chat"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <MessageSquare className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Khung Chat Real-time
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Trao đổi tin nhắn, gửi ảnh dặn dò
                </span>
              </Link>

              <Link
                href="/parent/reviews"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 transition group"
              >
                <Star className="w-5 h-5 text-teal-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Đánh giá & Phản hồi
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Chấm 3 tiêu chí sao to 32px
                </span>
              </Link>
            </div>
          </div>

          {/* Cụm 2: Phân hệ Người giữ trẻ */}
          <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
            <div className="flex items-center gap-3 pb-3 border-b border-slate-100">
              <div className="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-2xl">
                👩‍🏫
              </div>
              <div>
                <h3 className="text-xl font-extrabold text-slate-900">
                  Phân Hệ Người Giữ Trẻ
                </h3>
                <p className="text-xs text-slate-500">
                  Chủ động lịch trình, nhận đơn và gia tăng thu nhập
                </p>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Link
                href="/caregiver/bookings"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <ClipboardList className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Yêu cầu đặt lịch
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Chấp nhận hoặc từ chối kèm lý do
                </span>
              </Link>

              <Link
                href="/caregiver/calendar"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <Calendar className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Lịch thông minh (Calendar)
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Chạm chuyển đổi rảnh/bận trong tuần
                </span>
              </Link>

              <Link
                href="/caregiver/bookings"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <Users className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Hồ sơ Phụ huynh & Bé
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Cảnh báo dị ứng to màu đỏ, bản đồ nhà
                </span>
              </Link>

              <Link
                href="/caregiver/daily-log"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <Camera className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Cập nhật nhật ký ca làm
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Chụp ảnh, gán nhãn hoạt động nhanh
                </span>
              </Link>

              <Link
                href="/caregiver/earnings"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <TrendingUp className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Quản lý thu nhập
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Biểu đồ tuần/tháng, sao kê rút tiền
                </span>
              </Link>

              <Link
                href="/caregiver/kyc"
                className="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition group"
              >
                <ShieldCheck className="w-5 h-5 text-emerald-600 mb-2 group-hover:scale-110 transition-transform" />
                <span className="font-bold text-sm text-slate-900 block">
                  Đăng ký KYC & Bằng cấp
                </span>
                <span className="text-xs text-slate-500 mt-0.5 block">
                  Tải CCCD 2 mặt, chứng chỉ sư phạm
                </span>
              </Link>
            </div>
          </div>
        </ScrollReveal>
      </section>

      {/* DANH MỤC KỸ NĂNG TÍCH HỢP LARAVEL API */}
      <section
        id="ky-nang"
        className="scroll-mt-6 border-t border-slate-200 bg-white py-20"
      >
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <ScrollReveal className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
              <span className="text-xs font-bold uppercase tracking-wider text-teal-700">
                Đa dạng lĩnh vực
              </span>
              <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Danh Mục Kỹ Năng & Dịch Vụ
              </h2>
            </div>
            <Link
              href="/parent/search"
              className="text-sm font-bold text-teal-700 hover:underline flex items-center gap-1"
            >
              Xem tất cả người giữ trẻ →
            </Link>
          </ScrollReveal>

          <Suspense fallback={<SkillCategoryGridFallback />}>
            <SkillCategoryGrid />
          </Suspense>
        </div>
      </section>
    </main>
  );
}
