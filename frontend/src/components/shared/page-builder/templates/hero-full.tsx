import { heroOptions, heroSlides, sectionHeading, slotOf } from "../helpers/template-data";
import { HeroCarousel } from "../primitives/hero-carousel";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `hero_full`: one slider across the container (1408×440); phones get square slides in a peek carousel. */
export default function HeroFull({ section, locale, t, isFirst }: TemplateProps) {
  const block = slotOf(section, "slider");
  const slides = heroSlides(block, locale);
  if (!block || slides.length === 0) return null;

  return (
    <SectionShell section={section} locale={locale} heading={sectionHeading(section, locale, t)}>
      <HeroCarousel
        blockId={block.id}
        slides={slides}
        variant="full"
        peek
        priority={isFirst}
        {...heroOptions(block)}
        slideClassName="aspect-square md:aspect-auto md:h-[340px] xl:h-[440px]"
        sizes="(min-width: 1800px) 1768px, (min-width: 768px) calc(100vw - 32px), calc(100vw - 64px)"
      />
    </SectionShell>
  );
}
