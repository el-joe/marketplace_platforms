"use client";
import { useCartContext } from "@/src/providers/cart-provider";
import CartItem from "./cart-item";
import CartItemBoundary from "./cart-item-boundary";
import { ShippingMethod } from "@/types/cart.type";
import useLocale from "@/src/hooks/use-locale";
import DistanceDeliveryNote from "@/src/components/shared/distance-delivery-note";

export default function CartItems() {
  const { cart } = useCartContext();
  const locale = useLocale();

  return (
    <>
      {cart?.shipping_groups?.map((group, index) => (
        <div
          className="relative rounded-2xl overflow-hidden shadow-e1"
          key={group.shipping_method?.id ?? `group-${index}`}
        >
          <div
            className="z-0 absolute inset-x-0 top-0 h-17 bg-white "
            style={{
              background: `linear-gradient(${locale === "ar" ? "270deg" : "90deg"},${group?.shipping_method?.badge_color_hex} 0%,${group?.shipping_method?.badge_color_hex}33 10%,var(--color-white) 100%)`,
            }}
          >
            <div
              className={`ps-4 pe-8 py-2 w-fit text-white font-black rounded-se-[40px] corner-se-bevel`}
              style={{ background: group.shipping_method?.badge_color_hex }}
            >
              {group?.shipping_method?.badge_label_en ||
                group?.shipping_method?.name}
            </div>
          </div>
          <div
            className="flex flex-col gap-0 rounded-[16px] bg-white mt-10 z-1 relative border "
            style={{ borderColor: group.shipping_method?.badge_color_hex }}
          >
            <DistanceDeliveryNote
              pricing={group.distance_pricing}
              className="px-4 pt-3"
            />
            {group.items?.map((item) => (
              <CartItemBoundary key={item.id} cartItemId={item.id}>
                <CartItem
                  item={item}
                  isFreeShipping={group.is_free_shipping}
                  shippingMethod={group?.shipping_method as ShippingMethod}
                />
              </CartItemBoundary>
            ))}
          </div>
        </div>
      ))}
    </>
  );
}
