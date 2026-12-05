import Image from "next/image";
import { Smartphone } from "lucide-react";
import { cn } from "@/src/lib/utils";
import { isLightColor, safeHex } from "../helpers/color";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** Store badge: gray/950 pill-box, 54 high (two text lines 16 + 22 and 8 padding). */
const BADGE =
  "inline-flex items-center gap-2 rounded-[10px] bg-[#0b0c10] px-3.5 py-2 text-white transition hover:opacity-90";

/**
 * `app_download`: dark teal band (280) — chip, title, subtitle and the store
 * badges at the start, the phone image flush to the end with a soft blend on
 * its inner edge. Phones: copy, then the image.
 */
export default function AppDownload({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "app");
  if (!block) return null;
  const config = block.config ?? {};
  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title;
  const subtitle = heading.subtitle || pickLocalized(block.subtitle, locale);
  const phone = pickLocalized(
    { en: config.phone_mockup_url ?? block.phone_mockup_url, ar: config.phone_mockup_url_ar },
    locale,
  );
  const stores = [
    { href: block.app_store_url, small: t("app.downloadOn"), name: t("app.appStore") },
    { href: block.play_store_url, small: t("app.getItOn"), name: t("app.googlePlay") },
  ].filter((store) => /^https?:\/\//i.test(store.href ?? ""));
  if (!title && !subtitle && !phone && stores.length === 0) return null;

  const background = safeHex(block.background_color) ?? "#11535f";
  const light = isLightColor(background, false);

  return (
    <SectionShell section={section} locale={locale}>
      <div
        className={cn(
          "relative flex flex-col overflow-hidden rounded-[16px] md:min-h-[280px] md:flex-row md:items-center",
          light ? "text-brand-900" : "text-white",
        )}
        style={{ backgroundColor: background, "--pb-band": background } as React.CSSProperties}
      >
        <div className="relative z-[2] flex min-w-0 flex-1 flex-col items-start gap-3 px-4 pt-5 pb-2 md:max-w-[620px] md:py-8 md:ps-14 md:pe-0">
          <span className="rounded-[6px] bg-yellow px-2.5 py-1 text-xs/[18px] font-semibold text-brand-900">
            {pickLocalized(block.badge, locale) || t("app.chip")}
          </span>
          {title && (
            <h2 className="text-[22px]/[30px] font-bold md:text-[28px] md:leading-[1.15] md:font-extrabold xl:text-[32px] md:rtl:leading-[1.3]">
              {title}
            </h2>
          )}
          {subtitle && (
            <p className={cn("text-[13px]/5 md:text-base/6 md:font-semibold", !light && "text-brand-100")}>
              {subtitle}
            </p>
          )}
          {stores.length > 0 && (
            <div className="flex flex-wrap gap-2.5 pt-1">
              {stores.map(({ href, small, name }) => (
                <a
                  key={name}
                  href={href as string}
                  target="_blank"
                  rel="noopener noreferrer"
                  className={BADGE}
                >
                  <Smartphone className="size-5 shrink-0" strokeWidth={1.75} aria-hidden />
                  <span className="text-start">
                    <span className="block text-[11px]/4 font-semibold text-[#d3d6df]">{small}</span>
                    <span className="block text-sm/[22px] font-semibold">{name}</span>
                  </span>
                </a>
              ))}
            </div>
          )}
        </div>
        {phone && (
          <div className="relative h-[210px] shrink-0 md:ms-auto md:h-auto md:w-[40%] md:self-stretch lg:w-[440px]">
            <Image
              src={phone}
              alt=""
              fill
              sizes="(min-width: 1024px) 440px, (min-width: 768px) 40vw, calc(100vw - 32px)"
              className="object-contain object-[50%_12%] md:object-[50%_6%]"
            />
            {/* 160px blend of the band colour over the image's inner edge */}
            <span
              aria-hidden
              className="absolute inset-y-0 start-0 hidden w-40 bg-linear-to-r from-(--pb-band) to-transparent md:block rtl:bg-linear-to-l"
            />
          </div>
        )}
      </div>
    </SectionShell>
  );
}
