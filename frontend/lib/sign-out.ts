"use client";

import { createClient } from "@/lib/supabase/client";
import { clearCachedRole } from "@/lib/auth-role";

/**
 * Đăng xuất rồi TẢI LẠI TOÀN TRANG tới `redirectTo`.
 *
 * Vì sao không dùng router.push / router.replace:
 * next.config.ts bật `cacheComponents`, nên Next.js không gỡ trang cũ khi chuyển trang
 * mà ẩn nó bằng React <Activity>, giữ nguyên state. Sau khi đăng xuất, các trang bị ẩn
 * vẫn còn:
 *   - trang đăng nhập với nút "Đang đăng nhập..." của lần đăng nhập trước (bị khóa);
 *   - dữ liệu của tài khoản vừa đăng xuất (hồ sơ bé, đơn đặt lịch...), có thể hiện
 *     thoáng qua cho người đăng nhập tiếp theo trên cùng tab.
 * Tải lại toàn trang xóa sạch các trang bị ẩn đó.
 */
export async function signOutAndReload(redirectTo = "/"): Promise<{ error: Error | null }> {
  const supabase = createClient();
  const { error } = await supabase.auth.signOut();
  if (error) return { error };

  clearCachedRole();
  window.location.replace(redirectTo);
  return { error: null };
}
