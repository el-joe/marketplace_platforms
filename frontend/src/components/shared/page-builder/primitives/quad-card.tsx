import Image from "next/image";
import { cn } from "@/src/lib/utils";
import type { TileData } from "../helpers/template-data";
import { PbLink } from "./pb-link";
import { TileLink } from "./tile-link";

type Props = {
  blockId: string;
  title: string;
  /** Up to four image tiles (2×2). */
  tiles: TileData[];
  linkLabel: string;
  linkHref: string | null;
  className?: string;
};

/**
 * White card: title, 2×2 labelled images and a "See more" link (Amazon-style).
 * It fills its parent, which sets the size (340×420 desktop, 240×320 phones);
 * the images take whatever height the title and link leave.
 */
export function QuadCard({
  blockId,
  title,
  tiles,
  linkLabel,
  linkHref,
  className,
}: Props) {
  return (
    <div
      className={cn(
        "flex h-full flex-col gap-3 rounded-[12px] bg-white p-4 shadow-e1",
        className,
      )}
    >
      {title && (
        <h3 className="shrink-0 truncate text-lg leading-[26px] font-bold text-[#16181e]">
          {title}
        </h3>
      )}
      <div className="grid min-h-0 flex-1 grid-cols-2 grid-rows-2 gap-2.5">
        {tiles.slice(0, 4).map((tile) => (
          <TileLink
            key={tile.key}
            blockId={blockId}
            href={tile.href}
            isExternal={tile.isExternal}
            isPaid={tile.isPaid}
            ad={tile.ad}
            className="group block min-h-0 min-w-0"
          >
            <span className="flex h-full flex-col gap-1">
              <span className="relative block min-h-0 flex-1 overflow-hidden rounded-[8px] bg-gray-2">
                <Image
                  src={tile.image}
                  alt={tile.alt}
                  fill
                  sizes="(min-width: 1280px) 11vw, (min-width: 768px) 22vw, 110px"
                  className="object-contain transition-transform duration-300 group-hover:scale-105"
                />
              </span>
              {tile.title && (
                <span className="block shrink-0 truncate text-xs leading-[18px] text-[#5b6275]">
                  {tile.title}
                </span>
              )}
            </span>
          </TileLink>
        ))}
      </div>
      {linkHref && (
        <PbLink
          href={linkHref}
          className="w-fit shrink-0 text-sm leading-[22px] font-semibold text-brand-700 hover:underline"
        >
          {linkLabel}
        </PbLink>
      )}
    </div>
  );
}
