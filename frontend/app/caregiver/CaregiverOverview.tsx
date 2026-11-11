"use client";

import { CalendarClock, CircleCheck, Circle, Coins, Inbox, NotebookPen, Play } from "lucide-react";
import Link from "next/link";
import { io } from "next/cache";
import { use, useState } from "react";
import { KycBanner } from "@/components/caregiver/KycBanner";
import { StatusPill } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Money } from "@/components/ui/Money";
import { ErrorState, LoadingState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { addDays, formatDate, todayVN, weekdayName } from "@/lib/format";
import type { CalendarBooking, CalendarDay, CaregiverProfileResponse, Earnings, Paginated, ServicePackage, WorkSchedule } from "@/lib/types";

export function CaregiverOverview() {
  use(io()); // đọc giờ hiện tại → render lúc request (Cache Components)
  const homNay = todayVN();
  const hoSo = useApi<CaregiverProfileResponse>("caregiver/profile");
  const lich = useApi<{ data: WorkSchedule }>("caregiver/work-schedule");
  const goi = useApi<{ data: ServicePackage[] }>("caregiver/services");
  const choDon = useApi<Paginated<unknown>>("bookings", { status: "PENDING", per_page: 1 });
  const choChuoi = useApi<{ data: unknown[] }>("recurring-bookings", { status: "CHO_XAC_NHAN" });
  const sapToi = useApi<Paginated<unknown>>("bookings", { status: "ACCEPTED,CONFIRMED", from: homNay, to: addDays(homNay, 6), per_page: 1 });
  const thuNhap = useApi<{ data: Earnings }>("caregiver/earnings");
  const caHomNay = useApi<{ data: CalendarDay[] }>("caregiver/calendar", { from: homNay, to: homNay });

  const [batDau, setBatDau] = useState<CalendarBooking | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<string>();
  const [thongBao, setThongBao] = useState<string | null>(null);

  if (hoSo.error) return <ErrorState message={hoSo.error} retry={<Button onClick={hoSo.reload}>Thử lại</Button>} />;
  if (!hoSo.data) return <LoadingState />;
  const { user, profile, skills } = hoSo.data.data;

  const checklist = [
    { xong: Boolean(user.anh_dai_dien_url && profile.gioi_thieu), nhan: "Ảnh đại diện & giới thiệu bản thân", href: "/caregiver/profile" },
    { xong: skills.length > 0, nhan: "Ít nhất 1 kỹ năng chuyên môn", href: "/caregiver/profile#ky-nang" },
    { xong: Boolean(goi.data?.data.some((g) => g.dang_hoat_dong)), nhan: "Ít nhất 1 gói giá đang hoạt động", href: "/caregiver/services" },
    { xong: Boolean(lich.data?.data.khung_gio.length), nhan: "Đã khai báo thời gian làm việc", href: "/caregiver/calendar" },
    { xong: profile.trang_thai_kyc === "VERIFIED", nhan: "Hồ sơ KYC đã được duyệt", href: "/caregiver/kyc" },
  ];
  const soXong = checklist.filter((c) => c.xong).length;
  const ca = caHomNay.data?.data[0]?.don_da_nhan ?? [];

  const xacNhanBatDau = async () => {
    if (!batDau) return;
    setDangGui(true);
    setLoi(undefined);
    try {
      const r = await apiFetch<{ message: string }>(`bookings/${batDau.id}/start`, { method: "PATCH" });
      setThongBao(r.message ?? "Đã bắt đầu ca.");
      setBatDau(null);
      caHomNay.reload();
    } catch (e) {
      setLoi(e instanceof ApiError ? e.message : "Không bắt đầu được ca.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <div className="flex flex-col gap-6">
      <div>
        <p className="text-slate-600">Xin chào,</p>
        <h1 className="text-3xl sm:text-4xl">{user.ho_ten}</h1>
      </div>
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      <KycBanner status={profile.trang_thai_kyc} />

      {/* 3 thẻ số */}
      <div className="grid gap-4 sm:grid-cols-3">
        <Kpi
          icon={<Inbox className="size-6" />}
          nhan="Yêu cầu chờ xử lý"
          giaTri={choDon.data && choChuoi.data ? String(choDon.data.meta.total + choChuoi.data.data.length) : null}
          href="/caregiver/bookings"
          mau="orange"
        />
        <Kpi icon={<CalendarClock className="size-6" />} nhan="Ca sắp tới (7 ngày)" giaTri={sapToi.data ? String(sapToi.data.meta.total) : null} href="/caregiver/bookings?tab=sap-toi" mau="teal" />
        <Kpi
          icon={<Coins className="size-6" />}
          nhan="Thu nhập tháng này"
          giaTri={thuNhap.data ? <Money value={thuNhap.data.data.summary.thang.thuc_nhan} className="text-green-700" /> : null}
          href="/caregiver/earnings"
          mau="green"
        />
      </div>

      <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        {/* Ca hôm nay */}
        <Card>
          <h2 className="mb-4 text-2xl">Ca hôm nay · {weekdayName(caHomNay.data?.data[0]?.thu ?? 1)} {formatDate(homNay)}</h2>
          {caHomNay.error ? (
            <ErrorState message={caHomNay.error} retry={<Button onClick={caHomNay.reload}>Thử lại</Button>} />
          ) : caHomNay.loading ? (
            <Skeleton className="h-24" />
          ) : ca.length === 0 ? (
            <p className="rounded-2xl bg-slate-50 p-5 text-slate-600">Hôm nay bạn không có ca làm nào.</p>
          ) : (
            <ul className="flex flex-col gap-3">
              {ca.map((b) => (
                <li key={b.id} className="flex flex-col gap-3 rounded-2xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                  <div className="flex-1">
                    <p className="text-lg font-bold text-slate-900">{b.gio} · Bé {b.ten_tre}</p>
                    <p className="text-sm text-slate-600">{b.ten_phuong_xa ?? ""}</p>
                    <div className="mt-1"><StatusPill trangThai={b.trang_thai} vaiTro="NGUOI_GIU_TRE" /></div>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {b.trang_thai === "CONFIRMED" && (
                      <Button icon={<Play className="size-5" />} onClick={() => { setLoi(undefined); setBatDau(b); }}>Bắt đầu ca</Button>
                    )}
                    {b.trang_thai === "IN_PROGRESS" && (
                      <LinkButton href={`/caregiver/daily-log?booking=${b.id}`} icon={<NotebookPen className="size-5" />}>Ghi nhật ký</LinkButton>
                    )}
                    <LinkButton href={`/caregiver/bookings/${b.id}`} variant="secondary">Chi tiết</LinkButton>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Card>

        {/* Checklist */}
        <Card>
          <h2 className="text-2xl">Hoàn thiện hồ sơ</h2>
          <p className="mt-1 text-slate-600">Đã xong {soXong}/{checklist.length} bước</p>
          <div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
            <div className="h-full rounded-full bg-teal-600 transition-all" style={{ width: `${(soXong / checklist.length) * 100}%` }} />
          </div>
          <ul className="mt-4 flex flex-col gap-2">
            {checklist.map((c) => (
              <li key={c.nhan}>
                <Link href={c.href} className={cn("flex min-h-12 items-center gap-3 rounded-xl px-3 py-2 hover:bg-slate-50", c.xong ? "text-slate-500" : "font-semibold text-slate-900")}>
                  {c.xong ? <CircleCheck aria-hidden className="size-6 shrink-0 text-green-600" /> : <Circle aria-hidden className="size-6 shrink-0 text-slate-300" />}
                  <span className={c.xong ? "line-through" : ""}>{c.nhan}</span>
                  <span className="sr-only">{c.xong ? "(đã xong)" : "(chưa xong)"}</span>
                </Link>
              </li>
            ))}
          </ul>
        </Card>
      </div>

      <ConfirmDialog
        open={batDau !== null}
        title="Bắt đầu ca làm?"
        description={batDau ? `Ca ${batDau.gio} với bé ${batDau.ten_tre}. Phụ huynh sẽ nhận thông báo ca đã bắt đầu.` : undefined}
        cancelText="Chưa bắt đầu"
        confirmText="Bắt đầu ca"
        confirmVariant="primary"
        loading={dangGui}
        error={loi}
        onCancel={() => setBatDau(null)}
        onConfirm={xacNhanBatDau}
      />
    </div>
  );
}

function Kpi({ icon, nhan, giaTri, href, mau }: { icon: React.ReactNode; nhan: string; giaTri: React.ReactNode | null; href: string; mau: "orange" | "teal" | "green" }) {
  const nen = { orange: "bg-orange-50 text-orange-700", teal: "bg-teal-50 text-teal-700", green: "bg-green-50 text-green-700" }[mau];
  return (
    <Link href={href} className="flex items-center gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:shadow-md">
      <span className={cn("grid size-12 shrink-0 place-items-center rounded-2xl", nen)}>{icon}</span>
      <span>
        <span className="block text-sm font-semibold text-slate-600">{nhan}</span>
        <span className="block text-2xl font-bold text-slate-900">{giaTri ?? <Skeleton className="mt-1 h-7 w-20" />}</span>
      </span>
    </Link>
  );
}
