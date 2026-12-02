import { getLocale, getTranslations } from "next-intl/server";
import Card from "@/src/components/shared/Card";
import StatusBadge, { toneFromVariant } from "@/src/components/account/status-badge";
import OrderItemRow from "../../history/order-item-row";
import { isInProgressStatus } from "../../helpers/to-order-status";
import type { OrderDetail } from "../../helpers/types";

type Props = {
  order: OrderDetail;
};

export default async function ItemSummaryCard({ order }: Props) {
  const t = await getTranslations("profile");
  const locale = await getLocale();
  const statusLabel =
    locale === "ar" ? order.status_label_ar : order.status_label_en;
  const items = order.sub_orders.flatMap((subOrder) => subOrder.items);

  return (
    <div>
      <h2 className="text-base font-semibold text-primary">{t("itemSummary")}</h2>

      <Card className="rounded-[14px] mt-3 border border-gray-borders p-4 md:p-5">
        {isInProgressStatus(order.status) && (
          <div className="flex items-center gap-3">
            <StatusBadge tone={toneFromVariant("green")}>{statusLabel}</StatusBadge>
          </div>
        )}

        <div className="mt-1 divide-y divide-border">
          {items.map((item) => (
            <OrderItemRow key={item.id} item={item} />
          ))}
        </div>

        <p className="text-right text-xs text-gray">
          {t("orderIdLabel", { id: order.order_number })}
        </p>
      </Card>
    </div>
  );
}
