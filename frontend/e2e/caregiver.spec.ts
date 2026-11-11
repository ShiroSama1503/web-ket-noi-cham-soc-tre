import { expect, test } from "@playwright/test";
import { dangNhap, hopThoai } from "./helpers";

/** 08 §4 caregiver.spec: khai báo thời gian làm việc → chấp nhận đơn → ghi nhật ký → kết thúc ca. */
test("người giữ trẻ: thời gian làm việc, nhận đơn, nhật ký, kết thúc ca", async ({ page }) => {
  await dangNhap(page, "caregiver1@demo.local");
  await expect(page.getByText("Hoàn thiện hồ sơ")).toBeVisible();

  await page.goto("/caregiver/calendar");
  await page.getByRole("button", { name: /Sáng 07:00/ }).click();
  await page.getByRole("button", { name: "Lưu thời gian làm việc" }).click();
  await expect(page.getByText(/Đã cập nhật thời gian làm việc/)).toBeVisible();

  // Đơn #15 (seed) đang chờ
  await page.goto("/caregiver/bookings");
  await page.locator("#don-15").getByRole("button", { name: "Chấp nhận ca làm" }).click();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận", exact: true }).click();
  await expect(page.getByText("Đã chấp nhận yêu cầu.").first()).toBeVisible();

  // Ca #14 (seed) đang diễn ra → ghi nhật ký có ảnh → kết thúc ca
  await page.goto("/caregiver/daily-log?booking=14");
  await expect(page.getByText("Đang trong ca")).toBeVisible();
  await page.getByRole("button", { name: /Bữa ăn/ }).click();
  await page.getByLabel(/Mô tả ngắn/).fill("Bé ăn hết khẩu phần cơm và uống sữa.");
  await page.getByRole("button", { name: "Gửi nhật ký cho phụ huynh" }).click();
  await expect(page.getByText("Đã gửi nhật ký cho phụ huynh!")).toBeVisible();

  await page.goto("/caregiver/bookings?tab=sap-toi");
  await page.locator("#don-14").getByRole("button", { name: "Kết thúc ca" }).click();
  await hopThoai(page).getByRole("button", { name: "Kết thúc ca" }).click();
  await expect(page.getByText(/kết thúc ca/i).first()).toBeVisible();

  // Phụ huynh thấy nhật ký và xác nhận hoàn tất
  await dangNhap(page, "parent1@demo.local");
  await page.goto("/parent/daily-log?booking_id=14");
  await expect(page.getByText("Bé ăn hết khẩu phần cơm và uống sữa.")).toBeVisible();
  await page.goto("/parent/bookings?id=14");
  await page.locator("#don-14").getByRole("button", { name: "Xác nhận đã hoàn tất ca" }).click();
  await hopThoai(page).getByRole("button", { name: "Xác nhận hoàn tất" }).click();
  await expect(page.getByText(/Cảm ơn bạn đã xác nhận/).first()).toBeVisible();
});
