"use client";

import { useState } from "react";
import { getLoyaltyTransactions } from "../api/loyalty.actions";
import type { HistoryFilter } from "./constants";
import type { LoyaltyTransaction } from "./types";

/** Points history list: filter chips and "load more". */
export function useHistory(initial: LoyaltyTransaction[], lastPage: number) {
  const [filter, setFilter] = useState<HistoryFilter>("all");
  const [items, setItems] = useState(initial);
  const [page, setPage] = useState(1);
  const [pages, setPages] = useState(lastPage);
  const [isLoading, setIsLoading] = useState(false);

  const load = async (nextFilter: HistoryFilter, nextPage: number) => {
    setIsLoading(true);
    try {
      const result = await getLoyaltyTransactions(nextFilter, nextPage);
      setItems((current) =>
        nextPage === 1 ? result.data : [...current, ...result.data],
      );
      setPage(result.meta.current_page);
      setPages(result.meta.last_page);
    } finally {
      setIsLoading(false);
    }
  };

  const selectFilter = (next: HistoryFilter) => {
    setFilter(next);
    load(next, 1);
  };

  const loadMore = () => load(filter, page + 1);

  return {
    filter,
    items,
    isLoading,
    hasMore: page < pages,
    selectFilter,
    loadMore,
  };
}
