import { pickLocalized } from "../helpers/pick-localized";
import {
  heroOptions,
  heroSlides,
  promoTiles,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { HeroCarousel } from "../primitives/hero-carousel";
import { QuadCard } from "../primitives/quad-card";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const CARD_SLOTS = ["card_1", "card_2", "card_3", "card_4"] as const;

/**
 * `hero_cards_overlay`: tall hero (480) fading into the page, four white 2×2
 * cards overlapping its bottom edge. Tablet: cards 2×2 below the hero. Phones:
 * hero, then the cards in a horizontal scroll.
 */
export default function HeroCardsOverlay({
  section,
  locale,
  t,
  isFirst,
}: TemplateProps) {
  const sliderBlock = slotOf(section, "slider");
  const slides = heroSlides(sliderBlock, locale);
  const cards = CARD_SLOTS.flatMap((key) => {
    const block = slotOf(section, key);
    const tiles = promoTiles(block, locale);
    if (!block || tiles.length === 0) return [];
    return [
      {
        block,
        tiles,
        title: pickLocalized(block.title, locale),
        linkLabel:
          pickLocalized(
            { en: block.config?.cta_label_en, ar: block.config?.cta_label_ar },
            locale,
          ) || t("seeMore"),
        linkHref: block.config?.cta_url || null,
      },
    ];
  });
  if (slides.length === 0 && cards.length === 0) return null;
  const overlap = slides.length > 0 && cards.length > 0;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      {sliderBlock && slides.length > 0 && (
        <div className="relative">
          <HeroCarousel
            blockId={sliderBlock.id}
            slides={slides}
            variant={overlap ? "tall" : "full"}
            priority={isFirst}
            {...heroOptions(sliderBlock)}
            slideClassName="h-[300px] md:h-[380px] xl:h-[480px]"
            dotsClassName={overlap ? "xl:hidden" : undefined}
            // the cards cover the lower part: arrows sit in the free upper band
            arrowClassName={overlap ? "top-1/2 xl:top-[150px]" : undefined}
            sizes="(min-width: 1800px) 1768px, calc(100vw - 32px)"
          />
          {overlap && (
            // Fade to the page colour so the cards read as sitting on the hero.
            <div
              aria-hidden
              className="pointer-events-none absolute inset-x-0 bottom-0 z-[2] hidden h-[200px] bg-linear-to-b from-transparent to-gray-2 xl:block"
            />
          )}
        </div>
      )}
      {cards.length > 0 && (
        <div className="flow-root">
          <ul
            className={
              "relative z-[3] -mb-1 flex snap-x snap-mandatory gap-2.5 overflow-x-auto overscroll-x-contain pb-1 [scrollbar-width:none] md:mb-0 md:grid md:pb-0 md:grid-cols-2 md:gap-4 md:overflow-visible xl:grid-cols-4 [&::-webkit-scrollbar]:hidden " +
              (overlap
                ? "mt-3 md:mt-4 xl:-mt-[180px] xl:px-6"
                : slides.length > 0
                  ? "mt-4"
                  : "")
            }
          >
            {cards.map((card) => (
              <li
                key={card.block.id}
                className={
                  "h-[320px] w-[240px] min-w-0 shrink-0 snap-start md:w-auto " +
                  (overlap ? "md:h-[420px] xl:h-[400px]" : "md:h-[420px]")
                }
              >
                <QuadCard
                  blockId={card.block.id}
                  title={card.title}
                  tiles={card.tiles}
                  linkLabel={card.linkLabel}
                  linkHref={card.linkHref}
                />
              </li>
            ))}
          </ul>
        </div>
      )}
    </SectionShell>
  );
}
