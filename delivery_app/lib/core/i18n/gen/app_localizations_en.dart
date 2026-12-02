// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Delivery Agent';

  @override
  String get retry => 'Retry';

  @override
  String get required => 'Required';

  @override
  String get cancel => 'Cancel';

  @override
  String get submit => 'Submit';

  @override
  String get send => 'Send';

  @override
  String get callCustomer => 'Call customer';

  @override
  String get openInMaps => 'Open in maps';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorTimeout => 'Connection timed out.';

  @override
  String get errorNetwork => 'No internet connection.';

  @override
  String get failedToLoad => 'Failed to load.';

  @override
  String get justNow => 'Just now';

  @override
  String minutesAgo(int n) {
    return '${n}m ago';
  }

  @override
  String hoursAgo(int n) {
    return '${n}h ago';
  }

  @override
  String daysAgo(int n) {
    return '${n}d ago';
  }

  @override
  String get navHome => 'Home';

  @override
  String get navDeliveries => 'Deliveries';

  @override
  String get navEarnings => 'Earnings';

  @override
  String get navAlerts => 'Alerts';

  @override
  String get navProfile => 'Profile';

  @override
  String get loginSubtitle => 'Sign in to manage your deliveries';

  @override
  String get emailOrPhone => 'Email or phone';

  @override
  String get password => 'Password';

  @override
  String get signIn => 'Sign in';

  @override
  String get loginFailed => 'Login failed. Please try again.';

  @override
  String get logout => 'Logout';

  @override
  String get dashboardTitle => 'Dashboard';

  @override
  String get dashboardLoadFailed => 'Failed to load dashboard.';

  @override
  String get earningsToday => 'Earnings Today';

  @override
  String get statCompleted => 'Completed';

  @override
  String get statActive => 'Active';

  @override
  String get statFailed => 'Failed';

  @override
  String get pendingAssignments => 'Pending assignments';

  @override
  String get noPendingAssignments => 'No pending assignments right now.';

  @override
  String get available => 'Available';

  @override
  String get onBreak => 'On break';

  @override
  String get availabilityUpdateFailed => 'Failed to update availability.';

  @override
  String zoneLabel(String zone) {
    return 'Zone: $zone';
  }

  @override
  String get startShift => 'Start Shift';

  @override
  String get endShift => 'End Shift';

  @override
  String get startShiftFailed => 'Failed to start shift.';

  @override
  String get endShiftFailed => 'Failed to end shift.';

  @override
  String get locationDeniedForever =>
      'Location permission permanently denied. Enable it from app settings to go on shift.';

  @override
  String get locationRequired =>
      'Location permission is required to go on shift.';

  @override
  String get locationServicesDisabled =>
      'Location services are disabled. Please enable GPS.';

  @override
  String get locationUnavailable => 'Unable to read device location.';

  @override
  String get deliveriesTitle => 'Deliveries';

  @override
  String get tabActive => 'Active';

  @override
  String get tabCompletedToday => 'Completed Today';

  @override
  String get assignmentsLoadFailed => 'Failed to load assignments.';

  @override
  String get noActiveDeliveries => 'No active deliveries.';

  @override
  String get noCompletedToday => 'No completed deliveries today.';

  @override
  String get codLabel => 'COD';

  @override
  String codAmount(String amount) {
    return 'COD $amount';
  }

  @override
  String get deliveryDetailsTitle => 'Delivery Details';

  @override
  String get deliveryLoadFailed => 'Failed to load delivery.';

  @override
  String get timelineAssigned => 'Assigned';

  @override
  String get timelineAccepted => 'Accepted';

  @override
  String get timelinePickedUp => 'Picked up';

  @override
  String get timelineDelivered => 'Delivered';

  @override
  String get timelineFailed => 'Failed';

  @override
  String get customer => 'Customer';

  @override
  String get deliveryAddress => 'Delivery Address';

  @override
  String landmark(String value) {
    return 'Landmark: $value';
  }

  @override
  String get items => 'Items';

  @override
  String itemQuantity(int qty, String name) {
    return '$qty × $name';
  }

  @override
  String codToCollect(String amount) {
    return 'COD to collect: $amount';
  }

  @override
  String failureReasonValue(String reason) {
    return 'Failure reason: $reason';
  }

  @override
  String get acceptDelivery => 'Accept Delivery';

  @override
  String get markPickedUp => 'Mark as Picked Up';

  @override
  String get confirmDelivery => 'Confirm Delivery';

  @override
  String get markFailed => 'Mark as Failed';

  @override
  String get proofPhotoRequired => 'A delivery proof photo is required.';

  @override
  String get failureCustomerNotAvailable => 'Customer not available';

  @override
  String get failureCustomerRejected => 'Customer rejected the order';

  @override
  String get failureIncorrectAddress => 'Incorrect address';

  @override
  String get failureCustomerUnreachable => 'Customer unreachable';

  @override
  String get failureUnableToLocate => 'Unable to locate address';

  @override
  String get failureOther => 'Other';

  @override
  String get codSheetTitle => 'Collect Cash on Delivery';

  @override
  String codExpected(String amount) {
    return 'Expected: $amount';
  }

  @override
  String get amountCollected => 'Amount collected';

  @override
  String get amountDiffers => 'Amount differs from expected — please explain.';

  @override
  String get discrepancyNote => 'Discrepancy note';

  @override
  String get confirmCollection => 'Confirm Collection';

  @override
  String get failSheetTitle => 'Mark Delivery as Failed';

  @override
  String get reason => 'Reason';

  @override
  String get customerRejectionReason => 'Customer rejection reason';

  @override
  String get additionalNotesOptional => 'Additional notes (optional)';

  @override
  String get confirmFailure => 'Confirm Failure';

  @override
  String get otpTitle => 'Enter Delivery OTP';

  @override
  String get otpSubtitle =>
      'Ask the customer for the 6-digit code sent to them.';

  @override
  String otpAttemptsRemaining(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count attempts remaining',
      one: '1 attempt remaining',
    );
    return '$_temp0';
  }

  @override
  String get verifyAndConfirm => 'Verify & Confirm';

  @override
  String get earningsTitle => 'Earnings';

  @override
  String get wallet => 'Wallet';

  @override
  String get codSettlements => 'COD Settlements';

  @override
  String get earningsLoadFailed => 'Failed to load earnings.';

  @override
  String get today => 'Today';

  @override
  String get noEarnings => 'No earnings recorded yet.';

  @override
  String get earningBaseFee => 'Delivery fee';

  @override
  String get earningCodHandling => 'COD handling';

  @override
  String get earningBonus => 'Bonus';

  @override
  String get earningTip => 'Tip';

  @override
  String get earningPenalty => 'Penalty';

  @override
  String get earningAdjustment => 'Adjustment';

  @override
  String get notificationsTitle => 'Notifications';

  @override
  String get markAllRead => 'Mark all read';

  @override
  String get notificationsLoadFailed => 'Failed to load notifications.';

  @override
  String get noNotifications => 'No notifications yet.';

  @override
  String get notificationFallback => 'Notification';

  @override
  String get walletLoadFailed => 'Failed to load wallet.';

  @override
  String get balance => 'Balance';

  @override
  String pendingAmount(String amount) {
    return 'Pending: $amount';
  }

  @override
  String get walletFrozen => 'Wallet is frozen — withdrawals unavailable.';

  @override
  String get requestWithdrawal => 'Request Withdrawal';

  @override
  String get transactions => 'Transactions';

  @override
  String get transactionsLoadFailed => 'Failed to load transactions.';

  @override
  String get noTransactions => 'No transactions yet.';

  @override
  String get amount => 'Amount';

  @override
  String get enterValidAmount => 'Enter a valid amount';

  @override
  String get bankName => 'Bank name';

  @override
  String get iban => 'IBAN';

  @override
  String get submitRequest => 'Submit Request';

  @override
  String get withdrawalSubmitted => 'Withdrawal request submitted.';

  @override
  String get codCurrentUnsettled => 'Current (unsettled)';

  @override
  String get codCollected => 'COD collected';

  @override
  String get earningsOwed => 'Earnings owed';

  @override
  String get netToRemit => 'Net to remit';

  @override
  String get settlementHistory => 'Settlement history';

  @override
  String get noSettlements => 'No settlements yet.';

  @override
  String get netRemitted => 'Net remitted';

  @override
  String get settledOn => 'Settled';

  @override
  String get profileTitle => 'Profile';

  @override
  String get profileLoadFailed => 'Failed to load profile.';

  @override
  String deliveriesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count deliveries',
      one: '1 delivery',
    );
    return '$_temp0';
  }

  @override
  String get documents => 'Documents';

  @override
  String get changePassword => 'Change Password';

  @override
  String get support => 'Support';

  @override
  String get language => 'Language';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get vehicleMotorcycle => 'Motorcycle';

  @override
  String get vehicleCar => 'Car';

  @override
  String get vehicleVan => 'Van';

  @override
  String get vehicleBicycle => 'Bicycle';

  @override
  String get documentsLoadFailed => 'Failed to load documents.';

  @override
  String get noDocuments => 'No documents yet.';

  @override
  String get documentSubmitted => 'Document submitted for review.';

  @override
  String get reupload => 'Re-upload';

  @override
  String get docNationalId => 'National ID';

  @override
  String get docDrivingLicense => 'Driving license';

  @override
  String get docVehicleRegistration => 'Vehicle registration';

  @override
  String get docInsurance => 'Insurance';

  @override
  String get docProfilePhoto => 'Profile photo';

  @override
  String get currentPassword => 'Current password';

  @override
  String get newPassword => 'New password';

  @override
  String get confirmNewPassword => 'Confirm new password';

  @override
  String minChars(int n) {
    return 'Minimum $n characters';
  }

  @override
  String get passwordsDoNotMatch => 'Passwords do not match';

  @override
  String get updatePassword => 'Update Password';

  @override
  String get passwordUpdated => 'Password updated.';

  @override
  String get supportTitle => 'Support';

  @override
  String get ticketsLoadFailed => 'Failed to load tickets.';

  @override
  String get noTickets => 'No support tickets yet.';

  @override
  String get newTicketTitle => 'New Support Ticket';

  @override
  String get newTicket => 'New ticket';

  @override
  String get category => 'Category';

  @override
  String get priority => 'Priority';

  @override
  String get subject => 'Subject';

  @override
  String get message => 'Message';

  @override
  String get submitTicket => 'Submit Ticket';

  @override
  String get catOrderIssue => 'Order issue';

  @override
  String get catPaymentIssue => 'Payment issue';

  @override
  String get catAccount => 'Account';

  @override
  String get catTechnical => 'Technical';

  @override
  String get catProductInquiry => 'Product inquiry';

  @override
  String get catPolicy => 'Policy';

  @override
  String get catPayout => 'Payout';

  @override
  String get catCatalog => 'Catalog';

  @override
  String get catOther => 'Other';

  @override
  String get priorityLow => 'Low';

  @override
  String get priorityNormal => 'Normal';

  @override
  String get priorityHigh => 'High';

  @override
  String get priorityUrgent => 'Urgent';

  @override
  String get ticketLoadFailed => 'Failed to load ticket.';

  @override
  String ticketMeta(String category, String priority) {
    return 'Category: $category · Priority: $priority';
  }

  @override
  String get rateThisTicket => 'Rate this ticket';

  @override
  String get rateDialogTitle => 'Rate this support experience';

  @override
  String get commentOptional => 'Comment (optional)';

  @override
  String get typeMessage => 'Type a message...';

  @override
  String get statusAssigned => 'Assigned';

  @override
  String get statusAccepted => 'Accepted';

  @override
  String get statusPickedUp => 'Picked Up';

  @override
  String get statusDelivered => 'Delivered';

  @override
  String get statusFailed => 'Failed';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusOnShift => 'On Shift';

  @override
  String get statusActive => 'Active';

  @override
  String get statusInactive => 'Inactive';

  @override
  String get statusSuspended => 'Suspended';

  @override
  String get statusPending => 'Pending';

  @override
  String get statusSettled => 'Settled';

  @override
  String get statusDisputed => 'Disputed';

  @override
  String get statusOpen => 'Open';

  @override
  String get statusInProgress => 'In Progress';

  @override
  String get statusWaitingCustomer => 'Awaiting Reply';

  @override
  String get statusResolved => 'Resolved';

  @override
  String get statusClosed => 'Closed';

  @override
  String get statusVerified => 'Verified';

  @override
  String get statusRejected => 'Rejected';

  @override
  String get statusExpired => 'Expired';

  @override
  String get statusScheduled => 'Scheduled';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusNoShow => 'No Show';

  @override
  String get statusCredit => 'Credit';

  @override
  String get statusDebit => 'Debit';

  @override
  String get statusPaid => 'Paid';

  @override
  String get statusApproved => 'Approved';
}
