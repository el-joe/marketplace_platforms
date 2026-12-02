import { cn } from "@/src/lib/utils";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const COLUMNS = {
  1: "md:grid-cols-1",
  2: "md:grid-cols-2",
  3: "md:grid-cols-3",
} as const;

/**
 * `banner_trio`: three equal 16:9 tiles (458.67×258 at 1440). Phones get a
 * horizontal snap rail of 300×169 tiles (one tile + a 48px peek of the next).
 */
export default function BannerTrio({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "tiles");
  const tiles = mediaTiles(block, locale).slice(0, 3);
  if (tiles.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <ul
        className={cn(
          "flex snap-x snap-mandatory gap-2.5 overflow-x-auto overscroll-x-contain [scrollbar-width:none] md:grid md:gap-4 md:overflow-visible [&::-webkit-scrollbar]:hidden",
          COLUMNS[tiles.length as 1 | 2 | 3],
        )}
      >
        {tiles.map((tile) => (
          <li
            key={tile.key}
            className={cn(
              "min-w-0 shrink-0 snap-start md:w-auto",
              tiles.length === 1 ? "w-full" : "w-[300px]",
            )}
          >
            <MediaTile
              tile={tile}
              blockId={block?.id}
              scrim={false}
              className={cn(
                "@container",
                tiles.length === 3
                  ? "aspect-video"
                  : "aspect-video md:aspect-[3/1]",
              )}
              captionClassName="gap-2.5 p-4 md:p-6"
              widthClassName="max-w-[46cqw]"
              titleClassName="text-[22px] leading-[30px]"
              subtitleClassName="text-[13px] leading-5"
              sizes="(min-width: 1800px) 579px, (min-width: 768px) 33vw, 300px"
            />
          </li>
        ))}
      </ul>
    </SectionShell>
  );
}
