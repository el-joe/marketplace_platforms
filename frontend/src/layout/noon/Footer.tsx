import { Link } from "@/i18n/navigation";
import { getTranslations } from "next-intl/server";
import Image from "next/image";
import React from "react";
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from "@/src/components/ui/accordion";
import LowerFooter from "../shared/lower-footer";
import {
  FOOTER_STATIC_PAGE_GROUPS,
  getFooterData,
} from "@/src/services/footer";
import getLocale from "@/src/helpers/getLocale";

const SOCIAL_ICONS: Record<string, string> = {
  facebook: "/images/facebook-social.svg",
  x: "/images/Twitter-X-social.svg",
  twitter: "/images/Twitter-X-social.svg",
};

// R15: local store badges (were hot-linked from the noon CDN).
const APP_STORE_ICONS: Record<string, string> = {
  app_store: "/images/redesign/store-badges/app-store.svg",
  google_play: "/images/redesign/store-badges/google-play.svg",
  huawei: "/images/redesign/store-badges/app-gallery.svg",
};

const isNoonCdn = (url: string) => /(^|\/\/)[a-z0-9.-]*nooncdn\.com\//i.test(url);

// Keeps the footer short however large the category tree grows.
const MAX_CATEGORIES = 8;
const MAX_LINKS_PER_CATEGORY = 6;

type FooterColumn = {
  id: string;
  linksType: string;
  links: { id: string; link: string; label: string }[];
};

const Footer = async () => {
  const t = await getTranslations("footer");
  const locale = await getLocale();
  const {
    categories,
    social_links,
    bottom_nav_links,
    app_store_links,
    payment_methods,
    static_pages = [],
  } = await getFooterData();

  const footerLinks: FooterColumn[] = categories
    .slice(0, MAX_CATEGORIES)
    .map((category) => ({
    id: category.id,
    linksType: category.name[locale] ?? category.name.en ?? "",
    links: category.children.slice(0, MAX_LINKS_PER_CATEGORY).map((child) => ({
      id: child.id,
      link: child.link,
      label: child.name[locale] ?? child.name.en ?? "",
    })),
  }));

  // Admin-managed static pages (About Us, Terms, Privacy, ...), one column per
  // footer group after the category columns; ungrouped pages go last.
  const staticPageGroups = [...FOOTER_STATIC_PAGE_GROUPS, null]
    .map((group) => ({
      id: `static-pages-${group ?? "other"}`,
      linksType: t(`staticGroups.${group ?? "other"}`),
      links: static_pages
        .filter((page) => (page.footer_group ?? null) === group)
        .map((page) => ({
          id: page.id,
          link: page.link,
          label: page.title[locale] || page.title.en || page.title.ar || "",
        })),
    }))
    .filter((group) => group.links.length > 0);

  footerLinks.push(...staticPageGroups);

  return (
    <footer>
      {/* upper footer */}
      <div className="container pt-3 pb-6">
        {/* links */}
        {/* flowing columns: any number of groups wraps instead of overflowing */}
        <div className="hidden md:block columns-[11rem] gap-6 mb-2">
          {footerLinks.map((linksG) => (
            <div key={linksG.id} className="break-inside-avoid mb-6">
              <h5 className="font-bold text-light">{linksG.linksType}</h5>
              <ul className="flex flex-col gap-1">
                {linksG.links.map((link) => (
                  <li key={link.id}>
                    <Link href={link.link} className="text-gray text-sm wrap-break-word">
                      {link.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>
        <Accordion className="md:hidden">
          {footerLinks.map((linksG) => (
            <AccordionItem
              key={linksG.id}
              value={linksG.id}
              className={"border-b-gray-2"}
            >
              <AccordionTrigger>{linksG.linksType}</AccordionTrigger>
              <AccordionContent>
                <ul className="flex flex-col gap-1">
                  {linksG.links.map((link) => (
                    <li key={link.id}>
                      <Link
                        href={link.link}
                        className="text-gray text-sm decoration-0!"
                        style={{ textDecoration: "none" }}
                      >
                        {link.label}
                      </Link>
                    </li>
                  ))}
                </ul>
              </AccordionContent>
            </AccordionItem>
          ))}
        </Accordion>
        {/* get the app and social links */}
        <div className="flex flex-col md:flex-row justify-around items-center">
          {/* get app */}
          {app_store_links.length > 0 && (
            <div>
              <h5 className="text-light font-medium mb-3 text-center">
                {t("shopONTheGo")}
              </h5>
              <div className="flex items-center gap-2 justify-center">
                {app_store_links.map((link) => (
                  <Link href={link.url ?? "/"} key={link.id}>
                    <Image
                      src={
                        // R15: seeded footer rows still point at the noon CDN;
                        // those fall back to the local badges.
                        (link.icon && !isNoonCdn(link.icon) ? link.icon : null) ??
                        APP_STORE_ICONS[link.platform ?? ""] ??
                        APP_STORE_ICONS.app_store
                      }
                      alt=""
                      width={84}
                      height={26}
                    />
                  </Link>
                ))}
              </div>
            </div>
          )}
          {/* social links */}
          {social_links.length > 0 && (
            <div>
              <h5 className="text-light font-medium mb-3 text-center">
                {t("contactWithUs")}
              </h5>
              <div className="flex items-center gap-1.5 justify-center">
                {social_links.map((link) => (
                  <Link
                    href={link.url ?? "/"}
                    key={link.id}
                    className="aspect-square w-10 rounded-full bg-main grid place-items-center"
                  >
                    <Image
                      src={
                        link.icon ??
                        SOCIAL_ICONS[link.platform ?? ""] ??
                        "/images/facebook-social.svg"
                      }
                      width={20}
                      height={20}
                      alt=""
                      className="invert-100"
                    />
                  </Link>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
      <LowerFooter
        paymentMethods={payment_methods}
        bottomNavLinks={bottom_nav_links}
        locale={locale}
        className="container pb-7 pt-4 flex flex-col md:flex-row justify-between gap-2 items-center bg-gray-2"
      />
    </footer>
  );
};

export default Footer;
