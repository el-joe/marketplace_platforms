import { getTranslations } from "next-intl/server";
import React from "react";
import EmptyStateCard from "@/src/components/shared/empty-state-card";
import { getCategoriesTreeService } from "./api/get";
import SideList from "./side-list";
import MainContent from "./main-content";

export default async function NawyOptions() {
  const t = await getTranslations("nawy-options");
  const categories = await getCategoriesTreeService();
  if (categories.length === 0) {
    return (
      <div className="container py-6">
        <EmptyStateCard art="no-results" title={t("noCategories")} />
      </div>
    );
  }
  return (
    <div className="container py-4 lg:py-6">
      <div className="flex gap-2 rounded-2xl bg-white shadow-e1 min-h-[60vh] pe-2 lg:pe-4">
        <SideList categories={categories} />
        <MainContent categories={categories} />
      </div>
    </div>
  );
}
