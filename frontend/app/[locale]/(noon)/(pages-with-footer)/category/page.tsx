import Categories from "@/src/features/noon/categories";

type Props = {
  searchParams: Promise<{ scope?: string; sort?: string }>;
};

// Static segment: takes precedence over the [...categorySlug] catch-all, which
// treated "category" as a product-category slug and showed "no products".
export default async function page({ searchParams }: Props) {
  const { scope, sort } = await searchParams;
  return <Categories scope={scope} sort={sort} />;
}
