import CheckoutFooter from "@/src/layout/checkout/footer";
import { CheckoutHeader } from "@/src/layout/checkout/header";
import React from "react";
import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("checkout");
  return { title: t("pageTitle") };
}

type Props = { children: React.ReactNode };

export default function layout({ children }: Props) {
  return (
    <>
      <CheckoutHeader />
      {children}
      <CheckoutFooter />
    </>
  );
}
