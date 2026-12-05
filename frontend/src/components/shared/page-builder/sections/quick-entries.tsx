"use client";
import Image from "next/image";
import { Globe2, Megaphone, Sparkles, Star, type LucideIcon } from "lucide-react";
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

/** Tile colours when the admin has not uploaded an image. */
const TINTS: Record<string, string> = {
  celebrity_stores: "from-amber-100 to-amber-50 text-amber-900",
  global_categories: "from-sky-100 to-sky-50 text-sky-900",
  classifieds: "from-emerald-100 to-emerald-50 text-emerald-900",
  custom: "from-violet-100 to-violet-50 text-violet-900",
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
            "group relative flex min-h-[88px] flex-col items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-b p-3 text-center lg:min-h-[140px] lg:flex-row lg:justify-start lg:gap-4 lg:p-6 lg:text-start " +
            (image ? "text-white" : (TINTS[item.key] ?? TINTS.custom));
          const content = (
            <>
              {image && (
                <>
                  <Image
                    src={image}
                    alt=""
                    fill
                    sizes="(min-width: 1024px) 33vw, 33vw"
                    className="object-contain transition-transform duration-300 group-hover:scale-105"
                  />
                  <span className="absolute inset-0 bg-black/35" aria-hidden />
                </>
              )}
              <span
                className="relative flex size-10 items-center justify-center rounded-full bg-white/80 text-current lg:size-14"
                aria-hidden
              >
                <Icon className="size-5 lg:size-7" />
              </span>
              <span className="relative line-clamp-2 text-xs font-bold leading-tight sm:text-sm lg:text-xl">
                {label}
              </span>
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
