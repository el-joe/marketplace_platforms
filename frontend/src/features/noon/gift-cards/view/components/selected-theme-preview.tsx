import Image from "next/image";
import { useTranslations } from "next-intl";

type Props = {
  image: string;
};

export default function SelectedThemePreview({ image }: Props) {
  const t = useTranslations("giftCards");

  return (
    <div>
      <h2 className="font-bold text-lg text-light mb-3">{t("selectedTheme")}</h2>
      <div className="relative w-full max-w-[340px] aspect-600/370 overflow-hidden rounded-2xl shadow-e2 lg:w-[340px]">
        <Image src={image} alt="" fill sizes="282px" className="object-cover" />
      </div>
    </div>
  );
}
