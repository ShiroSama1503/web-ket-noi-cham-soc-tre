import {
  Baby, CalendarCheck, CalendarDays, Coins, House, Inbox, LayoutDashboard, LogIn, MessageCircle,
  NotebookPen, Search, ShieldCheck, Star, Tags, UserRound, Wallet, type LucideIcon,
} from "lucide-react";
import type { IconName } from "./menu";

export const ICONS: Record<IconName, LucideIcon> = {
  home: House, search: Search, user: UserRound, baby: Baby, calendarCheck: CalendarCheck, notebook: NotebookPen,
  message: MessageCircle, star: Star, wallet: Wallet, layout: LayoutDashboard, calendar: CalendarDays,
  inbox: Inbox, coins: Coins, tags: Tags, shield: ShieldCheck, login: LogIn,
};
