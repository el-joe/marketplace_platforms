import Image from "next/image";
import { Link } from "@/i18n/navigation";
import { getImageURL } from "@/src/helpers/get-image-url";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { Rail } from "../primitives/rail";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const compact = (count: number, locale: string) =>
  new Intl.NumberFormat(locale === "ar" ? "ar-u-nu-latn" : "en", {
    notation: "compact",
    maximumFractionDigits: 1,
  }).format(count);

/**
 * `featured_marketers`: heading + white panel with a rail of celebrity-store
 * avatars (92px in a yellow ring), name and a "Visit store" pill. The data
 * comes with the block (same rows as `GET featured-marketers`).
 */
export default function FeaturedMarketers({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "marketers");
  const marketers = (block?.marketers ?? []).filter((m) => m?.slug && m?.name);
  if (marketers.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={{ ...heading, title: heading.title || t("featuredMarketers") }}
    >
      <div className="rounded-[16px] bg-white p-3 lg:p-4">
        <Rail aria-label={heading.title || t("featuredMarketers")} className="gap-2 lg:gap-3">
          {marketers.map((marketer) => (
            <li
              key={marketer.slug}
              className="w-[104px] shrink-0 snap-start md:w-[calc((100%-60px)/6)] xl:w-[calc((100%-84px)/8)]"
            >
              <Link
                href={`/marketer/${marketer.slug}`}
                className="group flex flex-col items-center gap-1.5 py-1 text-center"
              >
                <span className="rounded-full border-2 border-yellow bg-white p-1">
                  <span className="relative block size-[72px] overflow-hidden rounded-full bg-gray-2 lg:size-[92px]">
                    <Image
                      src={
                        marketer.avatar_url
                          ? getImageURL(marketer.avatar_url)
                          : "/images/female-avatar.webp"
                      }
                      alt=""
                      fill
                      sizes="(min-width: 1024px) 92px, 72px"
                      className="object-cover transition duration-500 group-hover:scale-110"
                    />
                  </span>
                </span>
                <span className="w-full truncate text-sm/[22px] font-semibold text-primary">
                  {marketer.name}
                </span>
                {Number(marketer.followers_count) > 0 && (
                  <span className="w-full truncate text-xs/[18px] text-gray">
                    {t("followers", {
                      count: compact(Number(marketer.followers_count), locale),
                    })}
                  </span>
                )}
                <span className="rounded-full bg-brand-50 px-3 py-[5px] text-xs/[18px] font-semibold text-brand-700 transition group-hover:bg-brand-100">
                  {t("visitStore")}
                </span>
              </Link>
            </li>
          ))}
        </Rail>
      </div>
    </SectionShell>
  );
}
