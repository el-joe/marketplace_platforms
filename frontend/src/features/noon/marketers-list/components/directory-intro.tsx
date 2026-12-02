import Image from "next/image";
import { getTranslations } from "next-intl/server";
import { Crown } from "lucide-react";
import { findRedesignArt } from "@/src/helpers/redesign-art";
import getLocale from "@/src/helpers/getLocale";

/** Title band for the celebrity / marketer stores index (decorative art optional). */
export default async function DirectoryIntro({ total }: { total: number }) {
  const [t, locale] = await Promise.all([
    getTranslations("marketers"),
    getLocale(),
  ]);
  const art = findRedesignArt(
    ["celebrit", "marketer", "influencer"],
    locale === "ar" ? "rtl" : "ltr",
  );

  return (
    <header className="relative overflow-hidden rounded-xl bg-linear-to-br from-brand-50 via-white to-[#f5edff] px-4 py-5 sm:px-6 sm:py-6">
      {art && (
        <Image
          src={art}
          alt=""
          fill
          sizes="(min-width: 1024px) 1200px, 100vw"
          className="object-cover"
        />
      )}
      {art && (
        <div
          aria-hidden
          className="absolute inset-0 bg-linear-to-r from-white/95 via-white/75 to-white/10 rtl:bg-linear-to-l"
        />
      )}
      <div className="relative flex items-center gap-3">
        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-badge-1 shadow-e1">
          <Crown aria-hidden className="size-5" />
        </span>
        <div className="min-w-0">
          <h1 className="text-lg font-bold sm:text-2xl">{t("heading")}</h1>
          <p className="text-sm text-light">
            {t("subtitle")}
            {total > 0 && (
              <span className="ms-2 rounded-full bg-white/80 px-2 py-0.5 text-xs font-semibold text-main tabular-nums">
                {t("countLabel", { count: total })}
              </span>
            )}
          </p>
        </div>
      </div>
    </header>
  );
}
