"use client";
import React from "react";
import { IMarketerItem } from "./helpers/types";
import { Link } from "@/i18n/navigation";
import { Swiper, SwiperSlide } from "swiper/react";
import { useTranslations } from "next-intl";
import { Navigation } from "swiper/modules";
import { useSearchParams } from "next/navigation";
import { ArrowLeft, ChevronRight } from "lucide-react";
import MarketerCard from "./components/marketer-card";

type Props = {
  list: IMarketerItem[];
  type: string;
};

export default function MarketersList({ list, type }: Props) {
  const t = useTranslations("marketers");
  const searchParams = useSearchParams();

  const isTypeSelected = searchParams.has("type");

  const linkParams = new URLSearchParams(searchParams.toString());

  if (isTypeSelected) {
    linkParams.delete("type");
  } else {
    linkParams.set("type", type);
  }

  const targetHref = `?${linkParams.toString()}`;

  return (
    <section className="py-2">
      <div className="flex items-center justify-between pb-3">
        <h2 className="flex items-center gap-2 text-lg font-bold">
          <span aria-hidden className="h-5 w-1 rounded-full bg-brand-600" />
          {t(type)}
          <span className="rounded-full bg-gray-2 px-2 py-0.5 text-xs font-semibold text-light tabular-nums">
            {list.length}
          </span>
        </h2>

        <Link
          href={targetHref}
          className="flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold text-main transition-colors hover:bg-brand-50"
        >
          {isTypeSelected ? (
            <>
              <ArrowLeft className="size-4 rtl:rotate-180" /> {t("back")}
            </>
          ) : (
            <>
              {t("viewAll")}
              <ChevronRight aria-hidden className="size-4 rtl:rotate-180" />
            </>
          )}
        </Link>
      </div>

      {isTypeSelected ? (
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
          {list.map((m) => (
            <MarketerCard key={m.id} data={m} />
          ))}
        </div>
      ) : (
        <Swiper
          modules={[Navigation]}
          navigation
          // slidesPerView={2}
          slidesPerView={"auto"}
          spaceBetween={12}
          // breakpoints={{
          //   576: { slidesPerView: 3 },
          //   992: { slidesPerView: 4 },
          //   1200: { slidesPerView: 6 },
          // }}
        >
          {list.map((m) => (
            <SwiperSlide key={m.id} className="w-fit! py-1">
              <MarketerCard data={m} className="w-40 sm:w-44 lg:w-52" />
            </SwiperSlide>
          ))}
        </Swiper>
      )}
    </section>
  );
}
