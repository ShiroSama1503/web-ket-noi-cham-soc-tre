"use client";

import { ArrowLeft, MapPinned, PhoneCall, TriangleAlert } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { BookingActions } from "@/components/caregiver/BookingActions";
import { Badge, StatusPill } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { MedicalNote } from "@/components/ui/Notes";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { useApi } from "@/hooks/useApi";
import { formatDate, formatDateTime, formatMoney, formatTime, isoWeekday, weekdayName } from "@/lib/format";
import { NHOM_MAU, THANH_TOAN_PHIA_GT, TRANG_THAI_DON } from "@/lib/labels";
import type { Booking, FamilyProfile } from "@/lib/types";

const CO_HO_SO = ["ACCEPTED", "CONFIRMED", "IN_PROGRESS", "WAITING_PARENT_CONFIRMATION", "DISPUTED", "COMPLETED"];

export function FamilyProfileView({ id }: { id: number }) {
  const don = useApi<{ data: Booking }>(`bookings/${id}`);
  const coHoSo = don.data ? CO_HO_SO.includes(don.data.data.trang_thai) : false;
  const fp = useApi<{ data: FamilyProfile }>(coHoSo ? `bookings/${id}/family-profile` : null);
  const [thongBao, setThongBao] = useState<string | null>(null);

  if (don.error) {
    return <EmptyState title="Không tìm thấy ca làm" description={don.error} action={<LinkButton href="/caregiver/bookings">Về danh sách yêu cầu</LinkButton>} />;
  }
  if (!don.data) return <LoadingState />;
  const b = don.data.data;
  const p = fp.data?.data;
  const tt = THANH_TOAN_PHIA_GT[b.trang_thai_tam_giu];
  const sdt = p?.parent.emergencyPhone ?? p?.parent.phone ?? b.phu_huynh.so_dien_thoai;

  return (
    <div className="flex flex-col gap-6 pb-24">
      <Link href="/caregiver/bookings" className="inline-flex w-fit items-center gap-1.5 font-semibold text-teal-700 hover:underline"><ArrowLeft aria-hidden className="size-5" />Danh sách yêu cầu</Link>
      <div>
        <h1 className="text-3xl">Ca #{b.id} • {weekdayName(isoWeekday(b.thoi_gian_bat_dau.slice(0, 10)))} {formatDate(b.thoi_gian_bat_dau)} • {formatTime(b.thoi_gian_bat_dau)}–{formatTime(b.thoi_gian_ket_thuc)}</h1>
        <div className="mt-2 flex flex-wrap gap-2">
          <StatusPill trangThai={b.trang_thai} vaiTro="NGUOI_GIU_TRE" />
          {tt && <Badge mau={tt.mau}>{tt.nhan}</Badge>}
        </div>
      </div>
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      <Card className="flex flex-col gap-3">
        <p className="text-slate-700">{b.ten_goi_dich_vu_snapshot} · Thù lao {formatMoney(b.tong_tien)} · Phí nền tảng {b.ty_le_phi_nen_tang ?? 10}% · <strong className="text-green-700">Thực nhận {formatMoney(b.tien_nguoi_giu_tre_nhan)}</strong></p>
        <BookingActions b={b} compact onDone={(m) => { setThongBao(m); don.reload(); fp.reload(); }} />
      </Card>

      {!coHoSo ? (
        <Banner tone="info">Hồ sơ chi tiết của gia đình và bé (dị ứng, lưu ý y tế, số điện thoại) hiển thị sau khi bạn chấp nhận ca.</Banner>
      ) : fp.error ? (
        <ErrorState message={fp.error} retry={<Button onClick={fp.reload}>Thử lại</Button>} />
      ) : !p ? (
        <LoadingState text="Đang tải hồ sơ gia đình..." />
      ) : (
        <>
          {p.children.map((c) => (
            <div key={c.id} className="flex flex-col gap-4">
              {c.allergies.length > 0 ? (
                <div role="alert" className="rounded-3xl border-2 border-rose-300 bg-rose-50 p-5 text-rose-900">
                  <p className="flex items-center gap-2 text-xl font-bold"><TriangleAlert aria-hidden className="size-7" /> DỊ ỨNG — CHÚ Ý QUAN TRỌNG</p>
                  <ul className="mt-2 flex flex-wrap gap-2">
                    {c.allergies.map((a) => <li key={a} className="rounded-xl bg-white px-4 py-2 text-xl font-bold text-rose-700 ring-1 ring-rose-200">{a}</li>)}
                  </ul>
                </div>
              ) : (
                <p className="rounded-2xl bg-green-50 p-4 font-semibold text-green-800">Bé {c.name}: chưa ghi nhận dị ứng.</p>
              )}
              {c.medicalNotes && <MedicalNote>{c.medicalNotes}</MedicalNote>}
              <Card>
                <h2 className="text-2xl">Bé {c.name}</h2>
                <dl className="mt-3 grid gap-3 sm:grid-cols-3">
                  <O nhan="Tuổi" v={c.age != null ? `${c.age} tuổi` : "Chưa rõ"} />
                  <O nhan="Giới tính" v={c.gender ?? "Chưa rõ"} />
                  <O nhan="Nhóm máu" v={c.bloodType ? NHOM_MAU[c.bloodType as keyof typeof NHOM_MAU] ?? c.bloodType : "Chưa rõ"} />
                </dl>
                {c.personality && <p className="mt-3"><strong className="text-slate-900">Tính cách: </strong>{c.personality}</p>}
                {c.hobbies && <p className="mt-1"><strong className="text-slate-900">Sở thích: </strong>{c.hobbies}</p>}
              </Card>
            </div>
          ))}

          <Card>
            <h2 className="text-2xl">Mục tiêu / dặn dò của phụ huynh</h2>
            <p className="mt-2 whitespace-pre-line text-slate-700">{p.parent.note || b.ghi_chu_yeu_cau || "Phụ huynh không để lại ghi chú."}</p>
          </Card>

          <Card className="flex flex-col gap-3">
            <h2 className="text-2xl">Phụ huynh & địa chỉ</h2>
            <p className="text-lg"><strong>{p.parent.name}</strong>{p.parent.phone && <> · <a href={`tel:${p.parent.phone}`} className="font-semibold text-teal-700">{p.parent.phone}</a></>}</p>
            {p.parent.emergencyPhone && p.parent.emergencyPhone !== p.parent.phone && <p>SĐT khẩn cấp: <a href={`tel:${p.parent.emergencyPhone}`} className="font-semibold text-rose-700">{p.parent.emergencyPhone}</a></p>}
            <p className="text-slate-700">{p.parent.address ?? b.dia_chi_cham_soc}</p>
            {p.parent.mapUrl && <LinkButton href={p.parent.mapUrl} target="_blank" rel="noopener noreferrer" variant="secondary" icon={<MapPinned className="size-5" />} className="w-fit">Mở chỉ đường trên Google Maps</LinkButton>}
          </Card>
        </>
      )}

      {b.history && b.history.length > 0 && (
        <Card>
          <h2 className="mb-3 text-2xl">Lịch sử trạng thái</h2>
          <ol className="relative flex flex-col gap-4 border-l-2 border-slate-200 pl-5">
            {b.history.map((h, i) => (
              <li key={i}>
                <span aria-hidden className="absolute -left-[7px] mt-1.5 size-3 rounded-full bg-teal-600" />
                <p className="font-semibold text-slate-900">{TRANG_THAI_DON[h.trang_thai_moi].nguoiGiuTre}</p>
                <p className="text-sm text-slate-500">{formatDateTime(h.created_at)}{h.loai_tac_nhan === "SYSTEM" ? " · Hệ thống" : h.loai_tac_nhan === "ADMIN" ? " · CareNest" : ""}</p>
                {h.ly_do && <p className="text-slate-700">{h.ly_do}</p>}
              </li>
            ))}
          </ol>
        </Card>
      )}

      {sdt && coHoSo && (
        <a href={`tel:${sdt}`} className="fixed bottom-20 right-4 z-30 inline-flex h-14 items-center gap-2 rounded-full bg-rose-600 px-6 font-bold text-white shadow-xl hover:bg-rose-700 md:bottom-6">
          <PhoneCall aria-hidden className="size-6" /> Gọi phụ huynh khẩn cấp
        </a>
      )}
    </div>
  );
}

function O({ nhan, v }: { nhan: string; v: string }) {
  return <div className="rounded-2xl bg-slate-50 p-3"><dt className="text-sm text-slate-500">{nhan}</dt><dd className="text-lg font-semibold text-slate-900">{v}</dd></div>;
}
