import { getTranslations } from "next-intl/server";
import { getUnifiedBookings } from "./api/my-bookings.actions";
import AccountPageHeader from "@/src/components/account/account-page-header";
import BookingsTabs from "./components/tabs";

export default async function MyBookings() {
  const t = await getTranslations("myBookings");
  const data = await getUnifiedBookings();

  return (
    <div>
      <AccountPageHeader title={t("title")} subtitle={t("subtitle")} />

      <div>
        <BookingsTabs data={data} />
      </div>
    </div>
  );
}
