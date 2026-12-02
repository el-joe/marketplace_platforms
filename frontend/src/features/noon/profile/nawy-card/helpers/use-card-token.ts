"use client";

import { useCallback, useEffect, useState } from "react";
import { getCardToken } from "../api/loyalty.actions";
import { CARD_REFRESH_MS } from "./constants";
import type { CardToken } from "./types";

/** Keeps the Nawy card QR fresh: refreshes every 60 s and when the tab becomes visible again. */
export function useCardToken() {
  const [token, setToken] = useState<CardToken | null>(null);
  const [failed, setFailed] = useState(false);

  const refresh = useCallback(async () => {
    try {
      setToken(await getCardToken());
      setFailed(false);
    } catch {
      setFailed(true);
    }
  }, []);

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect -- first load of an external resource
    refresh();
    const timer = window.setInterval(refresh, CARD_REFRESH_MS);
    const onVisible = () => {
      if (document.visibilityState === "visible") refresh();
    };
    document.addEventListener("visibilitychange", onVisible);
    return () => {
      window.clearInterval(timer);
      document.removeEventListener("visibilitychange", onVisible);
    };
  }, [refresh]);

  return { token, failed, refresh };
}
