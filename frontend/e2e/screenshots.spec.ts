import { mkdirSync } from "node:fs";
import { test, type Page } from "@playwright/test";
import { dangNhap } from "./helpers";

/**
 * Ảnh chụp màn hình cho báo cáo (07 §2.2 F) → docs/bao-cao/anh/. Chỉ chạy khi CHUP_MAN_HINH=1, trên DB seed sạch:
 *   CHUP_MAN_HINH=1 npx playwright test e2e/screenshots.spec.ts --project=desktop
 */
test.skip(!process.env.CHUP_MAN_HINH, "Chỉ chạy khi CHUP_MAN_HINH=1");
test.describe.configure({ mode: "serial" });

const THU_MUC = process.env.THU_MUC_ANH ?? "../docs/bao-cao/anh";

async function chup(page: Page, ten: string, url: string, cho?: string) {
  await page.goto(url);
  await page.waitForLoadState("networkidle");
  if (cho) await page.getByText(cho).first().waitFor({ timeout: 20_000 });
  await page.waitForTimeout(600);
  await page.screenshot({ path: `${THU_MUC}/${ten}.jpg`, type: "jpeg", quality: 72, fullPage: true });
}

test("chụp màn hình báo cáo", async ({ page }) => {
  test.setTimeout(240_000);
  mkdirSync(THU_MUC, { recursive: true });
  await page.setViewportSize({ width: 1280, height: 800 });

  await chup(page, "01-trang-chu", "/", "Hồ sơ nổi bật");
  await chup(page, "02-dang-nhap", "/auth/login");
  await chup(page, "03-dang-ky", "/auth/register");
  await chup(page, "04-tim-kiem", "/parent/search?need_days=2,4&need_part=TOI&sort=schedule_fit", "Tìm thấy");
  await chup(page, "05-ho-so-nguoi-giu-tre", "/parent/caregiver/1?need_days=2,4&need_part=TOI", "Thời gian có thể làm việc");
  await chup(page, "06-so-sanh", "/parent/compare?ids=1,2&need_days=6", "Bỏ khỏi so sánh");
  await chup(page, "07-chinh-sach-huy", "/chinh-sach-huy");

  await dangNhap(page, "parent1@demo.local");
  await chup(page, "08-ph-dat-lich", "/parent/booking?caregiverId=1", "Chọn ngày");
  await chup(page, "09-ph-don-dat-lich", "/parent/bookings", "Mã lịch hẹn");
  await chup(page, "10-ph-ho-so-be", "/parent/children", "Cảnh báo dị ứng");
  await chup(page, "11-ph-nhat-ky", "/parent/daily-log?booking_id=14", "Người cập nhật");
  await chup(page, "12-ph-danh-gia", "/parent/reviews", "Lịch sử hợp đồng");
  await chup(page, "13-ph-vi", "/parent/wallet", "Lịch sử ví");
  await chup(page, "14-ph-tin-nhan", "/parent/chat");

  await dangNhap(page, "caregiver1@demo.local");
  await chup(page, "15-gt-tong-quan", "/caregiver", "Hoàn thiện hồ sơ");
  await chup(page, "16-gt-ho-so", "/caregiver/profile", "Kỹ Năng Chuyên Môn");
  await chup(page, "17-gt-thoi-gian-lam-viec", "/caregiver/calendar", "Khung giờ theo từng thứ");
  await chup(page, "18-gt-lich-thuc-te", "/caregiver/calendar?tab=thuc-te", "Tuần này");
  await chup(page, "19-gt-yeu-cau", "/caregiver/bookings", "Chấp nhận ca làm");
  await chup(page, "20-gt-ho-so-gia-dinh", "/caregiver/bookings/16", "Phụ huynh & địa chỉ");
  await chup(page, "21-gt-nhat-ky-ca", "/caregiver/daily-log?booking=14", "Dòng thời gian của ca");
  await chup(page, "22-gt-thu-nhap", "/caregiver/earnings", "Lịch sử ví");
  await chup(page, "23-gt-bang-gia", "/caregiver/services", "Các gói của bạn");
  await chup(page, "24-gt-kyc", "/caregiver/kyc", "Giấy tờ đã nộp");

  await page.setViewportSize({ width: 375, height: 800 });
  await chup(page, "25-mobile-yeu-cau", "/caregiver/bookings", "Chấp nhận ca làm");
  await dangNhap(page, "parent1@demo.local");
  await chup(page, "26-mobile-tim-kiem", "/parent/search", "Tìm thấy");
});
