import Deals from "@/src/features/noon/deals";

// Static segment: takes precedence over the [...categorySlug] catch-all, which
// treated "deals" as a category slug and showed "no products".
export default function page() {
  return <Deals />;
}
