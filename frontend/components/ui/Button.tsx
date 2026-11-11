import Link from "next/link";
import type { ButtonHTMLAttributes, ComponentProps, ReactNode } from "react";
import { cn } from "./cn";
import { Spinner } from "./Spinner";

/** 05 §3 — primary (teal) · secondary (viền) · accent (orange, tiền/cọc) · danger (rose) · ghost. */
export type ButtonVariant = "primary" | "secondary" | "accent" | "danger" | "dangerSoft" | "ghost";
export type ButtonSize = "md" | "sm" | "lg";

const VARIANT: Record<ButtonVariant, string> = {
  primary: "bg-teal-600 text-white hover:bg-teal-700 shadow-sm",
  secondary: "border-2 border-slate-200 bg-white text-slate-800 hover:border-teal-600 hover:text-teal-700",
  accent: "bg-orange-600 text-white hover:bg-orange-700 shadow-sm",
  danger: "bg-rose-600 text-white hover:bg-rose-700 shadow-sm",
  dangerSoft: "border-2 border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100",
  ghost: "text-slate-700 hover:bg-slate-100",
};

const SIZE: Record<ButtonSize, string> = {
  sm: "h-10 px-4 text-sm",
  md: "h-12 px-6 text-base",
  lg: "h-14 px-8 text-lg",
};

export function buttonClass(variant: ButtonVariant = "primary", size: ButtonSize = "md", className?: string) {
  return cn(
    "inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition-all duration-200",
    "disabled:cursor-not-allowed disabled:opacity-60",
    VARIANT[variant],
    SIZE[size],
    className,
  );
}

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  size?: ButtonSize;
  /** Đang xử lý → spinner + `loadingText` + disabled (chống bấm 2 lần). */
  loading?: boolean;
  loadingText?: string;
  icon?: ReactNode;
}

export function Button({ variant, size, loading, loadingText, icon, className, children, disabled, type = "button", ...rest }: ButtonProps) {
  return (
    <button type={type} className={buttonClass(variant, size, className)} disabled={disabled || loading} aria-busy={loading || undefined} {...rest}>
      {loading ? <Spinner /> : icon}
      {loading && loadingText ? loadingText : children}
    </button>
  );
}

type LinkButtonProps = ComponentProps<typeof Link> & { variant?: ButtonVariant; size?: ButtonSize; icon?: ReactNode };

export function LinkButton({ variant, size, icon, className, children, ...rest }: LinkButtonProps) {
  return (
    <Link className={buttonClass(variant, size, className)} {...rest}>
      {icon}
      {children}
    </Link>
  );
}
