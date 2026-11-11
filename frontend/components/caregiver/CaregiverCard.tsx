import { MapPin, Star } from "lucide-react";
import Link from "next/link";
import { Avatar } from "@/components/ui/Avatar";
import { buttonClass } from "@/components/ui/Button";
import { SkillTag } from "@/components/ui/Badge";
import { Money } from "@/components/ui/Money";
import { DON_VI_TINH } from "@/lib/labels";
import type { CaregiverCard as Card } from "@/lib/types";
import { ScheduleMatchBadge } from "./ScheduleMatchBadge";

/** Thẻ kết quả tìm kiếm (05 §6.1). */
export function CaregiverCard({ c, href, chonSoSanh, onSoSanh, khoaSoSanh }: { c: Card; href: string; chonSoSanh: boolean; onSoSanh: (v: boolean) => void; khoaSoSanh: boolean }) {
  const goiRe = [...c.pricing_packages].sort((a, b) => a.don_gia - b.don_gia)[0];
  const gia = c.hourly_rate ?? goiRe?.don_gia ?? null;
  const hauTo = c.hourly_rate != null ? "/giờ" : goiRe ? DON_VI_TINH[goiRe.don_vi_tinh].hauTo : undefined;
  const khuVuc = [c.ten_phuong_xa, c.ten_tinh_thanh].filter(Boolean).join(", ");

  return (
    <article className="flex h-full flex-col gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:shadow-md">
      <div className="flex gap-4">
        <Avatar name={c.ho_ten} src={c.anh_dai_dien_url} verified={c.trang_thai_kyc === "VERIFIED"} />
        <div className="min-w-0 flex-1">
          <h2 className="truncate text-xl">{c.ho_ten}</h2>
          <p className="text-sm text-slate-600">{c.kinh_nghiem_nam} năm kinh nghiệm</p>
          <p className="mt-1 flex items-center gap-1 text-sm font-medium text-slate-700">
            <Star aria-hidden className="size-4 fill-amber-400 text-amber-400" />
            {c.so_luot_danh_gia > 0 ? `${c.diem_danh_gia_tb.toFixed(1)} ★ (${c.so_luot_danh_gia} nhận xét)` : "Chưa có đánh giá"}
          </p>
        </div>
      </div>

      {khuVuc && <p className="flex items-center gap-1.5 text-sm text-slate-600"><MapPin aria-hidden className="size-4 shrink-0" />{khuVuc}</p>}
      {c.gioi_thieu && <p className="line-clamp-2 text-slate-700">{c.gioi_thieu}</p>}

      {c.skills.length > 0 && (
        <div className="flex flex-wrap gap-2">
          {c.skills.slice(0, 3).map((s) => <SkillTag key={s.skill_id}>{s.ten}</SkillTag>)}
          {c.skills.length > 3 && <span className="self-center text-sm text-slate-500">+{c.skills.length - 3}</span>}
        </div>
      )}

      {c.schedule_chips.length > 0 && (
        <p className="text-sm text-slate-700"><span className="font-semibold">Lịch làm việc: </span>{c.schedule_chips.join(" · ")}</p>
      )}
      {c.schedule_match && <ScheduleMatchBadge match={c.schedule_match} />}
      {c.trang_thai_nhan_viec === "TAM_NGUNG" && (
        <p className="w-fit rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-600">Tạm ngưng nhận việc</p>
      )}

      <div className="mt-auto flex flex-col gap-3 border-t border-slate-100 pt-4">
        <p className="text-slate-700">Đơn giá từ <Money value={gia} hauTo={hauTo} className="text-lg" /></p>
        <div className="flex flex-wrap items-center gap-3">
          <label className="flex h-12 shrink-0 whitespace-nowrap cursor-pointer items-center gap-2 rounded-xl border-2 border-slate-200 px-3 font-semibold text-slate-700 has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50 has-[:disabled]:opacity-50">
            <input type="checkbox" className="size-5 accent-teal-600" checked={chonSoSanh} disabled={khoaSoSanh && !chonSoSanh} onChange={(e) => onSoSanh(e.target.checked)} />
            So sánh
          </label>
          <Link href={href} className={buttonClass("primary", "md", "h-auto min-h-12 min-w-48 flex-1 px-3 py-2 text-center leading-tight")}>Xem Hồ Sơ & Lịch Làm Việc</Link>
        </div>
      </div>
    </article>
  );
}
