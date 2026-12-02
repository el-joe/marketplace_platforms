"use client";
import { useEffect, useRef, useState } from "react";
import { useTranslations } from "next-intl";
import { PlusIcon, SendHorizontalIcon, SparklesIcon, Trash2Icon } from "lucide-react";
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
import AssistantMessage from "./assistant-message";
import { useAssistant } from "../helpers/use-assistant";
import { ASSISTANT_MAX_CHARS } from "../helpers/constants";

type Props = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
};

/** Full-height bottom sheet (mobile) / right drawer (desktop) chat with Nawy AI. */
export default function AssistantSheet({ open, onOpenChange }: Props) {
  const t = useTranslations("ai.assistant");
  const isMobile = useIsMobile();
  const { messages, conversationId, isSending, send, newChat, deleteChat } =
    useAssistant();
  const [draft, setDraft] = useState("");
  const endRef = useRef<HTMLDivElement>(null);
  const starters = t.raw("starters") as string[];

  useEffect(() => {
    endRef.current?.scrollIntoView({ behavior: "smooth", block: "end" });
  }, [messages.length, isSending]);

  const submit = (text: string) => {
    if (!text.trim()) return;
    send(text);
    setDraft("");
  };

  return (
    <Sheet open={open} onOpenChange={onOpenChange}>
      <SheetContent
        side={isMobile ? "bottom" : "right"}
        className={cn(
          "gap-0 p-0",
          isMobile ? "h-[92dvh] rounded-t-2xl" : "w-full! sm:max-w-md!",
        )}
      >
        <SheetHeader className="border-b pe-12">
          <SheetTitle className="flex items-center gap-2 text-lg font-semibold">
            <SparklesIcon className="size-5 text-amber-500" />
            {t("title")}
          </SheetTitle>
          <SheetDescription>{t("subtitle")}</SheetDescription>
          {!!messages.length && (
            <div className="mt-2 flex gap-2">
              <Button type="button" size="sm" variant="outline" onClick={newChat}>
                <PlusIcon className="size-4" />
                {t("newChat")}
              </Button>
              {conversationId && (
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  className="text-red-600"
                  onClick={deleteChat}
                >
                  <Trash2Icon className="size-4" />
                  {t("deleteChat")}
                </Button>
              )}
            </div>
          )}
        </SheetHeader>

        <div className="flex-1 space-y-4 overflow-y-auto p-4">
          {!messages.length && (
            <div className="space-y-3">
              <p className="rounded-2xl bg-muted px-3.5 py-2 text-sm">
                {t("welcome")}
              </p>
              <div className="flex flex-wrap gap-2">
                {starters.map((starter) => (
                  <button
                    key={starter}
                    type="button"
                    onClick={() => submit(starter)}
                    className="rounded-full border border-primary/40 px-3 py-1.5 text-xs text-primary hover:bg-primary/5 cursor-pointer"
                  >
                    {starter}
                  </button>
                ))}
              </div>
            </div>
          )}

          {messages.map((message) => (
            <AssistantMessage
              key={message.id}
              message={message}
              overBudgetLabel={t("overBudget")}
              onChip={submit}
              onOpenProduct={() => onOpenChange(false)}
            />
          ))}

          {isSending && (
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
              <Spinner className="size-4" />
              {t("thinking")}
            </p>
          )}
          <div ref={endRef} />
        </div>

        <form
          className="border-t p-3 space-y-1.5"
          onSubmit={(e) => {
            e.preventDefault();
            submit(draft);
          }}
        >
          <div className="flex items-center gap-2">
            <input
              value={draft}
              onChange={(e) => setDraft(e.target.value)}
              maxLength={ASSISTANT_MAX_CHARS}
              placeholder={t("placeholder")}
              className="h-11 flex-1 rounded-full border border-border bg-white px-4 text-sm outline-none focus:border-primary"
            />
            <Button
              type="submit"
              size="icon"
              className="size-11 rounded-full"
              disabled={isSending || !draft.trim()}
              aria-label={t("send")}
            >
              <SendHorizontalIcon className="size-5 rtl:rotate-180" />
            </Button>
          </div>
          <p className="text-center text-[11px] text-muted-foreground">
            {t("disclaimer")}
          </p>
        </form>
      </SheetContent>
    </Sheet>
  );
}
