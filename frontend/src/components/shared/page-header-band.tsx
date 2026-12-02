import { cn } from "@/src/lib/utils";
import React from "react";

type Props = {
  title: React.ReactNode;
  subtitle?: React.ReactNode;
  /** Optional trailing slot (count pill, sort, actions). */
  actions?: React.ReactNode;
  /** `tinted` = brand-50 band (landing pages); `plain` = title row only. */
  variant?: "tinted" | "plain";
  className?: string;
  as?: "h1" | "h2";
};

/**
 * Storefront page header (sf-shop redesign, Figma page 13): title, optional
 * subtitle and a trailing actions slot. Presentation only.
 */
export default function PageHeaderBand({
  title,
  subtitle,
  actions,
  variant = "plain",
  className,
  as: Heading = "h1",
}: Props) {
  return (
    <div
      className={cn(
        "flex flex-wrap items-center justify-between gap-3",
        variant === "tinted" &&
          "rounded-2xl bg-brand-50 px-5 py-5 lg:px-8 lg:py-7",
        className,
      )}
    >
      <div className="flex min-w-0 flex-col gap-1">
        <Heading className="text-xl font-bold leading-tight text-light lg:text-2xl">
          {title}
        </Heading>
        {subtitle && <p className="text-sm text-gray lg:text-base">{subtitle}</p>}
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </div>
  );
}
