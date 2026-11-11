"use client";

import { CalendarDays, Camera, FileCheck, Inbox, KeyRound, Mail, MapPin, Pencil, Phone, Plus, Star, Trash2 } from "lucide-react";
import { useRef, useState, type FormEvent } from "react";
import { ChangePasswordModal } from "@/components/account/ChangePasswordModal";
import { useLocations } from "@/components/account/useLocations";
import { WorkScheduleBars } from "@/components/caregiver/WorkScheduleBars";
import { Avatar } from "@/components/ui/Avatar";
import { Badge, KycBadge } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Input, Select, Textarea } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { Money } from "@/components/ui/Money";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { MAU_MUC_DO, MUC_DO_KY_NANG, NHOM_KY_NANG } from "@/lib/labels";
import type { CaregiverProfileResponse, Listed, MucDoKyNang, OwnSkill, SkillCategory, WorkSchedule } from "@/lib/types";

type Data = CaregiverProfileResponse["data"];
const loiTruong = (err: ApiError) => Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)]));

export function CaregiverProfileView() {
  const hoSo = useApi<CaregiverProfileResponse>("caregiver/profile");
  const lich = useApi<{ data: WorkSchedule }>("caregiver/work-schedule");
  const [sua, setSua] = useState(false);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [moMatKhau, setMoMatKhau] = useState(false);

  if (hoSo.error) return <ErrorState message={hoSo.error} retry={<Button onClick={hoSo.reload}>Thử lại</Button>} />;
  if (!hoSo.data) return <LoadingState />;
  const data = hoSo.data.data;
  const { user, profile } = data;
  const capNhat = (d: Data) => hoSo.setData({ data: d });
  const khuVuc = [profile.ten_phuong_xa, profile.ten_tinh_thanh].filter(Boolean).join(", ");
  const diaBan = [...new Set([...(profile.dia_chi_lam_viec ?? "").split(",").map((s) => s.trim()).filter(Boolean), profile.ten_phuong_xa, profile.ten_tinh_thanh].filter(Boolean))] as string[];

  return (
    <div className="flex flex-col gap-6">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      {sua ? (
        <EditForm
          data={data}
          onCancel={() => setSua(false)}
          onSaved={(d) => { capNhat(d); setSua(false); setThongBao("Đã lưu thông tin thành công!"); }}
          onAvatar={(url) => capNhat({ ...data, user: { ...user, anh_dai_dien_url: url } })}
        />
      ) : (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
          <div className="flex min-w-0 flex-col gap-6">
            {/* Thẻ hồ sơ */}
            <Card className="flex flex-col gap-5">
              <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                <Avatar name={user.ho_ten} src={user.anh_dai_dien_url} size={96} verified={profile.trang_thai_kyc === "VERIFIED"} />
                <div className="flex flex-col gap-2">
                  <h1 className="text-3xl">{user.ho_ten}</h1>
                  <KycBadge trangThai={profile.trang_thai_kyc} />
                  <p className="text-slate-600">{profile.kinh_nghiem_nam ?? 0} năm kinh nghiệm{khuVuc ? ` • ${khuVuc}` : ""}</p>
                </div>
              </div>
              <div className="grid grid-cols-3 gap-3 text-center">
                <SoLieu nhan={profile.so_luot_danh_gia > 0 ? `${profile.so_luot_danh_gia} nhận xét` : "Chưa có đánh giá"} giaTri={<span className="inline-flex items-center gap-1"><Star aria-hidden className="size-5 fill-amber-400 text-amber-400" />{profile.so_luot_danh_gia > 0 ? profile.diem_danh_gia_tb.toFixed(1) : "—"}</span>} />
                <SoLieu nhan="Ca đã hoàn thành" giaTri={profile.so_ca_hoan_thanh} />
                <SoLieu nhan="mỗi giờ (thấp nhất)" giaTri={profile.gia_thap_nhat != null ? <Money value={profile.gia_thap_nhat} /> : "—"} />
              </div>
              <div>
                <h2 className="mb-2 text-xl">Giới thiệu bản thân</h2>
                <p className="whitespace-pre-line text-slate-700">{profile.gioi_thieu || "Chưa có lời giới thiệu. Hãy viết vài câu để phụ huynh hiểu về bạn."}</p>
              </div>
              <div className="flex flex-col gap-3 sm:flex-row">
                <Button icon={<Pencil className="size-5" />} onClick={() => setSua(true)}>Thay đổi thông tin tài khoản</Button>
                <Button variant="secondary" icon={<KeyRound className="size-5" />} onClick={() => setMoMatKhau(true)}>Đổi mật khẩu</Button>
              </div>
            </Card>

            <SkillsSection skills={data.skills} onChange={(skills, msg) => { capNhat({ ...data, skills }); setThongBao(msg); }} />

            {/* Thời gian có thể làm việc — như phụ huynh thấy */}
            <Card>
              <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-2xl">Thời gian có thể làm việc</h2>
                <Badge mau="slate">Phụ huynh sẽ thấy như thế này</Badge>
              </div>
              {lich.error ? (
                <ErrorState message={lich.error} retry={<Button onClick={lich.reload}>Thử lại</Button>} />
              ) : !lich.data ? (
                <LoadingState />
              ) : lich.data.data.khung_gio.length === 0 ? (
                <EmptyState title="Bạn chưa khai báo thời gian làm việc" description="Phụ huynh chỉ đặt được lịch trong thời gian bạn khai báo." action={<LinkButton href="/caregiver/calendar">Khai báo ngay</LinkButton>} />
              ) : (
                <>
                  <p className="mb-4 rounded-2xl bg-slate-50 p-4 font-medium text-slate-900">“{lich.data.data.tom_tat}”</p>
                  <WorkScheduleBars khungGio={lich.data.data.khung_gio} />
                  <LinkButton href="/caregiver/calendar" variant="secondary" className="mt-5" icon={<CalendarDays className="size-5" />}>Sửa thời gian làm việc</LinkButton>
                </>
              )}
            </Card>
          </div>

          <aside className="flex flex-col gap-6">
            <Card>
              <h2 className="mb-3 text-xl">Địa Bàn Hoạt Động</h2>
              {diaBan.length ? (
                <div className="flex flex-wrap gap-2">{diaBan.map((d) => <span key={d} className="inline-flex items-center gap-1 rounded-full bg-teal-50 px-3 py-1.5 text-sm font-semibold text-teal-800"><MapPin aria-hidden className="size-4" />{d}</span>)}</div>
              ) : (
                <p className="text-slate-500">Chưa cập nhật</p>
              )}
            </Card>
            <Card>
              <h2 className="mb-3 text-xl">Thông Tin Liên Hệ</h2>
              <p className="flex items-center gap-2 text-slate-700"><Mail aria-hidden className="size-5 text-slate-500" />{user.email}</p>
              <p className="mt-2 flex items-center gap-2 text-slate-700"><Phone aria-hidden className="size-5 text-slate-500" />{user.so_dien_thoai || "Chưa cập nhật"}</p>
              <p className="mt-3 text-sm text-slate-500">Phụ huynh chỉ thấy số điện thoại sau khi bạn nhận ca.</p>
            </Card>
            <Card>
              <h2 className="mb-3 text-xl">Truy Cập Nhanh</h2>
              <div className="flex flex-col gap-2">
                <LinkButton href="/caregiver/kyc" variant="secondary" icon={<FileCheck className="size-5" />} className="justify-start">Cập nhật hồ sơ KYC</LinkButton>
                <LinkButton href="/caregiver/calendar" variant="secondary" icon={<CalendarDays className="size-5" />} className="justify-start">Cập nhật thời gian làm việc</LinkButton>
                <LinkButton href="/caregiver/bookings" variant="secondary" icon={<Inbox className="size-5" />} className="justify-start">Xem yêu cầu mới</LinkButton>
              </div>
            </Card>
          </aside>
        </div>
      )}

      <ChangePasswordModal open={moMatKhau} onClose={() => setMoMatKhau(false)} onDone={() => setThongBao("Đổi mật khẩu thành công.")} />
    </div>
  );
}

function SoLieu({ nhan, giaTri }: { nhan: string; giaTri: React.ReactNode }) {
  return (
    <div className="rounded-2xl bg-slate-50 p-3">
      <p className="text-xl font-bold text-slate-900">{giaTri}</p>
      <p className="text-sm text-slate-600">{nhan}</p>
    </div>
  );
}

// ---------------------------------------------------------------- Sửa hồ sơ
function EditForm({ data, onCancel, onSaved, onAvatar }: { data: Data; onCancel: () => void; onSaved: (d: Data) => void; onAvatar: (url: string) => void }) {
  const { user, profile } = data;
  const [f, setF] = useState({
    ho_ten: user.ho_ten,
    so_dien_thoai: user.so_dien_thoai ?? "",
    kinh_nghiem_nam: profile.kinh_nghiem_nam != null ? String(profile.kinh_nghiem_nam) : "",
    dia_chi_lam_viec: profile.dia_chi_lam_viec ?? "",
    tinh_thanh_id: profile.tinh_thanh_id ? String(profile.tinh_thanh_id) : "",
    phuong_xa_id: profile.phuong_xa_id ? String(profile.phuong_xa_id) : "",
    gioi_thieu: profile.gioi_thieu ?? "",
  });
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [dangTaiAnh, setDangTaiAnh] = useState(false);
  const [loiAnh, setLoiAnh] = useState<string | null>(null);
  const file = useRef<HTMLInputElement>(null);
  const { tinh, phuong } = useLocations(f.tinh_thanh_id);
  const dat = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  const taiAnh = async (tep: File) => {
    setLoiAnh(null);
    if (tep.size > 2 * 1024 * 1024) return setLoiAnh("Ảnh đại diện không được lớn hơn 2 MB.");
    const fd = new FormData();
    fd.append("avatar", tep);
    setDangTaiAnh(true);
    try {
      const r = await apiFetch<{ data: { anh_dai_dien_url: string } }>("auth/avatar", { body: fd });
      onAvatar(r.data.anh_dai_dien_url);
    } catch (e) {
      setLoiAnh(e instanceof ApiError ? e.field("avatar") ?? e.message : "Không tải được ảnh lên.");
    } finally {
      setDangTaiAnh(false);
    }
  };

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (!f.ho_ten.trim()) return setLoi({ ho_ten: "Vui lòng nhập họ và tên." });
    const nam = f.kinh_nghiem_nam === "" ? null : Number(f.kinh_nghiem_nam);
    if (nam !== null && (!Number.isInteger(nam) || nam < 0 || nam > 80)) return setLoi({ kinh_nghiem_nam: "Kinh nghiệm phải từ 0 đến 80 năm." });
    setDangGui(true);
    try {
      const r = await apiFetch<CaregiverProfileResponse>("auth/profile", {
        method: "PATCH",
        body: {
          ho_ten: f.ho_ten.trim(),
          so_dien_thoai: f.so_dien_thoai.trim() || null,
          kinh_nghiem_nam: nam,
          dia_chi_lam_viec: f.dia_chi_lam_viec.trim() || null,
          tinh_thanh_id: f.tinh_thanh_id ? Number(f.tinh_thanh_id) : null,
          phuong_xa_id: f.phuong_xa_id ? Number(f.phuong_xa_id) : null,
          gioi_thieu: f.gioi_thieu.trim() || null,
        },
      });
      onSaved({ ...r.data, skills: r.data.skills ?? data.skills });
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(loiTruong(err));
      else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
      setDangGui(false);
    }
  };

  return (
    <form onSubmit={luu} className="flex flex-col gap-6 pb-24" noValidate>
      <h1 className="text-3xl">Thay đổi thông tin tài khoản</h1>
      {loiChung && <Banner tone="error">{loiChung}</Banner>}
      <Card className="flex flex-col gap-5">
        <div className="flex items-center gap-4">
          <Avatar name={f.ho_ten || user.ho_ten} src={user.anh_dai_dien_url} size={80} />
          <div className="flex flex-col gap-1">
            <Button variant="secondary" icon={<Camera className="size-5" />} loading={dangTaiAnh} loadingText="Đang tải ảnh..." onClick={() => file.current?.click()}>Đổi ảnh đại diện</Button>
            <span className="text-sm text-slate-500">JPG, PNG hoặc WEBP, tối đa 2 MB</span>
            {loiAnh && <span role="alert" className="text-sm font-medium text-rose-600">{loiAnh}</span>}
          </div>
          <input ref={file} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={(e) => { const t = e.target.files?.[0]; e.target.value = ""; if (t) void taiAnh(t); }} />
        </div>
        <div className="grid gap-5 sm:grid-cols-2">
          <Input label="Họ và tên" required maxLength={255} value={f.ho_ten} onChange={dat("ho_ten")} error={loi.ho_ten} disabled={dangGui} />
          <Input label="Số điện thoại" type="tel" inputMode="tel" maxLength={20} value={f.so_dien_thoai} onChange={dat("so_dien_thoai")} error={loi.so_dien_thoai} disabled={dangGui} />
          <Input label="Kinh nghiệm (năm)" type="number" min={0} max={80} inputMode="numeric" value={f.kinh_nghiem_nam} onChange={dat("kinh_nghiem_nam")} error={loi.kinh_nghiem_nam} disabled={dangGui} />
          <Input label="Địa chỉ làm việc chi tiết" placeholder="Số nhà, tên đường, khu phố..." maxLength={500} value={f.dia_chi_lam_viec} onChange={dat("dia_chi_lam_viec")} error={loi.dia_chi_lam_viec} disabled={dangGui} hint="Các khu vực cách nhau bằng dấu phẩy sẽ hiện thành “Địa bàn hoạt động”." />
          <Select label="Tỉnh/thành phố" value={f.tinh_thanh_id} onChange={(e) => setF({ ...f, tinh_thanh_id: e.target.value, phuong_xa_id: "" })} error={loi.tinh_thanh_id} disabled={dangGui}>
            <option value="">Chọn tỉnh/thành</option>
            {tinh.map((t) => <option key={t.id} value={t.id}>{t.ten}</option>)}
          </Select>
          <Select label="Phường/xã" value={f.phuong_xa_id} onChange={dat("phuong_xa_id")} error={loi.phuong_xa_id} disabled={dangGui || !f.tinh_thanh_id}>
            <option value="">{f.tinh_thanh_id ? "Chọn phường/xã" : "Chọn tỉnh/thành trước"}</option>
            {phuong.map((w) => <option key={w.id} value={w.id}>{w.ten}</option>)}
            {f.phuong_xa_id && !phuong.some((w) => String(w.id) === f.phuong_xa_id) && profile.ten_phuong_xa && <option value={f.phuong_xa_id}>{profile.ten_phuong_xa}</option>}
          </Select>
        </div>
        <Textarea label="Giới thiệu bản thân" rows={5} maxLength={5000} value={f.gioi_thieu} onChange={dat("gioi_thieu")} error={loi.gioi_thieu} disabled={dangGui} hint="Kinh nghiệm, cách chăm bé, điểm mạnh của bạn…" />
      </Card>
      {/* Thanh nút cố định cuối trang */}
      <div className="fixed inset-x-0 bottom-16 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur md:bottom-0 md:pl-[104px]">
        <div className="mx-auto flex max-w-7xl justify-end gap-3">
          <Button variant="secondary" onClick={onCancel} disabled={dangGui}>Hủy</Button>
          <Button type="submit" loading={dangGui} loadingText="Đang lưu...">Lưu thông tin</Button>
        </div>
      </div>
    </form>
  );
}

// ---------------------------------------------------------------- Kỹ năng
function SkillsSection({ skills, onChange }: { skills: OwnSkill[]; onChange: (s: OwnSkill[], msg: string) => void }) {
  const [form, setForm] = useState<{ skill: OwnSkill | null } | null>(null);
  const [xoa, setXoa] = useState<OwnSkill | null>(null);
  const [dangXoa, setDangXoa] = useState(false);
  const [loiXoa, setLoiXoa] = useState<string>();

  const xacNhanXoa = async () => {
    if (!xoa) return;
    setDangXoa(true); setLoiXoa(undefined);
    try {
      const r = await apiFetch<{ message: string }>(`caregiver/skills/${xoa.id}`, { method: "DELETE" });
      onChange(skills.filter((s) => s.id !== xoa.id), r.message);
      setXoa(null);
    } catch (e) {
      setLoiXoa(e instanceof ApiError ? e.message : "Không xóa được kỹ năng.");
    } finally {
      setDangXoa(false);
    }
  };

  return (
    <Card id="ky-nang">
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-2xl">Kỹ Năng Chuyên Môn</h2>
        <Button icon={<Plus className="size-5" />} onClick={() => setForm({ skill: null })}>Thêm kỹ năng</Button>
      </div>
      {skills.length === 0 ? (
        <p className="rounded-2xl bg-slate-50 p-5 text-slate-600">Chưa có kỹ năng nào. Hãy thêm kỹ năng chuyên môn của bạn.</p>
      ) : (
        <ul className="divide-y divide-slate-100">
          {skills.map((s) => (
            <li key={s.id} className="flex flex-col gap-3 py-4 sm:flex-row sm:items-center">
              <div className="flex-1">
                <p className="font-bold text-slate-900">{s.ten} <span className="font-normal text-slate-500">• {NHOM_KY_NANG[s.nhom_ky_nang]}</span></p>
                <p className="text-sm text-slate-600">{s.kinh_nghiem_nam ?? 0} năm kinh nghiệm</p>
                {s.mo_ta_kinh_nghiem && <p className="mt-1 text-slate-700">{s.mo_ta_kinh_nghiem}</p>}
              </div>
              <div className="flex items-center gap-2">
                {s.muc_do && <Badge mau={MAU_MUC_DO[s.muc_do]}>{MUC_DO_KY_NANG[s.muc_do]}</Badge>}
                <button type="button" aria-label={`Sửa kỹ năng ${s.ten}`} onClick={() => setForm({ skill: s })} className="grid size-12 place-items-center rounded-xl text-slate-600 hover:bg-slate-100"><Pencil className="size-5" /></button>
                <button type="button" aria-label={`Xóa kỹ năng ${s.ten}`} onClick={() => { setLoiXoa(undefined); setXoa(s); }} className="grid size-12 place-items-center rounded-xl text-rose-600 hover:bg-rose-50"><Trash2 className="size-5" /></button>
              </div>
            </li>
          ))}
        </ul>
      )}
      {form && (
        <SkillForm
          skill={form.skill}
          daCo={skills.map((s) => s.danh_muc_ky_nang_id)}
          onClose={() => setForm(null)}
          onSaved={(s, msg) => {
            onChange(form.skill ? skills.map((x) => (x.id === s.id ? s : x)) : [...skills, s], msg);
            setForm(null);
          }}
        />
      )}
      <ConfirmDialog
        open={xoa !== null}
        title={`Xóa kỹ năng “${xoa?.ten ?? ""}”?`}
        description="Kỹ năng sẽ không còn hiển thị trong hồ sơ công khai."
        cancelText="Giữ lại"
        confirmText="Đồng ý xóa"
        loading={dangXoa}
        error={loiXoa}
        onCancel={() => setXoa(null)}
        onConfirm={xacNhanXoa}
      />
    </Card>
  );
}

function SkillForm({ skill, daCo, onClose, onSaved }: { skill: OwnSkill | null; daCo: number[]; onClose: () => void; onSaved: (s: OwnSkill, msg: string) => void }) {
  const danhMuc = useApi<Listed<SkillCategory>>("skills/categories");
  const [f, setF] = useState({
    danh_muc_ky_nang_id: skill ? String(skill.danh_muc_ky_nang_id) : "",
    muc_do: skill?.muc_do ?? "TRUNG_CAP",
    kinh_nghiem_nam: skill?.kinh_nghiem_nam != null ? String(skill.kinh_nghiem_nam) : "",
    mo_ta_kinh_nghiem: skill?.mo_ta_kinh_nghiem ?? "",
  });
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const dat = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (!skill && !f.danh_muc_ky_nang_id) return setLoi({ danh_muc_ky_nang_id: "Vui lòng chọn kỹ năng." });
    if (f.kinh_nghiem_nam === "") return setLoi({ kinh_nghiem_nam: "Vui lòng nhập số năm kinh nghiệm." });
    setDangGui(true);
    const body = { muc_do: f.muc_do, kinh_nghiem_nam: Number(f.kinh_nghiem_nam), mo_ta_kinh_nghiem: f.mo_ta_kinh_nghiem.trim() || null };
    try {
      const r = skill
        ? await apiFetch<{ message: string; data: OwnSkill }>(`caregiver/skills/${skill.id}`, { method: "PUT", body })
        : await apiFetch<{ message: string; data: OwnSkill }>("caregiver/skills", { body: { ...body, danh_muc_ky_nang_id: Number(f.danh_muc_ky_nang_id) } });
      onSaved(r.data, r.message);
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(loiTruong(err));
      else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
      setDangGui(false);
    }
  };

  const conLai = danhMuc.data?.data.filter((d) => !daCo.includes(d.id)) ?? [];
  return (
    <Modal
      open
      title={skill ? "Sửa kỹ năng" : "Thêm kỹ năng"}
      onClose={onClose}
      busy={dangGui}
      footer={<><Button variant="secondary" onClick={onClose} disabled={dangGui}>Hủy</Button><Button type="submit" form="form-ky-nang" loading={dangGui} loadingText="Đang lưu...">Lưu kỹ năng</Button></>}
    >
      <form id="form-ky-nang" onSubmit={luu} className="flex flex-col gap-5" noValidate>
        {loiChung && <Banner tone="error">{loiChung}</Banner>}
        {skill ? (
          <Input label="Kỹ năng" value={`${skill.ten} (${NHOM_KY_NANG[skill.nhom_ky_nang]})`} disabled readOnly />
        ) : (
          <Select label="Kỹ năng" required value={f.danh_muc_ky_nang_id} onChange={dat("danh_muc_ky_nang_id")} error={loi.danh_muc_ky_nang_id}>
            <option value="">{danhMuc.loading ? "Đang tải..." : "Chọn kỹ năng"}</option>
            {conLai.map((d) => <option key={d.id} value={d.id}>{d.ten} ({NHOM_KY_NANG[d.nhom_ky_nang]})</option>)}
          </Select>
        )}
        <div className="grid gap-5 sm:grid-cols-2">
          <Select label="Mức độ" required value={f.muc_do} onChange={dat("muc_do")} error={loi.muc_do}>
            {(Object.keys(MUC_DO_KY_NANG) as MucDoKyNang[]).map((k) => <option key={k} value={k}>{MUC_DO_KY_NANG[k]}</option>)}
          </Select>
          <Input label="Kinh nghiệm (năm)" required type="number" min={0} max={80} inputMode="numeric" value={f.kinh_nghiem_nam} onChange={dat("kinh_nghiem_nam")} error={loi.kinh_nghiem_nam} />
        </div>
        <Textarea label="Mô tả kinh nghiệm" rows={4} maxLength={2000} value={f.mo_ta_kinh_nghiem} onChange={dat("mo_ta_kinh_nghiem")} error={loi.mo_ta_kinh_nghiem} />
      </form>
    </Modal>
  );
}
