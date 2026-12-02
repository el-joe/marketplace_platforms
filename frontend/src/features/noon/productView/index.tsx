"use server";
import CarouselProducts from "@/src/components/shared/CarouselProducts";
import { Breadcrumb } from "@/src/components/ui/breadcrumb";
import { Separator } from "@/src/components/ui/separator";
import BaseInfo from "@/src/features/noon/productView/base-info";
import BoughtTogether from "@/src/features/noon/productView/BoughtTogether";
import CouponsSlide from "@/src/features/noon/productView/coupons-slide";
import DeliveryInformation from "@/src/features/noon/productView/delivery-information";
import ExtendedWarranty from "@/src/features/noon/productView/ExtendedWarranty";
import FloatingCartButton from "@/src/features/noon/productView/floating-cart-button";
import { resolveListingType } from "@/src/features/noon/productView/helpers/resolve-listing-type";
import PaymentDiscount from "@/src/features/noon/productView/payment-discount";
import ProductImagesPreview from "@/src/features/noon/productView/Product-images-preview";
import ProductOverview from "@/src/features/noon/productView/product-overview";
import { getTranslations } from "next-intl/server";
import { PlacementBanner } from "@/src/components/shared/placement-banner";
import { getProduct } from "./api/get";
import getLocale from "@/src/helpers/getLocale";
import Variants from "./variants";
import SellerCard from "./seller-card";
import RatingAndReviews from "./rating-and-reviews";
import { WarrantySelectionProvider } from "./warranty-selection-context";
import AdBar from "./ad-bar";
import AddedToCartSheet from "./added-to-cart-sheet";
import FloatingProductSummary from "./floating-product-summary";
import InlineBannerSlot from "./inline-banner-slot";
import SmallScreenHeader from "./small-screen-header";
import SmallScreenPrice from "./small-screen-price";
import TryOn from "./try-on";
import CartButton from "./cart-button";
import CustomMeasurements from "./custom-measurements";
import { CustomMeasurementsProvider } from "./custom-measurements/helpers/custom-measurements-context";

export default async function ProductView({ slug }: { slug: string }) {
  const t = await getTranslations("productView");
  const locale = await getLocale();
  const productData = await getProduct(slug);
  return (
    <>
      {productData.cross_sell_ad && <AdBar ad={productData.cross_sell_ad} />}
      <div className="bg-gray-5 pb-10 pt-1">
      <div className="container">
        <WarrantySelectionProvider productData={productData}>
          <CustomMeasurementsProvider
            attributes={
              productData.product.has_custom_attributes
                ? (productData.product.custom_attributes ?? [])
                : []
            }
          >
          {/* breadcrumb */}
          <Breadcrumb
            list={[
              { label: t("home"), href: "/" },
              ...productData.product.breadcrumbs.map((e) => ({
                label: e.name[locale] as string,
                href: `/${e.slug}`,
              })),
            ]}
            containerClasses="py-3"
          />
          {productData.top_banner && (
            <div className="mb-3">
              <InlineBannerSlot banner={productData.top_banner} />
            </div>
          )}
          <SmallScreenHeader product={productData} />
          {/* top three cols (images overview, core info & shipping options..., add to cart box) */}
          <div className="grid grid-cols-1 lg:grid-cols-22 gap-3 lg:gap-6 items-start">
            {/* product images preview - col one */}
            <div className="lg:col-span-8 lg:sticky top-28 rounded-2xl bg-white p-2 md:p-3 shadow-e1">
              <ProductImagesPreview product={productData} />
              {/* M2-10 virtual try-on (shown only when the category has a live try-on type) */}
              <TryOn
                listingId={productData.listing.listing_id}
                listingType={resolveListingType(productData.listing)}
              >
                <CartButton
                  listingId={productData.listing.listing_id}
                  listingType={resolveListingType(productData.listing)}
                  hasCustomAttributes={!!productData.product.has_custom_attributes}
                  customAttributes={productData.product.custom_attributes ?? []}
                  sizeGuide={productData.product.size_guide}
                  sizeGuideImage={productData.product.size_guide_image}
                />
              </TryOn>
            </div>
            {/* col two */}
            <div className="lg:col-span-9 rounded-2xl bg-white p-4 lg:p-6 shadow-e1">
              <BaseInfo product={productData} />
              <SmallScreenPrice product={productData} />
              {/* small screen coupons */}
              {!!productData.coupons.length && (
                <div className="md:hidden mb-2">
                  <CouponsSlide coupons={productData.coupons} />
                </div>
              )}
              {/* delivery options */}
              {!!productData.delivery_options.length && (
                <>
                  <Separator className={"hidden md:block my-6"} />
                  <DeliveryInformation
                    deliveryOptions={productData.delivery_options}
                  />
                </>
              )}
              {!!productData.coupons.length && (
                <div className="hidden md:block">
                  <Separator className={"hidden md:block my-6"} />
                  <CouponsSlide coupons={productData.coupons} />
                </div>
              )}
              {!!productData.payment_options.length && (
                <>
                  <Separator className={"hidden md:block my-6"} />
                  <PaymentDiscount paymentsData={productData.payment_options} />
                </>
              )}
              {!!productData.product_attributes.length && (
                <>
                  <Separator className={"hidden md:block my-6"} />
                  <Variants
                    variantsData={productData.product_attributes}
                    sizeGuide={productData.product.size_guide}
                  />
                </>
              )}
              {/* M2-34: measurements entered here, before add-to-cart (not in the cart) */}
              {!!productData.product.has_custom_attributes && (
                <div className="mt-4 md:mt-6">
                  <CustomMeasurements
                    productId={productData.product.id}
                    sizeGuide={productData.product.size_guide}
                    sizeGuideImage={productData.product.size_guide_image}
                  />
                </div>
              )}
              {!!productData.warranty_plans.length && (
                <>
                  <Separator className={"hidden md:block my-6"} />
                  <ExtendedWarranty
                    warrantiesData={productData.warranty_plans}
                    listingId={productData.listing.listing_id}
                  />
                </>
              )}
              {productData.inline_banner_1 && (
                <InlineBannerSlot banner={productData.inline_banner_1} />
              )}
              {productData.inline_banner_2 && (
                <InlineBannerSlot banner={productData.inline_banner_2} />
              )}
              {productData.frequently_bought_together.items.length > 1 && (
                <>
                  <Separator className={"my-6"} />
                  <BoughtTogether
                    boughtTogetherData={productData.frequently_bought_together}
                  />
                </>
              )}
            </div>
            {/* col three */}
            <div className="lg:col-span-5 lg:sticky top-28">
              {/* seller data */}
              <SellerCard productData={productData} />
              <PlacementBanner banner={productData.banner} variant="product" />
            </div>
          </div>
          <section className="mt-6 rounded-2xl bg-white px-4 pb-6 lg:px-6 shadow-e1">
          <ProductOverview
            overviewData={{
              highlights: productData.product.highlights,
              overview: productData.product.description,
              specification: productData.product.specifications,
            }}
          />
          </section>
          <section className="mt-6 rounded-2xl bg-white px-4 lg:px-6 shadow-e1">
            <RatingAndReviews reviews={productData.reviews} />
          </section>
          {/* Product rails: each sits on its own white surface; an empty rail
              renders nothing, so its wrapper collapses (empty:hidden). */}
          <div className="mt-6 rounded-2xl bg-white shadow-e1 empty:hidden [&>.container]:px-4 lg:[&>.container]:px-6">
          <CarouselProducts title={t("customersAlsoViewed")} />
          </div>
          {!!productData.related_products.length && (
            <div className="mt-6 rounded-2xl bg-white shadow-e1 empty:hidden [&>.container]:px-4 lg:[&>.container]:px-6">
            <CarouselProducts
              title={t("relatedProducts")}
              items={productData.related_products}
            />
            </div>
          )}
          {!!productData.more_from_brand.length && (
            <div className="mt-6 rounded-2xl bg-white shadow-e1 empty:hidden [&>.container]:px-4 lg:[&>.container]:px-6">
            <CarouselProducts
              title={`${t("moreFrom")} ${productData.product.brand?.name.en ?? ""}`}
              items={productData.more_from_brand}
            />
            </div>
          )}
          {!!productData.previously_browsed.length && (
            <div className="mt-6 rounded-2xl bg-white shadow-e1 empty:hidden [&>.container]:px-4 lg:[&>.container]:px-6">
            <CarouselProducts
              title={t("previouslyBrowsed")}
              items={productData.previously_browsed}
            />
            </div>
          )}
          {!!productData.top_picks.length && (
            <div className="mt-6 rounded-2xl bg-white shadow-e1 empty:hidden [&>.container]:px-4 lg:[&>.container]:px-6">
            <CarouselProducts
              title={t("topPicksForYou")}
              items={productData.top_picks}
            />
            </div>
          )}
          {/* floating add to cart button for small screens */}
          <FloatingCartButton
            listingId={productData.listing.listing_id}
            listingType={resolveListingType(productData.listing)}
            hasCustomAttributes={!!productData.product.has_custom_attributes}
            customAttributes={productData.product.custom_attributes ?? []}
          sizeGuide={productData.product.size_guide}
          sizeGuideImage={productData.product.size_guide_image}
          />
          <FloatingProductSummary product={productData} />
          {/* added to cart side sheet */}
          <AddedToCartSheet productData={productData} />
          </CustomMeasurementsProvider>
        </WarrantySelectionProvider>
      </div>
      </div>
    </>
  );
}
