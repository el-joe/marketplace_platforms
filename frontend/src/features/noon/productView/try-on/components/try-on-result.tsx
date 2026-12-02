"use client";
import { ThumbsDownIcon, ThumbsUpIcon, Trash2Icon } from "lucide-react";
import { useTranslations } from "next-intl";
import { Button } from "@/src/components/ui/button";

type Props = {
  resultUrl: string | null;
  deleted: boolean;
  feedbackSent: boolean;
  isBusy: boolean;
  cartButton: React.ReactNode;
  onDelete: () => void;
  onFeedback: (rating: 1 | -1) => void;
  onRestart: () => void;
};

/** Try-on result: AI preview image, disclaimer, add to cart, delete photo, feedback. */
export default function TryOnResult({
  resultUrl,
  deleted,
  feedbackSent,
  isBusy,
  cartButton,
  onDelete,
  onFeedback,
  onRestart,
}: Props) {
  const t = useTranslations("ai.tryOn");

  return (
    <div className="space-y-3">
      {resultUrl && !deleted ? (
        // Signed, short-lived private URL: plain <img>, never cached or optimized.
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={resultUrl}
          alt={t("title")}
          className="w-full max-h-[55dvh] rounded-xl border object-contain bg-muted"
        />
      ) : (
        <p className="rounded-lg bg-green-50 p-3 text-sm text-green-700">{t("deleted")}</p>
      )}
      <p className="text-xs font-medium text-amber-700">{t("resultDisclaimer")}</p>

      {cartButton}

      <div className="flex flex-wrap items-center gap-2">
        {!deleted && (
          <Button type="button" size="sm" variant="outline" className="text-red-600" disabled={isBusy} onClick={onDelete}>
            <Trash2Icon className="size-4" />
            {t("deletePhoto")}
          </Button>
        )}
        <Button type="button" size="sm" variant="outline" onClick={onRestart}>
          {t("tryAgain")}
        </Button>
        <div className="ms-auto flex items-center gap-1">
          {feedbackSent ? (
            <span className="text-xs text-muted-foreground">{t("thanks")}</span>
          ) : (
            <>
              <Button type="button" size="icon-sm" variant="ghost" aria-label={t("helpful")} title={t("helpful")} onClick={() => onFeedback(1)}>
                <ThumbsUpIcon className="size-4" />
              </Button>
              <Button type="button" size="icon-sm" variant="ghost" aria-label={t("notHelpful")} title={t("notHelpful")} onClick={() => onFeedback(-1)}>
                <ThumbsDownIcon className="size-4" />
              </Button>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
