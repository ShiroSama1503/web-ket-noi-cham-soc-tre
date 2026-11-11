"use client";

import { MapPin, Star, X } from "lucide-react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useMemo, useState, type ReactNode } from "react";
import { ScheduleMatchBadge } from "@/components/caregiver/ScheduleMatchBadge";
import { WorkScheduleBars } from "@/components/caregiver/WorkScheduleBars";
import { Avatar } from "@/components/ui/Avatar";
import { KycBadge, SkillTag } from "@/components/ui/Badge";
import { Button, LinkButton } from "@/components/ui/Button";
import { Money } from "@/components/ui/Money";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate } from "@/lib/format";
import { DON_VI_TINH } from "@/lib/labels";
import { docNeed, khungCan, needQuery, thuCan } from "@/lib/need";
import type { CompareItem } from "@/lib/types";

export function CompareView() {
  const params = useSearchParams();
  const router = useRouter();
  const qs = params.toString();
  const ids = useMemo(
    () => [...new Set((params.get("ids") ?? "").split(",").filter((x) => /^\d+$/.test(x)))].slice(0, 3),
    [params],
  );
  const need = useMemo(() => docNeed(new URLSearchParams(qs)), [qs]);
  const nq = needQuery(need);
  const [kq, setKq] = useState<{ key: string; data?: CompareItem[]; loi?: string } | null>(null);
  const [lan, setLan] = useState(0);
  const key = `${ids.join(",")}|${nq}|${lan}`;

  useEffect(() => {
    if (ids.length === 0) return;
    const ac = new AbortController();
    apiFetch<{ data: CompareItem[] }>(`caregivers/compare?ids=${ids.join(",")}${nq ? `&${nq}` : ""}`, { signal: ac.signal })
      .then((r) => setKq({ key, data: r.data }))
      .catch((e) => !ac.signal.aborted && setKq({ key, loi: e instanceof ApiError ? e.message : "Không tải được dữ liệu so sánh." }));
    return () => ac.abort();
  }, [ids, nq, key]);

  const boKhoi = (id: number) => {
    const con = ids.filter((x) => x !== String(id));
    const q = new URLSearchParams(qs);
    if (con.length) q.set("ids", con.join(","));
    else q.delete("ids");
    router.replace(`/parent/compare?${q.toString()}`, { scroll: false });
  };

  const veTimKiem = `/parent/search${nq ? `?${nq}` : ""}`;

  if (ids.length === 0) {
    return <EmptyState title="Chưa chọn người để so sánh" description="Ở trang tìm kiếm, tick ô “So sánh” trên 2–3 thẻ người giữ trẻ." action={<LinkButton href={veTimKiem}>Về trang tìm kiếm</LinkButton>} />;
  }
  if (!kq || kq.key !== key) return <LoadingState />;
  if (kq.loi) return <ErrorState message={kq.loi} retry={<Button onClick={() => setLan((n) => n + 1)}>Thử lại</Button>} />;
  const ds = kq.data!;
  if (ds.length === 0) {
    return <EmptyState title="Không còn hồ sơ nào để so sánh" description="Các hồ sơ đã chọn hiện không công khai." action={<LinkButton href={veTimKiem}>Về trang tìm kiếm</LinkButton>} />;
  }

  const cot = `minmax(7rem,9rem) repeat(${ds.length}, minmax(17rem,1fr))`;

  return (
    <div className="flex flex-col gap-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <p className="text-slate-600">Kéo ngang để xem đủ các cột trên điện thoại. Khung viền cam là thời gian bạn cần.</p>
        <Link href={veTimKiem} className="font-semibold text-teal-700 hover:underline">← Quay lại tìm kiếm</Link>
      </div>
      <div className="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div className="min-w-fit">
          <div className="grid" style={{ gridTemplateColumns: cot }}>
            <div className="sticky left-0 z-10 bg-slate-50" />
            {ds.map((c) => (
              <div key={c.id} className="flex flex-col items-center gap-2 border-l border-slate-200 p-4 text-center">
                <Avatar name={c.ho_ten} src={c.anh_dai_dien_url} size={72} verified={c.trang_thai_kyc === "VERIFIED"} />
                <p className="text-xl font-bold text-slate-900">{c.ho_ten}</p>
                {c.trang_thai_kyc === "VERIFIED" && <KycBadge />}
                <Button variant="ghost" size="sm" icon={<X className="size-4" />} onClick={() => boKhoi(c.id)}>Bỏ khỏi so sánh</Button>
              </div>
            ))}
          </div>
          <Hang ds={ds} cot={cot} nhan="Tổng quan">
            {(c) => (
              <div className="flex flex-col gap-1.5 text-slate-700">
                <span className="inline-flex items-center gap-1 font-semibold">
                  <Star aria-hidden className="size-4 fill-amber-400 text-amber-400" />
                  {c.so_luot_danh_gia > 0 ? `${c.diem_danh_gia_tb.toFixed(1)} ★ (${c.so_luot_danh_gia} nhận xét)` : "Chưa có đánh giá"}
                </span>
                <span>{c.kinh_nghiem_nam} năm kinh nghiệm</span>
                {c.ten_tinh_thanh && <span className="inline-flex items-center gap-1"><MapPin aria-hidden className="size-4" />{[c.ten_phuong_xa, c.ten_tinh_thanh].filter(Boolean).join(", ")}</span>}
                <span>Giá từ <Money value={c.hourly_rate} hauTo={c.hourly_rate != null ? "/giờ" : undefined} /></span>
                <span className={c.trang_thai_nhan_viec === "DANG_NHAN" ? "font-semibold text-green-700" : "font-semibold text-slate-500"}>
                  {c.trang_thai_nhan_viec === "DANG_NHAN" ? "● Đang nhận việc" : `Tạm ngưng${c.tam_ngung_den ? ` đến ${formatDate(c.tam_ngung_den).slice(0, 5)}` : ""}`}
                </span>
              </div>
            )}
          </Hang>
          <Hang ds={ds} cot={cot} nhan="Thời gian làm việc">
            {(c) => (
              <div className="flex flex-col gap-3">
                <p className="text-sm font-medium text-slate-800">{c.work_schedule.tom_tat}</p>
                {c.schedule_match && <ScheduleMatchBadge match={c.schedule_match} />}
                <WorkScheduleBars compact khungGio={c.work_schedule.khung_gio} canThu={thuCan(need)} canKhung={khungCan(need)} />
              </div>
            )}
          </Hang>
          <Hang ds={ds} cot={cot} nhan="Kỹ năng">
            {(c) => (c.skills.length ? <div className="flex flex-wrap gap-2">{c.skills.map((s) => <SkillTag key={s.skill_id}>{s.ten}</SkillTag>)}</div> : <span className="text-slate-500">Chưa khai báo</span>)}
          </Hang>
          <Hang ds={ds} cot={cot} nhan="Gói dịch vụ & giá">
            {(c) => (
              <ul className="flex flex-col gap-2">
                {c.pricing_packages.map((g) => (
                  <li key={g.id} className="flex justify-between gap-2">
                    <span className="text-slate-700">{g.ten_goi_dich_vu}</span>
                    <Money value={g.don_gia} hauTo={DON_VI_TINH[g.don_vi_tinh].hauTo} />
                  </li>
                ))}
                {c.pricing_packages.length === 0 && <li className="text-slate-500">Chưa có gói</li>}
              </ul>
            )}
          </Hang>
          <Hang ds={ds} cot={cot} nhan="">
            {(c) => (
              <div className="flex flex-col gap-2">
                {c.trang_thai_nhan_viec === "DANG_NHAN" && (
                  <LinkButton href={`/parent/booking?caregiverId=${c.id}${nq ? `&${nq}` : ""}`} variant="accent">Đặt lịch với người này</LinkButton>
                )}
                <LinkButton href={`/parent/caregiver/${c.id}${nq ? `?${nq}` : ""}`} variant="secondary">Xem hồ sơ</LinkButton>
              </div>
            )}
          </Hang>
        </div>
      </div>
    </div>
  );
}

function Hang({ nhan, ds, cot, children }: { nhan: string; ds: CompareItem[]; cot: string; children: (c: CompareItem) => ReactNode }) {
  return (
    <div className="grid border-t border-slate-200" style={{ gridTemplateColumns: cot }}>
      <div className="sticky left-0 z-10 bg-slate-50 p-4 text-sm font-bold text-slate-700">{nhan}</div>
      {ds.map((c) => <div key={c.id} className="border-l border-slate-200 p-4">{children(c)}</div>)}
    </div>
  );
}
