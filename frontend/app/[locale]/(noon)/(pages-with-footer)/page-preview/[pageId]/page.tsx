import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import PagePreview from "@/src/features/noon/page-preview";
import type { PreviewQuery } from "@/src/features/noon/page-preview/helpers/types";

type Props = {
  params: Promise<{ pageId: string; locale: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
};

// Signed, short-lived links: never cached, never indexed.
export const dynamic = "force-dynamic";

export async function generateMetadata(): Promise<Metadata> {
  const t = await getTranslations("pageBuilder.preview");
  return {
    title: t("title"),
    robots: { index: false, follow: false, nocache: true },
  };
}

const first = (value: string | string[] | undefined) =>
  Array.isArray(value) ? value[0] : value;

export default async function PagePreviewPage({ params, searchParams }: Props) {
  const [{ pageId }, sp] = await Promise.all([params, searchParams]);
  const query: PreviewQuery = {
    expires: first(sp.expires),
    signature: first(sp.signature),
    hidden: first(sp.hidden),
    device: first(sp.device),
    lang: first(sp.lang),
  };

  return <PagePreview pageId={pageId} query={query} />;
}
