import { Zap } from "lucide-react";
import { pickLocalized } from "../helpers/pick-localized";
import { flag, parseEndsAt, sectionHeading, slotOf } from "../helpers/template-data";
import { CountdownChip } from "../primitives/countdown-chip";
import { ProductRail } from "../primitives/product-rail";
import { ViewAllPill } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `flash_sale`: dark teal band with the bolt, sale title, countdown and a
 * product rail. Rendered only while a sale is live and has products.
 */
export default function FlashSale({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "sale");
  const sale = block?.sale;
  const products = block?.products ?? [];
  if (!block || !sale || products.length === 0) return null;

  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title || pickLocalized(sale.title, locale) || t("flashSale");
  const subtitle =
    heading.subtitle || (heading.title ? pickLocalized(sale.title, locale) : "");
  const endsAt = parseEndsAt(sale.ends_at);
  const showCountdown = !!endsAt && flag(block.config?.show_countdown, true);

  return (
    <SectionShell section={section} locale={locale}>
      <div className="rounded-[16px] bg-brand-900 p-3 lg:p-5">
        <div className="mb-3 flex items-center justify-between gap-3 lg:mb-4">
          <div className="flex min-w-0 items-center gap-2 lg:gap-4">
            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-yellow lg:size-10">
              <Zap
                className="size-[18px] fill-brand-900 text-brand-900 lg:size-[22px]"
                aria-hidden
              />
            </span>
            <div className="flex min-w-0 flex-col gap-0.5">
              <h2 className="truncate text-lg leading-[26px] font-bold text-yellow lg:text-[22px] lg:leading-[30px]">
                {title}
              </h2>
              {subtitle && subtitle !== title && (
                <p className="truncate text-[13px] leading-5 text-brand-100 max-lg:hidden">
                  {subtitle}
                </p>
              )}
            </div>
            {showCountdown && endsAt && (
              <CountdownChip
                endsAt={endsAt.toISOString()}
                label={t("endsIn")}
                tone="light"
                className="max-lg:hidden"
              />
            )}
          </div>
          {/* phones: the countdown alone at the end of the header */}
          {showCountdown && endsAt && (
            <CountdownChip endsAt={endsAt.toISOString()} tone="light" className="lg:hidden" />
          )}
          <ViewAllPill
            href={heading.ctaHref}
            label={heading.ctaLabel}
            variant="white"
            className="max-lg:hidden"
          />
        </div>
        <ProductRail
          products={products}
          perRow={Number(block.config?.items_per_row) || 6}
          panelPadding={20}
          aria-label={title}
        />
      </div>
    </SectionShell>
  );
}
