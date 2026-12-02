import { Fragment } from "react";
import { SectionRenderer } from "@/src/components/shared/page-builder/section-renderer";
import { isTemplateSection } from "@/src/components/shared/page-builder/templates/registry";
import { getHomeService } from "./api/get";
import Image from "next/image";
import { getTranslations } from "next-intl/server";
import ClassifiedSections from "./classified-sections";
import FeaturedMarketers from "./featured-marketers";
import HomePlacementBanners from "./components/home-placement-banners";
import {
  coveredPlacements,
  placementSlots,
  type PlacementCode,
} from "./helpers/placement-slots";
import { cn } from "@/src/lib/utils";

export default async function Home() {
  const homeData = await getHomeService();
  const t = await getTranslations("home");
  // Only real sections are rendered; loose blocks became sections in the v2 conversion.
  const sections = homeData.data.page_builder?.sections ?? [];
  const placements = homeData.data.placement_banners ?? {};
  const templateKeys = new Set(sections.map((section) => section.template));
  const hasTemplates = sections.some((section) => isTemplateSection(section.template));
  // Per placement: the legacy heuristic keeps rendering every placement that no
  // v2 `placement_banner` section covers, so paid placements stay reachable.
  const covered = coveredPlacements(sections);
  const slots = placementSlots(sections);
  const legacyBanners = (codes: PlacementCode[]) =>
    codes.filter((code) => !covered.has(code)).map((code) => placements[code]);
  // Placement banners rendered right after section `index` (-1 = before all sections).
  const bannersAfter = (index: number) => (
    <>
      {slots.hero === index && (
        <HomePlacementBanners banners={legacyBanners(["hero"])} />
      )}
      {slots.secondary === index && (
        <HomePlacementBanners
          banners={legacyBanners(["secondary_left", "secondary_right"])}
        />
      )}
      {slots.midpage === index && (
        <HomePlacementBanners banners={legacyBanners(["midpage"])} />
      )}
    </>
  );
  return (
    // v2 templates are white panels and colour bands on the neutral page colour.
    <div className={cn(hasTemplates ? "bg-gray-2 pb-6 lg:pb-8" : "bg-white")}>
      {sections.length === 0 && (
        <Image
          src="/images/page_construction.png"
          alt={t("pageUnderConstruction")}
          width={500}
          height={500}
          className="mx-auto my-20 h-[70vh] object-contain"
        />
      )}
      {bannersAfter(-1)}
      {sections.map((section, index) => (
        <Fragment key={section.id}>
          <SectionRenderer section={section} isFirst={index === 0} />
          {bannersAfter(index)}
        </Fragment>
      ))}
      {/* The hard-coded home widgets only fill in for pages without a v2 section of that kind. */}
      {!templateKeys.has("classifieds_showcase") && <ClassifiedSections />}
      {!templateKeys.has("featured_marketers") && <FeaturedMarketers />}
    </div>
  );
}
