import ProfileSidebar from "./profile-sidebar";
import LowerFooter from "../../shared/lower-footer";
import { getFooterData } from "@/src/services/footer";
import getLocale from "@/src/helpers/getLocale";

const ProfileLayout = async ({ children }: { children: React.ReactNode }) => {
  const locale = await getLocale();
  const { bottom_nav_links, payment_methods } = await getFooterData();

  return (
    <>
      <div className="bg-gray-5">
        <div className="container py-4 md:py-6">
          <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[280px_minmax(0,1fr)] lg:gap-8">
            <ProfileSidebar />
            <div className="min-w-0" data-account-main>
              {children}
            </div>
          </div>
        </div>
      </div>
      <LowerFooter
        className="container py-4 px-10"
        bottomNavLinks={bottom_nav_links}
        paymentMethods={payment_methods}
        locale={locale}
      />
    </>
  );
};

export default ProfileLayout;
