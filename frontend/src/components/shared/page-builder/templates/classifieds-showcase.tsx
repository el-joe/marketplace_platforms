import Image from "next/image";
import { MapPin } from "lucide-react";
import { Link } from "@/i18n/navigation";
import CurrencySymbol from "@/src/components/shared/CurrencySymbol";
import type {
  ClassifiedItem,
  IClassifiedSection,
} from "@/src/features/classified/classifiedList/helpers/types";
import type { CurrencyCode } from "@/src/helpers/get-currency-symbol";
import { getImageURL } from "@/src/helpers/get-image-url";
import { relativeTime } from "../helpers/relative-time";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { Rail } from "../primitives/rail";
import { SectionShell } from "../primitives/section-shell";
import type { PbLocale, TemplateProps } from "./types";

function ClassifiedCard({ listing, locale }: { listing: ClassifiedItem; locale: PbLocale }) {
  const title =
    (locale === "ar"
      ? listing.title_ar || listing.title_en
      : listing.title_en || listing.title_ar) ?? "";
  const image = listing.images?.[0]?.url ?? listing.thumbnail;
  const posted = relativeTime(listing.created_at, locale);
  const meta = [listing.location, posted].filter(Boolean).join(" · ");
  // Only ads whose category has a "condition" attribute carry one ("Used", "Like new").
  const condition = String(listing.attributes?.condition ?? "").trim();

  return (
    <Link
      href={`/classified/find/${listing.slug}`}
      className="group flex h-full flex-col overflow-hidden rounded-[12px] border border-border-color bg-white transition hover:border-brand-200 hover:shadow-e2"
    >
      <span className="relative block h-[130px] shrink-0 bg-gray-2 lg:h-[190px]">
        {image && (
          <Image
            src={getImageURL(image)}
            alt={title}
            fill
            sizes="(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 200px"
            className="object-contain transition-transform duration-500 group-hover:scale-[1.03]"
          />
        )}
        {condition && (
          <span className="absolute start-2.5 top-2.5 max-w-[calc(100%-20px)] truncate rounded-[6px] bg-brand-900 px-2.5 py-1 text-[11px]/4 font-semibold text-white">
            {condition}
          </span>
        )}
      </span>
      <span className="flex flex-1 flex-col gap-1.5 p-3">
        <span className="line-clamp-2 h-10 text-[13px]/5 text-primary lg:block lg:h-5 lg:truncate">
          {title}
        </span>
        <span className="flex items-center gap-1 text-base/6 font-semibold text-primary">
          <CurrencySymbol code={listing.currency as CurrencyCode} imageClassName="h-3.5" />
          <span dir="ltr">{Number(listing.price || 0).toLocaleString("en")}</span>
        </span>
        {meta && (
          <span className="flex items-center gap-1 text-xs/[18px] text-gray">
            <MapPin className="size-3.5 shrink-0" aria-hidden />
            <span className="truncate">{meta}</span>
          </span>
        )}
      </span>
    </Link>
  );
}

/** Newest ads of every section, one from each in turn, without repeats. */
function mixListings(groups: IClassifiedSection[], limit: number): ClassifiedItem[] {
  const seen = new Set<string>();
  const mixed: ClassifiedItem[] = [];
  const longest = Math.max(0, ...groups.map((group) => group.listings.length));
  for (let index = 0; index < longest && mixed.length < limit; index++) {
    for (const group of groups) {
      const listing = group.listings[index];
      if (!listing || seen.has(listing.listing_id) || mixed.length >= limit) continue;
      seen.add(listing.listing_id);
      mixed.push(listing);
    }
  }
  return mixed;
}

/**
 * `classifieds_showcase`: heading + one rail of classified ad cards (4 per row
 * on desktop, 200px cards on phones) mixed from the admin's home-placement
 * classified sections. The data comes with the block (same rows as
 * `GET classified/sections?placement=home`).
 */
export default function ClassifiedsShowcase({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "classifieds");
  const groups = ((block?.sections ?? []) as IClassifiedSection[]).filter(
    (group) => group?.listings?.length > 0,
  );
  const listings = mixListings(groups, 12);
  if (listings.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title || t("classifieds");
  // A single section links to its own page, several to the classifieds landing page.
  const fallbackHref = groups.length === 1 ? `/classified/${groups[0].slug}` : "/classified";

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={{ ...heading, title, ctaHref: heading.ctaHref || fallbackHref }}
    >
      <Rail aria-label={title} className="gap-2 lg:gap-4" arrowClassName="top-[65px] lg:top-[95px]">
        {listings.map((listing) => (
          <li
            key={listing.listing_id}
            className="w-[200px] shrink-0 snap-start md:w-[calc((100%-32px)/3)] xl:w-[calc((100%-48px)/4)]"
          >
            <ClassifiedCard listing={listing} locale={locale} />
          </li>
        ))}
      </Rail>
    </SectionShell>
  );
}
