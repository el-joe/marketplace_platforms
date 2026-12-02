"use client";

import { useEffect } from "react";
import { useParams } from "next/navigation";
import { getOrCreateSessionId } from "@/src/lib/session-id";
import { apiBaseUrlGlobal } from "@/src/lib/utils";

/**
 * Classified barcode / share link (M2-22): the API records the scan, then opens the classified listing.
 */
export default function ClassifiedLinkRedirectPage() {
  const params = useParams<{ token: string }>();
  useEffect(() => {
    const channel =
      new URLSearchParams(window.location.search).get("c") === "qr" ? "qr" : "link";
    const sessionId = getOrCreateSessionId();
    const apiOrigin = new URL(apiBaseUrlGlobal).origin;

    const url = new URL(`${apiOrigin}/api/cl/${encodeURIComponent(params.token)}`);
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
