import Price from "@/src/components/shared/Price";
import Image from "next/image";
import React from "react";
import { IPrepareCheckout } from "./types/checkout.type";
import { useTranslations } from "next-intl";
import { Swiper, SwiperSlide } from "swiper/react";
import useLocale from "@/src/hooks/use-locale";
import { getImageURL } from "@/src/helpers/get-image-url";
import { getListingImage } from "@/src/types/media";
import { XIcon } from "lucide-react";
import { Navigation } from "swiper/modules";
import { formatDeliveryDate } from "@/src/helpers/delivery-estimate";
import DistanceDeliveryNote from "@/src/components/shared/distance-delivery-note";

export default function ItemsList({
  shipment_groups,
}: {
  shipment_groups: IPrepareCheckout["shipment_groups"];
}) {
  return (
    <div className="flex flex-col gap-4">
      {shipment_groups.map((group, index) => (
        <Shipment
          key={group.shipping_method?.id ?? `shipment-${index}`}
          group={group}
          index={index + 1}
        />
      ))}
    </div>
  );
}

const Shipment = ({
  group,
  index,
}: {
  group: IPrepareCheckout["shipment_groups"][0];
  index: number;
}) => {
  const t = useTranslations("checkout");
  const locale = useLocale();
  const deliveryDate = formatDeliveryDate(
    group.shipping_method?.estimated_delivery_date,
    locale,
  );

  return (
    <div className="bg-white rounded-2xl shadow-e1">
      <div className="flex gap-2 items-center px-4 pt-4 pb-2 lg:px-5">
        <h3 className="text-base font-bold text-light">
          {t("shipment")} {index}
        </h3>
        <p className="py-1 px-2 rounded-full bg-gray-2 text-gray text-xs">
          {group?.items_count} {t("items")}
        </p>
      </div>
      <DistanceDeliveryNote pricing={group.distance_pricing} className="px-3" />
      <Swiper
        slidesPerView={group.items_count > 1 ? 2 : 1}
        navigation
        modules={[Navigation]}
        className="px-2!"
      >
        {group.items.map((item) => (
          <SwiperSlide key={item.listing_id}>
            <div className="flex items-start gap-2 py-5">
              {/* item thumbnail + qtu control */}
              <div className="relative w-21 md:w-24 lg:w-28 xl:w-32 h-fit">
                <div className="rounded-[16px] w-full h-fit max-h-48 overflow-hidden">
                  <Image
                    src={getImageURL(getListingImage(item))}
                    alt={
                      locale === "ar"
                        ? item.product_name_ar
                        : item.product_name_en
                    }
                    width={160}
                    height={280}
                    className="object-contain"
                  />
                  <div className="absolute bottom-1 right-1 font-semibold border border-border p-1 rounded-sm bg-white flex W-7 h-7 text-sm">
                    <span>x</span>
                    <span>{item.quantity}</span>
                  </div>
                </div>
              </div>
              <div className="flex-1">
                <h4 className="text-light mb-2 text-sm md:text-base">
                  {locale === "ar"
                    ? item.product_name_ar
                    : item.product_name_en}
                </h4>
                <Price currentPrice={item.unit_price} />
              </div>
            </div>
          </SwiperSlide>
        ))}
      </Swiper>

      <div className="flex justify-between items-center h-12">
        {deliveryDate ? (
          <div className="h-12 ps-4 pe-10 relative text-sm/[42px] z-1 ">
            <div className="absolute inset-0 -z-10 bg-border-strip"></div>
            {t("getItBy")}{" "}
            <span className="font-bold">{deliveryDate}</span>
          </div>
        ) : (
          // No estimate from the API: hide the line instead of a placeholder.
          <span />
        )}
        {group.shipping_method && (
          <div className="p-3">
            <p
              style={{ backgroundColor: group.shipping_method.badge_color_hex }}
              className="text-sm font-bold text-white px-3 py-1 rounded-full"
            >
              {(locale === "ar"
                ? group.shipping_method.badge_label_ar
                : group.shipping_method.badge_label_en) ||
                group.shipping_method.name}
            </p>
          </div>
        )}
      </div>
    </div>
  );
};
