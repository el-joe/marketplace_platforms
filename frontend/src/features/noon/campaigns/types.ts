import type { Product } from "@/types/globals";
import type { QuantityOffer } from "@/src/features/noon/productView/types";

export interface CampaignLandingCampaign {
  id: string;
  name_en: string;
  name_ar: string;
  description_en: string | null;
  description_ar: string | null;
  type: "price_discount" | "quantity_bundle" | "both";
  status: string;
  starts_at: string | null;
  ends_at: string | null;
  is_upcoming: boolean;
  banner_url: string | null;
}

export type CampaignProduct = Product & { quantity_offers?: QuantityOffer[] };

export interface CampaignLandingResponse {
  data: { campaign: CampaignLandingCampaign; products: CampaignProduct[] };
}
