import Link from "next/link";
import { connection } from "next/server";
import { Skeleton } from "@/components/ui/States";
import { NHOM_KY_NANG } from "@/lib/labels";
import { getSkillCategories } from "@/lib/public-data";

/** 05 §5.1 mục 3 — GET /skills/categories (timeout 4s, cache 5 phút). */
export async function SkillCategories() {
  await connection();
  const ds = await getSkillCategories().catch(() => null);

  if (ds === null) {
    return <p role="alert" className="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-800">Chưa tải được danh mục kỹ năng. Vui lòng thử lại sau.</p>;
  }
  if (ds.length === 0) {
    return <p className="rounded-2xl bg-white p-5 text-slate-600">Chưa có danh mục kỹ năng hoạt động.</p>;
  }

  return (
    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {ds.map((k, i) => (
        <li key={k.id}>
          <Link
            href={`/parent/search?skill_id=${k.id}`}
            className="group flex h-full flex-col gap-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-md"
          >
            <span className="flex items-center justify-between">
              <span className="text-2xl font-bold text-teal-600">{String(i + 1).padStart(2, "0")}</span>
              <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{NHOM_KY_NANG[k.nhom_ky_nang]}</span>
            </span>
            <span className="text-xl font-bold text-slate-900">{k.ten}</span>
            {k.mo_ta && <span className="flex-1 text-slate-600">{k.mo_ta}</span>}
            <span className="mt-2 font-semibold text-teal-700 group-hover:underline">Tìm bảo mẫu kỹ năng này →</span>
          </Link>
        </li>
      ))}
    </ul>
  );
}

export function SkillCategoriesSkeleton() {
  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {[0, 1, 2].map((i) => <Skeleton key={i} className="h-44 rounded-3xl" />)}
    </div>
  );
}
