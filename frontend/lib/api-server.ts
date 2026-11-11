import "server-only";

/**
 * Gọi Laravel TRỰC TIẾP từ Server Components / Route Handlers (01 §4.1 bước 5).
 * Đọc token từ cookie httpOnly. Chỉ chạy phía server — LARAVEL_API_URL không lộ ra trình duyệt.
 */
import { cookies } from "next/headers";
import { COOKIE_TOKEN } from "./session";
import type { ApiErrorBody } from "./types";

export function laravelUrl(path: string): string {
  const goc = (process.env.LARAVEL_API_URL ?? "http://127.0.0.1:8000").replace(/\/$/, "");
  return `${goc}/api/${path.replace(/^\//, "")}`;
}

export class ServerApiError extends Error {
  constructor(readonly status: number, readonly body: ApiErrorBody | null) {
    super(body?.message ?? `Laravel trả ${status}`);
  }
}

export async function serverFetch<T>(path: string, opts: { timeoutMs?: number; auth?: boolean } = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: "application/json" };

  if (opts.auth !== false) {
    const token = (await cookies()).get(COOKIE_TOKEN)?.value;
    if (token) headers.Authorization = `Bearer ${token}`;
  }

  const res = await fetch(laravelUrl(path), {
    headers,
    signal: AbortSignal.timeout(opts.timeoutMs ?? 8_000),
    cache: "no-store",
  });
  const body = await res.json().catch(() => null);

  if (!res.ok) throw new ServerApiError(res.status, body);

  return body as T;
}
