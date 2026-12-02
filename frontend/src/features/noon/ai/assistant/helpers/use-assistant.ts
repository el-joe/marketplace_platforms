"use client";
import { useCallback, useState } from "react";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import {
  IAssistantProduct,
  deleteAssistantConversationService,
  sendAssistantMessageService,
} from "@/src/services/ai";
import { ASSISTANT_MAX_CHARS } from "./constants";

export interface IAssistantChatMessage {
  id: string;
  role: "user" | "assistant";
  text: string;
  items?: IAssistantProduct[];
  chips?: string[];
  overBudget?: boolean;
  isError?: boolean;
}

/** Nawy AI chat state: messages, conversation id, send / new chat / delete. */
export function useAssistant() {
  const locale = useLocale();
  const t = useTranslations("ai");
  const [messages, setMessages] = useState<IAssistantChatMessage[]>([]);
  const [conversationId, setConversationId] = useState<string | null>(null);
  const [isSending, setIsSending] = useState(false);

  const send = useCallback(
    async (raw: string) => {
      const text = raw.trim().slice(0, ASSISTANT_MAX_CHARS);
      if (!text || isSending) return;

      setMessages((prev) => [
        ...prev,
        { id: crypto.randomUUID(), role: "user", text },
      ]);
      setIsSending(true);
      try {
        const res = await sendAssistantMessageService(text, conversationId, locale);
        setConversationId(res.data.conversation_id);
        setMessages((prev) => [
          ...prev,
          {
            id: crypto.randomUUID(),
            role: "assistant",
            text: res.data.reply,
            items: res.data.items,
            chips: res.data.chips,
            overBudget: res.data.over_budget,
          },
        ]);
      } catch (err) {
        setMessages((prev) => [
          ...prev,
          {
            id: crypto.randomUUID(),
            role: "assistant",
            text: (err as Error)?.message || t("errors.generic"),
            isError: true,
          },
        ]);
      } finally {
        setIsSending(false);
      }
    },
    [conversationId, isSending, locale, t],
  );

  const newChat = useCallback(() => {
    setMessages([]);
    setConversationId(null);
  }, []);

  const deleteChat = useCallback(async () => {
    const id = conversationId;
    newChat();
    if (id) await deleteAssistantConversationService(id).catch(() => {});
  }, [conversationId, newChat]);

  return { messages, conversationId, isSending, send, newChat, deleteChat };
}
