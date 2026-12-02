import Image from "next/image";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { Link } from "@/i18n/navigation";
import { getImageURL } from "@/src/helpers/get-image-url";
import { cn } from "@/src/lib/utils";
import { IMarketerItem } from "../helpers/types";
import { FALLBACK_AVATAR } from "../helpers/constants";

/**
 * Celebrity / marketer store card (boutiqaat-style): cover band, round
 * avatar, name, type badge and the counts the list API already returns.
 * Presentation only — links to the same `/marketer/{slug}` as before.
 */
export default function MarketerCard({
  data,
  className,
}: {
  data: IMarketerItem;
  className?: string;
}) {
  const t = useTranslations("marketers");
  const locale = useLocale();
  const isAr = locale === "ar";
  const specialty = isAr
    ? data.specialty_ar || data.specialty_en
    : data.specialty_en || data.specialty_ar;
  const avatar = data.avatar_url
    ? getImageURL(data.avatar_url)
    : FALLBACK_AVATAR[data.gender === "male" ? "male" : "female"];

  return (
    <Link
      href={`/marketer/${data.slug}`}
      className={cn(
        "group flex flex-col overflow-hidden rounded-xl border border-border-color bg-white transition hover:-translate-y-0.5 hover:shadow-e2",
        className,
      )}
    >
      {/* cover */}
      <div className="relative h-16 bg-linear-to-br from-brand-100 via-brand-50 to-[#f3e8ff] sm:h-20">
        {data.banner_url && (
          <Image
            src={getImageURL(data.banner_url)}
            alt=""
            fill
            sizes="240px"
            className="object-cover"
          />
        )}
      </div>
      {/* avatar overlapping the cover */}
      <div className="-mt-10 flex justify-center sm:-mt-12">
        <div className="relative size-20 overflow-hidden rounded-full border-4 border-white bg-gray-2 shadow-e1 sm:size-24">
          <Image
            src={avatar}
            alt={data.name}
            fill
            sizes="96px"
            className="object-cover transition duration-500 group-hover:scale-105"
          />
        </div>
      </div>
      <div className="flex flex-1 flex-col items-center gap-1 px-3 pb-3 pt-2 text-center">
        <p className="line-clamp-1 w-full text-sm font-bold text-primary group-hover:text-main">
          {data.name}
        </p>
        {data.type_label && (
          <span className="rounded-full bg-[#f3e8ff] px-2 py-0.5 text-[11px] font-semibold text-badge-1">
            {data.type_label}
          </span>
        )}
        {specialty && (
          <p className="line-clamp-1 w-full text-xs text-gray">{specialty}</p>
        )}
        <dl className="mt-auto flex w-full items-center justify-center gap-3 border-t border-border-color pt-2 text-[11px] text-light">
          <div className="flex items-baseline gap-1">
            <dt className="sr-only">{t("statSales")}</dt>
            <dd className="font-bold text-primary tabular-nums">
              {data.total_conversions ?? 0}
            </dd>
            <span aria-hidden>{t("cardSales")}</span>
          </div>
          {data.classified_count > 0 && (
            <div className="flex items-baseline gap-1">
              <dt className="sr-only">{t("cardAds")}</dt>
              <dd className="font-bold text-primary tabular-nums">
                {data.classified_count}
              </dd>
              <span aria-hidden>{t("cardAds")}</span>
            </div>
          )}
        </dl>
      </div>
    </Link>
  );
}
