import { CurrencyCode } from "@/src/helpers/get-currency-symbol";
import { InternationalShippingIndicator, Name, PromoBadge } from "./globals";

export interface IProduct {
  listing_id: string;
  listing_type: string;
  listing_ref: string;
  sku: string;
  vendor_sku: null | string;
  product_id: string;
  product_slug: string;
  slug: string;
  variant_id: string;
  variant_slug: string;
  product_url: string;
  url_param: string;
  variant_name: Name;
  variant_image: string;
  primary_image: string;
  name_en: string;
  name_ar: string;
  thumbnail: string;
  category_name?: { en: string | null; ar: string | null };
  price: number;
  oldPrice: number;
  discountPercent: number;
  price_formatted: string;
  compare_at_price?: number | null;
  currency: CurrencyCode;
  condition: Condition;
  is_admin_listing: boolean;
  is_express_fbn: boolean;
  fulfillment_model: FulfillmentModel;
  vendor: Vendor | null;
  shipping_badge: ShippingBadge | null;
  rating_avg: number;
  rating_count: number;
  total_sold: number;
  /** Flash-sale stock progress; only sent for products of a sale with a real stock cap. */
  deal_progress?: { sold: number; total: number; claimed_percent: number } | null;
  is_wishlisted: boolean;
  is_sponsored: boolean;
  images?: Images[];
  has_custom_attributes?: boolean;
  custom_attributes?: {
    id: string;
    label: string;
    unit: string | null;
    is_required: boolean;
    sort_order: number;
  }[];
  is_mega_deal?: boolean;
  is_flash_sale?: boolean;
  flash_sale_ends_at?: string | null;
  promo_badges?: PromoBadge[];
  international_shipping?: InternationalShippingIndicator | null;
}

export interface Images {
  id: string;
  url: string;
  alt: { en: string | null; ar: string | null };
  is_primary: boolean;
  position: number;
  variant_id: null | string;
}

export enum Condition {
  LikeNew = "like_new",
  New = "new",
}

export enum FulfillmentModel {
  Fbm = "fbm",
  Fbn = "fbn",
}

export interface ShippingBadge {
  label: {
    ar: string;
    en: string;
  };
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  badge_image_url: string | null;
  delivery_days_min: number | null;
  delivery_days_max: number | null;
  is_express: boolean;
  show_delivery_time?: boolean;
  delivery_text?: { ar?: string | null; en?: string | null };
}

export interface Vendor {
  id: string;
  store_name: string;
  rating: number;
}
