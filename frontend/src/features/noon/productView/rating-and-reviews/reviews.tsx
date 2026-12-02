"use client";
import { Link } from "@/i18n/navigation";
import { Button } from "@/src/components/ui/button";
import { Field, FieldLabel } from "@/src/components/ui/field";
import { ProductDetailsRate } from "@/src/components/ui/rating/product-details-rate";
import { Select } from "@/src/components/ui/base-inputs/select";
import { Separator } from "@/src/components/ui/separator";
import {
  ArrowDownUpIcon,
  CircleCheckIcon,
  FilterIcon,
  LanguagesIcon,
  StarIcon,
  ThumbsUpIcon,
} from "lucide-react";
import { useTranslations } from "next-intl";
import Image from "next/image";
import React from "react";
import { IProductDetails } from "../types";
import getStarSColorByCount from "../helpers/get-stars-color-by-count";
import useFilterReviews from "../helpers/use-filter-reviews";

// R12 (owner-approved): the 12 hot-linked noon "customer photos" that showed
// on every product were removed. The reviews API sends no media yet.


type Props = {
  reviews: IProductDetails["reviews"]["items"];
};

export default function Reviews({ reviews }: Props) {
  const t = useTranslations("productView");
  const { filteredReviews, setReviewFilter, filtersValue } =
    useFilterReviews(reviews);
  const LIST_FILTER_BY = [
    { label: t("allStars"), value: "all" },
    { label: <StarsStack count={5} />, value: "5" },
    { label: <StarsStack count={4} />, value: "4" },
    { label: <StarsStack count={3} />, value: "3" },
    { label: <StarsStack count={2} />, value: "2" },
    { label: <StarsStack count={1} />, value: "1" },
  ];
  const LIST_SORT_BY = [
    { label: t("topReviews"), value: "top" },
    { label: t("mostRecent"), value: "recent" },
    { label: t("highestRating"), value: "high" },
    { label: t("lowestRating"), value: "low" },
  ];
  if (!reviews.length) {
    return (
      <div className="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border bg-gray-5 px-6 py-10 text-center">
        <Image
          src={"/images/no-reviews-found.svg"}
          alt=""
          width={140}
          height={90}
        />
        <p className="text-sm font-semibold text-light">{t("noReviewsFound")}</p>
      </div>
    );
  }
  return (
    <div className="lg:ps-6">
      {/* reviews header */}
      <div className="flex flex-wrap items-center gap-2 mb-5">
        <h3 className="text-lg xl:text-xl font-bold">
          {t("allReviews")}
          <span className="ms-1 text-gray font-semibold">({reviews.length})</span>
        </h3>
        <Button
          className={
            "h-auto bg-light-blue text-blue self-stretch min-h-12 px-2 xl:px-6 ms-auto text-sm hover:border-blue hidden lg:flex"
          }
        >
          <LanguagesIcon /> {t("translateAllReviews")}
        </Button>
        <Field className="w-fit xl:flex-row gap-2 hidden lg:flex">
          <FieldLabel className="text-sm">
            <FilterIcon className="w-4" />
            {t("filterBy")}
          </FieldLabel>
          <Select
            items={LIST_FILTER_BY}
            onValueChange={(v) => setReviewFilter({ rating: v as string })}
            defaultValue={filtersValue.rating ?? "all"}
            triggerClass="min-w-[142px]!"
          />
        </Field>
        <Field className="w-fit xl:flex-row gap-2 hidden lg:flex">
          <FieldLabel className="text-sm">
            <ArrowDownUpIcon className="w-4" />
            {t("sortBy")}
          </FieldLabel>
          <Select
            items={LIST_SORT_BY}
            onValueChange={(v) => setReviewFilter({ sort: v as string })}
            defaultValue={filtersValue.sort ?? "top"}
            triggerClass="min-w-[142px]!"
          />
        </Field>
      </div>
      {/* reviews list */}
      {filteredReviews.map((review) => (
        <React.Fragment key={review.id}>
          <div className="flex flex-col gap-3 rounded-xl border border-border bg-white p-4">
            {/* review head */}
            <div className="flex items-start gap-3">
              <div className="w-11 h-11 shrink-0 rounded-full bg-brand-50 grid place-items-center font-bold text-brand-700">
                {review.reviewer_name.split("")[0]}
              </div>
              <div>
                <p className="text-light text-sm pe-3 border-e border-border">
                  {review.reviewer_name}
                </p>
                <p className="text-gray text-xs pe-3">
                  {new Date(review.created_at).toLocaleDateString()}
                </p>
              </div>
              {/* R12: only when the API says the reviewer bought it */}
              {review.is_verified_purchase && (
                <div className="px-2 py-0.5 rounded-full flex items-center gap-1 bg-brand-50 text-brand-700 text-xs font-semibold">
                  <CircleCheckIcon className="w-4" />
                  <p className="">{t("verifiedPurchase")}</p>
                </div>
              )}
            </div>
            {/* rating */}
            <ProductDetailsRate rating={review.rating} size="xs" />
            {/* images */}
            {/* {!!review.images?.length && (
              <div className="flex flex-wrap gap-2 items-center">
                {review.images.map((image, i) => (
                  <Image
                    key={i}
                    src={image}
                    alt="review image"
                    className="aspect-square rounded-lg"
                    width={52}
                    height={52}
                  />
                ))}
              </div>
            )} */}
            {/* product color and link */}
            <div className="flex items-center">
              {/* <p className="text-sm text-gray">
                {t("color")}:{" "}
                <span className="font-semibold">{review.variant}</span>
              </p> */}
              <Separator orientation="vertical" className={"mx-2"} />
              <Link href={"#"} className="text-blue font-semibold">
                {t("viewProduct")}
              </Link>
            </div>
            {/* product overview */}
            <p className="text-lg font-bold text-light -mt-2">
              {review?.title}
            </p>
            {/* review */}
            <p className="text-sm text-gray">{review.body}</p>
            {/* translate button */}
            <Button className={"text-blue text-sm underline w-fit"}>
              {t("translateToEnglish")}
            </Button>
            {/* helpful button (like) */}
            <Button className={"border border-gray text-gray w-fit"}>
              <ThumbsUpIcon /> {t("helpful")} ({review.helpful_count})
            </Button>
          </div>
          <div className="h-3 last:hidden" aria-hidden />
        </React.Fragment>
      ))}
    </div>
  );
}

const StarsStack = ({ count }: { count: number }) => {
  const color = getStarSColorByCount(count);
  return (
    <div className="flex items-center gap-1">
      {Array.from({ length: count }).map((e, i) => (
        <StarIcon
          key={i}
          className={`w-4`}
          style={{
            fill: color,
            color: color,
          }}
        />
      ))}
    </div>
  );
};
