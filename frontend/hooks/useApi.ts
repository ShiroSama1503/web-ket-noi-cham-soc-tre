"use client";

import { useCallback, useEffect, useState } from "react";
import { ApiError, apiFetch, type ApiOptions } from "@/lib/api";

/**
 * GET dữ liệu cho màn hình (05 §8): trả `data` / `error` / `loading`, `reload()` và `setData` để cập nhật
 * ngay sau mutation. `path = null` → chưa tải.
 */
export function useApi<T>(path: string | null, query?: ApiOptions["query"]) {
  const khoaQuery = JSON.stringify(query ?? {});
  const [lan, setLan] = useState(0);
  const key = path === null ? null : `${path}?${khoaQuery}#${lan}`;
  const [kq, setKq] = useState<{ key: string; data?: T; error?: string; at?: number } | null>(null);

  useEffect(() => {
    if (path === null || key === null) return;
    const ac = new AbortController();
    apiFetch<T>(path, { query: JSON.parse(khoaQuery), signal: ac.signal })
      .then((data) => setKq({ key, data, at: Date.now() }))
      .catch((e) => {
        if (!ac.signal.aborted) setKq({ key, error: e instanceof ApiError ? e.message : "Không tải được dữ liệu." });
      });
    return () => ac.abort();
  }, [path, khoaQuery, key]);

  const reload = useCallback(() => setLan((n) => n + 1), []);
  const setData = useCallback((sua: T | ((cu: T) => T)) => {
    setKq((k) => (k && k.data !== undefined ? { ...k, data: typeof sua === "function" ? (sua as (cu: T) => T)(k.data) : sua } : k));
  }, []);

  // Giữ dữ liệu cũ khi đang tải lại (tránh nháy trắng); `loading` chỉ true khi chưa có gì.
  const hienTai = kq?.key === key;
  return {
    data: kq?.data,
    error: hienTai ? kq?.error : undefined,
    loading: path !== null && !hienTai && kq?.data === undefined,
    refreshing: path !== null && !hienTai,
    /** Thời điểm (ms) nhận dữ liệu gần nhất — để hiện "lần tải gần nhất". */
    loadedAt: kq?.at,
    reload,
    setData,
  };
}
