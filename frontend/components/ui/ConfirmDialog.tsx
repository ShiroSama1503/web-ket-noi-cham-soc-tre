"use client";

import { useEffect, useId, useRef, useState, type ReactNode } from "react";
import { Button, type ButtonVariant } from "./Button";
import { Textarea } from "./Field";

/**
 * Hộp thoại xác nhận cho hành động nhạy cảm (05 §1) — thay window.confirm/prompt.
 * Mặc định: nút giữ lại (teal) + nút đồng ý (đỏ nhạt). `reason` → có ô nhập lý do.
 */
export interface ConfirmDialogProps {
  open: boolean;
  title: string;
  description?: ReactNode;
  cancelText?: string;
  confirmText?: string;
  confirmVariant?: ButtonVariant;
  loading?: boolean;
  reason?: { label: string; required?: boolean; placeholder?: string };
  error?: string;
  onCancel: () => void;
  onConfirm: (reason: string) => void;
  children?: ReactNode;
}

export function ConfirmDialog({
  open, title, description, cancelText = "Giữ lại lịch này", confirmText = "Đồng ý hủy", confirmVariant = "dangerSoft",
  loading, reason, error, onCancel, onConfirm, children,
}: ConfirmDialogProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const titleId = useId();
  const [lyDo, setLyDo] = useState("");
  const [loiLyDo, setLoiLyDo] = useState<string>();

  useEffect(() => {
    const d = ref.current;
    if (!d) return;
    if (open && !d.open) {
      setLyDo("");
      setLoiLyDo(undefined);
      d.showModal();
    }
    if (!open && d.open) d.close();
  }, [open]);

  const xacNhan = () => {
    if (reason?.required && !lyDo.trim()) {
      setLoiLyDo("Vui lòng nhập lý do.");
      return;
    }
    onConfirm(lyDo.trim());
  };

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      onCancel={(e) => {
        e.preventDefault();
        if (!loading) onCancel();
      }}
      className="m-auto w-[calc(100%-2rem)] max-w-lg rounded-3xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50"
    >
      <div className="flex flex-col gap-4 p-6">
        <h2 id={titleId} className="text-2xl">{title}</h2>
        {description && <div className="text-base text-slate-700">{description}</div>}
        {children}
        {reason && (
          <Textarea
            label={reason.label}
            required={reason.required}
            placeholder={reason.placeholder}
            value={lyDo}
            onChange={(e) => setLyDo(e.target.value)}
            error={loiLyDo}
            rows={3}
          />
        )}
        {error && <p role="alert" className="rounded-xl bg-rose-50 p-3 font-medium text-rose-700">{error}</p>}
        <div className="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
          <Button variant="primary" onClick={onCancel} disabled={loading}>{cancelText}</Button>
          <Button variant={confirmVariant} onClick={xacNhan} loading={loading} loadingText="Đang xử lý...">{confirmText}</Button>
        </div>
      </div>
    </dialog>
  );
}
