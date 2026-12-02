"use client";
import { ShirtIcon, SparklesIcon } from "lucide-react";
import { useState } from "react";
import { useTranslations } from "next-intl";
import { Button } from "@/src/components/ui/button";
import { useAuthContext } from "@/src/providers/auth-provider";
import TryOnSheet from "./components/try-on-sheet";
import { useTryOn } from "./helpers/use-try-on";

type Props = {
  listingId: string;
  listingType: "vendor" | "admin" | "marketer";
  /** The PDP add-to-cart button (server-composed), shown next to the try-on result. */
  children?: React.ReactNode;
};

/**
 * M2-10 "Try it on" under the PDP gallery. Only rendered when the listing's category
 * has a live try-on type; guests get a sign-in prompt when try-on needs an account.
 */
export default function TryOn({ listingId, listingType, children }: Props) {
  const t = useTranslations("ai.tryOn");
  const { setAuthDialogIsOpen } = useAuthContext();
  const tryOn = useTryOn(listingType === "marketer" ? null : listingType, listingId);
  const [open, setOpen] = useState(false);
  const availability = tryOn.availability;

  if (!availability?.available) return null;

  const needsLogin = availability.requires_login && !tryOn.isLogged;

  return (
    <div className="my-3">
      <Button
        type="button"
        variant="outline"
        className="w-full gap-2 border-primary/40 text-primary"
        onClick={() => (needsLogin ? setAuthDialogIsOpen(true) : setOpen(true))}
      >
        <ShirtIcon className="size-4" />
        {t("button")}
        <SparklesIcon className="size-3.5 text-amber-500" />
      </Button>
      {needsLogin ? (
        <p className="mt-1.5 text-center text-xs text-muted-foreground">{t("loginRequired")}</p>
      ) : (
        <TryOnSheet
          open={open}
          onOpenChange={setOpen}
          availability={availability}
          tryOn={tryOn}
          cartButton={children}
        />
      )}
    </div>
  );
}
