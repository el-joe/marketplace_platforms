"use client";
import { useQuery } from "@tanstack/react-query";
import { getAiFeaturesService } from "../services/ai";
import { useAuthContext } from "../providers/auth-provider";
import useLocale from "./use-locale";

/**
 * Which Nawy AI entry points (search by photo, assistant, try-on) the current
 * visitor may see. Depends on sign-in state because guest access is an admin
 * setting per feature. Cached for 5 minutes; hidden while loading or on error.
 */
export function useAiFeatures() {
  const locale = useLocale();
  const { isLogged } = useAuthContext();

  const { data } = useQuery({
    queryKey: ["ai-features", locale, isLogged],
    queryFn: () => getAiFeaturesService(locale),
    staleTime: 5 * 60 * 1000,
    retry: false,
  });

  return data?.data ?? null;
}
