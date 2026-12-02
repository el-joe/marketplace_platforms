import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { promoTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { QuadCard } from "../primitives/quad-card";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const CARD_SLOTS = ["card_1", "card_2", "card_3", "card_4"] as const;
const COLUMNS = {
  1: "xl:grid-cols-1",
  2: "xl:grid-cols-2",
  3: "xl:grid-cols-3",
  4: "xl:grid-cols-4",
} as const;

/**
 * `category_quad_cards`: four white cards, each a title, 2×2 images and a "See
 * more" link (340×420 at 1440). Tablet: 2×2. Phones: horizontal rail of
 * 240×320 cards (one card + a 108px peek of the next).
 */
export default function CategoryQuadCards({
  section,
  locale,
  t,
}: TemplateProps) {
  const cards = CARD_SLOTS.flatMap((key) => {
    const block = slotOf(section, key);
    const tiles = promoTiles(block, locale);
    return block && tiles.length > 0 ? [{ block, tiles }] : [];
  });
  if (cards.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      {/* flow-root keeps the rail's shadow allowance (pb-1 / -mb-1) out of the section height */}
      <div className="flow-root">
        <ul
          className={cn(
            "-mb-1 flex snap-x snap-mandatory gap-2.5 overflow-x-auto overscroll-x-contain pb-1 [scrollbar-width:none] md:mb-0 md:grid md:grid-cols-2 md:gap-4 md:overflow-visible md:pb-0 [&::-webkit-scrollbar]:hidden",
            COLUMNS[cards.length as 1 | 2 | 3 | 4],
          )}
        >
          {cards.map(({ block, tiles }) => (
            <li
              key={block.id}
              className="h-[320px] w-[240px] min-w-0 shrink-0 snap-start md:h-[420px] md:w-auto"
            >
              <QuadCard
                blockId={block.id}
                title={pickLocalized(block.title, locale)}
                tiles={tiles}
                linkLabel={
                  pickLocalized(
                    {
                      en: block.config?.cta_label_en,
                      ar: block.config?.cta_label_ar,
                    },
                    locale,
                  ) || t("seeMore")
                }
                linkHref={block.config?.cta_url || null}
              />
            </li>
          ))}
        </ul>
      </div>
    </SectionShell>
  );
}
