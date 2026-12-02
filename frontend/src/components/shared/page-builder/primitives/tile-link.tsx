"use client";
import type { ReactNode } from "react";
import { SponsoredLink } from "@/src/components/shared/sponsored-link";
import { cn } from "@/src/lib/utils";
import { trackBlockClick } from "../helpers/track-block-click";
import type { PaidAdMeta } from "../types";

type Props = {
  /** Block the tile belongs to: its clicks are counted on that block. */
  blockId?: string | null;
  href: string | null | undefined;
  isExternal?: boolean;
  isPaid?: boolean;
  ad?: PaidAdMeta | null;
  newTab?: boolean;
  className?: string;
  children: ReactNode;
};

/**
 * Link of every page-builder tile / slide / banner. Paid placements keep their
 * impression + click tracking and "Ad" badge (SponsoredLink); every click is
 * also counted on the block. A tile without a link is a plain box.
 */
export function TileLink({
  blockId,
  href,
  isExternal,
  isPaid,
  ad,
  newTab,
  className,
  children,
}: Props) {
  if (!href && !ad && !isPaid) {
    return <div className={cn("relative", className)}>{children}</div>;
  }
  return (
    <SponsoredLink
      href={href}
      isExternal={isExternal}
      isPaid={isPaid}
      ad={ad}
      newTab={newTab}
      className={className}
      onClick={
        blockId && href ? () => trackBlockClick(blockId, href) : undefined
      }
    >
      {children}
    </SponsoredLink>
  );
}
