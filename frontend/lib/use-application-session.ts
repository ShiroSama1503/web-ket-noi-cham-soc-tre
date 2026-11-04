"use client";

import { useEffect, useMemo, useState } from "react";
import type { Session } from "@supabase/supabase-js";
import { createClient } from "@/lib/supabase/client";
import {
  ApplicationRole,
  clearCachedRole,
  readCachedRole,
  resolveApplicationRole,
} from "@/lib/auth-role";

export interface ApplicationSessionState {
  /** Đã xác định xong trạng thái đăng nhập + vai trò (dùng để tránh nháy giao diện). */
  ready: boolean;
  email: string | null;
  role: ApplicationRole | null;
}

const SIGNED_OUT_STATE: ApplicationSessionState = { ready: true, email: null, role: null };

/**
 * Phiên đăng nhập + vai trò ứng dụng cho các thanh điều hướng.
 *
 * - Vai trò được nhớ theo user id (xem resolveApplicationRole), nên chuyển trang
 *   hay đổi tab không gọi lại /api/auth/me.
 * - Bỏ qua các sự kiện không làm đổi tài khoản: INITIAL_SESSION, TOKEN_REFRESHED
 *   và SIGNED_IN của chính user hiện tại (Supabase phát lại khi tab được mở lại).
 * - Lỗi tạm thời của backend không xóa vai trò đã biết.
 */
export function useApplicationSession(): ApplicationSessionState {
  const supabase = useMemo(() => createClient(), []);
  const [state, setState] = useState<ApplicationSessionState>({
    ready: false,
    email: null,
    role: null,
  });

  useEffect(() => {
    let active = true;
    let currentUserId: string | null = null;

    const apply = (session: Session | null) => {
      if (!active) return;

      if (!session) {
        currentUserId = null;
        clearCachedRole();
        setState(SIGNED_OUT_STATE);
        return;
      }

      const userId = session.user.id;
      const email = session.user.email ?? null;
      currentUserId = userId;

      const cached = readCachedRole(userId);
      if (cached) {
        setState({ ready: true, email, role: cached });
        return;
      }

      setState({ ready: false, email, role: null });
      resolveApplicationRole(session)
        .then((role) => {
          if (active && currentUserId === userId) setState({ ready: true, email, role });
        })
        .catch(() => {
          if (active && currentUserId === userId) setState({ ready: true, email, role: null });
        });
    };

    supabase.auth.getSession().then(({ data }) => apply(data.session));

    const {
      data: { subscription },
    } = supabase.auth.onAuthStateChange((event, session) => {
      if (event === "SIGNED_OUT" || !session) {
        apply(null);
        return;
      }
      if (event === "INITIAL_SESSION" || event === "TOKEN_REFRESHED") return;
      if (session.user.id === currentUserId) {
        // Cùng tài khoản (VD đổi tab, cập nhật email): giữ vai trò, chỉ cập nhật email.
        const email = session.user.email ?? null;
        setState((prev) => (prev.email === email ? prev : { ...prev, email }));
        return;
      }
      apply(session); // Đăng nhập tài khoản khác.
    });

    return () => {
      active = false;
      subscription.unsubscribe();
    };
  }, [supabase]);

  return state;
}
