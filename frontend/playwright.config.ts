import { defineConfig, devices } from "@playwright/test";

/**
 * E2E (08 §4). Yêu cầu: backend chạy với DB seed sạch (`php artisan migrate:fresh --seed`) và frontend đang chạy.
 *   E2E_BASE_URL   — web Next (mặc định http://localhost:3000)
 *   E2E_API_URL    — Laravel API, dùng cho webhook mô phỏng (mặc định http://127.0.0.1:8000/api)
 *   E2E_WEBHOOK_SECRET — trùng PAYMENT_WEBHOOK_SECRET của backend (mặc định change-me)
 * Các spec đổi dữ liệu nên chạy tuần tự, seed lại DB trước mỗi lần chạy.
 */
const BASE_URL = process.env.E2E_BASE_URL ?? "http://localhost:3000";

export default defineConfig({
  testDir: "./e2e",
  fullyParallel: false,
  workers: 1,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  timeout: 90_000,
  expect: { timeout: 15_000 },
  reporter: [["list"], ["html", { open: "never" }]],
  use: {
    baseURL: BASE_URL,
    locale: "vi-VN",
    timezoneId: "Asia/Ho_Chi_Minh",
    screenshot: "only-on-failure",
    trace: "retain-on-failure",
  },
  // Không đặt E2E_BASE_URL → tự chạy `npm run dev` (hoặc dùng server đang chạy sẵn ở :3000).
  webServer: process.env.E2E_BASE_URL
    ? undefined
    : { command: "npm run dev", url: BASE_URL, reuseExistingServer: !process.env.CI, timeout: 120_000 },
  projects: [
    { name: "desktop", use: { ...devices["Desktop Chrome"], viewport: { width: 1280, height: 900 } }, testIgnore: /responsive/ },
    { name: "mobile", use: { ...devices["Desktop Chrome"], viewport: { width: 375, height: 800 }, isMobile: false }, testMatch: /responsive/ },
    { name: "tablet", use: { ...devices["Desktop Chrome"], viewport: { width: 768, height: 1024 } }, testMatch: /responsive/ },
  ],
});
