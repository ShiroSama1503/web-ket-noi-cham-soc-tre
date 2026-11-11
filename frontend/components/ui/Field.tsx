"use client";

import { Eye, EyeOff } from "lucide-react";
import { useId, useState, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes, type TextareaHTMLAttributes } from "react";
import { cn } from "./cn";

/** 05 §3 — label phía trên, `*` đỏ khi bắt buộc, mô tả & lỗi phía dưới. */
interface FieldShellProps {
  id: string;
  label: ReactNode;
  required?: boolean;
  hint?: ReactNode;
  error?: string;
  labelAside?: ReactNode;
  children: ReactNode;
}

function FieldShell({ id, label, required, hint, error, labelAside, children }: FieldShellProps) {
  return (
    <div className="flex flex-col gap-1.5">
      <div className="flex items-center justify-between gap-3">
        <label htmlFor={id} className="text-base font-semibold text-slate-800">
          {label}
          {required && <span className="ml-0.5 text-rose-600" aria-hidden>*</span>}
        </label>
        {labelAside}
      </div>
      {children}
      {hint && !error && <p id={`${id}-hint`} className="text-sm text-slate-500">{hint}</p>}
      {error && <p id={`${id}-error`} role="alert" className="text-sm font-medium text-rose-600">{error}</p>}
    </div>
  );
}

const control = (error?: string) =>
  cn(
    "w-full rounded-xl border-2 bg-white px-4 text-base text-slate-900 transition-colors placeholder:text-slate-400",
    "focus:border-teal-600 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500",
    error ? "border-rose-300" : "border-slate-200",
  );

const aria = (id: string, hint?: ReactNode, error?: string) => ({
  "aria-invalid": error ? true : undefined,
  "aria-describedby": error ? `${id}-error` : hint ? `${id}-hint` : undefined,
});

type Common = { label: ReactNode; hint?: ReactNode; error?: string; labelAside?: ReactNode };

export function Input({ label, hint, error, labelAside, className, id: idProp, ...rest }: Common & InputHTMLAttributes<HTMLInputElement>) {
  const sinh = useId();
  const id = idProp ?? sinh;
  return (
    <FieldShell id={id} label={label} required={rest.required} hint={hint} error={error} labelAside={labelAside}>
      <input id={id} className={cn(control(error), "h-12", className)} {...aria(id, hint, error)} {...rest} />
    </FieldShell>
  );
}

export function PasswordInput({ label, hint, error, labelAside, className, id: idProp, ...rest }: Common & Omit<InputHTMLAttributes<HTMLInputElement>, "type">) {
  const sinh = useId();
  const id = idProp ?? sinh;
  const [hien, setHien] = useState(false);
  return (
    <FieldShell id={id} label={label} required={rest.required} hint={hint} error={error} labelAside={labelAside}>
      <div className="relative">
        <input id={id} type={hien ? "text" : "password"} className={cn(control(error), "h-12 pr-14", className)} {...aria(id, hint, error)} {...rest} />
        <button
          type="button"
          onClick={() => setHien((v) => !v)}
          aria-label={hien ? "Ẩn mật khẩu" : "Hiện mật khẩu"}
          className="absolute inset-y-0 right-1 my-1 grid w-12 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800"
        >
          {hien ? <EyeOff className="size-5" /> : <Eye className="size-5" />}
        </button>
      </div>
    </FieldShell>
  );
}

export function Textarea({ label, hint, error, labelAside, className, id: idProp, rows = 4, ...rest }: Common & TextareaHTMLAttributes<HTMLTextAreaElement>) {
  const sinh = useId();
  const id = idProp ?? sinh;
  return (
    <FieldShell id={id} label={label} required={rest.required} hint={hint} error={error} labelAside={labelAside}>
      <textarea id={id} rows={rows} className={cn(control(error), "py-3", className)} {...aria(id, hint, error)} {...rest} />
    </FieldShell>
  );
}

export function Select({ label, hint, error, labelAside, className, id: idProp, children, ...rest }: Common & SelectHTMLAttributes<HTMLSelectElement>) {
  const sinh = useId();
  const id = idProp ?? sinh;
  return (
    <FieldShell id={id} label={label} required={rest.required} hint={hint} error={error} labelAside={labelAside}>
      <select id={id} className={cn(control(error), "h-12 pr-10", className)} {...aria(id, hint, error)} {...rest}>
        {children}
      </select>
    </FieldShell>
  );
}
