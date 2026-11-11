"use client";

import { useSyncExternalStore } from "react";

/** Giờ hiện tại (ms), cập nhật mỗi `intervalMs`. Server/prerender trả null — không đọc giờ khi render tĩnh. */
export function useNow(intervalMs = 60_000): number | null {
  return useSyncExternalStore(
    (cb) => {
      const t = setInterval(cb, intervalMs);
      return () => clearInterval(t);
    },
    () => Math.floor(Date.now() / intervalMs) * intervalMs,
    () => null,
  );
}
