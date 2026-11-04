"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import {
  ApplicationRole,
  authPageUrl,
  getRoleHome,
  isAuthRoleError,
  readCachedRole,
  resolveApplicationRole,
} from "@/lib/auth-role";

type GuardState = "checking" | "allowed" | "unavailable";

export default function RoleGuard({
  role,
  children,
}: {
  role: ApplicationRole;
  children: React.ReactNode;
}) {
  const router = useRouter();
  const [state, setState] = useState<GuardState>("checking");

  useEffect(() => {
    const supabase = createClient();
    let active = true;

    // Sau khi đăng nhập, quay lại đúng trang người dùng vừa mở.
    const loginUrl = () =>
      authPageUrl("login", `${window.location.pathname}${window.location.search}`);

    async function checkRole() {
      const {
        data: { session },
      } = await supabase.auth.getSession();
      if (!active) return;

      if (!session) {
        router.replace(loginUrl());
        return;
      }

      // Đã biết vai trò trong phiên này: mở trang ngay, không chờ backend.
      if (readCachedRole(session.user.id) === role) setState("allowed");

      try {
        // Kiểm tra lại với backend một lần (dùng chung request với thanh điều hướng),
        // để phát hiện tài khoản bị khóa / phiên hết hạn.
        const currentRole = await resolveApplicationRole(session, { force: true });
        if (!active) return;
        if (currentRole === role) {
          setState("allowed");
        } else if (currentRole) {
          router.replace(getRoleHome(currentRole));
        } else {
          router.replace(loginUrl());
        }
      } catch (error) {
        if (!active) return;
        if (isAuthRoleError(error)) {
          router.replace(loginUrl());
          return;
        }
        // Lỗi tạm thời (backend chưa chạy, mất mạng): nếu đã biết vai trò thì vẫn
        // cho dùng trang; nếu chưa thì báo lỗi kết nối thay vì đẩy về trang đăng nhập.
        setState((prev) => (prev === "allowed" ? prev : "unavailable"));
      }
    }

    checkRole();
    return () => {
      active = false;
    };
  }, [role, router]);

  return (
    <>
      {state === "checking" && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-50/90 text-sm text-slate-500 backdrop-blur-sm">
          Đang tải...
        </div>
      )}
      {state === "unavailable" && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-50/95 px-4 backdrop-blur-sm">
          <div role="alert" className="max-w-sm rounded-2xl border border-amber-200 bg-white p-6 text-center shadow-sm">
            <p className="font-semibold text-slate-800">Không kết nối được máy chủ.</p>
            <p className="mt-1 text-sm text-slate-500">
              Vui lòng kiểm tra backend đang chạy hoặc kết nối mạng, rồi thử lại.
            </p>
            <button
              type="button"
              onClick={() => window.location.reload()}
              className="mt-4 h-11 rounded-xl bg-teal-600 px-5 text-sm font-bold text-white hover:bg-teal-700"
            >
              Thử lại
            </button>
          </div>
        </div>
      )}
      <div
        className={state === "allowed" ? "contents" : "contents invisible"}
        aria-hidden={state !== "allowed"}
      >
        {children}
      </div>
    </>
  );
}
