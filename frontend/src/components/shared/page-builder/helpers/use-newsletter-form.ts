"use client";
import { useCallback, useState, type FormEvent } from "react";
import toast from "react-hot-toast";
import useLocale from "@/src/hooks/use-locale";
import { fetchInstance } from "@/src/lib/utils";

type Messages = { success: string; error: string };

/** Newsletter sign-up form state: `POST {country}/newsletter/subscribe` (guests allowed, idempotent). */
export function useNewsletterForm(messages: Messages) {
  const locale = useLocale();
  const [email, setEmail] = useState("");
  const [isSaving, setIsSaving] = useState(false);
  const [isDone, setIsDone] = useState(false);

  const onSubmit = useCallback(
    async (event: FormEvent<HTMLFormElement>) => {
      event.preventDefault();
      const value = email.trim();
      if (!value || isSaving) return;
      setIsSaving(true);
      try {
        const res = await fetchInstance<{ message?: string }>("/newsletter/subscribe", {
          method: "POST",
          body: JSON.stringify({ email: value, locale, source: "page_builder" }),
        });
        toast.success(res?.message || messages.success);
        setEmail("");
        setIsDone(true);
      } catch (error) {
        toast.error((error as Error)?.message || messages.error);
      } finally {
        setIsSaving(false);
      }
    },
    [email, isSaving, locale, messages.error, messages.success],
  );

  return { email, setEmail, isSaving, isDone, onSubmit };
}
