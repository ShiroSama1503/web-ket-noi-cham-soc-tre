"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import {
  ApplicationRole,
  getApplicationRole,
  getRoleHome,
} from "@/lib/auth-role";

export default function RoleGuard({
  role,
  children,
}: {
  role: ApplicationRole;
  children: React.ReactNode;
}) {
  const router = useRouter();
  const [allowed, setAllowed] = useState<boolean | null>(null);

  useEffect(() => {
    const supabase = createClient();
    let active = true;

    async function checkRole() {
      const {
        data: { session },
      } = await supabase.auth.getSession();

      if (!session) {
        if (active) router.replace("/auth");
        return;
      }

      try {
        const currentRole = await getApplicationRole(
          session.access_token,
        );
        if (!active) return;
        if (currentRole === role) {
          setAllowed(true);
        } else if (currentRole) {
          router.replace(getRoleHome(currentRole));
        } else {
          router.replace("/auth");
        }
      } catch {
        if (active) router.replace("/auth");
      }
    }

    checkRole();
    return () => {
      active = false;
    };
  }, [role, router]);

  return (
    <>
      {allowed !== true && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-50/90 text-sm text-slate-500 backdrop-blur-sm">
          Đang tải...
        </div>
      )}
      <div
        className={allowed === true ? "contents" : "contents invisible"}
        aria-hidden={allowed !== true}
      >
        {children}
      </div>
    </>
  );
}
