import { Search } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { flag, sectionHeading, slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `search_trends`: heading (no "View all") + a wrapping cloud of search chips. */
export default function SearchTrends({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "trends");
  const terms = (block?.terms ?? []).map((term) => String(term ?? "").trim()).filter(Boolean);
  if (terms.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);
  const showIcons = flag(block?.show_icons, true);

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={{ ...heading, title: heading.title || t("trendingSearches") }}
      hideCta
    >
      <ul className="flex flex-wrap gap-2">
        {terms.map((term, index) => (
          <li key={term} className={index >= 9 ? "max-md:hidden" : undefined}>
            <Link
              href={`/search/?q=${encodeURIComponent(term)}`}
              className="inline-flex items-center gap-1.5 rounded-full border border-border-color bg-white py-2 ps-3 pe-3.5 text-[13px]/5 text-primary transition hover:border-brand-200 hover:bg-brand-50"
            >
              {showIcons && <Search className="size-3.5 shrink-0 text-gray" aria-hidden />}
              {term}
            </Link>
          </li>
        ))}
      </ul>
    </SectionShell>
  );
}
