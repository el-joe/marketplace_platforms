import { cn } from "@/src/lib/utils";
import { isLightColor, safeHex } from "../helpers/color";
import { pickLocalized } from "../helpers/pick-localized";
import { blockEndsAt, isUpcoming, sectionHeading, slotOf } from "../helpers/template-data";
import { CountdownUnits } from "../primitives/countdown-chip";
import { PbLink } from "../primitives/pb-link";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `countdown_banner`: full-width brand band — title + subtitle, big timer, CTA.
 * Phones: stacked and centred. Hidden once the countdown has ended.
 */
export default function CountdownBanner({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "countdown");
  const config = block?.config ?? {};
  const endsAt = blockEndsAt(block);
  if (!block || !isUpcoming(endsAt)) return null;

  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title;
  const subtitle =
    pickLocalized({ en: config.subtitle_en, ar: config.subtitle_ar }, locale) ||
    heading.subtitle;
  const ctaLabel = pickLocalized({ en: config.cta_label_en, ar: config.cta_label_ar }, locale);
  const ctaHref = config.cta_url || null;
  const background = safeHex(config.background_color);
  const textColor = safeHex(config.text_color);
  const lightBand = background ? isLightColor(background) : false;

  return (
    <SectionShell section={section} locale={locale}>
      <div
        className={cn(
          "flex flex-col items-center gap-3.5 rounded-[16px] bg-orange px-4 py-5 text-center md:flex-row md:justify-between md:gap-6 md:px-10 md:py-6 md:text-start",
          lightBand ? "text-brand-900" : "text-white",
        )}
        style={{ backgroundColor: background, color: textColor }}
      >
        {(title || subtitle) && (
          <div className="min-w-0">
            {title && (
              <h2 className="text-[22px]/[30px] font-bold md:text-[28px] md:leading-[1.15] md:font-extrabold xl:text-[32px] md:rtl:leading-[1.3]">
                {title}
              </h2>
            )}
            {subtitle && (
              <p className="mt-1 text-[13px]/5 md:text-base/6 md:font-semibold">{subtitle}</p>
            )}
          </div>
        )}
        <CountdownUnits
          endsAt={endsAt.toISOString()}
          labels={{
            days: t("countdown.days"),
            hours: t("countdown.hours"),
            minutes: t("countdown.minutes"),
            seconds: t("countdown.seconds"),
          }}
          // Figma: 4px between tile and label, Caption Strong 12/18 labels.
          className="shrink-0"
        />
        {ctaLabel && ctaHref && (
          <PbLink
            href={ctaHref}
            className={cn(
              "inline-block shrink-0 rounded-full px-6 py-3 text-base/6 font-semibold transition hover:opacity-90",
              lightBand ? "bg-brand-900 text-white" : "bg-yellow text-brand-900",
            )}
          >
            {ctaLabel}
          </PbLink>
        )}
      </div>
    </SectionShell>
  );
}
