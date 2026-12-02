import { getTranslations } from "next-intl/server";
import { format } from "date-fns";
import Card from "@/src/components/shared/Card";
import type { StorePurchase } from "../helpers/types";

type Props = { purchases: StorePurchase[] };

/** In-store receipts recorded at Nawy branches for this customer. */
export default async function StorePurchases({ purchases }: Props) {
  const t = await getTranslations("nawyCard");
  if (purchases.length === 0) return null;

  return (
    <section className="mt-6">
      <h2 className="text-base font-semibold text-primary">{t("storePurchases")}</h2>
      <Card className="rounded-[14px] border border-gray-borders mt-3 divide-y divide-border">
        {purchases.map((sale) => {
          const meta = [
            sale.sale_number,
            format(new Date(sale.created_at), "dd MMM yyyy"),
          ].join(" · ");
          const sub = [
            t("items", { count: sale.items_count }),
            t.has(`saleStatuses.${sale.status}`)
              ? t(`saleStatuses.${sale.status}`)
              : sale.status_label,
          ].join(" · ");
          const earned = t("pointsEarned", { points: sale.points_earned });
          return (
            <div
              key={sale.sale_number}
              className="flex items-center justify-between gap-3 px-4 py-3"
            >
              <div className="min-w-0">
                <p className="text-sm font-semibold truncate">{sale.store}</p>
                <p className="text-xs text-gray" dir="ltr">
                  {meta}
                </p>
                <p className="text-xs text-gray">{sub}</p>
              </div>
              <div className="text-end">
                <p className="text-sm font-bold whitespace-nowrap">
                  {sale.total.toLocaleString("en-US", {
                    maximumFractionDigits: 2,
                  })}{" "}
                  {sale.currency}
                </p>
                {sale.points_earned > 0 && (
                  <p className="text-xs text-[#38AE04]">{earned}</p>
                )}
              </div>
            </div>
          );
        })}
      </Card>
    </section>
  );
}
