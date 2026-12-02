import { apiPublicBaseUrlGlobal } from "@/src/lib/utils";
import type { IPagePreview, PagePreviewResult, PreviewQuery } from "../helpers/types";

/**
 * The signature covers the path and the signed query in this exact order
 * (`expires`, `hidden`); `device` and `lang` are free and go last.
 */
const QUERY_ORDER = ["expires", "hidden", "signature", "device", "lang"] as const;

/**
 * Fetches a signed page preview (30 min links made by the admin builder). Never
 * cached, and sent without the visitor's session: the link itself is the key.
 */
export async function getPagePreview(
  pageId: string,
  query: PreviewQuery,
): Promise<PagePreviewResult> {
  if (!query.expires || !query.signature) return { status: "invalid" };

  const params = new URLSearchParams();
  for (const key of QUERY_ORDER) {
    const value = query[key];
    if (typeof value === "string" && value !== "") params.append(key, value);
  }
  const base = (process.env.NEXT_PUBLIC_API_PUBLIC_URL || apiPublicBaseUrlGlobal).replace(
    /\/$/,
    "",
  );

  try {
    const res = await fetch(
      `${base}/page-preview/${encodeURIComponent(pageId)}?${params.toString()}`,
      { cache: "no-store", headers: { Accept: "application/json" } },
    );
    if (res.status === 403 || res.status === 404) return { status: "invalid" };
    if (!res.ok) return { status: "error" };
    const body = (await res.json()) as { data?: IPagePreview };
    return body?.data?.preview ? { status: "ok", data: body.data } : { status: "error" };
  } catch {
    return { status: "error" };
  }
}
