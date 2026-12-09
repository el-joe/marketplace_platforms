import { SizeGuide } from "@/src/components/shared/size-guide/types";
import { CurrencyCode } from "@/src/helpers/get-currency-symbol";
import { IProduct } from "@/types";
import { InternationalShippingIndicator } from "@/types/globals";
import { PlacementBanner } from "@/src/types/placement-banner";

export interface IProductDetails {
  listing: Listing;
  seller: Seller;
  delivery_options: DeliveryOption[];
  best_seller_badge: BestSellerBadge | null;
  coupons: Coupon[];
  payment_options: PaymentOption[];
  product: Product;
  product_attributes: ProductAttribute[];
  variant: Variant;
  other_sellers: OtherSeller[];
  other_variants: Variant[];
  reviews: Reviews;
  frequently_bought_together: FrequentlyBoughtTogether;
  related_products: IProduct[];
  more_from_brand: IProduct[];
  previously_browsed: IProduct[];
  top_picks: IProduct[];
  warranty_plans: Warranty[];
  banner: PlacementBanner | null;
  cross_sell_ad: CrossSellAd | null;
  top_banner?: PlacementBanner | null;
  inline_banner_1: PlacementBanner | null;
  inline_banner_2: PlacementBanner | null;
  is_mega_deal?: boolean;
  is_flash_sale?: boolean;
  flash_sale_ends_at?: string | null;
  promo_badges?: PromoBadge[];
}

export interface PromoBadge {
  id: string;
  label: { ar: string; en: string };
  icon_key: string;
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  icon_color_hex?: string | null;
  sort_order: number;
}

export interface CrossSellAdShippingBadge {
  label: Locales;
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  icon_color_hex?: string | null;
  delivery_days_min: number;
  delivery_days_max: number;
  is_express: boolean;
  show_delivery_time?: boolean;
  delivery_text?: { ar?: string | null; en?: string | null };
}

export interface CrossSellAd {
  impression_id: string;
  listing_id: string;
  campaign_id: string;
  campaign_type: "cpc" | "cpm";
  product_id: string | null;
  product_slug: string | null;
  url_param: string;
  name: Locales;
  thumbnail: string | null;
  price: number;
  currency: CurrencyCode;
  shipping_badge: CrossSellAdShippingBadge | null;
  is_express: boolean;
}

export interface DeliveryOption {
  shipping_method_id: string;
  code: string;
  name: Locales;
  badge_label: Locales;
  is_express: boolean;
  is_primary: boolean;
  shipping_fee: number;
  is_free: boolean;
  estimated_delivery_date: Date;
  order_before_seconds: number | null;
  /** Made-to-order lead time of the buy-box offer (already included in estimated_delivery_date). */
  preparation_days?: number | null;
}

export interface Coupon {
  id: string;
  code: string;
  name: string;
  type: string;
  estimated_saving: number;
  valid_until: Date;
  learn_more_url: string;
  is_bank_offer: boolean;
  bank_name: string;
  title: Locales;
  terms: Locales;
  max_orders_per_customer_per_month: number;
}

export interface Locales {
  ar: string[] | null | string;
  en: string[] | null | string;
}

export interface FrequentlyBoughtTogether {
  items: Item[];
  total_price: number;
  total_price_formatted: string;
  currency: CurrencyCode;
}

export interface Item {
  product_id: string;
  listing_id: string;
  listing_type?: "vendor" | "admin" | "marketer";
  listing_ref: string;
  name: Locales;
  image_url: string;
  price: number;
  price_formatted: string;
  currency: CurrencyCode;
}

export interface Listing {
  listing_id: string;
  listing_type?: "vendor" | "admin" | "marketer";
  listing_ref: string;
  vendor_sku: string | null;
  sku: string;
  price: number;
  /** Was-price; the API only sends it when it is above `price` (a real discount). */
  compare_at_price?: number | string | null;
  discount_pct?: number | null;
  price_formatted: string;
  currency: CurrencyCode;
  condition: string;
  condition_notes: string | null;
  is_admin_listing: boolean;
  is_express_fbn: boolean;
  fulfillment_model: string;
  global_system_type: string;
  status: string;
  max_order_quantity: number;
  total_sold: number;
  rating_avg: number | null;
  rating_count: number;
  is_global_shipping: boolean;
  is_wishlisted: boolean;
  international_shipping?: InternationalShippingIndicator | null;
  /** M2-16: live campaign the listing is in (flash price or quantity campaign). */
  campaign?: ListingCampaign | null;
  /** M2-03: buy-more-save-more tiers of the listing. */
  quantity_offers?: QuantityOffer[];
}

export interface ListingCampaign {
  id: string;
  name_en: string;
  name_ar: string;
  type: "price_discount" | "quantity_bundle" | "both";
  ends_at: string | null;
}

export interface QuantityOffer {
  id: string;
  min_qty: number;
  qualifying_qty: number;
  offer_type: "percent_off" | "amount_off_per_unit" | "free_units";
  value: number | null;
  free_units: number | null;
  availability: "always" | "campaigns_only";
  label: string;
}

export interface OtherSeller {
  listing_id: string;
  listing_type?: "vendor";
  is_selected: boolean;
  listing_ref: string;
  url: string;
  seller_name: string;
  seller_rating: number;
  price: number;
  price_formatted: string;
  currency: CurrencyCode;
  condition: string;
  is_admin_listing: boolean;
  is_express_fbn: boolean;
  shipping_badge: ShippingBadge | null;
}

export interface ShippingBadge {
  label: Locales;
  color_hex: string;
  icon?: string | null;
  text_color_hex: string;
  icon_color_hex?: string | null;
  delivery_days_min: number;
  delivery_days_max: number;
  show_delivery_time?: boolean;
  delivery_text?: { ar?: string | null; en?: string | null };
}

export interface PaymentOption {
  method_type: string;
  provider: string;
  display_name: Locales;
  installments_count: number;
  installment_amount: number;
  label: string;
  provider_logo_path: string;
  learn_more_url: string | null;
}

export interface Product {
  id: string;
  slug: string;
  name: Locales;
  description: Locales;
  brand: Brand | null;
  category: Brand;
  breadcrumbs: Brand[];
  images: Image[];
  rating_avg: number;
  rating_count: number;
  attributes_summary: Locales;
  highlights: Highlight[];
  specifications: Specifications[];
  seo: SEO;
  has_custom_attributes?: boolean;
  custom_attributes?: ProductCustomAttribute[];
  /** Legacy product-level size chart image (made-to-measure products only). */
  size_guide_image?: string | null;
  /** The selling vendor's size map for this listing (made-to-measure products only). */
  size_guide?: SizeGuide | null;
}
export interface ProductCustomAttribute {
  id: string;
  label: string;
  /** Arabic label (M2-34); the storefront falls back to `label`. */
  label_ar?: string | null;
  unit: string | null;
  is_required: boolean;
  sort_order: number;
  type?: "text" | "number" | "select" | "checkbox" | "notes";
  options?: string[];
  size_guide_image?: string | null;
}
export interface Highlight {
  id: string;
  text: Locales;
  position: number;
}
export interface Specifications {
  id: string;
  key: Locales;
  value: Locales;
  position: number;
}

export interface Brand {
  id: string;
  name: Locales;
  slug: string;
  is_verified?: boolean;
  authenticity?: BrandAuthenticity | null;
}

export interface BrandAuthenticity {
  manufacturer_warranty_months: number | null;
  notes: Locales;
  covered_country: Locales;
}

export interface BestSellerBadge {
  rank: number;
  category_name_en: string;
  category_name_ar: string;
  category_slug: string;
  link_url: string;
}

export interface Image {
  url: string;
  is_primary: boolean;
}

export interface SEO {
  title: Locales;
  description: Locales;
}

export interface ProductAttribute {
  attribute_id: string;
  name: Locales;
  values: Value[];
}

export interface Value {
  attribute_value_id: string;
  slug: string;
  value: Locales;
  url: null | string;
  url_param: null | string;
  color_hex: string | null;
  variant_image: string | null;
  selected: boolean;
  disabled: boolean;
  variant_id: null | string;
  listing_id: null | string;
  listing_ref: null | string;
}

export interface Reviews {
  rating_avg: number;
  rating_count: number;
  rating_percentage: number;
  rating_breakdown: RatingBreakdown[];
  items: ReviewsItem[];
}

export interface ReviewsItem {
  id: string;
  rating: number;
  title: null | string;
  body: string;
  is_verified_purchase: boolean;
  helpful_count: number;
  not_helpful_count: number;
  reviewer_name: string;
  created_at: Date;
}

export interface RatingBreakdown {
  stars: number;
  count: number;
  percentage: number;
}

export interface Seller {
  id: string;
  store_name: string;
  rating_avg: number;
  rating_count: number;
  is_admin_listing: boolean;
  vendor_details: VendorDetails;
}
export interface VendorDetails {
  rating_avg: number;
  rating_count: number;
  positive_rating_pct: number;
  item_as_shown_pct: number;
  partner_since_years: null | string;
  warranty_months: null | string;
  easy_returns_enabled: boolean;
  secure_payments_enabled: boolean;
}

export interface Variant {
  id: string;
  sku: string;
  barcode: string | null;
  variant_name: Locales;
  is_default: boolean;
  attributes: Attribute[];
}

export interface Attribute {
  attribute_name: Locales;
  value: Locales;
}

export interface Warranty {
  id: string;
  name: { ar: string; en: string };
  duration_months: number;
  duration_label: { ar: string; en: string };
  features: { ar: string[] | null; en: string[] | null };
  price: number;
  price_type: "flat" | "percentage";
  price_pct: number | null;
  currency: CurrencyCode;
  image_url: string | null;
}
