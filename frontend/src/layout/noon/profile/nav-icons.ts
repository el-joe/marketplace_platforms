import {
  Banknote,
  Bell,
  CalendarCheck,
  CreditCard,
  FileSignature,
  Gift,
  Heart,
  LockKeyhole,
  MapPin,
  MessageSquarePlus,
  MessagesSquare,
  Package,
  QrCode,
  Scale,
  ShieldAlert,
  ShieldCheck,
  Undo2,
  UserRound,
  Wallet,
  type LucideIcon,
} from "lucide-react";

/**
 * Presentation-only icon set for the account menu (Lucide, 2 px stroke — the
 * storefront icon family). Keyed by the existing `labelKey`; the menu items,
 * order and destinations still come from `nav-links.ts` unchanged.
 */
export const accountNavIcons: Record<string, LucideIcon> = {
  orders: Package,
  returns: Undo2,
  myBookings: CalendarCheck,
  noonCredits: Wallet,
  nawyCard: CreditCard,
  wishlist: Heart,
  profile: UserRound,
  addresses: MapPin,
  payments: Banknote,
  myWarranties: ShieldCheck,
  myContracts: FileSignature,
  warrantyClaims: ShieldAlert,
  specialRequests: MessageSquarePlus,
  giftCards: Gift,
  disputes: Scale,
  chats: MessagesSquare,
  notifications: Bell,
  securitySettings: LockKeyhole,
  qrCode: QrCode,
};
