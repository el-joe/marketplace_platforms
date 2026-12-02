import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'gen/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('ar'),
    Locale('en'),
  ];

  /// No description provided for @appTitle.
  ///
  /// In en, this message translates to:
  /// **'Partner Portal'**
  String get appTitle;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @required.
  ///
  /// In en, this message translates to:
  /// **'Required'**
  String get required;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @close.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get close;

  /// No description provided for @seeAll.
  ///
  /// In en, this message translates to:
  /// **'See all'**
  String get seeAll;

  /// No description provided for @nothingHere.
  ///
  /// In en, this message translates to:
  /// **'Nothing here yet.'**
  String get nothingHere;

  /// No description provided for @errorGeneric.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get errorGeneric;

  /// No description provided for @errorTimeout.
  ///
  /// In en, this message translates to:
  /// **'Connection timed out.'**
  String get errorTimeout;

  /// No description provided for @errorNetwork.
  ///
  /// In en, this message translates to:
  /// **'No internet connection.'**
  String get errorNetwork;

  /// No description provided for @justNow.
  ///
  /// In en, this message translates to:
  /// **'Just now'**
  String get justNow;

  /// No description provided for @minutesAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}m ago'**
  String minutesAgo(Object n);

  /// No description provided for @hoursAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}h ago'**
  String hoursAgo(Object n);

  /// No description provided for @daysAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}d ago'**
  String daysAgo(Object n);

  /// No description provided for @navHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get navHome;

  /// No description provided for @navOrders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get navOrders;

  /// No description provided for @navInventory.
  ///
  /// In en, this message translates to:
  /// **'Inventory'**
  String get navInventory;

  /// No description provided for @navFinance.
  ///
  /// In en, this message translates to:
  /// **'Finance'**
  String get navFinance;

  /// No description provided for @navProfile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get navProfile;

  /// No description provided for @loginSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in to monitor your store'**
  String get loginSubtitle;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @password.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get password;

  /// No description provided for @signIn.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get signIn;

  /// No description provided for @loginFailed.
  ///
  /// In en, this message translates to:
  /// **'Login failed. Please try again.'**
  String get loginFailed;

  /// No description provided for @dashboard.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get dashboard;

  /// No description provided for @dashboardLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load dashboard.'**
  String get dashboardLoadFailed;

  /// No description provided for @revenueLast7Days.
  ///
  /// In en, this message translates to:
  /// **'Revenue — last 7 days'**
  String get revenueLast7Days;

  /// No description provided for @recentOrders.
  ///
  /// In en, this message translates to:
  /// **'Recent orders'**
  String get recentOrders;

  /// No description provided for @noRecentOrders.
  ///
  /// In en, this message translates to:
  /// **'No recent orders.'**
  String get noRecentOrders;

  /// No description provided for @todaysRevenue.
  ///
  /// In en, this message translates to:
  /// **'Today\'s revenue'**
  String get todaysRevenue;

  /// No description provided for @pendingOrders.
  ///
  /// In en, this message translates to:
  /// **'Pending orders'**
  String get pendingOrders;

  /// No description provided for @activeListings.
  ///
  /// In en, this message translates to:
  /// **'Active listings'**
  String get activeListings;

  /// No description provided for @lowStock.
  ///
  /// In en, this message translates to:
  /// **'Low stock'**
  String get lowStock;

  /// No description provided for @openReturns.
  ///
  /// In en, this message translates to:
  /// **'Open returns'**
  String get openReturns;

  /// No description provided for @pendingPayout.
  ///
  /// In en, this message translates to:
  /// **'Pending payout'**
  String get pendingPayout;

  /// No description provided for @listings.
  ///
  /// In en, this message translates to:
  /// **'Listings'**
  String get listings;

  /// No description provided for @returns.
  ///
  /// In en, this message translates to:
  /// **'Returns'**
  String get returns;

  /// No description provided for @warranty.
  ///
  /// In en, this message translates to:
  /// **'Warranty'**
  String get warranty;

  /// No description provided for @classifieds.
  ///
  /// In en, this message translates to:
  /// **'Classifieds'**
  String get classifieds;

  /// No description provided for @performance.
  ///
  /// In en, this message translates to:
  /// **'Performance'**
  String get performance;

  /// No description provided for @warehouses.
  ///
  /// In en, this message translates to:
  /// **'Warehouses'**
  String get warehouses;

  /// No description provided for @noRevenueData.
  ///
  /// In en, this message translates to:
  /// **'No revenue data yet.'**
  String get noRevenueData;

  /// No description provided for @performance30Days.
  ///
  /// In en, this message translates to:
  /// **'Performance (30 days)'**
  String get performance30Days;

  /// No description provided for @onTimeShipRate.
  ///
  /// In en, this message translates to:
  /// **'On-time ship rate'**
  String get onTimeShipRate;

  /// No description provided for @cancellationRate.
  ///
  /// In en, this message translates to:
  /// **'Cancellation rate'**
  String get cancellationRate;

  /// No description provided for @averageRating.
  ///
  /// In en, this message translates to:
  /// **'Average rating'**
  String get averageRating;

  /// No description provided for @slaBreaches.
  ///
  /// In en, this message translates to:
  /// **'SLA breaches'**
  String get slaBreaches;

  /// No description provided for @statusPlaced.
  ///
  /// In en, this message translates to:
  /// **'Placed'**
  String get statusPlaced;

  /// No description provided for @statusConfirmed.
  ///
  /// In en, this message translates to:
  /// **'Confirmed'**
  String get statusConfirmed;

  /// No description provided for @statusProcessing.
  ///
  /// In en, this message translates to:
  /// **'Processing'**
  String get statusProcessing;

  /// No description provided for @statusShipped.
  ///
  /// In en, this message translates to:
  /// **'Shipped'**
  String get statusShipped;

  /// No description provided for @statusDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get statusDelivered;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get statusApproved;

  /// No description provided for @statusReceived.
  ///
  /// In en, this message translates to:
  /// **'Received'**
  String get statusReceived;

  /// No description provided for @statusResolved.
  ///
  /// In en, this message translates to:
  /// **'Resolved'**
  String get statusResolved;

  /// No description provided for @statusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statusActive;

  /// No description provided for @statusInStock.
  ///
  /// In en, this message translates to:
  /// **'In stock'**
  String get statusInStock;

  /// No description provided for @statusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get statusPaid;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get statusRejected;

  /// No description provided for @statusFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get statusFailed;

  /// No description provided for @statusDeclined.
  ///
  /// In en, this message translates to:
  /// **'Declined'**
  String get statusDeclined;

  /// No description provided for @statusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get statusExpired;

  /// No description provided for @statusReturned.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get statusReturned;

  /// No description provided for @statusRefunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get statusRefunded;

  /// No description provided for @statusReturnRequested.
  ///
  /// In en, this message translates to:
  /// **'Return requested'**
  String get statusReturnRequested;

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusPending;

  /// No description provided for @statusRequested.
  ///
  /// In en, this message translates to:
  /// **'Requested'**
  String get statusRequested;

  /// No description provided for @statusAwaitingPickup.
  ///
  /// In en, this message translates to:
  /// **'Awaiting pickup'**
  String get statusAwaitingPickup;

  /// No description provided for @statusInTransit.
  ///
  /// In en, this message translates to:
  /// **'In transit'**
  String get statusInTransit;

  /// No description provided for @statusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get statusSubmitted;

  /// No description provided for @statusUnderReview.
  ///
  /// In en, this message translates to:
  /// **'Under review'**
  String get statusUnderReview;

  /// No description provided for @statusProcessingPayout.
  ///
  /// In en, this message translates to:
  /// **'Processing payout'**
  String get statusProcessingPayout;

  /// No description provided for @statusDraft.
  ///
  /// In en, this message translates to:
  /// **'Draft'**
  String get statusDraft;

  /// No description provided for @statusInactive.
  ///
  /// In en, this message translates to:
  /// **'Inactive'**
  String get statusInactive;

  /// No description provided for @statusPaused.
  ///
  /// In en, this message translates to:
  /// **'Paused'**
  String get statusPaused;

  /// No description provided for @statusOutOfStock.
  ///
  /// In en, this message translates to:
  /// **'Out of stock'**
  String get statusOutOfStock;

  /// No description provided for @statusScheduled.
  ///
  /// In en, this message translates to:
  /// **'Scheduled'**
  String get statusScheduled;

  /// No description provided for @statusOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get statusOpen;

  /// No description provided for @statusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get statusClosed;

  /// No description provided for @statusSold.
  ///
  /// In en, this message translates to:
  /// **'Sold'**
  String get statusSold;

  /// No description provided for @statusArchived.
  ///
  /// In en, this message translates to:
  /// **'Archived'**
  String get statusArchived;

  /// No description provided for @statusOnHold.
  ///
  /// In en, this message translates to:
  /// **'On hold'**
  String get statusOnHold;

  /// No description provided for @statusReadyToShip.
  ///
  /// In en, this message translates to:
  /// **'Ready to ship'**
  String get statusReadyToShip;

  /// No description provided for @statusPickedUp.
  ///
  /// In en, this message translates to:
  /// **'Picked up'**
  String get statusPickedUp;

  /// No description provided for @statusOutForDelivery.
  ///
  /// In en, this message translates to:
  /// **'Out for delivery'**
  String get statusOutForDelivery;

  /// No description provided for @statusVerified.
  ///
  /// In en, this message translates to:
  /// **'Verified'**
  String get statusVerified;

  /// No description provided for @statusUnverified.
  ///
  /// In en, this message translates to:
  /// **'Unverified'**
  String get statusUnverified;

  /// No description provided for @statusPendingReview.
  ///
  /// In en, this message translates to:
  /// **'Pending review'**
  String get statusPendingReview;

  /// No description provided for @statusPartiallyShipped.
  ///
  /// In en, this message translates to:
  /// **'Partially shipped'**
  String get statusPartiallyShipped;

  /// No description provided for @statusDeleted.
  ///
  /// In en, this message translates to:
  /// **'Deleted'**
  String get statusDeleted;

  /// No description provided for @statusLowStock.
  ///
  /// In en, this message translates to:
  /// **'Low stock'**
  String get statusLowStock;

  /// No description provided for @statusSent.
  ///
  /// In en, this message translates to:
  /// **'Sent'**
  String get statusSent;

  /// No description provided for @statusInspected.
  ///
  /// In en, this message translates to:
  /// **'Inspected'**
  String get statusInspected;

  /// No description provided for @statusReplaced.
  ///
  /// In en, this message translates to:
  /// **'Replaced'**
  String get statusReplaced;

  /// No description provided for @statusRepaired.
  ///
  /// In en, this message translates to:
  /// **'Repaired'**
  String get statusRepaired;

  /// No description provided for @statusCredit.
  ///
  /// In en, this message translates to:
  /// **'Credit'**
  String get statusCredit;

  /// No description provided for @statusPacked.
  ///
  /// In en, this message translates to:
  /// **'Packed'**
  String get statusPacked;

  /// No description provided for @statusDebit.
  ///
  /// In en, this message translates to:
  /// **'Debit'**
  String get statusDebit;

  /// No description provided for @profileLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load profile.'**
  String get profileLoadFailed;

  /// No description provided for @business.
  ///
  /// In en, this message translates to:
  /// **'Business'**
  String get business;

  /// No description provided for @businessName.
  ///
  /// In en, this message translates to:
  /// **'Business name'**
  String get businessName;

  /// No description provided for @businessType.
  ///
  /// In en, this message translates to:
  /// **'Business type'**
  String get businessType;

  /// No description provided for @registrationNumber.
  ///
  /// In en, this message translates to:
  /// **'Registration #'**
  String get registrationNumber;

  /// No description provided for @taxId.
  ///
  /// In en, this message translates to:
  /// **'Tax ID'**
  String get taxId;

  /// No description provided for @status.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get status;

  /// No description provided for @partnerSince.
  ///
  /// In en, this message translates to:
  /// **'Partner since'**
  String get partnerSince;

  /// No description provided for @yearsCount.
  ///
  /// In en, this message translates to:
  /// **'{n} years'**
  String yearsCount(Object n);

  /// No description provided for @monthsCount.
  ///
  /// In en, this message translates to:
  /// **'{n} months'**
  String monthsCount(Object n);

  /// No description provided for @documents.
  ///
  /// In en, this message translates to:
  /// **'Documents'**
  String get documents;

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Logout'**
  String get logout;

  /// No description provided for @language.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get language;

  /// No description provided for @languageEnglish.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get languageEnglish;

  /// No description provided for @languageArabic.
  ///
  /// In en, this message translates to:
  /// **'العربية'**
  String get languageArabic;

  /// No description provided for @storeQrCode.
  ///
  /// In en, this message translates to:
  /// **'Store QR Code'**
  String get storeQrCode;

  /// No description provided for @storeQrHint.
  ///
  /// In en, this message translates to:
  /// **'Share your store QR code with customers.'**
  String get storeQrHint;

  /// No description provided for @copyStoreLink.
  ///
  /// In en, this message translates to:
  /// **'Copy store link'**
  String get copyStoreLink;

  /// No description provided for @linkCopied.
  ///
  /// In en, this message translates to:
  /// **'Link copied'**
  String get linkCopied;

  /// No description provided for @documentsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load documents.'**
  String get documentsLoadFailed;

  /// No description provided for @noDocuments.
  ///
  /// In en, this message translates to:
  /// **'No documents on file.'**
  String get noDocuments;

  /// No description provided for @expiresOn.
  ///
  /// In en, this message translates to:
  /// **'Expires: {date}'**
  String expiresOn(Object date);

  /// No description provided for @financeSummaryLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load finance summary.'**
  String get financeSummaryLoadFailed;

  /// No description provided for @payoutOnHold.
  ///
  /// In en, this message translates to:
  /// **'Payout on hold'**
  String get payoutOnHold;

  /// No description provided for @nextPayout.
  ///
  /// In en, this message translates to:
  /// **'Next payout: {date} ({schedule})'**
  String nextPayout(Object date, Object schedule);

  /// No description provided for @lastPayout.
  ///
  /// In en, this message translates to:
  /// **'Last payout: {date}'**
  String lastPayout(Object date);

  /// No description provided for @totalGmv.
  ///
  /// In en, this message translates to:
  /// **'Total GMV'**
  String get totalGmv;

  /// No description provided for @commissionPaid.
  ///
  /// In en, this message translates to:
  /// **'Commission paid'**
  String get commissionPaid;

  /// No description provided for @details.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get details;

  /// No description provided for @payouts.
  ///
  /// In en, this message translates to:
  /// **'Payouts'**
  String get payouts;

  /// No description provided for @transactions.
  ///
  /// In en, this message translates to:
  /// **'Transactions'**
  String get transactions;

  /// No description provided for @ledger.
  ///
  /// In en, this message translates to:
  /// **'Ledger'**
  String get ledger;

  /// No description provided for @commissionRates.
  ///
  /// In en, this message translates to:
  /// **'Commission rates'**
  String get commissionRates;

  /// No description provided for @salesReport.
  ///
  /// In en, this message translates to:
  /// **'Sales report'**
  String get salesReport;

  /// No description provided for @bankAccounts.
  ///
  /// In en, this message translates to:
  /// **'Bank accounts'**
  String get bankAccounts;

  /// No description provided for @payoutsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load payouts.'**
  String get payoutsLoadFailed;

  /// No description provided for @noPayouts.
  ///
  /// In en, this message translates to:
  /// **'No payouts yet.'**
  String get noPayouts;

  /// No description provided for @payout.
  ///
  /// In en, this message translates to:
  /// **'Payout'**
  String get payout;

  /// No description provided for @payoutLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load payout.'**
  String get payoutLoadFailed;

  /// No description provided for @referenceValue.
  ///
  /// In en, this message translates to:
  /// **'Ref: {ref}'**
  String referenceValue(Object ref);

  /// No description provided for @failedReason.
  ///
  /// In en, this message translates to:
  /// **'Failed: {reason}'**
  String failedReason(Object reason);

  /// No description provided for @deductions.
  ///
  /// In en, this message translates to:
  /// **'Deductions'**
  String get deductions;

  /// No description provided for @commission.
  ///
  /// In en, this message translates to:
  /// **'Commission'**
  String get commission;

  /// No description provided for @refunds.
  ///
  /// In en, this message translates to:
  /// **'Refunds'**
  String get refunds;

  /// No description provided for @chargebacks.
  ///
  /// In en, this message translates to:
  /// **'Chargebacks'**
  String get chargebacks;

  /// No description provided for @storageFees.
  ///
  /// In en, this message translates to:
  /// **'Storage fees'**
  String get storageFees;

  /// No description provided for @adFees.
  ///
  /// In en, this message translates to:
  /// **'Ad fees'**
  String get adFees;

  /// No description provided for @otherAdjustments.
  ///
  /// In en, this message translates to:
  /// **'Other adjustments'**
  String get otherAdjustments;

  /// No description provided for @grossSales.
  ///
  /// In en, this message translates to:
  /// **'Gross sales'**
  String get grossSales;

  /// No description provided for @netAmount.
  ///
  /// In en, this message translates to:
  /// **'Net amount'**
  String get netAmount;

  /// No description provided for @bankAccount.
  ///
  /// In en, this message translates to:
  /// **'Bank account'**
  String get bankAccount;

  /// No description provided for @subOrders.
  ///
  /// In en, this message translates to:
  /// **'Sub-orders'**
  String get subOrders;

  /// No description provided for @subOrderNumber.
  ///
  /// In en, this message translates to:
  /// **'Sub-order #{id}'**
  String subOrderNumber(Object id);

  /// No description provided for @transactionsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load transactions.'**
  String get transactionsLoadFailed;

  /// No description provided for @noTransactions.
  ///
  /// In en, this message translates to:
  /// **'No transactions yet.'**
  String get noTransactions;

  /// No description provided for @ledgerLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load ledger.'**
  String get ledgerLoadFailed;

  /// No description provided for @noLedgerEntries.
  ///
  /// In en, this message translates to:
  /// **'No ledger entries.'**
  String get noLedgerEntries;

  /// No description provided for @commissionRatesLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load commission rates.'**
  String get commissionRatesLoadFailed;

  /// No description provided for @noCommissionRules.
  ///
  /// In en, this message translates to:
  /// **'No commission rules configured.'**
  String get noCommissionRules;

  /// No description provided for @allCategories.
  ///
  /// In en, this message translates to:
  /// **'All Categories'**
  String get allCategories;

  /// No description provided for @scopeValue.
  ///
  /// In en, this message translates to:
  /// **'Scope: {scope}'**
  String scopeValue(Object scope);

  /// No description provided for @salesReportLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load sales report.'**
  String get salesReportLoadFailed;

  /// No description provided for @shippingChargedToCustomers.
  ///
  /// In en, this message translates to:
  /// **'Shipping charged to customers'**
  String get shippingChargedToCustomers;

  /// No description provided for @platformSubsidy.
  ///
  /// In en, this message translates to:
  /// **'Platform subsidy'**
  String get platformSubsidy;

  /// No description provided for @yourShippingContribution.
  ///
  /// In en, this message translates to:
  /// **'Your shipping contribution'**
  String get yourShippingContribution;

  /// No description provided for @shipments.
  ///
  /// In en, this message translates to:
  /// **'Shipments'**
  String get shipments;

  /// No description provided for @noShipmentsInPeriod.
  ///
  /// In en, this message translates to:
  /// **'No shipments in this period.'**
  String get noShipmentsInPeriod;

  /// No description provided for @yourContribution.
  ///
  /// In en, this message translates to:
  /// **'Your contribution: {amount}'**
  String yourContribution(Object amount);

  /// No description provided for @bankAccountsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load bank accounts.'**
  String get bankAccountsLoadFailed;

  /// No description provided for @noBankAccounts.
  ///
  /// In en, this message translates to:
  /// **'No bank accounts on file.'**
  String get noBankAccounts;

  /// No description provided for @statusValue.
  ///
  /// In en, this message translates to:
  /// **'Status: {status}'**
  String statusValue(Object status);

  /// No description provided for @searchSubOrder.
  ///
  /// In en, this message translates to:
  /// **'Search sub-order #'**
  String get searchSubOrder;

  /// No description provided for @allStatuses.
  ///
  /// In en, this message translates to:
  /// **'All statuses'**
  String get allStatuses;

  /// No description provided for @issuesOnly.
  ///
  /// In en, this message translates to:
  /// **'Issues only'**
  String get issuesOnly;

  /// No description provided for @ordersLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load orders.'**
  String get ordersLoadFailed;

  /// No description provided for @noOrdersFound.
  ///
  /// In en, this message translates to:
  /// **'No orders found.'**
  String get noOrdersFound;

  /// No description provided for @itemsCity.
  ///
  /// In en, this message translates to:
  /// **'{count} item(s) · {city}'**
  String itemsCity(Object count, Object city);

  /// No description provided for @slaBreached.
  ///
  /// In en, this message translates to:
  /// **'SLA breached'**
  String get slaBreached;

  /// No description provided for @orderLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load order.'**
  String get orderLoadFailed;

  /// No description provided for @orderNumber.
  ///
  /// In en, this message translates to:
  /// **'Order #{number}'**
  String orderNumber(Object number);

  /// No description provided for @placedAt.
  ///
  /// In en, this message translates to:
  /// **'Placed: {date}'**
  String placedAt(Object date);

  /// No description provided for @trackingValue.
  ///
  /// In en, this message translates to:
  /// **'Tracking: {number} ({carrier})'**
  String trackingValue(Object number, Object carrier);

  /// No description provided for @customer.
  ///
  /// In en, this message translates to:
  /// **'Customer'**
  String get customer;

  /// No description provided for @itemsCount.
  ///
  /// In en, this message translates to:
  /// **'Items ({count})'**
  String itemsCount(Object count);

  /// No description provided for @item.
  ///
  /// In en, this message translates to:
  /// **'Item'**
  String get item;

  /// No description provided for @qtySku.
  ///
  /// In en, this message translates to:
  /// **'Qty {qty} · SKU {sku}'**
  String qtySku(Object qty, Object sku);

  /// No description provided for @financials.
  ///
  /// In en, this message translates to:
  /// **'Financials'**
  String get financials;

  /// No description provided for @subtotal.
  ///
  /// In en, this message translates to:
  /// **'Subtotal'**
  String get subtotal;

  /// No description provided for @shipping.
  ///
  /// In en, this message translates to:
  /// **'Shipping'**
  String get shipping;

  /// No description provided for @tax.
  ///
  /// In en, this message translates to:
  /// **'Tax'**
  String get tax;

  /// No description provided for @platformCommission.
  ///
  /// In en, this message translates to:
  /// **'Platform commission'**
  String get platformCommission;

  /// No description provided for @gatewayFee.
  ///
  /// In en, this message translates to:
  /// **'Gateway fee'**
  String get gatewayFee;

  /// No description provided for @yourPayout.
  ///
  /// In en, this message translates to:
  /// **'Your payout'**
  String get yourPayout;

  /// No description provided for @tracking.
  ///
  /// In en, this message translates to:
  /// **'Tracking'**
  String get tracking;

  /// No description provided for @returnsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load returns.'**
  String get returnsLoadFailed;

  /// No description provided for @noReturnRequests.
  ///
  /// In en, this message translates to:
  /// **'No return requests.'**
  String get noReturnRequests;

  /// No description provided for @returnLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load return.'**
  String get returnLoadFailed;

  /// No description provided for @orderLabel.
  ///
  /// In en, this message translates to:
  /// **'Order {number}'**
  String orderLabel(Object number);

  /// No description provided for @reasonValue.
  ///
  /// In en, this message translates to:
  /// **'Reason: {reason}'**
  String reasonValue(Object reason);

  /// No description provided for @typeValue.
  ///
  /// In en, this message translates to:
  /// **'Type: {type}'**
  String typeValue(Object type);

  /// No description provided for @items.
  ///
  /// In en, this message translates to:
  /// **'Items'**
  String get items;

  /// No description provided for @conditionRestock.
  ///
  /// In en, this message translates to:
  /// **'Condition: {condition} · Restock: {restock}'**
  String conditionRestock(Object condition, Object restock);

  /// No description provided for @conversation.
  ///
  /// In en, this message translates to:
  /// **'Conversation'**
  String get conversation;

  /// No description provided for @message.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get message;

  /// No description provided for @warrantyClaims.
  ///
  /// In en, this message translates to:
  /// **'Warranty Claims'**
  String get warrantyClaims;

  /// No description provided for @warrantyClaimsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load warranty claims.'**
  String get warrantyClaimsLoadFailed;

  /// No description provided for @noWarrantyClaims.
  ///
  /// In en, this message translates to:
  /// **'No warranty claims.'**
  String get noWarrantyClaims;

  /// No description provided for @warrantyClaim.
  ///
  /// In en, this message translates to:
  /// **'Warranty Claim'**
  String get warrantyClaim;

  /// No description provided for @claimLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load claim.'**
  String get claimLoadFailed;

  /// No description provided for @customerValue.
  ///
  /// In en, this message translates to:
  /// **'Customer: {name}'**
  String customerValue(Object name);

  /// No description provided for @issueValue.
  ///
  /// In en, this message translates to:
  /// **'Issue: {issue}'**
  String issueValue(Object issue);

  /// No description provided for @resolutionValue.
  ///
  /// In en, this message translates to:
  /// **'Resolution: {notes}'**
  String resolutionValue(Object notes);

  /// No description provided for @searchListings.
  ///
  /// In en, this message translates to:
  /// **'Search listings'**
  String get searchListings;

  /// No description provided for @listingsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load listings.'**
  String get listingsLoadFailed;

  /// No description provided for @noListingsFound.
  ///
  /// In en, this message translates to:
  /// **'No listings found.'**
  String get noListingsFound;

  /// No description provided for @listing.
  ///
  /// In en, this message translates to:
  /// **'Listing'**
  String get listing;

  /// No description provided for @soldCount.
  ///
  /// In en, this message translates to:
  /// **'{count} sold'**
  String soldCount(Object count);

  /// No description provided for @listingLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load listing.'**
  String get listingLoadFailed;

  /// No description provided for @skuValue.
  ///
  /// In en, this message translates to:
  /// **'SKU: {sku}'**
  String skuValue(Object sku);

  /// No description provided for @conditionValue.
  ///
  /// In en, this message translates to:
  /// **'Condition: {condition}'**
  String conditionValue(Object condition);

  /// No description provided for @rejectionReason.
  ///
  /// In en, this message translates to:
  /// **'Rejection reason: {reason}'**
  String rejectionReason(Object reason);

  /// No description provided for @productQrCode.
  ///
  /// In en, this message translates to:
  /// **'Product QR Code'**
  String get productQrCode;

  /// No description provided for @productQrHint.
  ///
  /// In en, this message translates to:
  /// **'Share this product with customers.'**
  String get productQrHint;

  /// No description provided for @copyProductLink.
  ///
  /// In en, this message translates to:
  /// **'Copy product link'**
  String get copyProductLink;

  /// No description provided for @fulfillment.
  ///
  /// In en, this message translates to:
  /// **'Fulfillment'**
  String get fulfillment;

  /// No description provided for @fulfillmentModel.
  ///
  /// In en, this message translates to:
  /// **'Model: {model}'**
  String fulfillmentModel(Object model);

  /// No description provided for @vendorCoversDelivery.
  ///
  /// In en, this message translates to:
  /// **'Vendor covers delivery: {answer}'**
  String vendorCoversDelivery(Object answer);

  /// No description provided for @yes.
  ///
  /// In en, this message translates to:
  /// **'Yes'**
  String get yes;

  /// No description provided for @no.
  ///
  /// In en, this message translates to:
  /// **'No'**
  String get no;

  /// No description provided for @lowStockOnly.
  ///
  /// In en, this message translates to:
  /// **'Low stock only'**
  String get lowStockOnly;

  /// No description provided for @transfers.
  ///
  /// In en, this message translates to:
  /// **'Transfers'**
  String get transfers;

  /// No description provided for @inventoryLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load inventory.'**
  String get inventoryLoadFailed;

  /// No description provided for @noInventoryRecords.
  ///
  /// In en, this message translates to:
  /// **'No inventory records.'**
  String get noInventoryRecords;

  /// No description provided for @itemNumber.
  ///
  /// In en, this message translates to:
  /// **'Item #{id}'**
  String itemNumber(Object id);

  /// No description provided for @binValue.
  ///
  /// In en, this message translates to:
  /// **'{warehouse} · Bin {bin}'**
  String binValue(Object warehouse, Object bin);

  /// No description provided for @availableCount.
  ///
  /// In en, this message translates to:
  /// **'{count} available'**
  String availableCount(Object count);

  /// No description provided for @reservedCount.
  ///
  /// In en, this message translates to:
  /// **'{count} reserved'**
  String reservedCount(Object count);

  /// No description provided for @stockMovements.
  ///
  /// In en, this message translates to:
  /// **'Stock Movements'**
  String get stockMovements;

  /// No description provided for @movementsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load movements.'**
  String get movementsLoadFailed;

  /// No description provided for @noStockMovements.
  ///
  /// In en, this message translates to:
  /// **'No stock movements recorded.'**
  String get noStockMovements;

  /// No description provided for @inventoryTransfers.
  ///
  /// In en, this message translates to:
  /// **'Inventory Transfers'**
  String get inventoryTransfers;

  /// No description provided for @transfersLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load transfers.'**
  String get transfersLoadFailed;

  /// No description provided for @noInventoryTransfers.
  ///
  /// In en, this message translates to:
  /// **'No inventory transfers.'**
  String get noInventoryTransfers;

  /// No description provided for @transferLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load transfer.'**
  String get transferLoadFailed;

  /// No description provided for @carrierValue.
  ///
  /// In en, this message translates to:
  /// **'Carrier: {carrier}'**
  String carrierValue(Object carrier);

  /// No description provided for @trackingNumberValue.
  ///
  /// In en, this message translates to:
  /// **'Tracking: {number}'**
  String trackingNumberValue(Object number);

  /// No description provided for @expectedValue.
  ///
  /// In en, this message translates to:
  /// **'Expected: {date}'**
  String expectedValue(Object date);

  /// No description provided for @listingNumber.
  ///
  /// In en, this message translates to:
  /// **'Listing #{id}'**
  String listingNumber(Object id);

  /// No description provided for @warehousesLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load warehouses.'**
  String get warehousesLoadFailed;

  /// No description provided for @noWarehouses.
  ///
  /// In en, this message translates to:
  /// **'No warehouses assigned to your store.'**
  String get noWarehouses;

  /// No description provided for @myClassifieds.
  ///
  /// In en, this message translates to:
  /// **'My Classifieds'**
  String get myClassifieds;

  /// No description provided for @classifiedsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load classifieds.'**
  String get classifiedsLoadFailed;

  /// No description provided for @noClassifieds.
  ///
  /// In en, this message translates to:
  /// **'No classified listings.'**
  String get noClassifieds;

  /// No description provided for @viewsInquiries.
  ///
  /// In en, this message translates to:
  /// **'{views} views · {inquiries} inquiries'**
  String viewsInquiries(Object views, Object inquiries);

  /// No description provided for @classified.
  ///
  /// In en, this message translates to:
  /// **'Classified'**
  String get classified;

  /// No description provided for @inquiries.
  ///
  /// In en, this message translates to:
  /// **'Inquiries'**
  String get inquiries;

  /// No description provided for @classifiedLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load classified.'**
  String get classifiedLoadFailed;

  /// No description provided for @categoryValue.
  ///
  /// In en, this message translates to:
  /// **'Category: {name}'**
  String categoryValue(Object name);

  /// No description provided for @purposeSeller.
  ///
  /// In en, this message translates to:
  /// **'Purpose: {purpose} · Seller: {seller}'**
  String purposeSeller(Object purpose, Object seller);

  /// No description provided for @viewsCount.
  ///
  /// In en, this message translates to:
  /// **'{count} views'**
  String viewsCount(Object count);

  /// No description provided for @inquiriesCount.
  ///
  /// In en, this message translates to:
  /// **'{count} inquiries'**
  String inquiriesCount(Object count);

  /// No description provided for @inquiriesLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load inquiries.'**
  String get inquiriesLoadFailed;

  /// No description provided for @noInquiries.
  ///
  /// In en, this message translates to:
  /// **'No inquiries yet.'**
  String get noInquiries;

  /// No description provided for @performanceLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load performance.'**
  String get performanceLoadFailed;

  /// No description provided for @daysCount.
  ///
  /// In en, this message translates to:
  /// **'{count} days'**
  String daysCount(Object count);

  /// No description provided for @storeRating.
  ///
  /// In en, this message translates to:
  /// **'Store rating'**
  String get storeRating;

  /// No description provided for @totalReviews.
  ///
  /// In en, this message translates to:
  /// **'Total reviews'**
  String get totalReviews;

  /// No description provided for @slaCompliance.
  ///
  /// In en, this message translates to:
  /// **'SLA compliance'**
  String get slaCompliance;

  /// No description provided for @returnRate.
  ///
  /// In en, this message translates to:
  /// **'Return rate'**
  String get returnRate;

  /// No description provided for @periodComparison.
  ///
  /// In en, this message translates to:
  /// **'Period comparison'**
  String get periodComparison;

  /// No description provided for @ordersCount.
  ///
  /// In en, this message translates to:
  /// **'{count} orders'**
  String ordersCount(Object count);

  /// No description provided for @cancelRate.
  ///
  /// In en, this message translates to:
  /// **'Cancel {rate}%'**
  String cancelRate(Object rate);

  /// No description provided for @viewReviews.
  ///
  /// In en, this message translates to:
  /// **'View reviews'**
  String get viewReviews;

  /// No description provided for @reviews.
  ///
  /// In en, this message translates to:
  /// **'Reviews'**
  String get reviews;

  /// No description provided for @reviewsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load reviews.'**
  String get reviewsLoadFailed;

  /// No description provided for @noReviews.
  ///
  /// In en, this message translates to:
  /// **'No reviews yet.'**
  String get noReviews;

  /// No description provided for @notifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notifications;

  /// No description provided for @markAllRead.
  ///
  /// In en, this message translates to:
  /// **'Mark all read'**
  String get markAllRead;

  /// No description provided for @notificationsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load notifications.'**
  String get notificationsLoadFailed;

  /// No description provided for @noNotifications.
  ///
  /// In en, this message translates to:
  /// **'No notifications yet.'**
  String get noNotifications;

  /// No description provided for @notification.
  ///
  /// In en, this message translates to:
  /// **'Notification'**
  String get notification;

  /// No description provided for @cpTitle.
  ///
  /// In en, this message translates to:
  /// **'Campaign proposals'**
  String get cpTitle;

  /// No description provided for @cpShortTitle.
  ///
  /// In en, this message translates to:
  /// **'Campaigns'**
  String get cpShortTitle;

  /// No description provided for @cpNewProposal.
  ///
  /// In en, this message translates to:
  /// **'Propose a campaign'**
  String get cpNewProposal;

  /// No description provided for @cpEditProposal.
  ///
  /// In en, this message translates to:
  /// **'Edit proposal'**
  String get cpEditProposal;

  /// No description provided for @cpIntro.
  ///
  /// In en, this message translates to:
  /// **'Propose your own campaign to Nawy: choose the products, prices and dates, the fee you offer and whether you need a banner. Nawy reviews it and replies here.'**
  String get cpIntro;

  /// No description provided for @cpNone.
  ///
  /// In en, this message translates to:
  /// **'No proposals yet.'**
  String get cpNone;

  /// No description provided for @cpAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get cpAll;

  /// No description provided for @cpLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load proposals.'**
  String get cpLoadFailed;

  /// No description provided for @cpRetry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get cpRetry;

  /// No description provided for @cpStepType.
  ///
  /// In en, this message translates to:
  /// **'Type & dates'**
  String get cpStepType;

  /// No description provided for @cpStepProducts.
  ///
  /// In en, this message translates to:
  /// **'Products & prices'**
  String get cpStepProducts;

  /// No description provided for @cpStepFee.
  ///
  /// In en, this message translates to:
  /// **'Fee & banner'**
  String get cpStepFee;

  /// No description provided for @cpStepReview.
  ///
  /// In en, this message translates to:
  /// **'Review'**
  String get cpStepReview;

  /// No description provided for @cpNext.
  ///
  /// In en, this message translates to:
  /// **'Next'**
  String get cpNext;

  /// No description provided for @cpBack.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get cpBack;

  /// No description provided for @cpSaveDraft.
  ///
  /// In en, this message translates to:
  /// **'Save draft'**
  String get cpSaveDraft;

  /// No description provided for @cpSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit to Nawy'**
  String get cpSubmit;

  /// No description provided for @cpResubmit.
  ///
  /// In en, this message translates to:
  /// **'Edit & resubmit'**
  String get cpResubmit;

  /// No description provided for @cpWithdraw.
  ///
  /// In en, this message translates to:
  /// **'Withdraw'**
  String get cpWithdraw;

  /// No description provided for @cpWithdrawConfirm.
  ///
  /// In en, this message translates to:
  /// **'Withdraw this proposal? Nawy will stop reviewing it.'**
  String get cpWithdrawConfirm;

  /// No description provided for @cpCancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cpCancel;

  /// No description provided for @cpFieldTitle.
  ///
  /// In en, this message translates to:
  /// **'Campaign title'**
  String get cpFieldTitle;

  /// No description provided for @cpFieldType.
  ///
  /// In en, this message translates to:
  /// **'Campaign type'**
  String get cpFieldType;

  /// No description provided for @cpFieldStart.
  ///
  /// In en, this message translates to:
  /// **'Start date'**
  String get cpFieldStart;

  /// No description provided for @cpFieldDays.
  ///
  /// In en, this message translates to:
  /// **'Duration (days)'**
  String get cpFieldDays;

  /// No description provided for @cpDaysShort.
  ///
  /// In en, this message translates to:
  /// **'{n} days'**
  String cpDaysShort(Object n);

  /// No description provided for @cpFieldProducts.
  ///
  /// In en, this message translates to:
  /// **'Products'**
  String get cpFieldProducts;

  /// No description provided for @cpFieldProduct.
  ///
  /// In en, this message translates to:
  /// **'Listing'**
  String get cpFieldProduct;

  /// No description provided for @cpFieldDiscountType.
  ///
  /// In en, this message translates to:
  /// **'Discount'**
  String get cpFieldDiscountType;

  /// No description provided for @cpFieldDiscountValue.
  ///
  /// In en, this message translates to:
  /// **'Value'**
  String get cpFieldDiscountValue;

  /// No description provided for @cpFieldMaxQty.
  ///
  /// In en, this message translates to:
  /// **'Max units'**
  String get cpFieldMaxQty;

  /// No description provided for @cpAddProduct.
  ///
  /// In en, this message translates to:
  /// **'Add product'**
  String get cpAddProduct;

  /// No description provided for @cpRemove.
  ///
  /// In en, this message translates to:
  /// **'Remove'**
  String get cpRemove;

  /// No description provided for @cpNoListings.
  ///
  /// In en, this message translates to:
  /// **'You have no active listings in this country.'**
  String get cpNoListings;

  /// No description provided for @cpQuantityOfferIntro.
  ///
  /// In en, this message translates to:
  /// **'Listings with a quantity offer (buy more, save more) join with that offer automatically.'**
  String get cpQuantityOfferIntro;

  /// No description provided for @cpFieldFeeModel.
  ///
  /// In en, this message translates to:
  /// **'Fee you offer'**
  String get cpFieldFeeModel;

  /// No description provided for @cpFeeFixed.
  ///
  /// In en, this message translates to:
  /// **'Fixed amount'**
  String get cpFeeFixed;

  /// No description provided for @cpFeePercentOfSales.
  ///
  /// In en, this message translates to:
  /// **'% of campaign sales after discount'**
  String get cpFeePercentOfSales;

  /// No description provided for @cpFeeBoth.
  ///
  /// In en, this message translates to:
  /// **'Both'**
  String get cpFeeBoth;

  /// No description provided for @cpFieldFeeFixed.
  ///
  /// In en, this message translates to:
  /// **'Fixed amount'**
  String get cpFieldFeeFixed;

  /// No description provided for @cpFieldFeePercent.
  ///
  /// In en, this message translates to:
  /// **'% of sales'**
  String get cpFieldFeePercent;

  /// No description provided for @cpFieldNeedsBanner.
  ///
  /// In en, this message translates to:
  /// **'I need a banner for this campaign'**
  String get cpFieldNeedsBanner;

  /// No description provided for @cpFieldBannerPricing.
  ///
  /// In en, this message translates to:
  /// **'Banner pricing model'**
  String get cpFieldBannerPricing;

  /// No description provided for @cpFieldBannerPeriod.
  ///
  /// In en, this message translates to:
  /// **'Banner period'**
  String get cpFieldBannerPeriod;

  /// No description provided for @cpFieldBannerSlot.
  ///
  /// In en, this message translates to:
  /// **'Placement'**
  String get cpFieldBannerSlot;

  /// No description provided for @cpFieldBannerPlacement.
  ///
  /// In en, this message translates to:
  /// **'Placement notes'**
  String get cpFieldBannerPlacement;

  /// No description provided for @cpFieldNotes.
  ///
  /// In en, this message translates to:
  /// **'Notes for Nawy'**
  String get cpFieldNotes;

  /// No description provided for @cpRequired.
  ///
  /// In en, this message translates to:
  /// **'Required'**
  String get cpRequired;

  /// No description provided for @cpPickStart.
  ///
  /// In en, this message translates to:
  /// **'Pick a start date in the future'**
  String get cpPickStart;

  /// No description provided for @cpCampaignTypePriceDiscount.
  ///
  /// In en, this message translates to:
  /// **'Price discount'**
  String get cpCampaignTypePriceDiscount;

  /// No description provided for @cpCampaignTypeQuantityBundle.
  ///
  /// In en, this message translates to:
  /// **'Buy more, save more'**
  String get cpCampaignTypeQuantityBundle;

  /// No description provided for @cpCampaignTypeBoth.
  ///
  /// In en, this message translates to:
  /// **'Both'**
  String get cpCampaignTypeBoth;

  /// No description provided for @cpTypePriceDiscount.
  ///
  /// In en, this message translates to:
  /// **'Sellers submit a lower campaign price.'**
  String get cpTypePriceDiscount;

  /// No description provided for @cpTypeQuantityBundle.
  ///
  /// In en, this message translates to:
  /// **'Listings with quantity offers join automatically.'**
  String get cpTypeQuantityBundle;

  /// No description provided for @cpTypeBoth.
  ///
  /// In en, this message translates to:
  /// **'Campaign price, then the quantity offer on top.'**
  String get cpTypeBoth;

  /// No description provided for @cpBannerPricingFixedDaily.
  ///
  /// In en, this message translates to:
  /// **'Fixed daily'**
  String get cpBannerPricingFixedDaily;

  /// No description provided for @cpBannerPricingFixedWeekly.
  ///
  /// In en, this message translates to:
  /// **'Fixed weekly'**
  String get cpBannerPricingFixedWeekly;

  /// No description provided for @cpBannerPricingFixedMonthly.
  ///
  /// In en, this message translates to:
  /// **'Fixed monthly'**
  String get cpBannerPricingFixedMonthly;

  /// No description provided for @cpBannerPricingCpm.
  ///
  /// In en, this message translates to:
  /// **'CPM (per 1,000 views)'**
  String get cpBannerPricingCpm;

  /// No description provided for @cpBannerPricingCpc.
  ///
  /// In en, this message translates to:
  /// **'CPC (per click)'**
  String get cpBannerPricingCpc;

  /// No description provided for @cpBannerPeriodWeekly.
  ///
  /// In en, this message translates to:
  /// **'Weekly'**
  String get cpBannerPeriodWeekly;

  /// No description provided for @cpBannerPeriodMonthly.
  ///
  /// In en, this message translates to:
  /// **'Monthly'**
  String get cpBannerPeriodMonthly;

  /// No description provided for @cpBannerPeriodCampaign.
  ///
  /// In en, this message translates to:
  /// **'Whole campaign'**
  String get cpBannerPeriodCampaign;

  /// No description provided for @cpStatusDraft.
  ///
  /// In en, this message translates to:
  /// **'Draft'**
  String get cpStatusDraft;

  /// No description provided for @cpStatusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get cpStatusSubmitted;

  /// No description provided for @cpStatusUnderReview.
  ///
  /// In en, this message translates to:
  /// **'Under review'**
  String get cpStatusUnderReview;

  /// No description provided for @cpStatusChangesRequested.
  ///
  /// In en, this message translates to:
  /// **'Changes requested'**
  String get cpStatusChangesRequested;

  /// No description provided for @cpStatusAccepted.
  ///
  /// In en, this message translates to:
  /// **'Accepted'**
  String get cpStatusAccepted;

  /// No description provided for @cpStatusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get cpStatusRejected;

  /// No description provided for @cpStatusWithdrawn.
  ///
  /// In en, this message translates to:
  /// **'Withdrawn'**
  String get cpStatusWithdrawn;

  /// No description provided for @cpMessages.
  ///
  /// In en, this message translates to:
  /// **'Conversation'**
  String get cpMessages;

  /// No description provided for @cpReply.
  ///
  /// In en, this message translates to:
  /// **'Reply'**
  String get cpReply;

  /// No description provided for @cpSend.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get cpSend;

  /// No description provided for @cpNawy.
  ///
  /// In en, this message translates to:
  /// **'Nawy'**
  String get cpNawy;

  /// No description provided for @cpYou.
  ///
  /// In en, this message translates to:
  /// **'You'**
  String get cpYou;

  /// No description provided for @cpNoMessages.
  ///
  /// In en, this message translates to:
  /// **'No messages yet.'**
  String get cpNoMessages;

  /// No description provided for @cpAdminReply.
  ///
  /// In en, this message translates to:
  /// **'Nawy reply'**
  String get cpAdminReply;

  /// No description provided for @cpCampaignCreated.
  ///
  /// In en, this message translates to:
  /// **'Campaign created from this proposal'**
  String get cpCampaignCreated;

  /// No description provided for @cpFees.
  ///
  /// In en, this message translates to:
  /// **'Fees'**
  String get cpFees;

  /// No description provided for @cpFeeKindFixed.
  ///
  /// In en, this message translates to:
  /// **'Fixed fee'**
  String get cpFeeKindFixed;

  /// No description provided for @cpFeeKindPercent.
  ///
  /// In en, this message translates to:
  /// **'% of sales'**
  String get cpFeeKindPercent;

  /// No description provided for @cpFeeStatusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending (next statement)'**
  String get cpFeeStatusPending;

  /// No description provided for @cpFeeStatusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get cpFeeStatusPaid;

  /// No description provided for @cpFeeStatusVoided.
  ///
  /// In en, this message translates to:
  /// **'Voided'**
  String get cpFeeStatusVoided;

  /// No description provided for @cpCreatedAt.
  ///
  /// In en, this message translates to:
  /// **'Created'**
  String get cpCreatedAt;

  /// No description provided for @cpItemsCount.
  ///
  /// In en, this message translates to:
  /// **'{n} products'**
  String cpItemsCount(Object n);

  /// No description provided for @cpSaved.
  ///
  /// In en, this message translates to:
  /// **'Proposal saved.'**
  String get cpSaved;

  /// No description provided for @cpSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Proposal sent to Nawy.'**
  String get cpSubmitted;

  /// No description provided for @cpWithdrawn.
  ///
  /// In en, this message translates to:
  /// **'Proposal withdrawn.'**
  String get cpWithdrawn;

  /// No description provided for @cpMessageSent.
  ///
  /// In en, this message translates to:
  /// **'Message sent.'**
  String get cpMessageSent;

  /// No description provided for @cpGenericError.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get cpGenericError;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
    case 'en':
      return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
