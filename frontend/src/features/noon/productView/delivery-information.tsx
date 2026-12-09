"use client";
import Price from "@/src/components/shared/Price";
import { Separator } from "@/src/components/ui/separator";
import { ArrowUpRight } from "lucide-react";
import React, { useEffect } from "react";
import { IProductDetails } from "./types";
import formatSecondsToHM from "./helpers/formatSecondsToHM";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import formatTimeRemaining from "./helpers/formatTimeRemaining";
import { useQueryState } from "nuqs";
import { cn } from "@/src/lib/utils";

type Props = {
  deliveryOptions: IProductDetails["delivery_options"];
};

export default function DeliveryInformation({ deliveryOptions }: Props) {
  const t = useTranslations("productView");
  const locale = useLocale();
  const [selectedDelivery, setSelectedDelivery] =
    useQueryState("selectedDelivery");
  useEffect(() => {
    const hasDefault = deliveryOptions.find((o) => o.is_primary);
    if (!selectedDelivery) {
      if (hasDefault) {
        setSelectedDelivery(hasDefault.shipping_method_id);
      } else {
        setSelectedDelivery(deliveryOptions[0]?.shipping_method_id);
      }
    }
  }, [deliveryOptions, selectedDelivery, setSelectedDelivery]);
  return (
    <>
      <h5 className="font-bold uppercase md:capitalize text-sm md:text-base text-light mb-2 md:mb-3">
        {t("deliveryInformation")}
      </h5>
      {!!deliveryOptions[0]?.preparation_days && (
        <p className="text-sm text-light mb-2">
          {t("madeToOrder", { days: deliveryOptions[0].preparation_days })}
        </p>
      )}
      <div className="flex flex-col">
        {/* delivery bar */}
        {deliveryOptions.map((option, i) => {
          const formattedDeliveryDate = formatTimeRemaining(
            option.estimated_delivery_date.toString(),
            t,
          );
          const isSelected = selectedDelivery === option?.shipping_method_id;
          const lastI = deliveryOptions.length - 1;
          return (
            <div
              key={option?.shipping_method_id}
              className={cn("", isSelected ? " order-1" : " order-2 group")}
              data-last={
                i === lastI ||
                (selectedDelivery ===
                  deliveryOptions[lastI].shipping_method_id &&
                  i === lastI - 1)
              }
            >
              <div
                className={cn(
                  "p-3 flex items-center border gap-2 rounded-xl transition-colors",
                  isSelected
                    ? "border-brand-600 bg-brand-50 ring-1 ring-brand-600"
                    : "cursor-pointer border-border bg-white hover:border-brand-300 hover:bg-brand-50/50",
                )}
                onClick={() => setSelectedDelivery(option.shipping_method_id)}
              >
                {/* <Image
              src={"/images/express-delivery.svg"}
              alt="delivery-icon"
              width={80}
              height={30}
            /> */}
                <p
                  className={cn(
                    "text-xs md:text-sm px-3 py-1 font-bold rounded-full",
                    isSelected
                      ? "bg-brand-600 text-white"
                      : "bg-gray-2 text-light",
                  )}
                >
                  {option.badge_label[locale] || option.name[locale]}
                </p>
                <p className="text-sm md:text-base">
                  {t("getIt")}{" "}
                  <span className="font-semibold">{formattedDeliveryDate}</span>
                </p>
                {!!option.order_before_seconds && isSelected && (
                  <p className="text-fg-red bg-light-red px-2 py-1 text-xs md:text-sm font-semibold rounded-full ms-auto">
                    {t("orderIn")}{" "}
                    {formatSecondsToHM(option.order_before_seconds)}
                  </p>
                )}
                {!isSelected &&
                  (option.is_free ? (
                    <span className="text-sm md:text-base ms-auto flex items-center font-bold">
                      {t("freeShipping")}
                      <ArrowUpRight />
                    </span>
                  ) : (
                    <span className="text-sm md:text-base ms-auto flex items-center">
                      <Price currentPrice={option?.shipping_fee} />
                      <ArrowUpRight />
                    </span>
                  ))}
              </div>
              {/* or separator */}
              {deliveryOptions.length > 1 && (
                <div className="flex items-center max-w-xs gap-2 mx-auto my-1 md:my-3 group-[[data-last=true]]:hidden!">
                  <Separator className={"flex-1"} />
                  <span className="text-sm">{t("or")}</span>
                  <Separator className={"flex-1"} />
                </div>
              )}
            </div>
          );
        })}
      </div>

      {/* delivery bar */}
      {/* <div className="p-2 flex items-center border border-light-blue gap-2 rounded-md bg-light-blue group hover:text-white">
        <Image
          src={"/images/supermall-delivery.svg"}
          alt="delivery-icon"
          width={80}
          height={30}
        />
        <p>
          {t("getIt")}{" "}
          <span className="font-bold group-hover:text-white text-blue">
            Tomorrow
          </span>
        </p>
        <span className="ms-auto flex items-center">
          <Price currentPrice={92} />
          <ArrowUpRight />
        </span>
      </div> */}
    </>
  );
}
