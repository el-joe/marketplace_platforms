import {
  flag,
  isUpcoming,
  blockEndsAt,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { CountdownChip } from "../primitives/countdown-chip";
import { DealCard } from "../primitives/deal-card";
import { ViewAllPill } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `mega_deals`: yellow/50 panel with a yellow/500 border; header = title +
 * dark countdown, white "View all" pill at the end (desktop only); deal cards
 * 4 per row on desktop (gap 16), 2 on phones (gap 8).
 */
export default function MegaDeals({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "deals");
  const products = block?.products ?? [];
  if (!block || products.length === 0) return null;

  const heading = sectionHeading(section, locale, t, block);
  const endsAt = blockEndsAt(block);
  const showCountdown = isUpcoming(endsAt) && flag(block.show_countdown, true);
  const showViewAll = flag(block.show_view_all, true);

  return (
    <SectionShell section={section} locale={locale}>
      <div className="flex flex-col gap-3 rounded-[16px] border border-yellow bg-[#fff6db] p-3 lg:gap-4 lg:p-4">
        <div className="flex items-center justify-between gap-3">
          <div className="flex min-w-0 items-center gap-2 lg:gap-4">
            <h2 className="truncate text-lg leading-[26px] font-bold text-[#16181e] lg:text-[22px] lg:leading-[30px]">
              {heading.title || t("megaDeals")}
            </h2>
            {showCountdown && endsAt && (
              <CountdownChip endsAt={endsAt.toISOString()} tone="dark" />
            )}
          </div>
          {showViewAll && (
            <ViewAllPill
              href={heading.ctaHref}
              label={heading.ctaLabel}
              variant="white"
              className="max-lg:hidden"
            />
          )}
        </div>
        <ul className="grid grid-cols-2 gap-2 md:grid-cols-3 lg:gap-4 xl:grid-cols-4">
          {products.map((product) => (
            <li key={product.listing_id ?? product.url_param}>
              <DealCard
                product={product}
                locale={locale}
                t={t}
                sizes="(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw"
              />
            </li>
          ))}
        </ul>
      </div>
    </SectionShell>
  );
}
