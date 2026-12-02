/**
 * Shared presentation classes for the storefront page-builder sections
 * (Phase 2 redesign, Figma page "12 Storefront — Page-builder sections").
 * Classes only: no data, behaviour or breakpoints live here.
 */

/**
 * Slider arrow skin. The arrows themselves come from Swiper's Navigation module
 * (same `navigation` prop as before); global CSS still hides them below 768px and
 * Swiper mirrors them in RTL. Globals are unlayered, so overrides need `!`.
 */
export const sliderNavClass = [
  "[--swiper-navigation-color:var(--color-text-primary)]",
  "[&_:is(.swiper-button-next,.swiper-button-prev)]:bg-white!",
  "[&_:is(.swiper-button-next,.swiper-button-prev)]:border-transparent!",
  "[&_:is(.swiper-button-next,.swiper-button-prev)]:shadow-e2!",
  "[&_:is(.swiper-button-next,.swiper-button-prev):not(.swiper-button-disabled)]:opacity-95!",
  "[&_:is(.swiper-button-next,.swiper-button-prev):hover]:opacity-100!",
  "[&_:is(.swiper-button-next,.swiper-button-prev):hover]:text-brand-700",
].join(" ");

/** Section heading (matches SectionTitle) for blocks that render their own <h3>. */
export const sectionHeadingClass =
  "text-lg font-bold leading-tight text-primary md:text-xl xl:text-[22px]";

/** Small category chip shown on product imagery. */
export const imageChipClass =
  "line-clamp-1 w-fit rounded-full bg-brand-800 px-2 py-0.5 text-[10px] font-semibold text-white lg:text-xs";
