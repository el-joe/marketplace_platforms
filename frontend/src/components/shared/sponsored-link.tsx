"use client";

import React, { useRef } from "react";
import { Link } from "@/i18n/navigation";
import useLocale from "@/src/hooks/use-locale";
import { PaidAdMeta } from "@/src/components/shared/page-builder/types";
import { AdBadge } from "@/src/components/shared/ad-badge";
import { useAdImpression } from "@/src/hooks/use-ad-impression";
import { trackAdClick } from "@/src/services/ads";
import { cn } from "@/src/lib/utils";

type Props = {
  href: string | null | undefined;
  isExternal?: boolean;
  ad?: PaidAdMeta | null;
  isPaid?: boolean;
  className?: string;
  style?: React.CSSProperties;
  /** Extra click handler (e.g. page-builder block click tracking); never blocks navigation. */
  onClick?: () => void;
  /** Open an internal link in a new tab (external links always do). */
  newTab?: boolean;
  children: React.ReactNode;
};

const isAbsoluteUrl = (url: string) => /^https?:\/\//i.test(url);

/**
 * Admins often paste a storefront path with its locale ("/uae-en/sale"). The
 * i18n Link adds the visitor's locale itself, so strip any "{country}-{lang}"
 * prefix to avoid "/uae-en/uae-en/sale" (and keep Arabic visitors in Arabic).
 */
const stripLocalePrefix = (url: string) =>
  url.replace(/^\/[a-z]{2,3}-(?:en|ar)(?=\/|$|\?|#)/i, "") || "/";

export const SponsoredLink = ({ href, isExternal, ad, isPaid, className, style, onClick, newTab, children }: Props) => {
  const locale = useLocale();
  const containerRef = useRef<HTMLDivElement>(null);
  useAdImpression(containerRef, ad);

  const rawUrl = href || "#";
  const url = isAbsoluteUrl(rawUrl) ? rawUrl : stripLocalePrefix(rawUrl);
  const external = isExternal || isAbsoluteUrl(url);
  const showBadge = !!(isPaid || ad);
  const badgeLabel = ad ? ad.advertiser_label?.[locale] ?? ad.advertiser_label?.en ?? undefined : undefined;

  const handleClick = () => {
    if (ad) trackAdClick(ad);
    onClick?.();
  };

  return (
    <div ref={containerRef} className={cn("relative", className)} style={style}>
      {external ? (
        <a
          href={url}
          target="_blank"
          rel="sponsored noopener noreferrer"
          onClick={handleClick}
          className="block w-full h-full"
        >
          {children}
        </a>
      ) : (
        <Link
          href={url}
          rel={ad ? "sponsored" : undefined}
          target={newTab ? "_blank" : undefined}
          onClick={handleClick}
          className="block w-full h-full"
        >
          {children}
        </Link>
      )}
      {showBadge && <AdBadge label={badgeLabel} />}
    </div>
  );
};
