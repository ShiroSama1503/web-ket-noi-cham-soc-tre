import {
  BadgeCheck, Baby, CalendarCheck, CalendarDays, CircleCheck, ClipboardList, Coins, FileCheck, MessageCircle,
  NotebookPen, Search, ShieldCheck, Star, UsersRound, type LucideIcon,
} from "lucide-react";
import Link from "next/link";
import { Suspense } from "react";
import { FeaturedCaregivers, FeaturedCaregiversSkeleton } from "@/components/home/FeaturedCaregivers";
import { SkillCategories, SkillCategoriesSkeleton } from "@/components/home/SkillCategories";
import { LinkButton } from "@/components/ui/Button";
import { ScrollReveal } from "@/components/ui/ScrollReveal";
import { cn } from "@/components/ui/cn";

/** 05 §5.1 */
export default function HomePage() {
  return (
    <>
      {/* 1. Hero */}
      <section id="gioi-thieu" className="relative overflow-hidden bg-[url('/home-hero.svg')] bg-cover bg-center">
        <div className="absolute inset-0 bg-gradient-to-b from-white/90 via-white/80 to-slate-50" />
        <div className="relative mx-auto grid max-w-7xl gap-10 px-4 pb-16 pt-20 sm:px-6 lg:grid-cols-[1.4fr_1fr] lg:items-center lg:pt-24">
          <div className="flex flex-col gap-6 animate-fade-in-up">
            <span className="inline-flex w-fit items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 ring-1 ring-blue-200">
              <ShieldCheck aria-hidden className="size-4" /> 100% Bảo mẫu & Gia sư xác thực CCCD & Bằng Sư Phạm
            </span>
            <h1 className="text-4xl leading-tight sm:text-5xl">
              Để mỗi ngày của trẻ là một ngày <span className="text-teal-600">lớn khôn an toàn.</span>
            </h1>
            <p className="max-w-xl text-lg text-slate-600">
              Tìm người giữ trẻ, gia sư đã xác minh; xem thời gian làm việc, đặt lịch một lần hoặc hàng tuần. CareNest giữ tiền an toàn đến khi ca hoàn thành.
            </p>
            <div className="flex flex-col gap-3 sm:flex-row">
              <LinkButton href="/parent/search" size="lg" icon={<Search aria-hidden className="size-5" />}>Tìm Người Giữ Trẻ Ngay</LinkButton>
              <LinkButton href="/caregiver" variant="secondary" size="lg">Kênh Người Giữ Trẻ →</LinkButton>
            </div>
            <ul className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:gap-x-6">
              {["Xác thực lý lịch tư pháp", "Cọc 30% giữ lịch qua VietQR", "Theo dõi ảnh nhật ký theo giờ"].map((t) => (
                <li key={t} className="inline-flex items-center gap-2 font-medium text-slate-700">
                  <CircleCheck aria-hidden className="size-5 text-green-600" /> {t}
                </li>
              ))}
            </ul>
          </div>
          <div className="rounded-3xl border border-slate-200 bg-white/95 p-6 shadow-lg animate-fade-in-up [animation-delay:150ms]">
            <p className="mb-4 flex items-center gap-2 text-xl font-bold text-slate-900">
              <BadgeCheck aria-hidden className="size-6 text-teal-600" /> Hồ sơ nổi bật
            </p>
            <Suspense fallback={<FeaturedCaregiversSkeleton />}>
              <FeaturedCaregivers />
            </Suspense>
          </div>
        </div>
      </section>

      {/* 2. Tính năng */}
      <section id="tinh-nang" className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
        <ScrollReveal className="mb-10 text-center">
          <span className="rounded-full bg-teal-50 px-4 py-1.5 text-sm font-semibold text-teal-700 ring-1 ring-teal-200">Hệ sinh thái tính năng</span>
          <h2 className="mt-4 text-3xl sm:text-4xl">Trải Nghiệm Toàn Diện Cho Gia Đình & Người Giữ Trẻ</h2>
        </ScrollReveal>
        <div className="grid gap-6 lg:grid-cols-2">
          <ScrollReveal>
            <FeatureCard
              tone="teal"
              tieuDe="Phân Hệ Phụ Huynh"
              icon={UsersRound}
              muc={[
                { icon: Search, ten: "Tìm kiếm & Bộ lọc", moTa: "Lọc theo khu vực, kỹ năng, giá và thời gian rảnh." },
                { icon: Baby, ten: "Hồ sơ trẻ nhỏ", moTa: "Lưu dị ứng, bệnh nền, sở thích để người giữ trẻ nắm rõ." },
                { icon: CalendarCheck, ten: "Đặt lịch & Cọc VietQR", moTa: "Đặt một lần hoặc hàng tuần, cọc 30% giữ chỗ." },
                { icon: NotebookPen, ten: "Nhật ký hoạt động", moTa: "Ảnh và ghi chú theo giờ trong suốt ca làm." },
                { icon: MessageCircle, ten: "Tin nhắn trao đổi", moTa: "Trò chuyện trực tiếp với người giữ trẻ." },
                { icon: Star, ten: "Đánh giá & Phản hồi", moTa: "Đánh giá sau mỗi hợp đồng đã hoàn thành." },
              ]}
            />
          </ScrollReveal>
          <ScrollReveal delay={120}>
            <FeatureCard
              tone="emerald"
              tieuDe="Phân Hệ Người Giữ Trẻ"
              icon={BadgeCheck}
              muc={[
                { icon: ClipboardList, ten: "Yêu cầu đặt lịch", moTa: "Xem, nhận hoặc từ chối yêu cầu từ phụ huynh." },
                { icon: CalendarDays, ten: "Lịch thông minh", moTa: "Khai báo giờ làm việc, ngày nghỉ, xem lịch thực tế." },
                { icon: Baby, ten: "Hồ sơ Phụ huynh & Bé", moTa: "Thông tin bé và lưu ý y tế cho từng ca." },
                { icon: NotebookPen, ten: "Cập nhật nhật ký ca làm", moTa: "Gửi ảnh và ghi chú nhanh từ điện thoại." },
                { icon: Coins, ten: "Quản lý thu nhập", moTa: "Theo dõi ví, sao kê và rút tiền về ngân hàng." },
                { icon: FileCheck, ten: "Đăng ký KYC & Bằng cấp", moTa: "Tải CCCD, bằng cấp để được xác thực hồ sơ." },
              ]}
            />
          </ScrollReveal>
        </div>
      </section>

      {/* 3. Danh mục kỹ năng */}
      <section id="ky-nang" className="bg-white py-16">
        <div className="mx-auto max-w-7xl px-4 sm:px-6">
          <ScrollReveal className="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <p className="font-semibold text-orange-600">Đa dạng lĩnh vực</p>
              <h2 className="mt-1 text-3xl sm:text-4xl">Danh Mục Kỹ Năng & Dịch Vụ</h2>
            </div>
            <Link href="/parent/search" className="font-semibold text-teal-700 hover:underline">Xem tất cả người giữ trẻ →</Link>
          </ScrollReveal>
          <Suspense fallback={<SkillCategoriesSkeleton />}>
            <SkillCategories />
          </Suspense>
        </div>
      </section>
    </>
  );
}

interface Muc { icon: LucideIcon; ten: string; moTa: string }

function FeatureCard({ tone, tieuDe, icon: Icon, muc }: { tone: "teal" | "emerald"; tieuDe: string; icon: LucideIcon; muc: Muc[] }) {
  const mau = tone === "teal" ? { nen: "bg-teal-600", nhat: "bg-teal-50 text-teal-700" } : { nen: "bg-emerald-600", nhat: "bg-emerald-50 text-emerald-700" };
  return (
    <div className="h-full rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
      <div className="mb-6 flex items-center gap-3">
        <span className={cn("grid size-12 place-items-center rounded-2xl text-white", mau.nen)}><Icon aria-hidden className="size-6" /></span>
        <h3 className="text-2xl">{tieuDe}</h3>
      </div>
      <ul className="grid gap-4 sm:grid-cols-2">
        {muc.map((m) => (
          <li key={m.ten} className="flex gap-3">
            <span className={cn("grid size-10 shrink-0 place-items-center rounded-xl", mau.nhat)}><m.icon aria-hidden className="size-5" /></span>
            <span>
              <span className="block font-bold text-slate-900">{m.ten}</span>
              <span className="text-sm text-slate-600">{m.moTa}</span>
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}
