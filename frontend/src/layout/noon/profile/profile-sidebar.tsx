"use client";

import { useId, useState } from "react";
import Image from "next/image";
import { useTranslations } from "next-intl";
import { ChevronDown, LogOut } from "lucide-react";
import { Link, usePathname, useRouter } from "@/i18n/navigation";
import { cn } from "@/src/lib/utils";
import UserSummary from "./user-summary";
import {
  accountNavItems,
  myAccountNavItems,
  NavItem,
  othersNavItems,
} from "./nav-links";
import { accountNavIcons } from "./nav-icons";
import { useAuthContext } from "@/src/providers/auth-provider";

const allNavItems = [...accountNavItems, ...myAccountNavItems, ...othersNavItems];

const isItemActive = (pathname: string, href: string) =>
  pathname === href || pathname.startsWith(`${href}/`);

/**
 * Account shell navigation. Desktop (lg+): a sticky-free side card. Mobile:
 * a compact bar (user + "Account menu: <current section>") that expands the
 * very same list — same items, same order, same destinations, same sign-out.
 */
const ProfileSidebar = () => {
  const t = useTranslations("profile");
  const tAccount = useTranslations("accountShell");
  const { logout } = useAuthContext();
  const router = useRouter();
  const pathname = usePathname();
  const menuId = useId();

  // The mobile menu starts open on /profile (the bottom-nav "My Account"
  // landing) and closed elsewhere; a toggle only applies to the page it was
  // made on, so navigating to another account page collapses it again.
  const [toggled, setToggled] = useState<{ path: string; open: boolean } | null>(
    null,
  );
  const mobileOpen =
    toggled?.path === pathname ? toggled.open : pathname === "/profile";

  const current = allNavItems.find((item) => isItemActive(pathname, item.href));

  const navList = (
    <nav aria-label={tAccount("menuLabel")} className="flex flex-col">
      <NavGroup items={accountNavItems} />

      <GroupLabel>{t("myAccount")}</GroupLabel>
      <NavGroup items={myAccountNavItems} />

      <GroupLabel>{t("others")}</GroupLabel>
      <NavGroup items={othersNavItems} />

      <div className="mt-2 border-t border-gray-borders pt-2">
        <button
          type="button"
          className="flex w-full cursor-pointer items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm text-light transition-colors hover:bg-gray-2 hover:text-primary"
          onClick={() => {
            logout();
            router.push("/");
          }}
        >
          <LogOut className="size-5 shrink-0 rtl:-scale-x-100" aria-hidden="true" />
          <span>{t("signOut")}</span>
        </button>
      </div>
    </nav>
  );

  return (
    <aside className="min-w-0">
      {/* Desktop side nav */}
      <div className="hidden rounded-[14px] border border-gray-borders bg-white p-3 pt-4 lg:block">
        <UserSummary />
        <div className="border-t border-gray-borders pt-2">{navList}</div>
      </div>

      {/* Mobile / tablet: compact bar + disclosure with the same menu */}
      <div className="rounded-[14px] border border-gray-borders bg-white p-3 lg:hidden">
        <UserSummary compact />
        <button
          type="button"
          aria-expanded={mobileOpen}
          aria-controls={menuId}
          onClick={() => setToggled({ path: pathname, open: !mobileOpen })}
          className="mt-3 flex w-full cursor-pointer items-center gap-3 rounded-[10px] border border-gray-borders bg-gray-5 px-3 py-2.5 text-start"
        >
          <CurrentIcon item={current} />
          <span className="min-w-0 flex-1">
            <span className="block text-[11px] font-semibold uppercase leading-4 text-gray">
              {tAccount("menuLabel")}
            </span>
            <span className="block truncate text-sm font-semibold text-primary">
              {current ? t(current.labelKey) : t("myAccount")}
            </span>
          </span>
          <ChevronDown
            className={cn(
              "size-5 shrink-0 text-gray transition-transform",
              mobileOpen && "rotate-180",
            )}
            aria-hidden="true"
          />
        </button>
        <div id={menuId} hidden={!mobileOpen} className="mt-2">
          {navList}
        </div>
      </div>
    </aside>
  );
};

export default ProfileSidebar;

const GroupLabel = ({ children }: { children: React.ReactNode }) => (
  <p className="mt-2 border-t border-gray-borders px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wide text-gray rtl:tracking-normal">
    {children}
  </p>
);

const NavGroup = ({ items }: { items: NavItem[] }) => (
  <ul className="flex flex-col gap-0.5">
    {items.map((item) => (
      <li key={item.href}>
        <NavLink item={item} />
      </li>
    ))}
  </ul>
);

const CurrentIcon = ({ item }: { item?: NavItem }) => {
  const Icon = item ? accountNavIcons[item.labelKey] : undefined;
  if (Icon) {
    return <Icon className="size-5 shrink-0 text-brand-700" aria-hidden="true" />;
  }
  return item ? (
    <Image src={item.icon} alt="" width={20} height={20} />
  ) : (
    <span className="size-5 shrink-0" aria-hidden="true" />
  );
};

const NavLink = ({ item }: { item: NavItem }) => {
  const t = useTranslations("profile");
  const pathname = usePathname();
  const isActive = isItemActive(pathname, item.href);
  const Icon = accountNavIcons[item.labelKey];
  return (
    <Link
      href={item.href}
      aria-current={isActive ? "page" : undefined}
      className={cn(
        "relative flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm transition-colors",
        isActive
          ? "bg-brand-50 font-semibold text-brand-700 before:absolute before:inset-y-2 before:start-0 before:w-[3px] before:rounded-full before:bg-brand-600"
          : "text-light hover:bg-gray-2 hover:text-primary",
      )}
    >
      {Icon ? (
        <Icon
          className={cn("size-5 shrink-0", isActive ? "text-brand-700" : "text-gray")}
          aria-hidden="true"
        />
      ) : (
        <Image src={item.icon} alt="" width={20} height={20} />
      )}
      <span className="truncate">{t(item.labelKey)}</span>
    </Link>
  );
};
