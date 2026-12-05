import Image from "next/image";
import { ChevronRight } from "lucide-react";
import { cn } from "@/src/lib/utils";
import type { TileData } from "../helpers/template-data";
import { TileLink } from "./tile-link";

/** Tint of a promo tile by its position in a 2×2 group: yellow/50, teal/50, amber/100, teal/50. */
const TINTS = ["bg-[#fff6db]", "bg-brand-50", "bg-[#fef3c7]", "bg-brand-50"] as const;

type Props = {
  tile: TileData;
  blockId: string;
  index: number;
  /** `stacked`: text above the image. `row`: text at the start, 170-wide image flush to the end. */
  layout?: "stacked" | "row";
  /** "Shop now" line of the row layout. */
  linkLabel?: string;
  /** Background class overriding the tint picked by `index`. */
  tint?: string;
  sizes: string;
  className?: string;
};

/** Tinted promo tile (Figma "Promo Tile" 45:306 / promo-wide): title, coral offer line and the product image. */
export function PromoTile({
  tile,
  blockId,
  index,
  layout = "stacked",
  linkLabel,
  tint = TINTS[index % TINTS.length],
  sizes,
  className,
}: Props) {
  if (layout === "row") {
    return (
      <TileLink
        blockId={blockId}
        href={tile.href}
        isExternal={tile.isExternal}
        isPaid={tile.isPaid}
        ad={tile.ad}
        className={cn("group block overflow-hidden rounded-[12px]", tint, className)}
      >
        <span className="flex h-full items-center gap-3 ps-4">
          <span className="flex min-w-0 flex-1 flex-col gap-1">
            <span className="truncate text-base leading-6 font-semibold text-[#16181e]">
              {tile.title}
            </span>
            {tile.subtitle && (
              <span className="truncate text-xs leading-[18px] font-semibold text-orange">
                {tile.subtitle}
              </span>
            )}
            {linkLabel && tile.href && (
              <span className="inline-flex items-center gap-0.5 pt-1.5 text-xs leading-[18px] font-semibold text-brand-700">
                {linkLabel}
                <ChevronRight className="size-3.5 rtl:rotate-180" aria-hidden />
              </span>
            )}
          </span>
          <span className="relative block h-full w-[170px] shrink-0 self-stretch overflow-hidden">
            <Image
              src={tile.image}
              alt={tile.alt}
              fill
              sizes={sizes}
              className="object-contain transition-transform duration-300 group-hover:scale-105"
            />
          </span>
        </span>
      </TileLink>
    );
  }

  return (
    <TileLink
      blockId={blockId}
      href={tile.href}
      isExternal={tile.isExternal}
      isPaid={tile.isPaid}
      ad={tile.ad}
      className={cn("group block overflow-hidden rounded-[12px]", tint, className)}
    >
      <span className="flex h-full flex-col gap-0.5 px-3 pt-3">
        <span className="truncate text-sm leading-[22px] font-semibold text-[#16181e]">
          {tile.title}
        </span>
        {tile.subtitle && (
          <span className="truncate text-xs leading-[18px] font-semibold text-orange">
            {tile.subtitle}
          </span>
        )}
        <span className="relative block min-h-0 flex-1 overflow-hidden rounded-t-[8px]">
          <Image
            src={tile.image}
            alt={tile.alt}
            fill
            sizes={sizes}
            className="object-contain transition-transform duration-300 group-hover:scale-105"
          />
        </span>
      </span>
    </TileLink>
  );
}
