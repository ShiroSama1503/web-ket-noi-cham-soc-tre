"use client";

import { Camera, KeyRound, LogOut, Pencil } from "lucide-react";
import { useEffect, useRef, useState, type FormEvent } from "react";
import { ChangePasswordModal } from "@/components/account/ChangePasswordModal";
import { useLocations } from "@/components/account/useLocations";
import { Avatar } from "@/components/ui/Avatar";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Input, Select } from "@/components/ui/Field";
import { ErrorState, LoadingState } from "@/components/ui/States";
import { ApiError, apiFetch } from "@/lib/api";
import type { ProfileResponse } from "@/lib/types";

type Data = ProfileResponse["data"];

/** 05 §6.6 */
export function ParentProfileView() {
  const [data, setData] = useState<Data | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const [lan, setLan] = useState(0);
  const [sua, setSua] = useState(false);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [moMatKhau, setMoMatKhau] = useState(false);

  useEffect(() => {
    apiFetch<ProfileResponse>("auth/profile")
      .then((r) => { setData(r.data); setLoi(null); })
      .catch((e) => setLoi(e instanceof ApiError ? e.message : "Không tải được hồ sơ."));
  }, [lan]);

  if (loi) return <ErrorState message={loi} retry={<Button onClick={() => setLan((n) => n + 1)}>Thử lại</Button>} />;
  if (!data) return <LoadingState />;

  const dangXuat = async () => {
    await fetch("/api/session", { method: "DELETE" }).catch(() => undefined);
    window.location.replace("/");
  };

  return (
    <div className="flex flex-col gap-6">
      {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}

      {sua ? (
        <EditForm
          data={data}
          onCancel={() => setSua(false)}
          onSaved={(d, msg) => { setData(d); setSua(false); setThongBao(msg); }}
          onAvatar={(url) => setData({ ...data, user: { ...data.user, anh_dai_dien_url: url } })}
        />
      ) : (
        <Card className="flex flex-col gap-6">
          <div className="flex items-center gap-4">
            <Avatar name={data.user.ho_ten} src={data.user.anh_dai_dien_url} size={80} />
            <div>
              <p className="text-2xl font-bold text-slate-900">{data.user.ho_ten}</p>
              <p className="text-slate-600">Phụ huynh</p>
            </div>
          </div>
          <dl className="grid gap-4 sm:grid-cols-2">
            <Dong nhan="Email" giaTri={data.user.email} />
            <Dong nhan="Họ và tên" giaTri={data.user.ho_ten} />
            <Dong nhan="Số điện thoại" giaTri={data.user.so_dien_thoai} />
            <Dong nhan="Địa chỉ nhà mặc định" giaTri={data.profile.dia_chi_chi_tiet} />
            <Dong nhan="Tỉnh/Thành · Phường/Xã" giaTri={[data.profile.ten_phuong_xa, data.profile.ten_tinh_thanh].filter(Boolean).join(", ") || null} />
          </dl>
          <div className="flex flex-col gap-3 sm:flex-row">
            <Button icon={<Pencil className="size-5" />} onClick={() => setSua(true)}>Thay đổi thông tin tài khoản</Button>
            <Button variant="secondary" icon={<KeyRound className="size-5" />} onClick={() => setMoMatKhau(true)}>Đổi mật khẩu</Button>
            <Button variant="dangerSoft" icon={<LogOut className="size-5" />} onClick={dangXuat}>Đăng xuất</Button>
          </div>
        </Card>
      )}

      <ChangePasswordModal open={moMatKhau} onClose={() => setMoMatKhau(false)} onDone={() => setThongBao("Đổi mật khẩu thành công.")} />
    </div>
  );
}

function Dong({ nhan, giaTri }: { nhan: string; giaTri: string | null }) {
  return (
    <div className="rounded-2xl bg-slate-50 p-4">
      <dt className="text-sm font-semibold text-slate-500">{nhan}</dt>
      <dd className={giaTri ? "mt-1 text-lg text-slate-900" : "mt-1 text-lg text-slate-500"}>{giaTri || "Chưa cập nhật"}</dd>
    </div>
  );
}

function EditForm({ data, onCancel, onSaved, onAvatar }: { data: Data; onCancel: () => void; onSaved: (d: Data, msg: string) => void; onAvatar: (url: string) => void }) {
  const [hoTen, setHoTen] = useState(data.user.ho_ten);
  const [sdt, setSdt] = useState(data.user.so_dien_thoai ?? "");
  const [tinhId, setTinhId] = useState(data.profile.tinh_thanh_id ? String(data.profile.tinh_thanh_id) : "");
  const [phuongId, setPhuongId] = useState(data.profile.phuong_xa_id ? String(data.profile.phuong_xa_id) : "");
  const [diaChi, setDiaChi] = useState(data.profile.dia_chi_chi_tiet ?? "");
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [dangTaiAnh, setDangTaiAnh] = useState(false);
  const [loiAnh, setLoiAnh] = useState<string | null>(null);
  const file = useRef<HTMLInputElement>(null);
  const { tinh, phuong } = useLocations(tinhId);

  const taiAnh = async (f: File) => {
    setLoiAnh(null);
    if (f.size > 2 * 1024 * 1024) return setLoiAnh("Ảnh đại diện không được lớn hơn 2 MB.");
    const fd = new FormData();
    fd.append("avatar", f);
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
    if (!hoTen.trim()) return setLoi({ ho_ten: "Vui lòng nhập họ và tên." });
    setDangGui(true);
    try {
      const r = await apiFetch<ProfileResponse & { message: string }>("auth/profile", {
        method: "PATCH",
        body: {
          ho_ten: hoTen.trim(),
          so_dien_thoai: sdt.trim() || null,
          tinh_thanh_id: tinhId ? Number(tinhId) : null,
          phuong_xa_id: phuongId ? Number(phuongId) : null,
          dia_chi_chi_tiet: diaChi.trim() || null,
        },
      });
      onSaved(r.data, "Đã cập nhật hồ sơ tài khoản.");
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) {
        setLoi(Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)])));
      } else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
      setDangGui(false);
    }
  };

  return (
    <Card>
      <form onSubmit={luu} className="flex flex-col gap-5" noValidate>
        {loiChung && <Banner tone="error">{loiChung}</Banner>}
        <div className="flex items-center gap-4">
          <Avatar name={hoTen || data.user.ho_ten} src={data.user.anh_dai_dien_url} size={80} />
          <div className="flex flex-col gap-1">
            <Button variant="secondary" icon={<Camera className="size-5" />} loading={dangTaiAnh} loadingText="Đang tải ảnh..." onClick={() => file.current?.click()}>Đổi ảnh đại diện</Button>
            <span className="text-sm text-slate-500">JPG, PNG hoặc WEBP, tối đa 2 MB</span>
            {loiAnh && <span role="alert" className="text-sm font-medium text-rose-600">{loiAnh}</span>}
          </div>
          <input ref={file} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={(e) => { const f = e.target.files?.[0]; e.target.value = ""; if (f) void taiAnh(f); }} />
        </div>

        <Input label="Email" value={data.user.email} readOnly disabled hint="Email dùng để đăng nhập, không thay đổi được." />
        <Input label="Họ và tên" required value={hoTen} onChange={(e) => setHoTen(e.target.value)} error={loi.ho_ten} maxLength={255} disabled={dangGui} />
        <Input label="Số điện thoại" type="tel" inputMode="tel" maxLength={20} value={sdt} onChange={(e) => setSdt(e.target.value)} error={loi.so_dien_thoai} disabled={dangGui} />
        <div className="grid gap-5 sm:grid-cols-2">
          <Select label="Tỉnh/Thành" value={tinhId} onChange={(e) => { setTinhId(e.target.value); setPhuongId(""); }} error={loi.tinh_thanh_id} disabled={dangGui}>
            <option value="">Chọn tỉnh/thành</option>
            {tinh.map((t) => <option key={t.id} value={t.id}>{t.ten}</option>)}
          </Select>
          <Select label="Phường/Xã" value={phuongId} onChange={(e) => setPhuongId(e.target.value)} error={loi.phuong_xa_id} disabled={dangGui || !tinhId}>
            <option value="">{tinhId ? "Chọn phường/xã" : "Chọn tỉnh/thành trước"}</option>
            {phuong.map((w) => <option key={w.id} value={w.id}>{w.ten}</option>)}
            {phuongId && !phuong.some((w) => String(w.id) === phuongId) && data.profile.ten_phuong_xa && <option value={phuongId}>{data.profile.ten_phuong_xa}</option>}
          </Select>
        </div>
        <Input label="Địa chỉ chi tiết" placeholder="Số nhà, ngõ, đường…" maxLength={255} value={diaChi} onChange={(e) => setDiaChi(e.target.value)} error={loi.dia_chi_chi_tiet} disabled={dangGui} hint="Dùng làm địa chỉ mặc định khi đặt lịch." />

        <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
          <Button variant="secondary" onClick={onCancel} disabled={dangGui}>Hủy</Button>
          <Button type="submit" loading={dangGui} loadingText="Đang lưu...">Lưu thay đổi</Button>
        </div>
      </form>
    </Card>
  );
}
