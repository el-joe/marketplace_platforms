"use client";

import React from "react";
import SellerBanner from "./seller-banner";
import SellerInfoSidebar from "./seller-info-sidebar";
import SellerRatingsSummary from "./seller-ratings-summary";
import SellerReviewsList from "./seller-reviews-list";
import { ISellerProfile } from "./types";

interface SellerViewProps {
  sellerId?: string;
  initialData: ISellerProfile;
}

export default function SellerView({ initialData }: SellerViewProps) {
  const seller = initialData;

  return (
    <div className="bg-gray-5 min-h-screen">
      {/* Top Banner with Store Logo and Share Button */}
      <SellerBanner storeName={seller.store_name} />

      {/* Main Content Layout */}
      <div className="container">
        <div className="flex flex-col lg:flex-row gap-0 lg:gap-8 items-start">
          {/* Left Column: Seller Information Sidebar */}
          <SellerInfoSidebar seller={seller} />

          {/* Desktop Vertical Divider */}
          <div className="hidden lg:block w-px self-stretch my-6" />

          {/* Right Column: Ratings Breakdown and Reviews List */}
          <main className="flex-1 w-full lg:mt-6 mb-12 rounded-2xl bg-white px-4 lg:px-6 pt-2 shadow-e1">
            <SellerRatingsSummary
              ratingAvg={seller.seller_rating}
              totalRatingsCount={seller.total_ratings_count}
              breakdown={seller.rating_breakdown}
            />

            <SellerReviewsList
              totalRatingsCount={seller.total_ratings_count}
              totalReviewsCount={seller.total_reviews_count}
              reviews={seller.reviews}
            />
          </main>
        </div>
      </div>
    </div>
  );
}
