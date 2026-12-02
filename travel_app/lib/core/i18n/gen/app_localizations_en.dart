// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Nawy Travel';

  @override
  String get navDashboard => 'Dashboard';

  @override
  String get navPackages => 'Packages';

  @override
  String get navBookings => 'Bookings';

  @override
  String get navFinance => 'Finance';

  @override
  String get navProfile => 'Profile';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get emailRequired => 'Enter a valid email';

  @override
  String get passwordRequired => 'Password is required';

  @override
  String get logIn => 'Log In';

  @override
  String get loginFailed => 'Login failed';

  @override
  String get logout => 'Log out';

  @override
  String get forgotPassword => 'Forgot password?';

  @override
  String get forgotPasswordTitle => 'Forgot password';

  @override
  String get forgotPasswordHint =>
      'Enter your account email and we will send you a password reset link with a reset code.';

  @override
  String get sendResetLink => 'Send reset link';

  @override
  String get resetLinkSent =>
      'If the email is registered, a reset link has been sent.';

  @override
  String get haveResetCode => 'I already have a reset code';

  @override
  String get resetPasswordTitle => 'Reset password';

  @override
  String get resetPasswordHint =>
      'Enter the reset code from the email and choose a new password.';

  @override
  String get resetCode => 'Reset code';

  @override
  String get resetCodeRequired => 'Reset code is required';

  @override
  String get newPassword => 'New password';

  @override
  String get confirmPassword => 'Confirm password';

  @override
  String get passwordMin8 => 'At least 8 characters';

  @override
  String get passwordsDontMatch => 'Passwords do not match';

  @override
  String get resetPassword => 'Reset password';

  @override
  String get passwordResetDone => 'Password reset. You can log in now.';

  @override
  String get retry => 'Retry';

  @override
  String get nothingHere => 'Nothing here yet';

  @override
  String get seeAll => 'See all';

  @override
  String get filterAll => 'All';

  @override
  String get yes => 'Yes';

  @override
  String get no => 'No';

  @override
  String get status => 'Status';

  @override
  String get createdAt => 'Created';

  @override
  String get approvedAt => 'Approved';

  @override
  String get uploaded => 'Uploaded';

  @override
  String get notUploaded => 'Not uploaded';

  @override
  String get name => 'Name';

  @override
  String get phone => 'Phone';

  @override
  String get country => 'Country';

  @override
  String get currency => 'Currency';

  @override
  String get total => 'Total';

  @override
  String get selectPeriod => 'Select period';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorTimeout => 'The request timed out. Please try again.';

  @override
  String get errorNetwork =>
      'No connection. Check your internet and try again.';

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
  String get activePackages => 'Active packages';

  @override
  String get totalBookings => 'Total bookings';

  @override
  String get pendingBookings => 'Pending bookings';

  @override
  String get confirmedBookings => 'Confirmed';

  @override
  String get openInquiries => 'Open inquiries';

  @override
  String get bookingsThisMonth => 'Bookings this month';

  @override
  String get revenue => 'Revenue';

  @override
  String get recentBookings => 'Recent bookings';

  @override
  String get recentPackages => 'Recent packages';

  @override
  String get recentInquiries => 'Recent inquiries';

  @override
  String get noRecentBookings => 'No recent bookings';

  @override
  String get noRecentPackages => 'No recent packages';

  @override
  String get noRecentInquiries => 'No recent inquiries';

  @override
  String get allBookings => 'All bookings';

  @override
  String get inquiries => 'Inquiries';

  @override
  String get campaigns => 'Campaigns';

  @override
  String get reports => 'Reports';

  @override
  String get performance => 'Performance';

  @override
  String get notifications => 'Notifications';

  @override
  String get noPackages => 'No packages found';

  @override
  String get packageDetails => 'Package details';

  @override
  String get package => 'Package';

  @override
  String daysNights(int days, int nights) {
    return '$days days / $nights nights';
  }

  @override
  String seatsLeft(int count) {
    return '$count seats left';
  }

  @override
  String rejectionReason(String reason) {
    return 'Rejected: $reason';
  }

  @override
  String get tripDetails => 'Trip details';

  @override
  String get destination => 'Destination';

  @override
  String get duration => 'Duration';

  @override
  String get departureDate => 'Departure';

  @override
  String get returnDate => 'Return';

  @override
  String get price => 'Price';

  @override
  String get seats => 'Seats';

  @override
  String get seatsAvailable => 'Available seats';

  @override
  String get seatsBooked => 'Booked';

  @override
  String get seatsRemaining => 'Remaining';

  @override
  String get pricingTiers => 'Pricing tiers';

  @override
  String travelersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count travelers',
      one: '1 traveler',
    );
    return '$_temp0';
  }

  @override
  String get inclusions => 'Included';

  @override
  String get contract => 'Contract';

  @override
  String get noBookings => 'No bookings found';

  @override
  String get bookingDetails => 'Booking details';

  @override
  String get booking => 'Booking';

  @override
  String get travelers => 'Travelers';

  @override
  String get passport => 'Passport';

  @override
  String get contractSigned => 'Contract signed';

  @override
  String get customer => 'Customer';

  @override
  String get noInquiries => 'No inquiries found';

  @override
  String get markContacted => 'Mark contacted';

  @override
  String get markedContacted => 'Marked as contacted';

  @override
  String closeReason(String reason) {
    return 'Close reason: $reason';
  }

  @override
  String get noCampaigns => 'No campaigns yet';

  @override
  String get campaignDetails => 'Campaign details';

  @override
  String get totalCampaigns => 'Total';

  @override
  String get activeCampaigns => 'Active';

  @override
  String get commissionSpent => 'Commission spent';

  @override
  String budgetSpentOf(String spent, String max) {
    return '$spent of $max spent';
  }

  @override
  String invitationsAccepted(int accepted, int total) {
    return '$accepted/$total accepted';
  }

  @override
  String endsOn(String date) {
    return 'Ends $date';
  }

  @override
  String get endsAt => 'Ends';

  @override
  String get trip => 'Trip';

  @override
  String get maxBudget => 'Max commission budget';

  @override
  String get budgetSpent => 'Budget spent';

  @override
  String get influencerReserved => 'Reserved for influencers';

  @override
  String get openToAffiliates => 'Open to affiliates';

  @override
  String get invitations => 'Invitations';

  @override
  String get noInvitations => 'No invitations yet';

  @override
  String conversionsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count conversions',
      one: '1 conversion',
    );
    return '$_temp0';
  }

  @override
  String get noNotifications => 'No notifications';

  @override
  String get markAllRead => 'Mark all read';

  @override
  String get wallet => 'Wallet';

  @override
  String get payouts => 'Payouts';

  @override
  String get salesReport => 'Sales report';

  @override
  String get balance => 'Balance';

  @override
  String get pendingBalance => 'Pending balance';

  @override
  String get walletFrozen => 'This wallet is frozen. Contact support.';

  @override
  String get walletUnavailable =>
      'Your wallet is created after your first package is added.';

  @override
  String get withdrawalRequests => 'Withdrawal requests';

  @override
  String get transactions => 'Transactions';

  @override
  String get noTransactions => 'No transactions yet';

  @override
  String commissionRate(String rate) {
    return 'Platform commission: $rate';
  }

  @override
  String get noRevenue => 'No completed bookings in this period';

  @override
  String get gross => 'Gross';

  @override
  String get commission => 'Commission';

  @override
  String get netRevenue => 'Net revenue';

  @override
  String get net => 'Net';

  @override
  String get completedBookings => 'Completed bookings';

  @override
  String get monthlyBreakdown => 'Monthly breakdown';

  @override
  String bookingsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count bookings',
      one: '1 booking',
    );
    return '$_temp0';
  }

  @override
  String get noPayouts => 'No payouts yet';

  @override
  String get payoutsHint => 'Net payouts per month from completed bookings.';

  @override
  String get noSales => 'No bookings in this period';

  @override
  String get noCompletedRevenue =>
      'No completed-booking revenue in this period.';

  @override
  String dailyRevenue(String currency) {
    return 'Daily revenue ($currency)';
  }

  @override
  String get byStatus => 'By status';

  @override
  String get bookingsOverTime => 'Bookings over time';

  @override
  String get topPackages => 'Top packages';

  @override
  String get cancellationRate => 'Cancellation rate';

  @override
  String get avgResponseTime => 'Avg. response time';

  @override
  String minutesShort(int count) {
    return '$count min';
  }

  @override
  String get avgBookingValue => 'Avg. booking value';

  @override
  String get packagePerformance => 'Package performance';

  @override
  String get licenseNumber => 'License number';

  @override
  String get memberSince => 'Member since';

  @override
  String get bankAccounts => 'Bank accounts';

  @override
  String get language => 'Language';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get noBankAccounts => 'No bank accounts yet';

  @override
  String get primary => 'Primary';

  @override
  String get accountHolder => 'Account holder';

  @override
  String get iban => 'IBAN';

  @override
  String get swift => 'SWIFT';

  @override
  String get branch => 'Branch';

  @override
  String get statusPendingDocuments => 'Pending documents';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusNoShow => 'No show';

  @override
  String get statusDraft => 'Draft';

  @override
  String get statusPendingReview => 'Pending review';

  @override
  String get statusActive => 'Active';

  @override
  String get statusInactive => 'Inactive';

  @override
  String get statusSoldOut => 'Sold out';

  @override
  String get statusExpired => 'Expired';

  @override
  String get statusWithdrawn => 'Withdrawn';

  @override
  String get statusPendingAdmin => 'Pending approval';

  @override
  String get statusAutoApproved => 'Auto-approved';

  @override
  String get statusPaused => 'Paused';

  @override
  String get statusRejected => 'Rejected';

  @override
  String get statusNew => 'New';

  @override
  String get statusContacted => 'Contacted';

  @override
  String get statusConverted => 'Converted';

  @override
  String get statusClosed => 'Closed';

  @override
  String get statusPending => 'Pending';

  @override
  String get statusVerified => 'Verified';

  @override
  String get statusSuspended => 'Suspended';

  @override
  String get statusApproved => 'Approved';

  @override
  String get statusPaid => 'Paid';

  @override
  String get statusAccepted => 'Accepted';

  @override
  String get statusDeclined => 'Declined';

  @override
  String get statusCredit => 'Credit';

  @override
  String get statusDebit => 'Debit';
}
