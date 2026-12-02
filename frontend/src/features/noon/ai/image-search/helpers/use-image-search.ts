"use client";
import { useCallback, useState } from "react";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import {
  IImageSearchResult,
  imageSearchClickService,
  imageSearchService,
} from "@/src/services/ai";
import { IMAGE_SEARCH_MAX_BYTES } from "./constants";

type Status = "idle" | "searching" | "done" | "error";

/** Search-by-photo state: upload → results, plus click tracking for results. */
export function useImageSearch() {
  const locale = useLocale();
  const t = useTranslations("ai");
  const [status, setStatus] = useState<Status>("idle");
  const [result, setResult] = useState<IImageSearchResult | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [previewUrl, setPreviewUrl] = useState<string | null>(null);

  const search = useCallback(
    async (file: File) => {
      if (file.size > IMAGE_SEARCH_MAX_BYTES) {
        setError(t("errors.generic"));
        setStatus("error");
        return;
      }
      setPreviewUrl((old) => {
        if (old) URL.revokeObjectURL(old);
        return URL.createObjectURL(file);
      });
      setStatus("searching");
      setError(null);
      setResult(null);
      try {
        const res = await imageSearchService(file, locale);
        setResult(res.data);
        setStatus("done");
      } catch (err) {
        setError((err as Error)?.message || t("errors.generic"));
        setStatus("error");
      }
    },
    [locale, t],
  );

  const reset = useCallback(() => {
    setStatus("idle");
    setResult(null);
    setError(null);
    setPreviewUrl((old) => {
      if (old) URL.revokeObjectURL(old);
      return null;
    });
  }, []);

  const queryId = result?.query_id;
  const trackClick = useCallback(
    (productId: string) => {
      if (!queryId) return;
      imageSearchClickService(queryId, productId).catch(() => {});
    },
    [queryId],
  );

  return { status, result, error, previewUrl, search, reset, trackClick };
}
