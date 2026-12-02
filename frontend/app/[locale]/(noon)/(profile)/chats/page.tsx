import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import ChatList from "@/src/features/noon/chat/components/chat-list";

export default async function ChatsPage() {
  const t = await getTranslations("chat");

  return (
    <div>
      <AccountPageHeader title={t("title")} className="mb-4" />
      <ChatList />
    </div>
  );
}
