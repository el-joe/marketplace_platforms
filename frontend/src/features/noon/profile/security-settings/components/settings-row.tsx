import { ChevronRightIcon } from "lucide-react";
import type { ReactNode } from "react";

type Props = {
  icon: ReactNode;
  title: string;
  subtitle: string;
};

export default function SettingsRow({ icon, title, subtitle }: Props) {
  return (
    <div className="flex w-full items-center gap-3 px-4 py-4 text-start md:gap-4 md:px-5">
      <div className="flex size-10 shrink-0 items-center justify-center rounded-[10px] bg-gray-2 text-light">{icon}</div>
      <div className="flex-1">
        <h2 className="text-sm font-semibold text-primary md:text-base">{title}</h2>
        <p className="mt-0.5 text-sm text-gray">{subtitle}</p>
      </div>
      <ChevronRightIcon className="size-5 shrink-0 text-gray rtl:rotate-180" />
    </div>
  );
}
