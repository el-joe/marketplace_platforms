import CategoryImage from "@/src/components/shared/category-image";
import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import getLocale from "@/src/helpers/getLocale";
import { IClassifiedBrowseCategory } from "./helpers/types";

type Props = {
  category: IClassifiedBrowseCategory;
};

/** Banner of a category landing page: configured image, description and sub-categories. */
export default async function CategoryHeader({ category }: Props) {
  const t = await getTranslations("classified");
  const locale = await getLocale();
  const description = category.description?.[locale];

  if (!category.image_url && !description && !category.children.length) {
    return null;
  }

  return (
    <section className="mb-4 flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 sm:gap-4 sm:p-4">
      {category.image_url && (
        <CategoryImage
          src={category.image_url}
          name={category.name[locale]}
          sizes="(min-width: 640px) 112px, 80px"
          className="size-20 bg-white sm:size-28"
        />
      )}
      <div className="min-w-0 flex-1">
        {description && (
          <p className="text-sm leading-relaxed text-gray-600">{description}</p>
        )}
        {category.children.length > 0 && (
          <nav
            aria-label={t("subCategories")}
            className="mt-2 flex flex-wrap gap-2"
          >
            {category.children.map((child) => (
              <Link
                key={child.id}
                href={`/classified/${child.slug}`}
                className="rounded-md border border-brand-200/80 bg-white px-3 py-1.5 text-xs font-medium text-brand-600 transition-colors hover:border-brand-400 hover:bg-brand-50/30"
              >
                {child.name[locale]}
              </Link>
            ))}
          </nav>
        )}
      </div>
    </section>
  );
}
