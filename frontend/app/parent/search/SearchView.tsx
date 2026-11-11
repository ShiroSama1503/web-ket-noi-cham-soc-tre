"use client";

import { RotateCcw, Search, SlidersHorizontal } from "lucide-react";
import Link from "next/link";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useMemo, useState } from "react";
import { CaregiverCard } from "@/components/caregiver/CaregiverCard";
import { Button, buttonClass } from "@/components/ui/Button";
import { Select } from "@/components/ui/Field";
import { Pagination } from "@/components/ui/Pagination";
import { EmptyState, ErrorState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import { LOAI_DICH_VU } from "@/lib/labels";
import { coNeed, docNeed, ghiNeed, needQuery, type Need } from "@/lib/need";
import type { Buoi, CaregiverCard as Card, Listed, LoaiDichVu, Paginated, Province, SkillCategory, Ward } from "@/lib/types";

const GIA_MIN = 80_000;
const GIA_MAX = 300_000;
const BUOC_GIA = 10_000;
const SAP_XEP: { value: string; nhan: string }[] = [
  { value: "", nhan: "Phù hợp nhất" },
  { value: "schedule_fit", nhan: "Phù hợp lịch nhất" },
  { value: "price_asc", nhan: "Giá thấp → cao" },
  { value: "price_desc", nhan: "Giá cao → thấp" },
  { value: "experience", nhan: "Nhiều kinh nghiệm" },
];
const BUOI_THE: { value: Buoi; nhan: string; icon: string }[] = [
  { value: "SANG", nhan: "Sáng", icon: "☀" },
  { value: "CHIEU", nhan: "Chiều", icon: "🌤" },
  { value: "TOI", nhan: "Tối", icon: "🌙" },
];
const THU_CHIP = [1, 2, 3, 4, 5, 6, 7];
const KHOA_LOC = ["search", "skill_id", "province_id", "ward_id", "price_min", "price_max", "service_type", "min_rating", "sort"];

/** Các mốc giờ bước 30 phút cho "Chọn giờ cụ thể". */
const MOC_GIO = Array.from({ length: 37 }, (_, i) => {
  const p = 360 + i * 30;
  return `${String(Math.floor(p / 60)).padStart(2, "0")}:${String(p % 60).padStart(2, "0")}`;
});

type KetQua = { key: string; data?: Paginated<Card>; loi?: string };

export function SearchView() {
  const router = useRouter();
  const pathname = usePathname();
  const params = useSearchParams();
  const qs = params.toString();
  const need = useMemo(() => docNeed(new URLSearchParams(qs)), [qs]);

  const [tuKhoa, setTuKhoa] = useState(params.get("search") ?? "");
  const [ketQua, setKetQua] = useState<KetQua | null>(null);
  const [kyNang, setKyNang] = useState<SkillCategory[]>([]);
  const [tinh, setTinh] = useState<Province[]>([]);
  const [phuong, setPhuong] = useState<{ tinh: string; ds: Ward[] }>({ tinh: "", ds: [] });
  const [chon, setChon] = useState<number[]>([]);
  const [gioCuThe, setGioCuThe] = useState(need.from !== null);
  const [moLoc, setMoLoc] = useState(false);
  const [thuLai, setThuLai] = useState(0);

  const provinceId = params.get("province_id") ?? "";

  /** Cập nhật URL (nguồn sự thật của bộ lọc); đổi bộ lọc → về trang 1. */
  const capNhat = (sua: (q: URLSearchParams) => void, giuTrang = false) => {
    const q = new URLSearchParams(qs);
    sua(q);
    if (!giuTrang) q.delete("page");
    const s = q.toString();
    router.replace(s ? `${pathname}?${s}` : pathname, { scroll: false });
  };
  const datGiaTri = (k: string, v: string | null) => capNhat((q) => (v ? q.set(k, v) : q.delete(k)));
  const datNeed = (n: Need) =>
    capNhat((q) => {
      ghiNeed(q, n);
      // Có chọn lịch mà chưa chọn sắp xếp → tự chuyển "Phù hợp lịch nhất".
      if (coNeed(n) && !q.get("sort")) q.set("sort", "schedule_fit");
      if (!coNeed(n) && q.get("sort") === "schedule_fit") q.delete("sort");
    });

  // Danh mục & tỉnh: tải 1 lần.
  useEffect(() => {
    apiFetch<Listed<SkillCategory>>("skills/categories").then((r) => setKyNang(r.data)).catch(() => undefined);
    apiFetch<Listed<Province>>("locations/provinces").then((r) => setTinh(r.data)).catch(() => undefined);
  }, []);

  useEffect(() => {
    if (!provinceId) return;
    apiFetch<Listed<Ward>>("locations/wards", { query: { province_id: provinceId } })
      .then((r) => setPhuong({ tinh: provinceId, ds: r.data }))
      .catch(() => undefined);
  }, [provinceId]);

  // Ô từ khóa: debounce 400ms rồi ghi lên URL.
  useEffect(() => {
    const hienTai = new URLSearchParams(qs).get("search") ?? "";
    if (tuKhoa.trim() === hienTai) return;
    const t = setTimeout(() => {
      const q = new URLSearchParams(qs);
      if (tuKhoa.trim()) q.set("search", tuKhoa.trim());
      else q.delete("search");
      q.delete("page");
      router.replace(`${pathname}?${q.toString()}`, { scroll: false });
    }, 400);
    return () => clearTimeout(t);
  }, [tuKhoa, qs, pathname, router]);

  // Tải kết quả mỗi khi URL đổi.
  const khoa = `${qs}#${thuLai}`;
  useEffect(() => {
    const ac = new AbortController();
    const q = Object.fromEntries(new URLSearchParams(qs));
    apiFetch<Paginated<Card>>("caregivers", { query: { per_page: 12, ...q }, signal: ac.signal })
      .then((data) => setKetQua({ key: khoa, data }))
      .catch((e) => {
        if (!ac.signal.aborted) setKetQua({ key: khoa, loi: e instanceof ApiError ? e.message : "Không tải được danh sách." });
      });
    return () => ac.abort();
  }, [qs, khoa]);

  const dangTai = ketQua?.key !== khoa;
  const giaMin = Number(params.get("price_min") ?? GIA_MIN);
  const giaMax = Number(params.get("price_max") ?? GIA_MAX);
  const skillId = params.get("skill_id") ?? "";
  const coLoc = KHOA_LOC.some((k) => params.has(k)) || coNeed(need);

  const datLai = () => {
    setTuKhoa("");
    setGioCuThe(false);
    router.replace(pathname, { scroll: false });
  };

  const linkHoSo = (id: number) => {
    const n = needQuery(need);
    return `/parent/caregiver/${id}${n ? `?${n}` : ""}`;
  };
  const linkSoSanh = () => {
    const n = needQuery(need);
    return `/parent/compare?ids=${chon.join(",")}${n ? `&${n}` : ""}`;
  };

  const doiThu = (thu: number) => {
    const days = need.days.includes(thu) ? need.days.filter((d) => d !== thu) : [...need.days, thu].sort();
    datNeed({ ...need, days });
  };

  const boLoc = (
    <div className="flex flex-col gap-5">
      {/* Từ khóa */}
      <div>
        <label htmlFor="tu-khoa" className="mb-1.5 block font-semibold text-slate-800">Từ khóa</label>
        <div className="relative">
          <Search aria-hidden className="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
          <input
            id="tu-khoa"
            type="search"
            value={tuKhoa}
            onChange={(e) => setTuKhoa(e.target.value)}
            placeholder="Tên, giới thiệu, kỹ năng…"
            maxLength={100}
            className="h-12 w-full rounded-xl border-2 border-slate-200 bg-white pl-12 pr-4 focus:border-teal-600 focus:outline-none"
          />
        </div>
      </div>

      {/* Tôi cần người vào… */}
      <fieldset className="flex flex-col gap-4 rounded-2xl bg-teal-50 p-4 ring-1 ring-teal-200">
        <legend className="sr-only">Tôi cần người vào…</legend>
        <p className="text-lg font-bold text-teal-900" aria-hidden>Tôi cần người vào…</p>
        <div className="flex flex-wrap gap-2">
          {THU_CHIP.map((t) => (
            <button
              key={t}
              type="button"
              aria-pressed={need.days.includes(t)}
              onClick={() => doiThu(t)}
              className={cn("h-12 min-w-12 rounded-xl px-3 font-bold transition-colors", need.days.includes(t) ? "bg-teal-600 text-white" : "bg-white text-slate-700 ring-1 ring-slate-200 hover:ring-teal-400")}
            >
              {t === 7 ? "CN" : `T${t + 1}`}
            </button>
          ))}
        </div>
        <div className="flex flex-wrap gap-2">
          <Button variant="secondary" size="sm" onClick={() => datNeed({ ...need, days: [1, 2, 3, 4, 5] })}>Ngày thường</Button>
          <Button variant="secondary" size="sm" onClick={() => datNeed({ ...need, days: [6, 7] })}>Cuối tuần</Button>
        </div>

        {!gioCuThe ? (
          <div className="grid grid-cols-3 gap-2">
            {BUOI_THE.map((b) => (
              <button
                key={b.value}
                type="button"
                aria-pressed={need.part === b.value}
                onClick={() => datNeed({ ...need, part: need.part === b.value ? null : b.value, from: null, to: null })}
                className={cn("flex min-h-16 flex-col items-center justify-center rounded-2xl font-semibold transition-colors", need.part === b.value ? "bg-teal-600 text-white" : "bg-white text-slate-700 ring-1 ring-slate-200 hover:ring-teal-400")}
              >
                <span aria-hidden className="text-xl">{b.icon}</span>
                {b.nhan}
              </button>
            ))}
          </div>
        ) : (
          <div className="grid grid-cols-2 gap-3">
            <Select label="Từ" value={need.from ?? ""} onChange={(e) => datNeed({ ...need, part: null, from: e.target.value || null, to: need.to && e.target.value && need.to > e.target.value ? need.to : null })}>
              <option value="">--:--</option>
              {MOC_GIO.slice(0, -1).map((g) => <option key={g} value={g}>{g}</option>)}
            </Select>
            <Select label="Đến" value={need.to ?? ""} disabled={!need.from} onChange={(e) => datNeed({ ...need, part: null, to: e.target.value || null })}>
              <option value="">--:--</option>
              {MOC_GIO.filter((g) => need.from && g > need.from).map((g) => <option key={g} value={g}>{g}</option>)}
            </Select>
          </div>
        )}
        <button
          type="button"
          className="w-fit text-sm font-semibold text-teal-800 underline"
          onClick={() => {
            setGioCuThe(!gioCuThe);
            datNeed({ ...need, part: null, from: null, to: null });
          }}
        >
          {gioCuThe ? "Chọn theo buổi" : "Chọn giờ cụ thể"}
        </button>

        <label className="flex cursor-pointer items-start gap-3">
          <input type="checkbox" className="mt-1 size-5 accent-teal-600" checked={need.freeOnly} disabled={!coNeed(need)} onChange={(e) => datNeed({ ...need, freeOnly: e.target.checked })} />
          <span className="text-slate-800">Chỉ hiện người còn trống trong 2 tuần tới</span>
        </label>
      </fieldset>

      {/* Khu vực */}
      <Select label="Tỉnh/Thành" value={provinceId} onChange={(e) => capNhat((q) => { if (e.target.value) q.set("province_id", e.target.value); else q.delete("province_id"); q.delete("ward_id"); })}>
        <option value="">Tất cả</option>
        {tinh.map((t) => <option key={t.id} value={t.id}>{t.ten}</option>)}
      </Select>
      <Select label="Phường/Xã" value={params.get("ward_id") ?? ""} disabled={!provinceId} onChange={(e) => datGiaTri("ward_id", e.target.value || null)}>
        <option value="">{provinceId ? "Tất cả" : "Chọn tỉnh/thành trước"}</option>
        {phuong.tinh === provinceId && phuong.ds.map((w) => <option key={w.id} value={w.id}>{w.ten}</option>)}
      </Select>

      {/* Khoảng giá */}
      <fieldset>
        <legend className="font-semibold text-slate-800">Khoảng giá</legend>
        <p className="mt-1 text-lg font-bold text-orange-600">{formatMoney(giaMin)} - {formatMoney(giaMax)} / giờ</p>
        <div className="mt-2 flex flex-col gap-2">
          <label className="flex items-center gap-3 text-sm text-slate-600">
            <span className="w-8">Từ</span>
            <input type="range" min={GIA_MIN} max={GIA_MAX} step={BUOC_GIA} value={giaMin} aria-label="Giá tối thiểu" className="flex-1 accent-teal-600"
              onChange={(e) => { const v = Math.min(Number(e.target.value), giaMax); datGiaTri("price_min", v > GIA_MIN ? String(v) : null); }} />
          </label>
          <label className="flex items-center gap-3 text-sm text-slate-600">
            <span className="w-8">Đến</span>
            <input type="range" min={GIA_MIN} max={GIA_MAX} step={BUOC_GIA} value={giaMax} aria-label="Giá tối đa" className="flex-1 accent-teal-600"
              onChange={(e) => { const v = Math.max(Number(e.target.value), giaMin); datGiaTri("price_max", v < GIA_MAX ? String(v) : null); }} />
          </label>
        </div>
      </fieldset>

      <Select label="Loại dịch vụ" value={params.get("service_type") ?? ""} onChange={(e) => datGiaTri("service_type", e.target.value || null)}>
        <option value="">Tất cả</option>
        {(Object.keys(LOAI_DICH_VU) as LoaiDichVu[]).map((k) => <option key={k} value={k}>{LOAI_DICH_VU[k]}</option>)}
      </Select>
      <Select label="Điểm đánh giá tối thiểu" value={params.get("min_rating") ?? ""} onChange={(e) => datGiaTri("min_rating", e.target.value || null)}>
        <option value="">Không giới hạn</option>
        {["4.5", "4", "3"].map((d) => <option key={d} value={d}>Từ {d.replace(".", ",")} ★</option>)}
      </Select>

      {coLoc && <Button variant="ghost" icon={<RotateCcw className="size-5" />} onClick={datLai}>Đặt lại bộ lọc</Button>}
    </div>
  );

  return (
    <div className="flex flex-col gap-6">
      {/* Chip kỹ năng */}
      <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        {[{ id: 0, ten: "Tất cả" } as Pick<SkillCategory, "id" | "ten">, ...kyNang].map((k) => {
          const dang = k.id === 0 ? !skillId : skillId === String(k.id);
          return (
            <button
              key={k.id}
              type="button"
              aria-pressed={dang}
              onClick={() => datGiaTri("skill_id", k.id === 0 ? null : String(k.id))}
              className={cn("h-11 shrink-0 rounded-full px-4 font-semibold transition-colors", dang ? "bg-teal-600 text-white shadow-sm" : "bg-white text-slate-700 ring-1 ring-slate-200 hover:ring-teal-400")}
            >
              {k.ten}
            </button>
          );
        })}
      </div>

      <div className="grid gap-6 lg:grid-cols-[320px_1fr]">
        {/* Bộ lọc: desktop cột trái; mobile thu gọn */}
        <aside className="lg:sticky lg:top-6 lg:self-start">
          <Button variant="secondary" className="w-full lg:hidden" icon={<SlidersHorizontal className="size-5" />} onClick={() => setMoLoc(!moLoc)} aria-expanded={moLoc}>
            {moLoc ? "Ẩn bộ lọc" : "Hiện bộ lọc"}
          </Button>
          <div className={cn("mt-3 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm lg:mt-0 lg:block", moLoc ? "block" : "hidden")}>{boLoc}</div>
        </aside>

        <section aria-live="polite" className="flex flex-col gap-5">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-lg font-semibold text-slate-900">
              {dangTai ? "Đang tìm…" : ketQua?.data ? `Tìm thấy ${ketQua.data.meta.total} người giữ trẻ phù hợp` : ""}
            </p>
            <label className="flex items-center gap-2">
              <span className="text-sm font-semibold text-slate-700">Sắp xếp</span>
              <select value={params.get("sort") ?? ""} onChange={(e) => datGiaTri("sort", e.target.value || null)} className="h-12 rounded-xl border-2 border-slate-200 bg-white px-3 focus:border-teal-600 focus:outline-none">
                {SAP_XEP.map((s) => <option key={s.value} value={s.value}>{s.nhan}</option>)}
              </select>
            </label>
          </div>

          {dangTai && !ketQua?.data ? (
            <div className="grid gap-5 sm:grid-cols-2 2xl:grid-cols-3">{[0, 1, 2].map((i) => <Skeleton key={i} className="h-96 rounded-3xl" />)}</div>
          ) : ketQua?.loi ? (
            <ErrorState message={ketQua.loi} retry={<Button onClick={() => setThuLai((n) => n + 1)}>Thử lại</Button>} />
          ) : ketQua?.data && ketQua.data.data.length === 0 ? (
            <EmptyState title="Chưa tìm thấy người giữ trẻ phù hợp với bộ lọc hiện tại" description="Thử bỏ bớt điều kiện hoặc mở rộng khu vực, khoảng giá." action={<Button onClick={datLai}>Đặt lại bộ lọc</Button>} />
          ) : ketQua?.data ? (
            <>
              <div className={cn("grid gap-5 sm:grid-cols-2 2xl:grid-cols-3", dangTai && "opacity-60")}>
                {ketQua.data.data.map((c) => (
                  <CaregiverCard
                    key={c.id}
                    c={c}
                    href={linkHoSo(c.id)}
                    chonSoSanh={chon.includes(c.id)}
                    khoaSoSanh={chon.length >= 3}
                    onSoSanh={(v) => setChon((ds) => (v ? [...ds, c.id].slice(0, 3) : ds.filter((x) => x !== c.id)))}
                  />
                ))}
              </div>
              <Pagination
                page={ketQua.data.meta.current_page}
                lastPage={ketQua.data.meta.last_page}
                onChange={(p) => {
                  capNhat((q) => q.set("page", String(p)), true);
                  window.scrollTo({ top: 0, behavior: "smooth" });
                }}
              />
            </>
          ) : null}
        </section>
      </div>

      {chon.length > 0 && (
        <div className="fixed inset-x-0 bottom-20 z-30 px-4 md:bottom-6 md:pl-[104px]">
          <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 rounded-2xl bg-slate-900 px-5 py-3 text-white shadow-xl animate-fade-in-up">
            <p className="font-semibold">Đã chọn {chon.length}/3 người</p>
            <div className="flex gap-2">
              <Button variant="ghost" size="sm" className="text-white hover:bg-white/10" onClick={() => setChon([])}>Bỏ chọn</Button>
              {chon.length >= 2 ? (
                <Link href={linkSoSanh()} className={buttonClass("accent", "sm")}>So sánh lịch</Link>
              ) : (
                <span className="self-center text-sm text-slate-300">Chọn thêm 1 người để so sánh</span>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
