import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import { Button } from "@/src/components/ui/button";
import ReturnsEmptyState from "./components/returns-empty-state";
import ReturnsList from "./components/returns-list";
import ReturnsFilter from "./components/returns-filter";
import { getReturns } from "./api/returns.actions";

export default async function Returns() {
  const t = await getTranslations("profile");

  const { items: returns } = await getReturns();

  return (
    <>
      <AccountPageHeader
        title={t("returnsTitle")}
        subtitle={t("returnsSubtitle")}
        actions={
          <>
            {/* <Button className="bg-blue-3 text-white uppercase font-semibold px-6 h-11 rounded-md">
              {t("createNewReturn")}
            </Button> */}
            <ReturnsFilter />
          </>
        }
      />

      {returns.length === 0 ? (
        <ReturnsEmptyState />
      ) : (
        <ReturnsList returns={returns} />
      )}
    </>
  );
}
