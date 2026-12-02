"use client";
import Image from "next/image";
import { ShieldCheckIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from "@/src/components/ui/sheet";
import { Skeleton } from "@/src/components/ui/skeleton";
import { Button } from "@/src/components/ui/button";
import { useIsMobile } from "@/src/hooks/use-mobile";
import { cn } from "@/src/lib/utils";
import PhotoPickButtons from "./photo-pick-buttons";
import ImageSearchResults from "./image-search-results";
import { useImageSearch } from "../helpers/use-image-search";
import { IMAGE_SEARCH_ACCEPT } from "../helpers/constants";

type Props = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
};

/** Bottom sheet (mobile) / side panel (desktop): pick a photo → similar products. */
export default function ImageSearchSheet({ open, onOpenChange }: Props) {
  const t = useTranslations("ai.imageSearch");
  const isMobile = useIsMobile();
  const { status, result, error, previewUrl, search, reset, trackClick } =
    useImageSearch();

  const close = () => onOpenChange(false);

  return (
    <Sheet
      open={open}
      onOpenChange={(next) => {
        onOpenChange(next);
        if (!next) reset();
      }}
    >
      <SheetContent
        side={isMobile ? "bottom" : "right"}
        className={cn(
          "overflow-y-auto",
          isMobile
            ? "max-h-[92dvh] rounded-t-2xl"
            : "w-full! sm:max-w-2xl!",
        )}
      >
        <SheetHeader className="pb-0">
          <SheetTitle className="text-lg font-semibold">{t("title")}</SheetTitle>
          <SheetDescription>{t("subtitle")}</SheetDescription>
        </SheetHeader>

        <div className="space-y-4 px-4 pb-6">
          {(status === "idle" || status === "error") && (
            <>
              <PhotoPickButtons
                accept={IMAGE_SEARCH_ACCEPT}
                takePhotoLabel={t("takePhoto")}
                galleryLabel={t("chooseGallery")}
                onPick={search}
              />
              {error && (
                <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">
                  {error}
                </p>
              )}
            </>
          )}

          {previewUrl && status !== "idle" && (
            <div className="flex items-center gap-3">
              <Image
                src={previewUrl}
                alt=""
                width={64}
                height={64}
                unoptimized
                className="size-16 rounded-lg border object-cover"
              />
              {status === "searching" && (
                <p className="text-sm text-muted-foreground animate-pulse">
                  {t("searching")}
                </p>
              )}
              {status === "done" && (
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  onClick={reset}
                >
                  {t("tryAnother")}
                </Button>
              )}
            </div>
          )}

          {status === "searching" && (
            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
              {Array.from({ length: 6 }).map((_, i) => (
                <Skeleton key={i} className="aspect-3/4 w-full rounded-lg" />
              ))}
            </div>
          )}

          {status === "done" && result && (
            <ImageSearchResults
              result={result}
              onOpenProduct={trackClick}
              onNavigate={close}
            />
          )}

          <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
            <ShieldCheckIcon className="size-4 shrink-0 text-green-600" />
            {t("privacy")}
          </p>
        </div>
      </SheetContent>
    </Sheet>
  );
}
