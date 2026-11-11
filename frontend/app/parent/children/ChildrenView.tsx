"use client";

import { Pencil, Plus, Trash2 } from "lucide-react";
import { useEffect, useState, type FormEvent } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Input, Select, Textarea } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { AllergyAlert, MedicalNote } from "@/components/ui/Notes";
import { EmptyState, ErrorState, Skeleton } from "@/components/ui/States";
import { ApiError, apiFetch } from "@/lib/api";
import { GIOI_TINH, NHOM_MAU } from "@/lib/labels";
import type { Child, GioiTinh, NhomMau } from "@/lib/types";

const EMOJI: Record<string, string> = { NAM: "👦", NU: "👧" };

/** 05 §6.5 */
export function ChildrenView() {
  const [ds, setDs] = useState<Child[] | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const [lan, setLan] = useState(0);
  const [moForm, setMoForm] = useState<{ child: Child | null } | null>(null);
  const [xoa, setXoa] = useState<Child | null>(null);
  const [dangXoa, setDangXoa] = useState(false);
  const [loiXoa, setLoiXoa] = useState<string>();
  const [thongBao, setThongBao] = useState<string | null>(null);

  useEffect(() => {
    apiFetch<{ data: Child[] }>("children")
      .then((r) => { setDs(r.data); setLoi(null); })
      .catch((e) => setLoi(e instanceof ApiError ? e.message : "Không tải được hồ sơ bé."));
  }, [lan]);

  const xacNhanXoa = async () => {
    if (!xoa) return;
    setDangXoa(true);
    setLoiXoa(undefined);
    try {
      const r = await apiFetch<{ message: string }>(`children/${xoa.id}`, { method: "DELETE" });
      setDs((d) => d?.filter((c) => c.id !== xoa.id) ?? null);
      setThongBao(r.message);
      setXoa(null);
    } catch (e) {
      setLoiXoa(e instanceof ApiError ? e.message : "Không xóa được hồ sơ bé.");
    } finally {
      setDangXoa(false);
    }
  };

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-3xl sm:text-4xl">Hồ sơ trẻ nhỏ trong gia đình</h1>
        <Button size="lg" icon={<Plus className="size-5" />} onClick={() => setMoForm({ child: null })}>Thêm hồ sơ bé mới</Button>
      </div>
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      {loi ? (
        <ErrorState message={loi} retry={<Button onClick={() => setLan((n) => n + 1)}>Thử lại</Button>} />
      ) : ds === null ? (
        <div className="grid gap-5 lg:grid-cols-2">{[0, 1].map((i) => <Skeleton key={i} className="h-80 rounded-3xl" />)}</div>
      ) : ds.length === 0 ? (
        <EmptyState
          icon={<span className="text-3xl" aria-hidden>🧸</span>}
          title="Chưa có hồ sơ bé nào. Thêm hồ sơ để bắt đầu đặt lịch."
          description="Ghi lại dị ứng, lưu ý sức khỏe và thói quen của bé để người giữ trẻ chăm sóc chu đáo hơn."
          action={<Button icon={<Plus className="size-5" />} onClick={() => setMoForm({ child: null })}>Thêm hồ sơ bé mới</Button>}
        />
      ) : (
        <div className="grid gap-5 lg:grid-cols-2">
          {ds.map((c) => (
            <Card key={c.id} className="flex flex-col gap-4">
              <div className="flex items-start gap-4">
                <span aria-hidden className="grid size-16 shrink-0 place-items-center rounded-2xl bg-orange-50 text-4xl">{EMOJI[c.gioi_tinh ?? ""] ?? "🧒"}</span>
                <div className="min-w-0 flex-1">
                  <h2 className="text-2xl">{c.ho_ten}</h2>
                  <p className="flex flex-wrap gap-x-4 text-slate-700">
                    <span>Tuổi: {c.tuoi_hien_thi ?? "Chưa rõ"}</span>
                    <span>{c.gioi_tinh ? GIOI_TINH[c.gioi_tinh] : GIOI_TINH.CHUA_RO}</span>
                    <span>Nhóm máu: {c.nhom_mau ? NHOM_MAU[c.nhom_mau] : "Chưa rõ"}</span>
                  </p>
                </div>
              </div>
              <AllergyAlert>{c.di_ung || "Chưa ghi nhận dị ứng."}</AllergyAlert>
              <MedicalNote>{c.luu_y_dac_biet || "Sức khỏe bình thường, không có bệnh nền."}</MedicalNote>
              {c.tinh_cach && <p><span className="font-semibold text-slate-900">Tính cách / Thói quen dỗ bé: </span>{c.tinh_cach}</p>}
              {c.so_thich && <p><span className="font-semibold text-slate-900">Sở thích: </span>{c.so_thich}</p>}
              <div className="mt-auto flex gap-3 border-t border-slate-100 pt-4">
                <Button variant="secondary" icon={<Pencil className="size-5" />} onClick={() => setMoForm({ child: c })}>Chỉnh sửa</Button>
                <Button variant="dangerSoft" icon={<Trash2 className="size-5" />} onClick={() => { setLoiXoa(undefined); setXoa(c); }}>Xóa</Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      {moForm && (
        <ChildForm
          child={moForm.child}
          onClose={() => setMoForm(null)}
          onSaved={(c, msg) => {
            setDs((d) => (moForm.child ? d?.map((x) => (x.id === c.id ? c : x)) ?? [c] : [c, ...(d ?? [])]));
            setMoForm(null);
            setThongBao(msg);
          }}
        />
      )}

      <ConfirmDialog
        open={xoa !== null}
        title={`Xóa hồ sơ của bé ${xoa?.ho_ten ?? ""}?`}
        description="Hồ sơ sẽ không còn hiển thị để chọn khi đặt lịch. Các đơn cũ vẫn giữ thông tin."
        cancelText="Giữ lại hồ sơ"
        confirmText="Đồng ý xóa"
        loading={dangXoa}
        error={loiXoa}
        onCancel={() => setXoa(null)}
        onConfirm={xacNhanXoa}
      />
    </div>
  );
}

function ChildForm({ child, onClose, onSaved }: { child: Child | null; onClose: () => void; onSaved: (c: Child, msg: string) => void }) {
  const [f, setF] = useState({
    ho_ten: child?.ho_ten ?? "",
    gioi_tinh: child?.gioi_tinh ?? "",
    ngay_sinh: child?.ngay_sinh ?? "",
    nhom_mau: child?.nhom_mau ?? "",
    di_ung: child?.di_ung ?? "",
    luu_y_dac_biet: child?.luu_y_dac_biet ?? "",
    tinh_cach: child?.tinh_cach ?? "",
    so_thich: child?.so_thich ?? "",
  });
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const dat = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });
  const homNay = new Intl.DateTimeFormat("en-CA", { timeZone: "Asia/Ho_Chi_Minh" }).format(new Date());

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (!f.ho_ten.trim()) return setLoi({ ho_ten: "Vui lòng nhập họ tên của bé." });
    setDangGui(true);
    const body = Object.fromEntries(Object.entries(f).map(([k, v]) => [k, v.trim() === "" ? null : v.trim()]));
    try {
      const r = await apiFetch<{ message: string; data: Child }>(child ? `children/${child.id}` : "children", { method: child ? "PUT" : "POST", body });
      onSaved(r.data, r.message);
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)])));
      else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
      setDangGui(false);
    }
  };

  return (
    <Modal
      open
      title={child ? "Chỉnh sửa hồ sơ bé" : "Thêm hồ sơ bé mới"}
      onClose={onClose}
      busy={dangGui}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={dangGui}>Hủy bỏ</Button>
          <Button type="submit" form="form-be" loading={dangGui} loadingText="Đang lưu...">Lưu thông tin</Button>
        </>
      }
    >
      <form id="form-be" onSubmit={luu} className="flex flex-col gap-5" noValidate>
        {loiChung && <Banner tone="error">{loiChung}</Banner>}
        <Input label="Họ và tên của bé" required maxLength={255} value={f.ho_ten} onChange={dat("ho_ten")} error={loi.ho_ten} hint="Nhập đúng tên thường gọi để người giữ trẻ tiện xưng hô." />
        <div className="grid gap-5 sm:grid-cols-3">
          <Select label="Giới tính" value={f.gioi_tinh} onChange={dat("gioi_tinh")} error={loi.gioi_tinh}>
            <option value="">Chọn</option>
            {(Object.keys(GIOI_TINH) as GioiTinh[]).map((k) => <option key={k} value={k}>{GIOI_TINH[k]}</option>)}
          </Select>
          <Input label="Ngày sinh" type="date" max={homNay} value={f.ngay_sinh} onChange={dat("ngay_sinh")} error={loi.ngay_sinh} />
          <Select label="Nhóm máu" value={f.nhom_mau} onChange={dat("nhom_mau")} error={loi.nhom_mau}>
            <option value="">Chọn</option>
            {(Object.keys(NHOM_MAU) as NhomMau[]).map((k) => <option key={k} value={k}>{NHOM_MAU[k]}</option>)}
          </Select>
        </div>
        <Textarea label="Dị ứng & kiêng khem thực phẩm" rows={2} maxLength={2000} value={f.di_ung} onChange={dat("di_ung")} error={loi.di_ung} hint="Cách nhau bằng dấu phẩy, VD: Đậu phộng, Hải sản" />
        <Textarea label="Lưu ý bệnh nền & Y tế" rows={2} maxLength={2000} value={f.luu_y_dac_biet} onChange={dat("luu_y_dac_biet")} error={loi.luu_y_dac_biet} />
        <Textarea label="Tính cách & thói quen sinh hoạt" rows={2} maxLength={2000} value={f.tinh_cach} onChange={dat("tinh_cach")} error={loi.tinh_cach} />
        <Textarea label="Sở thích" rows={2} maxLength={2000} value={f.so_thich} onChange={dat("so_thich")} error={loi.so_thich} />
      </form>
    </Modal>
  );
}
