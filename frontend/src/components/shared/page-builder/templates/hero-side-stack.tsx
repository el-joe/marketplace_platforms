import { cn } from "@/src/lib/utils";
import {
  heroOptions,
  heroSlides,
  mediaTiles,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { HeroCarousel } from "../primitives/hero-carousel";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `hero_side_stack`: slider (2fr, 928×400 at 1440) + a column of two stacked
 * tiles (1fr, 464×192 each). Phones: slider, then the two tiles side by side
 * (173×110, title only).
 */
export default function HeroSideStack({
  section,
  locale,
  t,
  isFirst,
}: TemplateProps) {
  const sliderBlock = slotOf(section, "slider");
  const tilesBlock = slotOf(section, "tiles");
  const slides = heroSlides(sliderBlock, locale);
  const tiles = mediaTiles(tilesBlock, locale).slice(0, 2);
  if (slides.length === 0 && tiles.length === 0) return null;
  const both = slides.length > 0 && tiles.length > 0;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <div
        className={cn("grid gap-3 md:gap-4", both && "md:grid-cols-[2fr_1fr]")}
      >
        {sliderBlock && slides.length > 0 && (
          <div className="min-w-0">
            <HeroCarousel
              blockId={sliderBlock.id}
              slides={slides}
              variant={both ? "side" : "full"}
              priority={isFirst}
              {...heroOptions(sliderBlock)}
              slideClassName="aspect-square md:aspect-auto md:h-[320px] xl:h-[400px]"
              sizes={
                both
                  ? "(min-width: 1800px) 1168px, (min-width: 768px) 66vw, calc(100vw - 32px)"
                  : "(min-width: 1800px) 1768px, calc(100vw - 32px)"
              }
            />
          </div>
        )}
        {tiles.length > 0 && (
          <div
            className={cn(
              "grid min-w-0 grid-cols-2 gap-3 md:gap-4",
              both ? "md:grid-cols-1" : "md:grid-cols-2",
            )}
          >
            {tiles.map((tile) => (
              <MediaTile
                key={tile.key}
                tile={tile}
                blockId={tilesBlock?.id}
                scrim={false}
                className={cn(
                  "@container h-[110px] min-w-0",
                  both ? "md:h-[152px] xl:h-[192px]" : "md:h-[192px]",
                  tiles.length === 1 && "col-span-2 md:col-span-1",
                )}
                captionClassName="gap-2.5 p-3 md:p-5"
                widthClassName="max-w-[46cqw]"
                titleClassName="text-sm leading-[22px] font-semibold md:text-lg md:leading-[26px] md:font-bold xl:text-[22px] xl:leading-[30px]"
                subtitleClassName="text-[13px] leading-5"
                subtitle="desktop"
                cta="desktop"
                badge="desktop"
                sizes="(min-width: 1800px) 584px, (min-width: 768px) 33vw, 50vw"
              />
            ))}
          </div>
        )}
      </div>
    </SectionShell>
  );
}
