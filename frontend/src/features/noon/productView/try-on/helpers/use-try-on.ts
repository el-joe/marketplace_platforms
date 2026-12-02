"use client";
import { useCallback, useEffect, useRef, useState } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { useAuthContext } from "@/src/providers/auth-provider";
import {
  ITryOnSession,
  deleteTryOnSessionService,
  getTryOnAvailabilityService,
  getTryOnSessionService,
  startTryOnService,
  tryOnFeedbackService,
} from "@/src/services/ai";
import { TRY_ON_MAX_BYTES, TRY_ON_POLL_LIMIT_MS, TRY_ON_POLL_MS } from "./constants";

export type TryOnStep = "consent" | "pick" | "processing" | "result" | "error";

/** Virtual try-on flow for one listing: availability, consent → photo → polling → result. */
export function useTryOn(listingType: "vendor" | "admin" | null, listingId: string) {
  const locale = useLocale();
  const t = useTranslations("ai");
  const { isLogged } = useAuthContext();
  const queryClient = useQueryClient();
  const availabilityKey = ["tryon-availability", listingType, listingId, isLogged, locale];

  const { data: availability } = useQuery({
    queryKey: availabilityKey,
    queryFn: () => getTryOnAvailabilityService(listingType!, listingId, locale),
    enabled: !!listingType,
    staleTime: 60 * 1000,
    retry: false,
  });

  const [step, setStep] = useState<TryOnStep>("consent");
  const [session, setSession] = useState<ITryOnSession | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [isBusy, setIsBusy] = useState(false);
  const [feedbackSent, setFeedbackSent] = useState(false);
  const [deleted, setDeleted] = useState(false);
  const pollStarted = useRef<number>(0);
  const sessionId = session?.id;

  const refreshAvailability = useCallback(
    () => queryClient.invalidateQueries({ queryKey: ["tryon-availability"] }),
    [queryClient],
  );

  // Poll the session every few seconds while the AI job is running.
  useEffect(() => {
    if (step !== "processing" || !sessionId) return;
    pollStarted.current = Date.now();
    const timer = setInterval(async () => {
      try {
        const res = await getTryOnSessionService(sessionId, locale);
        if (res.data.status === "completed") {
          setSession(res.data);
          setStep("result");
          refreshAvailability();
        } else if (res.data.status === "failed") {
          setError(res.data.error || t("errors.generic"));
          setStep("error");
          refreshAvailability();
        } else if (Date.now() - pollStarted.current > TRY_ON_POLL_LIMIT_MS) {
          setError(t("errors.generic"));
          setStep("error");
        }
      } catch (err) {
        setError((err as Error)?.message || t("errors.generic"));
        setStep("error");
      }
    }, TRY_ON_POLL_MS);
    return () => clearInterval(timer);
  }, [step, sessionId, locale, t, refreshAvailability]);

  const start = useCallback(
    async (file: File) => {
      if (!listingType) return;
      if (file.size > TRY_ON_MAX_BYTES) {
        setError(t("errors.generic"));
        setStep("error");
        return;
      }
      setIsBusy(true);
      setError(null);
      setFeedbackSent(false);
      setDeleted(false);
      try {
        const res = await startTryOnService(file, listingType, listingId, locale);
        setSession(res.data);
        setStep("processing");
      } catch (err) {
        setError((err as Error)?.message || t("errors.generic"));
        setStep("error");
      } finally {
        setIsBusy(false);
      }
    },
    [listingId, listingType, locale, t],
  );

  const removePhoto = useCallback(async () => {
    if (!sessionId) return;
    setIsBusy(true);
    try {
      await deleteTryOnSessionService(sessionId);
      setDeleted(true);
      setSession((prev) => (prev ? { ...prev, result_url: null } : prev));
    } catch (err) {
      setError((err as Error)?.message || t("errors.generic"));
    } finally {
      setIsBusy(false);
    }
  }, [sessionId, t]);

  const sendFeedback = useCallback(
    async (rating: 1 | -1) => {
      if (!sessionId) return;
      setFeedbackSent(true);
      await tryOnFeedbackService(sessionId, rating).catch(() => {});
    },
    [sessionId],
  );

  const restart = useCallback(() => {
    setSession(null);
    setError(null);
    setDeleted(false);
    setFeedbackSent(false);
    setStep("pick");
  }, []);

  const resetOnClose = useCallback(() => {
    if (step === "processing") return; // keep polling state if the job is still running
    setSession(null);
    setError(null);
    setDeleted(false);
    setFeedbackSent(false);
    setStep("consent");
  }, [step]);

  return {
    availability: availability?.data ?? null,
    isLogged,
    step,
    setStep,
    session,
    error,
    isBusy,
    deleted,
    feedbackSent,
    start,
    removePhoto,
    sendFeedback,
    restart,
    resetOnClose,
  };
}
