import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import OrderIdDateCard from "../history/order-id-date-card";
import TrackingStatusCard from "./components/tracking-status-card";
import DeliveryAddressCard from "./components/delivery-address-card";
import OrderSummaryLink from "./components/order-summary-link";
import ItemSummaryCard from "./components/item-summary-card";
import type { OrderDetail } from "../helpers/types";
import { isNegativeStatus } from "../helpers/to-order-status";

type Props = {
  order: OrderDetail;
};

export default async function OrderTracking({ order }: Props) {
  const t = await getTranslations("profile");

    const isNegative = isNegativeStatus(order.status);
  

  return (
    <div>
      <AccountPageHeader
        title={t("trackingDetails")}
        backHref="/orders"
        backLabel={t("ordersTitle")}
        className="mb-4"
      />

      <div>
        <OrderIdDateCard
          orderId={order.order_number}
          orderDate={order.placed_at}
        />
      </div>

      <div className="mt-4">
        <TrackingStatusCard order={order} isNegative={isNegative} />
      </div>

      <div className="mt-4">
        <DeliveryAddressCard
          address={order.shipping_address}
          status={order.status}
          isNegative={isNegative}
        />
      </div>

      <div className="mt-4">
        <OrderSummaryLink orderNumber={order.order_number} />
      </div>

      <div className="mt-4">
        <ItemSummaryCard order={order} />
      </div>
    </div>
  );
}
