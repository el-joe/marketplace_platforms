import { getTranslations } from "next-intl/server";
import { format } from "date-fns";
import Card from "@/src/components/shared/Card";

type Props = {
  orderId: string;
  orderDate: string;
  idLabel?: string;
};

export default async function OrderIdDateCard({
  orderId,
  orderDate,
  idLabel,
}: Props) {
  const t = await getTranslations("profile");

  return (
    <Card className="rounded-[14px] flex flex-col gap-1 border border-gray-borders p-4 sm:flex-row sm:items-center sm:justify-between md:p-5">
      <p className="font-medium">
        {idLabel ?? t("orderIdPrefix")}{" "}
        <span className="font-semibold" dir="ltr">{orderId}</span>
      </p>
      <p className="text-sm text-gray">
        {t("orderDatePrefix")} {format(new Date(orderDate), "d MMM yyyy")}
      </p>
    </Card>
  );
}
