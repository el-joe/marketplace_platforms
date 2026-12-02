import { getLocale, getTranslations } from "next-intl/server";
import Card from "@/src/components/shared/Card";
import { cn } from "@/src/lib/utils";
import TrackingStepper from "./tracking-stepper";
import { getTrackingBannerKey } from "../../helpers/to-order-status";
import type { OrderDetail } from "../../helpers/types";
import { getLanguage } from "@/src/helpers/handleRegionAndLocal";

type Props = {
  order: OrderDetail;
  isNegative: boolean;
};

export default async function TrackingStatusCard({ order, isNegative }: Props) {
  const t = await getTranslations("profile");
  const locale = await getLocale();

  const lang = getLanguage(locale);

  const statusLabel =
    lang === "ar" ? order.status_label_ar : order.status_label_en;
  const bannerKey = getTrackingBannerKey(order.status);

  return (
    <Card className="rounded-[14px] border border-gray-borders p-4 md:p-5">
      <div
        className={cn(
          "rounded-[10px] p-4",
          isNegative ? "bg-red-50" : "bg-emerald-50",
        )}
      >
        <p
          className={cn(
            "text-base font-semibold",
            isNegative ? "text-red-700" : "text-emerald-800",
          )}
        >
          {statusLabel}
        </p>
        <p
          className={cn(
            "mt-1 text-sm",
            isNegative ? "text-red-700" : "text-light",
          )}
        >
          {t(bannerKey)}
        </p>
      </div>

      {!isNegative && (
        <div className="mt-5">
          <TrackingStepper order={order} />
        </div>
      )}
    </Card>
  );
}
