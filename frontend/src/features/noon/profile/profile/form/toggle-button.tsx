"use client";

import { cn } from "@/src/lib/utils";

export default function ToggleButton({
  active,
  onClick,
  children,
  role,
}: {
  active: boolean;
  onClick: () => void;
  children: React.ReactNode;
  /** "radio" inside a radiogroup; otherwise a pressed/unpressed toggle. */
  role?: "radio";
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      role={role}
      aria-checked={role === "radio" ? active : undefined}
      aria-pressed={role === "radio" ? undefined : active}
      className={cn(
        "h-11 px-4 rounded-[10px] border flex items-center gap-2 text-sm font-medium cursor-pointer transition-colors",
        active
          ? "border-brand-600 text-brand-700 bg-brand-50"
          : "border-gray-borders text-primary hover:border-brand-300",
      )}
    >
      {children}
    </button>
  );
}
