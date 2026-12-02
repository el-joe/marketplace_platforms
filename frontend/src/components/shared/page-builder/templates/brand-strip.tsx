import Image from "next/image";
import { Link } from "@/i18n/navigation";
import { getImageURL } from "@/src/helpers/get-image-url";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { Rail } from "../primitives/rail";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `brand_strip`: heading + rail of brand chips (76 high, 8 per row on desktop; 108×56 on phones). */
export default function BrandStrip({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "brands");
  const brands = (block?.brands ?? []).filter((brand) => brand?.id);
  if (brands.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);

  return (
    <SectionShell section={section} locale={locale} heading={heading}>
      <Rail aria-label={heading.title || undefined} className="gap-2 lg:gap-3">
        {brands.map((brand) => {
          const name = pickLocalized(brand.name, locale);
          return (
            <li
              key={brand.id}
              className="w-[108px] shrink-0 snap-start md:w-[calc((100%-60px)/6)] xl:w-[calc((100%-84px)/8)]"
            >
              {/* The storefront has no brand page: a brand opens its search results. */}
              <Link
                href={
                  brand.storefront_url ||
                  `/search?q=${encodeURIComponent(pickLocalized(brand.name, "en") || name)}`
                }
                className="flex h-14 items-center justify-center rounded-[12px] border border-border-color bg-white px-3 transition hover:border-brand-200 hover:shadow-e2 lg:h-[76px]"
              >
                {brand.logo_url ? (
                  <span className="relative block h-[60%] w-[60%]">
                    <Image
                      src={getImageURL(brand.logo_url)}
                      alt={name}
                      fill
                      sizes="120px"
                      className="object-contain"
                    />
                  </span>
                ) : (
                  <span className="truncate text-base/6 font-semibold text-[#2a2e38] lg:text-lg/[26px] lg:font-bold">
                    {name}
                  </span>
                )}
              </Link>
            </li>
          );
        })}
      </Rail>
    </SectionShell>
  );
}
