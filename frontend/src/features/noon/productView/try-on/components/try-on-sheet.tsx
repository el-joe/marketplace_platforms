"use client";
import { ShieldCheckIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from "@/src/components/ui/sheet";
import { Button } from "@/src/components/ui/button";
import { Spinner } from "@/src/components/ui/spinner";
import { useIsMobile } from "@/src/hooks/use-mobile";
import { cn } from "@/src/lib/utils";
import { ITryOnAvailability } from "@/src/services/ai";
import PhotoPickButtons from "@/src/features/noon/ai/image-search/components/photo-pick-buttons";
import TryOnResult from "./try-on-result";
import { TRY_ON_ACCEPT } from "../helpers/constants";
import { useTryOn } from "../helpers/use-try-on";

type Props = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  availability: ITryOnAvailability;
  tryOn: ReturnType<typeof useTryOn>;
  cartButton: React.ReactNode;
};

/** Consent → photo → progress → result, as a bottom sheet (mobile) or side panel (desktop). */
export default function TryOnSheet({ open, onOpenChange, availability, tryOn, cartButton }: Props) {
  const t = useTranslations("ai.tryOn");
  const isMobile = useIsMobile();
  const type = availability.type ?? "apparel";
  const noneLeft = availability.remaining_today <= 0;

  return (
    <Sheet
      open={open}
      onOpenChange={(next) => {
        onOpenChange(next);
        if (!next) tryOn.resetOnClose();
      }}
    >
      <SheetContent
        side={isMobile ? "bottom" : "right"}
        className={cn("overflow-y-auto", isMobile ? "max-h-[92dvh] rounded-t-2xl" : "w-full! sm:max-w-md!")}
      >
        <SheetHeader className="pb-0">
          <SheetTitle className="flex items-center gap-2 text-lg font-semibold">
            {t("title")}
            <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
              {t("beta")}
            </span>
          </SheetTitle>
          <SheetDescription>{t(`tips.${type}`)}</SheetDescription>
        </SheetHeader>

        <div className="space-y-4 px-4 pb-6">
          {tryOn.step === "consent" && (
            <div className="space-y-3">
              <div className="rounded-xl border bg-muted/40 p-3">
                <p className="mb-1 flex items-center gap-1.5 text-sm font-semibold">
                  <ShieldCheckIcon className="size-4 text-green-600" />
                  {t("consentTitle")}
                </p>
                <p className="text-sm text-muted-foreground">
                  {t("consentText", { hours: availability.retention_hours })}
                </p>
              </div>
              <Button type="button" className="w-full" onClick={() => tryOn.setStep("pick")}>
                {t("consentAgree")}
              </Button>
            </div>
          )}

          {tryOn.step === "pick" && (
            <div className="space-y-3">
              {noneLeft ? (
                <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{t("noneLeft")}</p>
              ) : (
                <>
                  <PhotoPickButtons
                    accept={TRY_ON_ACCEPT}
                    takePhotoLabel={t("takePhoto")}
                    galleryLabel={t("chooseGallery")}
                    disabled={tryOn.isBusy}
                    onPick={tryOn.start}
                  />
                  {tryOn.isBusy && <Spinner className="mx-auto size-5" />}
                  <p className="text-xs text-muted-foreground">
                    {t("remaining", { count: availability.remaining_today })}
                  </p>
                </>
              )}
            </div>
          )}

          {tryOn.step === "processing" && (
            <div className="flex flex-col items-center gap-3 py-10 text-center">
              <Spinner className="size-8 text-primary" />
              <p className="text-sm font-medium">{t("processing")}</p>
              <p className="text-xs text-muted-foreground">{t("processingHint")}</p>
            </div>
          )}

          {tryOn.step === "result" && (
            <TryOnResult
              resultUrl={tryOn.session?.result_url ?? null}
              deleted={tryOn.deleted}
              feedbackSent={tryOn.feedbackSent}
              isBusy={tryOn.isBusy}
              cartButton={cartButton}
              onDelete={tryOn.removePhoto}
              onFeedback={tryOn.sendFeedback}
              onRestart={tryOn.restart}
            />
          )}

          {tryOn.step === "error" && (
            <div className="space-y-3">
              <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{tryOn.error}</p>
              <Button type="button" variant="outline" className="w-full" onClick={tryOn.restart}>
                {t("tryAgain")}
              </Button>
            </div>
          )}
        </div>
      </SheetContent>
    </Sheet>
  );
}
