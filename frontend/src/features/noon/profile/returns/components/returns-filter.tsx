"use client";

import { Input } from "@/src/components/ui/base-inputs/input";
import { Select } from "@/src/components/ui/base-inputs/select";
import { Search } from "lucide-react";
import { useTranslations } from "next-intl";

export default function ReturnsFilter() {
  const t = useTranslations("profile");

  return (
    <div className="flex w-full flex-col gap-2 sm:flex-row sm:items-center md:w-auto">
      <Input
        startIcon={<Search className="size-4.5 text-gray" />}
        placeholder={t("findItems")}
        className="w-full sm:w-[240px] rounded-[10px] h-10 bg-white! border-gray-borders"
      />

      <Select
        defaultValue="3-months"
        triggerClass="w-full sm:w-[180px]! rounded-[10px] h-10! bg-white! border-gray-borders justify-between"
        items={[{ label: t("last3Months"), value: "3-months" }]}
      />
    </div>
  );
}
