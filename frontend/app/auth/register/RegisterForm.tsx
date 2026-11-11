"use client";

import { Baby, CircleCheck, GraduationCap } from "lucide-react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState, type FormEvent, type ReactNode } from "react";
import { AuthCard } from "@/components/auth/AuthCard";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { Input, PasswordInput } from "@/components/ui/Field";
import { Stepper } from "@/components/ui/Stepper";
import { cn } from "@/components/ui/cn";
import { ApiError, apiFetch } from "@/lib/api";
import type { VaiTro } from "@/lib/types";

interface KetQua { message: string; warning?: string | null }

function vaiTroMacDinh(role: string | null, redirect: string | null): VaiTro {
  if (role === "NGUOI_GIU_TRE" || role === "caregiver") return "NGUOI_GIU_TRE";
  if (role === "PHU_HUYNH" || role === "parent") return "PHU_HUYNH";
  return redirect?.startsWith("/caregiver") ? "NGUOI_GIU_TRE" : "PHU_HUYNH";
}

/** 05 §5.3 — 2 bước. */
export function RegisterForm() {
  const params = useSearchParams();
  const [buoc, setBuoc] = useState<1 | 2>(1);
  const [hoTen, setHoTen] = useState("");
  const [email, setEmail] = useState("");
  const [sdt, setSdt] = useState("");
  const [vaiTro, setVaiTro] = useState<VaiTro>(() => vaiTroMacDinh(params.get("role"), params.get("redirect")));
  const [matKhau, setMatKhau] = useState("");
  const [xacNhan, setXacNhan] = useState("");
  const [loi, setLoi] = useState<string | null>(null);
  const [loiTruong, setLoiTruong] = useState<Record<string, string | undefined>>({});
  const [dangGui, setDangGui] = useState(false);
  const [xong, setXong] = useState<KetQua | null>(null);

  const tiep = (e: FormEvent) => {
    e.preventDefault();
    setLoi(null);
    if (!hoTen.trim() || !email.trim() || !sdt.trim()) {
      setLoi("Vui lòng điền đủ tất cả các trường thông tin.");
      return;
    }
    setBuoc(2);
  };

  const dangKy = async (e: FormEvent) => {
    e.preventDefault();
    setLoi(null);
    setLoiTruong({});
    if (matKhau.length < 8) return setLoiTruong({ mat_khau: "Mật khẩu phải có ít nhất 8 ký tự." });
    if (!/[A-Za-z]/.test(matKhau) || !/\d/.test(matKhau)) return setLoiTruong({ mat_khau: "Mật khẩu phải có cả chữ và số." });
    if (matKhau !== xacNhan) return setLoiTruong({ mat_khau_confirmation: "Mật khẩu xác nhận không khớp." });

    setDangGui(true);
    try {
      const res = await apiFetch<KetQua>("auth/register", {
        body: { ho_ten: hoTen.trim(), email: email.trim(), so_dien_thoai: sdt.trim(), vai_tro: vaiTro, mat_khau: matKhau, mat_khau_confirmation: xacNhan },
        skipAuthRedirect: true,
      });
      setXong(res);
    } catch (err) {
      if (!(err instanceof ApiError)) throw err;
      if (err.field("email")?.includes("đã được đăng ký")) {
        setLoi("Email này đã được đăng ký trên hệ thống. Vui lòng đăng nhập.");
        setBuoc(1);
      } else if (err.field("ho_ten") || err.field("email") || err.field("so_dien_thoai") || err.field("vai_tro")) {
        setLoiTruong({ ho_ten: err.field("ho_ten"), email: err.field("email"), so_dien_thoai: err.field("so_dien_thoai") });
        setLoi(err.field("vai_tro") ?? null);
        setBuoc(1);
      } else if (err.field("mat_khau")) {
        setLoiTruong({ mat_khau: err.field("mat_khau") });
      } else {
        setLoi(err.message);
      }
    } finally {
      setDangGui(false);
    }
  };

  if (xong) {
    return (
      <AuthCard title="Đăng ký thành công!">
        <div className="flex flex-col items-center gap-4 text-center">
          <CircleCheck aria-hidden className="size-16 text-green-600" />
          <p className="text-lg">
            Link xác nhận kích hoạt tài khoản đã được gửi đến <strong className="text-slate-900">{email.trim()}</strong>.
          </p>
          {xong.warning && <Banner tone="warning" className="w-full text-left">{xong.warning}</Banner>}
          <LinkButton href="/auth/login" size="lg" className="w-full">Đến trang đăng nhập →</LinkButton>
        </div>
      </AuthCard>
    );
  }

  return (
    <AuthCard title="Tạo tài khoản CareNest" subtitle="Chỉ mất 1 phút — miễn phí cho phụ huynh và người giữ trẻ">
      <div className="mb-6">
        <Stepper steps={["Thông tin cá nhân", "Tạo mật khẩu"]} current={buoc} />
      </div>
      {loi && <Banner tone="error" className="mb-5">{loi}</Banner>}

      {buoc === 1 ? (
        <form onSubmit={tiep} className="flex flex-col gap-5" noValidate>
          <Input label="Họ và tên" required autoComplete="name" placeholder="Nguyễn Thị An" value={hoTen} onChange={(e) => setHoTen(e.target.value)} error={loiTruong.ho_ten} maxLength={255} />
          <Input label="Email" type="email" required autoComplete="email" placeholder="an.nguyen@email.com" value={email} onChange={(e) => setEmail(e.target.value)} error={loiTruong.email} />
          <Input label="Số điện thoại" type="tel" required autoComplete="tel" inputMode="tel" maxLength={20} placeholder="0912 345 678" value={sdt} onChange={(e) => setSdt(e.target.value)} error={loiTruong.so_dien_thoai} />
          <fieldset>
            <legend className="mb-2 text-base font-semibold text-slate-800">Vai trò sử dụng<span className="ml-0.5 text-rose-600" aria-hidden>*</span></legend>
            <div className="grid grid-cols-2 gap-3" role="radiogroup">
              <RoleCard chon={vaiTro === "PHU_HUYNH"} onChon={() => setVaiTro("PHU_HUYNH")} icon={<Baby className="size-7" />} nhan="Phụ huynh" moTa="Tìm & đặt lịch người giữ trẻ" />
              <RoleCard chon={vaiTro === "NGUOI_GIU_TRE"} onChon={() => setVaiTro("NGUOI_GIU_TRE")} icon={<GraduationCap className="size-7" />} nhan="Người giữ trẻ / Gia sư" moTa="Nhận việc & quản lý thu nhập" />
            </div>
          </fieldset>
          <Button type="submit" size="lg">Tiếp tục</Button>
        </form>
      ) : (
        <form onSubmit={dangKy} className="flex flex-col gap-5" noValidate>
          <PasswordInput label="Mật khẩu" required autoComplete="new-password" placeholder="Ít nhất 8 ký tự" hint="Ít nhất 8 ký tự, có cả chữ và số." value={matKhau} onChange={(e) => setMatKhau(e.target.value)} error={loiTruong.mat_khau} disabled={dangGui} />
          <PasswordInput label="Xác nhận mật khẩu" required autoComplete="new-password" value={xacNhan} onChange={(e) => setXacNhan(e.target.value)} error={loiTruong.mat_khau_confirmation} disabled={dangGui} />
          <div className="grid grid-cols-2 gap-3">
            <Button variant="secondary" size="lg" onClick={() => setBuoc(1)} disabled={dangGui}>← Quay lại</Button>
            <Button type="submit" size="lg" loading={dangGui} loadingText="Đang xử lý...">Đăng ký</Button>
          </div>
        </form>
      )}

      <p className="mt-6 text-center text-slate-600">
        Đã có tài khoản? <Link href="/auth/login" className="font-semibold text-teal-700 hover:underline">Đăng nhập</Link>
      </p>
    </AuthCard>
  );
}

function RoleCard({ chon, onChon, icon, nhan, moTa }: { chon: boolean; onChon: () => void; icon: ReactNode; nhan: string; moTa: string }) {
  return (
    <button
      type="button"
      role="radio"
      aria-checked={chon}
      onClick={onChon}
      className={cn(
        "flex flex-col items-center gap-2 rounded-2xl border-2 p-4 text-center transition-all",
        chon ? "border-teal-600 bg-teal-50 text-teal-800 shadow-sm" : "border-slate-200 bg-white text-slate-700 hover:border-teal-300",
      )}
    >
      {icon}
      <span className="font-bold">{nhan}</span>
      <span className="text-sm text-slate-600">{moTa}</span>
    </button>
  );
}
