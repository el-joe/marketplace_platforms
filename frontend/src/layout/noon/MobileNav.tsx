"use client";
import { Link, usePathname } from "@/i18n/navigation";
import { cn } from "@/src/lib/utils";
import React from "react";
import { Button } from "@/src/components/ui/button";
import {
  HomeIcon,
  LayoutGridIcon,
  LucideProps,
  ShoppingCartIcon,
  UserCircleIcon,
} from "lucide-react";
import Image from "next/image";
import { useAuthContext } from "@/src/providers/auth-provider";
import { useTranslations } from "next-intl";
import { useCartContext } from "@/src/providers/cart-provider";

const MobileNav = () => {
  const t = useTranslations("mobileNav");
  const { setAuthDialogIsOpen, isLogged } = useAuthContext();
  const { cart } = useCartContext();
  return (
    <nav className="fixed bottom-0 inset-x-0 px-4 md:hidden z-10 flex items-center justify-between border-t border-border-color shadow-[0_-4px_16px_rgba(16,24,40,0.06)] bg-white h-15 flex-wrap overflow-auto">
      <NavButton Icon={HomeIcon} text={t("home")} href="/" />
      <NavButton
        Icon={LayoutGridIcon}
        text={t("categories")}
        href="/category"
      />
      <Link href={"/"} className="flex-1s">
        <Image
          src={
            "https://f.nooncdn.com/mpcms/EN0001/assets/ce4145f1-814e-437b-aea6-ac2985e47d4a.png"
          }
          alt="eid sale"
          width={30}
          height={30}
          className="object-contain"
        />
      </Link>
      {isLogged ? (
        <NavButton
          Icon={UserCircleIcon}
          text={t("myAccount")}
          href="/profile"
        />
      ) : (
        <NavButton
          Icon={UserCircleIcon}
          text={t("myAccount")}
          onClick={() => setAuthDialogIsOpen(true)}
        />
      )}
      <NavButton
        Icon={ShoppingCartIcon}
        text={t("cart")}
        href="/cart"
        label={cart?.cart.summary.item_count}
      />
    </nav>
  );
};

export default MobileNav;

type navButtonProps = {
  Icon: React.ForwardRefExoticComponent<
    Omit<LucideProps, "ref"> & React.RefAttributes<SVGSVGElement>
  >;
  text: string;
  href?: string;
  onClick?: () => void;
  label?: string | number;
};

const NavButton = ({ Icon, text, href, onClick, label }: navButtonProps) => {
  const pathname = usePathname();
  const isActive =
    !!href && (href === "/" ? pathname === "/" : pathname.startsWith(href));
  const inner = (
    <>
      <span className="relative">
        <Icon className={cn("size-5", isActive && "stroke-[2.4]")} />
        {!!label && (
          <span className="absolute -top-2.5 -end-2.5 min-w-4.5 h-4.5 px-1 rounded-full bg-red text-center text-[11px] font-bold leading-4.5 text-white">
            {label}
          </span>
        )}
      </span>
      <p className="text-[11px] leading-none font-semibold">{text}</p>
    </>
  );
  const buttonClass = cn(
    "flex-col gap-1 items-center px-1 w-auto min-w-14 h-12",
    isActive ? "text-main" : "text-light",
  );
  if (!!href) {
    return (
      <Link
        href={href}
        aria-current={isActive ? "page" : undefined}
        className="flex-1a flex justify-center"
      >
        <Button variant={"ghost"} className={buttonClass}>
          {inner}
        </Button>
      </Link>
    );
  } else {
    return (
      <Button variant={"ghost"} className={buttonClass} onClick={onClick}>
        {inner}
      </Button>
    );
  }
};
