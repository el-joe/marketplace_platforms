import { getTranslations } from "next-intl/server";
import Card from "@/src/components/shared/Card";
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from "@/src/components/ui/tabs";
import { getAddresses } from "@/src/services/address";
import AccountPageHeader from "@/src/components/account/account-page-header";
import AddressesList from "./list";
import AddressesEmptyState from "./empty-state";

export default async function Addresses() {
  const t = await getTranslations("profile");

  const addresses = await getAddresses();

  return (
    <>
      <AccountPageHeader
        title={t("addressesTitle")}
        subtitle={t("addressesSubtitle")}
      />

      <Card className="rounded-[14px] border border-gray-borders p-4 md:p-5">
        <Tabs defaultValue="address">
          <TabsList
            variant="line"
            className="border-b border-gray-borders w-full justify-start"
          >
            <TabsTrigger value="address" className="flex-none">
              {t("addressTab")}
            </TabsTrigger>
            {/* <TabsTrigger value="pickupPoint" className="flex-none">
              {t("lockerPickupTab")}
            </TabsTrigger> */}
          </TabsList>

          <TabsContent value="address" className="mt-4">
            {addresses.length === 0 ? (
              <AddressesEmptyState />
            ) : (
              <AddressesList addresses={addresses} />
            )}
          </TabsContent>

          <TabsContent value="pickupPoint" className="mt-4">
            <AddressesEmptyState />
          </TabsContent>
        </Tabs>
      </Card>
    </>
  );
}
