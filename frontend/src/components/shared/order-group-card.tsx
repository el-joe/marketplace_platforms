import Image from "next/image";
import { ChevronRight } from "lucide-react";
import { Link } from "@/i18n/navigation";
import Price from "@/src/components/shared/Price";
import StatusBadge from "@/src/components/account/status-badge";

export type OrderGroupCardItem = {
  id: string;
  label: string;
  amount: number;
  href: string;
};

type Props = {
  title: string;
  isNegative: boolean;
  badgeLabel?: string;
  items: OrderGroupCardItem[];
  footer: string;
};

/**
 * Shared summary card for a group of line items under one heading — used by
 * both the orders list (grouped by order) and the returns list (grouped by
 * return request). Callers translate/derive `title`/`isNegative`/`badgeLabel`
 * from their own domain status before rendering this, since order status and
 * return status are different enums.
 *
 * Account redesign (P2-S5): status is a dot badge, each line item is a full-
 * width row link (same href), the id footer sits under a hairline.
 */
export default function OrderGroupCard({
  title,
  isNegative,
  badgeLabel,
  items,
  footer,
}: Props) {
  return (
    <article className="rounded-[14px] border border-gray-borders bg-white px-4 pb-3 pt-4 transition-colors hover:border-brand-200 md:px-5">
      <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
        <h2 className="text-sm leading-none">
          <StatusBadge tone={isNegative ? "danger" : "success"}>{title}</StatusBadge>
        </h2>
        {badgeLabel && (
          <span className="text-xs font-semibold text-emerald-700">
            {badgeLabel}
          </span>
        )}
      </div>

      {items.length > 0 && (
        <ul className="mt-3 flex flex-col">
          {items.map((item) => (
            <li key={item.id} className="not-first:border-t not-first:border-gray-borders">
              <Link
                href={item.href}
                className="group flex items-center gap-3 py-3 md:gap-4"
              >
                <span className="flex size-14 shrink-0 items-center justify-center rounded-[10px] bg-gray-2">
                  <Image
                    src="/images/profile/orders-icon.svg"
                    alt={item.label}
                    width={28}
                    height={28}
                    className="size-7 object-contain"
                  />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-semibold text-primary">
                    {item.label}
                  </span>
                </span>
                <Price currentPrice={item.amount} size="sm" className="shrink-0" />
                <ChevronRight
                  className="size-4 shrink-0 text-gray transition-colors group-hover:text-brand-700 rtl:rotate-180"
                  aria-hidden="true"
                />
              </Link>
            </li>
          ))}
        </ul>
      )}

      <p className="mt-1 border-t border-gray-borders pt-2.5 text-xs text-gray">
        <bdi>{footer}</bdi>
      </p>
    </article>
  );
}
