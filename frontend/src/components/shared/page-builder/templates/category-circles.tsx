import type { CSSProperties } from "react";
import { Link } from "@/i18n/navigation";
import Image from "next/image";
import { getImageURL } from "@/src/helpers/get-image-url";
import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { SectionHeading } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `category_circles`: tinted band with the heading inside and the category
 * circles (104px in a white ring). Desktop: one row of twelve 112px columns
 * spread across the band (fewer categories keep the same pitch from the start,
 * more scroll). Phones: 68px circles in two rows that scroll together.
 */
export default function CategoryCircles({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "categories");
  const categories = block?.categories ?? [];
  if (categories.length === 0) return null;
  // Two rows only when one row would overflow a phone anyway.
  const twoRows = categories.length > 5;
  const perRow = twoRows ? Math.ceil(categories.length / 2) : categories.length;

  return (
    <SectionShell section={section} locale={locale}>
      <div className="overflow-hidden rounded-[16px] bg-brand-50 px-3 py-4 lg:px-6 lg:py-5">
        <SectionHeading
          heading={sectionHeading(section, locale, t, block)}
          style={section.settings?.heading_style ?? "plain"}
          className="mb-3 lg:mb-4"
        />
        <ul
          style={{ "--pb-per-row": perRow } as CSSProperties}
          className={cn(
            "grid snap-x snap-mandatory grid-cols-[repeat(var(--pb-per-row),76px)] gap-x-2 gap-y-3 overflow-x-auto overscroll-x-contain [scrollbar-width:none] [&::-webkit-scrollbar]:hidden",
            "lg:grid-flow-col lg:auto-cols-[112px] lg:grid-cols-none lg:grid-rows-1 lg:gap-x-3",
            "min-[90rem]:grid-cols-[repeat(12,112px)] min-[90rem]:justify-between min-[90rem]:gap-x-0",
          )}
        >
          {categories.map((category) => {
            const name = pickLocalized(category.name, locale);
            return (
              <li key={category.id} className="min-w-0 snap-start">
                <Link
                  href={`/${category.slug}`}
                  className="group flex flex-col items-center gap-1.5 text-center lg:gap-2"
                >
                  {/* Figma "Category Circle": photo in a 3px white ring with the e1 shadow. The image is
                      contained (not cropped) so non-square category uploads show in full (client QA, Dec 2026). */}
                  <span className="rounded-full bg-white p-[3px] shadow-e1 transition group-hover:shadow-e2">
                    <span className="relative flex size-[68px] items-center justify-center overflow-hidden rounded-full bg-gray-2 lg:size-[104px]">
                      {category.image_url ? (
                        <Image
                          src={getImageURL(category.image_url)}
                          alt=""
                          fill
                          sizes="(min-width: 1024px) 104px, 68px"
                          className="object-contain p-[12%]"
                        />
                      ) : (
                        <span aria-hidden className="text-xl font-bold uppercase text-gray">
                          {name.trim().charAt(0)}
                        </span>
                      )}
                    </span>
                  </span>
                  <span className="line-clamp-2 w-full text-[11px]/4 font-semibold text-primary lg:text-xs/[18px]">
                    {name}
                  </span>
                </Link>
              </li>
            );
          })}
        </ul>
      </div>
    </SectionShell>
  );
}
