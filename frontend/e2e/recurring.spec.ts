import { expect, test } from "@playwright/test";
import { dangNhap, datLich, hopThoai, nganHangBaoCo } from "./helpers";

/** 08 §4 recurring.spec: đặt hàng tuần → GT chấp nhận cả lịch → webhook đợt 1 → các buổi đợt 1 "Đã giữ chỗ". */
test("lịch định kỳ: đặt, chấp nhận cả lịch, trả đợt 1", async ({ page }) => {
  await dangNhap(page, "parent1@demo.local");
  const ma = await datLich(page, { thuTuNgay: 6, soTuan: 4 });
  const dk = ma.match(/DK(\d+)/)![1];

  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings");
  const the = page.locator("article", { hasText: "Yêu cầu định kỳ" }).first();
  await expect(the.locator("span.rounded-xl")).toHaveCount(4);
  await the.getByRole("button", { name: "Chấp nhận cả lịch" }).click();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận cả lịch" }).click();
  await expect(page.getByText(/Đã chấp nhận lịch định kỳ/).first()).toBeVisible();

  await dangNhap(page, "parent1@demo.local");
  await page.goto("/parent/bookings");
  const chuoi = page.locator("article", { hasText: `Lịch định kỳ #DK${dk}` });
  await expect(chuoi.getByText("Đợt 1 (4 buổi)")).toBeVisible();
  const soTien = Number((await chuoi.locator(".text-2xl").first().innerText()).replace(/\D/g, ""));
  expect((await nganHangBaoCo(`DK${dk} D1`, soTien)).ket_qua).toBe("AP_DUNG");
  await page.reload();
  await chuoi.getByRole("button", { name: "Xem các buổi" }).click();
  await expect(chuoi.getByText("Đã giữ chỗ")).toHaveCount(4);
});
