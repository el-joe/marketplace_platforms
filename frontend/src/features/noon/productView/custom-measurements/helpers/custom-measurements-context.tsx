"use client";
import { createContext, useCallback, useContext, useMemo, useRef, useState } from "react";
import type { ProductCustomAttribute } from "../../types/product-details";
import { findMeasurementError, type MeasurementError } from "./measurement-rules";
import useLocale from "@/src/hooks/use-locale";

type Payload = { product_custom_attribute_id: string; value: string }[];

type Ctx = {
  attributes: ProductCustomAttribute[];
  values: Record<string, string>;
  setValue: (id: string, value: string) => void;
  setAll: (values: Record<string, string>) => void;
  error: MeasurementError | null;
  /** Validates; returns the cart payload, or null after showing the error and scrolling to the card. */
  collect: () => Payload | null;
  cardRef: React.RefObject<HTMLDivElement | null>;
};

const CustomMeasurementsContext = createContext<Ctx | null>(null);

/**
 * M2-34: on the product page the measurement fields live inline (not in a modal at
 * add-to-cart time). Every add-to-cart button of the page reads them from here.
 */
export function CustomMeasurementsProvider({
  attributes,
  children,
}: {
  attributes: ProductCustomAttribute[];
  children: React.ReactNode;
}) {
  const sorted = useMemo(
    () => [...attributes].sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0)),
    [attributes],
  );
  const [values, setValues] = useState<Record<string, string>>({});
  const [error, setError] = useState<MeasurementError | null>(null);
  const cardRef = useRef<HTMLDivElement | null>(null);
  const locale = useLocale();

  const setValue = useCallback((id: string, value: string) => {
    setValues((prev) => ({ ...prev, [id]: value }));
    setError(null);
  }, []);
  const setAll = useCallback((next: Record<string, string>) => {
    setValues((prev) => ({ ...prev, ...next }));
    setError(null);
  }, []);

  const collect = useCallback((): Payload | null => {
    const problem = findMeasurementError(sorted, values, locale);
    if (problem) {
      setError(problem);
      cardRef.current?.scrollIntoView({ behavior: "smooth", block: "center" });
      return null;
    }
    return sorted
      .filter((attr) => values[attr.id]?.trim())
      .map((attr) => ({ product_custom_attribute_id: attr.id, value: values[attr.id].trim() }));
  }, [sorted, values, locale]);

  const value = useMemo(
    () => ({ attributes: sorted, values, setValue, setAll, error, collect, cardRef }),
    [sorted, values, setValue, setAll, error, collect],
  );

  return (
    <CustomMeasurementsContext.Provider value={value}>
      {children}
    </CustomMeasurementsContext.Provider>
  );
}

/** Null outside a product page (product cards keep using the modal). */
export const useCustomMeasurements = () => useContext(CustomMeasurementsContext);
