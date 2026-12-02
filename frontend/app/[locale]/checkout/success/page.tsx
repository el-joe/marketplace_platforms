import React from "react";
import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import CheckoutSuccess from "@/src/features/noon/checkout/success";

export async function generateMetadata(): Promise<Metadata> {
  const [t, tMeta] = await Promise.all([
    getTranslations("checkout"),
    getTranslations("meta"),
  ]);
  // The checkout layout sets a plain title, so the root "%s | Nawy" template
  // does not reach this page — add the brand explicitly.
  return {
    title: { absolute: `${t("successPageTitle")} | ${tMeta("siteName")}` },
  };
}

type Props = {
  searchParams: Promise<{ [key: string]: string | string[] | undefined }>;
};

export default async function CheckoutSuccessPage({ searchParams }: Props) {
  const resolvedSearchParams = await searchParams;
  const rawOrderNumber = resolvedSearchParams?.order_number;
  const orderNumber = Array.isArray(rawOrderNumber)
    ? rawOrderNumber[0]
    : rawOrderNumber;

  return <CheckoutSuccess orderNumber={orderNumber} />;
}
