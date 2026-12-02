"use client";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import type { IProductDetails, ListingCampaign, QuantityOffer } from "./types";

type Props = { product: IProductDetails; className?: string };

/** Client note M2-03 / M2-16: "Buy 2, save 15%" chips and the live campaign name on the product page. */
export default function QuantityOfferChips({ product, className }: Props) {
  const t = useTranslations("productView");
  const locale = useLocale();
  const offers: QuantityOffer[] = product.listing.quantity_offers ?? [];
  const campaign: ListingCampaign | null | undefined = product.listing.campaign;

  if (!offers.length && !campaign) return null;

  const label = (offer: QuantityOffer) => {
    if (offer.offer_type === "free_units") {
      return t("quantityOfferFree", { qty: offer.min_qty, free: offer.free_units ?? 1 });
    }
    if (offer.offer_type === "amount_off_per_unit") {
      return t("quantityOfferAmount", { qty: offer.min_qty, value: Number(offer.value ?? 0), currency: product.listing.currency });
    }
    return t("quantityOfferPercent", { qty: offer.min_qty, value: Number(offer.value ?? 0) });
  };

  return (
    <div className={`flex flex-col gap-2 my-2 ${className ?? ""}`} data-testid="quantity-offer-chips">
      {campaign && (
        <span className="w-fit rounded-md bg-[#fff4cc] px-2 py-1 text-xs font-bold text-[#7a5a00]">
          {t("campaignLabel", { name: locale === "ar" ? campaign.name_ar : campaign.name_en })}
        </span>
      )}
      {!!offers.length && (
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-xs font-semibold text-gray">{t("quantityOffersTitle")}</span>
          {offers.map((offer) => (
            <span
              key={offer.id}
              className="rounded-full border border-green-600 bg-green-50 px-3 py-1 text-xs font-bold text-green-700"
            >
              {label(offer)}
              {offer.availability === "campaigns_only" && (
                <span className="ms-1 font-normal">{`· ${t("campaignOnlyOffer")}`}</span>
              )}
            </span>
          ))}
        </div>
      )}
    </div>
  );
}
