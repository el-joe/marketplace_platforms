// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Carrier Portal';

  @override
  String get retry => 'Retry';

  @override
  String get cancel => 'Cancel';

  @override
  String get delete => 'Delete';

  @override
  String get required => 'Required';

  @override
  String get minChars8 => 'Min 8 characters';

  @override
  String get unassigned => 'Unassigned';

  @override
  String get all => 'All';

  @override
  String get somethingWentWrong => 'Something went wrong.';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorTimeout => 'Connection timed out.';

  @override
  String get errorNetwork => 'No internet connection.';

  @override
  String get noPermission => 'You don\'t have permission to access that page.';

  @override
  String get language => 'Language';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get logout => 'Log out';

  @override
  String get justNow => 'Just now';

  @override
  String minutesAgo(int count) {
    return '${count}m ago';
  }

  @override
  String hoursAgo(int count) {
    return '${count}h ago';
  }

  @override
  String daysAgo(int count) {
    return '${count}d ago';
  }

  @override
  String get navHome => 'Home';

  @override
  String get navAgents => 'Agents';

  @override
  String get navOrders => 'Orders';

  @override
  String get navReports => 'Reports';

  @override
  String get navAlerts => 'Alerts';

  @override
  String get loginSubtitle => 'Sign in to manage your delivery operations';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get signIn => 'Sign in';

  @override
  String get invalidCredentials => 'Invalid credentials.';

  @override
  String get loginFailed => 'Login failed. Please try again.';

  @override
  String get dashboardTitle => 'Dashboard';

  @override
  String get dashboardLoadFailed => 'Failed to load dashboard.';

  @override
  String get statTotal => 'Total';

  @override
  String get statOnShift => 'On Shift';

  @override
  String get statAvailable => 'Available';

  @override
  String get todaysAssignments => 'Today\'s Assignments';

  @override
  String get statCompleted => 'Completed';

  @override
  String get statInTransit => 'In Transit';

  @override
  String get statFailed => 'Failed';

  @override
  String get statDelivered => 'Delivered';

  @override
  String get quickActions => 'Quick Actions';

  @override
  String get recentAssignments => 'Recent Assignments';

  @override
  String get noRecentAssignments => 'No recent assignments.';

  @override
  String get unassignedShipments => 'Unassigned Shipments';

  @override
  String get manageAgents => 'Manage Agents';

  @override
  String get supervisors => 'Supervisors';

  @override
  String get agentDetails => 'Agent Details';

  @override
  String get agentLoadFailed => 'Failed to load agent.';

  @override
  String get editAgentTooltip => 'Edit';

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
  String get zone => 'Zone';

  @override
  String get changeZone => 'Change Zone';

  @override
  String get emergencyContact => 'Emergency Contact';

  @override
  String get resetPassword => 'Reset Password';

  @override
  String get activateAgent => 'Activate Agent';

  @override
  String get suspendAgent => 'Suspend Agent';

  @override
  String get newPasswordMin8 => 'New password (min 8 characters)';

  @override
  String get passwordResetDone => 'Password reset.';

  @override
  String get reset => 'Reset';

  @override
  String get zonesLoadFailed => 'Failed to load zones.';

  @override
  String get atCapacity => 'At capacity';

  @override
  String get editAgent => 'Edit Agent';

  @override
  String get newAgent => 'New Agent';

  @override
  String get agentSaveFailed => 'Failed to save agent.';

  @override
  String get name => 'Name';

  @override
  String get phone => 'Phone';

  @override
  String get newPasswordOptional => 'New password (optional)';

  @override
  String get vehicleType => 'Vehicle type';

  @override
  String get vehiclePlateOptional => 'Vehicle plate (optional)';

  @override
  String get zoneOptional => 'Zone (optional)';

  @override
  String get nationalIdOptional => 'National ID (optional)';

  @override
  String get emergencyNameOptional => 'Emergency contact name (optional)';

  @override
  String get emergencyPhoneOptional => 'Emergency contact phone (optional)';

  @override
  String get saveChanges => 'Save Changes';

  @override
  String get createAgent => 'Create Agent';

  @override
  String get addAgent => 'Add agent';

  @override
  String get searchAgentsHint => 'Search by name or email';

  @override
  String get agentsLoadFailed => 'Failed to load agents.';

  @override
  String get noAgentsFound => 'No agents found.';

  @override
  String zoneLabel(String name) {
    return 'Zone: $name';
  }

  @override
  String get vehicleMotorcycle => 'Motorcycle';

  @override
  String get vehicleCar => 'Car';

  @override
  String get vehicleVan => 'Van';

  @override
  String get vehicleBicycle => 'Bicycle';

  @override
  String get assignmentDetails => 'Assignment Details';

  @override
  String get assignmentLoadFailed => 'Failed to load assignment.';

  @override
  String trackingLabel(String number) {
    return 'Tracking: $number';
  }

  @override
  String get agent => 'Agent';

  @override
  String get timeline => 'Timeline';

  @override
  String get timelineAssigned => 'Assigned';

  @override
  String get timelineAccepted => 'Accepted';

  @override
  String get timelinePickedUp => 'Picked up';

  @override
  String get timelineDelivered => 'Delivered';

  @override
  String get trackingEvents => 'Tracking Events';

  @override
  String codCollected(String amount) {
    return 'COD collected: $amount';
  }

  @override
  String deliveryOtp(String otp) {
    return 'Delivery OTP: $otp';
  }

  @override
  String get reassignAgent => 'Reassign Agent';

  @override
  String get noOtherAgents => 'No other active agents available.';

  @override
  String get newAgentLabel => 'New agent';

  @override
  String get assignmentReassigned => 'Assignment reassigned.';

  @override
  String get reassignFailed => 'Failed to reassign.';

  @override
  String get reassign => 'Reassign';

  @override
  String get ordersLoadFailed => 'Failed to load orders.';

  @override
  String get noAssignmentsFound => 'No assignments found.';

  @override
  String get unassignedLoadFailed => 'Failed to load unassigned shipments.';

  @override
  String get noUnassignedShipments => 'No unassigned shipments.';

  @override
  String get assign => 'Assign';

  @override
  String assignShipment(String number) {
    return 'Assign $number';
  }

  @override
  String get assignFailed => 'Failed to assign shipment.';

  @override
  String get noActiveAgents => 'No active agents available.';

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
  String get tabOrders => 'Orders';

  @override
  String get tabEarnings => 'Earnings';

  @override
  String get tabPayouts => 'Payouts';

  @override
  String get tabCodSettlements => 'COD Settlements';

  @override
  String get tabPerformance => 'Performance';

  @override
  String get tabClaims => 'Claims';

  @override
  String get claimDetails => 'Claim Details';

  @override
  String get claimLoadFailed => 'Failed to load claim.';

  @override
  String claimTypeLabel(String type) {
    return 'Type: $type';
  }

  @override
  String agentLabel(String name) {
    return 'Agent: $name';
  }

  @override
  String createdLabel(String date) {
    return 'Created: $date';
  }

  @override
  String get amounts => 'Amounts';

  @override
  String claimedLabel(String amount) {
    return 'Claimed: $amount';
  }

  @override
  String compensatedLabel(String amount) {
    return 'Compensated: $amount';
  }

  @override
  String get description => 'Description';

  @override
  String get resolution => 'Resolution';

  @override
  String resolvedLabel(String date) {
    return 'Resolved: $date';
  }

  @override
  String get claimsLoadFailed => 'Failed to load claims.';

  @override
  String get noClaimsFound => 'No claims found.';

  @override
  String get codReportLoadFailed => 'Failed to load COD settlements report.';

  @override
  String get pendingCash => 'Pending Cash';

  @override
  String get settledMonth => 'Settled (Month)';

  @override
  String get disputed => 'Disputed';

  @override
  String get discrepancies => 'Discrepancies';

  @override
  String get noCodSettlements => 'No COD settlements found.';

  @override
  String get colAgent => 'Agent';

  @override
  String get colPeriod => 'Period';

  @override
  String get colCollected => 'Collected';

  @override
  String get colNetToRemit => 'Net to Remit';

  @override
  String get colStatus => 'Status';

  @override
  String get earningsLoadFailed => 'Failed to load earnings report.';

  @override
  String get totalGross => 'Total Gross';

  @override
  String get statPending => 'Pending';

  @override
  String get statPaid => 'Paid';

  @override
  String get byAgent => 'By Agent';

  @override
  String get noEarnings => 'No earnings recorded.';

  @override
  String get colBaseFee => 'Base Fee';

  @override
  String get colCodHandling => 'COD Handling';

  @override
  String get colBonus => 'Bonus';

  @override
  String get colTip => 'Tip';

  @override
  String get colDeductions => 'Deductions';

  @override
  String get colTotal => 'Total';

  @override
  String get ordersReportLoadFailed => 'Failed to load orders report.';

  @override
  String get codUnremitted => 'COD Unremitted';

  @override
  String get shippingRevenue => 'Shipping Revenue';

  @override
  String get noOrdersFound => 'No orders found.';

  @override
  String get colOrder => 'Order';

  @override
  String get colPayment => 'Payment';

  @override
  String get colShippingCost => 'Shipping Cost';

  @override
  String get payoutsLoadFailed => 'Failed to load payouts report.';

  @override
  String get totalNetPaid => 'Total Net Paid';

  @override
  String get pendingCount => 'Pending Count';

  @override
  String get noPayouts => 'No payouts found.';

  @override
  String get colPayoutNumber => 'Payout #';

  @override
  String get colDeliveries => 'Deliveries';

  @override
  String get colNetAmount => 'Net Amount';

  @override
  String get performanceLoadFailed => 'Failed to load performance report.';

  @override
  String get trendLoadFailed => 'Failed to load trend.';

  @override
  String get ratingTrend => 'Rating Trend';

  @override
  String get noTrendData => 'No rating trend data yet.';

  @override
  String get agentRatings => 'Agent Ratings';

  @override
  String get noAgentRatings => 'No agent ratings yet.';

  @override
  String get colAvgRating => 'Avg Rating';

  @override
  String get colTotalRatings => 'Total Ratings';

  @override
  String get colOnTime => 'On-time';

  @override
  String get onTimePct => 'On-time %';

  @override
  String get totalClaims => 'Total Claims';

  @override
  String get claimsApprovedPct => 'Claims Approved %';

  @override
  String percentValue(String value) {
    return '$value%';
  }

  @override
  String get periodWeek => 'Week';

  @override
  String get periodMonth => 'Month';

  @override
  String get periodQuarter => 'Quarter';

  @override
  String get periodYear => 'Year';

  @override
  String get supervisorsLoadFailed => 'Failed to load supervisors.';

  @override
  String get noSupervisors => 'No supervisors found.';

  @override
  String get addSupervisor => 'Invite supervisor';

  @override
  String get youTag => '(you)';

  @override
  String get inactiveTag => '(inactive)';

  @override
  String get cannotDeleteSelf => 'You cannot delete your own account.';

  @override
  String get deleteSupervisor => 'Delete Supervisor';

  @override
  String deleteSupervisorConfirm(String name) {
    return 'Are you sure you want to delete $name?';
  }

  @override
  String get supervisorDeleteFailed => 'Failed to delete supervisor.';

  @override
  String get selectPermission => 'Select at least one permission.';

  @override
  String get supervisorSaveFailed => 'Failed to save supervisor.';

  @override
  String get editSupervisor => 'Edit Supervisor';

  @override
  String get inviteSupervisor => 'Invite Supervisor';

  @override
  String get phoneOptional => 'Phone (optional)';

  @override
  String get permissions => 'Permissions';

  @override
  String get active => 'Active';

  @override
  String get permManageAgents => 'Manage agents';

  @override
  String get permViewOrders => 'View orders';

  @override
  String get permAssignOrders => 'Assign orders';

  @override
  String get permViewReports => 'View reports';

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
  String get statusActive => 'Active';

  @override
  String get statusOnShift => 'On Shift';

  @override
  String get statusInactive => 'Inactive';

  @override
  String get statusSuspended => 'Suspended';

  @override
  String get statusSubmitted => 'Submitted';

  @override
  String get statusUnderReview => 'Under Review';

  @override
  String get statusApproved => 'Approved';

  @override
  String get statusCompensated => 'Compensated';

  @override
  String get statusRejected => 'Rejected';

  @override
  String get statusPending => 'Pending';

  @override
  String get statusPaid => 'Paid';

  @override
  String get statusSettled => 'Settled';

  @override
  String get statusDisputed => 'Disputed';

  @override
  String get statusInTransit => 'In Transit';

  @override
  String get statusOutForDelivery => 'Out for Delivery';

  @override
  String get statusShipped => 'Shipped';

  @override
  String get statusReturned => 'Returned';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusScheduled => 'Scheduled';

  @override
  String get statusNoShow => 'No Show';

  @override
  String get statusProcessing => 'Processing';

  @override
  String get statusCreated => 'Created';

  @override
  String get statusReadyToShip => 'Ready to Ship';

  @override
  String get statusAwaitingPickup => 'Awaiting Pickup';

  @override
  String get claimTypeLost => 'Lost';

  @override
  String get claimTypeDamaged => 'Damaged';

  @override
  String get claimTypeDelayed => 'Delayed';

  @override
  String get claimTypeWrongItem => 'Wrong item';

  @override
  String get claimTypeOther => 'Other';

  @override
  String get paymentCod => 'Cash on delivery';

  @override
  String get paymentCard => 'Card';

  @override
  String get paymentWallet => 'Wallet';

  @override
  String get paymentCash => 'Cash';

  @override
  String get paymentBankTransfer => 'Bank transfer';
}
