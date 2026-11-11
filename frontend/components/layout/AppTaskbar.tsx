"use client";

import { Ellipsis, LogOut, X } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { LogoMark } from "@/components/ui/Logo";
import { buttonClass } from "@/components/ui/Button";
import { cn } from "@/components/ui/cn";
import { initials } from "@/lib/format";
import type { User, VaiTro } from "@/lib/types";
import { ICONS } from "./icons";
import { MENU, laActive, type MenuItem } from "./menu";
import { NotificationBell } from "./NotificationBell";

/**
 * 05 §4.1 — sidebar dọc 88px (≥768px) / thanh tab dưới đáy (mobile: 5 mục chính + "Thêm").
 * `user` null = chưa đăng nhập (hoặc phiên hết hạn).
 */
export function AppTaskbar({ user }: { user: User | null }) {
  const pathname = usePathname();
  const vaiTro: VaiTro | "KHACH" = user?.vai_tro ?? "KHACH";
  const items = MENU[vaiTro];
  const hoSo = vaiTro === "NGUOI_GIU_TRE" ? "/caregiver/profile" : "/parent/profile";
  const [moThem, setMoThem] = useState(false);

  const dangXuat = async () => {
    await fetch("/api/session", { method: "DELETE" }).catch(() => undefined);
    window.location.replace("/");
  };

  const chinh = vaiTro === "KHACH" ? items : items.filter((i) => i.chinh);
  const them = vaiTro === "KHACH" ? [] : items.filter((i) => !i.chinh);

  return (
    <>
      {/* ---- Desktop: sidebar 88px ---- */}
      <aside className="fixed inset-y-0 left-0 z-40 hidden w-[88px] flex-col items-center border-r border-slate-200 bg-white/95 py-4 backdrop-blur md:flex">
        <Link href="/" aria-label="CareNest — Trang chủ" className="mb-4">
          <LogoMark />
        </Link>
        <nav aria-label="Điều hướng chính" className="min-h-0 w-full flex-1 overflow-y-auto px-2">
          <div className="flex flex-col items-center gap-1">
            {items.map((item) => (
              <SidebarLink key={item.href} item={item} active={laActive(item, pathname)} />
            ))}
          </div>
        </nav>
        {user && (
          <div className="mt-3 flex shrink-0 flex-col items-center gap-2 border-t border-slate-200 pt-3">
            <NotificationBell vaiTro={user.vai_tro} soChuaDoc={user.so_thong_bao_chua_doc} />
            <Link href={hoSo} aria-label={`Hồ sơ của ${user.ho_ten}`} title={user.ho_ten} className="grid size-11 place-items-center rounded-full bg-teal-600 text-sm font-bold text-white ring-2 ring-teal-100">
              {initials(user.ho_ten)}
            </Link>
            <button type="button" onClick={dangXuat} aria-label="Đăng xuất" title="Đăng xuất" className="grid size-12 place-items-center rounded-xl text-slate-600 hover:bg-rose-50 hover:text-rose-600">
              <LogOut className="size-5" />
            </button>
          </div>
        )}
      </aside>

      {/* ---- Chưa đăng nhập: 2 nút góc trên phải ---- */}
      {!user && (
        <div className="absolute right-4 top-4 z-40 flex gap-2">
          <Link href="/auth/login" className={buttonClass("secondary", "sm")}>Đăng nhập</Link>
          <Link href="/auth/register" className={buttonClass("primary", "sm")}>Đăng ký</Link>
        </div>
      )}

      {/* ---- Mobile: thanh trên (logo + chuông) ---- */}
      {user && (
        <div className="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur md:hidden">
          <Link href="/" aria-label="CareNest — Trang chủ" className="flex items-center gap-2 font-bold text-slate-900">
            <LogoMark className="size-9" /> CareNest
          </Link>
          <NotificationBell vaiTro={user.vai_tro} soChuaDoc={user.so_thong_bao_chua_doc} />
        </div>
      )}

      {/* ---- Mobile: thanh tab dưới ---- */}
      <nav aria-label="Điều hướng chính" className="fixed inset-x-0 bottom-0 z-40 flex border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden">
        {chinh.map((item) => (
          <TabLink key={item.href} item={item} active={laActive(item, pathname)} />
        ))}
        {user && (
          <button type="button" onClick={() => setMoThem(true)} className="flex min-h-16 flex-1 flex-col items-center justify-center gap-1 text-[11px] font-semibold text-slate-600">
            <Ellipsis aria-hidden className="size-6" />
            Thêm
          </button>
        )}
      </nav>

      {/* ---- Mobile: bảng "Thêm" ---- */}
      {user && moThem && (
        <div className="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true" aria-label="Thêm chức năng">
          <button type="button" aria-label="Đóng" className="absolute inset-0 bg-slate-900/40" onClick={() => setMoThem(false)} />
          <div className="absolute inset-x-0 bottom-0 rounded-t-3xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-xl animate-fade-in-up">
            <div className="mb-3 flex items-center justify-between">
              <p className="text-lg font-bold text-slate-900">{user.ho_ten}</p>
              <button type="button" onClick={() => setMoThem(false)} aria-label="Đóng" className="grid size-12 place-items-center rounded-xl hover:bg-slate-100">
                <X className="size-6" />
              </button>
            </div>
            <ul className="grid grid-cols-3 gap-2">
              {them.map((item) => {
                const Icon = ICONS[item.icon];
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={() => setMoThem(false)}
                      className={cn(
                        "flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-2xl p-2 text-center text-sm font-semibold",
                        laActive(item, pathname) ? "bg-teal-50 text-teal-700 ring-1 ring-teal-200" : "bg-slate-50 text-slate-700",
                      )}
                    >
                      <Icon aria-hidden className="size-6" />
                      {item.nhan}
                    </Link>
                  </li>
                );
              })}
              <li>
                <button type="button" onClick={dangXuat} className="flex min-h-20 w-full flex-col items-center justify-center gap-1.5 rounded-2xl bg-rose-50 p-2 text-sm font-semibold text-rose-700">
                  <LogOut aria-hidden className="size-6" />
                  Đăng xuất
                </button>
              </li>
            </ul>
          </div>
        </div>
      )}
    </>
  );
}

function SidebarLink({ item, active }: { item: MenuItem; active: boolean }) {
  const Icon = ICONS[item.icon];
  return (
    <Link
      href={item.href}
      aria-current={active ? "page" : undefined}
      className={cn(
        "flex w-full flex-col items-center gap-1 rounded-2xl px-1 py-2 text-center text-[11px] font-semibold leading-tight transition-colors",
        active ? "bg-teal-50 text-teal-700 ring-1 ring-teal-200" : "text-slate-600 hover:bg-slate-50 hover:text-slate-900",
      )}
    >
      <Icon aria-hidden className="size-6" />
      <span className="line-clamp-2">{item.nhan}</span>
    </Link>
  );
}

function TabLink({ item, active }: { item: MenuItem; active: boolean }) {
  const Icon = ICONS[item.icon];
  return (
    <Link
      href={item.href}
      aria-current={active ? "page" : undefined}
      className={cn("flex min-h-16 flex-1 flex-col items-center justify-center gap-1 px-0.5 text-center text-[11px] font-semibold leading-tight", active ? "text-teal-700" : "text-slate-600")}
    >
      <Icon aria-hidden className={cn("size-6", active && "fill-teal-50")} />
      <span className="line-clamp-2">{item.nhan}</span>
    </Link>
  );
}
