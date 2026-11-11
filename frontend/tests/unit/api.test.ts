import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ApiError, apiFetch, THONG_BAO_LOI_MANG } from "@/lib/api";

const replace = vi.fn();

beforeEach(() => {
  Object.defineProperty(window, "location", {
    configurable: true,
    value: { origin: "http://localhost:3000", pathname: "/parent/bookings", search: "?tab=lich-su", replace },
  });
});
afterEach(() => {
  vi.unstubAllGlobals();
  replace.mockReset();
});

describe("apiFetch (08 §5)", () => {
  it("gọi qua proxy /api/backend và gắn query", async () => {
    const fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ data: [] }), { status: 200 }));
    vi.stubGlobal("fetch", fetch);
    await apiFetch("caregivers", { query: { page: 2, search: "", skill_id: null } });
    expect(String(fetch.mock.calls[0][0])).toBe("http://localhost:3000/api/backend/caregivers?page=2");
  });

  it("401 → xóa phiên (DELETE /api/session) rồi về đăng nhập kèm redirect", async () => {
    const fetch = vi.fn()
      .mockResolvedValueOnce(new Response(JSON.stringify({ message: "Unauthenticated." }), { status: 401 }))
      .mockResolvedValueOnce(new Response("{}", { status: 200 }));
    vi.stubGlobal("fetch", fetch);
    await expect(apiFetch("auth/me")).rejects.toBeInstanceOf(ApiError);
    expect(fetch.mock.calls[1][0]).toBe("/api/session");
    expect(fetch.mock.calls[1][1]).toMatchObject({ method: "DELETE" });
    expect(replace).toHaveBeenCalledWith("/auth/login?redirect=%2Fparent%2Fbookings%3Ftab%3Dlich-su");
  });

  it("skipAuthRedirect không chuyển trang (form đăng nhập)", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response(JSON.stringify({ message: "x" }), { status: 401 })));
    await expect(apiFetch("auth/register", { body: {}, skipAuthRedirect: true })).rejects.toBeInstanceOf(ApiError);
    expect(replace).not.toHaveBeenCalled();
  });

  it("lỗi mạng → ApiError status 0 với thông báo tiếng Việt", async () => {
    vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new TypeError("Failed to fetch")));
    const e = (await apiFetch("health").catch((x: unknown) => x)) as ApiError;
    expect(e).toBeInstanceOf(ApiError);
    expect(e.isNetwork).toBe(true);
    expect(e.message).toBe(THONG_BAO_LOI_MANG);
  });

  it("422 → đọc lỗi từng trường", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response(JSON.stringify({ message: "Dữ liệu chưa hợp lệ.", errors: { email: ["Email đã được đăng ký."] } }), { status: 422 })));
    const e = (await apiFetch("auth/register", { body: {} }).catch((x: unknown) => x)) as ApiError;
    expect(e.status).toBe(422);
    expect(e.field("email")).toBe("Email đã được đăng ký.");
  });
});
