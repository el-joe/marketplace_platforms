import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { cookies } from "next/headers";
import { Cairo, Geist, Geist_Mono, Inter } from "next/font/google";
// import { getLocale } from "next-intl/server";
import { Toaster } from "react-hot-toast";
import NextTopLoader from "nextjs-toploader";
import RootProviders from "@/src/providers";
import { NavigationLoadingProvider } from "@/src/providers/navigation-loading-provider";
import NavigationLoadingOverlay from "@/src/components/shared/navigation-loading-overlay";

import "swiper/css";
import "swiper/css/pagination";
import "swiper/css/navigation";
import "swiper/css/grid";
import "./globals.css";

import getLocale from "@/src/helpers/getLocale";
import AuthDialog from "@/src/components/shared/dialogs/AuthDialog";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

// English UI typeface (Arabic stays on Cairo) — wired through `--font-app` in globals.css.
const inter = Inter({
  variable: "--font-inter",
  subsets: ["latin"],
  display: "swap",
});

const cairo = Cairo({
  variable: "--font-cairo",
  subsets: ["latin", "arabic"],
  display: "swap",
});

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("meta");
  const siteName = t("siteName");
  // Pages that set their own title keep it; anything without one shows the brand.
  return {
    title: { default: siteName, template: `%s | ${siteName}` },
    description: t("description"),
    applicationName: siteName,
  };
}

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const [locale, cookieStore] = await Promise.all([getLocale(), cookies()]);
  // Same rule as useAuth on the client, so SSR and hydration agree on the
  // logged-in header (no "Log in" → "Hi, …" hydration mismatch).
  const initialIsLogged =
    !!cookieStore.get("access_token")?.value ||
    !!cookieStore.get("refresh_token")?.value;
  return (
    <html
      lang={locale}
      dir={locale === "ar" ? "rtl" : "ltr"}
      suppressHydrationWarning
      className={`${geistSans.className} ${geistMono.className} ${cairo.className} ${cairo.variable} ${inter.variable} h-full antialiased`}
    >
      <body suppressHydrationWarning className="pb-15 md:pb-0">
        <NextTopLoader color="#06807F" showSpinner={false} />
        <NavigationLoadingProvider>
          <NavigationLoadingOverlay />
          <RootProviders locale={locale} initialIsLogged={initialIsLogged}>
            <Toaster position="bottom-right" />
            {children}
            {/* dialogs */}
            <AuthDialog />
          </RootProviders>
        </NavigationLoadingProvider>
      </body>
    </html>
  );
}
