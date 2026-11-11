import { describe, expect, it } from "vitest";
import { addDays, formatDate, formatDateTime, formatMoney, formatRating, formatTime, initials, isoWeekday, tuoiHienThi } from "@/lib/format";

describe("format", () => {
  it("tiền 120.000 đ", () => {
    expect(formatMoney(120000)).toBe("120.000 đ");
    expect(formatMoney(0)).toBe("0 đ");
    expect(formatMoney(null)).toBe("—");
  });
  it("ngày giờ theo giờ Việt Nam bất kể offset đầu vào", () => {
    expect(formatDateTime("2026-11-20T01:00:00Z")).toBe("20/11/2026 08:00");
    expect(formatDate("2026-11-20")).toBe("20/11/2026");
    expect(formatTime("2026-11-20T18:30:00+07:00")).toBe("18:30");
  });
  it("điểm đánh giá", () => {
    expect(formatRating(4.85, 42)).toBe("4.8 ★ (42 nhận xét)");
    expect(formatRating(0, 0)).toBe("Chưa có đánh giá");
  });
  it("chữ cái đầu", () => expect(initials("Nguyễn Thị An")).toBe("NA"));
  it("cộng ngày & thứ ISO", () => {
    expect(addDays("2026-11-30", 1)).toBe("2026-12-01");
    expect(isoWeekday("2026-11-22")).toBe(7); // Chủ Nhật
    expect(isoWeekday("2026-11-23")).toBe(1);
  });
});

describe("tuoiHienThi — khớp TreNhoService", () => {
  it("chưa tới sinh nhật năm nay thì chưa thêm tuổi", () => {
    expect(tuoiHienThi("2021-12-01", "2026-11-11")).toBe("4 tuổi");
    expect(tuoiHienThi("2021-11-11", "2026-11-11")).toBe("5 tuổi");
  });
  it("dưới 1 tuổi → tháng", () => {
    expect(tuoiHienThi("2026-03-15", "2026-11-11")).toBe("7 tháng tuổi");
    expect(tuoiHienThi("2026-11-01", "2026-11-11")).toBe("Dưới 1 tháng tuổi");
  });
  it("không có ngày sinh", () => expect(tuoiHienThi(null, "2026-11-11")).toBeNull());
});
