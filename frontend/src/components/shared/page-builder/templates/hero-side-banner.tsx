import { cn } from "@/src/lib/utils";
import {
  bannerTile,
  heroOptions,
  heroSlides,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { HeroCarousel } from "../primitives/hero-carousel";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `hero_side_banner`: slider + banner split 2fr / 1fr (928 + 464 at 1440), same
 * height (400). Tablet keeps the split; phones stack the square slider over a
 * 358×170 banner.
 */
export default function HeroSideBanner({
  section,
  locale,
  t,
  isFirst,
}: TemplateProps) {
  const sliderBlock = slotOf(section, "slider");
  const bannerBlock = slotOf(section, "banner");
  const slides = heroSlides(sliderBlock, locale);
  const banner = bannerTile(bannerBlock, locale);
  if (slides.length === 0 && !banner) return null;
  const both = slides.length > 0 && !!banner;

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
        {banner && (
          <MediaTile
            tile={banner}
            blockId={bannerBlock?.id}
            priority={isFirst && slides.length === 0}
            defaultText="dark"
            defaultPosition={both ? "top-left" : "left"}
            scrim={false}
            className={cn(
              "aspect-[358/170] min-w-0 md:aspect-auto",
              both ? "md:h-[320px] xl:h-[400px]" : "md:h-[240px]",
            )}
            captionClassName="gap-2.5 p-6 max-md:justify-center"
            widthClassName="max-w-[150px] md:max-w-[230px]"
            titleClassName="text-lg leading-[26px] md:text-[22px] md:leading-[30px]"
            subtitleClassName="text-[13px] leading-5"
            subtitle="desktop"
            imageClassName="object-[right_bottom] rtl:object-[left_bottom]"
            sizes={
              both
                ? "(min-width: 1800px) 584px, (min-width: 768px) 33vw, calc(100vw - 32px)"
                : "(min-width: 1800px) 1768px, calc(100vw - 32px)"
            }
          />
        )}
      </div>
    </SectionShell>
  );
}
