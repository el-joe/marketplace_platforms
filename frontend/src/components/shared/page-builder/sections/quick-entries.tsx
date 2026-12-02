"use client";
import Image from "next/image";
import { ChevronRight, Globe2, Megaphone, Sparkles, Star, type LucideIcon } from "lucide-react";
import { Link } from "@/i18n/navigation";
import useLocale from "@/src/hooks/use-locale";
import { trackBlockClick } from "../helpers/track-block-click";
import type { Block, QuickEntry } from "../types";
import SectionTitle from "./section-title";

const ICONS: Record<string, LucideIcon> = {
  celebrity_stores: Star,
  global_categories: Globe2,
  classifieds: Megaphone,
  custom: Sparkles,
};

/** Tile colours when the admin has not uploaded an image (brand tints only). */
const TINTS: Record<string, string> = {
  celebrity_stores: "from-brand-100 to-brand-50 text-brand-900 border-brand-100",
  global_categories: "from-brand-100 to-brand-50 text-brand-900 border-brand-100",
  classifieds: "from-brand-100 to-brand-50 text-brand-900 border-brand-100",
  custom: "from-brand-100 to-brand-50 text-brand-900 border-brand-100",
};

/**
 * Page-builder `quick_entries` block (M1-07): big entry tiles for Celebrity stores, Global
 * categories and Classifieds (+ custom tiles). The backend sends only visible tiles whose
 * destination has content in this country, with `href` already resolved.
 */
export const QuickEntries = ({ data }: { data: Block }) => {
  const locale = useLocale();
  const items: QuickEntry[] = data?.entries ?? [];
  if (items.length === 0) return null;

  const title = data?.title;
  const hasTitle = !!(title?.en || title?.ar);

  return (
    <div>
      {hasTitle && <SectionTitle title={title!} />}
      <ul
        className="grid gap-2 lg:gap-4"
        style={{
          gridTemplateColumns: `repeat(${Math.min(items.length, 3)}, minmax(0, 1fr))`,
        }}
      >
        {items.map((item, index) => {
          const label = item.title?.[locale] || item.title?.en || "";
          const image = item.image_url?.[locale] || item.image_url?.en;
          const Icon = ICONS[item.key] ?? Sparkles;
          const isExternal = /^https:\/\//.test(item.href);
          const className =
            "group relative flex min-h-[88px] flex-col items-center justify-center gap-2 overflow-hidden rounded-2xl border bg-gradient-to-b p-3 text-center transition-shadow duration-200 hover:shadow-e2 lg:min-h-[120px] lg:flex-row lg:justify-start lg:gap-4 lg:px-6 lg:text-start " +
            (image ? "border-transparent text-white" : (TINTS[item.key] ?? TINTS.custom));
          const content = (
            <>
              {image && (
                <>
                  <Image
                    src={image}
                    alt=""
                    fill
                    sizes="(min-width: 1024px) 33vw, 33vw"
                    className="object-cover transition-transform duration-300 group-hover:scale-105"
                  />
                  <span className="absolute inset-0 bg-gradient-to-t from-black/55 via-black/30 to-black/15" aria-hidden />
                </>
              )}
              <span
                className="relative flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-brand-700 shadow-e1 lg:size-14"
                aria-hidden
              >
                <Icon className="size-5 lg:size-7" />
              </span>
              <span className="relative line-clamp-2 text-xs font-bold leading-tight sm:text-sm lg:flex-1 lg:text-lg xl:text-xl">
                {label}
              </span>
              <ChevronRight
                className="relative hidden size-5 shrink-0 opacity-70 transition-transform duration-200 group-hover:translate-x-0.5 lg:block rtl:rotate-180 rtl:group-hover:-translate-x-0.5"
                aria-hidden
              />
            </>
          );
          const onClick = () => trackBlockClick(data.id, item.href);
          return (
            <li key={`${item.key}-${index}`}>
              {isExternal ? (
                <a href={item.href} className={className} onClick={onClick} rel="noopener">
                  {content}
                </a>
              ) : (
                <Link href={item.href} className={className} onClick={onClick}>
                  {content}
                </Link>
              )}
            </li>
          );
        })}
      </ul>
    </div>
  );
};

export default QuickEntries;
