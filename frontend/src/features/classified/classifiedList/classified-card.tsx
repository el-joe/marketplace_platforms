"use client";

import { useState } from "react";
import Image from "next/image";
import {
  Heart,
  MessageCircle,
  Phone,
  MapPin,
  Camera,
  CheckCircle2,
  Calendar,
  Fuel,
  Gauge,
  Car,
  Star,
  Clock,
} from "lucide-react";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import Price from "@/src/components/shared/Price";
import { ClassifiedItem } from "./helpers/types";
import { Separator } from "@/src/components/ui/separator";
import { Link } from "@/i18n/navigation";

interface ClassifiedCardProps {
  listing: ClassifiedItem;
}

export default function ClassifiedCard({ listing }: ClassifiedCardProps) {
  const t = useTranslations("classified");
  const tContract = useTranslations("classifiedHeaderDetails");
  const locale = useLocale();
  const [isFavorite, setIsFavorite] = useState(false);
  const [phoneRevealed, setPhoneRevealed] = useState(false);

  // Real listing attributes (e.g. year/make/model/condition/mileage/fuel_type)
  // come from the classified_listings.attributes JSON column via the card
  // shape returned by ListingQueryService::toClassifiedCardShape. Render
  // whichever attributes the listing actually has instead of a fixed mock
  // set — different classified categories have different attribute sets.
  const specs = Object.values(listing.attributes ?? {}).map((label) => ({
    label,
  }));

  // TODO(P-26 gap): the classified detail/card API does not expose a
  // seller phone number (privacy — buyers contact sellers via the inquiry/
  // chat flow instead). There is no "reveal phone" endpoint yet, so this
  // card cannot show a real number. Fall back to the chat/inquiry CTA only.
  const displayPhone = t("contactViaChat");

  const title = locale === "ar" ? listing?.title_ar : listing.title_en;
  const timeAgo = listing.created_at;
  const location = listing.location;
  const type = listing.listing_purpose;
  const currency = listing.currency;
  const postedOn = timeAgo
    ? new Intl.DateTimeFormat(locale === "ar" ? "ar-AE" : "en-AE", {
        day: "numeric",
        month: "short",
        year: "numeric",
      }).format(new Date(timeAgo))
    : null;
  return (
    <Link
      href={`/classified/find/${listing.slug}`}
      className="group mb-3 block w-full rounded-xl border border-border-color bg-white p-2.5 transition hover:border-brand-200 hover:shadow-e2 sm:p-3"
    >
      <div className="flex items-stretch gap-3 sm:gap-4">
        {/* Thumbnail (start side, dense row like a classifieds results list) */}
        <div className="relative aspect-square w-28 shrink-0 select-none overflow-hidden rounded-lg bg-gray-2 sm:aspect-4/3 sm:w-52 md:w-60 lg:w-64">
          <Image
            src={listing.images[0]?.url}
            alt={title}
            fill
            className="object-cover transition-transform duration-300 group-hover:scale-105"
            sizes="(max-width: 640px) 112px, 256px"
          />
          {/* Verified User Badge */}
          {true && (
            <div className="absolute top-1.5 start-1.5 flex items-center gap-1 rounded-full bg-brand-700/90 px-1.5 py-0.5 text-[10px] font-medium text-white shadow-xs sm:top-2 sm:start-2 sm:px-2 sm:text-[11px]">
              <CheckCircle2 className="size-3 text-white" />
              <span className="hidden sm:inline">{t("verifiedUser")}</span>
            </div>
          )}

          {/* Exclusive Contract Badge */}
          {listing.exclusive_contract && (
            <div className="absolute bottom-1.5 start-1.5 flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50/95 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 shadow-xs sm:bottom-auto sm:top-2 sm:end-2 sm:start-auto sm:px-2 sm:text-[11px]">
              <Star className="size-3 fill-amber-500 text-amber-500" />
              <span className="line-clamp-1">{tContract("exclusiveContract")}</span>
            </div>
          )}

          {/* Photos count pill */}
          <div className="pointer-events-none absolute bottom-1.5 end-1.5 flex items-center gap-1 rounded-sm bg-black/60 px-1.5 py-0.5 text-[10px] text-white">
            <span>{listing.images.length}</span>
            <Camera className="size-3" />
          </div>
        </div>

        {/* Details */}
        <div className="flex min-w-0 flex-1 flex-col">
          {/* Title */}
          <h2 className="mb-1 line-clamp-2 cursor-pointer text-sm font-bold leading-snug text-gray-900 transition-colors group-hover:text-main sm:text-base">
            {title}
          </h2>

          {/* Price */}
          <div className="text-base font-bold text-brand-800 sm:text-lg">
            <Price currentPrice={listing.price} currency={currency} />
          </div>

          {/* Specifications row */}
          {specs.length > 0 && (
            <div className="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-gray-600">
              {specs.map((spec, i) => (
                <span
                  key={i}
                  className="inline-flex items-center gap-1 rounded-md bg-gray-2 px-2 py-0.5"
                >
                  {i === 0 && <Calendar className="size-3 text-gray-400" />}
                  {i === 1 && <Car className="size-3 text-gray-400" />}
                  {spec.label.includes("km") && (
                    <Gauge className="size-3 text-gray-400" />
                  )}
                  {spec.label.includes("Gasoline") && (
                    <Fuel className="size-3 text-gray-400" />
                  )}
                  <span>{spec.label}</span>
                </span>
              ))}
            </div>
          )}

          {/* Meta: location · posted date · purpose */}
          <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-2 text-xs text-gray-500">
            {location && (
              <span className="inline-flex min-w-0 items-center gap-1">
                <MapPin className="size-3.5 shrink-0 text-brand-600" />
                <span className="truncate">{location}</span>
              </span>
            )}
            {postedOn && (
              <span className="inline-flex items-center gap-1">
                <Clock className="size-3.5 shrink-0 text-gray-400" />
                <time dateTime={new Date(timeAgo).toISOString()}>{postedOn}</time>
              </span>
            )}
            {type && (
              <span className="rounded-full bg-brand-50 px-2 py-0.5 font-semibold text-brand-800">
                {t("for", { type })}
              </span>
            )}
          </div>

          <Separator className="my-2 hidden sm:block" />

          {/* Action buttons */}
          <div className="mt-2 flex flex-wrap items-center justify-end gap-2 sm:mt-0">
            {/* Phone call button */}
            <button
              type="button"
              onClick={() => setPhoneRevealed(!phoneRevealed)}
              className="flex cursor-pointer items-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-brand-700 sm:text-sm"
            >
              <Phone className="size-3.5 rtl:rotate-240" />
              <span dir="ltr">{displayPhone}</span>
            </button>

            {/* Chat button */}
            <button
              type="button"
              className="flex cursor-pointer items-center gap-1.5 rounded-lg border border-border-color px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-2 sm:text-sm"
            >
              <MessageCircle className="size-3.5 text-brand-600" />
              <span>{t("chat")}</span>
            </button>

            {/* Favorite / Heart button */}
            <button
              type="button"
              onClick={() => setIsFavorite(!isFavorite)}
              className={`flex size-8 cursor-pointer items-center justify-center rounded-lg border transition-colors ${
                isFavorite
                  ? "border-red-200 bg-red-50 text-red-500"
                  : "border-border-color text-gray-400 hover:bg-gray-2 hover:text-red-500"
              }`}
              aria-label={t("addToFavorites")}
            >
              <Heart
                className={`size-4 ${isFavorite ? "fill-red-500" : ""}`}
              />
            </button>
          </div>
        </div>
      </div>
    </Link>
  );
}
