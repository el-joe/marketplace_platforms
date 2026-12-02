import type { ReactNode } from "react";
import { cn } from "@/src/lib/utils";

export type StatusTone =
  | "success"
  | "warning"
  | "danger"
  | "info"
  | "neutral"
  | "brand";

const TONES: Record<StatusTone, string> = {
  success: "bg-emerald-50 text-emerald-700",
  warning: "bg-amber-50 text-amber-700",
  danger: "bg-red-50 text-red-700",
  info: "bg-sky-50 text-sky-700",
  neutral: "bg-gray-2 text-light",
  brand: "bg-brand-50 text-brand-700",
};

const DOTS: Record<StatusTone, string> = {
  success: "bg-emerald-500",
  warning: "bg-amber-500",
  danger: "bg-red-500",
  info: "bg-sky-500",
  neutral: "bg-gray",
  brand: "bg-brand-600",
};

/** Status badge: dot + label, semantic colours (never teal for status). */
export default function StatusBadge({
  tone = "neutral",
  children,
  className,
}: {
  tone?: StatusTone;
  children: ReactNode;
  className?: string;
}) {
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold",
        TONES[tone],
        className,
      )}
    >
      <span className={cn("size-1.5 rounded-full", DOTS[tone])} aria-hidden="true" />
      {children}
    </span>
  );
}

/** Maps the existing `<Badge variant>` colour names used by account lists to a status tone. */
export function toneFromVariant(variant?: string | null): StatusTone {
  switch (variant) {
    case "green":
      return "success";
    case "yellow":
    case "orange":
      return "warning";
    case "red":
      return "danger";
    case "blue":
      return "info";
    default:
      return "neutral";
  }
}
