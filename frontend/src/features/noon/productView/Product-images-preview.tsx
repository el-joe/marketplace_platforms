"use client";
import { Button } from "@/src/components/ui/button";
import { ChevronLeft, ChevronRight, HeartIcon } from "lucide-react";
import Image from "next/image";
import React, { useEffect, useRef, useState } from "react";
import { FreeMode, Navigation, Pagination, Thumbs } from "swiper/modules";
import { Swiper, SwiperSlide } from "swiper/react";
import type { Swiper as SwiperType } from "swiper/types";
import { IProductDetails } from "./types";
import { useWishlistContext } from "@/src/providers/wishlist-provider";
import { Spinner } from "@/src/components/ui/spinner";
import ImageMagnifier from "@/src/components/shared/image-magnifier";
import useLocale from "@/src/hooks/use-locale";

type Props = {
  product: IProductDetails;
};

export default function ProductImagesPreview({ product }: Props) {
  const [isWishlisted, setIsWishlisted] = useState<boolean>(
    product.listing.is_wishlisted,
  );
  const [thumbsSwiper, setThumbsSwiper] = useState<SwiperType>();
  const prevRef = useRef<HTMLButtonElement>(null);
  const nextRef = useRef<HTMLButtonElement>(null);
  const locale = useLocale();
  const { addItem, isMutating, checkItem } = useWishlistContext();
  useEffect(() => {
    (async () => {
      const response = await checkItem(product.listing.listing_id);
      if (!response) return;
      const { data } = response;
      const { in_wishlist } = data;
      setIsWishlisted(in_wishlist);
    })();
  }, [checkItem, product.listing.listing_id]);
  return (
    <div className="flex flex-col-reverse md:flex-row lg:h-173.75! max-h-[calc(100vh-420px)]!s max-h-[calc(100vh-200px)]! min-h-[430px]! overflow-hidden">
      {/* pagination thumbs */}
      <div className="block min-w-17">
        <Swiper
          className="p-2! productSwiperThumbs h-full max-h-[550px]!"
          onSwiper={setThumbsSwiper}
          spaceBetween={"9px"}
          slidesPerView={"auto"}
          dir="ltr"
          freeMode={true}
          watchSlidesProgress={true}
          loop
          breakpoints={{
            768: {
              direction: "vertical",
            },
          }}
          modules={[FreeMode, Thumbs]}
        >
          {product.product.images.map((image, i) => (
            <SwiperSlide
              key={i}
              className="w-fit! h-15! cursor-pointer opacity-55 border-2 border-transparent rounded-lg overflow-hidden bg-gray-5 transition [&.swiper-slide-thumb-active]:opacity-100 [&.swiper-slide-thumb-active]:border-brand-600"
            >
              <Image
                src={image.url || "/images/no-image-available-icon.jpg"}
                alt=""
                width={92}
                height={120}
                className="max-h-full w-14 object-contain"
              />
            </SwiperSlide>
          ))}
        </Swiper>
      </div>
      <div className=" relative w-full md:w-10/12 group h-full overflow-hidden rounded-xl">
        {/* wishlist button */}
        <Button
          variant={"ghost"}
          className={
            "hidden md:grid place-items-center absolute top-0 md:top-2 lg:top-3 p-0! size-10 end-2 lg:end-3 z-10 rounded-full bg-white shadow-e1 hover:bg-brand-50"
          }
          disabled={isMutating}
          onClick={() => {
            addItem({
              listingId: product.listing.listing_id,
              productVariantId: product.variant.id,
            });
          }}
        >
          {isMutating ? (
            <Spinner />
          ) : (
            <HeartIcon
              className={`size-4 md:size-6 ${isWishlisted ? "text-brand-600 fill-brand-600" : ""} `}
            />
          )}
        </Button>
        {/* navigation buttons */}
        <button
          ref={prevRef}
          className="hidden md:grid place-items-center absolute top-1/2 -translate-y-1/2 inset-s-2 z-10 cursor-pointer size-9 rounded-full bg-white text-light shadow-e2 opacity-0 group-hover:opacity-100 transition"
        >
          {locale === "ar" ? (
            <ChevronRight className="size-4" />
          ) : (
            <ChevronLeft className="size-4" />
          )}
        </button>
        <button
          ref={nextRef}
          className="hidden md:grid place-items-center absolute top-1/2 -translate-y-1/2 inset-e-2 z-10 cursor-pointer size-9 rounded-full bg-white text-light shadow-e2 opacity-0 group-hover:opacity-100 transition"
        >
          {locale === "ar" ? (
            <ChevronLeft className="size-4" />
          ) : (
            <ChevronRight className="size-4" />
          )}
        </button>
        {/* preview image */}
        <Swiper
          modules={[Navigation, Thumbs, Pagination]}
          // pagination
          // breakpoints={{
          //   728: {
          //     pagination: { enabled: false },
          //   },
          // }}
          loop
          onBeforeInit={(swiper) => {
            if (
              swiper.params.navigation &&
              typeof swiper.params.navigation !== "boolean"
            ) {
              swiper.params.navigation.prevEl = prevRef.current;
              swiper.params.navigation.nextEl = nextRef.current;
            }
          }}
          spaceBetween={2}
          slidesPerView={1}
          thumbs={{
            swiper: thumbsSwiper,
          }}
          className="w-full! h-full!"
        >
          {product.product.images.map((image, i) => (
            <SwiperSlide key={i} className="select-none h-full!">
              <ImageMagnifier
                src={image.url || "/images/no-image-available-icon.jpg"}
                alt=""
                width={600}
                height={850}
                zoomLevel={1.9}
              />
            </SwiperSlide>
          ))}
        </Swiper>
      </div>
    </div>
  );
}
