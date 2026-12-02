"use client";
import { Checkbox } from "@/src/components/ui/base-inputs/checkbox";
import { FieldLabel } from "@/src/components/ui/field";
import { CircleQuestionMarkIcon, DoorOpenIcon, TreesIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import { IPrepareCheckout } from "./types/checkout.type";
import useLocale from "@/src/hooks/use-locale";
import { Dispatch, SetStateAction } from "react";

export default function DeliveryInstructionsCard({
  instructions,
  selectedInstruction,
  onSelect,
}: {
  instructions: IPrepareCheckout["delivery_instructions"];
  selectedInstruction: Record<string, string> | null;
  onSelect: Dispatch<SetStateAction<Record<string, string> | null>>;
}) {
  const t = useTranslations("checkout");
  const locale = useLocale();
  if (!instructions || !instructions.length) {
    return null;
  }

  return (
    <div className="p-4 lg:p-5 rounded-2xl bg-white shadow-e1 flex-1 min-w-64">
      <h4 className="text-base font-bold text-light mb-3">
        {t("deliveryInstructions")}
      </h4>
      <div className="flex gap-3">
        {instructions.map((s) => (
          <FieldLabel
            key={s.key}
            className="flex items-center flex-1 p-3 bg-gray-5 border border-border rounded-xl gap-3 cursor-pointer text-brand-700 transition-colors hover:border-brand-300 has-[[data-checked]]:border-brand-600 has-[[data-checked]]:bg-brand-50"
          >
            {s.key === "get_items_together" ? (
              <TreesIcon />
            ) : s.key === "leave_at_door" ? (
              <DoorOpenIcon />
            ) : (
              <CircleQuestionMarkIcon />
            )}
            <p className="text-gray text-sm">{s.value[locale]}</p>
            <Checkbox
              checked={
                !!Object.entries(selectedInstruction ?? {})?.find(
                  ([key]) => key === s.key,
                )
              }
              onCheckedChange={(checked) => {
                if (checked) {
                  return onSelect((p) => ({ ...p, [s.key]: s.value.en }));
                }
                onSelect((p) => {
                  delete p?.[s.key];
                  return { ...p };
                });
              }}
            />
          </FieldLabel>
        ))}
      </div>
    </div>
  );
}
