"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";
import { AuthCard } from "@/components/auth/AuthCard";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Field";
import { ApiError, apiFetch } from "@/lib/api";

/** 05 §5.4 */
export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [dangGui, setDangGui] = useState(false);
  const [ketQua, setKetQua] = useState<string | null>(null);
  const [loi, setLoi] = useState<string | null>(null);

  const gui = async (e: FormEvent) => {
    e.preventDefault();
    setLoi(null);
    setDangGui(true);
    try {
      await apiFetch("auth/forgot-password", { body: { email: email.trim() }, skipAuthRedirect: true });
      setKetQua("Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu.");
    } catch (err) {
      setLoi(err instanceof ApiError ? err.field("email") ?? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <AuthCard title="Quên mật khẩu" subtitle="Nhập email để nhận liên kết đặt lại mật khẩu.">
      <form onSubmit={gui} className="flex flex-col gap-5" noValidate>
        {ketQua && <Banner tone="success">{ketQua}</Banner>}
        {loi && <Banner tone="error">{loi}</Banner>}
        <Input label="Email" type="email" required autoComplete="email" placeholder="an.nguyen@email.com" value={email} onChange={(e) => setEmail(e.target.value)} disabled={dangGui} />
        <Button type="submit" size="lg" loading={dangGui} loadingText="Đang gửi..." disabled={!email.trim()}>Gửi liên kết đặt lại mật khẩu</Button>
        <p className="text-center text-slate-600">
          Đã nhớ mật khẩu? <Link href="/auth/login" className="font-semibold text-teal-700 hover:underline">Đăng nhập</Link>
        </p>
      </form>
    </AuthCard>
  );
}
