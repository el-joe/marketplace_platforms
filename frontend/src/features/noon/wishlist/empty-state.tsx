"use client";
import { useTranslations } from "next-intl";
import Image from "next/image";
import React from "react";

export default function EmptyState() {
  const t = useTranslations("wishlist");
  return (
    <div className="w-full h-full flex flex-col items-center justify-start pt-12 gap-3">
      {/* R15: local Nawy empty-state art (was a hot-linked noon CDN video) */}
      <Image
        src="/images/redesign/empty-states/no-products.webp"
        alt=""
        width={200}
        height={200}
        className="size-40 object-contain"
      />
      <p className="text-2xl font-semibold text-light">
        {t("readyToMakeAWish")}
      </p>
      <p className="font-semibold text-gray">
        {t("readyToMakeAWishDescription")}
      </p>
    </div>
  );
}
