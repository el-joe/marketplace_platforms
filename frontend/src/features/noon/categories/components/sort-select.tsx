"use client";
import { useQueryState } from "nuqs";
import { CATEGORY_SORTS, type CategorySort } from "../helpers/constants";

type Props = {
  label: string;
  labels: Record<CategorySort, string>;
};

/** A–Z / Newest / Oldest; kept in the URL (`?sort=`) and re-rendered on the server. */
export default function SortSelect({ label, labels }: Props) {
  const [sort, setSort] = useQueryState("sort", {
    shallow: false,
    history: "replace",
  });
  return (
    <label className="flex items-center gap-2 text-sm shrink-0">
      <span className="text-gray">{label}</span>
      <select
        value={sort ?? "default"}
        onChange={(event) =>
          setSort(event.target.value === "default" ? null : event.target.value)
        }
        className="h-10 rounded-lg border border-border bg-white px-3 text-sm font-medium"
      >
        {CATEGORY_SORTS.map((item) => (
          <option key={item} value={item}>
            {labels[item]}
          </option>
        ))}
      </select>
    </label>
  );
}
