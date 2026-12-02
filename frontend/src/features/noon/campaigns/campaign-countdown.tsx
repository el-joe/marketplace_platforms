"use client";
import { useTranslations } from "next-intl";
import useCountDown from "@/src/hooks/useCountDown";

type Props = { target: string; upcoming: boolean };

/** Countdown to the campaign start (upcoming) or end (live). */
export default function CampaignCountdown({ target, upcoming }: Props) {
  const t = useTranslations("campaigns");
  const { D, H, M, S } = useCountDown(new Date(target));

  return (
    <div className="flex items-center gap-2 text-sm" data-testid="campaign-countdown">
      <span className="text-gray">{upcoming ? t("startsIn") : t("endsIn")}</span>
      <span dir="ltr" className="rounded-md bg-red px-2 py-1 font-mono font-bold text-white tabular-nums">
        {t("countdown", { d: D, h: H, m: M, s: S })}
      </span>
    </div>
  );
}
