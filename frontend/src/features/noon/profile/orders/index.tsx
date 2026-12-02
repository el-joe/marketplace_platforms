import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import OrdersEmptyState from "./history/orders-empty-state";
import OrdersList from "./history/orders-list";
import OrdersFilter from "./history/orders-filter";
import { getOrders } from "./api/orders.actions";
import type { OrderStatus } from "./helpers/types";

type Props = {
  status?: string;
};

export default async function Orders({ status }: Props) {
  const t = await getTranslations("profile");

  const { items: orders } = await getOrders({
    status: status as OrderStatus | undefined,
  });

  return (
    <>
      <AccountPageHeader title={t("ordersTitle")} actions={<OrdersFilter />} />

      {orders.length === 0 ? (
        <OrdersEmptyState />
      ) : (
        <OrdersList orders={orders} />
      )}
    </>
  );
}
