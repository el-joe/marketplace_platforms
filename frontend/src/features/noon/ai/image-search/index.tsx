"use client";
import { CameraIcon } from "lucide-react";
import { useState } from "react";
import { useTranslations } from "next-intl";
import { useAiFeatures } from "@/src/hooks/use-ai-features";
import ImageSearchSheet from "./components/image-search-sheet";

/**
 * M1-09 camera button inside the header search bar. Renders nothing while the
 * feature is off (admin switch / guest access) for this visitor.
 */
export default function ImageSearchButton() {
  const t = useTranslations("ai.imageSearch");
  const features = useAiFeatures();
  const [open, setOpen] = useState(false);

  if (!features?.image_search.available) return null;

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        aria-label={t("open")}
        title={t("open")}
        className="text-primary hover:text-primary/80 transition-colors p-1 me-1 rounded-full hover:bg-muted/80 cursor-pointer flex items-center justify-center"
      >
        <CameraIcon className="size-4 lg:size-5" />
      </button>
      {/* The sheet is portaled, but React events still bubble to the header search InputGroup, whose click
          handler focuses the search input and makes the sheet close (file picker / chat input). Stop them here. */}
      <div
        className="contents"
        onClick={(e) => e.stopPropagation()}
        onMouseDown={(e) => e.stopPropagation()}
        onPointerDown={(e) => e.stopPropagation()}
        onKeyDown={(e) => e.stopPropagation()}
      >
        <ImageSearchSheet open={open} onOpenChange={setOpen} />
      </div>
    </>
  );
}
