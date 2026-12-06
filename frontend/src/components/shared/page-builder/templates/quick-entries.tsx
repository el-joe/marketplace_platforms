import Image from "next/image";
import {
  ChevronRight,
  Clock,
  Gift,
  Globe,
  Heart,
  Sparkles,
  Star,
  Store,
  Tag,
  Zap,
  type LucideIcon,
} from "lucide-react";
import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import { TileLink } from "../primitives/tile-link";
import type { TemplateProps } from "./types";

const ICONS: Record<string, LucideIcon> = {
  celebrity_stores: Store,
  global_categories: Globe,
  classifieds: Tag,
  deals: Clock,
  custom: Sparkles,
};

/** Glyphs an admin can pick per entry (`icon` in the payload); wins over the key's own. */
const PICKED_ICONS: Record<string, LucideIcon> = {
  store: Store,
  globe: Globe,
  tag: Tag,
  clock: Clock,
  bolt: Zap,
  gift: Gift,
  star: Star,
  heart: Heart,
};

/** Line under the title of the built-in entries (custom tiles have none). */
const SUBTITLE_KEYS: Record<string, string> = {
  celebrity_stores: "quickEntries.celebrityStores",
  global_categories: "quickEntries.globalCategories",
  classifieds: "quickEntries.classifieds",
  deals: "quickEntries.deals",
};

/** Solid tile colours in order: teal/600, yellow/500, coral/500, teal/900 (the glyph is teal/700 on every disc). */
const TONES = [
  "bg-brand-600 text-white",
  "bg-yellow text-brand-900",
  "bg-orange text-white",
  "bg-brand-900 text-white",
] as const;

const COLUMNS = {
  1: "md:grid-cols-1",
  2: "md:grid-cols-2",
  3: "md:grid-cols-3",
  4: "md:grid-cols-2 xl:grid-cols-4",
} as const;

/**
 * `quick_entries`: three or four large entry tiles in solid brand colours
 * (icon disc, title, subtitle, chevron). Phones: 2×2, title only.
 */
export default function QuickEntries({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "entries");
  const entries = (block?.entries ?? []).filter((entry) => entry?.href).slice(0, 4);
  if (!block || entries.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t, block)}
    >
      <ul
        className={cn(
          "grid grid-cols-2 gap-2.5 md:gap-4",
          COLUMNS[entries.length as 1 | 2 | 3 | 4],
        )}
      >
        {entries.map((entry, index) => {
          const tone = TONES[index % TONES.length];
          const Icon =
            PICKED_ICONS[entry.icon ?? ""] ?? ICONS[entry.key] ?? Sparkles;
          const image = pickLocalized(entry.image_url, locale);
          const subtitleKey = SUBTITLE_KEYS[entry.key];
          // The admin's own line first; the built-in entries keep a translated fallback.
          const subtitle =
            pickLocalized(entry.subtitle, locale) ||
            (subtitleKey ? t(subtitleKey) : "");
          return (
            <li
              key={`${entry.key}-${index}`}
              className={cn(
                entries.length % 2 === 1 && index === entries.length - 1 && "max-md:col-span-2",
              )}
            >
              <TileLink
                blockId={block.id}
                href={entry.href}
                className={cn(
                  "group block h-16 overflow-hidden rounded-[16px] md:h-24",
                  image ? "bg-brand-900 text-white" : tone,
                )}
              >
                {image && (
                  <>
                    <Image
                      src={image}
                      alt={pickLocalized(entry.alt, locale) || ""}
                      fill
                      sizes="(min-width: 1280px) 25vw, 50vw"
                      className="object-fill transition-transform duration-300 group-hover:scale-105"
                    />
                    <span className="absolute inset-0 bg-black/40" aria-hidden />
                  </>
                )}
                <span className="relative flex h-full items-center gap-2.5 p-3 md:gap-4 md:p-5">
                  <span
                    aria-hidden
                    className="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-brand-700 md:size-[52px]"
                  >
                    <Icon className="size-[18px] md:size-[26px]" strokeWidth={1.5} />
                  </span>
                  <span className="min-w-0 flex-1 text-start">
                    <span className="line-clamp-2 text-sm/[22px] font-semibold md:block md:truncate md:text-lg/[26px] md:font-bold">
                      {pickLocalized(entry.title, locale)}
                    </span>
                    {subtitle && (
                      <span className="mt-0.5 hidden truncate text-[13px]/5 md:block">
                        {subtitle}
                      </span>
                    )}
                  </span>
                  <ChevronRight
                    className="hidden size-[22px] shrink-0 md:block rtl:rotate-180"
                    aria-hidden
                  />
                </span>
              </TileLink>
            </li>
          );
        })}
      </ul>
    </SectionShell>
  );
}
