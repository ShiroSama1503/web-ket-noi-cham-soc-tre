import { describe, expect, it } from "vitest";
import { cacMoc, ghepGhiChu, gio, gioBatDauHopLe, gioKetThucHopLe, loiBuoc1, tamTinh } from "@/lib/booking";

describe("tamTinh — khớp PricingService (backend tests/Unit/PricingAddressTest)", () => {
  it("THEO_GIO 2h30 × 120.000", () => {
    expect(tamTinh(120000, "THEO_GIO", 150)).toEqual({ soLuong: 2.5, tongTien: 300000, tienCoc: 90000, phiNenTang: 30000, thucNhan: 270000 });
  });
  it("THEO_BUOI / THEO_NGAY tính 1 đơn vị dù dài bao nhiêu", () => {
    for (const dv of ["THEO_BUOI", "THEO_NGAY"] as const) {
      const r = tamTinh(200000, dv, 300);
      expect(r.soLuong).toBe(1);
      expect(r.tongTien).toBe(200000);
    }
  });
  it("làm tròn từng bước, chênh lệch thuộc người giữ trẻ", () => {
    const r = tamTinh(133333, "THEO_GIO", 90);
    expect(r.tongTien).toBe(200000); // 1.5 × 133333 = 199999.5 → 200000
    expect(r.tienCoc).toBe(60000);
    expect(r.phiNenTang + r.thucNhan).toBe(r.tongTien);
  });
});

describe("giờ bước 30 phút trong khoảng trống", () => {
  it("định dạng phút → HH:mm", () => {
    expect(gio(450)).toBe("07:30");
    expect(gio(1440)).toBe("24:00");
  });
  it("cacMoc làm tròn lên mốc 30 phút", () => {
    expect(cacMoc(455, 540)).toEqual([480, 510, 540]);
  });
  it("giờ bắt đầu chừa đủ 1 giờ trước khi khoảng kết thúc", () => {
    expect(gioBatDauHopLe({ start: "07:30", end: "09:30" })).toEqual(["07:30", "08:00", "08:30"]);
  });
  it("giờ kết thúc từ bắt đầu + 1 giờ tới hết khoảng", () => {
    expect(gioKetThucHopLe({ start: "18:00", end: "22:00" }, "20:00")).toEqual(["21:00", "21:30", "22:00"]);
  });
  it("khoảng < 1 giờ → không có giờ bắt đầu hợp lệ", () => {
    expect(gioBatDauHopLe({ start: "10:00", end: "10:30" })).toEqual([]);
  });
});

describe("loiBuoc1 — không qua được bước 1 khi thiếu dữ liệu", () => {
  const du = { treId: 1, goiId: 2, ngay: "2026-11-24", tu: "18:00", den: "21:00", diaChi: "12 Trần Thái Tông" };
  it("đủ dữ liệu → không lỗi", () => expect(loiBuoc1(du)).toEqual([]));
  it("trống hết → liệt kê đúng thứ tự 05 §6.3", () => {
    expect(loiBuoc1({ treId: null, goiId: null, ngay: null, tu: null, den: null, diaChi: " " })).toEqual([
      "Chọn bé cần chăm sóc.", "Chọn gói dịch vụ.", "Chọn ngày làm việc.", "Chọn giờ bắt đầu và giờ kết thúc.", "Nhập địa chỉ chăm sóc trẻ.",
    ]);
  });
  it("giờ kết thúc trước giờ bắt đầu", () => expect(loiBuoc1({ ...du, den: "17:00" })).toEqual(["Giờ kết thúc phải sau giờ bắt đầu."]));
  it("ca dưới 1 giờ", () => expect(loiBuoc1({ ...du, den: "18:30" })).toEqual(["Ca làm tối thiểu 1 giờ."]));
});

describe("ghepGhiChu", () => {
  it("ghép kỹ năng + ghi chú, bỏ phần trống", () => {
    expect(ghepGhiChu(["Kèm Toán", "Bơi"], "  Bé uống sữa lúc 9h ")).toBe("Kỹ năng mong muốn: Kèm Toán, Bơi\nBé uống sữa lúc 9h");
    expect(ghepGhiChu([], "  ")).toBeNull();
    expect(ghepGhiChu([], "Chỉ ghi chú")).toBe("Chỉ ghi chú");
  });
});
