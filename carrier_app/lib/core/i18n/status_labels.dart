import 'gen/app_localizations.dart';

String _titleCase(String value) =>
    value.split('_').map((w) => w.isEmpty ? w : '${w[0].toUpperCase()}${w.substring(1)}').join(' ');

/// Localized label for an API status value (assignments, agents, claims,
/// payouts, COD settlements, shipments); unknown values are title-cased.
String statusLabel(AppLocalizations l10n, String status) => switch (status) {
  'assigned' => l10n.statusAssigned,
  'accepted' => l10n.statusAccepted,
  'picked_up' => l10n.statusPickedUp,
  'delivered' => l10n.statusDelivered,
  'failed' => l10n.statusFailed,
  'cancelled' => l10n.statusCancelled,
  'active' => l10n.statusActive,
  'on_shift' => l10n.statusOnShift,
  'inactive' => l10n.statusInactive,
  'suspended' => l10n.statusSuspended,
  'submitted' => l10n.statusSubmitted,
  'under_review' => l10n.statusUnderReview,
  'approved' => l10n.statusApproved,
  'compensated' => l10n.statusCompensated,
  'rejected' => l10n.statusRejected,
  'pending' => l10n.statusPending,
  'paid' => l10n.statusPaid,
  'settled' => l10n.statusSettled,
  'disputed' => l10n.statusDisputed,
  'in_transit' => l10n.statusInTransit,
  'out_for_delivery' => l10n.statusOutForDelivery,
  'shipped' => l10n.statusShipped,
  'returned' => l10n.statusReturned,
  'completed' => l10n.statusCompleted,
  'scheduled' => l10n.statusScheduled,
  'no_show' => l10n.statusNoShow,
  'processing' => l10n.statusProcessing,
  'created' => l10n.statusCreated,
  'ready_to_ship' => l10n.statusReadyToShip,
  'awaiting_pickup' => l10n.statusAwaitingPickup,
  _ => _titleCase(status),
};

/// Delivery agent vehicle type (`DeliveryAgentVehicleType`).
String vehicleLabel(AppLocalizations l10n, String type) => switch (type) {
  'motorcycle' => l10n.vehicleMotorcycle,
  'car' => l10n.vehicleCar,
  'van' => l10n.vehicleVan,
  'bicycle' => l10n.vehicleBicycle,
  _ => _titleCase(type),
};

/// Supervisor permission key.
String permissionLabel(AppLocalizations l10n, String permission) => switch (permission) {
  'manage_agents' => l10n.permManageAgents,
  'view_orders' => l10n.permViewOrders,
  'assign_orders' => l10n.permAssignOrders,
  'view_reports' => l10n.permViewReports,
  _ => _titleCase(permission),
};

/// Carrier claim type (`CarrierClaimType`).
String claimTypeLabel(AppLocalizations l10n, String type) => switch (type) {
  'lost' => l10n.claimTypeLost,
  'damaged' => l10n.claimTypeDamaged,
  'delayed' => l10n.claimTypeDelayed,
  'wrong_item' => l10n.claimTypeWrongItem,
  'other' => l10n.claimTypeOther,
  _ => _titleCase(type),
};

/// Order payment method shown in the orders report.
String paymentMethodLabel(AppLocalizations l10n, String method) => switch (method) {
  'cod' || 'cash_on_delivery' => l10n.paymentCod,
  'card' || 'credit_card' => l10n.paymentCard,
  'wallet' => l10n.paymentWallet,
  'cash' => l10n.paymentCash,
  'bank_transfer' => l10n.paymentBankTransfer,
  _ => _titleCase(method),
};

/// Performance report period filter.
String periodLabel(AppLocalizations l10n, String period) => switch (period) {
  'week' => l10n.periodWeek,
  'month' => l10n.periodMonth,
  'quarter' => l10n.periodQuarter,
  'year' => l10n.periodYear,
  _ => _titleCase(period),
};
