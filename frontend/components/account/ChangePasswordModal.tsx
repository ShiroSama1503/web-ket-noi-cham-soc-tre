"use client";

import { useState, type FormEvent } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { PasswordInput } from "@/components/ui/Field";
import { Modal } from "@/components/ui/Modal";
import { ApiError, apiFetch } from "@/lib/api";

/** PATCH /auth/password (04 §2.2). Dùng chung cho phụ huynh & người giữ trẻ. */
export function ChangePasswordModal({ open, onClose, onDone }: { open: boolean; onClose: () => void; onDone: () => void }) {
  const [cu, setCu] = useState("");
  const [moi, setMoi] = useState("");
  const [lai, setLai] = useState("");
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);

  const dong = () => {
    setCu(""); setMoi(""); setLai(""); setLoi({}); setLoiChung(null);
    onClose();
  };

  const luu = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (moi.length < 8) return setLoi({ mat_khau: "Mật khẩu phải có ít nhất 8 ký tự." });
    if (moi !== lai) return setLoi({ mat_khau_confirmation: "Mật khẩu xác nhận không khớp." });
    setDangGui(true);
    try {
      await apiFetch("auth/password", { method: "PATCH", body: { mat_khau_hien_tai: cu, mat_khau: moi, mat_khau_confirmation: lai } });
      dong();
      onDone();
    } catch (err) {
      if (err instanceof ApiError && (err.field("mat_khau_hien_tai") || err.field("mat_khau"))) {
        setLoi({ mat_khau_hien_tai: err.field("mat_khau_hien_tai"), mat_khau: err.field("mat_khau") });
      } else setLoiChung(err instanceof ApiError ? err.message : "Hệ thống đang gặp sự cố, vui lòng thử lại.");
    } finally {
      setDangGui(false);
    }
  };

  return (
    <Modal
      open={open}
      title="Đổi mật khẩu"
      onClose={dong}
      busy={dangGui}
      footer={
        <>
          <Button variant="secondary" onClick={dong} disabled={dangGui}>Hủy</Button>
          <Button type="submit" form="doi-mat-khau" loading={dangGui} loadingText="Đang lưu...">Lưu mật khẩu mới</Button>
        </>
      }
    >
      <form id="doi-mat-khau" onSubmit={luu} className="flex flex-col gap-5" noValidate>
        {loiChung && <Banner tone="error">{loiChung}</Banner>}
        <PasswordInput label="Mật khẩu hiện tại" required autoComplete="current-password" value={cu} onChange={(e) => setCu(e.target.value)} error={loi.mat_khau_hien_tai} />
        <PasswordInput label="Mật khẩu mới" required autoComplete="new-password" hint="Ít nhất 8 ký tự, có cả chữ và số." value={moi} onChange={(e) => setMoi(e.target.value)} error={loi.mat_khau} />
        <PasswordInput label="Nhập lại mật khẩu mới" required autoComplete="new-password" value={lai} onChange={(e) => setLai(e.target.value)} error={loi.mat_khau_confirmation} />
      </form>
    </Modal>
  );
}
