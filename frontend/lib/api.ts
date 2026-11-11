/**
 * Helper DUY NHẤT để gọi API từ trình duyệt (01 §8, 05 §4.3).
 * Mọi request đi qua proxy Next.js `/api/backend/<path>` — proxy đọc cookie httpOnly và gắn Bearer token.
 * - Timeout 20 giây.
 * - 401 → xóa phiên, về /auth/login?redirect=<trang hiện tại>.
 * - Lỗi mạng → thông báo tiếng Việt, không hiển thị như danh sách rỗng.
 */
import type { ApiErrorBody } from "./types";

export const THONG_BAO_LOI_MANG =
  "Không kết nối được máy chủ. Vui lòng kiểm tra backend đang chạy hoặc kết nối mạng, rồi thử lại.";
export const THONG_BAO_LOI_HE_THONG = "Hệ thống đang gặp sự cố, vui lòng thử lại.";

const TIMEOUT_MS = 20_000;

export class ApiError extends Error {
  readonly status: number;
  readonly code?: string;
  readonly errors: Record<string, string[]>;
  readonly body: ApiErrorBody | null;

  constructor(status: number, body: ApiErrorBody | null, fallback: string) {
    super(body?.message || fallback);
    this.name = "ApiError";
    this.status = status;
    this.code = body?.code;
    this.errors = body?.errors ?? {};
    this.body = body;
  }

  /** Lỗi đầu tiên của 1 trường (hiển thị dưới ô nhập). */
  field(name: string): string | undefined {
    return this.errors[name]?.[0];
  }

  get isNetwork(): boolean {
    return this.status === 0;
  }
}

type Body = Record<string, unknown> | unknown[] | FormData;

export interface ApiOptions {
  method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
  body?: Body;
  query?: Record<string, string | number | boolean | null | undefined>;
  signal?: AbortSignal;
  /** Không tự chuyển về trang đăng nhập khi 401 (VD form đăng nhập). */
  skipAuthRedirect?: boolean;
}

export async function apiFetch<T>(path: string, opts: ApiOptions = {}): Promise<T> {
  const url = new URL(`/api/backend/${path.replace(/^\//, "")}`, window.location.origin);
  for (const [k, v] of Object.entries(opts.query ?? {})) {
    if (v !== undefined && v !== null && v !== "") url.searchParams.set(k, String(v));
  }

  const laForm = opts.body instanceof FormData;
  const timeout = AbortSignal.timeout(TIMEOUT_MS);
  const signal = opts.signal ? AbortSignal.any([opts.signal, timeout]) : timeout;

  let res: Response;
  try {
    res = await fetch(url, {
      method: opts.method ?? (opts.body ? "POST" : "GET"),
      headers: { Accept: "application/json", ...(opts.body && !laForm ? { "Content-Type": "application/json" } : {}) },
      body: opts.body ? (laForm ? (opts.body as FormData) : JSON.stringify(opts.body)) : undefined,
      signal,
      credentials: "same-origin",
    });
  } catch (e) {
    if (opts.signal?.aborted) throw e; // người dùng hủy — để nơi gọi tự bỏ qua
    throw new ApiError(0, null, THONG_BAO_LOI_MANG);
  }

  const body = await res.json().catch(() => null);

  if (res.status === 401 && !opts.skipAuthRedirect) {
    await fetch("/api/session", { method: "DELETE" }).catch(() => undefined);
    const quay = window.location.pathname + window.location.search;
    window.location.replace(`/auth/login?redirect=${encodeURIComponent(quay)}`);
  }

  if (!res.ok) {
    throw new ApiError(res.status, body as ApiErrorBody | null, res.status >= 500 ? THONG_BAO_LOI_HE_THONG : "Yêu cầu không thành công.");
  }

  return body as T;
}

/**
 * Upload multipart có tiến trình (XHR — fetch chưa báo tiến trình upload). Cùng quy ước lỗi với apiFetch.
 * `onProgress` nhận 0–100.
 */
export function apiUpload<T>(path: string, form: FormData, onProgress?: (pct: number) => void): Promise<T> {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", `/api/backend/${path.replace(/^\//, "")}`);
    xhr.setRequestHeader("Accept", "application/json");
    xhr.timeout = 120_000;
    xhr.upload.onprogress = (e) => e.lengthComputable && onProgress?.(Math.round((e.loaded / e.total) * 100));
    xhr.onload = () => {
      let body: unknown = null;
      try {
        body = JSON.parse(xhr.responseText);
      } catch {
        /* không phải JSON */
      }
      if (xhr.status === 401) {
        void fetch("/api/session", { method: "DELETE" }).finally(() =>
          window.location.replace(`/auth/login?redirect=${encodeURIComponent(window.location.pathname)}`),
        );
      }
      if (xhr.status >= 200 && xhr.status < 300) resolve(body as T);
      else reject(new ApiError(xhr.status, body as ApiErrorBody | null, xhr.status >= 500 ? THONG_BAO_LOI_HE_THONG : "Yêu cầu không thành công."));
    };
    xhr.onerror = () => reject(new ApiError(0, null, THONG_BAO_LOI_MANG));
    xhr.ontimeout = () => reject(new ApiError(0, null, THONG_BAO_LOI_MANG));
    xhr.send(form);
  });
}
