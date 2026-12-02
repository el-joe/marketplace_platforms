"use client";
import { Counter } from "@/src/components/shared/Counter";
import { Button } from "@/src/components/ui/button";
import { Skeleton } from "@/src/components/ui/skeleton";
import { Spinner } from "@/src/components/ui/spinner";
import { useCartContext } from "@/src/providers/cart-provider";
import { useTranslations } from "next-intl";
import { useQueryState } from "nuqs";
import React, { useState } from "react";
import { useWarrantySelection } from "./warranty-selection-context";
import CustomAttributesModal from "@/src/components/shared/custom-attributes-modal";
import { ProductCustomAttribute } from "./types/product-details";
import { cn } from "@/src/lib/utils";
import { CartListingType } from "./helpers/resolve-listing-type";
import { SizeGuide } from "@/src/components/shared/size-guide/types";
import { useCustomMeasurements } from "./custom-measurements/helpers/custom-measurements-context";

type Props = {
  listingId: string;
  listingType?: CartListingType;
  quantity?: number;
  hasCustomAttributes?: boolean;
  customAttributes?: ProductCustomAttribute[];
  sizeGuide?: SizeGuide | null;
  sizeGuideImage?: string | null;
  classes?: string;
};

export default function CartButton({
  listingId,
  listingType = "vendor",
  quantity = 1,
  hasCustomAttributes = false,
  customAttributes = [],
  sizeGuide = null,
  sizeGuideImage = null,
  classes,
}: Props) {
  const t = useTranslations("productView");
  const {
    addItem,
    isMutating,
    cart,
    isLoading,
    updateItemQuantity,
    removeItem,
    targetItemMutating,
  } = useCartContext();
  const [selectedDelivery] = useQueryState("selectedDelivery");
  const { selectedPlanId, clearSelection, handleProductAddedToCart } =
    useWarrantySelection();
  const [showCustomAttributesModal, setShowCustomAttributesModal] =
    useState(false);
  // M2-34: on the product page the measurements are filled inline, not in a modal.
  const inlineMeasurements = useCustomMeasurements();
  const usesInlineMeasurements = hasCustomAttributes && !!inlineMeasurements;

  const performAddToCart = (
    customAttributeValues?: {
      product_custom_attribute_id: string;
      value: string;
    }[],
  ) => {
    const hadWarrantySelected = Boolean(selectedPlanId);
    return addItem({
      vendorListingId: listingId,
      listingType,
      quantity,
      shippingMethodId: selectedDelivery as string,
      warrantyPlanId: selectedPlanId,
      customAttributeValues,
    }).then((cartData) => {
      clearSelection();
      handleProductAddedToCart?.(
        hadWarrantySelected,
        cartData?.data?.item?.cart_item_id,
      );
    });
  };

  return (
    <>
      {hasCustomAttributes && !usesInlineMeasurements && (
        <CustomAttributesModal
          open={showCustomAttributesModal}
          attributes={customAttributes}
          sizeGuide={sizeGuide}
          sizeGuideImage={sizeGuideImage}
          onClose={() => setShowCustomAttributesModal(false)}
          isSubmitting={isMutating}
          onSubmit={(values) => {
            performAddToCart(values)
              .then(() => setShowCustomAttributesModal(false))
              .catch(() => {
                // onError in use-cart.ts already surfaces a toast; keep the
                // modal open so the user can retry instead of losing input.
              });
          }}
        />
      )}
      {isLoading ? (
        <Skeleton className="w-full h-11" />
      ) : cart?.cart.items.find((item) => item.listing_id === listingId) ? (
        <Counter
          className="w-full bg-blue text-white min-h-11 text-lg"
          loading={isMutating}
          value={
            cart?.cart?.items.find((item) => item.listing_id === listingId)
              ?.quantity as number
          }
          onChange={(q) =>
            updateItemQuantity({
              cartItemId: cart?.cart?.items.find(
                (item) => item.listing_id === listingId,
              )?.cart_item_id as string,
              quantity: q,
            })
          }
          disabled={isMutating}
          onDelete={() =>
            removeItem(
              cart?.cart?.items.find((item) => item.listing_id === listingId)
                ?.cart_item_id as string,
            )
          }
          max={
            cart?.cart.items.find((item) => item.listing_id === listingId)
              ?.max_order_quantity
          }
        />
      ) : (
        <Button
          onClick={() => {
            if (usesInlineMeasurements) {
              const values = inlineMeasurements.collect();
              if (!values) return;
              performAddToCart(values).catch(() => {});
              return;
            }
            if (hasCustomAttributes) {
              setShowCustomAttributesModal(true);
              return;
            }
            performAddToCart().catch(() => {
              // onError in use-cart.ts already surfaces a toast; swallow
              // here so the rejection doesn't also bubble up as an
              // uncaught promise.
            });
          }}
          disabled={isMutating}
          size={"lg"}
          className={cn(
            "mx-auto bg-blue text-white min-h-11! text-lg w-full py-2 rounded-xl uppercase justify-center",
            classes,
          )}
        >
          {isMutating && (targetItemMutating as string) === listingId ? (
            <Spinner />
          ) : (
            t("addToCart")
          )}
        </Button>
      )}
    </>
  );
}
