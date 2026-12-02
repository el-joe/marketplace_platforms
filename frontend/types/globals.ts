import { CurrencyCode } from "@/src/helpers/get-currency-symbol";

export interface Name {
  ar: null | string;
  en: null | string;
}

export interface MarketerSeller {
  id: string;
  name: string;
  marketer_type: "influencer" | "affiliate" | string;
  profile_slug: string | null;
  profile_url: string | null;
}

export interface Product {
  listing_id: string;
  listing_type: "admin" | "vendor" | "marketer";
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
  images: Images[];
  category_name?: { en: string | null; ar: string | null };
  price: number;
  oldPrice: number;
  discountPercent: number;
  price_formatted: string;
  compare_at_price?: number | null;
  currency: CurrencyCode;
  condition: string;
  is_admin_listing: boolean;
  is_express_fbn: boolean;
  fulfillment_model: string;
  vendor: Vendor;
  marketer?: MarketerSeller | null;
  referral_code?: string | null;
  referral_link?: string | null;
  shipping_badge: ShippingBadge | null;
  rating_avg: null | number;
  rating_count: number;
  total_sold: number;
  /** Flash-sale stock progress; only sent for products of a sale with a real stock cap. */
  deal_progress?: { sold: number; total: number; claimed_percent: number } | null;
  is_wishlisted: boolean;
  is_sponsored: boolean;
  has_custom_attributes?: boolean;
  custom_attributes?: {
    id: string;
    label: string;
    unit: string | null;
    is_required: boolean;
    sort_order: number;
  }[];
  campaign_context?: {
    id: string;
    title: string | null;
    vendor_name: string | null;
  } | null;
  is_mega_deal?: boolean;
  is_flash_sale?: boolean;
  flash_sale_ends_at?: string | null;
  promo_badges?: PromoBadge[];
  international_shipping?: InternationalShippingIndicator | null;
}

export interface PromoBadge {
  id: string;
  label: Name;
  icon_key: string;
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  sort_order: number;
}

/**
 * docs/plans/international_product_shipping.md Phase 6 — present only when
 * the listing's own country differs from the currently-selected storefront
 * country and it's actively eligible to ship there. Null/absent otherwise
 * (the domestic default), so consumers should always guard on its presence.
 */
export interface InternationalShippingIndicator {
  origin_country: {
    id: string;
    name: Name;
  };
  min_eta_days: number;
  max_eta_days: number;
  customs_included: boolean;
}

export interface Images {
  id: string;
  url: string;
  alt: Name;
  is_primary: boolean;
  position: number;
  variant_id: null | string;
}

export interface Category {
  id: string;
  name: Name;
  slug: string;
  image_url?: string | null;
}

export interface Vendor {
  id: string;
  store_name: string;
  rating: number;
}

export interface ShippingBadge {
  label_en?: string;
  label_ar?: string;
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  delivery_days_min: number | null;
  delivery_days_max: number | null;
  label?: Name;
  show_delivery_time?: boolean;
  delivery_text?: { ar?: string | null; en?: string | null };
}

export interface SEO {
  title: null | string;
  description: null | string;
  og_image_url: null | string;
}
