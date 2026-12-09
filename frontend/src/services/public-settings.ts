import { apiPublicBaseUrlGlobal } from "@/src/lib/utils";

/** Subset of the admin "public" settings (Settings → General) the storefront reads. */
export type PublicSettings = {
  support_email?: string | null;
  support_phone?: string | null;
  live_stream_button_enabled?: boolean;
  /** Celebrity (marketer) stores, pages and products on the storefront. */
  storefront_marketers_enabled?: boolean;
};

/** Server-side: whether celebrity (marketer) stores are shown on the storefront (hidden on error). */
export async function storefrontMarketersEnabled(): Promise<boolean> {
  return (await getPublicSettings()).storefront_marketers_enabled === true;
}

/** Public settings, cached 5 min (same TTL as the API). Never throws. */
export async function getPublicSettings(): Promise<PublicSettings> {
  try {
    const res = await fetch(`${apiPublicBaseUrlGlobal}/settings`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 300 },
    });
    if (!res.ok) return {};
    const body = await res.json();
    return (body?.data ?? {}) as PublicSettings;
  } catch {
    return {};
  }
}
