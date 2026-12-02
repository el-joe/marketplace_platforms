import 'gen/app_localizations.dart';

String _titleCase(String value) =>
    value.split('_').map((w) => w.isEmpty ? w : '${w[0].toUpperCase()}${w.substring(1)}').join(' ');

/// Localized label for an API status value; unknown values are title-cased.
String statusLabel(AppLocalizations l10n, String status) => switch (status) {
  'assigned' => l10n.statusAssigned,
  'accepted' => l10n.statusAccepted,
  'picked_up' => l10n.statusPickedUp,
  'delivered' => l10n.statusDelivered,
  'failed' => l10n.statusFailed,
  'cancelled' => l10n.statusCancelled,
  'on_shift' => l10n.statusOnShift,
  'active' => l10n.statusActive,
  'inactive' => l10n.statusInactive,
  'suspended' => l10n.statusSuspended,
  'pending' => l10n.statusPending,
  'settled' => l10n.statusSettled,
  'disputed' => l10n.statusDisputed,
  'open' => l10n.statusOpen,
  'in_progress' => l10n.statusInProgress,
  'waiting_customer' => l10n.statusWaitingCustomer,
  'resolved' => l10n.statusResolved,
  'closed' => l10n.statusClosed,
  'verified' => l10n.statusVerified,
  'rejected' => l10n.statusRejected,
  'expired' => l10n.statusExpired,
  'scheduled' => l10n.statusScheduled,
  'completed' => l10n.statusCompleted,
  'no_show' => l10n.statusNoShow,
  'credit' => l10n.statusCredit,
  'debit' => l10n.statusDebit,
  'paid' => l10n.statusPaid,
  'approved' => l10n.statusApproved,
  _ => _titleCase(status),
};

/// Delivery failure reason (`failure_reason` API value).
String failureReasonLabel(AppLocalizations l10n, String value) => switch (value) {
  'customer_not_available' => l10n.failureCustomerNotAvailable,
  'customer_rejected' => l10n.failureCustomerRejected,
  'incorrect_address' => l10n.failureIncorrectAddress,
  'customer_unreachable' => l10n.failureCustomerUnreachable,
  'unable_to_locate' => l10n.failureUnableToLocate,
  'other' => l10n.failureOther,
  _ => _titleCase(value),
};

/// Earning line type (`earning_type`).
String earningTypeLabel(AppLocalizations l10n, String value) => switch (value) {
  'base_fee' => l10n.earningBaseFee,
  'cod_handling' => l10n.earningCodHandling,
  'bonus' => l10n.earningBonus,
  'tip' => l10n.earningTip,
  'penalty' => l10n.earningPenalty,
  'adjustment' => l10n.earningAdjustment,
  _ => _titleCase(value),
};

/// Agent document type (`document_type`).
String documentTypeLabel(AppLocalizations l10n, String value) => switch (value) {
  'national_id' => l10n.docNationalId,
  'driving_license' => l10n.docDrivingLicense,
  'vehicle_registration' => l10n.docVehicleRegistration,
  'insurance' => l10n.docInsurance,
  'profile_photo' => l10n.docProfilePhoto,
  _ => _titleCase(value),
};

/// Agent vehicle type (`vehicle_type`).
String vehicleTypeLabel(AppLocalizations l10n, String value) => switch (value) {
  'motorcycle' => l10n.vehicleMotorcycle,
  'car' => l10n.vehicleCar,
  'van' => l10n.vehicleVan,
  'bicycle' => l10n.vehicleBicycle,
  _ => _titleCase(value),
};

/// Support ticket category.
String ticketCategoryLabel(AppLocalizations l10n, String value) => switch (value) {
  'order_issue' => l10n.catOrderIssue,
  'payment_issue' => l10n.catPaymentIssue,
  'account' => l10n.catAccount,
  'technical' => l10n.catTechnical,
  'product_inquiry' => l10n.catProductInquiry,
  'policy' => l10n.catPolicy,
  'payout' => l10n.catPayout,
  'catalog' => l10n.catCatalog,
  'other' => l10n.catOther,
  _ => _titleCase(value),
};

/// Support ticket priority.
String ticketPriorityLabel(AppLocalizations l10n, String value) => switch (value) {
  'low' => l10n.priorityLow,
  'normal' => l10n.priorityNormal,
  'high' => l10n.priorityHigh,
  'urgent' => l10n.priorityUrgent,
  _ => _titleCase(value),
};
