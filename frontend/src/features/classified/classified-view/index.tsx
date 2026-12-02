"use client";

import React from "react";
import ClassifiedGallery from "./classified-gallery";
import ClassifiedHeaderDetails from "./classified-header-details";
import ClassifiedSpecsTable from "./classified-specs-table";
import ClassifiedDescription from "./classified-description";
import ClassifiedFeatures from "./classified-features";
import ClassifiedInquiry from "./classified-inquiry";
import ClassifiedSidebar from "./classified-sidebar";
import ClassifiedRecommended from "./classified-recommended";
import ClassifiedLocationMap from "./classified-location-map";
import { ClassifiedDetail } from "./types";
import { useContactActions } from "./helpers/use-contact-actions";

const PANEL =
  "rounded-xl border border-border-color bg-white p-4 sm:p-6 empty:hidden *:first:mt-0 *:first:border-t-0 *:first:pt-0";

interface ClassifiedViewProps {
  initialData: ClassifiedDetail;
}

export default function ClassifiedView({ initialData }: ClassifiedViewProps) {
  const listing = initialData;
  const { openChat } = useContactActions();

  return (
    <main className="min-h-screen bg-gray-5 pb-16">
      <div className="max-w-[1240px] mx-auto px-3 sm:px-4 lg:px-6 py-4 sm:py-6">
        {/* Main 2-column grid: content panels + sticky seller/contact column */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-start">
          <div className="lg:col-span-8 flex flex-col gap-4">
            {/* 1-2. Media gallery + title, price and key facts */}
            <section className={PANEL}>
              <ClassifiedGallery
                images={listing.images}
                promotedBadge={listing.promotedBadge}
              />
              <ClassifiedHeaderDetails listing={listing} />
            </section>

            {/* 3-4. Specifications + description */}
            <section className={PANEL}>
              <ClassifiedSpecsTable
                column1={listing.specs.column1}
                column2={listing.specs.column2}
              />
              <ClassifiedDescription description={listing.description} />
            </section>

            {/* 5. Location map + 7. features checklist */}
            <section className={PANEL}>
              {listing.latitude && listing.longitude && (
                <ClassifiedLocationMap
                  latitude={listing.latitude}
                  longitude={listing.longitude}
                />
              )}
              <ClassifiedFeatures features={listing.features} />
            </section>

            {/* 8. Ask the lister */}
            <section className={PANEL}>
              <ClassifiedInquiry sellerName={listing.seller.name} slug={listing.slug} />
            </section>
          </div>

          {/* Sticky seller / contact column (4 cols on lg) */}
          <div className="lg:col-span-4 lg:sticky lg:top-28">
            <ClassifiedSidebar
              seller={listing.seller}
              onOpenChat={openChat}
            />
          </div>
        </div>

        {/* Bottom full-width section: recommended listings */}
        <ClassifiedRecommended items={listing.recommended} />
      </div>
    </main>
  );
}
