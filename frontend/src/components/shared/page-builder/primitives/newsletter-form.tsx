"use client";
import { useNewsletterForm } from "../helpers/use-newsletter-form";

type Props = {
  placeholder: string;
  buttonLabel: string;
  emailLabel: string;
  successMessage: string;
  errorMessage: string;
};

/** White pill field with the yellow "Subscribe" button inside (the only client part of the newsletter band). */
export function NewsletterForm({
  placeholder,
  buttonLabel,
  emailLabel,
  successMessage,
  errorMessage,
}: Props) {
  const { email, setEmail, isSaving, isDone, onSubmit } = useNewsletterForm({
    success: successMessage,
    error: errorMessage,
  });

  return (
    <form
      onSubmit={onSubmit}
      className="flex h-[46px] w-full shrink-0 items-center gap-2 rounded-full bg-white p-1 ps-5 md:w-[460px]"
    >
      <input
        type="email"
        name="email"
        required
        autoComplete="email"
        aria-label={emailLabel}
        placeholder={placeholder}
        value={email}
        onChange={(event) => setEmail(event.target.value)}
        className="min-w-0 flex-1 bg-transparent text-sm/[22px] text-primary outline-none placeholder:text-gray"
      />
      <button
        type="submit"
        disabled={isSaving}
        className="h-[38px] shrink-0 cursor-pointer rounded-full bg-yellow px-4 text-sm/[22px] font-semibold text-brand-900 transition hover:brightness-95 disabled:opacity-60"
      >
        {buttonLabel}
      </button>
      <span className="sr-only" role="status">
        {isDone ? successMessage : ""}
      </span>
    </form>
  );
}
