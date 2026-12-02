import { Separator } from "@/src/components/ui/separator";
import { getTranslations } from "next-intl/server";
import React from "react";
import { IProductDetails } from "./types";
import getLocale from "@/src/helpers/getLocale";

type props = {
  overviewData: {
    overview: IProductDetails["product"]["description"];
    highlights: IProductDetails["product"]["highlights"];
    specification: IProductDetails["product"]["specifications"];
  };
};

export default async function ProductOverview({ overviewData }: props) {
  const t = await getTranslations("productView");
  const middleIndex = Math.ceil(overviewData.specification.length / 2);
  const locale = await getLocale();

  const leftColumn = overviewData.specification.slice(0, middleIndex);
  const rightColumn = overviewData.specification.slice(middleIndex);
  return (
    <>
      <h3 className="pt-6 pb-4 text-xl lg:text-2xl font-bold text-light">
        {t("productOverview")}
      </h3>
      {/* overview */}
      <Separator />
      <div
        dangerouslySetInnerHTML={{
          __html: overviewData.overview[locale] as string,
        }}
        className="pt-6 pb-5 text-secondary leading-relaxed"
      />
      {/* highlights */}
      {!!overviewData.highlights.length && (
        <>
          <h5 className="text-sm font-semibold text-light uppercase">{t("highlights")}</h5>
          <ul className="pt-3 pb-5 text-secondary list-disc ps-6 marker:text-brand-600">
            {overviewData.highlights.map((ov) => (
              <li key={ov.id} className="not-last:mb-1">
                {ov.text[locale]}
              </li>
            ))}
          </ul>
        </>
      )}
      {/* specifications table */}
      {!!overviewData.specification.length && (
        <>
          <h5 className="text-sm font-semibold text-light uppercase mb-3">
            {t("specification")}
          </h5>
          <div className="md:flex gap-x-4 gap-y-3 flex-wrap text-xs md:text-sm">
            {/*left col  */}
            <div className="md:w-[calc((100%-16px)/2)] overflow-hidden rounded-xl border border-border">
              {leftColumn.map((sp) => (
                <div
                  key={sp.id}
                  className="even:bg-white odd:bg-gray-5 flex px-4 py-3 gap-3"
                >
                  <p className="w-[45%] md:w-[30%] text-light ">
                    {sp.key[locale]}
                  </p>
                  <p className="">{sp.value[locale]}</p>
                </div>
              ))}
            </div>
            {/*right col  */}
            <div className="md:w-[calc((100%-16px)/2)] overflow-hidden rounded-xl border border-border">
              {rightColumn.map((sp) => (
                <div
                  key={sp.id}
                  className="even:bg-white odd:bg-gray-5 flex px-4 py-3 gap-3"
                >
                  <p className="w-[45%] md:w-[30%] text-light ">
                    {sp.key[locale]}
                  </p>
                  <p className="">{sp.value[locale]}</p>
                </div>
              ))}
            </div>
          </div>
        </>
      )}
    </>
  );
}
