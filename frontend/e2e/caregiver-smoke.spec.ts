/** Smoke E2E người giữ trẻ (Dương Hồng Phúc, c2f9ca6) — đăng nhập, mở các màn hình chính, đăng xuất. */
import { expect, test, type Page } from "@playwright/test";

const email = process.env.CAREGIVER_EMAIL ?? "caregiver1@demo.local";
const password = process.env.CAREGIVER_PASSWORD ?? "Demo@123456";

async function dangNhap(page: Page) {
  await page.goto("/auth/login");
  await page.getByLabel("Email").fill(email);
  await page.getByRole("textbox", { name: "Mật khẩu" }).fill(password);
  await page.getByRole("button", { name: "Đăng nhập" }).click();
  await expect(page).toHaveURL(/\/caregiver$/);
}

test.describe("luồng người giữ trẻ", () => {
  test("đăng nhập và hiển thị điều hướng caregiver", async ({ page }) => {
    await dangNhap(page);

    await expect(page.getByRole("heading", { name: "Phạm Thu Hà" })).toBeVisible();
    await expect(page.getByRole("navigation", { name: "Điều hướng chính" })).toContainText("Yêu cầu đặt lịch");
    await expect(page.getByRole("button", { name: "Đăng xuất" })).toBeVisible();
  });

  test("mở được các màn hình caregiver chính", async ({ page }) => {
    await dangNhap(page);

    const routes = [
      ["/caregiver/profile", "Hồ sơ"],
      ["/caregiver/calendar", "Lịch làm việc"],
      ["/caregiver/bookings", "Chờ xử lý"],
      ["/caregiver/daily-log", "Nhật ký ca làm"],
      ["/caregiver/earnings", "Thu nhập & Ví"],
      ["/caregiver/kyc", "Xác thực hồ sơ"],
      ["/caregiver/chat", "Tin nhắn"],
      ["/caregiver/reviews", "Đánh giá"],
    ] as const;

    for (const [route, text] of routes) {
      await page.goto(route);
      await expect(page).toHaveURL(new RegExp(`${route.replaceAll("/", "\\/")}(\\?.*)?$`));
      await expect(page.getByText(text, { exact: true }).first()).toBeVisible();
    }
  });

  test("đăng xuất và chặn truy cập caregiver", async ({ page }) => {
    await dangNhap(page);
    await page.getByRole("button", { name: "Đăng xuất" }).click();

    await expect(page).toHaveURL("/");
    await page.goto("/caregiver");
    await expect(page).toHaveURL(/\/auth\/login\?redirect=%2Fcaregiver/);
  });
});
