import { getTranslations } from "next-intl/server";
import { Sparkles } from "lucide-react";
import ProductCard from "@/src/components/shared/product-card";
import { IProduct } from "@/types";

/**
 * "{name}'s picks" rail — the marketer's own products that the profile
 * response already carries (`own_listings`). Display only; nothing is fetched.
 */
export default async function CuratedPicks({
  name,
  items,
}: {
  name: string;
  items: IProduct[];
}) {
  if (!items.length) return null;
  const t = await getTranslations("marketerProfile");

  return (
    <section
      aria-labelledby="curated-picks-title"
      className="mb-4 rounded-xl bg-linear-to-br from-[#f5edff] via-white to-brand-50 p-3 sm:p-4"
    >
      <h2
        id="curated-picks-title"
        className="mb-3 flex items-center gap-2 text-base font-bold sm:text-lg"
      >
        <Sparkles aria-hidden className="size-4 text-badge-1" />
        {t("curatedPicks", { name })}
      </h2>
      <div className="-mx-1 flex snap-x gap-3 overflow-x-auto px-1 pb-1 scrollbar-hide">
        {items.slice(0, 12).map((p) => (
          <div key={p.listing_id} className="w-40 shrink-0 snap-start sm:w-48">
            <ProductCard productData={p} className="h-auto w-full" />
          </div>
        ))}
      </div>
    </section>
  );
}
