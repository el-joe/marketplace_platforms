import Price from "@/src/components/shared/Price";

import Image from "next/image";
import { Product } from "@/types/globals";
import useLocale from "@/src/hooks/use-locale";
import { Link } from "@/i18n/navigation";
import AddToCartButton from "@/src/components/shared/add-to-cart-button";
import { getImageURL } from "@/src/helpers/get-image-url";
import { getListingImage } from "@/src/types/media";

const SpotlightCard = ({ data }: { data: Product }) => {
  const locale = useLocale();
  return (
    <Link
      href={`/products/${data?.url_param}`}
      className="group w-38 lg:w-48 xl:w-96 rounded-2xl overflow-hidden flex flex-col border border-border-color bg-white h-full transition-[box-shadow,border-color] duration-200 hover:border-brand-200 hover:shadow-e2"
    >
      {/* card top (image, label, cart button ) */}
      <div className="relative bg-gray-2">
        {/* top right label */}
        {data?.category_name?.[locale] && (
          <div className="absolute top-2 start-2 z-1 max-w-[calc(100%-1rem)] line-clamp-1 rounded-full bg-brand-800 text-white px-2 py-0.5 text-[10px] font-semibold lg:text-xs">
            {data.category_name?.[locale]}
          </div>
        )}
        {/* cart button */}
        <AddToCartButton
          listingId={data?.listing_id}
          size="sm"
          hasCustomAttributes={!!data?.has_custom_attributes}
          customAttributes={data?.custom_attributes ?? []}
        />
        {/* image */}
        <Image
          src={getImageURL(getListingImage(data))}
          alt={locale === "ar" ? data.name_ar : data?.name_en}
          width={400}
          height={700}
          className="h-36 lg:h-44 object-contain mix-blend-multiply transition-transform duration-300 group-hover:scale-[1.03]"
        />
      </div>
      {/* card body (title, price) */}
      <div className="p-3 flex flex-col gap-1 lg:gap-2 lg:p-3.5">
        <h3 className="text-sm font-medium leading-snug text-primary lg:text-base line-clamp-2">
          {locale === "ar" ? data.name_ar : data?.name_en}
        </h3>
        <Price
          currentPrice={data.price}
          oldPrice={Number(data.compare_at_price) || undefined}
          currency={data?.currency}
          size="lg"
        />
      </div>
    </Link>
  );
};

export default SpotlightCard;
