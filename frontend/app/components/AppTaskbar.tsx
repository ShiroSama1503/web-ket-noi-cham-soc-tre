"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useMemo, useState } from "react";
import {
  Baby,
  CalendarCheck,
  CalendarX,
  Camera,
  Heart,
  Home,
  LogIn,
  LogOut,
  MessageSquare,
  Search,
  ShieldCheck,
  Star,
  Tag,
  UserRound,
  WalletCards,
} from "lucide-react";
import { createClient } from "@/lib/supabase/client";
import { ApplicationRole, getApplicationRole } from "@/lib/auth-role";

type TaskbarItem = {
  href: string;
  label: string;
  icon: React.ReactNode;
};

const parentItems: TaskbarItem[] = [
  { href: "/parent/search", label: "Tìm người giữ trẻ", icon: <Search /> },
  { href: "/parent/profile", label: "Hồ sơ tài khoản", icon: <UserRound /> },
  { href: "/parent/children", label: "Hồ sơ của bé", icon: <Baby /> },
  { href: "/parent/bookings", label: "Đơn đặt lịch", icon: <CalendarCheck /> },
  { href: "/parent/daily-log", label: "Nhật ký của con", icon: <Camera /> },
  { href: "/parent/chat", label: "Tin nhắn", icon: <MessageSquare /> },
  { href: "/parent/reviews", label: "Đánh giá", icon: <Star /> },
];

const caregiverItems: TaskbarItem[] = [
  { href: "/caregiver/profile", label: "Hồ sơ", icon: <UserRound /> },
  { href: "/caregiver/calendar", label: "Lịch làm việc", icon: <CalendarCheck /> },
  { href: "/caregiver/bookings", label: "Yêu cầu đặt lịch", icon: <ClipboardIcon /> },
  { href: "/caregiver/daily-log", label: "Nhật ký ca làm", icon: <Camera /> },
  { href: "/caregiver/income", label: "Thu nhập", icon: <WalletCards /> },
  { href: "/caregiver/earnings", label: "Chi tiết thu nhập", icon: <WalletCards /> },
  { href: "/caregiver/services", label: "Bảng giá dịch vụ", icon: <Tag /> },
  { href: "/caregiver/blocked-times", label: "Lịch nghỉ đột xuất", icon: <CalendarX /> },
  { href: "/caregiver/kyc", label: "Xác thực hồ sơ", icon: <ShieldCheck /> },
];

function ClipboardIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
      <path d="M9 5h6M9 3h6a2 2 0 0 1 2 2v1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h1V5a2 2 0 0 1 2-2Z" />
      <path d="M8 11h8M8 15h6" />
    </svg>
  );
}

export default function AppTaskbar() {
  const pathname = usePathname();
  const router = useRouter();
  const [role, setRole] = useState<ApplicationRole | null>(null);
  const [email, setEmail] = useState<string | null>(null);
  const [sessionReady, setSessionReady] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);

  const supabase = useMemo(() => createClient(), []);

  useEffect(() => {
    let active = true;

    async function loadSession() {
      const {
        data: { session },
      } = await supabase.auth.getSession();

      if (!active) return;
      setEmail(session?.user.email ?? null);
      if (session) {
        setRole(await getApplicationRole(session.access_token).catch(() => null));
      } else {
        setRole(null);
      }
      setSessionReady(true);
    }

    loadSession();
    const {
      data: { subscription },
    } = supabase.auth.onAuthStateChange((_event, session) => {
      setEmail(session?.user.email ?? null);
      if (!session) {
        setRole(null);
        setSessionReady(true);
        return;
      }
      setSessionReady(false);
      getApplicationRole(session.access_token)
        .then((resolvedRole) => {
          setRole(resolvedRole);
          setSessionReady(true);
        })
        .catch(() => {
          setRole(null);
          setSessionReady(true);
        });
    });

    return () => {
      active = false;
      subscription.unsubscribe();
    };
  }, [supabase]);

  async function handleSignOut() {
    setLoggingOut(true);
    const { error } = await supabase.auth.signOut();
    if (!error) {
      setEmail(null);
      setRole(null);
      router.push("/");
      router.refresh();
    }
    setLoggingOut(false);
  }

  const isAuthPage = pathname.startsWith("/auth");
  const isAuthenticated = sessionReady && Boolean(email) && Boolean(role);
  const isCaregiverArea = role === "NGUOI_GIU_TRE";
  const items = isAuthenticated && role
    ? isCaregiverArea
      ? caregiverItems
      : parentItems
    : [];

  return (
    <>
      <aside
        aria-label="Thanh điều hướng chính"
        className="fixed inset-y-0 left-0 z-[60] flex w-[88px] flex-col items-center border-r border-slate-200 bg-white/95 px-2 py-3 shadow-lg backdrop-blur-md"
      >
        <Link
          href="/"
          aria-label="Về trang chủ"
          title="Về trang chủ"
          className="mb-4 flex min-h-14 w-14 shrink-0 touch-manipulation items-center justify-center rounded-2xl bg-teal-600 text-white shadow-sm transition duration-150 hover:bg-teal-700 hover:shadow-md active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
        >
          <Heart className="h-7 w-7 fill-current" />
        </Link>

        <nav className="flex w-full flex-1 flex-col items-center gap-2 overflow-y-auto" aria-label="Các chức năng">
          <TaskbarLink href="/" label="Trang chủ" pathname={pathname} icon={<Home />} />

          {isAuthenticated && !isAuthPage && items.map((item) => (
            <TaskbarLink key={item.href} {...item} pathname={pathname} />
          ))}
        </nav>

        <div className="mt-3 flex w-full flex-col items-center gap-2 border-t border-slate-200 pt-3">
          {isAuthenticated ? (
            <>
              <Link
                href={role === "NGUOI_GIU_TRE" ? "/caregiver/profile" : "/parent/profile"}
                aria-label="Mở hồ sơ tài khoản"
                title={email ?? undefined}
                className="flex h-10 w-10 items-center justify-center rounded-full bg-teal-50 text-xs font-bold text-teal-700 ring-1 ring-teal-100 transition hover:bg-teal-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
              >
                {email?.slice(0, 2).toUpperCase()}
              </Link>
              <button
                type="button"
                onClick={handleSignOut}
                aria-label="Đăng xuất"
                title="Đăng xuất"
                disabled={loggingOut}
                className="flex min-h-12 min-w-12 touch-manipulation items-center justify-center rounded-xl text-slate-500 transition duration-150 hover:bg-rose-50 hover:text-rose-600 active:scale-95 disabled:cursor-wait disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2"
              >
                <LogOut className={`h-5 w-5 ${loggingOut ? "animate-pulse" : ""}`} />
              </button>
            </>
          ) : (
            <Link
              href="/auth"
              aria-label="Đăng nhập"
              title="Đăng nhập"
              className="flex min-h-12 min-w-12 touch-manipulation items-center justify-center rounded-xl text-teal-700 transition duration-150 hover:bg-teal-50 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
            >
              <LogIn className="h-5 w-5" />
            </Link>
          )}
        </div>
      </aside>

      {sessionReady && !isAuthenticated && (
        <div className="fixed right-3 top-3 z-[70] flex items-center gap-2 sm:right-4 sm:top-4">
          <Link
            href="/auth/login"
            className="min-h-12 touch-manipulation rounded-xl border border-teal-200 bg-white px-3 py-2 text-sm font-bold text-teal-700 shadow-sm transition duration-150 hover:bg-teal-50 hover:shadow-md active:scale-[.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 sm:px-4"
          >
            Đăng nhập
          </Link>
          <Link
            href="/auth/register"
            className="min-h-12 touch-manipulation rounded-xl bg-teal-600 px-3 py-2 text-sm font-bold text-white shadow-sm transition duration-150 hover:bg-teal-700 hover:shadow-md active:scale-[.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 sm:px-4"
          >
            Đăng ký
          </Link>
        </div>
      )}
    </>
  );
}

function TaskbarLink({
  href,
  label,
  icon,
  pathname,
}: TaskbarItem & { pathname: string }) {
  const isActive = href === "/" ? pathname === "/" : pathname === href || pathname.startsWith(`${href}/`);

  return (
    <Link
      href={href}
      aria-label={label}
      title={label}
      aria-current={isActive ? "page" : undefined}
      className={`flex min-h-14 min-w-12 w-full touch-manipulation flex-col items-center justify-center gap-1 rounded-xl px-1 text-[10px] font-semibold leading-tight transition duration-150 hover:-translate-y-0.5 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 ${
        isActive
          ? "bg-teal-50 text-teal-700 shadow-sm ring-1 ring-teal-200"
          : "text-slate-500 hover:bg-slate-100 hover:text-slate-800 hover:shadow-sm"
      }`}
    >
      <span className="flex h-6 w-6 items-center justify-center [&>svg]:h-5 [&>svg]:w-5">{icon}</span>
      <span className="line-clamp-2 text-center">{label}</span>
    </Link>
  );
}
