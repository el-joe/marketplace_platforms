"use client";
import { Fragment } from "react";
import { cn } from "@/src/lib/utils";
import { useCountdownParts } from "../helpers/use-countdown-parts";

type ChipProps = {
  /** ISO timestamp the countdown runs to. */
  endsAt: string;
  /** "Ends in" label in front of the digits. */
  label?: string;
  /** `dark` chips for light backgrounds, `light` chips for dark bands. */
  tone?: "dark" | "light";
  /** Colour override of the label (default: teal/900 on light, white on dark). */
  labelClassName?: string;
  className?: string;
};

/**
 * Compact HH : MM : SS countdown (Figma "Countdown" 45:228): chips 34 × 32,
 * radius 6, digits 16/24 semibold, gap 4 (128 × 32 in total). A days chip is
 * added while more than a day is left. Always LTR.
 */
export function CountdownChip({
  endsAt,
  label,
  tone = "dark",
  labelClassName,
  className,
}: ChipProps) {
  const { days, hours, minutes, seconds } = useCountdownParts(endsAt);
  const parts = [days ? `${days}d` : null, hours, minutes, seconds].filter(
    (part): part is string => part !== null,
  );

  return (
    <div className={cn("flex shrink-0 items-center gap-2", className)}>
      {label && (
        <span
          className={cn(
            "text-xs leading-[18px] font-semibold whitespace-nowrap",
            tone === "dark" ? "text-brand-900" : "text-white",
            labelClassName,
          )}
        >
          {label}
        </span>
      )}
      <div
        dir="ltr"
        role="timer"
        className="flex items-center gap-1 text-base leading-6 font-semibold"
      >
        {parts.map((part, index) => (
          <Fragment key={index}>
            {index > 0 && (
              <span
                aria-hidden
                className={tone === "dark" ? "text-brand-900" : "text-white"}
              >
                :
              </span>
            )}
            <span
              className={cn(
                "flex h-8 min-w-[34px] items-center justify-center rounded-[6px] tabular-nums",
                part.length > 2 && "px-1",
                tone === "dark" ? "bg-brand-900 text-white" : "bg-white text-brand-900",
              )}
            >
              {part}
            </span>
          </Fragment>
        ))}
      </div>
    </div>
  );
}

type UnitsProps = {
  endsAt: string;
  labels: { days: string; hours: string; minutes: string; seconds: string };
  className?: string;
};

/** Large timer of the countdown band: four white tiles with a unit label under each. Always LTR. */
export function CountdownUnits({ endsAt, labels, className }: UnitsProps) {
  const { daysRaw, hours, minutes, seconds } = useCountdownParts(endsAt);
  const units = [
    [daysRaw, labels.days],
    [hours, labels.hours],
    [minutes, labels.minutes],
    [seconds, labels.seconds],
  ] as const;

  return (
    <div dir="ltr" role="timer" className={cn("flex items-start gap-2 lg:gap-3", className)}>
      {units.map(([value, label]) => (
        <div key={label} className="flex flex-col items-center gap-1">
          <span className="flex size-[52px] items-center justify-center rounded-[10px] bg-white text-[22px] leading-[30px] font-bold tabular-nums text-brand-900 lg:size-16 lg:text-[32px] lg:font-extrabold">
            {value}
          </span>
          <span className="text-xs leading-[18px] font-semibold text-current">{label}</span>
        </div>
      ))}
    </div>
  );
}
