import { getOrCreateSessionId } from "@/src/lib/session-id";
import { fetchInstance } from "@/src/lib/utils";

/** M1-01 report: a Nawy Options listing was added to the cart from the upsell strip. */
export const recordUpsellAddService = (adminListingId: string) =>
  fetchInstance("/cart/upsell-events", {
    method: "POST",
    body: JSON.stringify({
      admin_listing_id: adminListingId,
      session_id: getOrCreateSessionId(),
    }),
  }).catch(() => undefined);
