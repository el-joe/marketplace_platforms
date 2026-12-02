import CountDown from "@/src/components/shared/CountDown";
import { Button } from "@/src/components/ui/button";
import { Link } from "@/i18n/navigation";
import { getTranslations } from "next-intl/server";
import getLocale from "@/src/helpers/getLocale";
import { cn } from "@/src/lib/utils";
import { Block } from "../types";
import MegaDealsCard from "./mega-deals-card";
import { ChevronRight } from "lucide-react";
import { sectionHeadingClass } from "./section-styles";

const MegaDeals = async ({ data }: { data: Block }) => {
  const t = await getTranslations("home");
  const locale = await getLocale();
  return (
    <div
      className={cn(
        "relative flex h-full flex-col rounded-2xl p-3 lg:p-5",
        !data?.background_color && "bg-brand-50",
      )}
      style={{ backgroundColor: data?.background_color as string }}
    >
      {/* countdown: pill centred on the top edge */}
      <div className="mb-3 flex justify-center lg:mb-4">
        <div
          className="flex items-center overflow-hidden rounded-full bg-brand-900 shadow-e1 [&>div]:h-8 [&>div]:gap-1 [&>div]:bg-transparent! [&>div]:px-3.5 [&>div]:text-base [&>div]:tabular-nums lg:[&>div]:text-lg [&_svg]:text-yellow"
          dir="ltr"
        >
          <CountDown targetDate={data?.config?.ends_at as string} />
        </div>
      </div>
      <div className="mb-3 flex items-center justify-between gap-3 lg:mb-4">
        <h3 className={cn("flex-1", sectionHeadingClass)}>
          {locale === "ar"
            ? data?.title?.ar || data?.config?.title_ar
            : data?.title?.en || data?.config?.title_en}
        </h3>
        {data?.config?.show_view_all && data?.config?.view_all_url && (
          <Link href={data.config.view_all_url} className="shrink-0">
            <Button className={"h-8 gap-1 rounded-full bg-white px-3 text-sm font-semibold capitalize text-brand-700 shadow-e1 hover:bg-brand-100 hover:text-brand-800"}>
              {t("allDeals")}
              <ChevronRight className="size-4 rtl:rotate-180" aria-hidden />
            </Button>
          </Link>
        )}
      </div>
      {/* mega deals cards */}
      <div className="flex flex-1 flex-wrap gap-4">
        {data?.products?.map((deal) => (
          <MegaDealsCard key={deal.slug} data={deal} />
        ))}
      </div>
    </div>
  );
};

export default MegaDeals;
