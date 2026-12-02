import { Product } from "@/types/globals";
import { fetchInstance } from "../lib/utils";
import { getOrCreateSessionId } from "../lib/session-id";

/**
 * Nawy AI storefront endpoints (search by photo, assistant, virtual try-on).
 * Every call sends `X-Device-Id` (stable guest identity for daily limits /
 * conversation ownership) and `X-Locale` (language of AI replies + errors).
 * Errors surface as `ApiRequestError` whose message is already localized.
 */

type AiLocale = "ar" | "en";

interface IAiResponse<T> {
  success: boolean;
  message: string;
  data: T;
}

export interface IAiFeatureFlag {
  enabled: boolean;
  requires_login: boolean;
  available: boolean;
}

export interface IAiFeatures {
  image_search: IAiFeatureFlag;
  assistant: IAiFeatureFlag;
  tryon: IAiFeatureFlag;
}

export interface IImageSearchResult {
  query_id: string;
  items: Product[];
  query_text_en: string;
  query_text_ar: string;
  refine_query: string;
  detected: string;
}

export type IAssistantProduct = Product & { ai_reason?: string | null };

export interface IAssistantReply {
  conversation_id: string;
  reply: string;
  items: IAssistantProduct[];
  chips: string[];
  over_budget: boolean;
}

export interface ITryOnAvailability {
  available: boolean;
  type: "glasses" | "watch" | "apparel" | "abaya" | "shoes" | null;
  requires_login: boolean;
  signed_in: boolean;
  remaining_today: number;
  retention_hours: number;
  consent_version: string;
}

export interface ITryOnSession {
  id: string;
  status: "queued" | "processing" | "completed" | "failed";
  type: string | null;
  result_url: string | null;
  error: string | null;
  expires_at: string | null;
}

const aiHeaders = (locale: AiLocale): HeadersInit => ({
  "X-Device-Id": getOrCreateSessionId(),
  "X-Locale": locale,
});

export const getAiFeaturesService = (locale: AiLocale) =>
  fetchInstance<IAiResponse<IAiFeatures>>("/ai/features", {
    method: "GET",
    headers: aiHeaders(locale),
  });

export const imageSearchService = (image: File, locale: AiLocale) => {
  const body = new FormData();
  body.append("image", image);
  return fetchInstance<IAiResponse<IImageSearchResult>>("/ai/image-search", {
    method: "POST",
    body,
    headers: aiHeaders(locale),
  });
};

export const imageSearchClickService = (queryId: string, productId: string) =>
  fetchInstance<IAiResponse<null>>(`/ai/image-search/${queryId}/click`, {
    method: "POST",
    body: JSON.stringify({ product_id: productId }),
    headers: aiHeaders("en"),
  });

export const sendAssistantMessageService = (
  text: string,
  conversationId: string | null,
  locale: AiLocale,
) =>
  fetchInstance<IAiResponse<IAssistantReply>>("/ai/assistant/messages", {
    method: "POST",
    body: JSON.stringify({ text, conversation_id: conversationId }),
    headers: aiHeaders(locale),
  });

export const deleteAssistantConversationService = (conversationId: string) =>
  fetchInstance<IAiResponse<null>>(
    `/ai/assistant/conversations/${conversationId}`,
    { method: "DELETE", headers: aiHeaders("en") },
  );

export const getTryOnAvailabilityService = (
  listingType: "vendor" | "admin",
  listingId: string,
  locale: AiLocale,
) =>
  fetchInstance<IAiResponse<ITryOnAvailability>>(
    `/ai/try-on/availability/${listingType}/${listingId}`,
    { method: "GET", headers: aiHeaders(locale) },
  );

export const startTryOnService = (
  photo: File,
  listingType: "vendor" | "admin",
  listingId: string,
  locale: AiLocale,
) => {
  const body = new FormData();
  body.append("photo", photo);
  body.append("listing_type", listingType);
  body.append("listing_id", listingId);
  body.append("consent", "1");
  return fetchInstance<IAiResponse<ITryOnSession>>("/ai/try-on", {
    method: "POST",
    body,
    headers: aiHeaders(locale),
  });
};

export const getTryOnSessionService = (id: string, locale: AiLocale) =>
  fetchInstance<IAiResponse<ITryOnSession>>(`/ai/try-on/${id}`, {
    method: "GET",
    headers: aiHeaders(locale),
  });

export const deleteTryOnSessionService = (id: string) =>
  fetchInstance<IAiResponse<null>>(`/ai/try-on/${id}`, {
    method: "DELETE",
    headers: aiHeaders("en"),
  });

export const tryOnFeedbackService = (id: string, rating: 1 | -1) =>
  fetchInstance<IAiResponse<null>>(`/ai/try-on/${id}/feedback`, {
    method: "POST",
    body: JSON.stringify({ rating }),
    headers: aiHeaders("en"),
  });
