"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useState, type FormEvent } from "react";
import { AuthCard } from "@/components/auth/AuthCard";
import { Banner } from "@/components/ui/Banner";
import { Button, LinkButton } from "@/components/ui/Button";
import { PasswordInput } from "@/components/ui/Field";
import { ApiError, apiFetch } from "@/lib/api";

/** 05 §5.4 — `?token&email` lấy từ link trong email. */
export function ResetPasswordForm() {
  const params = useSearchParams();
  const router = useRouter();
  const token = params.get("token") ?? "";
  const email = params.get("email") ?? "";
  const [matKhau, setMatKhau] = useState("");
  const [xacNhan, setXacNhan] = useState("");
  const [loiTruong, setLoiTruong] = useState<{ mat_khau?: string; mat_khau_confirmation?: string }>({});
  const [loi, setLoi] = useState<string | null>(null);
  const [tokenHong, setTokenHong] = useState(!token || !email);
  const [dangGui, setDangGui] = useState(false);
  const [xong, setXong] = useState(false);

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi(null);
    setLoiTruong({});
    if (matKhau.length < 8) return setLoiTruong({ mat_khau: "Mật khẩu phải có ít nhất 8 ký tự." });
    if (matKhau !== xacNhan) return setLoiTruong({ mat_khau_confirmation: "Mật khẩu xác nhận không khớp." });

    setDangGui(true);
    try {
      await apiFetch("auth/reset-password", { body: { token, email, mat_khau: matKhau, mat_khau_confirmation: xacNhan }, skipAuthRedirect: true });
      setXong(true);
      setTimeout(() => router.replace("/auth/login"), 1500);
    } catch (err) {
      if (err instanceof ApiError && (err.field("token") || err.field("email"))) setTokenHong(true);
      else if (err instanceof ApiError && err.field("mat_khau")) setLoiTruong({ mat_khau: err.field("mat_khau") });
      else setLoi(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
      setDangGui(false);
    }
  };

  if (tokenHong) {
    return (
      <AuthCard title="Đặt mật khẩu mới">
        <div className="flex flex-col gap-5">
          <Banner tone="warning">Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.</Banner>
          <LinkButton href="/auth/forgot-password" size="lg">Gửi lại liên kết</LinkButton>
        </div>
      </AuthCard>
    );
  }

  return (
    <AuthCard title="Đặt mật khẩu mới" subtitle={email ? <>Cho tài khoản <strong className="text-slate-900">{email}</strong></> : undefined}>
      <form onSubmit={luu} className="flex flex-col gap-5" noValidate>
        {xong && <Banner tone="success">Đã đổi mật khẩu thành công. Đang chuyển tới trang đăng nhập...</Banner>}
        {loi && <Banner tone="error">{loi}</Banner>}
        <PasswordInput label="Mật khẩu mới" required autoComplete="new-password" placeholder="Ít nhất 8 ký tự" value={matKhau} onChange={(e) => setMatKhau(e.target.value)} error={loiTruong.mat_khau} disabled={dangGui || xong} />
        <PasswordInput label="Nhập lại mật khẩu mới" required autoComplete="new-password" value={xacNhan} onChange={(e) => setXacNhan(e.target.value)} error={loiTruong.mat_khau_confirmation} disabled={dangGui || xong} />
        <Button type="submit" size="lg" loading={dangGui} loadingText="Đang lưu..." disabled={xong}>Lưu mật khẩu mới</Button>
      </form>
    </AuthCard>
  );
}
