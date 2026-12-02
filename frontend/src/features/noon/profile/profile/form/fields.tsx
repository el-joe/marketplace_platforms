import { getTranslations } from "next-intl/server";
import Image from "next/image";
import Card from "@/src/components/shared/Card";
import FormInput from "@/src/components/ui/form-inputs/form-input";
import FormSelect from "@/src/components/ui/form-inputs/form-select";
import { getCountries } from "@/src/services/get";
import getLocale from "@/src/helpers/getLocale";
import { countryDisplayName } from "@/src/helpers/country-display-name";
import GenderField from "./gender-field";

export default async function ProfileFormFields() {
  const [t, countries, locale] = await Promise.all([
    getTranslations("profile"),
    getCountries(),
    getLocale(),
  ]);

  const nationalityItems = countries.map((country) => ({
    label: countryDisplayName(country, locale) ?? country.name,
    value: country.id,
  }));

  return (
    <>
      <Card className="rounded-[14px] border border-gray-borders p-4 md:p-5">
        <h2 className="text-base font-semibold text-primary">{t("contactInformation")}</h2>

        <div className="grid grid-cols-1 gap-4 mt-4 sm:grid-cols-2 lg:grid-cols-3">
          <FormInput
            name="email"
            label={t("email")}
            className="h-11 rounded-[10px] bg-gray-2!"
            readOnly
          />

          <div>
            <FormInput name="phone" label={t("phoneNumber")} className="h-11 rounded-[10px]" />
            <p className="text-xs text-gray mt-1.5">{t("addPhoneHint")}</p>
          </div>
        </div>
      </Card>

      <Card className="rounded-[14px] border border-gray-borders p-4 md:p-5">
        <h2 className="text-base font-semibold text-primary mb-4">{t("personalInformation")}</h2>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 md:gap-5">
          <FormInput name="firstName" label={t("firstName")} className="h-11 rounded-[10px]" />

          <FormInput name="lastName" label={t("lastName")} className="h-11 rounded-[10px]" />
        </div>

        <div className="grid grid-cols-1 gap-4 my-5 sm:grid-cols-2 lg:grid-cols-3 md:gap-5 md:my-6">
          <div>
            <FormInput
              label={t("birthday")}
              type="date"
              name="date_of_birth"
              className="h-11 rounded-[10px]"
            />
            <div className="text-xs text-emerald-700 mt-1.5 flex items-center gap-2">
              <Image
                src={"/images/profile/bd-discount-icon.svg"}
                alt=""
                width={20}
                height={20}
              />
              {t("birthdayOffersHint")}
            </div>
          </div>

          <GenderField
            label={t("gender")}
            maleLabel={t("male")}
            femaleLabel={t("female")}
            unspecifiedLabel={t("genderUnspecified")}
          />
        </div>

        <div className="grid grid-cols-1 gap-4 items-end sm:grid-cols-2 lg:grid-cols-3 md:gap-5">
          <FormSelect
            name="nationality"
            label={t("nationality")}
            items={nationalityItems}
            triggerClass="w-full h-11! rounded-[10px] justify-between px-3"
          />
        </div>
      </Card>
    </>
  );
}
