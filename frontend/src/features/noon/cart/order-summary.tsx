"use client";
import Price from "@/src/components/shared/Price";
import { useCartContext } from "@/src/providers/cart-provider";
import { useTranslations } from "next-intl";

export default function OrderSummary() {
  const t = useTranslations("cart");
  const { cart } = useCartContext();
  return (
    <div className="p-5 bg-white rounded-2xl shadow-e1">
      <div className="flex gap-2 items-center mb-4">
        <h3 className="text-lg font-bold text-light">{t("orderSummary")}</h3>
        <p className="py-1 px-2 rounded-full bg-gray-2 text-gray text-xs">
          {cart?.cart.summary.item_count} {t("items")}
        </p>
      </div>
      {/* subtotal */}
      <div className="flex justify-between mb-3">
        <p className=" text-light">{t("subtotal")}</p>
        <Price
          currentPrice={cart?.cart.summary?.subtotal ?? 0}
          size="xs"
          currency={cart?.cart?.currency}
        />
      </div>
      {/* shipping fee */}
      <div className="flex justify-between mb-3">
        <p className=" text-light">{t("shippingFee")}</p>
        <Price
          currentPrice={cart?.cart.summary.estimated_shipping ?? 0}
          size="xs"
          currency={cart?.cart?.currency}
          className="font-normal text-light"
        />
      </div>
      {/* discount */}
      {!!cart?.cart?.summary?.discount && (
        <div className="flex justify-between mb-3 text-green">
          <p className=" text-green">{t("discount")}</p>
          <Price
            currentPrice={cart?.cart?.summary?.discount ?? 0}
            currency={cart?.cart?.currency}
            size="xs"
            className="text-green"
          />
        </div>
      )}
      {/* extended warranty — charged at checkout, so it belongs in the total */}
      {!!cart?.cart?.summary?.warranty_total && (
        <div className="flex justify-between mb-3">
          <p className=" text-light">{t("warrantyExtended")}</p>
          <Price
            currentPrice={cart.cart.summary.warranty_total}
            size="xs"
            currency={cart?.cart?.currency}
            className="font-normal text-light"
          />
        </div>
      )}
      {/* tax */}
      <div className="flex justify-between pb-4 border-b border-border border-dashed mb-4">
        <p className=" text-light">{t("tax")}</p>
        <Price
          currentPrice={cart?.cart.summary.estimated_tax ?? 0}
          size="xs"
          currency={cart?.cart?.currency}
          className="font-normal text-light"
        />
      </div>
      {/* total */}
      <div className="flex justify-between">
        <p className=" text-lg font-bold">{t("total")}</p>
        <Price
          currentPrice={cart?.cart.summary.estimated_total ?? 0}
          currency={cart?.cart?.currency}
        />
      </div>
    </div>
  );
}
