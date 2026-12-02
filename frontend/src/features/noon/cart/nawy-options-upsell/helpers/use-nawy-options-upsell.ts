"use client";
import { useEffect, useMemo, useRef } from "react";
import { useQuery } from "@tanstack/react-query";
import { useCartContext } from "@/src/providers/cart-provider";
import { getRecommendationsService } from "../../api/get";
import { recordUpsellAddService } from "../api/upsell.actions";

/**
 * The cart's `nawy_options` recommendation section (admin-picked Nawy listings). Refetches
 * whenever the cart's contents change, so a product added from the strip drops out of it,
 * and reports such adds for the admin's cart-upsell stats.
 */
export function useNawyOptionsUpsell() {
  const { cart } = useCartContext();
  const items = cart?.cart?.items ?? [];
  const cartSignature = items
    .map((item) => `${item.listing_id}:${item.quantity}`)
    .sort()
    .join("|");

  const { data, isLoading } = useQuery({
    queryKey: ["cart-recommendations", "nawy_options", cartSignature],
    queryFn: async () => (await getRecommendationsService()).data,
    enabled: items.length > 0,
    staleTime: 60_000,
  });

  const section = useMemo(
    () => data?.sections?.find((s) => s.section_type === "nawy_options") ?? null,
    [data],
  );

  // Listings shown in the strip that then appear in the cart were added from it.
  const shownIds = useRef(new Set<string>());
  const reported = useRef(new Set<string>());
  useEffect(() => {
    section?.listings.forEach((listing) => shownIds.current.add(listing.listing_id));
  }, [section]);
  useEffect(() => {
    items.forEach((item) => {
      if (shownIds.current.has(item.listing_id) && !reported.current.has(item.listing_id)) {
        reported.current.add(item.listing_id);
        recordUpsellAddService(item.listing_id);
      }
    });
  }, [cartSignature]); // eslint-disable-line react-hooks/exhaustive-deps

  return { section: items.length > 0 ? section : null, isLoading };
}
