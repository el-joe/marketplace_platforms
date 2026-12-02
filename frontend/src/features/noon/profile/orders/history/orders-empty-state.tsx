import { getTranslations } from "next-intl/server";
import AccountEmptyState from "@/src/components/account/account-empty-state";

export default async function OrdersEmptyState() {
  const t = await getTranslations("profile");
  return (
    <AccountEmptyState
      image="/images/profile/no-orders-found.svg"
      imageAlt={t("noOrdersFound")}
      title={t("noOrdersFound")}
      message={t("noOrdersFoundMessage")}
    />
  );
}
