"use client";
import { useRouter } from "@/i18n/navigation";
import LocationDialog from "@/src/components/shared/dialogs/address-dialog/address-dialog";
import { Button } from "@/src/components/ui/button";
import { Spinner } from "@/src/components/ui/spinner";
import { useAuthContext } from "@/src/providers/auth-provider";
import { getAddresses } from "@/src/services/address";
import { useTranslations } from "next-intl";
import React, { useState } from "react";

export default function CheckoutButton() {
  const t = useTranslations("cart");
  const [locationDialogOpen, setLocationDialogOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const { protectedWithAuth } = useAuthContext();
  const router = useRouter();
  return (
    <>
      <Button
        className={
          "bg-blue hover:bg-blue-3 w-[calc(100%-2rem)] md:w-full text-white h-14 rounded-xl text-lg font-bold shadow-e2 md:shadow-none z-40 md:z-0 fixed md:relative bottom-17 md:bottom-0 left-1/2 -translate-x-1/2"
        }
        disabled={loading}
        onClick={() =>
          protectedWithAuth(async () => {
            setLoading(true);
            const address = await getAddresses();
            if (!!address.length) {
              router.push("/checkout");
            } else {
              setLocationDialogOpen(true);
            }
            setLoading(false);
          })
        }
      >
        {loading ? <Spinner /> : t("checkout")}
      </Button>
      <LocationDialog
        open={locationDialogOpen}
        onClose={() => setLocationDialogOpen(false)}
        triggerButton={<button className="hidden" />}
      />
    </>
  );
}
