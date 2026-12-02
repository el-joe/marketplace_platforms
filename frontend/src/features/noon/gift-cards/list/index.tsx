import Image from "next/image";
import { GiftIcon } from "lucide-react";
import { getTranslations } from "next-intl/server";
import { getGiftCardsPageContent } from "../api/gift-cards.actions";
import BrandsStrip from "./components/brands-strip";
import FaqSection from "./components/faq-section";
import GiftCardsList from "./components/gift-cards-list";

export default async function GiftCards() {
  const [{ banners, faqs }, t] = await Promise.all([
    getGiftCardsPageContent(),
    getTranslations("giftCards"),
  ]);

  const heroBanner = banners.gift_cards_hero;
  const redeemBanner = banners.gift_cards_redeem;

  return (
    <div className="bg-gray-5 py-4 lg:py-6">
      <div className="container flex flex-col gap-6 lg:gap-8">
        {heroBanner?.desktop_image_url ? (
          <Image
            src={heroBanner.desktop_image_url}
            alt={heroBanner?.title_en || ""}
            width={1400}
            height={298}
            className="h-auto w-full rounded-2xl"
            priority
          />
        ) : (
          // No admin hero: a Nawy band instead of the bundled noon-branded art
          // (/images/banner_image_web_url_ae-en_v2.avif showed noon logos).
          <GiftCardsBand title={t("heroTitle")} subtitle={t("heroSubtitle")} />
        )}
        <div className="rounded-2xl bg-white px-4 pb-6 pt-2 shadow-e1 lg:px-8">
          <GiftCardsList />
        </div>
        <BrandsStrip />
        {redeemBanner?.desktop_image_url ? (
          <Image
            src={redeemBanner.desktop_image_url}
            alt={redeemBanner?.title_en || ""}
            width={1400}
            height={253}
            className="h-auto w-full rounded-2xl"
          />
        ) : (
          <GiftCardsBand title={t("redeemBannerTitle")} tone="solid" />
        )}
        <div className="rounded-2xl bg-white px-4 py-2 shadow-e1 lg:px-8">
          <FaqSection faqs={faqs} />
        </div>
      </div>
    </div>
  );
}

function GiftCardsBand({
  title,
  subtitle,
  tone = "soft",
}: {
  title: string;
  subtitle?: string;
  tone?: "soft" | "solid";
}) {
  return (
    <div
      className={
        tone === "solid"
          ? "flex items-center gap-4 rounded-2xl bg-brand-700 px-6 py-8 text-white lg:px-10"
          : "flex items-center gap-4 rounded-2xl bg-brand-50 px-6 py-10 lg:px-10 lg:py-14"
      }
    >
      <GiftIcon
        aria-hidden
        className={
          tone === "solid"
            ? "size-10 shrink-0 text-white"
            : "size-12 shrink-0 text-brand-600 lg:size-16"
        }
      />
      <div className="flex flex-col gap-1">
        <h2
          className={
            tone === "solid"
              ? "text-xl font-bold lg:text-3xl"
              : "text-2xl font-bold text-light lg:text-4xl"
          }
        >
          {title}
        </h2>
        {subtitle && <p className="text-base text-gray lg:text-lg">{subtitle}</p>}
      </div>
    </div>
  );
}
