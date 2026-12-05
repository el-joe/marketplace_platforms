import type { ReactNode } from "react";
import { cn } from "@/src/lib/utils";
import { isLightColor, safeHex } from "../helpers/color";
import type { TileData } from "../helpers/template-data";
import { ArtImage } from "./art-image";
import { TileLink } from "./tile-link";

type Props = {
  tile: TileData;
  blockId?: string | null;
  /** Box of the tile: aspect ratio / height / grid span. */
  className?: string;
  sizes: string;
  priority?: boolean;
  /** Text colour when the item has none ("light" = white text on dark artwork). */
  defaultText?: "light" | "dark";
  /** Caption placement when the item has none, e.g. "left", "top-left", "bottom-left". */
  defaultPosition?: string;
  titleClassName?: string;
  subtitleClassName?: string;
  /** Extra classes of the caption box (padding, max width). */
  captionClassName?: string;
  /** Which caption parts show: mobile tiles are often title-only. */
  subtitle?: "always" | "desktop" | "never";
  cta?: "always" | "desktop" | "never";
  /** CTA pill on dark artwork: yellow (hero / big tile) or white (small tiles). */
  ctaTone?: "yellow" | "white";
  ctaSize?: "md" | "lg";
  imageClassName?: string;
  /**
   * Gradient behind the caption. The default artwork leaves its text side
   * empty, so the banner / tile templates switch it off (as designed).
   */
  scrim?: boolean;
  /** Max width of the title and subtitle (the caption column), e.g. "max-w-[211px]". */
  widthClassName?: string;
  /** Eyebrow chip visibility (same values as `subtitle`). */
  badge?: "always" | "desktop" | "never";
  /** Extra layer drawn over the tile (e.g. the "Sponsored" chip of a placement banner). */
  children?: ReactNode;
};

const HORIZONTAL = {
  start: "items-start text-start",
  center: "items-center text-center",
  end: "items-end text-end",
} as const;

const VERTICAL = {
  top: "justify-start",
  middle: "justify-center",
  bottom: "justify-end",
} as const;

/**
 * "bottom-left" / "center" / "top-right" → flex alignment (left/right are
 * start/end, so RTL mirrors). A part the value does not name ("left" has no
 * vertical side) comes from `fallback`, the template's own default.
 */
export function captionAlignment(
  position: string | null | undefined,
  fallback = "left",
) {
  const read = (value: string) => ({
    horizontal: value.includes("right")
      ? ("end" as const)
      : value.includes("left")
        ? ("start" as const)
        : /(^|-)center$/.test(value)
          ? ("center" as const)
          : null,
    vertical: value.startsWith("top")
      ? ("top" as const)
      : value.startsWith("bottom")
        ? ("bottom" as const)
        : value.startsWith("middle") || value.startsWith("center-")
          ? ("middle" as const)
          : null,
  });
  const own = read((position ?? "").toLowerCase());
  const base = read(fallback.toLowerCase());
  return {
    horizontal: own.horizontal ?? base.horizontal ?? "start",
    vertical: own.vertical ?? base.vertical ?? "middle",
  } as const;
}

const SHOW = {
  always: "",
  desktop: "max-md:hidden",
  never: "hidden",
} as const;

/** CTA pill: 8×16 Body Strong, or the large 12×24 H3 pill from tablet up. */
const CTA_SIZE = {
  md: "px-4 py-2 text-sm leading-[22px]",
  lg: "px-4 py-2 text-sm leading-[22px] md:px-6 md:py-3 md:text-base md:leading-6",
} as const;

/**
 * Image tile with an optional overlay caption (eyebrow chip, title, subtitle,
 * CTA pill) honouring the item's text colour / position / overlay switch.
 */
export function MediaTile({
  tile,
  blockId,
  className,
  sizes,
  priority,
  defaultText = "light",
  defaultPosition = "left",
  titleClassName = "text-lg leading-[26px] lg:text-[22px] lg:leading-[30px]",
  subtitleClassName = "text-xs leading-[18px] lg:text-[13px] lg:leading-5",
  captionClassName = "p-4 lg:p-6",
  subtitle = "always",
  cta = "always",
  ctaTone = "white",
  ctaSize = "md",
  imageClassName,
  scrim = true,
  widthClassName,
  badge = "always",
  children,
}: Props) {
  const color = safeHex(tile.textColor);
  const lightText = color ? isLightColor(color) : defaultText === "light";
  const { horizontal, vertical } = captionAlignment(
    tile.textPosition,
    defaultPosition,
  );
  const hasCaption =
    tile.showCaption &&
    !!(tile.title || tile.subtitle || tile.badge || tile.cta);

  return (
    <TileLink
      blockId={blockId}
      href={tile.href}
      isExternal={tile.isExternal}
      isPaid={tile.isPaid}
      ad={tile.ad}
      newTab={tile.newTab}
      className={cn(
        "group block overflow-hidden rounded-[16px] bg-gray-2",
        className,
      )}
    >
      <ArtImage
        desktop={tile.image}
        mobile={tile.mobileImage}
        alt={hasCaption ? "" : tile.alt}
        sizes={sizes}
        priority={priority}
        className={cn(
          "object-contain object-[right_center] transition-transform duration-500 group-hover:scale-[1.03] rtl:object-[left_center]",
          imageClassName,
        )}
      />
      {hasCaption && (
        <>
          {/* Keeps the caption readable on any artwork (opt-out: `scrim={false}`). */}
          {scrim && (
            <span
              aria-hidden
              className={cn(
                "pointer-events-none absolute inset-0",
                horizontal === "center"
                  ? lightText
                    ? "bg-black/25"
                    : "bg-white/25"
                  : cn(
                      horizontal === "start"
                        ? "bg-linear-to-r rtl:bg-linear-to-l"
                        : "bg-linear-to-l rtl:bg-linear-to-r",
                      lightText
                        ? "from-black/35 via-black/10 via-45% to-transparent to-70%"
                        : "from-white/35 via-white/10 via-45% to-transparent to-70%",
                    ),
              )}
            />
          )}
          <span
            className={cn(
              "absolute inset-0 flex flex-col gap-1.5 lg:gap-2.5",
              HORIZONTAL[horizontal],
              VERTICAL[vertical],
              captionClassName,
            )}
            style={{
              color: color ?? (lightText ? "#ffffff" : "var(--brand-900)"),
            }}
          >
            {tile.badge && badge !== "never" && (
              <span
                className={cn(
                  "max-w-full shrink-0 truncate rounded-[6px] px-2.5 py-1 text-xs leading-[18px] font-semibold",
                  lightText
                    ? "bg-yellow text-brand-900"
                    : "bg-brand-800 text-white",
                  SHOW[badge],
                )}
              >
                {tile.badge}
              </span>
            )}
            {tile.title && (
              <span
                className={cn(
                  "line-clamp-2 shrink-0 font-bold",
                  widthClassName ??
                    (horizontal === "center" ? "max-w-[90%]" : "max-w-[62%]"),
                  titleClassName,
                )}
              >
                {tile.title}
              </span>
            )}
            {tile.subtitle && subtitle !== "never" && (
              <span
                className={cn(
                  "line-clamp-2 shrink-0",
                  widthClassName ??
                    (horizontal === "center" ? "max-w-[90%]" : "max-w-[58%]"),
                  subtitleClassName,
                  SHOW[subtitle],
                )}
              >
                {tile.subtitle}
              </span>
            )}
            {tile.cta && cta !== "never" && (
              <span
                className={cn(
                  "w-fit shrink-0 rounded-full font-semibold",
                  CTA_SIZE[ctaSize],
                  lightText
                    ? ctaTone === "yellow"
                      ? "bg-yellow text-brand-900"
                      : "bg-white text-brand-800"
                    : "bg-brand-900 text-white",
                  "inline-block",
                  SHOW[cta],
                )}
              >
                {tile.cta}
              </span>
            )}
          </span>
        </>
      )}
      {children}
    </TileLink>
  );
}
