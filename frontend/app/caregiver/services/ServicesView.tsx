"use client";

import { Pencil, Plus, Power } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Badge } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Input, Select, Textarea } from "@/components/ui/Field";
import { Money } from "@/components/ui/Money";
import { EmptyState, ErrorState, Skeleton } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { DON_VI_TINH, LOAI_DICH_VU } from "@/lib/labels";
import type { CaregiverProfileResponse, DonViTinh, LoaiDichVu, ServicePackage } from "@/lib/types";

const TRONG = { ten_goi_dich_vu: "", loai_dich_vu: "CHAM_SOC" as LoaiDichVu, don_vi_tinh: "THEO_GIO" as DonViTinh, don_gia: "", danh_muc_ky_nang_id: "", mo_ta: "" };
const soTien = new Intl.NumberFormat("vi-VN");

export function ServicesView() {
  const ds = useApi<{ data: ServicePackage[] }>("caregiver/services");
  const hoSo = useApi<CaregiverProfileResponse>("caregiver/profile");
  const [dangSua, setDangSua] = useState<ServicePackage | null>(null);
  const [f, setF] = useState(TRONG);
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [dangDoi, setDangDoi] = useState<number | null>(null);
  const kyNang = hoSo.data?.data.skills ?? [];

  const batDauSua = (g: ServicePackage) => {
    setDangSua(g);
    setLoi({}); setLoiChung(null);
    setF({ ten_goi_dich_vu: g.ten_goi_dich_vu, loai_dich_vu: g.loai_dich_vu, don_vi_tinh: g.don_vi_tinh, don_gia: String(g.don_gia), danh_muc_ky_nang_id: g.danh_muc_ky_nang_id ? String(g.danh_muc_ky_nang_id) : "", mo_ta: g.mo_ta ?? "" });
    window.scrollTo({ top: 0, behavior: "smooth" });
  };
  const huy = () => { setDangSua(null); setF(TRONG); setLoi({}); setLoiChung(null); };

  const body = (g: typeof f, dangHoatDong?: boolean) => ({
    ten_goi_dich_vu: g.ten_goi_dich_vu.trim(),
    loai_dich_vu: g.loai_dich_vu,
    don_vi_tinh: g.don_vi_tinh,
    don_gia: Number(g.don_gia),
    danh_muc_ky_nang_id: g.danh_muc_ky_nang_id ? Number(g.danh_muc_ky_nang_id) : null,
    mo_ta: g.mo_ta.trim() || null,
    ...(dangHoatDong !== undefined ? { dang_hoat_dong: dangHoatDong } : {}),
  });

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (!f.ten_goi_dich_vu.trim()) return setLoi({ ten_goi_dich_vu: "Vui lòng nhập tên gói." });
    const gia = Number(f.don_gia);
    if (!Number.isInteger(gia) || gia < 1 || gia > 100_000_000) return setLoi({ don_gia: "Đơn giá phải từ 1 đến 100.000.000 đ." });
    setDangGui(true);
    try {
      const r = dangSua
        ? await apiFetch<{ message: string; data: ServicePackage }>(`caregiver/services/${dangSua.id}`, { method: "PUT", body: body(f, dangSua.dang_hoat_dong) })
        : await apiFetch<{ message: string; data: ServicePackage }>("caregiver/services", { body: body(f) });
      ds.setData((d) => ({ data: dangSua ? d.data.map((x) => (x.id === r.data.id ? r.data : x)) : [r.data, ...d.data] }));
      setThongBao(r.message);
      huy();
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)])));
      else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
    } finally {
      setDangGui(false);
    }
  };

  const doiTrangThai = async (g: ServicePackage) => {
    setDangDoi(g.id);
    try {
      const r = await apiFetch<{ message: string; data: ServicePackage }>(`caregiver/services/${g.id}`, {
        method: "PUT",
        body: body({ ten_goi_dich_vu: g.ten_goi_dich_vu, loai_dich_vu: g.loai_dich_vu, don_vi_tinh: g.don_vi_tinh, don_gia: String(g.don_gia), danh_muc_ky_nang_id: g.danh_muc_ky_nang_id ? String(g.danh_muc_ky_nang_id) : "", mo_ta: g.mo_ta ?? "" }, !g.dang_hoat_dong),
      });
      ds.setData((d) => ({ data: d.data.map((x) => (x.id === r.data.id ? r.data : x)) }));
      setThongBao(r.data.dang_hoat_dong ? `Đã bật lại gói “${g.ten_goi_dich_vu}”.` : `Đã tạm tắt gói “${g.ten_goi_dich_vu}”.`);
    } catch (err) {
      setThongBao(null);
      setLoiChung(err instanceof ApiError ? err.message : "Không đổi được trạng thái gói.");
    } finally {
      setDangDoi(null);
    }
  };

  const dat = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  return (
    <div className="flex flex-col gap-6">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      <Card>
        <h2 className="mb-4 text-2xl">{dangSua ? `Sửa gói “${dangSua.ten_goi_dich_vu}”` : "Thêm gói dịch vụ mới"}</h2>
        <form onSubmit={luu} className="flex flex-col gap-5" noValidate>
          {loiChung && <Banner tone="error">{loiChung}</Banner>}
          <Input label="Tên gói" required maxLength={180} placeholder="VD: Trông trẻ theo giờ" value={f.ten_goi_dich_vu} onChange={dat("ten_goi_dich_vu")} error={loi.ten_goi_dich_vu} disabled={dangGui} />
          <div className="grid gap-5 sm:grid-cols-3">
            <Select label="Loại dịch vụ" value={f.loai_dich_vu} onChange={dat("loai_dich_vu")} error={loi.loai_dich_vu} disabled={dangGui}>
              {(Object.keys(LOAI_DICH_VU) as LoaiDichVu[]).map((k) => <option key={k} value={k}>{LOAI_DICH_VU[k]}</option>)}
            </Select>
            <Select label="Đơn vị tính" value={f.don_vi_tinh} onChange={dat("don_vi_tinh")} error={loi.don_vi_tinh} disabled={dangGui}>
              {(Object.keys(DON_VI_TINH) as DonViTinh[]).map((k) => <option key={k} value={k}>{DON_VI_TINH[k].nhan}</option>)}
            </Select>
            <Input
              label="Đơn giá (VND)"
              required
              inputMode="numeric"
              placeholder="120.000"
              value={f.don_gia ? soTien.format(Number(f.don_gia)) : ""}
              onChange={(e) => setF({ ...f, don_gia: e.target.value.replace(/\D/g, "").slice(0, 9) })}
              error={loi.don_gia}
              hint={f.don_gia ? `${soTien.format(Number(f.don_gia))} đ${DON_VI_TINH[f.don_vi_tinh].hauTo}` : undefined}
              disabled={dangGui}
            />
          </div>
          <Select label="Kỹ năng liên quan" value={f.danh_muc_ky_nang_id} onChange={dat("danh_muc_ky_nang_id")} error={loi.danh_muc_ky_nang_id} disabled={dangGui} hint={kyNang.length ? undefined : "Thêm kỹ năng trong trang Hồ sơ để gắn vào gói."}>
            <option value="">Không gắn kỹ năng</option>
            {kyNang.map((k) => <option key={k.id} value={k.danh_muc_ky_nang_id}>{k.ten}</option>)}
          </Select>
          <Textarea label="Mô tả" rows={3} maxLength={2000} value={f.mo_ta} onChange={dat("mo_ta")} error={loi.mo_ta} disabled={dangGui} />
          <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            {dangSua && <Button variant="secondary" onClick={huy} disabled={dangGui}>Hủy</Button>}
            <Button type="submit" icon={dangSua ? undefined : <Plus className="size-5" />} loading={dangGui} loadingText="Đang lưu...">{dangSua ? "Lưu thay đổi" : "Thêm gói"}</Button>
          </div>
        </form>
      </Card>

      <section className="flex flex-col gap-3">
        <h2 className="text-2xl">Các gói của bạn</h2>
        {ds.error ? (
          <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />
        ) : ds.loading ? (
          <Skeleton className="h-32 rounded-3xl" />
        ) : ds.data!.data.length === 0 ? (
          <EmptyState title="Bạn chưa có gói dịch vụ nào" description="Phụ huynh cần thấy giá để đặt lịch. Thêm ít nhất 1 gói ở form phía trên." />
        ) : (
          <ul className="flex flex-col gap-3">
            {ds.data!.data.map((g) => (
              <li key={g.id} className={cn("flex flex-col gap-3 rounded-3xl border bg-white p-5 shadow-sm sm:flex-row sm:items-center", g.dang_hoat_dong ? "border-slate-200" : "border-dashed border-slate-300 opacity-80")}>
                <div className="flex-1">
                  <p className="flex flex-wrap items-center gap-2 text-lg font-bold text-slate-900">
                    {g.ten_goi_dich_vu}
                    <Badge mau={g.dang_hoat_dong ? "emerald" : "slate"}>{g.dang_hoat_dong ? "Đang hoạt động" : "Tạm tắt"}</Badge>
                  </p>
                  <p className="text-sm text-slate-600">{LOAI_DICH_VU[g.loai_dich_vu]}{g.ten_ky_nang ? ` · ${g.ten_ky_nang}` : ""}{g.mo_ta ? ` · ${g.mo_ta}` : ""}</p>
                </div>
                <Money value={g.don_gia} hauTo={` / ${DON_VI_TINH[g.don_vi_tinh].hauTo.slice(1)}`} className="text-xl" />
                <div className="flex gap-2">
                  <Button variant="secondary" icon={<Pencil className="size-5" />} onClick={() => batDauSua(g)}>Sửa</Button>
                  <Button variant={g.dang_hoat_dong ? "dangerSoft" : "primary"} icon={<Power className="size-5" />} loading={dangDoi === g.id} onClick={() => doiTrangThai(g)}>
                    {g.dang_hoat_dong ? "Tạm tắt" : "Bật lại"}
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  );
}
