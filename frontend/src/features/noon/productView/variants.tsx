"use client";
import { IProductDetails } from "./types";
import useLocale from "@/src/hooks/use-locale";
import { cn } from "@/src/lib/utils";
import Image from "next/image";
import { Link } from "@/i18n/navigation";
import { getImageURL } from "@/src/helpers/get-image-url";
import SizeGuideSheet from "@/src/components/shared/size-guide/size-guide-sheet";
import type { SizeGuide } from "@/src/components/shared/size-guide/types";
import { isSizeAttribute } from "./helpers/is-size-attribute";

type Props = {
  variantsData: IProductDetails["product_attributes"];
  /** M2-34: the seller's size guide, linked next to the size chips. */
  sizeGuide?: SizeGuide | null;
};

export default function Variants({ variantsData, sizeGuide }: Props) {
  // The guide link sits on the size list, or on the first list when none looks like a size.
  const sizeListId =
    variantsData.find((list) => isSizeAttribute(list.name))?.attribute_id ??
    variantsData[0]?.attribute_id;
  return (
    <div className="flex flex-col gap-3">
      {variantsData.map((variantList) => (
        <VariantOptionsList
          key={variantList.attribute_id}
          list={variantList}
          sizeGuide={variantList.attribute_id === sizeListId ? sizeGuide : null}
        />
      ))}
    </div>
  );
}

function VariantOptionsList({
  list,
  sizeGuide,
}: {
  list: IProductDetails["product_attributes"][0];
  sizeGuide?: SizeGuide | null;
}) {
  const locale = useLocale();
  const imagesList = !!list.values.find((v) => !!v.variant_image);
  const selectedLabel = list.values.find((v) => v.selected)?.value[locale];
  return (
    <>
      <div className="flex items-center justify-between gap-2 mb-2 md:mb-3 mt-2 md:mt-0">
        <h5 className="md:text-gray font-semibold text-sm md:text-base uppercase">
          {list.name[locale]}
          {selectedLabel && (
            <span className="ms-2 normal-case font-bold text-primary">
              {selectedLabel}
            </span>
          )}
        </h5>
        {sizeGuide && <SizeGuideSheet guide={sizeGuide} />}
      </div>
      <div className="flex items-center flex-wrap gap-2 lg:gap-3">
        {list.values.map((value) => (
          <VariantCard
            key={value.attribute_value_id}
            variantData={value}
            withImage={imagesList}
          />
        ))}
      </div>
      <div className="lg:hidden"></div>
    </>
  );
}

function VariantCard({
  variantData,
  withImage,
}: {
  variantData: IProductDetails["product_attributes"][0]["values"][0];
  withImage: boolean;
}) {
  const locale = useLocale();
  if (!!withImage) {
    return (
      <VariantWrapper
        classes={cn(
          `p-2 rounded-lg border border-border-color bg-white cursor-pointer transition-all`,
          !variantData.disabled
            ? "hover:border-brand-400"
            : "opacity-35 line-through",
          variantData.selected && "border-brand-600 ring-2 ring-brand-100",
        )}
        url={variantData?.url_param as string}
        disabled={variantData.disabled || variantData.selected}
      >
        <Image
          className="h-26!"
          src={getImageURL(variantData?.variant_image)}
          alt="color image"
          width={80}
          height={160}
        />
        <p className="text-gray text-sm text-center">
          {variantData.value[locale]}
        </p>
      </VariantWrapper>
    );
  }

  return (
    <VariantWrapper
      classes={cn(
        `inline-flex min-w-12 items-center justify-center gap-2 py-1.5 px-3 lg:py-2.5 lg:px-5 text-sm lg:text-base font-medium rounded-lg border border-border-color bg-white cursor-pointer transition-all tabular-nums`,
        !variantData.disabled
          ? "hover:border-brand-400 hover:text-brand-700"
          : "opacity-35 line-through bg-gray-2",
        variantData.selected &&
          "border-brand-600 bg-brand-50 font-bold text-brand-800 ring-1 ring-brand-600",
      )}
      url={variantData?.url_param as string}
      disabled={variantData.disabled || variantData.selected}
    >
      {!!variantData?.color_hex && (
        <div
          className={cn("w-5 h-5 border rounded-full shrink-0")}
          style={{ background: variantData.color_hex }}
        ></div>
      )}
      {variantData.value[locale]}
    </VariantWrapper>
  );
}

const VariantWrapper = ({
  disabled,
  classes,
  url,
  children,
}: {
  disabled: boolean;
  classes: string;
  url: string;
  children: React.ReactNode;
}) => {
  if (!disabled) {
    return (
      <Link className={classes} href={`/products/${url}`}>
        {children}
      </Link>
    );
  } else {
    return <div className={classes}>{children}</div>;
  }
};
