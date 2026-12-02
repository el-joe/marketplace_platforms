import { ChevronRight, Zap } from "lucide-react";
import { cn } from "@/src/lib/utils";
import type { HeadingData } from "../helpers/template-data";
import { PbLink } from "./pb-link";

type Props = {
  heading: HeadingData;
  style?: "plain" | "ribbon";
  /** `dark`: the heading sits on a dark band (white text, white pill). */
  tone?: "light" | "dark";
  /** Hide the "View all" pill even when the section has a link. */
  hideCta?: boolean;
  /**
   * Space under the heading: `normal` 12 desktop / 10 phones (panels, rails),
   * `wide` 16 / 12 (banner-type bodies), `none` when the parent sets the gap.
   */
  gap?: "normal" | "wide" | "none";
  /** Keep the subtitle on phones too (hidden there by default, as in the design). */
  subtitleOnMobile?: boolean;
  className?: string;
};

const GAP = {
  normal: "mb-2.5 lg:mb-3",
  wide: "mb-3 lg:mb-4",
  none: "",
} as const;

/** Pill 38 high: 8 / 14 / 10 padding, Body Strong 14/22, 16 chevron, 2 gap. */
const PILL =
  "inline-flex shrink-0 items-center gap-0.5 rounded-full py-2 ps-3.5 pe-2.5 text-sm leading-[22px] font-semibold transition";

export function ViewAllPill({
  href,
  label,
  variant = "tint",
  className,
}: {
  href: string | null;
  label: string;
  variant?: "tint" | "outline" | "white";
  className?: string;
}) {
  if (!href) return null;
  return (
    <PbLink
      href={href}
      className={cn(
        PILL,
        variant === "tint" && "bg-brand-50 text-brand-700 hover:bg-brand-100",
        variant === "outline" &&
          "bg-white text-brand-700 shadow-[inset_0_0_0_1px_#d3d6df] hover:bg-brand-50",
        variant === "white" && "bg-white text-brand-800 hover:bg-brand-50",
        className,
      )}
    >
      {label}
      <ChevronRight className="size-4 rtl:rotate-180" aria-hidden />
    </PbLink>
  );
}

/** Section heading: plain (title + subtitle) or the ribbon flag on a rule. Renders nothing without a title. */
export function SectionHeading({
  heading,
  style = "plain",
  tone = "light",
  hideCta,
  gap = "normal",
  subtitleOnMobile,
  className,
}: Props) {
  const { title, subtitle, ctaLabel, ctaHref } = heading;
  if (!title) return null;
  const cta = hideCta ? null : ctaHref;

  if (style === "ribbon") {
    return (
      <div
        className={cn(
          "flex items-end justify-between gap-3 border-b-2 border-(--pb-accent,var(--brand-800)) pb-2",
          GAP[gap],
          className,
        )}
      >
        <h2 className="flex h-11 min-w-0 text-lg leading-[26px] font-bold text-white">
          <span className="flex min-w-0 items-center gap-2 rounded-s-[10px] bg-(--pb-accent,var(--brand-800)) ps-4 pe-[18px]">
            <Zap className="size-[18px] shrink-0 fill-yellow text-yellow" aria-hidden />
            <span className="truncate">{title}</span>
          </span>
          {/* notched tail, 22 wide, flush to the flag */}
          <span
            aria-hidden
            className="-ms-px w-[23px] shrink-0 bg-(--pb-accent,var(--brand-800)) [clip-path:polygon(0_0,100%_0,calc(100%_-_9px)_50%,100%_100%,0_100%)] rtl:[clip-path:polygon(0_0,100%_0,100%_100%,0_100%,9px_50%)]"
          />
        </h2>
        <ViewAllPill href={cta} label={ctaLabel} variant="outline" />
      </div>
    );
  }

  return (
    <div className={cn("flex items-center justify-between gap-3", GAP[gap], className)}>
      <div className="flex min-w-0 flex-col gap-0.5">
        <h2
          className={cn(
            "text-lg leading-[26px] font-bold lg:text-[22px] lg:leading-[30px]",
            tone === "dark" ? "text-white" : "text-[#16181e]",
          )}
        >
          {title}
        </h2>
        {subtitle && (
          <p
            className={cn(
              "text-[13px] leading-5",
              !subtitleOnMobile && "max-lg:hidden",
              tone === "dark" ? "text-brand-100" : "text-[#5b6275]",
            )}
          >
            {subtitle}
          </p>
        )}
      </div>
      <ViewAllPill
        href={cta}
        label={ctaLabel}
        variant={tone === "dark" ? "white" : "tint"}
      />
    </div>
  );
}
