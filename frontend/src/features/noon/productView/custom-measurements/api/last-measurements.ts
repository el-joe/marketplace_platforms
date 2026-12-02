import { fetchInstance } from "@/src/lib/utils";

/** M2-34: the signed-in customer's last values for this product's measurement fields. */
export const getLastMeasurementsService = async (productId: string) => {
  const { data } = await fetchInstance<{ data: { values: Record<string, string> } }>(
    `/products/${productId}/last-measurements`,
  );
  return data?.values ?? {};
};
