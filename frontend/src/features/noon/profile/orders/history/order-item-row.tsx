import Image from "next/image";
import { getLocale, getTranslations } from "next-intl/server";
import Price from "@/src/components/shared/Price";
import { Link } from "@/i18n/navigation";
import { ShieldCheck } from "lucide-react";
import type { OrderDetailItem } from "../helpers/types";
import type { ReactNode } from "react";
import { getImageURL } from "@/src/helpers/get-image-url";
import { getListingImage } from "@/src/types/media";
import CustomAttributeValues from "@/src/components/shared/custom-attribute-values";

type Props = {
  item: OrderDetailItem;
  showItemId?: boolean;
  leading?: ReactNode;
};

export default async function OrderItemRow({
  item,
  showItemId,
  leading,
}: Props) {
  const t = await getTranslations("profile");
  const locale = await getLocale();
  const name = locale === "ar" && item.name_ar ? item.name_ar : item.name_en;

  return (
    <div className="flex flex-wrap items-start gap-3 md:flex-nowrap md:gap-4 py-4 not-first:border-t border-gray-borders">
      {leading}

      <Image
        src={
          getListingImage(item)
            ? getImageURL(getListingImage(item))
            : "/images/profile/orders-icon.svg"
        }
        alt={name}
        width={72}
        height={72}
        className="rounded-[10px] bg-gray-2 object-contain size-16 md:size-18 shrink-0"
      />

      <div className="flex-1 min-w-0">
        <p className="text-sm font-semibold text-primary md:text-base">{name}</p>
        <p className="text-sm text-gray mt-1">
          {t("qtyLabel", { count: item.quantity })}
        </p>
        <CustomAttributeValues values={item.custom_attributes} className="mt-1" />
        {!item.can_return && (
          <p className="text-xs text-gray mt-1">
            {t("cannotExchangeOrReturn")}
          </p>
        )}
        {item.can_claim_warranty && (
          <Link
            href={`/warranty-claims/create?order_item_id=${item.id}`}
            className="text-xs font-semibold text-brand-700 hover:underline flex items-center gap-1 mt-1"
          >
            <ShieldCheck className="size-3.5" />
            {t("fileWarrantyClaim")}
          </Link>
        )}
        <div className="font-bold mt-2">
          <Price currentPrice={item.line_total} size="sm" />
        </div>
      </div>

      {showItemId && (
        <div className="flex basis-full flex-col items-start gap-2 ps-[76px] md:basis-auto md:shrink-0 md:items-end md:ps-0">
          <span className="break-all text-xs text-gray">
            {t("itemIdLabel")} {item.id}
          </span>
        </div>
      )}
    </div>
  );
}
