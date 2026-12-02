"use client";

import { format } from "date-fns";
import { Minus, Plus, Store, Globe } from "lucide-react";
import Card from "@/src/components/shared/Card";
import { cn } from "@/src/lib/utils";
import { HISTORY_FILTERS } from "../helpers/constants";
import { useHistory } from "../helpers/use-history";
import type { LoyaltyTransaction } from "../helpers/types";

type Props = {
  initial: LoyaltyTransaction[];
  lastPage: number;
  labels: {
    title: string;
    empty: string;
    loadMore: string;
    expires: string;
    filters: Record<string, string>;
    types: Record<string, string>;
    statuses: Record<string, string>;
  };
};

/** Points history with filter chips (all / in-store / online / redeemed / expired). */
export default function PointsHistory({ initial, lastPage, labels }: Props) {
  const { filter, items, isLoading, hasMore, selectFilter, loadMore } =
    useHistory(initial, lastPage);

  return (
    <section className="mt-6">
      <h2 className="text-base font-semibold text-primary">{labels.title}</h2>
      <div className="mt-3 flex gap-2 overflow-x-auto pb-1" role="tablist">
        {HISTORY_FILTERS.map((key) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={filter === key}
            onClick={() => selectFilter(key)}
            className={cn(
              "h-8 px-3 rounded-full border text-sm whitespace-nowrap cursor-pointer",
              filter === key
                ? "border-main bg-section-bg text-main font-semibold"
                : "border-border bg-white",
            )}
          >
            {labels.filters[key]}
          </button>
        ))}
      </div>

      <Card
        className={cn("mt-3 divide-y divide-border", isLoading && "opacity-60")}
      >
        {items.length === 0 && (
          <p className="px-4 py-8 text-center text-sm text-gray">
            {labels.empty}
          </p>
        )}
        {items.map((txn) => {
          const positive = txn.points >= 0;
          const Icon =
            txn.channel === "in_store"
              ? Store
              : positive
                ? Plus
                : txn.channel === "online"
                  ? Globe
                  : Minus;
          return (
            <div
              key={txn.id}
              className="flex items-center gap-3 px-4 py-3"
              data-testid="nawy-history-row"
            >
              <span
                className={cn(
                  "size-9 shrink-0 rounded-full grid place-items-center",
                  positive
                    ? "bg-[#EFFDF2] text-[#38AE04]"
                    : "bg-red-50 text-[#E12413]",
                )}
              >
                <Icon className="size-4" />
              </span>
              <div className="min-w-0 flex-1">
                <p className="text-sm font-semibold truncate">
                  {labels.types[txn.type] ?? txn.label}
                  {txn.status !== "available" && (
                    <span className="ms-2 rounded bg-[#FFF4EC] px-1.5 py-0.5 text-[10px] text-[#973414]">
                      {labels.statuses[txn.status] ?? txn.status_label}
                    </span>
                  )}
                </p>
                <p className="text-xs text-gray truncate">
                  {[
                    txn.store,
                    txn.reference,
                    format(new Date(txn.created_at), "dd MMM yyyy"),
                  ]
                    .filter(Boolean)
                    .join(" · ")}
                </p>
                {txn.expires_at && (
                  <p className="text-[11px] text-gray">
                    {labels.expires} {txn.expires_at}
                  </p>
                )}
              </div>
              <span
                className={cn(
                  "text-sm font-bold whitespace-nowrap",
                  positive ? "text-[#38AE04]" : "text-[#E12413]",
                )}
                dir="ltr"
              >
                {positive ? "+" : "−"}
                {Math.abs(txn.points).toLocaleString("en-US", {
                  maximumFractionDigits: 2,
                })}
              </span>
            </div>
          );
        })}
      </Card>
      {hasMore && (
        <button
          type="button"
          onClick={loadMore}
          disabled={isLoading}
          className="mt-3 w-full h-11 rounded-[10px] border border-main text-main font-semibold cursor-pointer"
        >
          {labels.loadMore}
        </button>
      )}
    </section>
  );
}
