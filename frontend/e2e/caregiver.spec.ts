import { expect, test } from "@playwright/test";
import { dangNhap, datLich, hopThoai } from "./helpers";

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

test("người giữ trẻ: KYC đang chờ duyệt", async ({ page }) => {
  await dangNhap(page, "caregiver3@demo.local");
  await page.goto("/caregiver/kyc");

  await expect(page.getByText("Hồ sơ đang chờ Admin duyệt")).toBeVisible();
  await expect(page.getByText("Giấy tờ đã nộp")).toBeVisible();
  await expect(page.getByText("Chờ duyệt", { exact: true })).toHaveCount(2);
  await expect(page.getByRole("button", { name: "Gửi hồ sơ xác thực" })).toHaveCount(0);
});

test("người giữ trẻ: đơn đã nhận bị phụ huynh hủy trước khi thanh toán", async ({ page }) => {
  await dangNhap(page, "parent1@demo.local");
  const maLich = await datLich(page, { thuTuNgay: 0 });
  const id = Number(maLich.match(/\d+/)?.[0]);
  expect(id).toBeGreaterThan(0);

  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings");
  const donNguoiGiuTre = page.locator(`#don-${id}`);
  await expect(donNguoiGiuTre).toBeVisible();
  await donNguoiGiuTre.getByRole("button", { name: "Chấp nhận ca làm" }).click();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận", exact: true }).click();
  await expect(page.getByText("Đã chấp nhận yêu cầu.").first()).toBeVisible();

  await dangNhap(page, "parent1@demo.local");
  await page.goto(`/parent/bookings?id=${id}`);
  await page.locator(`#don-${id}`).getByRole("button", { name: "Hủy đơn" }).click();
  await expect(hopThoai(page).getByText(/chưa thanh toán nên không mất phí/i)).toBeVisible();
  await hopThoai(page).getByRole("button", { name: "Đồng ý hủy" }).click();

  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings?tab=lich-su");
  const donDaHuy = page.locator(`#don-${id}`);
  await expect(donDaHuy).toBeVisible();
  await expect(donDaHuy.getByText("Đã hủy", { exact: true })).toBeVisible();
});

test("người giữ trẻ: tự từ chối yêu cầu trùng giờ khi chấp nhận đơn", async ({ page }) => {
  await dangNhap(page, "parent1@demo.local");
  const don1 = await datLich(page, { thuTuNgay: 0 });
  const id1 = Number(don1.match(/#(\d+)/)?.[1]);
  expect(id1).toBeGreaterThan(0);

  await dangNhap(page, "parent2@demo.local");
  const don2 = await datLich(page, { thuTuNgay: 0, tenTre: "Lê Bảo Ngọc" });
  const id2 = Number(don2.match(/#(\d+)/)?.[1]);
  expect(id2).toBeGreaterThan(0);

  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings?tab=cho");
  const donChoChapNhan = page.locator(`#don-${id1}`);
  await expect(donChoChapNhan).toBeVisible();
  await donChoChapNhan.getByRole("button", { name: "Chấp nhận ca làm" }).click();
  await expect(hopThoai(page).getByText(/1 yêu cầu khác cùng khung giờ sẽ được từ chối tự động/)).toBeVisible();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận", exact: true }).click();
  await expect(page.getByText("Đã chấp nhận yêu cầu.").first()).toBeVisible();

  await page.goto("/caregiver/bookings?tab=lich-su");
  const donTuChoi = page.locator(`#don-${id2}`);
  await expect(donTuChoi).toBeVisible();
  await expect(donTuChoi.getByText("Đã từ chối", { exact: true })).toBeVisible();
  await expect(donTuChoi.getByText(/Khung giờ đã được nhận cho yêu cầu khác/)).toBeVisible();
});
