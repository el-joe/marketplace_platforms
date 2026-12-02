import { Banner } from "../sections/banner";
import { CategoryPills } from "../sections/category-pills";
import { FlashSale } from "../sections/flash-sale";
import HeroSlider from "../sections/hero-slider";
import { HtmlContent } from "../sections/html-content";
import ImagesGrid from "../sections/images-grid";
import { ImagesSlider } from "../sections/images-slider";
import MegaDeals from "../sections/mega-deals";
import { ProductsSlider } from "../sections/products-slied";
import { QuickEntries } from "../sections/quick-entries";

export const blocks = {
  hero_slider: HeroSlider,
  full_banner: Banner,
  image_slider: ImagesSlider,
  mega_deals: MegaDeals,
  product_row: ProductsSlider,
  ad_images_2col: ImagesGrid,
  ad_images_3col: ImagesGrid,
  ad_images_4col: ImagesGrid,
  promo_tiles: ImagesGrid,
  flash_sale: FlashSale,
  text_block: HtmlContent,
  category_pills: CategoryPills,
  quick_entries: QuickEntries,
};
