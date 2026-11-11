import "server-only";

/**
 * Dữ liệu công khai dùng ở Server Components, cache 5 phút (05 §5.1).
 * Lỗi được ném ra (không cache) — nơi gọi hiển thị trạng thái lỗi.
 */
import { cacheLife } from "next/cache";
import { laravelUrl } from "./api-server";
import type { CaregiverCard, Listed, Paginated, SkillCategory } from "./types";

async function layCongKhai<T>(path: string, timeoutMs: number): Promise<T> {
  const res = await fetch(laravelUrl(path), { headers: { Accept: "application/json" }, signal: AbortSignal.timeout(timeoutMs) });
  if (!res.ok) throw new Error(`Laravel trả ${res.status} cho ${path}`);
  return (await res.json()) as T;
}

export async function getSkillCategories(): Promise<SkillCategory[]> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 300, expire: 3600 });
  return (await layCongKhai<Listed<SkillCategory>>("skills/categories", 4_000)).data;
}

export async function getFeaturedCaregivers(): Promise<CaregiverCard[]> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 300, expire: 3600 });
  return (await layCongKhai<Paginated<CaregiverCard>>("caregivers?per_page=3", 4_000)).data;
}
