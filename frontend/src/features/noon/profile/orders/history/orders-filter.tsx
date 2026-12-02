"use client";

import { Input } from "@/src/components/ui/base-inputs/input";
import { Select } from "@/src/components/ui/base-inputs/select";
import { Search } from "lucide-react";
import { useTranslations } from "next-intl";
import { useSearchParams } from "next/navigation";
import useApiFilter from "@/src/hooks/useApiFilter";
import { orderStatusFilterOptions } from "../helpers/constants";
import { getOrderStatusLabelKey } from "../helpers/to-order-status";

export default function OrdersFilter() {
  const t = useTranslations("profile");
  const searchParams = useSearchParams();
  const { applyFilter } = useApiFilter();

  const currentStatus = searchParams.get("status") ?? undefined;

  const status = orderStatusFilterOptions.map((value) => ({
    label: t(getOrderStatusLabelKey(value)),
    value,
  }));

  return (
    <div className="flex w-full flex-col gap-2 sm:flex-row sm:items-center md:w-auto">
      <Input
        startIcon={<Search className="size-4.5 text-gray" />}
        placeholder={t("findItems")}
        className="w-full sm:w-[240px]! rounded-[10px] h-10 bg-white! border-gray-borders"
      />

      <Select
        value={currentStatus ?? null}
        placeholder={t("orderStatusFilterPlaceholder")}
        onValueChange={(value) =>
          applyFilter({
            filterBy: "status",
            query: value ?? "",
          })
        }
        triggerClass="w-full sm:w-[180px]! rounded-[10px] h-10! bg-white! border-gray-borders justify-between"
        items={status}
      />
    </div>
  );
}
