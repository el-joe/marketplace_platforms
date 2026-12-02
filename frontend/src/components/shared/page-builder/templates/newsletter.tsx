import { Mail } from "lucide-react";
import { cn } from "@/src/lib/utils";
import { isLightColor, safeHex } from "../helpers/color";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { NewsletterForm } from "../primitives/newsletter-form";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `newsletter`: teal band — mail disc, title, subtitle and the e-mail field. Phones: stacked. */
export default function Newsletter({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "form");
  if (!block) return null;
  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title || t("newsletter.title");
  const subtitle = heading.subtitle || pickLocalized(block.subtitle, locale);
  const background = safeHex(block.config?.background_color);
  const lightBand = background ? isLightColor(background) : false;

  return (
    <SectionShell section={section} locale={locale}>
      <div
        className={cn(
          "flex flex-col gap-4 rounded-[16px] bg-brand-600 px-4 py-5 md:flex-row md:items-center md:justify-between md:gap-8 md:px-10 md:py-7",
          lightBand ? "text-brand-900" : "text-white",
        )}
        style={{ backgroundColor: background }}
      >
        <div className="flex min-w-0 items-center gap-4">
          <span className="hidden size-14 shrink-0 items-center justify-center rounded-full bg-white text-brand-600 md:flex">
            <Mail className="size-7" strokeWidth={1.5} aria-hidden />
          </span>
          <div className="min-w-0">
            <h2 className="text-lg/[26px] font-bold md:text-[22px]/[30px]">{title}</h2>
            {subtitle && <p className="mt-1 text-[13px]/5">{subtitle}</p>}
          </div>
        </div>
        <NewsletterForm
          // `placeholder_email` in the payload is a fixed API default (no admin field), so the
          // storefront's own translated placeholder is used.
          placeholder={t("newsletter.placeholder")}
          buttonLabel={t("newsletter.subscribe")}
          emailLabel={t("newsletter.emailLabel")}
          successMessage={t("newsletter.success")}
          errorMessage={t("newsletter.error")}
        />
      </div>
    </SectionShell>
  );
}
