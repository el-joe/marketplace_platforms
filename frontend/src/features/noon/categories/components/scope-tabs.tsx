import { Link } from "@/i18n/navigation";
import { cn } from "@/src/lib/utils";
import {
  CATEGORY_SCOPES,
  type CategoryScope,
  type CategorySort,
} from "../helpers/constants";

type Props = {
  scope: CategoryScope;
  sort: CategorySort;
  labels: Record<CategoryScope, string>;
  ariaLabel: string;
};

/** Segmented section tabs (All · Nawy Options · General · Global); scrolls sideways on phones. */
export default function ScopeTabs({ scope, sort, labels, ariaLabel }: Props) {
  return (
    <nav
      aria-label={ariaLabel}
      className="-mx-4 px-4 overflow-x-auto scrollbar-hide"
    >
      <div className="flex gap-2 w-max">
        {CATEGORY_SCOPES.map((item) => {
          const params = new URLSearchParams();
          if (item !== "all") params.set("scope", item);
          if (sort !== "default") params.set("sort", sort);
          const qs = params.toString();
          return (
            <Link
              key={item}
              href={`/category${qs ? `?${qs}` : ""}`}
              aria-current={item === scope ? "page" : undefined}
              className={cn(
                "whitespace-nowrap rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors",
                item === scope
                  ? "border-brand-600 bg-brand-600 text-white"
                  : "border-border bg-white text-light hover:border-brand-300 hover:bg-brand-50",
              )}
            >
              {labels[item]}
            </Link>
          );
        })}
      </div>
    </nav>
  );
}
