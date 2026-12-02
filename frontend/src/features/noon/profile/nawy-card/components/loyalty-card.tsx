import { getTranslations } from "next-intl/server";
import getLocale from "@/src/helpers/getLocale";
import CardQr from "./card-qr";
import type { LoyaltySummary, LoyaltyTier } from "../helpers/types";

type Props = { summary: LoyaltySummary };

const number = (value: number | undefined) =>
  Number(value ?? 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

/** "Nawy card" — gradient #11535F → #06807F, tier pill, balance, value, member QR and tier progress. */
export default async function LoyaltyCard({ summary }: Props) {
  const t = await getTranslations("nawyCard");
  const progress = summary.tier_progress_pct ?? 0;
  const isArabic = (await getLocale()) === "ar";
  const tierName = (tier: LoyaltyTier) =>
    (isArabic ? tier.name_ar : tier.name_en) ?? tier.name;

  return (
    <div
      className="relative w-full max-w-[420px] rounded-[20px] p-5 text-white bg-gradient-to-br from-[#11535F] to-[#06807F] shadow-[0_2px_12px_rgba(0,0,0,.08)]"
      data-testid="nawy-card"
    >
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <div className="flex items-center gap-2">
            <span className="font-black text-lg text-[#F8B200]">
              {t("brand")}
            </span>
            {summary.tier && (
              <span
                className="rounded-full bg-[#F8B200] text-[#0E0E0E] text-[10px] font-bold px-2 py-0.5"
                data-testid="nawy-card-tier"
              >
                {tierName(summary.tier)}
              </span>
            )}
          </div>
          <p className="mt-3 text-xs text-white/80">{t("balance")}</p>
          <p
            className="text-[32px] font-extrabold leading-none mt-1"
            data-testid="nawy-card-balance"
          >
            {number(summary.balance)}
          </p>
          <p className="text-xs font-semibold text-[#F8B200] mt-1">
            {t("worth", {
              value: number(summary.balance_value),
              currency: summary.currency ?? "",
            })}
          </p>
          {(summary.pending ?? 0) > 0 && (
            <p className="text-[11px] text-white/80 mt-1">
              {t("pending", { points: number(summary.pending) })}
            </p>
          )}
        </div>
        <CardQr
          alt={t("qrAlt")}
          unavailableText={t("qrUnavailable")}
          refreshLabel={t("refresh")}
        />
      </div>

      <div className="mt-4 flex items-center justify-between text-[11px] text-white/80">
        <span dir="ltr">{summary.member_number}</span>
        {summary.next_expiry?.date && (
          <span>
            {t("expiring", {
              points: number(summary.next_expiry.points),
              date: summary.next_expiry.date,
            })}
          </span>
        )}
      </div>

      <div className="mt-3">
        <div className="h-1.5 rounded-full bg-white/20 overflow-hidden">
          <div
            className="h-full rounded-full bg-[#F8B200]"
            style={{ width: `${progress}%` }}
          />
        </div>
        <p className="mt-1.5 text-[11px] text-white/90">
          {summary.next_tier
            ? t("toNextTier", {
                points: number(summary.next_tier.points_needed),
                tier: tierName(summary.next_tier),
              })
            : t("topTier")}
        </p>
      </div>
    </div>
  );
}
