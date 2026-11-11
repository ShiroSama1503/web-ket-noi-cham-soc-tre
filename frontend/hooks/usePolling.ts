"use client";

import { useEffect, useRef } from "react";

/**
 * Gọi `fn` mỗi `intervalMs` (07 §2.3 A) — tạm dừng khi tab ẩn, gọi lại ngay khi tab hiện lại,
 * dừng khi unmount. Đây là POLLING (không phải realtime).
 */
export function usePolling(fn: () => void | Promise<void>, intervalMs: number, enabled = true) {
  const ref = useRef(fn);
  useEffect(() => {
    ref.current = fn;
  });

  useEffect(() => {
    if (!enabled) return;
    let timer: ReturnType<typeof setInterval> | undefined;
    const chay = () => void ref.current();
    const batDau = () => {
      if (timer === undefined) timer = setInterval(chay, intervalMs);
    };
    const dung = () => {
      if (timer !== undefined) clearInterval(timer);
      timer = undefined;
    };
    const doiTrangThai = () => {
      if (document.hidden) dung();
      else {
        chay();
        batDau();
      }
    };
    if (!document.hidden) batDau();
    document.addEventListener("visibilitychange", doiTrangThai);
    return () => {
      dung();
      document.removeEventListener("visibilitychange", doiTrangThai);
    };
  }, [intervalMs, enabled]);
}
