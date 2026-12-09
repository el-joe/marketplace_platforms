import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import MobileNav from "@/src/layout/noon/MobileNav";
import LowerFooter from "@/src/layout/shared/lower-footer";
import Footer from "@/src/layout/noon/Footer";
import Header from "@/src/layout/noon/header/Header";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("flights");

  return { title: t("metaTitle"), description: t("metaDescription") };
}

export default async function FlightsLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <>
      <Header />
      <main className="md:pt-26">{children}</main>
      <MobileNav />
      <Footer />
    </>
  );
}
