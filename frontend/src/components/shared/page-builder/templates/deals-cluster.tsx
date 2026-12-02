import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import {
  flag,
  isUpcoming,
  blockEndsAt,
  promoTiles,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { CountdownChip } from "../primitives/countdown-chip";
import { DealCard } from "../primitives/deal-card";
import { PbLink } from "../primitives/pb-link";
import { PromoTile } from "../primitives/promo-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const PANEL = "flex min-w-0 flex-col gap-3 rounded-[16px] p-3 lg:p-4";
/** Panel header: 36 high, title H2 18/26. */
const PANEL_HEAD = "flex h-9 shrink-0 items-center justify-between gap-2";
const PANEL_TITLE = "truncate text-lg leading-[26px] font-bold";
const COLUMNS = { 1: "", 2: "xl:grid-cols-2", 3: "xl:grid-cols-3" } as const;
/** Top-picks tints by position: teal/100, yellow/50. */
const RIGHT_TINTS = ["bg-brand-100", "bg-[#fff6db]"] as const;

/**
 * `deals_cluster`: three equal panels — 2×2 promo tiles (white), mega deals
 * with a countdown (yellow), two horizontal promo tiles (white). Tablet: the
 * deals panel takes the full row, the two promo panels share the next one.
 * Phones: stacked in the same order.
 */
export default function DealsCluster({ section, locale, t }: TemplateProps) {
  const leftBlock = slotOf(section, "left");
  const centerBlock = slotOf(section, "center");
  const rightBlock = slotOf(section, "right");
  const left = promoTiles(leftBlock, locale).slice(0, 4);
  const right = promoTiles(rightBlock, locale).slice(0, 2);
  const deals = centerBlock?.products ?? [];
  const panels = [left.length, deals.length, right.length].filter(Boolean).length;
  if (panels === 0) return null;

  const endsAt = blockEndsAt(centerBlock);
  const showCountdown =
    isUpcoming(endsAt) && flag(centerBlock?.show_countdown, true);
  const dealsHref =
    !flag(centerBlock?.show_view_all, true)
      ? null
      : centerBlock?.view_all_url || centerBlock?.config?.view_all_url || null;
  const promoPanels = (left.length ? 1 : 0) + (right.length ? 1 : 0);

  return (
    <SectionShell section={section} locale={locale} heading={sectionHeading(section, locale, t)}>
      <div
        className={cn(
          "grid gap-3 lg:gap-4",
          promoPanels === 2 && "md:grid-cols-2",
          COLUMNS[panels as 1 | 2 | 3],
        )}
      >
        {leftBlock && left.length > 0 && (
          <div className={cn(PANEL, "bg-white")}>
            <div className={PANEL_HEAD}>
              <h2 className={cn(PANEL_TITLE, "text-[#16181e]")}>
                {pickLocalized(leftBlock.title, locale) || t("inFocus")}
              </h2>
            </div>
            <div className="grid flex-1 auto-rows-fr grid-cols-2 gap-3">
              {left.map((tile, index) => (
                <PromoTile
                  key={tile.key}
                  tile={tile}
                  blockId={leftBlock.id}
                  index={index}
                  className="h-[150px] xl:h-auto xl:min-h-[152px]"
                  sizes="(min-width: 1280px) 15vw, (min-width: 768px) 25vw, 50vw"
                />
              ))}
            </div>
          </div>
        )}

        {centerBlock && deals.length > 0 && (
          <div
            className={cn(
              PANEL,
              "bg-yellow",
              promoPanels === 2 && "md:order-first md:col-span-2 xl:order-none xl:col-span-1",
            )}
          >
            <div className={PANEL_HEAD}>
              <h2 className={cn(PANEL_TITLE, "text-brand-900")}>
                <PbLink href={dealsHref}>
                  {pickLocalized(centerBlock.title, locale) || t("megaDeals")}
                </PbLink>
              </h2>
              {showCountdown && endsAt && (
                <CountdownChip endsAt={endsAt.toISOString()} label={t("endsIn")} tone="dark" />
              )}
            </div>
            <ul className="grid flex-1 grid-cols-2 gap-3 md:max-xl:grid-cols-4">
              {deals.slice(0, 4).map((product, index) => (
                <li
                  key={product.listing_id ?? product.url_param}
                  // The narrow desktop / phone panel shows two deals, the full-width tablet panel four.
                  className={cn(index >= 2 && "hidden md:max-xl:block")}
                >
                  <DealCard
                    fill
                    product={product}
                    locale={locale}
                    t={t}
                    sizes="(min-width: 1280px) 15vw, (min-width: 768px) 25vw, 50vw"
                  />
                </li>
              ))}
            </ul>
          </div>
        )}

        {rightBlock && right.length > 0 && (
          <div className={cn(PANEL, "bg-white")}>
            <div className={PANEL_HEAD}>
              <h2 className={cn(PANEL_TITLE, "text-[#16181e]")}>
                {pickLocalized(rightBlock.title, locale) || t("topPicks")}
              </h2>
            </div>
            {/* phones: two stacked tiles side by side; from tablet: two wide rows */}
            <div className="grid flex-1 auto-rows-fr grid-cols-2 gap-3 md:grid-cols-1">
              {right.map((tile, index) => (
                <div key={tile.key} className="contents">
                  <PromoTile
                    tile={tile}
                    blockId={rightBlock.id}
                    index={index}
                    tint={RIGHT_TINTS[index % RIGHT_TINTS.length]}
                    className="h-[150px] md:hidden"
                    sizes="50vw"
                  />
                  <PromoTile
                    tile={tile}
                    blockId={rightBlock.id}
                    index={index}
                    tint={RIGHT_TINTS[index % RIGHT_TINTS.length]}
                    layout="row"
                    linkLabel={tile.cta || t("shopNow")}
                    className="hidden min-h-[152px] md:block"
                    sizes="170px"
                  />
                </div>
              ))}
            </div>
          </div>
        )}
      </div>
    </SectionShell>
  );
}
