import { expect, test } from "@playwright/test";
import { dangNhap } from "./helpers";

/** 05 §8: không tràn ngang — chạy ở project mobile (375px) và tablet (768px). */
const KHACH = ["/", "/parent/search", "/parent/caregiver/1", "/parent/compare?ids=1,2", "/auth/login", "/auth/register", "/chinh-sach-huy"];
const PH = ["/parent/booking?caregiverId=1", "/parent/bookings", "/parent/children", "/parent/profile", "/parent/daily-log", "/parent/chat", "/parent/reviews", "/parent/wallet"];
const GT = ["/caregiver", "/caregiver/profile", "/caregiver/calendar", "/caregiver/calendar?tab=thuc-te", "/caregiver/bookings", "/caregiver/bookings/16", "/caregiver/daily-log", "/caregiver/earnings", "/caregiver/services", "/caregiver/kyc", "/caregiver/chat", "/caregiver/reviews"];

async function khongTran(page: import("@playwright/test").Page, urls: string[]) {
  for (const u of urls) {
    await page.goto(u);
    await page.waitForLoadState("networkidle");
    const tran = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(tran, `tràn ngang ở ${u}`).toBe(false);
  }
}

test("không tràn ngang — khách", async ({ page }) => khongTran(page, KHACH));
test("không tràn ngang — phụ huynh", async ({ page }) => { await dangNhap(page, "parent1@demo.local"); await khongTran(page, PH); });
test("không tràn ngang — người giữ trẻ", async ({ page }) => { await dangNhap(page, "caregiver1@demo.local"); await khongTran(page, GT); });
