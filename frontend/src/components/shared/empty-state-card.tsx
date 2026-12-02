import { cn } from "@/src/lib/utils";
import React from "react";

/** Local ComfyUI art in public/images/redesign/empty-states (avif + webp). */
export type EmptyStateArt =
  | "no-results"
  | "no-products"
  | "no-orders"
  | "no-campaigns"
  | "no-bookings"
  | "no-notifications"
  | "error-generic"
  | "success";

type Props = {
  title: React.ReactNode;
  description?: React.ReactNode;
  art?: EmptyStateArt;
  /** Optional CTA (link/button) rendered under the text. */
  action?: React.ReactNode;
  className?: string;
};

/**
 * Storefront empty state (sf-shop redesign): illustration, title, one line of
 * help and an optional action, on a white e1 surface. Presentation only.
 */
export default function EmptyStateCard({
  title,
  description,
  art = "no-results",
  action,
  className,
}: Props) {
  return (
    <div
      className={cn(
        "flex flex-col items-center gap-3 rounded-2xl bg-white px-6 py-12 text-center shadow-e1",
        className,
      )}
    >
      <picture>
        <source
          srcSet={`/images/redesign/empty-states/${art}.avif`}
          type="image/avif"
        />
        <img
          src={`/images/redesign/empty-states/${art}.webp`}
          alt=""
          width={160}
          height={160}
          className="size-32 object-contain lg:size-40"
        />
      </picture>
      <p className="text-lg font-semibold text-light">{title}</p>
      {description && (
        <p className="max-w-md text-sm text-gray">{description}</p>
      )}
      {action}
    </div>
  );
}
