"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState, type FormEvent } from "react";
import { AuthCard } from "@/components/auth/AuthCard";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Input, PasswordInput } from "@/components/ui/Field";
import { apiFetch } from "@/lib/api";
import { laVaiTro, redirectHopLe } from "@/lib/session";
import type { ApiErrorBody, User } from "@/lib/types";

const LOI_MANG = "Không kết nối được máy chủ đăng nhập. Vui lòng kiểm tra mạng rồi thử lại.";

/** 05 §5.2 */
export function LoginForm() {
  const params = useSearchParams();
  const [email, setEmail] = useState("");
  const [matKhau, setMatKhau] = useState("");
  const [dangGui, setDangGui] = useState(false);
  const [loi, setLoi] = useState<{ message: string; code?: string } | null>(null);
  const [guiLai, setGuiLai] = useState<"idle" | "sending" | "sent">("idle");

  const daXacNhan = params.get("verified") === "1";
  const hetPhien = params.has("redirect") && !daXacNhan;

  const dangNhap = async (e: FormEvent) => {
    e.preventDefault();
    setLoi(null);
    setDangGui(true);
    try {
      const res = await fetch("/api/session", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ email: email.trim(), mat_khau: matKhau }),
      });
      const body = (await res.json().catch(() => null)) as (ApiErrorBody & { data?: { user: User } }) | null;

      if (res.ok && body?.data?.user && laVaiTro(body.data.user.vai_tro)) {
        // Tải lại toàn trang để taskbar (server) đọc cookie mới.
        window.location.replace(redirectHopLe(body.data.user.vai_tro, params.get("redirect")));
        return;
      }
      setLoi(thongBaoLoi(res.status, body));
    } catch {
      setLoi({ message: LOI_MANG });
    }
    setDangGui(false);
  };

  const guiLaiEmail = async () => {
    setGuiLai("sending");
    await apiFetch("auth/email/resend", { body: { email: email.trim() }, skipAuthRedirect: true }).catch(() => undefined);
    setGuiLai("sent");
  };

  return (
    <AuthCard title="Đăng nhập CareNest" subtitle="Dành cho phụ huynh và người giữ trẻ">
      <form onSubmit={dangNhap} className="flex flex-col gap-5" noValidate>
        {daXacNhan && <Banner tone="success">Email đã được xác nhận. Bạn có thể đăng nhập.</Banner>}
        {hetPhien && !loi && <Banner tone="info">Vui lòng đăng nhập để tiếp tục.</Banner>}
        {loi && (
          <Banner tone="error">
            <p>{loi.message}</p>
            {loi.code === "EMAIL_NOT_VERIFIED" && (
              <Button variant="secondary" size="sm" className="mt-3" onClick={guiLaiEmail} loading={guiLai === "sending"} loadingText="Đang gửi..." disabled={guiLai === "sent"}>
                {guiLai === "sent" ? "Đã gửi lại — kiểm tra hộp thư" : "Gửi lại email xác nhận"}
              </Button>
            )}
          </Banner>
        )}

        <Input label="Email" type="email" autoComplete="email" placeholder="nguoigiu@email.com" required value={email} onChange={(e) => setEmail(e.target.value)} disabled={dangGui} />
        <PasswordInput
          label="Mật khẩu"
          autoComplete="current-password"
          required
          value={matKhau}
          onChange={(e) => setMatKhau(e.target.value)}
          disabled={dangGui}
          labelAside={<Link href="/auth/forgot-password" className="text-sm font-semibold text-teal-700 hover:underline">Quên mật khẩu?</Link>}
        />

        <Button type="submit" size="lg" loading={dangGui} loadingText="Đang đăng nhập..." disabled={!email.trim() || !matKhau}>Đăng nhập</Button>

        <p className="text-center text-slate-600">
          Chưa có tài khoản?{" "}
          <Link href={`/auth/register${params.get("redirect") ? `?redirect=${encodeURIComponent(params.get("redirect")!)}` : ""}`} className="font-semibold text-teal-700 hover:underline">
            Đăng ký ngay
          </Link>
        </p>
      </form>
    </AuthCard>
  );
}

function thongBaoLoi(status: number, body: ApiErrorBody | null): { message: string; code?: string } {
  switch (body?.code) {
    case "INVALID_CREDENTIALS":
      return { message: "Email hoặc mật khẩu không đúng.", code: body.code };
    case "EMAIL_NOT_VERIFIED":
      return { message: "Email chưa được xác nhận. Vui lòng kiểm tra hộp thư.", code: body.code };
    case "ACCOUNT_INACTIVE": {
      const lyDo = typeof body.ly_do_khoa === "string" && body.ly_do_khoa ? body.ly_do_khoa : "không rõ lý do";
      return { message: `Tài khoản đã bị tạm khóa: ${lyDo}`, code: body.code };
    }
    case "NETWORK":
      return { message: LOI_MANG };
  }
  if (status === 422) return { message: "Vui lòng nhập email hợp lệ và mật khẩu." };
  return { message: body?.message ?? "Hệ thống đang gặp sự cố, vui lòng thử lại." };
}
