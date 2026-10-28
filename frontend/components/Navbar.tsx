"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useState } from "react";
import { useEffect } from "react";
import {
  Heart,
  Search,
  Baby,
  CalendarCheck,
  MessageSquare,
  Camera,
  Star,
  Menu,
  X,
  PhoneCall,
  Bell,
  Users
} from "lucide-react";
import { createSupabaseBrowserClient } from "@/lib/supabase";

export default function Navbar() {
  const pathname = usePathname();
  const router = useRouter();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [email, setEmail] = useState<string | null>(null);

  useEffect(() => {
    const supabase = createSupabaseBrowserClient();
    supabase.auth.getUser().then(({ data }) => setEmail(data.user?.email ?? null));
    const { data: subscription } = supabase.auth.onAuthStateChange((_event, session) => {
      setEmail(session?.user?.email ?? null);
    });

    return () => subscription.subscription.unsubscribe();
  }, []);

  async function handleSignOut() {
    const supabase = createSupabaseBrowserClient();
    await supabase.auth.signOut();
    router.push("/");
  }

  // If in caregiver section, let CaregiverNav handle the header to avoid duplicate navigation
  if (pathname.startsWith("/caregiver")) {
    return null;
  }

  return (
    <header className="sticky top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur-md shadow-xs">
      <div className="mx-auto flex h-[72px] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        {/* Brand Logo & Role Switcher */}
        <div className="flex items-center gap-6">
          <Link href="/" className="flex items-center gap-3 group">
            <span className="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-600 border border-teal-200 shadow-xs group-hover:scale-105 transition-transform">
              <Heart className="w-6 h-6 fill-teal-600 text-teal-600" />
            </span>
            <div>
              <span className="block text-xl font-bold tracking-tight text-slate-900 group-hover:text-teal-700 transition-colors">
                Mầm Nhỏ
              </span>
              <span className="text-xs font-semibold text-teal-600">
                Đồng hành cùng gia đình
              </span>
            </div>
          </Link>

          {/* Quick role switch pill */}
          <div className="hidden sm:flex items-center bg-slate-100 p-1 rounded-full border border-slate-200 text-xs font-semibold">
            <span className="px-3 py-1 rounded-full bg-teal-600 text-white font-bold shadow-xs">
              Phụ huynh
            </span>
            <Link
              href="/caregiver/bookings"
              className="px-3 py-1 rounded-full text-slate-600 hover:text-slate-900 transition"
            >
              Người giữ trẻ →
            </Link>
          </div>
        </div>

        {/* Desktop Navigation Links */}
        <nav className="hidden lg:flex items-center gap-1 font-medium text-sm text-slate-700">
          <Link
            href="/parent/search"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/search")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <Search className="w-4 h-4 text-teal-600" />
            Tìm người giữ trẻ
          </Link>
          <Link
            href="/parent/children"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/children")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <Baby className="w-4 h-4 text-teal-600" />
            Hồ sơ của bé
          </Link>
          <Link
            href="/parent/booking"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/booking")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <CalendarCheck className="w-4 h-4 text-teal-600" />
            Đặt lịch
          </Link>
          <Link
            href="/parent/daily-log"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/daily-log")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <Camera className="w-4 h-4 text-teal-600" />
            Nhật ký của con
          </Link>
          <Link
            href="/parent/chat"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/chat")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <MessageSquare className="w-4 h-4 text-teal-600" />
            Tin nhắn
          </Link>
          <Link
            href="/parent/reviews"
            className={`flex items-center gap-2 px-3 py-2 rounded-xl transition ${
              pathname.startsWith("/parent/reviews")
                ? "bg-teal-50 text-teal-700 font-bold"
                : "hover:bg-slate-100 hover:text-slate-900"
            }`}
          >
            <Star className="w-4 h-4 text-teal-600" />
            Đánh giá
          </Link>
        </nav>

        {/* Right CTA / Hotline & Profile */}
        <div className="flex items-center gap-3">
          <a
            href="tel:19006868"
            className="hidden sm:flex items-center gap-2 px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 transition"
          >
            <PhoneCall className="w-3.5 h-3.5 text-rose-600" />
            <span>Hotline khẩn: 1900-6868</span>
          </a>

          {/* Notification Bell */}
          <button
            type="button"
            aria-label="Thông báo"
            className="relative p-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 transition"
          >
            <Bell className="w-5 h-5" />
            <span className="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-orange-600 animate-pulse" />
          </button>

          {email ? (
            <div className="flex items-center gap-2 border-l border-slate-200 pl-2">
              <div className="hidden max-w-32 truncate text-xs font-semibold text-slate-700 sm:block">
                {email}
              </div>
              <button
                type="button"
                onClick={handleSignOut}
                className="min-h-12 rounded-xl border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100"
              >
                Đăng xuất
              </button>
            </div>
          ) : (
            <Link
              href="/auth"
              className="flex min-h-12 items-center gap-2 rounded-xl bg-teal-600 px-4 text-sm font-bold text-white hover:bg-teal-700"
            >
              Đăng nhập
            </Link>
          )}

          {/* Mobile Menu Button */}
          <button
            type="button"
            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            className="lg:hidden p-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100"
          >
            {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
          </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {mobileMenuOpen && (
        <div className="lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3">
          <div className="flex flex-col gap-2 pt-2">
            <Link
              href="/parent/search"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <Search className="w-5 h-5 text-teal-600" />
              Tìm người giữ trẻ
            </Link>
            <Link
              href="/parent/children"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <Baby className="w-5 h-5 text-teal-600" />
              Hồ sơ của bé
            </Link>
            <Link
              href="/parent/booking"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <CalendarCheck className="w-5 h-5 text-teal-600" />
              Đặt lịch dịch vụ
            </Link>
            <Link
              href="/parent/daily-log"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <Camera className="w-5 h-5 text-teal-600" />
              Nhật ký trực tiếp của con
            </Link>
            <Link
              href="/parent/chat"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <MessageSquare className="w-5 h-5 text-teal-600" />
              Khung trò chuyện (Chat)
            </Link>
            <Link
              href="/parent/reviews"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 font-medium text-slate-800"
            >
              <Star className="w-5 h-5 text-teal-600" />
              Đánh giá & Phản hồi
            </Link>
            <Link
              href="/caregiver/bookings"
              onClick={() => setMobileMenuOpen(false)}
              className="flex items-center gap-3 p-3 rounded-xl bg-emerald-50 text-emerald-800 font-bold"
            >
              <Users className="w-5 h-5 text-emerald-600" />
              Chuyển sang Kênh Người Giữ Trẻ →
            </Link>
          </div>
        </div>
      )}
    </header>
  );
}
