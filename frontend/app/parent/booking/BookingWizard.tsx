"use client";

import { CalendarDays, CircleCheck, Repeat, ShieldCheck } from "lucide-react";
import { io } from "next/cache";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { use, useEffect, useMemo, useState } from "react";
import { Avatar } from "@/components/ui/Avatar";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { CancelPolicyTable } from "@/components/ui/CancelPolicyTable";
import { Card } from "@/components/ui/Card";
import { Textarea } from "@/components/ui/Field";
import { Money } from "@/components/ui/Money";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { Stepper } from "@/components/ui/Stepper";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { addDays, formatDate, formatDateTime, formatMoney, isoWeekday, todayVN, weekdayName } from "@/lib/format";
import { DON_VI_TINH, THU } from "@/lib/labels";
import { phut } from "@/lib/need";
import type { CaregiverDetail, Child, CreateBookingResult, FreeDay, PhuongThucThanhToan, ProfileResponse, Quote } from "@/lib/types";

const BUOC = ["Bé, gói & thời gian", "Yêu cầu & dặn dò", "Chi phí & thanh toán"];
const SO_NGAY = 28; // 4 tuần tới
const gio = (p: number) => `${String(Math.floor(p / 60)).padStart(2, "0")}:${String(p % 60).padStart(2, "0")}`;

export function BookingWizard() {
  use(io()); // đọc "hôm nay" → render lúc request
  const params = useSearchParams();
  const caregiverId = params.get("caregiverId");
  const homNay = todayVN();

  const gt = useApi<{ data: CaregiverDetail }>(caregiverId ? `caregivers/${caregiverId}` : null);
  const tre = useApi<{ data: Child[] }>("children");
  const hoSo = useApi<ProfileResponse>("auth/profile");
  const trong = useApi<{ data: FreeDay[] }>(caregiverId ? `caregivers/${caregiverId}/free-time` : null, { from: homNay, to: addDays(homNay, SO_NGAY - 1) });

  if (!caregiverId) return <EmptyState title="Chưa chọn người giữ trẻ" description="Hãy chọn người giữ trẻ trước khi đặt lịch." action={<LinkButton href="/parent/search">Tìm người giữ trẻ</LinkButton>} />;
  const loi = gt.error ?? tre.error ?? hoSo.error;
  if (loi) return <ErrorState message={loi} retry={<Button onClick={() => { gt.reload(); tre.reload(); hoSo.reload(); trong.reload(); }}>Thử lại</Button>} />;
  if (!gt.data || !tre.data || !hoSo.data) return <LoadingState text="Đang tải thông tin đặt lịch..." />;

  return (
    <Wizard
      d={gt.data.data}
      dsTre={tre.data.data}
      profile={hoSo.data.data}
      freeDays={trong.data?.data ?? null}
      freeError={trong.error}
      reloadFree={trong.reload}
      init={{ date: params.get("date"), from: params.get("from"), to: params.get("to") }}
    />
  );
}

interface WizardProps {
  d: CaregiverDetail;
  dsTre: Child[];
  profile: ProfileResponse["data"];
  freeDays: FreeDay[] | null;
  freeError?: string;
  reloadFree: () => void;
  init: { date: string | null; from: string | null; to: string | null };
}

function Wizard({ d, dsTre, profile, freeDays, freeError, reloadFree, init }: WizardProps) {
  const c = d.caregiver;
  const goiMacDinh = d.pricing_packages.find((g) => g.don_vi_tinh === "THEO_GIO") ?? d.pricing_packages[0];
  // Nối phường/tỉnh vào địa chỉ chi tiết nếu chưa có (bỏ tiền tố "Phường"/"Xã" khi so).
  const coSan = (profile.profile.dia_chi_chi_tiet ?? "").toLowerCase();
  const diaChiHoSo = [
    profile.profile.dia_chi_chi_tiet,
    ...[profile.profile.ten_phuong_xa, profile.profile.ten_tinh_thanh].filter((x) => x && !coSan.includes(x.replace(/^(Phường|Xã|Thị trấn)\s+/i, "").toLowerCase())),
  ].filter(Boolean).join(", ");

  const [buoc, setBuoc] = useState(1);
  const [treId, setTreId] = useState<number | null>(dsTre.length === 1 ? dsTre[0].id : null);
  const [goiId, setGoiId] = useState<number | null>(goiMacDinh?.id ?? null);
  const [ngay, setNgay] = useState<string | null>(init.date);
  const [tu, setTu] = useState<string | null>(init.from);
  const [den, setDen] = useState<string | null>(init.to);
  const [lapLai, setLapLai] = useState(false);
  const [soTuan, setSoTuan] = useState(8);
  const [diaChi, setDiaChi] = useState(diaChiHoSo);
  const [kyNang, setKyNang] = useState<string[]>([]);
  const [ghiChu, setGhiChu] = useState("");
  const [cachTra, setCachTra] = useState<PhuongThucThanhToan>("COC");
  const [daDoc, setDaDoc] = useState(false);
  const [thangXem, setThangXem] = useState(0);
  const [baoGia, setBaoGia] = useState<{ key: string; data?: Quote; loi?: string } | null>(null);
  const [canhBao, setCanhBao] = useState<string[] | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [loiGui, setLoiGui] = useState<string | null>(null);
  const [ketQua, setKetQua] = useState<CreateBookingResult | null>(null);

  const ngayTrong = useMemo(() => new Map((freeDays ?? []).map((f) => [f.ngay, f])), [freeDays]);
  const ngayChon = ngay ? ngayTrong.get(ngay) : undefined;
  const be = dsTre.find((t) => t.id === treId);

  // Khoảng trống chứa giờ đã chọn → giới hạn dropdown giờ.
  const khoang = ngayChon?.con_trong.find((k) => tu && phut(tu) >= phut(k.start) && phut(tu) < phut(k.end)) ?? null;
  const gioBatDau = khoang ? range(phut(khoang.start), phut(khoang.end) - 60) : [];
  const gioKetThuc = khoang && tu ? range(phut(tu) + 60, phut(khoang.end)) : [];
  const soGio = tu && den ? (phut(den) - phut(tu)) / 60 : 0;

  // Báo giá: gọi lại mỗi khi đủ dữ liệu cốt lõi (debounce 400ms). Lỗi 422 (ngoài giờ làm, đặt trước quá sát…) hiện ngay ở bước 1.
  const body = treId && goiId && ngay && tu && den && phut(den) > phut(tu)
    ? {
        nguoi_giu_tre_id: c.id,
        tre_nho_id: treId,
        bang_gia_dich_vu_id: goiId,
        thoi_gian_bat_dau: `${ngay}T${tu}`,
        thoi_gian_ket_thuc: `${ngay}T${den}`,
        ...(lapLai ? { lap_lai_so_tuan: soTuan } : { phuong_thuc_thanh_toan: cachTra }),
        dia_chi_cham_soc: diaChi.trim() || null,
      }
    : null;
  const khoaBaoGia = body ? JSON.stringify(body) : null;
  useEffect(() => {
    if (!khoaBaoGia) return;
    const ac = new AbortController();
    const t = setTimeout(() => {
      apiFetch<{ data: Quote }>("bookings/quote", { body: JSON.parse(khoaBaoGia), signal: ac.signal })
        .then((r) => setBaoGia({ key: khoaBaoGia, data: r.data }))
        .catch((e) => !ac.signal.aborted && setBaoGia({ key: khoaBaoGia, loi: e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không tính được chi phí." }));
    }, 400);
    return () => { clearTimeout(t); ac.abort(); };
  }, [khoaBaoGia]);
  const bg = baoGia?.key === khoaBaoGia ? baoGia : null;
  const q = bg?.data;

  const kiemTraBuoc1 = (): string[] => {
    const l: string[] = [];
    if (!treId) l.push("Chọn bé cần chăm sóc.");
    if (!goiId) l.push("Chọn gói dịch vụ.");
    if (!ngay) l.push("Chọn ngày làm việc.");
    if (!tu || !den) l.push("Chọn giờ bắt đầu và giờ kết thúc.");
    else if (phut(den) <= phut(tu)) l.push("Giờ kết thúc phải sau giờ bắt đầu.");
    else if (phut(den) - phut(tu) < 60) l.push("Ca làm tối thiểu 1 giờ.");
    if (!diaChi.trim()) l.push("Nhập địa chỉ chăm sóc trẻ.");
    if (l.length === 0) {
      if (!bg) l.push("Đang kiểm tra lịch trống, vui lòng đợi giây lát.");
      else if (bg.loi) l.push(bg.loi);
      else if (lapLai && q && q.buoi.length < 2) l.push("Lịch định kỳ cần ít nhất 2 buổi còn trống.");
    }
    return l;
  };

  const tiep = () => {
    if (buoc === 1) {
      const l = kiemTraBuoc1();
      setCanhBao(l.length ? l : null);
      if (l.length) return;
    }
    setCanhBao(null);
    setBuoc((b) => b + 1);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  const gui = async () => {
    if (!body) return;
    setLoiGui(null);
    setDangGui(true);
    const ghiChuGui = [kyNang.length ? `Kỹ năng mong muốn: ${kyNang.join(", ")}` : "", ghiChu.trim()].filter(Boolean).join("\n");
    try {
      const r = await apiFetch<{ data: CreateBookingResult }>("bookings", { body: { ...body, ghi_chu_yeu_cau: ghiChuGui || null } });
      setKetQua(r.data);
      window.scrollTo({ top: 0 });
    } catch (e) {
      if (e instanceof ApiError && e.status === 409) {
        setLoiGui("Khung giờ này vừa có người đặt. Vui lòng chọn giờ khác.");
        setTu(null); setDen(null);
        reloadFree();
        setBuoc(1);
      } else {
        setLoiGui(e instanceof ApiError ? (Object.values(e.errors).flat()[0] ?? e.message) : "Không gửi được yêu cầu.");
      }
    } finally {
      setDangGui(false);
    }
  };

  // ---------------------------------------------------------------- Thành công
  if (ketQua) {
    return (
      <Card className="flex flex-col items-center gap-4 text-center">
        <CircleCheck aria-hidden className="size-16 text-green-600" />
        <h1 className="text-3xl">Đã gửi yêu cầu đặt lịch</h1>
        <p className="text-xl font-bold text-slate-900">{ketQua.series_id ? `Lịch định kỳ #DK${ketQua.series_id} — ${ketQua.booking_ids.length} buổi` : `Mã lịch hẹn #${ketQua.booking_id}`}</p>
        <p className="max-w-xl text-slate-700">
          {c.ho_ten} sẽ phản hồi{q?.han_phan_hoi ? ` trước ${formatDateTime(q.han_phan_hoi)}` : " sớm"}. Khi được chấp nhận, bạn sẽ nhận thông báo để thanh toán.
        </p>
        <p className="rounded-2xl bg-slate-50 px-4 py-3 text-slate-700">Bé {be?.ho_ten} · {ngay && weekdayName(isoWeekday(ngay))} {ngay && formatDate(ngay)} · {tu} – {den}{lapLai ? ` · hằng tuần` : ""}</p>
        <div className="flex flex-col gap-3 sm:flex-row">
          <LinkButton href="/parent/bookings" size="lg">Xem đơn của tôi</LinkButton>
          <LinkButton href="/parent/search" variant="secondary" size="lg">Tìm người giữ trẻ khác</LinkButton>
        </div>
      </Card>
    );
  }

  const tomTat = ngay && tu && den && (
    <p className="rounded-2xl bg-teal-50 px-4 py-3 font-semibold text-teal-900">
      ⏱ {weekdayName(isoWeekday(ngay))} {formatDate(ngay).slice(0, 5)} • {tu} – {den} • {soGio.toLocaleString("vi-VN")} giờ
      {lapLai && q ? ` • ${q.buoi.length} buổi` : ""}
      {q ? ` • Tạm tính ${formatMoney(lapLai ? q.tong_chuoi : q.tong_tien)}` : ""}
    </p>
  );

  return (
    <div className="flex flex-col gap-6">
      <div className="flex items-center gap-4">
        <Avatar name={c.ho_ten} src={c.anh_dai_dien_url} size={56} verified={c.trang_thai_kyc === "VERIFIED"} />
        <div>
          <p className="text-sm text-slate-600">Đặt lịch với</p>
          <h1 className="text-2xl sm:text-3xl">{c.ho_ten}</h1>
        </div>
      </div>
      <Stepper steps={BUOC} current={buoc} />
      {loiGui && <Banner tone="error" onClose={() => setLoiGui(null)}>{loiGui}</Banner>}

      {/* ------------------------------------------------------------ Bước 1 */}
      {buoc === 1 && (
        <>
          <Card className="flex flex-col gap-3">
            <h2 className="text-xl">1. Chọn bé cần chăm sóc</h2>
            {dsTre.length === 0 ? (
              <EmptyState title="Chưa có hồ sơ trẻ. Thêm hồ sơ trẻ trước khi đặt lịch." action={<LinkButton href="/parent/children">Thêm hồ sơ bé</LinkButton>} />
            ) : (
              <div className="grid gap-3 sm:grid-cols-2">
                {dsTre.map((t) => (
                  <TheChon key={t.id} chon={treId === t.id} onChon={() => setTreId(t.id)}>
                    <span className="text-lg font-bold text-slate-900">{t.ho_ten}</span>
                    <span className="text-slate-600">{t.tuoi_hien_thi ?? "Chưa rõ tuổi"}</span>
                    {t.di_ung && <span className="text-sm font-semibold text-rose-700">Dị ứng: {t.di_ung}</span>}
                  </TheChon>
                ))}
              </div>
            )}
          </Card>

          <Card className="flex flex-col gap-3">
            <h2 className="text-xl">2. Chọn gói dịch vụ</h2>
            {d.pricing_packages.length === 0 ? (
              <p className="rounded-2xl bg-amber-50 p-4 text-amber-900">Người giữ trẻ chưa có gói dịch vụ đang hoạt động nên chưa thể đặt lịch.</p>
            ) : (
              <div className="grid gap-3 sm:grid-cols-2">
                {d.pricing_packages.map((g) => (
                  <TheChon key={g.id} chon={goiId === g.id} onChon={() => setGoiId(g.id)}>
                    <span className="font-bold text-slate-900">{g.ten_goi_dich_vu}</span>
                    <Money value={g.don_gia} hauTo={DON_VI_TINH[g.don_vi_tinh].hauTo} />
                  </TheChon>
                ))}
              </div>
            )}
          </Card>

          <Card className="flex flex-col gap-3">
            <h2 className="text-xl">3. Chọn ngày</h2>
            <p className="text-slate-600">Thời gian làm việc: <span className="font-medium text-slate-800">{d.work_schedule.tom_tat}</span></p>
            {freeError ? <ErrorState message={freeError} retry={<Button onClick={reloadFree}>Thử lại</Button>} />
              : !freeDays ? <LoadingState text="Đang tải lịch trống..." />
              : <LichThang ngayTrong={ngayTrong} chon={ngay} thang={thangXem} setThang={setThangXem} onChon={(n) => { setNgay(n); setTu(null); setDen(null); }} />}
          </Card>

          {ngay && ngayChon && (
            <Card className="flex flex-col gap-3">
              <h2 className="text-xl">4. Chọn giờ — {weekdayName(ngayChon.thu)} {formatDate(ngay)}</h2>
              <div className="flex flex-wrap gap-2">
                {ngayChon.con_trong.map((k) => {
                  const dang = khoang?.start === k.start;
                  return (
                    <button key={k.start} type="button" aria-pressed={dang}
                      onClick={() => { setTu(k.start); setDen(gio(Math.min(phut(k.end), phut(k.start) + 180))); }}
                      className={cn("h-12 rounded-xl px-4 font-semibold", dang ? "bg-teal-600 text-white" : "bg-green-50 text-green-800 ring-1 ring-green-200 hover:bg-green-100")}>
                      {k.start} – {k.end}
                    </button>
                  );
                })}
              </div>
              {khoang && (
                <div className="grid grid-cols-2 gap-3 sm:max-w-md">
                  <label className="flex flex-col gap-1.5 font-semibold text-slate-800">Giờ bắt đầu
                    <select value={tu ?? ""} onChange={(e) => { const v = e.target.value; setTu(v); if (den && phut(den) - phut(v) < 60) setDen(gio(Math.min(phut(khoang.end), phut(v) + 60))); }} className="h-12 rounded-xl border-2 border-slate-200 px-3 font-normal">
                      {gioBatDau.map((p) => <option key={p} value={gio(p)}>{gio(p)}</option>)}
                    </select>
                  </label>
                  <label className="flex flex-col gap-1.5 font-semibold text-slate-800">Giờ kết thúc
                    <select value={den ?? ""} onChange={(e) => setDen(e.target.value)} className="h-12 rounded-xl border-2 border-slate-200 px-3 font-normal">
                      {gioKetThuc.map((p) => <option key={p} value={gio(p)}>{gio(p)}</option>)}
                    </select>
                  </label>
                </div>
              )}
            </Card>
          )}

          <Card className="flex flex-col gap-3">
            <h2 className="text-xl">5. Lặp lại</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              <TheChon chon={!lapLai} onChon={() => setLapLai(false)}><span className="font-bold text-slate-900">Chỉ một lần</span></TheChon>
              <TheChon chon={lapLai} onChon={() => setLapLai(true)}>
                <span className="flex items-center gap-2 font-bold text-slate-900"><Repeat aria-hidden className="size-5" />Hàng tuần, cùng thứ và giờ</span>
              </TheChon>
            </div>
            {lapLai && (
              <div className="flex flex-col gap-3">
                <label className="flex items-center gap-3 font-semibold text-slate-800">
                  Số tuần
                  <input type="number" min={2} max={12} value={soTuan} onChange={(e) => setSoTuan(Math.min(12, Math.max(2, Number(e.target.value) || 2)))} className="h-12 w-24 rounded-xl border-2 border-slate-200 px-3" />
                  <span className="font-normal text-slate-500">(2–12 tuần)</span>
                </label>
                {q && (
                  <>
                    <p className="font-semibold text-slate-900">{q.buoi.length}/{q.buoi.length + q.skipped.length} buổi có thể đặt</p>
                    <ul className="flex flex-wrap gap-2">
                      {[...q.buoi.map((b) => ({ ngay: b.ngay, lyDo: null as string | null })), ...q.skipped.map((s) => ({ ngay: s.ngay, lyDo: s.ly_do }))]
                        .sort((a, b) => a.ngay.localeCompare(b.ngay))
                        .map((b) => (
                          <li key={b.ngay} title={b.lyDo ?? undefined} className={cn("rounded-xl px-3 py-1.5 text-sm font-semibold", b.lyDo ? "bg-slate-100 text-slate-500 line-through" : "bg-indigo-50 text-indigo-800")}>
                            {THU[isoWeekday(b.ngay)].ngan} {formatDate(b.ngay).slice(0, 5)}{b.lyDo && <span className="ml-1 no-underline">({b.lyDo})</span>}
                          </li>
                        ))}
                    </ul>
                  </>
                )}
              </div>
            )}
          </Card>

          <Card className="flex flex-col gap-2">
            <Textarea label="6. Địa chỉ chăm sóc" required rows={2} maxLength={255} value={diaChi} onChange={(e) => setDiaChi(e.target.value)} />
            {diaChiHoSo && diaChi !== diaChiHoSo && <button type="button" onClick={() => setDiaChi(diaChiHoSo)} className="w-fit text-sm font-semibold text-teal-700 underline">Dùng địa chỉ trong hồ sơ</button>}
          </Card>

          {tomTat}
          {bg?.loi && <Banner tone="warning">{bg.loi}</Banner>}
        </>
      )}

      {/* ------------------------------------------------------------ Bước 2 */}
      {buoc === 2 && (
        <Card className="flex flex-col gap-5">
          {d.skills.length > 0 && (
            <fieldset>
              <legend className="mb-2 font-semibold text-slate-800">Hoạt động mong muốn trong ca làm</legend>
              <div className="flex flex-wrap gap-2">
                {d.skills.map((s) => {
                  const co = kyNang.includes(s.ten);
                  return (
                    <button key={s.id} type="button" aria-pressed={co} onClick={() => setKyNang((k) => (co ? k.filter((x) => x !== s.ten) : [...k, s.ten]))}
                      className={cn("h-11 rounded-full px-4 font-semibold", co ? "bg-teal-600 text-white" : "bg-white text-slate-700 ring-1 ring-slate-200 hover:ring-teal-400")}>
                      {co ? "✓ " : "+ "}{s.ten}
                    </button>
                  );
                })}
              </div>
            </fieldset>
          )}
          <Textarea label="Ghi chú cho người giữ trẻ (thực đơn, thuốc men, thói quen)" rows={5} maxLength={4000} value={ghiChu} onChange={(e) => setGhiChu(e.target.value)} />
          <p className="rounded-2xl bg-amber-50 p-4 text-amber-900">
            Thông tin dị ứng và lưu ý sức khỏe trong hồ sơ của bé {be?.ho_ten} sẽ được chia sẻ cho người giữ trẻ khi họ nhận ca.
          </p>
        </Card>
      )}

      {/* ------------------------------------------------------------ Bước 3 */}
      {buoc === 3 && (
        !q ? <LoadingState text="Đang tính chi phí..." /> : (
          <>
            <Card className="flex flex-col gap-4">
              <h2 className="text-2xl">Xác nhận thông tin & chi phí</h2>
              <dl className="grid gap-2 sm:grid-cols-[12rem_1fr]">
                <Dt>Bé</Dt><dd>{be?.ho_ten}</dd>
                <Dt>Ngày giờ</Dt><dd>{ngay && `${weekdayName(isoWeekday(ngay))} ${formatDate(ngay)}`} · {q.gio_bat_dau} – {q.gio_ket_thuc}{lapLai ? " · hằng tuần" : ""}</dd>
                <Dt>Địa chỉ</Dt><dd>{q.dia_chi_cham_soc ?? diaChi}</dd>
                <Dt>Gói dịch vụ</Dt><dd>{q.goi.ten_goi_dich_vu}</dd>
                <Dt>Đơn giá</Dt><dd><Money value={q.don_gia} hauTo={DON_VI_TINH[q.don_vi_tinh].hauTo} /></dd>
                <Dt>Số lượng tính tiền</Dt><dd>{q.buoi[0]?.so_luong_tinh_tien} {DON_VI_TINH[q.don_vi_tinh].hauTo.slice(1)}{lapLai ? " / buổi" : ""}</dd>
              </dl>
              {!lapLai ? (
                <p className="rounded-2xl bg-slate-50 p-4 text-lg">{q.buoi[0]?.so_luong_tinh_tien} × {formatMoney(q.don_gia)} = <Money value={q.tong_tien} className="text-2xl" /></p>
              ) : (
                <>
                  <table className="w-full text-left">
                    <thead className="text-sm text-slate-500"><tr><th className="py-2">Buổi</th><th>Ngày</th><th>Đợt</th><th className="text-right">Thành tiền</th></tr></thead>
                    <tbody className="divide-y divide-slate-100">
                      {q.buoi.map((b, i) => (
                        <tr key={b.ngay}><td className="py-2">{i + 1}</td><td>{THU[isoWeekday(b.ngay)].ngan} {formatDate(b.ngay)}</td><td>Đợt {b.dot_thanh_toan}</td><td className="text-right tabular-nums">{formatMoney(b.tong_tien)}</td></tr>
                      ))}
                    </tbody>
                    <tfoot><tr className="border-t-2 border-slate-200"><td colSpan={3} className="py-3 font-bold">Tổng cả chuỗi</td><td className="text-right"><Money value={q.tong_chuoi} className="text-xl" /></td></tr></tfoot>
                  </table>
                  <div>
                    <p className="mb-2 font-semibold text-slate-900">Thanh toán theo đợt 4 buổi</p>
                    <ul className="flex flex-col gap-2">
                      {q.dot_thanh_toan?.map((dt) => (
                        <li key={dt.dot} className="flex flex-wrap justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                          <span className="font-semibold">Đợt {dt.dot}</span>
                          <span className="text-slate-600">{/^\d{4}-/.test(dt.han) ? `Hạn ${formatDateTime(dt.han)}` : dt.han}</span>
                          <Money value={dt.so_tien} />
                        </li>
                      ))}
                    </ul>
                  </div>
                </>
              )}
            </Card>

            {!lapLai && (
              <Card className="flex flex-col gap-3">
                <h2 className="text-xl">Cách thanh toán</h2>
                <div className="grid gap-3 sm:grid-cols-2">
                  <TheChon chon={cachTra === "COC"} onChon={() => setCachTra("COC")}>
                    <span className="font-bold text-slate-900">Đặt cọc 30% — {formatMoney(q.tien_coc)}</span>
                    <span className="text-sm text-slate-600">Phần còn lại {formatMoney(q.con_lai ?? (q.tong_tien ?? 0) - (q.tien_coc ?? 0))} trả trước giờ bắt đầu 2 giờ</span>
                  </TheChon>
                  <TheChon chon={cachTra === "TOAN_BO"} onChon={() => setCachTra("TOAN_BO")}>
                    <span className="font-bold text-slate-900">Thanh toán toàn bộ — {formatMoney(q.tong_tien)}</span>
                    <span className="text-sm text-slate-600">Trả một lần, không cần nhớ trả thêm</span>
                  </TheChon>
                </div>
                {q.so_du_vi > 0 && <p className="text-sm text-slate-600">Số dư ví CareNest {formatMoney(q.so_du_vi)} sẽ được dùng trước khi thanh toán.</p>}
              </Card>
            )}

            <div className="flex gap-3 rounded-3xl border border-teal-200 bg-teal-50 p-5 text-teal-900">
              <ShieldCheck aria-hidden className="size-8 shrink-0 text-teal-600" />
              <p>Bạn chỉ thanh toán sau khi người giữ trẻ chấp nhận. Tiền được CareNest giữ an toàn và chỉ chuyển cho người giữ trẻ sau khi ca hoàn thành và bạn xác nhận (hoặc sau 24 giờ nếu không có khiếu nại).</p>
            </div>

            <Card className="flex flex-col gap-3">
              <div className="flex items-center justify-between gap-3">
                <h2 className="text-xl">Chính sách hủy lịch</h2>
                <Link href="/chinh-sach-huy" target="_blank" className="font-semibold text-teal-700 hover:underline">Xem chi tiết</Link>
              </div>
              <CancelPolicyTable />
              <label className="flex cursor-pointer items-start gap-3 font-semibold text-slate-900">
                <input type="checkbox" className="mt-1 size-5 accent-teal-600" checked={daDoc} onChange={(e) => setDaDoc(e.target.checked)} />
                Tôi đã đọc chính sách hủy lịch
              </label>
            </Card>
          </>
        )
      )}

      {canhBao && (
        <Banner tone="warning">
          <p>Vui lòng hoàn tất:</p>
          <ul className="mt-1 list-disc pl-5 font-normal">{canhBao.map((l) => <li key={l}>{l}</li>)}</ul>
        </Banner>
      )}

      <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
        {buoc === 1 ? (
          <LinkButton href={`/parent/caregiver/${c.id}`} variant="secondary">Hủy bỏ</LinkButton>
        ) : (
          <Button variant="secondary" onClick={() => setBuoc((b) => b - 1)} disabled={dangGui}>← Quay lại</Button>
        )}
        {buoc < 3 ? (
          <Button size="lg" onClick={tiep} icon={buoc === 1 ? <CalendarDays className="size-5" /> : undefined}>Tiếp tục</Button>
        ) : (
          <Button size="lg" variant="accent" disabled={!daDoc || !q} loading={dangGui} loadingText="Đang gửi yêu cầu..." onClick={gui}>Gửi yêu cầu đặt lịch</Button>
        )}
      </div>
    </div>
  );
}

function range(tu: number, den: number): number[] {
  const out: number[] = [];
  for (let p = Math.ceil(tu / 30) * 30; p <= den; p += 30) out.push(p);
  return out;
}

function Dt({ children }: { children: React.ReactNode }) {
  return <dt className="font-semibold text-slate-500">{children}</dt>;
}

function TheChon({ chon, onChon, children }: { chon: boolean; onChon: () => void; children: React.ReactNode }) {
  return (
    <button type="button" role="radio" aria-checked={chon} onClick={onChon}
      className={cn("flex flex-col items-start gap-1 rounded-2xl border-2 p-4 text-left transition-all", chon ? "border-teal-600 bg-teal-50 shadow-sm" : "border-slate-200 bg-white hover:border-teal-300")}>
      {children}
    </button>
  );
}

/** Lịch tháng: ngày còn trống xanh nhạt bấm được; nghỉ / kín / không làm việc xám; ngoài cửa sổ nhận đặt ẩn. */
function LichThang({ ngayTrong, chon, thang, setThang, onChon }: { ngayTrong: Map<string, FreeDay>; chon: string | null; thang: number; setThang: (n: number) => void; onChon: (n: string) => void }) {
  const ngays = [...ngayTrong.keys()].sort();
  if (ngays.length === 0) return <p className="rounded-2xl bg-slate-50 p-4 text-slate-600">Người giữ trẻ chưa nhận đặt lịch trong 4 tuần tới.</p>;
  const cacThang = [...new Set(ngays.map((n) => n.slice(0, 7)))];
  const thangHien = cacThang[Math.min(thang, cacThang.length - 1)];
  const dau = `${thangHien}-01`;
  const [y, m] = thangHien.split("-").map(Number);
  const soNgay = new Date(Date.UTC(y, m, 0)).getUTCDate();
  const lech = isoWeekday(dau) - 1;

  return (
    <div>
      <div className="mb-3 flex items-center justify-between">
        <Button variant="ghost" size="sm" disabled={thang === 0} onClick={() => setThang(thang - 1)}>← Tháng trước</Button>
        <p className="text-lg font-bold text-slate-900">Tháng {m}/{y}</p>
        <Button variant="ghost" size="sm" disabled={thang >= cacThang.length - 1} onClick={() => setThang(thang + 1)}>Tháng sau →</Button>
      </div>
      <div className="grid grid-cols-7 gap-1 text-center" role="grid" aria-label={`Tháng ${m}/${y}`}>
        {[1, 2, 3, 4, 5, 6, 7].map((t) => <div key={t} className="py-1 text-sm font-semibold text-slate-500">{THU[t].ngan}</div>)}
        {Array.from({ length: lech }, (_, i) => <div key={`l${i}`} />)}
        {Array.from({ length: soNgay }, (_, i) => {
          const n = `${thangHien}-${String(i + 1).padStart(2, "0")}`;
          const f = ngayTrong.get(n);
          if (!f) return <div key={n} aria-hidden className="aspect-square" />;
          const coTrong = !f.nghi && f.con_trong.length > 0;
          const dang = chon === n;
          return (
            <button key={n} type="button" disabled={!coTrong} onClick={() => onChon(n)} aria-pressed={dang}
              aria-label={`${weekdayName(f.thu)} ${formatDate(n)}${coTrong ? ", còn trống" : f.nghi ? ", nghỉ" : ", kín lịch"}`}
              className={cn("flex aspect-square min-h-11 flex-col items-center justify-center rounded-xl text-lg font-semibold",
                dang ? "bg-teal-600 text-white" : coTrong ? "bg-green-50 text-green-900 ring-1 ring-green-200 hover:bg-green-100" : "cursor-not-allowed bg-slate-100 text-slate-400")}>
              {i + 1}
            </button>
          );
        })}
      </div>
      <p className="mt-2 flex flex-wrap gap-4 text-sm text-slate-600">
        <span className="inline-flex items-center gap-1.5"><span className="size-4 rounded bg-green-100 ring-1 ring-green-200" />Còn trống</span>
        <span className="inline-flex items-center gap-1.5"><span className="size-4 rounded bg-slate-100" />Nghỉ / kín lịch</span>
      </p>
    </div>
  );
}
