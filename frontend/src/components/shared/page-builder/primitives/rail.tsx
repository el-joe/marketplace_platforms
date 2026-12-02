"use client";
import type { ReactNode } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { useTranslations } from "next-intl";
import { cn } from "@/src/lib/utils";
import { useRailScroll } from "../helpers/use-rail-scroll";

type Props = {
  /** `<li>` items; each sets its own width and `snap-start shrink-0`. */
  children: ReactNode;
  className?: string;
  /** Vertical position of the arrows (default: centred on the rail). */
  arrowClassName?: string;
  /** How far (px) the arrows hang outside the rail's edges (default 12). Inside a padded panel: padding + 12. */
  arrowOverhang?: number;
  "aria-label"?: string;
};

const ARROW =
  "absolute z-10 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-[#16181e] shadow-e2 transition hover:bg-brand-50 lg:flex";

/**
 * Horizontal scroll-snap rail (native scrolling, no carousel library). Desktop
 * gets arrow buttons that overhang the rail's edges and only show when
 * there is something to scroll to; touch devices just swipe.
 */
export function Rail({
  children,
  className,
  arrowClassName = "top-1/2",
  arrowOverhang = 12,
  ...rest
}: Props) {
  const t = useTranslations("pageBuilder");
  const { ref, canPrev, canNext, scrollByPage } = useRailScroll<HTMLUListElement>();

  return (
    <div className="relative">
      <ul
        ref={ref}
        aria-label={rest["aria-label"]}
        className={cn(
          "flex snap-x snap-mandatory gap-2 overflow-x-auto overscroll-x-contain scroll-smooth [scrollbar-width:none] lg:gap-3 [&::-webkit-scrollbar]:hidden",
          className,
        )}
      >
        {children}
      </ul>
      {canPrev && (
        <button
          type="button"
          aria-label={t("previous")}
          onClick={() => scrollByPage(-1)}
          className={cn(ARROW, arrowClassName)}
          style={{ insetInlineStart: -arrowOverhang }}
        >
          <ChevronLeft className="size-5 rtl:rotate-180" aria-hidden />
        </button>
      )}
      {canNext && (
        <button
          type="button"
          aria-label={t("next")}
          onClick={() => scrollByPage(1)}
          className={cn(ARROW, arrowClassName)}
          style={{ insetInlineEnd: -arrowOverhang }}
        >
          <ChevronRight className="size-5 rtl:rotate-180" aria-hidden />
        </button>
      )}
    </div>
  );
}
