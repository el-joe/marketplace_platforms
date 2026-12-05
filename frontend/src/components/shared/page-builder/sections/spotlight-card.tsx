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
      className="w-38 lg:w-48 xl:w-96 rounded-md overflow-hidden flex flex-col gap-1 lg:gap-2 bg-gray-2 h-full"
    >
      {/* card top (image, label, cart button ) */}
      <div className="relative bg-white">
        {/* top right label */}
        {data?.category_name?.[locale] && (
          <div className="absolute top-0 right-0 bg-green-2 text-white px-2 py-0.5 text-[9px] lg:text-sm rounded-bl-md">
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
          className="h-36 lg:h-44 w-full object-contain"
        />
      </div>
      {/* card body (title, price) */}
      <div className="p-2 flex flex-col gap-0.5 lg:gap-2">
        <h3 className="text-sm lg:text-base line-clamp-2">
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
