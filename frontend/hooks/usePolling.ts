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
    // Lần gọi trước chưa xong (mạng chậm) thì bỏ qua lượt này — tránh dồn nhiều request cùng lúc.
    let dangChay = false;
    const chay = async () => {
      if (dangChay) return;
      dangChay = true;
      try {
        await ref.current();
      } finally {
        dangChay = false;
      }
    };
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
        void chay();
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
