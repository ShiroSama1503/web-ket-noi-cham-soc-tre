export const instant = false;

import Link from "next/link";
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
  ChevronRight,
  Heart
} from "lucide-react";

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

const defaultCategories: SkillCategory[] = [
  {
    id: 1,
    ten: "Chăm sóc trẻ sơ sinh & Ăn dặm",
    ma_slug: "cham-soc-so-sinh",
    nhom_ky_nang: "CHAM_SOC",
    mo_ta: "Bảo mẫu có chứng chỉ điều dưỡng nhi, cẩn thận trong việc chăm sóc vệ sinh, thực đơn ăn dặm và theo dõi thân nhiệt của bé."
  },
  {
    id: 2,
    ten: "Kèm Tiếng Anh Giao Tiếp Sớm",
    ma_slug: "tieng-anh-giao-tiep",
    nhom_ky_nang: "NGOAI_NGU",
    mo_ta: "Gia sư phát âm chuẩn, kích hoạt phản xạ ngôn ngữ tự nhiên thông qua bài hát, flashcard và trò chơi tương tác."
  },
  {
    id: 3,
    ten: "Kèm Toán Tư Duy & Tiếng Việt",
    ma_slug: "toan-tieng-viet",
    nhom_ky_nang: "HOC_VAN",
    mo_ta: "Phương pháp học thông qua hình khối, kể chuyện và rèn chữ đẹp giúp bé chuẩn bị hành trang vững chắc vào lớp 1."
  },
  {
    id: 4,
    ten: "Huấn Luyện Bơi Lội & Cứu Hộ",
    ma_slug: "boi-loi-an-toan",
    nhom_ky_nang: "THE_THAO",
    mo_ta: "Giáo viên thể chất hướng dẫn kỹ năng sinh tồn dưới nước, phòng chống đuối nước và rèn luyện thể lực dẻo dai."
  },
  {
    id: 5,
    ten: "Năng Khiếu Đàn Piano & Âm Nhạc",
    ma_slug: "dan-piano-am-nhac",
    nhom_ky_nang: "NANG_KHIEU",
    mo_ta: "Dạy xướng âm, bấm phím đàn piano và cảm thụ âm nhạc nuôi dưỡng tâm hồn và sự tập trung của trẻ."
  },
  {
    id: 6,
    ten: "Mỹ Thuật Sáng Tạo & Vẽ Tranh",
    ma_slug: "my-thuat-ve-tranh",
    nhom_ky_nang: "NANG_KHIEU",
    mo_ta: "Khơi gợi óc tưởng tượng và khả năng phối màu qua các chất liệu sáp dầu, màu nước và thủ công tái chế."
  }
];

async function getCategories(): Promise<CategoriesResult> {
  const apiBase = (
    process.env.LARAVEL_API_URL || "http://127.0.0.1:8000"
  ).replace(/\/+$/, "");

  try {
    const response = await fetch(`${apiBase}/api/skills/categories`, {
      cache: "no-store",
      next: { revalidate: 0 }
    });

    if (!response.ok) {
      return { count: defaultCategories.length, data: defaultCategories, error: false };
    }

    const result = (await response.json()) as {
      count?: number;
      data?: SkillCategory[];
    };

    const data =
      Array.isArray(result.data) && result.data.length > 0
        ? result.data
        : defaultCategories;

    return {
      count: data.length,
      data,
      error: false
    };
  } catch {
    return {
      count: defaultCategories.length,
      data: defaultCategories,
      error: false
    };
  }
}

export default async function Home() {
  const result = await getCategories();

  return (
    <main className="min-h-screen bg-slate-50 text-slate-800">
      {/* HERO SECTION */}
      <section className="relative overflow-hidden bg-gradient-to-b from-teal-50/70 via-slate-50 to-slate-50 pt-12 pb-20 border-b border-slate-200">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            {/* Cột trái: Tiêu đề & Kêu gọi hành động */}
            <div className="lg:col-span-7 space-y-6">
              <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-teal-100/70 text-teal-800 text-sm font-bold border border-teal-200">
                <ShieldCheck className="w-4 h-4 text-teal-700" />
                100% Bảo mẫu & Gia sư xác thực CCCD & Bằng Sư Phạm
              </div>

              <h1 className="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-[1.15]">
                Để mỗi ngày của trẻ là một ngày{" "}
                <span className="text-teal-600 underline decoration-teal-300 decoration-wavy">
                  lớn khôn an toàn.
                </span>
              </h1>

              <p className="text-lg sm:text-xl text-slate-600 leading-relaxed max-w-2xl">
                Nền tảng kết nối Phụ huynh với Người giữ trẻ, Gia sư kỹ năng và Huấn luyện viên thể chất. Minh bạch lý lịch, bảo vệ quyền lợi bằng hợp đồng điện tử và nhật ký ca làm trực tiếp.
              </p>

              {/* Nhóm nút chính to bản chuẩn WCAG AAA */}
              <div className="flex flex-wrap gap-4 pt-2">
                <Link
                  href="/parent/search"
                  className="h-14 px-8 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base sm:text-lg shadow-md hover:shadow-lg transition flex items-center gap-2"
                >
                  <Search className="w-5 h-5" />
                  Tìm Người Giữ Trẻ Ngay
                </Link>

                <Link
                  href="/caregiver/requests"
                  className="h-14 px-8 rounded-2xl bg-white hover:bg-slate-100 text-slate-800 border-2 border-slate-300 font-bold text-base sm:text-lg transition flex items-center gap-2"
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

            {/* Cột phải: Thẻ demo hồ sơ nổi bật */}
            <div className="lg:col-span-5">
              <div className="rounded-3xl bg-white p-7 sm:p-8 border-2 border-slate-200 shadow-xl space-y-6">
                <div className="flex items-center justify-between">
                  <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    <ShieldCheck className="w-4 h-4 text-blue-600" />
                    Hồ sơ tiêu biểu tuần
                  </span>
                  <div className="flex items-center gap-1 text-amber-500 font-black text-sm">
                    <Star className="w-4 h-4 fill-amber-400 text-amber-400" />
                    4.9 (46 nhận xét)
                  </div>
                </div>

                <div className="flex items-center gap-4">
                  <div className="w-18 h-18 rounded-2xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-5xl shrink-0 shadow-inner">
                    👩‍🏫
                  </div>
                  <div>
                    <h2 className="text-xl font-bold text-slate-900">
                      Cô Nguyễn Thị Thu Hà
                    </h2>
                    <p className="text-xs text-slate-500 font-medium">
                      5 năm kinh nghiệm mầm non • Thảo Điền, TP. Thủ Đức
                    </p>
                    <span className="inline-block mt-1 text-xs font-bold text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded border border-emerald-200">
                      Cử nhân ĐH Sư Phạm TP.HCM
                    </span>
                  </div>
                </div>

                <p className="text-sm text-slate-600 leading-relaxed italic">
                  &quot;Tôi luôn ưu tiên an toàn, thấu hiểu tâm lý trẻ và hướng dẫn các phương pháp rèn luyện tự lập theo khoa học.&quot;
                </p>

                <div className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                  <div>
                    <span className="text-xs text-slate-400 block font-semibold">
                      Đơn giá giờ
                    </span>
                    <span className="text-2xl font-black text-orange-600">
                      120.000 đ
                    </span>
                    <span className="text-xs text-slate-500 font-semibold"> / giờ</span>
                  </div>
                  <Link
                    href="/parent/booking?caregiverId=1"
                    className="h-11 px-5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-xs transition flex items-center gap-1.5"
                  >
                    <CalendarCheck className="w-4 h-4" />
                    Đặt lịch ngay
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* QUICK LAUNCH TIỆN ÍCH DÀNH CHO CẢ 2 PHÂN HỆ */}
      <section className="py-16 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div className="text-center max-w-3xl mx-auto mb-12">
          <span className="text-xs font-extrabold uppercase tracking-widest text-teal-700 bg-teal-50 px-3 py-1 rounded-full border border-teal-200">
            Hệ sinh thái tính năng
          </span>
          <h2 className="mt-3 text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Trải Nghiệm Toàn Diện Cho Gia Đình & Người Giữ Trẻ
          </h2>
          <p className="mt-3 text-base text-slate-600">
            Dễ dàng truy cập nhanh các màn hình chức năng đã được xây dựng theo chuẩn trải nghiệm người dùng cao cấp.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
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
                href="/parent/booking"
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
                href="/caregiver/requests"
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
                href="/caregiver/parent-child/1"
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
        </div>
      </section>

      {/* DANH MỤC KỸ NĂNG TÍCH HỢP LARAVEL API */}
      <section className="py-16 bg-white border-t border-slate-200">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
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
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            {result.data.map((cat, idx) => (
              <div
                key={cat.id}
                className="p-6 rounded-3xl bg-slate-50 border border-slate-200 hover:border-teal-300 hover:shadow-md transition group"
              >
                <span className="w-10 h-10 rounded-xl bg-teal-100/70 text-teal-800 text-sm font-bold flex items-center justify-center mb-4">
                  0{idx + 1}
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
          </div>
        </div>
      </section>
    </main>
  );
}
