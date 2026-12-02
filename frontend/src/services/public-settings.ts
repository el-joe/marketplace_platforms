import { apiPublicBaseUrlGlobal } from "@/src/lib/utils";

/** Subset of the admin "public" settings (Settings → General) the storefront reads. */
export type PublicSettings = {
  support_email?: string | null;
  support_phone?: string | null;
  live_stream_button_enabled?: boolean;
};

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
