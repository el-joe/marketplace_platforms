import { PageBuilder } from "@/src/components/shared/page-builder/types";
import { CurrencyCode } from "@/src/helpers/get-currency-symbol";
import { PlacementBanner } from "@/src/types/placement-banner";

export interface IHome {
  /** `null` when the country has no published home page. */
  page_builder: PageBuilder | null;
  has_page_builder: boolean;
  /** Admin banner placements of the home page (null = nothing live). */
  placement_banners?: {
    hero?: PlacementBanner | null;
    secondary_left?: PlacementBanner | null;
    secondary_right?: PlacementBanner | null;
    midpage?: PlacementBanner | null;
  };
  meta: Meta;
}

export interface Meta {
  country_code: string;
  currency: CurrencyCode;
  locale: string;
}
