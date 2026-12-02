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
  /// **'Delivery Agent'**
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

  /// No description provided for @submit.
  ///
  /// In en, this message translates to:
  /// **'Submit'**
  String get submit;

  /// No description provided for @send.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get send;

  /// No description provided for @callCustomer.
  ///
  /// In en, this message translates to:
  /// **'Call customer'**
  String get callCustomer;

  /// No description provided for @openInMaps.
  ///
  /// In en, this message translates to:
  /// **'Open in maps'**
  String get openInMaps;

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

  /// No description provided for @failedToLoad.
  ///
  /// In en, this message translates to:
  /// **'Failed to load.'**
  String get failedToLoad;

  /// No description provided for @justNow.
  ///
  /// In en, this message translates to:
  /// **'Just now'**
  String get justNow;

  /// No description provided for @minutesAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}m ago'**
  String minutesAgo(int n);

  /// No description provided for @hoursAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}h ago'**
  String hoursAgo(int n);

  /// No description provided for @daysAgo.
  ///
  /// In en, this message translates to:
  /// **'{n}d ago'**
  String daysAgo(int n);

  /// No description provided for @navHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get navHome;

  /// No description provided for @navDeliveries.
  ///
  /// In en, this message translates to:
  /// **'Deliveries'**
  String get navDeliveries;

  /// No description provided for @navEarnings.
  ///
  /// In en, this message translates to:
  /// **'Earnings'**
  String get navEarnings;

  /// No description provided for @navAlerts.
  ///
  /// In en, this message translates to:
  /// **'Alerts'**
  String get navAlerts;

  /// No description provided for @navProfile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get navProfile;

  /// No description provided for @loginSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in to manage your deliveries'**
  String get loginSubtitle;

  /// No description provided for @emailOrPhone.
  ///
  /// In en, this message translates to:
  /// **'Email or phone'**
  String get emailOrPhone;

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

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Logout'**
  String get logout;

  /// No description provided for @dashboardTitle.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get dashboardTitle;

  /// No description provided for @dashboardLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load dashboard.'**
  String get dashboardLoadFailed;

  /// No description provided for @earningsToday.
  ///
  /// In en, this message translates to:
  /// **'Earnings Today'**
  String get earningsToday;

  /// No description provided for @statCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statCompleted;

  /// No description provided for @statActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statActive;

  /// No description provided for @statFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get statFailed;

  /// No description provided for @pendingAssignments.
  ///
  /// In en, this message translates to:
  /// **'Pending assignments'**
  String get pendingAssignments;

  /// No description provided for @noPendingAssignments.
  ///
  /// In en, this message translates to:
  /// **'No pending assignments right now.'**
  String get noPendingAssignments;

  /// No description provided for @available.
  ///
  /// In en, this message translates to:
  /// **'Available'**
  String get available;

  /// No description provided for @onBreak.
  ///
  /// In en, this message translates to:
  /// **'On break'**
  String get onBreak;

  /// No description provided for @availabilityUpdateFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to update availability.'**
  String get availabilityUpdateFailed;

  /// No description provided for @zoneLabel.
  ///
  /// In en, this message translates to:
  /// **'Zone: {zone}'**
  String zoneLabel(String zone);

  /// No description provided for @startShift.
  ///
  /// In en, this message translates to:
  /// **'Start Shift'**
  String get startShift;

  /// No description provided for @endShift.
  ///
  /// In en, this message translates to:
  /// **'End Shift'**
  String get endShift;

  /// No description provided for @startShiftFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to start shift.'**
  String get startShiftFailed;

  /// No description provided for @endShiftFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to end shift.'**
  String get endShiftFailed;

  /// No description provided for @locationDeniedForever.
  ///
  /// In en, this message translates to:
  /// **'Location permission permanently denied. Enable it from app settings to go on shift.'**
  String get locationDeniedForever;

  /// No description provided for @locationRequired.
  ///
  /// In en, this message translates to:
  /// **'Location permission is required to go on shift.'**
  String get locationRequired;

  /// No description provided for @locationServicesDisabled.
  ///
  /// In en, this message translates to:
  /// **'Location services are disabled. Please enable GPS.'**
  String get locationServicesDisabled;

  /// No description provided for @locationUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Unable to read device location.'**
  String get locationUnavailable;

  /// No description provided for @deliveriesTitle.
  ///
  /// In en, this message translates to:
  /// **'Deliveries'**
  String get deliveriesTitle;

  /// No description provided for @tabActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get tabActive;

  /// No description provided for @tabCompletedToday.
  ///
  /// In en, this message translates to:
  /// **'Completed Today'**
  String get tabCompletedToday;

  /// No description provided for @assignmentsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load assignments.'**
  String get assignmentsLoadFailed;

  /// No description provided for @noActiveDeliveries.
  ///
  /// In en, this message translates to:
  /// **'No active deliveries.'**
  String get noActiveDeliveries;

  /// No description provided for @noCompletedToday.
  ///
  /// In en, this message translates to:
  /// **'No completed deliveries today.'**
  String get noCompletedToday;

  /// No description provided for @codLabel.
  ///
  /// In en, this message translates to:
  /// **'COD'**
  String get codLabel;

  /// No description provided for @codAmount.
  ///
  /// In en, this message translates to:
  /// **'COD {amount}'**
  String codAmount(String amount);

  /// No description provided for @deliveryDetailsTitle.
  ///
  /// In en, this message translates to:
  /// **'Delivery Details'**
  String get deliveryDetailsTitle;

  /// No description provided for @deliveryLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load delivery.'**
  String get deliveryLoadFailed;

  /// No description provided for @timelineAssigned.
  ///
  /// In en, this message translates to:
  /// **'Assigned'**
  String get timelineAssigned;

  /// No description provided for @timelineAccepted.
  ///
  /// In en, this message translates to:
  /// **'Accepted'**
  String get timelineAccepted;

  /// No description provided for @timelinePickedUp.
  ///
  /// In en, this message translates to:
  /// **'Picked up'**
  String get timelinePickedUp;

  /// No description provided for @timelineDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get timelineDelivered;

  /// No description provided for @timelineFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get timelineFailed;

  /// No description provided for @customer.
  ///
  /// In en, this message translates to:
  /// **'Customer'**
  String get customer;

  /// No description provided for @deliveryAddress.
  ///
  /// In en, this message translates to:
  /// **'Delivery Address'**
  String get deliveryAddress;

  /// No description provided for @landmark.
  ///
  /// In en, this message translates to:
  /// **'Landmark: {value}'**
  String landmark(String value);

  /// No description provided for @items.
  ///
  /// In en, this message translates to:
  /// **'Items'**
  String get items;

  /// No description provided for @itemQuantity.
  ///
  /// In en, this message translates to:
  /// **'{qty} × {name}'**
  String itemQuantity(int qty, String name);

  /// No description provided for @codToCollect.
  ///
  /// In en, this message translates to:
  /// **'COD to collect: {amount}'**
  String codToCollect(String amount);

  /// No description provided for @failureReasonValue.
  ///
  /// In en, this message translates to:
  /// **'Failure reason: {reason}'**
  String failureReasonValue(String reason);

  /// No description provided for @acceptDelivery.
  ///
  /// In en, this message translates to:
  /// **'Accept Delivery'**
  String get acceptDelivery;

  /// No description provided for @markPickedUp.
  ///
  /// In en, this message translates to:
  /// **'Mark as Picked Up'**
  String get markPickedUp;

  /// No description provided for @confirmDelivery.
  ///
  /// In en, this message translates to:
  /// **'Confirm Delivery'**
  String get confirmDelivery;

  /// No description provided for @markFailed.
  ///
  /// In en, this message translates to:
  /// **'Mark as Failed'**
  String get markFailed;

  /// No description provided for @proofPhotoRequired.
  ///
  /// In en, this message translates to:
  /// **'A delivery proof photo is required.'**
  String get proofPhotoRequired;

  /// No description provided for @failureCustomerNotAvailable.
  ///
  /// In en, this message translates to:
  /// **'Customer not available'**
  String get failureCustomerNotAvailable;

  /// No description provided for @failureCustomerRejected.
  ///
  /// In en, this message translates to:
  /// **'Customer rejected the order'**
  String get failureCustomerRejected;

  /// No description provided for @failureIncorrectAddress.
  ///
  /// In en, this message translates to:
  /// **'Incorrect address'**
  String get failureIncorrectAddress;

  /// No description provided for @failureCustomerUnreachable.
  ///
  /// In en, this message translates to:
  /// **'Customer unreachable'**
  String get failureCustomerUnreachable;

  /// No description provided for @failureUnableToLocate.
  ///
  /// In en, this message translates to:
  /// **'Unable to locate address'**
  String get failureUnableToLocate;

  /// No description provided for @failureOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get failureOther;

  /// No description provided for @codSheetTitle.
  ///
  /// In en, this message translates to:
  /// **'Collect Cash on Delivery'**
  String get codSheetTitle;

  /// No description provided for @codExpected.
  ///
  /// In en, this message translates to:
  /// **'Expected: {amount}'**
  String codExpected(String amount);

  /// No description provided for @amountCollected.
  ///
  /// In en, this message translates to:
  /// **'Amount collected'**
  String get amountCollected;

  /// No description provided for @amountDiffers.
  ///
  /// In en, this message translates to:
  /// **'Amount differs from expected — please explain.'**
  String get amountDiffers;

  /// No description provided for @discrepancyNote.
  ///
  /// In en, this message translates to:
  /// **'Discrepancy note'**
  String get discrepancyNote;

  /// No description provided for @confirmCollection.
  ///
  /// In en, this message translates to:
  /// **'Confirm Collection'**
  String get confirmCollection;

  /// No description provided for @failSheetTitle.
  ///
  /// In en, this message translates to:
  /// **'Mark Delivery as Failed'**
  String get failSheetTitle;

  /// No description provided for @reason.
  ///
  /// In en, this message translates to:
  /// **'Reason'**
  String get reason;

  /// No description provided for @customerRejectionReason.
  ///
  /// In en, this message translates to:
  /// **'Customer rejection reason'**
  String get customerRejectionReason;

  /// No description provided for @additionalNotesOptional.
  ///
  /// In en, this message translates to:
  /// **'Additional notes (optional)'**
  String get additionalNotesOptional;

  /// No description provided for @confirmFailure.
  ///
  /// In en, this message translates to:
  /// **'Confirm Failure'**
  String get confirmFailure;

  /// No description provided for @otpTitle.
  ///
  /// In en, this message translates to:
  /// **'Enter Delivery OTP'**
  String get otpTitle;

  /// No description provided for @otpSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Ask the customer for the 6-digit code sent to them.'**
  String get otpSubtitle;

  /// No description provided for @otpAttemptsRemaining.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 attempt remaining} other{{count} attempts remaining}}'**
  String otpAttemptsRemaining(int count);

  /// No description provided for @verifyAndConfirm.
  ///
  /// In en, this message translates to:
  /// **'Verify & Confirm'**
  String get verifyAndConfirm;

  /// No description provided for @earningsTitle.
  ///
  /// In en, this message translates to:
  /// **'Earnings'**
  String get earningsTitle;

  /// No description provided for @wallet.
  ///
  /// In en, this message translates to:
  /// **'Wallet'**
  String get wallet;

  /// No description provided for @codSettlements.
  ///
  /// In en, this message translates to:
  /// **'COD Settlements'**
  String get codSettlements;

  /// No description provided for @earningsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load earnings.'**
  String get earningsLoadFailed;

  /// No description provided for @today.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get today;

  /// No description provided for @noEarnings.
  ///
  /// In en, this message translates to:
  /// **'No earnings recorded yet.'**
  String get noEarnings;

  /// No description provided for @earningBaseFee.
  ///
  /// In en, this message translates to:
  /// **'Delivery fee'**
  String get earningBaseFee;

  /// No description provided for @earningCodHandling.
  ///
  /// In en, this message translates to:
  /// **'COD handling'**
  String get earningCodHandling;

  /// No description provided for @earningBonus.
  ///
  /// In en, this message translates to:
  /// **'Bonus'**
  String get earningBonus;

  /// No description provided for @earningTip.
  ///
  /// In en, this message translates to:
  /// **'Tip'**
  String get earningTip;

  /// No description provided for @earningPenalty.
  ///
  /// In en, this message translates to:
  /// **'Penalty'**
  String get earningPenalty;

  /// No description provided for @earningAdjustment.
  ///
  /// In en, this message translates to:
  /// **'Adjustment'**
  String get earningAdjustment;

  /// No description provided for @notificationsTitle.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notificationsTitle;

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

  /// No description provided for @notificationFallback.
  ///
  /// In en, this message translates to:
  /// **'Notification'**
  String get notificationFallback;

  /// No description provided for @walletLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load wallet.'**
  String get walletLoadFailed;

  /// No description provided for @balance.
  ///
  /// In en, this message translates to:
  /// **'Balance'**
  String get balance;

  /// No description provided for @pendingAmount.
  ///
  /// In en, this message translates to:
  /// **'Pending: {amount}'**
  String pendingAmount(String amount);

  /// No description provided for @walletFrozen.
  ///
  /// In en, this message translates to:
  /// **'Wallet is frozen — withdrawals unavailable.'**
  String get walletFrozen;

  /// No description provided for @requestWithdrawal.
  ///
  /// In en, this message translates to:
  /// **'Request Withdrawal'**
  String get requestWithdrawal;

  /// No description provided for @transactions.
  ///
  /// In en, this message translates to:
  /// **'Transactions'**
  String get transactions;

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

  /// No description provided for @amount.
  ///
  /// In en, this message translates to:
  /// **'Amount'**
  String get amount;

  /// No description provided for @enterValidAmount.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid amount'**
  String get enterValidAmount;

  /// No description provided for @bankName.
  ///
  /// In en, this message translates to:
  /// **'Bank name'**
  String get bankName;

  /// No description provided for @iban.
  ///
  /// In en, this message translates to:
  /// **'IBAN'**
  String get iban;

  /// No description provided for @submitRequest.
  ///
  /// In en, this message translates to:
  /// **'Submit Request'**
  String get submitRequest;

  /// No description provided for @withdrawalSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Withdrawal request submitted.'**
  String get withdrawalSubmitted;

  /// No description provided for @codCurrentUnsettled.
  ///
  /// In en, this message translates to:
  /// **'Current (unsettled)'**
  String get codCurrentUnsettled;

  /// No description provided for @codCollected.
  ///
  /// In en, this message translates to:
  /// **'COD collected'**
  String get codCollected;

  /// No description provided for @earningsOwed.
  ///
  /// In en, this message translates to:
  /// **'Earnings owed'**
  String get earningsOwed;

  /// No description provided for @netToRemit.
  ///
  /// In en, this message translates to:
  /// **'Net to remit'**
  String get netToRemit;

  /// No description provided for @settlementHistory.
  ///
  /// In en, this message translates to:
  /// **'Settlement history'**
  String get settlementHistory;

  /// No description provided for @noSettlements.
  ///
  /// In en, this message translates to:
  /// **'No settlements yet.'**
  String get noSettlements;

  /// No description provided for @netRemitted.
  ///
  /// In en, this message translates to:
  /// **'Net remitted'**
  String get netRemitted;

  /// No description provided for @settledOn.
  ///
  /// In en, this message translates to:
  /// **'Settled'**
  String get settledOn;

  /// No description provided for @profileTitle.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get profileTitle;

  /// No description provided for @profileLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load profile.'**
  String get profileLoadFailed;

  /// No description provided for @deliveriesCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 delivery} other{{count} deliveries}}'**
  String deliveriesCount(int count);

  /// No description provided for @documents.
  ///
  /// In en, this message translates to:
  /// **'Documents'**
  String get documents;

  /// No description provided for @changePassword.
  ///
  /// In en, this message translates to:
  /// **'Change Password'**
  String get changePassword;

  /// No description provided for @support.
  ///
  /// In en, this message translates to:
  /// **'Support'**
  String get support;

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

  /// No description provided for @vehicleMotorcycle.
  ///
  /// In en, this message translates to:
  /// **'Motorcycle'**
  String get vehicleMotorcycle;

  /// No description provided for @vehicleCar.
  ///
  /// In en, this message translates to:
  /// **'Car'**
  String get vehicleCar;

  /// No description provided for @vehicleVan.
  ///
  /// In en, this message translates to:
  /// **'Van'**
  String get vehicleVan;

  /// No description provided for @vehicleBicycle.
  ///
  /// In en, this message translates to:
  /// **'Bicycle'**
  String get vehicleBicycle;

  /// No description provided for @documentsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load documents.'**
  String get documentsLoadFailed;

  /// No description provided for @noDocuments.
  ///
  /// In en, this message translates to:
  /// **'No documents yet.'**
  String get noDocuments;

  /// No description provided for @documentSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Document submitted for review.'**
  String get documentSubmitted;

  /// No description provided for @reupload.
  ///
  /// In en, this message translates to:
  /// **'Re-upload'**
  String get reupload;

  /// No description provided for @docNationalId.
  ///
  /// In en, this message translates to:
  /// **'National ID'**
  String get docNationalId;

  /// No description provided for @docDrivingLicense.
  ///
  /// In en, this message translates to:
  /// **'Driving license'**
  String get docDrivingLicense;

  /// No description provided for @docVehicleRegistration.
  ///
  /// In en, this message translates to:
  /// **'Vehicle registration'**
  String get docVehicleRegistration;

  /// No description provided for @docInsurance.
  ///
  /// In en, this message translates to:
  /// **'Insurance'**
  String get docInsurance;

  /// No description provided for @docProfilePhoto.
  ///
  /// In en, this message translates to:
  /// **'Profile photo'**
  String get docProfilePhoto;

  /// No description provided for @currentPassword.
  ///
  /// In en, this message translates to:
  /// **'Current password'**
  String get currentPassword;

  /// No description provided for @newPassword.
  ///
  /// In en, this message translates to:
  /// **'New password'**
  String get newPassword;

  /// No description provided for @confirmNewPassword.
  ///
  /// In en, this message translates to:
  /// **'Confirm new password'**
  String get confirmNewPassword;

  /// No description provided for @minChars.
  ///
  /// In en, this message translates to:
  /// **'Minimum {n} characters'**
  String minChars(int n);

  /// No description provided for @passwordsDoNotMatch.
  ///
  /// In en, this message translates to:
  /// **'Passwords do not match'**
  String get passwordsDoNotMatch;

  /// No description provided for @updatePassword.
  ///
  /// In en, this message translates to:
  /// **'Update Password'**
  String get updatePassword;

  /// No description provided for @passwordUpdated.
  ///
  /// In en, this message translates to:
  /// **'Password updated.'**
  String get passwordUpdated;

  /// No description provided for @supportTitle.
  ///
  /// In en, this message translates to:
  /// **'Support'**
  String get supportTitle;

  /// No description provided for @ticketsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load tickets.'**
  String get ticketsLoadFailed;

  /// No description provided for @noTickets.
  ///
  /// In en, this message translates to:
  /// **'No support tickets yet.'**
  String get noTickets;

  /// No description provided for @newTicketTitle.
  ///
  /// In en, this message translates to:
  /// **'New Support Ticket'**
  String get newTicketTitle;

  /// No description provided for @newTicket.
  ///
  /// In en, this message translates to:
  /// **'New ticket'**
  String get newTicket;

  /// No description provided for @category.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get category;

  /// No description provided for @priority.
  ///
  /// In en, this message translates to:
  /// **'Priority'**
  String get priority;

  /// No description provided for @subject.
  ///
  /// In en, this message translates to:
  /// **'Subject'**
  String get subject;

  /// No description provided for @message.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get message;

  /// No description provided for @submitTicket.
  ///
  /// In en, this message translates to:
  /// **'Submit Ticket'**
  String get submitTicket;

  /// No description provided for @catOrderIssue.
  ///
  /// In en, this message translates to:
  /// **'Order issue'**
  String get catOrderIssue;

  /// No description provided for @catPaymentIssue.
  ///
  /// In en, this message translates to:
  /// **'Payment issue'**
  String get catPaymentIssue;

  /// No description provided for @catAccount.
  ///
  /// In en, this message translates to:
  /// **'Account'**
  String get catAccount;

  /// No description provided for @catTechnical.
  ///
  /// In en, this message translates to:
  /// **'Technical'**
  String get catTechnical;

  /// No description provided for @catProductInquiry.
  ///
  /// In en, this message translates to:
  /// **'Product inquiry'**
  String get catProductInquiry;

  /// No description provided for @catPolicy.
  ///
  /// In en, this message translates to:
  /// **'Policy'**
  String get catPolicy;

  /// No description provided for @catPayout.
  ///
  /// In en, this message translates to:
  /// **'Payout'**
  String get catPayout;

  /// No description provided for @catCatalog.
  ///
  /// In en, this message translates to:
  /// **'Catalog'**
  String get catCatalog;

  /// No description provided for @catOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get catOther;

  /// No description provided for @priorityLow.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get priorityLow;

  /// No description provided for @priorityNormal.
  ///
  /// In en, this message translates to:
  /// **'Normal'**
  String get priorityNormal;

  /// No description provided for @priorityHigh.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get priorityHigh;

  /// No description provided for @priorityUrgent.
  ///
  /// In en, this message translates to:
  /// **'Urgent'**
  String get priorityUrgent;

  /// No description provided for @ticketLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load ticket.'**
  String get ticketLoadFailed;

  /// No description provided for @ticketMeta.
  ///
  /// In en, this message translates to:
  /// **'Category: {category} · Priority: {priority}'**
  String ticketMeta(String category, String priority);

  /// No description provided for @rateThisTicket.
  ///
  /// In en, this message translates to:
  /// **'Rate this ticket'**
  String get rateThisTicket;

  /// No description provided for @rateDialogTitle.
  ///
  /// In en, this message translates to:
  /// **'Rate this support experience'**
  String get rateDialogTitle;

  /// No description provided for @commentOptional.
  ///
  /// In en, this message translates to:
  /// **'Comment (optional)'**
  String get commentOptional;

  /// No description provided for @typeMessage.
  ///
  /// In en, this message translates to:
  /// **'Type a message...'**
  String get typeMessage;

  /// No description provided for @statusAssigned.
  ///
  /// In en, this message translates to:
  /// **'Assigned'**
  String get statusAssigned;

  /// No description provided for @statusAccepted.
  ///
  /// In en, this message translates to:
  /// **'Accepted'**
  String get statusAccepted;

  /// No description provided for @statusPickedUp.
  ///
  /// In en, this message translates to:
  /// **'Picked Up'**
  String get statusPickedUp;

  /// No description provided for @statusDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get statusDelivered;

  /// No description provided for @statusFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get statusFailed;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusOnShift.
  ///
  /// In en, this message translates to:
  /// **'On Shift'**
  String get statusOnShift;

  /// No description provided for @statusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statusActive;

  /// No description provided for @statusInactive.
  ///
  /// In en, this message translates to:
  /// **'Inactive'**
  String get statusInactive;

  /// No description provided for @statusSuspended.
  ///
  /// In en, this message translates to:
  /// **'Suspended'**
  String get statusSuspended;

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusPending;

  /// No description provided for @statusSettled.
  ///
  /// In en, this message translates to:
  /// **'Settled'**
  String get statusSettled;

  /// No description provided for @statusDisputed.
  ///
  /// In en, this message translates to:
  /// **'Disputed'**
  String get statusDisputed;

  /// No description provided for @statusOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get statusOpen;

  /// No description provided for @statusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get statusInProgress;

  /// No description provided for @statusWaitingCustomer.
  ///
  /// In en, this message translates to:
  /// **'Awaiting Reply'**
  String get statusWaitingCustomer;

  /// No description provided for @statusResolved.
  ///
  /// In en, this message translates to:
  /// **'Resolved'**
  String get statusResolved;

  /// No description provided for @statusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get statusClosed;

  /// No description provided for @statusVerified.
  ///
  /// In en, this message translates to:
  /// **'Verified'**
  String get statusVerified;

  /// No description provided for @statusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get statusRejected;

  /// No description provided for @statusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get statusExpired;

  /// No description provided for @statusScheduled.
  ///
  /// In en, this message translates to:
  /// **'Scheduled'**
  String get statusScheduled;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusNoShow.
  ///
  /// In en, this message translates to:
  /// **'No Show'**
  String get statusNoShow;

  /// No description provided for @statusCredit.
  ///
  /// In en, this message translates to:
  /// **'Credit'**
  String get statusCredit;

  /// No description provided for @statusDebit.
  ///
  /// In en, this message translates to:
  /// **'Debit'**
  String get statusDebit;

  /// No description provided for @statusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get statusPaid;

  /// No description provided for @statusApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get statusApproved;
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
