"use client";
import Image from "next/image";
import Price from "../../Price";
import { Product } from "@/types/globals";
import useLocale from "@/src/hooks/use-locale";
import { Link } from "@/i18n/navigation";
import AddToCartButton from "@/src/components/shared/add-to-cart-button";
import { getImageURL } from "@/src/helpers/get-image-url";
import { getListingImage } from "@/src/types/media";

const MegaDealsCard = ({ data }: { data: Product }) => {
  const locale = useLocale();
  return (
    <div className="group overflow-hidden rounded-xl w-[calc(100%/2-0.5rem)] bg-white shadow-e1 transition-shadow duration-200 hover:shadow-e2">
      <div className="bg-white relative">
        {/* badge */}
        <div className="absolute top-2 end-2 z-1 max-w-[calc(100%-1rem)] rounded-full bg-brand-800 px-2 py-0.5 w-fit text-white text-[10px] font-semibold xl:px-2.5 xl:text-xs line-clamp-1">
          {data?.category_name?.[locale]}
        </div>
        {/* image */}
        <Image
          src={getImageURL(getListingImage(data))}
          alt={(locale === "ar" ? data?.name_ar : data?.name_en) ?? ""}
          width={900}
          height={600}
          className="h-46 lg:h-18 xl:h-22 2xl:h-40 object-contain transition-transform duration-300 group-hover:scale-[1.03]"
        />
        {/* add to cat button */}
        <AddToCartButton
          listingId={data?.listing_id}
          size="sm"
          hasCustomAttributes={!!data?.has_custom_attributes}
          customAttributes={data?.custom_attributes ?? []}
        />
      </div>
      {/* body */}
      <Link
        href={`/products/${data?.url_param}`}
        className="block bg-gray-2 px-3 pt-2 pb-2.5"
      >
        <h4 className="text-xs leading-snug text-primary xl:text-sm line-clamp-2 mb-1">
          {locale === "ar" ? data?.name_ar : data?.name_en}
        </h4>
        <Price currentPrice={data?.price} currency={data?.currency} />
      </Link>
    </div>
  );
};

export default MegaDealsCard;
