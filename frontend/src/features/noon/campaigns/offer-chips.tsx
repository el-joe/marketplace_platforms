"use client";
import { useTranslations } from "next-intl";
import type { QuantityOffer } from "@/src/features/noon/productView/types";

type Props = { offers: QuantityOffer[]; currency: string };

/** M2-03: "Buy 2, save 15%" chips under a campaign product card. */
export default function OfferChips({ offers, currency }: Props) {
  const t = useTranslations("productView");
  if (!offers.length) return null;

  return (
    <div className="mt-1 flex flex-wrap gap-1">
      {offers.map((offer) => (
        <span key={offer.id} className="rounded-full border border-green-600 bg-green-50 px-2 py-0.5 text-[11px] font-bold text-green-700">
          {offer.offer_type === "free_units"
            ? t("quantityOfferFree", { qty: offer.min_qty, free: offer.free_units ?? 1 })
            : offer.offer_type === "amount_off_per_unit"
              ? t("quantityOfferAmount", { qty: offer.min_qty, value: Number(offer.value ?? 0), currency })
              : t("quantityOfferPercent", { qty: offer.min_qty, value: Number(offer.value ?? 0) })}
        </span>
      ))}
    </div>
  );
}
