import Image from "next/image";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { SectionHeading } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import { TileLink } from "../primitives/tile-link";
import type { TemplateProps } from "./types";

/**
 * `banner_quad`: heading + white panel with four tiles (image, then title and
 * subtitle centred below; tile 262 high, phones 170). Tablet and phones: 2×2.
 */
export default function BannerQuad({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "tiles");
  const tiles = mediaTiles(block, locale).slice(0, 4);
  if (tiles.length === 0) return null;

  return (
    <SectionShell section={section} locale={locale}>
      <SectionHeading
        heading={sectionHeading(section, locale, t, block)}
        style={section.settings?.heading_style ?? "plain"}
        className="lg:mb-4"
      />
      <ul className="grid grid-cols-2 gap-3 rounded-[16px] bg-white p-3 lg:gap-4 lg:p-4 xl:grid-cols-4">
        {tiles.map((tile) => (
          <li key={tile.key} className="min-w-0">
            <TileLink
              blockId={block?.id}
              href={tile.href}
              isExternal={tile.isExternal}
              isPaid={tile.isPaid}
              ad={tile.ad}
              newTab={tile.newTab}
              className="group block h-[170px] md:h-[262px]"
            >
              <span className="flex h-full flex-col items-center gap-2 text-center">
                <span className="relative block min-h-0 w-full flex-1 overflow-hidden rounded-[16px] bg-gray-2">
                  <Image
                    src={tile.image}
                    alt={tile.alt}
                    fill
                    sizes="(min-width: 1800px) 430px, (min-width: 1280px) 25vw, 50vw"
                    className="object-contain transition-transform duration-500 group-hover:scale-[1.03]"
                  />
                </span>
                {tile.showCaption && tile.title && (
                  <span className="block w-full shrink-0 truncate text-sm leading-[22px] font-semibold text-[#16181e]">
                    {tile.title}
                  </span>
                )}
                {tile.showCaption && tile.subtitle && (
                  <span className="block w-full shrink-0 truncate text-xs leading-[18px] text-[#5b6275]">
                    {tile.subtitle}
                  </span>
                )}
              </span>
            </TileLink>
          </li>
        ))}
      </ul>
    </SectionShell>
  );
}
