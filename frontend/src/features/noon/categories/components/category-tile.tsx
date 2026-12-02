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
      className="flex flex-col items-center gap-1.5"
    >
      <CategoryImage
        src={category.image_url}
        name={name}
        sizes="(min-width: 1024px) 16vw, (min-width: 640px) 25vw, 33vw"
        className="w-full bg-white"
      />
      <p className="text-[11px] md:text-sm font-medium text-center line-clamp-2">
        {name}
      </p>
    </Link>
  );
}
