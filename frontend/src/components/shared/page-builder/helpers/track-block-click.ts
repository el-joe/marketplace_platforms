import resolveCookie from "@/src/helpers/resolveCookie";
import { getOrCreateSessionId } from "@/src/lib/session-id";
import { apiBaseUrlGlobal } from "@/src/lib/utils";

/** Fire-and-forget page-builder click event (`POST blocks/{id}/click`). */
export async function trackBlockClick(blockId: string, target: string) {
  try {
    const country = await resolveCookie("country");
    fetch(`${apiBaseUrlGlobal}/${country}/blocks/${blockId}/click`, {
      method: "POST",
      keepalive: true,
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({
        click_target: target.slice(0, 500),
        click_target_type: "url",
        session_id: getOrCreateSessionId(),
        device_type: window.matchMedia("(min-width: 1024px)").matches ? "desktop" : "mobile",
      }),
    }).catch(() => {});
  } catch {
    // tracking never blocks navigation
  }
}
