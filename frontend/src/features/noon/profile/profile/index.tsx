import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import Form from "./form";
import ProfileFormFields from "./form/fields";
import type { ICustomerProfile } from "@/types";


export default async function Profile({ profile }: { profile: ICustomerProfile }) {
  const t = await getTranslations("profile");



  
  return (
    <>
      <AccountPageHeader
        title={t("profileTitle")}
        subtitle={t("profileSubtitle")}
        className="mb-4"
      />

      <Form profile={profile}>
        <ProfileFormFields />
      </Form>
    </>
  );
}
