"use client";
import { useState } from "react";
import {
  BriefcaseBusinessIcon,
  ChevronDownIcon,
  ChevronLeft,
  ChevronRight,
  DotIcon,
  HeartIcon,
  HomeIcon,
  LanguagesIcon,
  LogOutIcon,
  LucideProps,
  MapPinIcon,
  Package2Icon,
  ShoppingCartIcon,
  UserCircleIcon,
} from "lucide-react";
import { Link, useRouter } from "@/i18n/navigation";
import { countryDisplayName } from "@/src/helpers/country-display-name";
import { useTranslations } from "next-intl";
import Image from "next/image";
import { useQuery } from "@tanstack/react-query";
import { useCartContext } from "@/src/providers/cart-provider";
import useLocale from "@/src/hooks/use-locale";
import { useAuthContext } from "@/src/providers/auth-provider";
import SideCategoriesList from "./SideCategoriesList";
import Logo from "@/src/components/shared/Logo";
import AddressDialog from "@/src/components/shared/dialogs/address-dialog/address-dialog";
import { Button } from "@/src/components/ui/button";
import SearchField from "./search-field";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/src/components/ui/dropdown-menu";
import CategoriesNav from "./categories-nav";
import { HelpSheet } from "@/src/features/help-sheet";
import useHandleLocale from "@/src/hooks/use-handle-locale";
import { useAddressesContext } from "@/src/providers/addresses-provider";
import { getRegion } from "@/src/helpers/handleRegionAndLocal";
// eslint-disable-next-line no-restricted-imports
import { useLocale as useClientLocale } from "next-intl";
import ChatHeaderButton from "@/src/features/noon/chat/components/chat-header-button";
import { getCountriesService } from "@/src/services/countries";

const profileDropdownLinks: {
  href: string;
  Icon: string;
  labelKey: string;
}[] = [
  { href: "/orders", Icon: "/images/orders_profile.svg", labelKey: "orders" },
  {
    href: "/returns",
    Icon: "/images/returns_profile.svg",
    labelKey: "returns",
  },
  {
    href: "/addresses",
    Icon: "/images/addresses_profile.svg",
    labelKey: "addresses",
  },
  {
    href: "/payments",
    Icon: "/images/payments_profile.svg",
    labelKey: "payments",
  },
  {
    href: "/noon-credits",
    Icon: "/images/wallet_profile.svg",
    labelKey: "noonCredits",
  },
  {
    href: "/warranty-claims",
    Icon: "/images/warranty-claims_profile.svg",
    labelKey: "warrantyClaims",
  },
  {
    href: "/help",
    Icon: "/images/need-help_profile.svg",
    labelKey: "needHelp",
  },
];

const Header = () => {
  const t = useTranslations("header");
  const locale = useLocale();
  const { handleToggleLang } = useHandleLocale();
  const { setAuthDialogIsOpen, isLogged, profile, logout } = useAuthContext();
  const [helpSheetOpen, setHelpSheetOpen] = useState(false);
  const { selectedAddress } = useAddressesContext();
  const router = useRouter();
  const countryCode = getRegion(useClientLocale());
  const {
    data: countriesData,
    isLoading: isLoadingCountries,
    isSuccess,
  } = useQuery({
    queryKey: ["countries"],
    queryFn: getCountriesService,
  });

  const splittedName = profile?.name?.split(" ");

  const { cart } = useCartContext();
  return (
    <header className="sticky md:fixed top-0 inset-x-0 z-20 bg-white border-b border-border-color md:border-b-0 md:shadow-e1">
      {/* main header */}
      <div className="flex items-center justify-center pt-2 md:pb-2 md:h-15 md:bg-main">
        <div className="flex items-center gap-x-1 sm:gap-x-2 container flex-wrap h-full md:text-white">
          {/* side categories list for small screens */}
          <SideCategoriesList />
          {/* logo */}
          <Logo attribute="full" />
          {/* location */}
          <AddressDialog
            triggerButton={
              <Button
                variant={"ghost"}
                className={
                  "font-semibold gap-0 py-2.5 hidden md:inline-flex justify-start items-center gap-0.5 max-w-[226px]"
                }
                title={t("locationButtonLabel")}
              >
                {selectedAddress?.address_type === "home" ? (
                  <HomeIcon className="size-5" />
                ) : selectedAddress?.address_type === "work" ? (
                  <BriefcaseBusinessIcon className="size-5" />
                ) : (
                  <MapPinIcon className="size-5" />
                )}
                <span className="text-base">
                  {selectedAddress?.address_type ?? t("other")}
                </span>
                <DotIcon />
                <span className="font-thin line-clamp-1">
                  {selectedAddress?.full_address ??
                    (!isLoadingCountries &&
                    isSuccess &&
                    countriesData?.data?.length
                      ? countryDisplayName(
                          countriesData?.data?.find(
                            (c) => c.site_code === countryCode,
                          ),
                          locale,
                        )
                      : countryCode)}
                </span>
                <ChevronDownIcon />
              </Button>
            }
          />
          {/* search field */}
          <SearchField />
          {/* toggle lang */}
          <HeaderButton
            Icon={LanguagesIcon}
            text={t("otherLang")}
            title={t("switchLangLabel")}
            onClick={handleToggleLang}
            className="inline-flex ms-auto md:ms-0"
          />
          {/* login button if no auth */}
          {!isLogged && (
            <HeaderButton
              Icon={UserCircleIcon}
              text={t("login")}
              title={t("loginButtonLabel")}
              className="hidden md:inline-flex"
              onClick={() => setAuthDialogIsOpen(true)}
            />
          )}
          {/* profile dropdown menu if auth */}
          {isLogged && (
            <DropdownMenu>
              <DropdownMenuTrigger
                render={
                  <HeaderButton
                    Icon={UserCircleIcon}
                    text={t("hi", {
                      name: profile?.name.split(" ")[0] ?? "customer",
                    })}
                    title={t("showProfileOptions")}
                    className="hidden md:inline-flex"
                  />
                }
              />
              <DropdownMenuContent className={"w-auto min-w-3xs"}>
                <Link href={"/profile"}>
                  <DropdownMenuItem className={"py-3 px-4"}>
                    <div className="size-9 rounded-full bg-brand-800! flex items-center justify-center text-sm text-white font-semibold shrink-0 whitespace-nowrap uppercase py-3 px-4">
                      {splittedName && splittedName.length > 0 ? (
                        `${splittedName?.[0]?.[0]} ${splittedName?.[1]?.[0] || ""}`
                      ) : (
                        <UserCircleIcon className="size-6" />
                      )}
                    </div>
                    <div>
                      <p className="font-bold">{profile?.name ?? "Customer"}</p>
                      <p className="text-gray text-sm flex items-center">
                        {t("yourProfile")}{" "}
                        {locale === "ar" ? <ChevronLeft /> : <ChevronRight />}
                      </p>
                    </div>
                  </DropdownMenuItem>
                </Link>
                <DropdownMenuSeparator />

                {/* profile menu */}
                {profileDropdownLinks.map(({ href, Icon, labelKey }) => {
                  const itemContent = (
                    <DropdownMenuItem className="flex items-center gap-3 py-2.5 px-4">
                      <Image
                        src={Icon}
                        alt="icon"
                        width={24}
                        height={24}
                        className="size-6"
                      />
                      <span className="font-semibold text-[15px]">
                        {" "}
                        {t(labelKey)}
                      </span>
                    </DropdownMenuItem>
                  );

                  if (labelKey === "needHelp") {
                    return (
                      <div
                        key={labelKey}
                        onClick={() => setHelpSheetOpen(true)}
                      >
                        {itemContent}
                      </div>
                    );
                  }

                  return (
                    <Link href={href} key={href}>
                      {itemContent}
                    </Link>
                  );
                })}
                <DropdownMenuSeparator />
                <DropdownMenuItem
                  variant="destructive"
                  onClick={() => {
                    logout();
                    router.refresh();
                  }}
                  className={"flex items-center gap-3 py-2.5 px-4"}
                >
                  <LogOutIcon />
                  <span className="font-semibold text-[15px]">
                    {" "}
                    {t("signOut")}
                  </span>
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          )}

          {/* need help sheet, opened from the profile dropdown's "Need help?" item */}
          <HelpSheet
            open={helpSheetOpen}
            onOpenChange={setHelpSheetOpen}
            greeting={
              profile?.name
                ? t("hi", { name: profile.name.split(" ")[0] })
                : undefined
            }
          />

          {/* links */}
          {/* orders link */}
          <HeaderButton
            Icon={Package2Icon}
            text={t("orders")}
            title={t("orderLinkLabel")}
            href="/orders"
            className="hidden md:inline-flex"
          />
          {/* wishlist link */}
          <HeaderButton
            Icon={HeartIcon}
            text={t("wishlist")}
            title={t("wishlistLinkLabel")}
            href="/wishlist"
          />
          {/* chats link (logged-in only, live unread badge) */}
          <ChatHeaderButton />
          {/* cart link */}
          <HeaderButton
            Icon={ShoppingCartIcon}
            // Icon={() => (
            //   <Image
            //     src="/images/Cart_Header_icon.svg"
            //     alt={t("cart")}
            //     width={24}
            //     height={24}
            //   />
            // )}
            text={t("cart")}
            title={t("cartLinkLabel")}
            href="/cart"
            className="hidden md:inline-flex"
            label={cart?.cart?.summary?.item_count}
          />
          {/* end links */}
          {/* small screen location button */}
          <AddressDialog
            triggerButton={
              <Button
                variant={"ghost"}
                className={
                  "font-semibold gap-0 ps-0 py-2.5 md:hidden justify-start w-full"
                }
                title={t("locationButtonLabel")}
              >
                <MapPinIcon className="me-1" />
                {t("deliverTo")} .
                <span className="font-thin line-clamp-1">
                  {" "}
                  {selectedAddress?.full_address ??
                    (!isLoadingCountries &&
                    isSuccess &&
                    countriesData?.data?.length
                      ? countryDisplayName(
                          countriesData?.data?.find(
                            (c) => c.site_code === countryCode,
                          ),
                          locale,
                        )
                      : countryCode)}
                </span>
                <ChevronDownIcon />
              </Button>
            }
          />
        </div>
      </div>
      {/* end main header */}
      {/* categories nav for large screen */}
      <CategoriesNav />
    </header>
  );
};

export default Header;

type buttonProps = {
  Icon: React.JSXElementConstructor<LucideProps>;
  // Icon: React.ForwardRefExoticComponent<
  //   Omit<LucideProps, "ref"> & React.RefAttributes<SVGSVGElement>
  // >;
  text: string;
  title: string;
  href?: string;
  onClick?: () => void;
  className?: string;
  label?: string | number;
};
const HeaderButton = ({
  Icon,
  text,
  title,
  href,
  className,
  label,
  onClick,
}: buttonProps) => {
  if (href) {
    return (
      <Link href={href} className={className}>
        <Button
          variant={"ghost"}
          className={"font-bold gap-1 py-2.5 px-1 md:px-1.5 lg:px-2.5"}
          title={title}
        >
          <span className="relative">
            <Icon className="me-1 size-6" />
            {!!label && (
              <span className="absolute -top-2.5 -end-2 text-xs font-bold text-center rounded-full min-w-4.5 h-4.5 px-1 bg-red text-white leading-4.5">
                {label}
              </span>
            )}
          </span>
          <span className="hidden xl:block">{text}</span>
        </Button>
      </Link>
    );
  } else {
    return (
      <Button
        variant={"ghost"}
        className={
          "font-bold gap-1 py-2.5 px-1 md:px-1.5 lg:px-2.5 " + className
        }
        title={title}
        onClick={onClick}
      >
        <span className="relative">
          <Icon className="me-1 size-6" />
          {!!label && (
            <span className="absolute -top-2.5 -end-2 text-xs font-bold text-center rounded-full min-w-4.5 h-4.5 px-1 bg-red text-white leading-4.5">
              {label}
            </span>
          )}
        </span>
        <span className="hidden xl:block">{text}</span>
      </Button>
    );
  }
};
