import { cn } from "@/src/lib/utils";

type Props = {
  title: string;
  subtitle?: string;
  ctaLabel?: string;
  color?: string | null;
  /** Admin choice: left | center | right — mapped to start/center/end so RTL mirrors it. */
  position?: string | null;
  overlayOpacity?: number | null;
};

const alignment = {
  left: "items-start text-start",
  center: "items-center text-center",
  right: "items-end text-end",
} as const;

/**
 * Visible title/subtitle/CTA of a hero slide (the admin's slide text). Rendered
 * only when the admin entered a title or subtitle, over a soft gradient whose
 * strength follows the slide's overlay opacity so the text stays readable.
 */
export default function SlideCaption({
  title,
  subtitle,
  ctaLabel,
  color,
  position,
  overlayOpacity,
}: Props) {
  const align =
    alignment[(position ?? "left") as keyof typeof alignment] ?? alignment.left;
  const opacity = Math.min(0.8, Math.max(0, Number(overlayOpacity ?? 0.3)));

  return (
    <div
      className={cn(
        "pointer-events-none absolute inset-0 flex flex-col justify-end gap-1 p-4 md:justify-center md:gap-2 md:px-16 lg:px-20",
        align,
      )}
      style={{
        color: color || "#ffffff",
        background: `linear-gradient(to top, rgba(0,0,0,${opacity}), transparent 70%)`,
      }}
    >
      {title && (
        <p className="line-clamp-2 max-w-[90%] text-lg font-bold leading-tight drop-shadow-sm md:max-w-[50%] md:text-3xl xl:text-4xl">
          {title}
        </p>
      )}
      {subtitle && (
        <p className="line-clamp-2 max-w-[90%] text-xs font-medium opacity-90 drop-shadow-sm md:max-w-[50%] md:text-base xl:text-lg">
          {subtitle}
        </p>
      )}
      {ctaLabel && (
        <span className="mt-1 inline-block rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-gray-900 shadow-e1 md:mt-3 md:px-6 md:py-2.5 md:text-sm">
          {ctaLabel}
        </span>
      )}
    </div>
  );
}
