import { Category, Name, Product, SEO } from "@/types/globals";
import type { PlacementBanner } from "@/src/types/placement-banner";
import type { IClassifiedSection } from "@/src/features/classified/classifiedList/helpers/types";

export interface PaidAdMeta {
  id: string;
  sig: string;
  advertiser_label: Name;
  pricing_model: "cpm" | "cpc" | "fixed";
}

export interface Block {
  id: string;
  block_type: string;
  position: number;
  device_target: string;
  config: BlockConfig;
  background_color: null | string;
  items?: BlockItem[];
  images?: BlockItem[];
  title?: Name;
  columns?: number;
  rows?: number;
  scrollable?: boolean;
  show_label?: boolean;
  show_badge?: boolean;
  image_shape?: string;
  size_preset?: string;
  aspect_ratio?: string;
  products?: Product[];
  slides?: Slide[];
  banner?: Banner;
  categories?: Category[];
  show_countdown?: boolean;
  seconds_remaining?: number;
  ends_at?: Date;
  /** ISO-8601 (with offset) form of `config.ends_at` on countdown / deal blocks. */
  ends_at_iso?: string | null;
  /** Eyebrow chip of an app_download_banner block. */
  badge?: Name;
  show_view_all?: boolean;
  tiles?: ColumnTile[];
  rows_count?: number;
  /** quick_entries block (M1-07): visible entry tiles with resolved storefront paths. */
  entries?: QuickEntry[];
  // card_style?: "normal" | "special";

  // ── Page builder v2 additions (SPEC §7) ──────────────────────────────
  /** `text` on newsletter / app-download / countdown blocks. */
  subtitle?: Name;
  /** product_row / mega_deals: resolved storefront path of "View all". */
  view_all_url?: string | null;
  /** flash_sale: the live sale, null when nothing is live. */
  sale?: FlashSaleMeta | null;
  /** search_trends */
  terms?: string[];
  show_icons?: boolean;
  /** brand_strip */
  brands?: BlockBrand[];
  /** featured_marketers */
  marketers?: FeaturedMarketer[];
  /** classified_showcase */
  sections?: IClassifiedSection[];
  /** placement_banner */
  placement?: string;
  banners?: PlacementBanner[];
  /** app_download_banner */
  app_store_url?: string | null;
  play_store_url?: string | null;
  phone_mockup_url?: string | null;
  /** newsletter_signup */
  subscribe_url?: string;
  placeholder_email?: Name;
  button_label?: Name;
}

export interface FlashSaleMeta {
  id: string;
  title: Name;
  ends_at: string | null;
  seconds_remaining: number | null;
}

export interface BlockBrand {
  id: string;
  name: Name;
  slug: string;
  logo_url: string | null;
  browse_url: string;
  /** A path the storefront serves (the brand's search results). */
  storefront_url?: string | null;
}

export interface FeaturedMarketer {
  name: string | null;
  slug: string | null;
  avatar_url: string | null;
  followers_count?: number | null;
}

/** `items[]` of a `value_props` block (same key as ad-image items, different shape). */
export interface ValuePropItem {
  icon: string | null;
  title: Name;
  text: Name;
}

export interface BlockConfig {
  rows?: string;
  columns?: string;
  title_ar?: null | string;
  title_en?: null | string;
  scrollable?: number;
  show_badge?: number;
  show_label?: number;
  image_shape?: string;
  size_preset?: string;
  aspect_ratio?: null | string;
  source?: string;
  category_id?: null | string;
  max_products?: string;
  show_ratings?: number;
  flash_sale_id?: null | string;
  items_per_row?: string;
  show_view_all?: number;
  view_all_url?: string | null;
  scrollable_row?: number;
  show_discount_badge?: number;
  loop?: number;
  show_dots?: number;
  show_arrows?: number;
  height_desktop?: string;
  autoplay_seconds?: string;
  max_items?: string;
  show_product_count?: number;
  banner_id?: string;
  mobile_aspect_ratio?: string;
  ends_at?: string;
  show_countdown?: number;
  tiles?: ConfigTile[];
  grid_cols?: string;
  grid_rows?: string;
  is_announcement?: boolean;
  rows_count?: string;
  card_style?: "normal" | "special";
  content_html_en?: null | string;
  content_html_ar?: null | string;
  text_align?: "left" | "center" | "right" | "justify";
  max_width?: null | string;
  // v2 kinds that are read straight from the block config
  subtitle_en?: null | string;
  subtitle_ar?: null | string;
  cta_label_en?: null | string;
  cta_label_ar?: null | string;
  cta_url?: null | string;
  background_color?: null | string;
  text_color?: null | string;
  /** video_banner */
  video_url?: null | string;
  poster_url?: null | string;
  poster_url_ar?: null | string;
  autoplay?: boolean | number;
  muted?: boolean | number;
  /** divider */
  style?: "solid" | "dashed" | "dotted" | "space" | string;
  color?: null | string;
  margin_top?: number | string;
  margin_bottom?: number | string;
  /** app_download_banner */
  phone_mockup_url?: null | string;
  phone_mockup_url_ar?: null | string;
  /** placement_banner */
  placement?: string;
}

export interface Slide {
  id: string;
  position: number;
  desktop_url: Name;
  mobile_url: Name;
  title: Name;
  subtitle: Name;
  /** Eyebrow chip above the title. */
  badge?: Name;
  cta_label: Name;
  cta_url: string;
  cta_open_new_tab: boolean;
  text_color: string;
  text_position: string;
  overlay_opacity: number;
  link_type: null | string;
  link_reference_id: null | string;
  is_paid?: boolean;
  is_external?: boolean;
  ad?: PaidAdMeta | null;
}

export interface Banner {
  /** Desktop image per locale; null on a device the banner does not target. */
  image_url: Name;
  /** Mobile image per locale (falls back to the desktop upload); null when not targeted. */
  mobile_image_url: Name;
  device_target?: "all" | "desktop" | "mobile" | "app" | null;
  /** Admin-entered banner title / subtitle / CTA label. */
  title?: Name;
  subtitle?: Name;
  cta_label?: Name;
  /** Block-level additions of a `full_banner` block: eyebrow chip, caption colour and side. */
  badge?: Name;
  text_color?: string | null;
  text_position?: string | null;
  link_url: string;
  link_type: string;
  link_reference_id: null | string;
  alt_text: Name;
  aspect_ratio: string;
  mobile_aspect_ratio: string;
  is_paid?: boolean;
  is_external?: boolean;
  ad?: PaidAdMeta | null;
}

export interface ConfigTile {
  label_ar: null | string;
  label_en: null | string;
  link_url: string;
  image_url_en: string;
  image_url_ar: null | string;
  badge_label_ar: null | string;
  badge_label_en: null | string;
}

export interface ColumnTile {
  label: Name;
  badge: Name;
  /** "Shop now" line of the horizontal promo tiles. */
  cta_label?: Name;
  image_url: Name;
  link_url: string;
  is_paid?: boolean;
  is_external?: boolean;
  ad?: PaidAdMeta | null;
}

export interface QuickEntry {
  key: "celebrity_stores" | "global_categories" | "classifieds" | "custom" | string;
  title: Name;
  /** Storefront path ("/marketers") or an https URL. */
  href: string;
  image_url: { ar: string | null; en: string | null };
  subtitle?: { ar: string | null; en: string | null };
  /** Image alt text (admin-written, both languages); null = decorative. */
  alt?: { ar: string | null; en: string | null };
  /** Glyph chosen by the admin (store, globe, tag, clock, …); null = the key's own. */
  icon?: string | null;
}

export interface BlockItem {
  image_url: Name;
  link_url: string | null;
  title: Name;
  subtitle: Name;
  badge: Name;
  id: string;
  position: number;
  url: Name;
  /** v2: mobile artwork per locale (null → the desktop image is used). */
  mobile_url?: Name;
  cta_label?: Name;
  text_color?: string | null;
  text_position?: string | null;
  link_open_new_tab: boolean;
  alt_text: Name;
  show_title_overlay: boolean;
  aspect_ratio: string;
  is_paid: boolean;
  is_external?: boolean;
  ad?: PaidAdMeta | null;
}

export interface PageBuilder {
  page_id: string;
  page_type: string;
  version: number;
  seo: SEO;
  sections: PageBuilderSection[];
  blocks: unknown[];
  has_sections: boolean;
  total_block_count: number;
}

export type SectionDeviceTarget = "all" | "desktop" | "mobile" | "app";

/** Section-level settings of a v2 template section (all optional in the DB, always present in the API). */
export interface SectionSettings {
  title?: Name;
  subtitle?: Name;
  cta?: { label?: Name; url?: string | null };
  heading_style?: "plain" | "ribbon";
  accent_color?: string | null;
  spacing?: "compact" | "normal" | "relaxed";
  container?: "boxed" | "full";
}

export interface PageBuilderSection {
  id: string;
  name: string;
  /** v2: template key (`hero_side_banner`…); null/absent on rows not converted yet. */
  template?: string | null;
  template_version?: number;
  device_target?: SectionDeviceTarget;
  settings?: SectionSettings | null;
  /** v2: hydrated blocks by slot key (same objects as `blocks` / `columns`). */
  slots?: Record<string, Block | null | undefined> | null;
  /** Preview endpoint only: the section is disabled on the live page. */
  is_hidden?: boolean;
  position: number;
  layout: "stack" | "columns";
  columns_config: ColumnsConfig | null;
  background_color: null | string;
  background_image_url: Name;
  background_image_type?: "section" | "header";
  max_width: null | string;
  padding_top: number;
  padding_bottom: number;
  columns: Array<Block[]>;
  blocks: Block[];
}

export interface ColumnsConfig {
  columns: number;
  widths: string;
}
