import { describe, expect, it } from "vitest";
import { coNeed, docNeed, khungCan, needQuery, thuCan } from "@/lib/need";
import { redirectHopLe } from "@/lib/session";

describe("redirectHopLe — chống open-redirect, đúng phân hệ (05 §4.3)", () => {
  it("giữ redirect cùng phân hệ", () => expect(redirectHopLe("PHU_HUYNH", "/parent/bookings?id=3")).toBe("/parent/bookings?id=3"));
  it("sai phân hệ → trang chủ vai trò", () => expect(redirectHopLe("PHU_HUYNH", "/caregiver/kyc")).toBe("/parent/search"));
  it("chặn //evil.com và URL tuyệt đối", () => {
    expect(redirectHopLe("NGUOI_GIU_TRE", "//evil.com/caregiver")).toBe("/caregiver");
    expect(redirectHopLe("NGUOI_GIU_TRE", "https://evil.com/caregiver")).toBe("/caregiver");
  });
  it("chặn tiền tố giả (/parentx)", () => expect(redirectHopLe("PHU_HUYNH", "/parentx")).toBe("/parent/search"));
});

describe("need — Tôi cần người vào…", () => {
  it("đọc & ghi URL", () => {
    const n = docNeed(new URLSearchParams("need_days=4,2,9&need_part=TOI&free_only=1"));
    expect(n).toEqual({ days: [2, 4], part: "TOI", from: null, to: null, freeOnly: true });
    expect(needQuery(n)).toBe("need_days=2%2C4&need_part=TOI&free_only=1");
  });
  it("giờ cụ thể → khung phút; chỉ chọn buổi → cả tuần", () => {
    const n = docNeed(new URLSearchParams("need_from=18:00&need_to=21:30"));
    expect(khungCan(n)).toEqual([1080, 1290]);
    expect(thuCan(n)).toEqual([1, 2, 3, 4, 5, 6, 7]);
    expect(coNeed(docNeed(new URLSearchParams("")))).toBe(false);
  });
});
