import type { ComponentType } from "react";
import AppDownload from "./app-download";
import BannerDuo from "./banner-duo";
import BannerFull from "./banner-full";
import BannerQuad from "./banner-quad";
import BannerSplit from "./banner-split";
import BannerTrio from "./banner-trio";
import BrandStrip from "./brand-strip";
import CategoryCircles from "./category-circles";
import CategoryQuadCards from "./category-quad-cards";
import ClassifiedsShowcase from "./classifieds-showcase";
import CountdownBanner from "./countdown-banner";
import DealOfDay from "./deal-of-day";
import DealsCluster from "./deals-cluster";
import Divider from "./divider";
import FeaturedMarketers from "./featured-marketers";
import FeaturedMosaic from "./featured-mosaic";
import FlashSale from "./flash-sale";
import HeroCardsOverlay from "./hero-cards-overlay";
import HeroFull from "./hero-full";
import HeroSideBanner from "./hero-side-banner";
import HeroSideStack from "./hero-side-stack";
import ImageCarousel from "./image-carousel";
import MegaDeals from "./mega-deals";
import Newsletter from "./newsletter";
import PlacementBanner from "./placement-banner";
import ProductCarousel from "./product-carousel";
import ProductGrid from "./product-grid";
import ProductSpotlight from "./product-spotlight";
import QuickEntries from "./quick-entries";
import RichText from "./rich-text";
import SearchTrends from "./search-trends";
import ValueProps from "./value-props";
import VideoSpotlight from "./video-spotlight";
import type { TemplateProps } from "./types";

/**
 * Template key (the contract with the backend registry, SPEC §2) → component.
 * Adding a template = one component file + one line here. `legacy_*` keys are
 * deliberately absent: those sections render through the old DynamicLayout.
 */
export const templates: Record<string, ComponentType<TemplateProps>> = {
  // Hero
  hero_full: HeroFull,
  hero_side_banner: HeroSideBanner,
  hero_side_stack: HeroSideStack,
  hero_cards_overlay: HeroCardsOverlay,
  // Banners & tiles
  banner_full: BannerFull,
  banner_split: BannerSplit,
  banner_duo: BannerDuo,
  banner_trio: BannerTrio,
  banner_quad: BannerQuad,
  featured_mosaic: FeaturedMosaic,
  image_carousel: ImageCarousel,
  // Products & deals
  product_carousel: ProductCarousel,
  product_grid: ProductGrid,
  product_spotlight: ProductSpotlight,
  flash_sale: FlashSale,
  deals_cluster: DealsCluster,
  mega_deals: MegaDeals,
  deal_of_day: DealOfDay,
  // Discovery
  category_circles: CategoryCircles,
  category_quad_cards: CategoryQuadCards,
  brand_strip: BrandStrip,
  quick_entries: QuickEntries,
  search_trends: SearchTrends,
  // Engagement & content
  countdown_banner: CountdownBanner,
  video_spotlight: VideoSpotlight,
  rich_text: RichText,
  newsletter: Newsletter,
  value_props: ValueProps,
  app_download: AppDownload,
  divider: Divider,
  // Marketplace
  featured_marketers: FeaturedMarketers,
  classifieds_showcase: ClassifiedsShowcase,
  placement_banner: PlacementBanner,
};

/** True when the section is drawn by a v2 template (not the legacy layout). */
export const isTemplateSection = (template: string | null | undefined) =>
  !!template && Object.hasOwn(templates, template);
