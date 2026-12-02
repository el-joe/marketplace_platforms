import { ShieldCheck, ShieldOff, Clock } from "lucide-react";
import type { WarrantyPurchase } from "@/src/features/noon/profile/warranty/api/warranty.actions";

export const STATUS_CONFIG: Record<
  WarrantyPurchase["status"],
  { variant: "green" | "blue" | "gray" | "red"; icon: React.ReactNode }
> = {
  active: { variant: "green", icon: <ShieldCheck className="size-3.5" /> },
  pending: { variant: "blue", icon: <Clock className="size-3.5" /> },
  expired: { variant: "gray", icon: <ShieldOff className="size-3.5" /> },
  cancelled: { variant: "red", icon: <ShieldOff className="size-3.5" /> },
};
