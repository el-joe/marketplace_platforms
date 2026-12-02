import { fetchInstance } from "@/src/lib/utils";
import { SizeGuide } from "@/src/components/shared/size-guide/types";

/** Public vendor size map; null when it does not exist or is not live. */
export async function getSizeGuide(id: string): Promise<SizeGuide | null> {
  try {
    // R8 (owner-approved): the size-guide route lives only under the customer
    // API (/api/customer/v1/{country}/size-guides/{id}); the public base 404'd.
    const { data } = await fetchInstance<{ data: SizeGuide }>(
      `/size-guides/${id}`,
    );
    return data ?? null;
  } catch {
    return null;
  }
}
