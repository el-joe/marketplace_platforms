import type { Country } from "@/types";

/**
 * Country name in the storefront language. The countries API only returns the
 * English `name`, so the ISO code is localised with Intl.DisplayNames (falls
 * back to the API name when the runtime has no data for it).
 */
export function countryDisplayName(
  country: Pick<Country, "name" | "iso_code_2"> | undefined,
  locale: string,
): string | undefined {
  if (!country) return undefined;
  try {
    return (
      new Intl.DisplayNames([locale], { type: "region" }).of(
        country.iso_code_2,
      ) ?? country.name
    );
  } catch {
    return country.name;
  }
}
