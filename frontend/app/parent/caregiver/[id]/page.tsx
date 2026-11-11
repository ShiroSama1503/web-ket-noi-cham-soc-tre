import { CalendarCheck, Camera, MapPin, PhoneCall, ShieldCheck, Star } from "lucide-react";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { AvailabilityPanel } from "@/components/caregiver/AvailabilityPanel";
import { PageContainer } from "@/components/layout/AppFrame";
import { Avatar } from "@/components/ui/Avatar";
import { KycBadge, SkillTag } from "@/components/ui/Badge";
import { LinkButton } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Money } from "@/components/ui/Money";
import { StarRating } from "@/components/ui/StarRating";
import { ErrorState, LoadingState } from "@/components/ui/States";
import { ServerApiError, serverFetch } from "@/lib/api-server";
import { formatDate } from "@/lib/format";
import { DON_VI_TINH, LOAI_DICH_VU, MUC_DO_KY_NANG } from "@/lib/labels";
import { coNeed, docNeed, needQuery } from "@/lib/need";
import type { CaregiverDetail } from "@/lib/types";

export const metadata: Metadata = { title: "Hồ sơ người giữ trẻ" };

/** 05 §6.2 — công khai; 2 cột 70/30. */
export default function CaregiverDetailPage(props: PageProps<"/parent/caregiver/[id]">) {
  return (
    <PageContainer>
      <Suspense fallback={<LoadingState text="Đang tải hồ sơ..." />}>
        <Detail {...props} />
      </Suspense>
    </PageContainer>
  );
}

async function Detail({ params, searchParams }: PageProps<"/parent/caregiver/[id]">) {
  const { id } = await params;
  if (!/^\d+$/.test(id)) notFound();
  const sp = await searchParams;
  const q = new URLSearchParams();
  for (const [k, v] of Object.entries(sp)) if (typeof v === "string") q.set(k, v);
  const need = docNeed(q);
  const nq = needQuery(need);

  let d: CaregiverDetail;
  try {
    d = (await serverFetch<{ data: CaregiverDetail }>(`caregivers/${id}`, { auth: false })).data;
  } catch (e) {
    if (e instanceof ServerApiError && e.status === 404) notFound();
    return <ErrorState message="Không tải được hồ sơ người giữ trẻ. Vui lòng thử lại." retry={<a href="" className="font-semibold text-teal-700 underline">Thử lại</a>} />;
  }

  // Độ phù hợp lịch (nếu phụ huynh đã chọn "Tôi cần…"): lấy từ compare 1 người — cùng thuật toán với trang tìm kiếm.
  let match = null;
  if (coNeed(need)) {
    match = await serverFetch<{ data: { schedule_match?: CaregiverDetail["caregiver"]["schedule_match"] }[] }>(`caregivers/compare?ids=${id}&${nq}`, { auth: false })
      .then((r) => r.data[0]?.schedule_match ?? null)
      .catch(() => null);
  }

  const c = d.caregiver;
  const lich = d.work_schedule;
  const dangNhan = lich.trang_thai_nhan_viec === "DANG_NHAN";
  const theoGio = d.pricing_packages.filter((g) => g.don_vi_tinh === "THEO_GIO").sort((a, b) => a.don_gia - b.don_gia)[0];
  const reNhat = [...d.pricing_packages].sort((a, b) => a.don_gia - b.don_gia)[0];
  const bookingBase = dangNhan ? `/parent/booking?caregiverId=${c.id}${nq ? `&${nq}` : ""}` : null;
  const khuVuc = [c.ten_phuong_xa, c.ten_tinh_thanh].filter(Boolean).join(", ");
  const hotline = process.env.NEXT_PUBLIC_SUPPORT_HOTLINE ?? "1900 1234";

  return (
    <div className="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
      <div className="flex min-w-0 flex-col gap-6">
        {/* Đầu hồ sơ */}
        <Card className="flex flex-col gap-5 sm:flex-row">
          <Avatar name={c.ho_ten} src={c.anh_dai_dien_url} size={112} verified={c.trang_thai_kyc === "VERIFIED"} />
          <div className="flex flex-col gap-3">
            <h1 className="text-3xl">{c.ho_ten}</h1>
            {c.trang_thai_kyc === "VERIFIED" && <KycBadge />}
            <p className="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-700">
              <span className="inline-flex items-center gap-1 font-semibold">
                <Star aria-hidden className="size-5 fill-amber-400 text-amber-400" />
                {c.so_luot_danh_gia > 0 ? `${c.diem_danh_gia_tb.toFixed(1)} (${c.so_luot_danh_gia} nhận xét)` : "Chưa có đánh giá"}
              </span>
              <span>{c.kinh_nghiem_nam} năm kinh nghiệm</span>
              {khuVuc && <span className="inline-flex items-center gap-1"><MapPin aria-hidden className="size-4" />{khuVuc}</span>}
            </p>
            {c.gioi_thieu && <p className="whitespace-pre-line text-slate-700">{c.gioi_thieu}</p>}
          </div>
        </Card>

        {/* Kỹ năng */}
        <Card>
          <h2 className="mb-4 text-2xl">Kỹ năng & Môn học kèm cặp</h2>
          {d.skills.length === 0 ? (
            <p className="text-slate-600">Chưa khai báo kỹ năng.</p>
          ) : (
            <ul className="grid gap-3 sm:grid-cols-2">
              {d.skills.map((s) => (
                <li key={s.id} className="rounded-2xl border border-slate-200 p-4">
                  <p className="flex flex-wrap items-center gap-2 font-bold text-slate-900">
                    {s.ten}
                    {s.muc_do && <SkillTag>{MUC_DO_KY_NANG[s.muc_do]}</SkillTag>}
                  </p>
                  {s.kinh_nghiem_nam != null && <p className="mt-1 text-sm text-slate-600">{s.kinh_nghiem_nam} năm kinh nghiệm</p>}
                  {s.mo_ta_kinh_nghiem && <p className="mt-2 text-slate-700">{s.mo_ta_kinh_nghiem}</p>}
                </li>
              ))}
            </ul>
          )}
        </Card>

        {/* Bảng giá */}
        <Card>
          <h2 className="mb-4 text-2xl">Bảng giá dịch vụ đã niêm yết</h2>
          {d.pricing_packages.length === 0 ? (
            <p className="text-slate-600">Chưa có gói dịch vụ.</p>
          ) : (
            <ul className="divide-y divide-slate-100">
              {d.pricing_packages.map((g) => (
                <li key={g.id} className="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-bold text-slate-900">{g.ten_goi_dich_vu}</p>
                    <p className="text-sm text-slate-600">{LOAI_DICH_VU[g.loai_dich_vu]}{g.mo_ta ? ` · ${g.mo_ta}` : ""}</p>
                  </div>
                  <Money value={g.don_gia} hauTo={DON_VI_TINH[g.don_vi_tinh].hauTo} className="text-lg" />
                </li>
              ))}
            </ul>
          )}
        </Card>

        <AvailabilityPanel caregiverId={c.id} schedule={lich} needQs={nq} match={match} bookingBase={bookingBase} />

        {/* Đánh giá */}
        <Card>
          <h2 className="mb-4 text-2xl">Đánh giá từ các phụ huynh khác</h2>
          {d.reviews.length === 0 ? (
            <p className="text-slate-600">Chưa có đánh giá nào.</p>
          ) : (
            <ul className="flex flex-col gap-4">
              {d.reviews.map((r) => (
                <li key={r.id} className="rounded-2xl border border-slate-200 p-4">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="flex items-center gap-3">
                      <StarRating value={r.so_sao} size={20} />
                      <span className="font-semibold text-slate-900">{r.ten_phu_huynh}</span>
                    </span>
                    <span className="text-sm text-slate-500">{formatDate(r.created_at)}</span>
                  </div>
                  {r.nhan_xet && <p className="mt-2 text-slate-700">{r.nhan_xet}</p>}
                  <p className="mt-2 flex flex-wrap gap-x-4 text-sm text-slate-600">
                    <span>An toàn: <strong>{r.diem_an_toan}/5</strong></span>
                    <span>Chuyên môn: <strong>{r.diem_chuyen_mon}/5</strong></span>
                    <span>Thái độ: <strong>{r.diem_thai_do}/5</strong></span>
                  </p>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>

      {/* Cột phải sticky */}
      <aside className="lg:sticky lg:top-6 lg:self-start">
        <Card className="flex flex-col gap-5">
          <div>
            <p className="text-sm font-semibold text-slate-600">{theoGio ? "Đơn giá theo giờ" : "Giá từ"}</p>
            {theoGio || reNhat ? (
              <Money value={(theoGio ?? reNhat).don_gia} hauTo={DON_VI_TINH[(theoGio ?? reNhat).don_vi_tinh].hauTo} className="text-3xl" />
            ) : (
              <p className="text-lg text-slate-600">Chưa niêm yết giá</p>
            )}
          </div>
          <ul className="flex flex-col gap-3 rounded-2xl bg-teal-50 p-4 text-slate-800">
            <li className="flex gap-2"><ShieldCheck aria-hidden className="size-5 shrink-0 text-teal-600" />Hồ sơ đã kiểm duyệt CCCD & Bằng cấp</li>
            <li className="flex gap-2"><CalendarCheck aria-hidden className="size-5 shrink-0 text-teal-600" />Cọc 30% giữ lịch, CareNest giữ tiền đến khi ca hoàn thành</li>
            <li className="flex gap-2"><Camera aria-hidden className="size-5 shrink-0 text-teal-600" />Nhật ký ảnh theo giờ trong ca làm</li>
          </ul>
          {bookingBase ? (
            <LinkButton href={bookingBase} variant="accent" size="lg" className="h-auto min-h-14 py-3 text-center">Đặt Lịch Với Cô/Thầy Ngay</LinkButton>
          ) : (
            <button type="button" disabled className="h-14 rounded-xl bg-slate-200 font-semibold text-slate-500">Đặt Lịch Với Cô/Thầy Ngay</button>
          )}
          <p className={dangNhan ? "font-semibold text-green-700" : "font-semibold text-slate-500"}>
            {dangNhan ? "● Đang nhận việc" : `Tạm ngưng nhận việc${lich.tam_ngung_den ? ` đến ${formatDate(lich.tam_ngung_den).slice(0, 5)}` : ""}`}
          </p>
          <a href={`tel:${hotline.replace(/\s/g, "")}`} className="flex items-center gap-2 text-slate-700">
            <PhoneCall aria-hidden className="size-5 text-rose-600" /> Hỗ trợ: <strong>{hotline}</strong>
          </a>
        </Card>
      </aside>
    </div>
  );
}
