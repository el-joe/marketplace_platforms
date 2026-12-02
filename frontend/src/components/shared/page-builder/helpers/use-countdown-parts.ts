"use client";
import { useMemo } from "react";
import useCountDown from "@/src/hooks/useCountDown";

/** Countdown to an ISO timestamp as zero-padded parts ("--" until the first tick, so SSR and hydration agree). */
export function useCountdownParts(endsAt: string) {
  // A stable Date: useCountDown restarts its interval whenever the object changes.
  const target = useMemo(() => new Date(endsAt), [endsAt]);
  const { D, H, M, S } = useCountDown(target);
  const days = Number(D);
  return {
    days: Number.isFinite(days) && days > 0 ? String(days).padStart(2, "0") : null,
    daysRaw: D === "-" ? "--" : String(Math.max(0, days || 0)).padStart(2, "0"),
    hours: H,
    minutes: M,
    seconds: S,
  };
}
