import { expect, type Page } from "@playwright/test";

export const MAT_KHAU = "Demo@123456";
export const API = process.env.E2E_API_URL ?? "http://127.0.0.1:8000/api";

export async function dangNhap(page: Page, email: string) {
  await page.context().clearCookies();
  await page.goto("/auth/login");
  await page.getByLabel("Email").fill(email);
  await page.locator("input[type=password]").fill(MAT_KHAU);
  await page.getByRole("button", { name: "Đăng nhập" }).click();
  await expect(page).not.toHaveURL(/\/auth\/login/);
}

export const hopThoai = (page: Page) => page.locator("dialog[open]");

/** Webhook ngân hàng mô phỏng (04 §2.7). */
export async function nganHangBaoCo(noiDung: string, soTien: number) {
  const r = await fetch(`${API}/payments/webhook`, {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json", "X-Webhook-Secret": process.env.E2E_WEBHOOK_SECRET ?? "change-me" },
    body: JSON.stringify({ transfer_content: noiDung, amount: soTien, bank_ref: `E2E${Date.now()}${Math.round(Math.random() * 1e6)}` }),
  });
  expect(r.status).toBe(200);
  return (await r.json()).data as { ket_qua: string };
}

/**
 * Đặt lịch qua wizard với caregiver1 (bé Trần Minh Khang), ca tối 18:00 của ngày thứ `thuTuNgay` (tính từ 0)
 * trong số các ngày còn trống CÓ khung bắt đầu 18:00 (T7/CN của caregiver1 không làm buổi tối).
 * `soTuan` → lịch định kỳ. Trả về chữ "Mã lịch hẹn #id" / "Lịch định kỳ #DKid".
 */
export async function datLich(page: Page, opts: { thuTuNgay: number; soTuan?: number; coc?: boolean; tenTre?: string }) {
  await page.goto("/parent/booking?caregiverId=1");
  await page.getByRole("radio", { name: new RegExp(opts.tenTre ?? "Trần Minh Khang") }).click();
  const ngay = page.locator('button[aria-label*="còn trống"]');
  await expect(ngay.first()).toBeVisible(); // lịch trống (free-time) đã tải
  const thangSau = page.getByRole("button", { name: /Tháng sau/ });
  let gap = -1;
  // Lịch hiện từng tháng một: cuối tháng có thể không đủ ngày, phải đếm tiếp sang tháng sau.
  for (;;) {
    for (let i = 0; i < (await ngay.count()); i++) {
      await ngay.nth(i).click();
      await expect(ngay.nth(i)).toHaveAttribute("aria-pressed", "true"); // chờ React vẽ khung giờ của ngày này
      const toi = page.getByRole("button", { name: /^18:00 – / });
      if ((await toi.count()) > 0 && ++gap === opts.thuTuNgay) {
        await toi.click();
        break;
      }
    }
    if (gap === opts.thuTuNgay || (await thangSau.isDisabled())) break;
    await thangSau.click();
  }
  expect(gap, "không đủ ngày có ca tối").toBe(opts.thuTuNgay);
  if (opts.soTuan) {
    await page.getByRole("radio", { name: /Hàng tuần/ }).click();
    await page.locator("input[type=number]").fill(String(opts.soTuan));
    await expect(page.getByText(/buổi có thể đặt/)).toBeVisible();
  }
  await expect(page.getByText(/Tạm tính/)).toBeVisible();
  await page.getByRole("button", { name: "Tiếp tục" }).click();
  await page.getByRole("button", { name: "Tiếp tục" }).click();
  await expect(page.getByText("Xác nhận thông tin & chi phí")).toBeVisible();
  if (!opts.soTuan && opts.coc === false) await page.getByRole("radio", { name: /Thanh toán toàn bộ/ }).click();
  await page.getByLabel("Tôi đã đọc chính sách hủy lịch").check();
  await page.getByRole("button", { name: "Gửi yêu cầu đặt lịch" }).click();
  await expect(page.getByText("Đã gửi yêu cầu đặt lịch")).toBeVisible();
  return (await page.getByText(/Mã lịch hẹn #\d+|Lịch định kỳ #DK\d+/).textContent())!;
}
