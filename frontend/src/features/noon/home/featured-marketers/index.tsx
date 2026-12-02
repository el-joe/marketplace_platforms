import Image from "next/image";
import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import { getImageURL } from "@/src/helpers/get-image-url";
import { fetchInstance } from "@/src/lib/utils";

type FeaturedMarketer = {
  name: string | null;
  slug: string | null;
  avatar_url: string | null;
};

/**
 * M2-02: "Featured marketers" strip of the home page — marketers who reached a challenge tier with a homepage
 * reward (or were picked by the admin). Renders nothing when there is nobody to feature.
 */
export default async function FeaturedMarketers() {
  const res = await fetchInstance<{ data: FeaturedMarketer[] }>(
    "/featured-marketers",
  ).catch(() => null);
  const marketers = (res?.data ?? []).filter((m) => m.slug && m.name);
  if (!marketers.length) return null;

  const t = await getTranslations("home");

  return (
    <section className="container py-6" aria-label={t("featuredMarketers")}>
      <h2 className="mb-4 text-lg font-bold">{t("featuredMarketers")}</h2>
      <div className="flex gap-4 overflow-x-auto pb-2">
        {marketers.map((m) => (
          <Link
            key={m.slug}
            href={`/marketer/${m.slug}`}
            className="group block w-28 shrink-0 text-center md:w-36"
          >
            <div className="relative mx-auto mb-2 aspect-square w-full overflow-hidden rounded-full border border-border">
              <Image
                src={
                  m.avatar_url
                    ? getImageURL(m.avatar_url)
                    : "/images/female-avatar.webp"
                }
                alt={m.name ?? ""}
                fill
                sizes="144px"
                className="object-cover transition duration-500 group-hover:scale-110"
              />
            </div>
            <p className="truncate text-sm">{m.name}</p>
          </Link>
        ))}
      </div>
    </section>
  );
}
