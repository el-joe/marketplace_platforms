import { Link } from "@/i18n/navigation";
import CategoryImage from "@/src/components/shared/category-image";
import type { ICategoryNavTree } from "@/src/layout/noon/header/types";
import { categoryHref } from "../helpers/category-href";

type Props = {
  category: ICategoryNavTree;
  parent?: ICategoryNavTree;
  locale: "en" | "ar";
};

export default function CategoryTile({ category, parent, locale }: Props) {
  const name = category.name?.[locale] || category.name?.en || "";
  return (
    <Link
      href={categoryHref(category, parent)}
      className="group flex flex-col items-center gap-1.5 rounded-2xl p-1.5 transition-colors hover:bg-white"
    >
      <CategoryImage
        src={category.image_url}
        name={name}
        sizes="(min-width: 1024px) 16vw, (min-width: 640px) 25vw, 33vw"
        className="w-full rounded-xl bg-white shadow-e1 transition-shadow group-hover:shadow-e2"
      />
      <p className="text-[11px] md:text-sm font-semibold text-light text-center line-clamp-2 group-hover:text-brand-700">
        {name}
      </p>
    </Link>
  );
}
