import { Fragment } from "react";
import { DynamicLayout } from "@/src/components/shared/page-builder";
import { toRenderableSections } from "@/src/components/shared/page-builder/helpers/to-renderable-sections";
import { getHomeService } from "./api/get";
import Image from "next/image";
import { getTranslations } from "next-intl/server";
import ClassifiedSections from "./classified-sections";
import FeaturedMarketers from "./featured-marketers";
import HomePlacementBanners from "./components/home-placement-banners";
import { placementSlots } from "./helpers/placement-slots";

export default async function Home() {
  const homeData = await getHomeService();
  const t = await getTranslations("home");
  const sections = toRenderableSections(homeData.data.page_builder);
  const placements = homeData.data.placement_banners ?? {};
  const slots = placementSlots(sections);
  // Placement banners rendered right after section `index` (-1 = before all sections).
  const bannersAfter = (index: number) => (
    <>
      {slots.hero === index && (
        <HomePlacementBanners banners={[placements.hero]} />
      )}
      {slots.secondary === index && (
        <HomePlacementBanners
          banners={[placements.secondary_left, placements.secondary_right]}
        />
      )}
      {slots.midpage === index && (
        <HomePlacementBanners banners={[placements.midpage]} />
      )}
    </>
  );
  return (
    <div className="bg-white">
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
      {sections.map((e, index) => (
        <Fragment key={e.id}>
          <DynamicLayout section={e} />
          {bannersAfter(index)}
        </Fragment>
      ))}
      <ClassifiedSections />
      <FeaturedMarketers />
    </div>
  );
}
