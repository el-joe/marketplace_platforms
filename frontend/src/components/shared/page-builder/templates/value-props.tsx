import {
  BadgeCheck,
  Check,
  Clock,
  CreditCard,
  Gift,
  Globe,
  Headset,
  ShieldCheck,
  Star,
  Tag,
  Truck,
  Undo2,
  type LucideIcon,
} from "lucide-react";
import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { ValuePropItem } from "../types";
import type { TemplateProps } from "./types";

/** Icon codes of the admin's `value_props` icon select. */
const ICONS: Record<string, { icon: LucideIcon; mirror?: boolean }> = {
  truck: { icon: Truck, mirror: true },
  "shield-check": { icon: ShieldCheck },
  "arrow-path": { icon: Undo2, mirror: true },
  "check-badge": { icon: Check },
  "credit-card": { icon: CreditCard },
  headset: { icon: Headset },
  tag: { icon: Tag },
  gift: { icon: Gift },
  star: { icon: Star },
  clock: { icon: Clock },
  globe: { icon: Globe },
};

const COLUMNS = {
  1: "xl:grid-cols-1",
  2: "xl:grid-cols-2",
  3: "xl:grid-cols-3",
  4: "xl:grid-cols-4",
} as const;

/** `value_props`: white panel with four icon + title + text tiles. Phones: 2×2, title only. */
export default function ValueProps({ section, locale }: TemplateProps) {
  const block = slotOf(section, "props");
  const items = ((block?.items ?? []) as unknown as ValuePropItem[])
    .map((item) => ({
      icon: item?.icon ?? "",
      title: pickLocalized(item?.title, locale),
      text: pickLocalized(item?.text, locale),
    }))
    .filter((item) => item.title || item.text)
    .slice(0, 4);
  if (items.length === 0) return null;

  return (
    <SectionShell section={section} locale={locale}>
      <ul
        className={cn(
          "grid grid-cols-2 gap-3 rounded-[16px] bg-white p-3 md:gap-4 md:p-4",
          COLUMNS[items.length as 1 | 2 | 3 | 4],
        )}
      >
        {items.map((item, index) => {
          const { icon: Icon, mirror } = ICONS[item.icon] ?? { icon: BadgeCheck };
          return (
            <li key={index} className="flex min-w-0 items-center gap-3">
              <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600 md:size-12">
                <Icon
                  className={cn("size-5 md:size-6", mirror && "rtl:-scale-x-100")}
                  strokeWidth={1.5}
                  aria-hidden
                />
              </span>
              <span className="min-w-0">
                <span className="block text-xs/[18px] font-semibold text-primary md:truncate md:text-sm/[22px]">
                  {item.title || item.text}
                </span>
                {item.title && item.text && (
                  <span className="mt-0.5 hidden text-xs/[18px] text-light md:line-clamp-2">
                    {item.text}
                  </span>
                )}
              </span>
            </li>
          );
        })}
      </ul>
    </SectionShell>
  );
}
