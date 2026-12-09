"use client";
import { useQuery } from "@tanstack/react-query";
import { getPublicSettings } from "../services/public-settings";

/**
 * Admin → Settings → General "storefront_marketers_enabled": whether celebrity
 * (marketer) stores are shown on the storefront. Hidden while loading or on error.
 */
export function useStorefrontMarketersEnabled(): boolean {
  const { data } = useQuery({
    queryKey: ["public-settings"],
    queryFn: getPublicSettings,
    staleTime: 5 * 60 * 1000,
    retry: false,
  });

  return data?.storefront_marketers_enabled === true;
}
