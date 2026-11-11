import { MapPin, Star } from "lucide-react";
import Link from "next/link";
import { connection } from "next/server";
import { KycBadge } from "@/components/ui/Badge";
import { Money } from "@/components/ui/Money";
import { Skeleton } from "@/components/ui/States";
import { initials } from "@/lib/format";
import { getFeaturedCaregivers } from "@/lib/public-data";

/** Thẻ "Hồ sơ nổi bật" — dữ liệu thật, 1–3 người điểm cao nhất (05 §5.1). */
export async function FeaturedCaregivers() {
  await connection();
  const ds = await getFeaturedCaregivers().catch(() => null);

  if (!ds || ds.length === 0) {
    return <p className="rounded-2xl bg-slate-50 p-5 text-slate-600">Hồ sơ người giữ trẻ sẽ xuất hiện khi dữ liệu đã được phê duyệt.</p>;
  }

  return (
    <ul className="flex flex-col gap-3">
      {ds.map((c) => (
        <li key={c.id}>
          <Link href={`/parent/caregiver/${c.id}`} className="flex gap-4 rounded-2xl border border-slate-200 p-4 transition-all hover:border-teal-300 hover:shadow-md">
            <span className="grid size-14 shrink-0 place-items-center rounded-2xl bg-teal-100 text-lg font-bold text-teal-800">{initials(c.ho_ten)}</span>
            <div className="min-w-0 flex-1">
              <p className="truncate text-lg font-bold text-slate-900">{c.ho_ten}</p>
              <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                <span className="inline-flex items-center gap-1">
                  <Star aria-hidden className="size-4 fill-amber-400 text-amber-400" />
                  {c.so_luot_danh_gia > 0 ? `${c.diem_danh_gia_tb.toFixed(1)} (${c.so_luot_danh_gia})` : "Mới"}
                </span>
                {c.ten_tinh_thanh && (
                  <span className="inline-flex items-center gap-1"><MapPin aria-hidden className="size-4" />{c.ten_tinh_thanh}</span>
                )}
              </p>
              <div className="mt-2 flex flex-wrap items-center justify-between gap-2">
                <KycBadge />
                {c.hourly_rate != null && <Money value={c.hourly_rate} hauTo="/giờ" />}
              </div>
            </div>
          </Link>
        </li>
      ))}
    </ul>
  );
}

export function FeaturedCaregiversSkeleton() {
  return (
    <div className="flex flex-col gap-3">
      {[0, 1, 2].map((i) => <Skeleton key={i} className="h-28" />)}
    </div>
  );
}
