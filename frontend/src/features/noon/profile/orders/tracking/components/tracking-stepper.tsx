import { getTranslations } from "next-intl/server";
import { cn } from "@/src/lib/utils";
import { trackingSteps } from "../../helpers/constants";
import { getStageIndex, getTrackingStage } from "../../helpers/to-order-status";
import type { OrderDetail } from "../../helpers/types";
import LocalDateTime from "@/src/components/shared/local-date-time";

type Props = {
  order: OrderDetail;
};

export default async function TrackingStepper({ order }: Props) {
  const t = await getTranslations("profile");
  const currentIndex = getStageIndex(getTrackingStage(order));
  const subOrder = order.sub_orders[0];

  // Raw ISO timestamps; rendered in the storefront country's timezone by <LocalDateTime>.
  const stepDates: Record<string, string | undefined> = {
    placed: order.placed_at,
    shipped: subOrder?.tracking.shipped_at ?? undefined,
    delivered: subOrder?.tracking.delivered_at ?? undefined,
  };

  return (
    <ol className="flex flex-col md:flex-row md:items-start">
      {trackingSteps.map((step, index) => {
        const isReached = index <= currentIndex;
        const Icon = step.icon;

        return (
          <li
            key={step.stage}
            aria-current={index === currentIndex ? "step" : undefined}
            className="flex flex-col md:flex-1 md:flex-row md:items-start md:last:flex-none"
          >
            <div className="flex items-center gap-3 md:w-24 md:flex-col md:gap-0 md:text-center">
              <span
                className={cn(
                  "flex size-9 shrink-0 items-center justify-center rounded-full",
                  isReached
                    ? "bg-brand-600 text-white"
                    : "bg-gray-2 text-gray",
                )}
              >
                <Icon className="size-4.5" />
              </span>
              <div className="md:mt-2">
              <p
                className={cn(
                  "text-sm",
                  index === currentIndex
                    ? "font-semibold text-primary"
                    : "text-gray",
                )}
              >
                {t(step.labelKey)}
              </p>
              {stepDates[step.stage] && (
                <p
                  className={cn(
                    "text-xs",
                    index === currentIndex
                      ? "font-semibold text-brand-700"
                      : "text-gray",
                  )}
                >
                  <LocalDateTime
                    value={stepDates[step.stage] as string}
                    format={{ day: "numeric", month: "short" }}
                  />
                </p>
              )}
              </div>
            </div>

            {index < trackingSteps.length - 1 && (
              <div
                aria-hidden="true"
                className={cn(
                  "ms-[17px] my-1 h-5 w-0.5 rounded-full md:mx-1 md:mt-[17px] md:h-0.5 md:w-auto md:flex-1",
                  index < currentIndex ? "bg-brand-600" : "bg-gray-2",
                )}
              />
            )}
          </li>
        );
      })}
    </ol>
  );
}
