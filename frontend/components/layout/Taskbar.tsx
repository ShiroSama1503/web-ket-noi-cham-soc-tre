import { cookies } from "next/headers";
import { serverFetch } from "@/lib/api-server";
import { COOKIE_TOKEN } from "@/lib/session";
import type { User } from "@/lib/types";
import { AppTaskbar } from "./AppTaskbar";

/** Server: đọc cookie → lấy user hiện tại (tên, số thông báo chưa đọc). Lỗi / hết phiên → coi như khách. */
export async function Taskbar() {
  const token = (await cookies()).get(COOKIE_TOKEN)?.value;
  let user: User | null = null;
  if (token) {
    user = await serverFetch<{ data: { user: User } }>("auth/me", { timeoutMs: 5_000 })
      .then((r) => r.data.user)
      .catch(() => null);
  }
  return <AppTaskbar user={user} />;
}

export function TaskbarFallback() {
  return <aside aria-hidden className="fixed inset-y-0 left-0 z-40 hidden w-[88px] border-r border-slate-200 bg-white/95 md:block" />;
}
