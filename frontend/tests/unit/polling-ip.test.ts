import { afterEach, describe, expect, it, vi } from "vitest";
import { act, createElement } from "react";
import { createRoot } from "react-dom/client";

import { usePolling } from "@/hooks/usePolling";
import { ipChuyenTiep } from "@/lib/client-ip";

(globalThis as { IS_REACT_ACT_ENVIRONMENT?: boolean }).IS_REACT_ACT_ENVIRONMENT = true;

afterEach(() => {
  vi.useRealTimers();
  vi.unstubAllEnvs();
});

describe("usePolling", () => {
  it("không gọi chồng khi lần trước chưa xong", async () => {
    vi.useFakeTimers();
    let xong: () => void = () => {};
    const fn = vi.fn(() => new Promise<void>((r) => { xong = r; }));

    const Comp = () => {
      usePolling(fn, 1000);
      return null;
    };
    const root = createRoot(document.createElement("div"));
    await act(async () => root.render(createElement(Comp)));

    await act(async () => { vi.advanceTimersByTime(1000); });
    expect(fn).toHaveBeenCalledTimes(1);

    // Request đầu chưa trả về: 3 nhịp tiếp theo bị bỏ qua.
    await act(async () => { vi.advanceTimersByTime(3000); });
    expect(fn).toHaveBeenCalledTimes(1);

    // Trả về xong thì nhịp kế tiếp được gọi lại.
    await act(async () => { xong(); });
    await act(async () => { vi.advanceTimersByTime(1000); });
    expect(fn).toHaveBeenCalledTimes(2);

    await act(async () => root.unmount());
  });
});

describe("ipChuyenTiep", () => {
  const h = new Headers({ "x-forwarded-for": "1.2.3.4" });

  it("mặc định không tin X-Forwarded-For do trình duyệt gửi", () => {
    vi.stubEnv("TRUST_FORWARDED_FOR", "");
    expect(ipChuyenTiep(h)).toBeNull();
  });

  it("chỉ chuyển tiếp khi đứng sau reverse proxy (TRUST_FORWARDED_FOR=1)", () => {
    vi.stubEnv("TRUST_FORWARDED_FOR", "1");
    expect(ipChuyenTiep(h)).toBe("1.2.3.4");
  });
});
