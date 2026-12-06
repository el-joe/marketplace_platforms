import Image from "next/image";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { Rail } from "../primitives/rail";
import { SectionHeading } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import { TileLink } from "../primitives/tile-link";
import type { TemplateProps } from "./types";

/**
 * `image_carousel`: titled rail of square image tiles with a label and a coral
 * sub-label (tile 214 high, phones 104×150). Desktop shows 8, phones 3.2.
 */
export default function ImageCarousel({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "images");
  const tiles = mediaTiles(block, locale);
  if (tiles.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);

  return (
    <SectionShell section={section} locale={locale}>
      <SectionHeading
        heading={heading}
        style={section.settings?.heading_style ?? "plain"}
        className="lg:mb-4"
      />
      <Rail
        aria-label={heading.title || undefined}
        className="gap-2.5 lg:gap-4"
        arrowClassName="top-[calc((100%-56px)/2)]"
      >
        {tiles.map((tile) => (
          <li
            key={tile.key}
            className="w-[104px] shrink-0 snap-start md:w-[calc((100%-50px)/6)] lg:w-[calc((100%-80px)/6)] xl:w-[calc((100%-112px)/8)]"
          >
            <TileLink
              blockId={block?.id}
              href={tile.href}
              isExternal={tile.isExternal}
              isPaid={tile.isPaid}
              ad={tile.ad}
              newTab={tile.newTab}
              className="group block h-[150px] md:h-[214px]"
            >
              <span className="flex h-full flex-col items-center gap-2 text-center">
                <span className="relative block min-h-0 w-full flex-1 overflow-hidden rounded-[16px] bg-gray-2">
                  <Image
                    src={tile.image}
                    alt={tile.alt}
                    fill
                    sizes="(min-width: 1280px) 12vw, (min-width: 768px) 16vw, 104px"
                    className="object-contain transition-transform duration-500 group-hover:scale-105"
                  />
                </span>
                {tile.title && (
                  <span className="block w-full shrink-0 truncate text-sm leading-[22px] font-semibold text-[#16181e]">
                    {tile.title}
                  </span>
                )}
                {tile.subtitle && (
                  <span className="block w-full shrink-0 truncate text-xs leading-[18px] text-orange">
                    {tile.subtitle}
                  </span>
                )}
              </span>
            </TileLink>
          </li>
        ))}
      </Rail>
    </SectionShell>
  );
}
