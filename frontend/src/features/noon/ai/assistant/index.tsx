"use client";
import { SparklesIcon } from "lucide-react";
import { useState } from "react";
import { useTranslations } from "next-intl";
import { useAiFeatures } from "@/src/hooks/use-ai-features";
import AssistantSheet from "./components/assistant-sheet";

/**
 * M2-35 "Nawy AI ✨" entry chip in the header search bar. Renders nothing while
 * the assistant is off (admin switch / guest access) for this visitor.
 */
export default function AssistantButton() {
  const t = useTranslations("ai.assistant");
  const features = useAiFeatures();
  const [open, setOpen] = useState(false);

  if (!features?.assistant.available) return null;

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        aria-label={t("title")}
        title={t("title")}
        className="me-1 inline-flex items-center gap-1 rounded-full bg-linear-to-r from-amber-100 to-yellow-50 px-2 py-1 text-xs font-semibold text-amber-800 hover:from-amber-200 cursor-pointer whitespace-nowrap"
      >
        <SparklesIcon className="size-3.5" />
        <span className="hidden sm:inline">{t("entry")}</span>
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
        <AssistantSheet open={open} onOpenChange={setOpen} />
      </div>
    </>
  );
}
