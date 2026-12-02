import { getTranslations } from "next-intl/server";
import { ChevronRightIcon } from "lucide-react";
import { Link } from "@/i18n/navigation";
import Card from "@/src/components/shared/Card";
import getLocale from "@/src/helpers/getLocale";
import { cn } from "@/src/lib/utils";

type Props = {
  orderNumber: string;
};

export default async function OrderSummaryLink({ orderNumber }: Props) {
  const t = await getTranslations("profile");

  const locale = await getLocale();

  return (
    <Link href={`/orders/${orderNumber}/summary`}>
      <Card className="rounded-[14px] flex items-center justify-between border border-gray-borders p-4 md:p-5 transition-colors hover:border-brand-200 gap-3">
        <div>
          <h2 className="text-base font-semibold text-primary">{t("viewOrderInvoiceSummary")}</h2>
          <p className="text-sm text-gray">{t("findInvoiceShippingDetails")}</p>
        </div>
        <ChevronRightIcon
          className={cn(
            "size-5 shrink-0 text-gray",
            locale === "ar" ? "rotate-180" : "",
          )}
        />
      </Card>
    </Link>
  );
}
