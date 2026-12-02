import Image from "next/image";
import EmptyStateCard from "@/src/components/shared/empty-state-card";
import { getTranslations } from "next-intl/server";
import getLocale from "@/src/helpers/getLocale";
import { fetchInstance } from "@/src/lib/utils";
import ProductCard from "@/src/components/shared/product-card";
import CampaignCountdown from "./campaign-countdown";
import OfferChips from "./offer-chips";
import type { CampaignLandingResponse } from "./types";

type Props = { campaignId: string };

/**
 * /campaigns/{id} — Nawy campaign landing page (PROMO-ENGINE §9, client notes M2-16 / M2-03): banner, name,
 * countdown and every product in the campaign with its campaign price and quantity-offer chips.
 */
export default async function CampaignLanding({ campaignId }: Props) {
  const [t, locale] = await Promise.all([getTranslations("campaigns"), getLocale()]);

  let data: CampaignLandingResponse["data"] | null = null;
  try {
    data = (await fetchInstance<CampaignLandingResponse>(`/campaigns/${campaignId}`)).data;
  } catch {
    data = null;
  }

  if (!data) {
    return (
      <main className="container py-6 lg:py-10">
        <EmptyStateCard art="no-campaigns" title={t("notAvailable")} />
      </main>
    );
  }

  const { campaign, products } = data;
  const name = locale === "ar" ? campaign.name_ar || campaign.name_en : campaign.name_en || campaign.name_ar;
  const description = locale === "ar" ? campaign.description_ar : campaign.description_en;
  const upcoming = campaign.is_upcoming;
  const countdownTarget = upcoming ? campaign.starts_at : campaign.ends_at;

  return (
    <main className="container py-4 lg:py-6 flex flex-col gap-4 lg:gap-6" data-testid="campaign-landing">
      {campaign.banner_url && (
        <div className="relative w-full aspect-[3/1] overflow-hidden rounded-2xl bg-gray-2 shadow-e1">
          <Image src={campaign.banner_url} alt={name} fill className="object-cover" sizes="100vw" unoptimized />
        </div>
      )}
      <div className="flex flex-col gap-3 rounded-2xl bg-brand-50 px-5 py-5 md:flex-row md:items-center md:justify-between lg:px-8">
        <div className="flex flex-col gap-1">
          <h1 className="text-xl lg:text-2xl font-bold text-light">{name}</h1>
          {description && <p className="text-sm text-gray lg:text-base">{description}</p>}
        </div>
        {countdownTarget && <CampaignCountdown target={countdownTarget} upcoming={upcoming} />}
      </div>
      {products.length > 0 ? (
        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 lg:gap-4">
          {products.map((product, index) => (
            <div key={`${product.listing_id}-${index}`} className="flex flex-col [&>div:first-child]:w-full">
              <ProductCard productData={product} />
              <OfferChips offers={product.quantity_offers ?? []} currency={product.currency} />
            </div>
          ))}
        </div>
      ) : (
        <EmptyStateCard art="no-products" title={t("noProducts")} />
      )}
    </main>
  );
}
