"use client";

import { useEffect } from "react";
import { useParams } from "next/navigation";
import { getOrCreateSessionId } from "@/src/lib/session-id";
import { apiBaseUrlGlobal } from "@/src/lib/utils";

/**
 * Nawy promotion link / QR code (M2-20): the API records the visit for this browser's session id (the one checkout sends as X-Session-Id), so a purchase from the promoted store or product is attributed to Nawy, then opens the store or product page.
 */
export default function NawyPromoLinkRedirectPage() {
  const params = useParams<{ token: string }>();
  useEffect(() => {
    const channel =
      new URLSearchParams(window.location.search).get("c") === "qr" ? "qr" : "link";
    const sessionId = getOrCreateSessionId();
    const apiOrigin = new URL(apiBaseUrlGlobal).origin;

    const url = new URL(`${apiOrigin}/api/n/${encodeURIComponent(params.token)}`);
    if (sessionId) url.searchParams.set("session_id", sessionId);
    url.searchParams.set("c", channel);

    window.location.replace(url.toString());
  }, [params.token]);

  return (
    <div className="flex min-h-screen items-center justify-center">
      <div className="animate-pulse text-sm text-gray-400">…</div>
    </div>
  );
}
