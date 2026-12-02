import { getTranslations } from "next-intl/server";
import ChangePasswordCard from "./components/change-password-card";
import ManageDevicesCard from "./components/manage-devices-card";
import AccountDeletionCard from "./components/account-deletion-card";
import Card from "@/src/components/shared/Card";

export default async function SecuritySettings() {
  const t = await getTranslations("profile");

  return (
    <>
      <h1 className="text-xl font-bold leading-[30px] text-primary md:text-[22px]">
        {t("securitySettingsTitle")}
      </h1>

      <Card className="rounded-[14px] border border-gray-borders mt-4 divide-y divide-gray-borders overflow-hidden">
        <ChangePasswordCard />
        <ManageDevicesCard />
        <AccountDeletionCard />
      </Card>
    </>
  );
}
