import { expect, test } from "@playwright/test";
import { dangNhap, datLich, hopThoai } from "./helpers";

/**
 * 08 §4 cancel.spec — bậc A (đơn chưa được nhận) và bậc B (còn ≥ 24 giờ): câu giải thích phí + số dư ví sau hủy.
 * Bậc C/D cần ca bắt đầu trong < 24 giờ nên phụ thuộc giờ chạy test — đã có test backend (CancellationService) bao phủ.
 */
test("hủy bậc A và bậc B, tiền hoàn vào ví", async ({ page }) => {
  await dangNhap(page, "parent1@demo.local");
  await page.goto("/parent/wallet");
  const soDu = async () => Number((await page.getByText("Số dư ví", { exact: true }).locator("..").locator(".text-4xl").innerText()).replace(/\D/g, ""));
  const truoc = await soDu();

  // Bậc A: đơn PENDING → hủy miễn phí, chưa trả gì
  const a = (await datLich(page, { thuTuNgay: 3 })).match(/\d+/)![0];
  await page.goto(`/parent/bookings?id=${a}`);
  await page.locator(`#don-${a}`).getByRole("button", { name: "Hủy đơn" }).click();
  await expect(hopThoai(page).getByText(/không mất phí/i).first()).toBeVisible();
  await hopThoai(page).getByRole("button", { name: "Đồng ý hủy" }).click();
  await expect(page.locator(`#don-${a}`)).toHaveCount(0);

  // Bậc B: GT chấp nhận, PH trả toàn bộ bằng ví, hủy khi còn ≥ 24 giờ → hoàn 100% vào ví
  const b = (await datLich(page, { thuTuNgay: 5, coc: false })).match(/\d+/)![0];
  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings");
  await page.locator(`#don-${b}`).getByRole("button", { name: "Chấp nhận ca làm" }).click();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận", exact: true }).click();
  await expect(page.getByText("Đã chấp nhận yêu cầu.").first()).toBeVisible();

  await dangNhap(page, "parent1@demo.local");
  await page.goto(`/parent/bookings?id=${b}`);
  const the = page.locator(`#don-${b}`);
  await the.getByRole("button", { name: /^Thanh toán/ }).click(); // ví đủ hoặc thiếu → đều tạo yêu cầu
  await page.goto(`/parent/bookings?id=${b}`);
  await the.getByRole("button", { name: "Hủy đơn" }).click();
  await expect(hopThoai(page).getByText(/không mất phí/i).first()).toBeVisible();
  await hopThoai(page).getByRole("button", { name: "Đồng ý hủy" }).click();
  await expect(page.locator(`#don-${b}`)).toHaveCount(0);

  await page.goto("/parent/wallet");
  await expect.poll(soDu).toBe(truoc);
});
