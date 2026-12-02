import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import Card from "@/src/components/shared/Card";
import { Button } from "@/src/components/ui/button";
import OrderItemRow from "../../history/order-item-row";
import type { OrderDetail } from "../../helpers/types";
import getLocale from "@/src/helpers/getLocale";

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
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-base font-semibold text-primary">{t("itemSummary")}</h2>

        {order.status === "delivered" && (
          <Button
            render={<Link href={`/orders/${order.order_number}/cancel`} />}
            nativeButton={false}
            variant="outline"
            className="font-semibold"
          >
            {t("cancelItems")}
          </Button>
        )}
      </div>

      <Card className="rounded-[14px] mt-3 border border-gray-borders p-4 md:p-5">
        <p className="text-sm font-semibold text-primary">{statusLabel}</p>

        <div className="mt-1 divide-y divide-border">
          {items.map((item) => (
            <OrderItemRow key={item.id} item={item} showItemId />
          ))}
        </div>
      </Card>
    </div>
  );
}
