import { expect, test } from "@playwright/test";
import { dangNhap, datLich, hopThoai, nganHangBaoCo } from "./helpers";

/** 08 §4 parent.spec + full-flow: thêm bé → tìm → đặt lịch 3 bước → GT chấp nhận → cọc qua VietQR (webhook) → hủy. */
test("phụ huynh: thêm bé, tìm, đặt lịch, thanh toán cọc, hủy", async ({ page }) => {
  await dangNhap(page, "parent1@demo.local");

  await page.goto("/parent/children");
  await page.getByRole("button", { name: "Thêm hồ sơ bé mới" }).first().click();
  await page.getByLabel("Họ và tên của bé").fill("Bé E2E");
  await page.getByRole("button", { name: "Lưu thông tin" }).click();
  await expect(page.getByText("Tạo hồ sơ trẻ thành công.")).toBeVisible();

  await page.goto("/parent/search");
  await page.getByRole("button", { name: "T3", exact: true }).click();
  await expect(page).toHaveURL(/need_days=2/);
  await page.getByRole("button", { name: /Tối/ }).click();
  await expect(page).toHaveURL(/need_days=2.*need_part=TOI|need_part=TOI.*need_days=2/);
  await expect(page.getByText("✓ Phù hợp toàn bộ lịch bạn cần").first()).toBeVisible();

  // Bước 1 thiếu dữ liệu → không qua được
  await page.goto("/parent/booking?caregiverId=1");
  await page.getByRole("button", { name: "Tiếp tục" }).click();
  await expect(page.getByText("Vui lòng hoàn tất:")).toBeVisible();
  await expect(page.getByText("Chọn bé cần chăm sóc.")).toBeVisible();

  const ma = await datLich(page, { thuTuNgay: 4 });
  const id = ma.match(/\d+/)![0];

  // Người giữ trẻ chấp nhận
  await dangNhap(page, "caregiver1@demo.local");
  await page.goto("/caregiver/bookings");
  await page.locator(`#don-${id}`).getByRole("button", { name: "Chấp nhận ca làm" }).click();
  await hopThoai(page).getByRole("button", { name: "Chấp nhận", exact: true }).click();
  await expect(page.getByText("Đã chấp nhận yêu cầu.").first()).toBeVisible();

  // Phụ huynh trả cọc bằng chuyển khoản (bỏ dùng ví) → webhook → Đã cọc
  await dangNhap(page, "parent1@demo.local");
  await page.goto(`/parent/bookings?id=${id}`);
  const the = page.locator(`#don-${id}`);
  await the.getByLabel(/Dùng số dư ví/).uncheck();
  await the.getByRole("button", { name: /^Thanh toán/ }).click();
  await expect(the.locator('img[alt^="Mã VietQR"]')).toBeVisible();
  const noiDung = (await the.locator("dd.text-lg").textContent())!.trim();
  expect(noiDung).toBe(`COC ${id}`);
  expect((await nganHangBaoCo(noiDung, 108000)).ket_qua).toBe("AP_DUNG");
  await page.reload();
  await expect(the.getByText("Phần còn lại", { exact: true })).toBeVisible();
  await expect(the.locator('[aria-current="step"]')).toHaveText("Đã cọc");

  // Hủy (còn > 24 giờ → miễn phí, hoàn vào ví)
  await the.getByRole("button", { name: "Hủy đơn" }).click();
  await expect(hopThoai(page).getByText(/Không mất phí/)).toBeVisible();
  await expect(hopThoai(page).getByText("Bạn đang ở mức này")).toBeVisible();
  await hopThoai(page).getByRole("button", { name: "Đồng ý hủy" }).click();
  await page.getByRole("tab", { name: /Lịch sử/ }).click();
  await expect(page.locator(`#don-${id}`).getByText("Đã hủy")).toBeVisible();
});
