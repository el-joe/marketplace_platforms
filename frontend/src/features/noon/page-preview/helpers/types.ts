import type { IHome } from "@/src/features/noon/home/types";

/** Query string of a signed preview link; forwarded unchanged to the API. */
export type PreviewQuery = Partial<
  Record<"expires" | "signature" | "hidden" | "device" | "lang", string>
>;

/** `data` of `GET /api/public/v1/page-preview/{page}`: the `/home` shape plus `preview`. */
export interface IPagePreview extends IHome {
  preview: {
    page_id: string;
    page_name: string | null;
    page_type: string;
    status: string | null;
    device: string;
    hidden: boolean;
    expires_at: string | null;
  };
}

export type PagePreviewResult =
  | { status: "ok"; data: IPagePreview }
  /** 403 / 404: the link expired, was tampered with or the page is gone. */
  | { status: "invalid" }
  | { status: "error" };
