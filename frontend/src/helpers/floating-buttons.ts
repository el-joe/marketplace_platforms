/**
 * Pages whose mobile layout has a sticky bottom CTA (Add to cart, Checkout,
 * Place order). The floating "Nawy Options" / live-stream pills would cover it,
 * so they are hidden there below md. `pathname` is locale-less (i18n usePathname).
 */
const STICKY_CTA_PATHS = [/^\/products\//, /^\/cart(\/|$)/, /^\/checkout(\/|$)/];

export const floatingButtonsMobileClass = (pathname: string): string =>
  STICKY_CTA_PATHS.some((re) => re.test(pathname)) ? "max-md:hidden" : "";
