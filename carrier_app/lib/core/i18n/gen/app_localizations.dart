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
  /// **'Carrier Portal'**
  String get appTitle;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @delete.
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get delete;

  /// No description provided for @required.
  ///
  /// In en, this message translates to:
  /// **'Required'**
  String get required;

  /// No description provided for @minChars8.
  ///
  /// In en, this message translates to:
  /// **'Min 8 characters'**
  String get minChars8;

  /// No description provided for @unassigned.
  ///
  /// In en, this message translates to:
  /// **'Unassigned'**
  String get unassigned;

  /// No description provided for @all.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get all;

  /// No description provided for @somethingWentWrong.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong.'**
  String get somethingWentWrong;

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

  /// No description provided for @noPermission.
  ///
  /// In en, this message translates to:
  /// **'You don\'t have permission to access that page.'**
  String get noPermission;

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

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Log out'**
  String get logout;

  /// No description provided for @justNow.
  ///
  /// In en, this message translates to:
  /// **'Just now'**
  String get justNow;

  /// No description provided for @minutesAgo.
  ///
  /// In en, this message translates to:
  /// **'{count}m ago'**
  String minutesAgo(int count);

  /// No description provided for @hoursAgo.
  ///
  /// In en, this message translates to:
  /// **'{count}h ago'**
  String hoursAgo(int count);

  /// No description provided for @daysAgo.
  ///
  /// In en, this message translates to:
  /// **'{count}d ago'**
  String daysAgo(int count);

  /// No description provided for @navHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get navHome;

  /// No description provided for @navAgents.
  ///
  /// In en, this message translates to:
  /// **'Agents'**
  String get navAgents;

  /// No description provided for @navOrders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get navOrders;

  /// No description provided for @navReports.
  ///
  /// In en, this message translates to:
  /// **'Reports'**
  String get navReports;

  /// No description provided for @navAlerts.
  ///
  /// In en, this message translates to:
  /// **'Alerts'**
  String get navAlerts;

  /// No description provided for @loginSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in to manage your delivery operations'**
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

  /// No description provided for @invalidCredentials.
  ///
  /// In en, this message translates to:
  /// **'Invalid credentials.'**
  String get invalidCredentials;

  /// No description provided for @loginFailed.
  ///
  /// In en, this message translates to:
  /// **'Login failed. Please try again.'**
  String get loginFailed;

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

  /// No description provided for @statTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get statTotal;

  /// No description provided for @statOnShift.
  ///
  /// In en, this message translates to:
  /// **'On Shift'**
  String get statOnShift;

  /// No description provided for @statAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available'**
  String get statAvailable;

  /// No description provided for @todaysAssignments.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Assignments'**
  String get todaysAssignments;

  /// No description provided for @statCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statCompleted;

  /// No description provided for @statInTransit.
  ///
  /// In en, this message translates to:
  /// **'In Transit'**
  String get statInTransit;

  /// No description provided for @statFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get statFailed;

  /// No description provided for @statDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get statDelivered;

  /// No description provided for @quickActions.
  ///
  /// In en, this message translates to:
  /// **'Quick Actions'**
  String get quickActions;

  /// No description provided for @recentAssignments.
  ///
  /// In en, this message translates to:
  /// **'Recent Assignments'**
  String get recentAssignments;

  /// No description provided for @noRecentAssignments.
  ///
  /// In en, this message translates to:
  /// **'No recent assignments.'**
  String get noRecentAssignments;

  /// No description provided for @unassignedShipments.
  ///
  /// In en, this message translates to:
  /// **'Unassigned Shipments'**
  String get unassignedShipments;

  /// No description provided for @manageAgents.
  ///
  /// In en, this message translates to:
  /// **'Manage Agents'**
  String get manageAgents;

  /// No description provided for @supervisors.
  ///
  /// In en, this message translates to:
  /// **'Supervisors'**
  String get supervisors;

  /// No description provided for @agentDetails.
  ///
  /// In en, this message translates to:
  /// **'Agent Details'**
  String get agentDetails;

  /// No description provided for @agentLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load agent.'**
  String get agentLoadFailed;

  /// No description provided for @editAgentTooltip.
  ///
  /// In en, this message translates to:
  /// **'Edit'**
  String get editAgentTooltip;

  /// No description provided for @deliveriesCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 delivery} other{{count} deliveries}}'**
  String deliveriesCount(int count);

  /// No description provided for @zone.
  ///
  /// In en, this message translates to:
  /// **'Zone'**
  String get zone;

  /// No description provided for @changeZone.
  ///
  /// In en, this message translates to:
  /// **'Change Zone'**
  String get changeZone;

  /// No description provided for @emergencyContact.
  ///
  /// In en, this message translates to:
  /// **'Emergency Contact'**
  String get emergencyContact;

  /// No description provided for @resetPassword.
  ///
  /// In en, this message translates to:
  /// **'Reset Password'**
  String get resetPassword;

  /// No description provided for @activateAgent.
  ///
  /// In en, this message translates to:
  /// **'Activate Agent'**
  String get activateAgent;

  /// No description provided for @suspendAgent.
  ///
  /// In en, this message translates to:
  /// **'Suspend Agent'**
  String get suspendAgent;

  /// No description provided for @newPasswordMin8.
  ///
  /// In en, this message translates to:
  /// **'New password (min 8 characters)'**
  String get newPasswordMin8;

  /// No description provided for @passwordResetDone.
  ///
  /// In en, this message translates to:
  /// **'Password reset.'**
  String get passwordResetDone;

  /// No description provided for @reset.
  ///
  /// In en, this message translates to:
  /// **'Reset'**
  String get reset;

  /// No description provided for @zonesLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load zones.'**
  String get zonesLoadFailed;

  /// No description provided for @atCapacity.
  ///
  /// In en, this message translates to:
  /// **'At capacity'**
  String get atCapacity;

  /// No description provided for @editAgent.
  ///
  /// In en, this message translates to:
  /// **'Edit Agent'**
  String get editAgent;

  /// No description provided for @newAgent.
  ///
  /// In en, this message translates to:
  /// **'New Agent'**
  String get newAgent;

  /// No description provided for @agentSaveFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to save agent.'**
  String get agentSaveFailed;

  /// No description provided for @name.
  ///
  /// In en, this message translates to:
  /// **'Name'**
  String get name;

  /// No description provided for @phone.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get phone;

  /// No description provided for @newPasswordOptional.
  ///
  /// In en, this message translates to:
  /// **'New password (optional)'**
  String get newPasswordOptional;

  /// No description provided for @vehicleType.
  ///
  /// In en, this message translates to:
  /// **'Vehicle type'**
  String get vehicleType;

  /// No description provided for @vehiclePlateOptional.
  ///
  /// In en, this message translates to:
  /// **'Vehicle plate (optional)'**
  String get vehiclePlateOptional;

  /// No description provided for @zoneOptional.
  ///
  /// In en, this message translates to:
  /// **'Zone (optional)'**
  String get zoneOptional;

  /// No description provided for @nationalIdOptional.
  ///
  /// In en, this message translates to:
  /// **'National ID (optional)'**
  String get nationalIdOptional;

  /// No description provided for @emergencyNameOptional.
  ///
  /// In en, this message translates to:
  /// **'Emergency contact name (optional)'**
  String get emergencyNameOptional;

  /// No description provided for @emergencyPhoneOptional.
  ///
  /// In en, this message translates to:
  /// **'Emergency contact phone (optional)'**
  String get emergencyPhoneOptional;

  /// No description provided for @saveChanges.
  ///
  /// In en, this message translates to:
  /// **'Save Changes'**
  String get saveChanges;

  /// No description provided for @createAgent.
  ///
  /// In en, this message translates to:
  /// **'Create Agent'**
  String get createAgent;

  /// No description provided for @addAgent.
  ///
  /// In en, this message translates to:
  /// **'Add agent'**
  String get addAgent;

  /// No description provided for @searchAgentsHint.
  ///
  /// In en, this message translates to:
  /// **'Search by name or email'**
  String get searchAgentsHint;

  /// No description provided for @agentsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load agents.'**
  String get agentsLoadFailed;

  /// No description provided for @noAgentsFound.
  ///
  /// In en, this message translates to:
  /// **'No agents found.'**
  String get noAgentsFound;

  /// No description provided for @zoneLabel.
  ///
  /// In en, this message translates to:
  /// **'Zone: {name}'**
  String zoneLabel(String name);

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

  /// No description provided for @assignmentDetails.
  ///
  /// In en, this message translates to:
  /// **'Assignment Details'**
  String get assignmentDetails;

  /// No description provided for @assignmentLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load assignment.'**
  String get assignmentLoadFailed;

  /// No description provided for @trackingLabel.
  ///
  /// In en, this message translates to:
  /// **'Tracking: {number}'**
  String trackingLabel(String number);

  /// No description provided for @agent.
  ///
  /// In en, this message translates to:
  /// **'Agent'**
  String get agent;

  /// No description provided for @timeline.
  ///
  /// In en, this message translates to:
  /// **'Timeline'**
  String get timeline;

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

  /// No description provided for @trackingEvents.
  ///
  /// In en, this message translates to:
  /// **'Tracking Events'**
  String get trackingEvents;

  /// No description provided for @codCollected.
  ///
  /// In en, this message translates to:
  /// **'COD collected: {amount}'**
  String codCollected(String amount);

  /// No description provided for @deliveryOtp.
  ///
  /// In en, this message translates to:
  /// **'Delivery OTP: {otp}'**
  String deliveryOtp(String otp);

  /// No description provided for @reassignAgent.
  ///
  /// In en, this message translates to:
  /// **'Reassign Agent'**
  String get reassignAgent;

  /// No description provided for @noOtherAgents.
  ///
  /// In en, this message translates to:
  /// **'No other active agents available.'**
  String get noOtherAgents;

  /// No description provided for @newAgentLabel.
  ///
  /// In en, this message translates to:
  /// **'New agent'**
  String get newAgentLabel;

  /// No description provided for @assignmentReassigned.
  ///
  /// In en, this message translates to:
  /// **'Assignment reassigned.'**
  String get assignmentReassigned;

  /// No description provided for @reassignFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to reassign.'**
  String get reassignFailed;

  /// No description provided for @reassign.
  ///
  /// In en, this message translates to:
  /// **'Reassign'**
  String get reassign;

  /// No description provided for @ordersLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load orders.'**
  String get ordersLoadFailed;

  /// No description provided for @noAssignmentsFound.
  ///
  /// In en, this message translates to:
  /// **'No assignments found.'**
  String get noAssignmentsFound;

  /// No description provided for @unassignedLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load unassigned shipments.'**
  String get unassignedLoadFailed;

  /// No description provided for @noUnassignedShipments.
  ///
  /// In en, this message translates to:
  /// **'No unassigned shipments.'**
  String get noUnassignedShipments;

  /// No description provided for @assign.
  ///
  /// In en, this message translates to:
  /// **'Assign'**
  String get assign;

  /// No description provided for @assignShipment.
  ///
  /// In en, this message translates to:
  /// **'Assign {number}'**
  String assignShipment(String number);

  /// No description provided for @assignFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to assign shipment.'**
  String get assignFailed;

  /// No description provided for @noActiveAgents.
  ///
  /// In en, this message translates to:
  /// **'No active agents available.'**
  String get noActiveAgents;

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

  /// No description provided for @tabOrders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get tabOrders;

  /// No description provided for @tabEarnings.
  ///
  /// In en, this message translates to:
  /// **'Earnings'**
  String get tabEarnings;

  /// No description provided for @tabPayouts.
  ///
  /// In en, this message translates to:
  /// **'Payouts'**
  String get tabPayouts;

  /// No description provided for @tabCodSettlements.
  ///
  /// In en, this message translates to:
  /// **'COD Settlements'**
  String get tabCodSettlements;

  /// No description provided for @tabPerformance.
  ///
  /// In en, this message translates to:
  /// **'Performance'**
  String get tabPerformance;

  /// No description provided for @tabClaims.
  ///
  /// In en, this message translates to:
  /// **'Claims'**
  String get tabClaims;

  /// No description provided for @claimDetails.
  ///
  /// In en, this message translates to:
  /// **'Claim Details'**
  String get claimDetails;

  /// No description provided for @claimLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load claim.'**
  String get claimLoadFailed;

  /// No description provided for @claimTypeLabel.
  ///
  /// In en, this message translates to:
  /// **'Type: {type}'**
  String claimTypeLabel(String type);

  /// No description provided for @agentLabel.
  ///
  /// In en, this message translates to:
  /// **'Agent: {name}'**
  String agentLabel(String name);

  /// No description provided for @createdLabel.
  ///
  /// In en, this message translates to:
  /// **'Created: {date}'**
  String createdLabel(String date);

  /// No description provided for @amounts.
  ///
  /// In en, this message translates to:
  /// **'Amounts'**
  String get amounts;

  /// No description provided for @claimedLabel.
  ///
  /// In en, this message translates to:
  /// **'Claimed: {amount}'**
  String claimedLabel(String amount);

  /// No description provided for @compensatedLabel.
  ///
  /// In en, this message translates to:
  /// **'Compensated: {amount}'**
  String compensatedLabel(String amount);

  /// No description provided for @description.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get description;

  /// No description provided for @resolution.
  ///
  /// In en, this message translates to:
  /// **'Resolution'**
  String get resolution;

  /// No description provided for @resolvedLabel.
  ///
  /// In en, this message translates to:
  /// **'Resolved: {date}'**
  String resolvedLabel(String date);

  /// No description provided for @claimsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load claims.'**
  String get claimsLoadFailed;

  /// No description provided for @noClaimsFound.
  ///
  /// In en, this message translates to:
  /// **'No claims found.'**
  String get noClaimsFound;

  /// No description provided for @codReportLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load COD settlements report.'**
  String get codReportLoadFailed;

  /// No description provided for @pendingCash.
  ///
  /// In en, this message translates to:
  /// **'Pending Cash'**
  String get pendingCash;

  /// No description provided for @settledMonth.
  ///
  /// In en, this message translates to:
  /// **'Settled (Month)'**
  String get settledMonth;

  /// No description provided for @disputed.
  ///
  /// In en, this message translates to:
  /// **'Disputed'**
  String get disputed;

  /// No description provided for @discrepancies.
  ///
  /// In en, this message translates to:
  /// **'Discrepancies'**
  String get discrepancies;

  /// No description provided for @noCodSettlements.
  ///
  /// In en, this message translates to:
  /// **'No COD settlements found.'**
  String get noCodSettlements;

  /// No description provided for @colAgent.
  ///
  /// In en, this message translates to:
  /// **'Agent'**
  String get colAgent;

  /// No description provided for @colPeriod.
  ///
  /// In en, this message translates to:
  /// **'Period'**
  String get colPeriod;

  /// No description provided for @colCollected.
  ///
  /// In en, this message translates to:
  /// **'Collected'**
  String get colCollected;

  /// No description provided for @colNetToRemit.
  ///
  /// In en, this message translates to:
  /// **'Net to Remit'**
  String get colNetToRemit;

  /// No description provided for @colStatus.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get colStatus;

  /// No description provided for @earningsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load earnings report.'**
  String get earningsLoadFailed;

  /// No description provided for @totalGross.
  ///
  /// In en, this message translates to:
  /// **'Total Gross'**
  String get totalGross;

  /// No description provided for @statPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statPending;

  /// No description provided for @statPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get statPaid;

  /// No description provided for @byAgent.
  ///
  /// In en, this message translates to:
  /// **'By Agent'**
  String get byAgent;

  /// No description provided for @noEarnings.
  ///
  /// In en, this message translates to:
  /// **'No earnings recorded.'**
  String get noEarnings;

  /// No description provided for @colBaseFee.
  ///
  /// In en, this message translates to:
  /// **'Base Fee'**
  String get colBaseFee;

  /// No description provided for @colCodHandling.
  ///
  /// In en, this message translates to:
  /// **'COD Handling'**
  String get colCodHandling;

  /// No description provided for @colBonus.
  ///
  /// In en, this message translates to:
  /// **'Bonus'**
  String get colBonus;

  /// No description provided for @colTip.
  ///
  /// In en, this message translates to:
  /// **'Tip'**
  String get colTip;

  /// No description provided for @colDeductions.
  ///
  /// In en, this message translates to:
  /// **'Deductions'**
  String get colDeductions;

  /// No description provided for @colTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get colTotal;

  /// No description provided for @ordersReportLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load orders report.'**
  String get ordersReportLoadFailed;

  /// No description provided for @codUnremitted.
  ///
  /// In en, this message translates to:
  /// **'COD Unremitted'**
  String get codUnremitted;

  /// No description provided for @shippingRevenue.
  ///
  /// In en, this message translates to:
  /// **'Shipping Revenue'**
  String get shippingRevenue;

  /// No description provided for @noOrdersFound.
  ///
  /// In en, this message translates to:
  /// **'No orders found.'**
  String get noOrdersFound;

  /// No description provided for @colOrder.
  ///
  /// In en, this message translates to:
  /// **'Order'**
  String get colOrder;

  /// No description provided for @colPayment.
  ///
  /// In en, this message translates to:
  /// **'Payment'**
  String get colPayment;

  /// No description provided for @colShippingCost.
  ///
  /// In en, this message translates to:
  /// **'Shipping Cost'**
  String get colShippingCost;

  /// No description provided for @payoutsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load payouts report.'**
  String get payoutsLoadFailed;

  /// No description provided for @totalNetPaid.
  ///
  /// In en, this message translates to:
  /// **'Total Net Paid'**
  String get totalNetPaid;

  /// No description provided for @pendingCount.
  ///
  /// In en, this message translates to:
  /// **'Pending Count'**
  String get pendingCount;

  /// No description provided for @noPayouts.
  ///
  /// In en, this message translates to:
  /// **'No payouts found.'**
  String get noPayouts;

  /// No description provided for @colPayoutNumber.
  ///
  /// In en, this message translates to:
  /// **'Payout #'**
  String get colPayoutNumber;

  /// No description provided for @colDeliveries.
  ///
  /// In en, this message translates to:
  /// **'Deliveries'**
  String get colDeliveries;

  /// No description provided for @colNetAmount.
  ///
  /// In en, this message translates to:
  /// **'Net Amount'**
  String get colNetAmount;

  /// No description provided for @performanceLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load performance report.'**
  String get performanceLoadFailed;

  /// No description provided for @trendLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load trend.'**
  String get trendLoadFailed;

  /// No description provided for @ratingTrend.
  ///
  /// In en, this message translates to:
  /// **'Rating Trend'**
  String get ratingTrend;

  /// No description provided for @noTrendData.
  ///
  /// In en, this message translates to:
  /// **'No rating trend data yet.'**
  String get noTrendData;

  /// No description provided for @agentRatings.
  ///
  /// In en, this message translates to:
  /// **'Agent Ratings'**
  String get agentRatings;

  /// No description provided for @noAgentRatings.
  ///
  /// In en, this message translates to:
  /// **'No agent ratings yet.'**
  String get noAgentRatings;

  /// No description provided for @colAvgRating.
  ///
  /// In en, this message translates to:
  /// **'Avg Rating'**
  String get colAvgRating;

  /// No description provided for @colTotalRatings.
  ///
  /// In en, this message translates to:
  /// **'Total Ratings'**
  String get colTotalRatings;

  /// No description provided for @colOnTime.
  ///
  /// In en, this message translates to:
  /// **'On-time'**
  String get colOnTime;

  /// No description provided for @onTimePct.
  ///
  /// In en, this message translates to:
  /// **'On-time %'**
  String get onTimePct;

  /// No description provided for @totalClaims.
  ///
  /// In en, this message translates to:
  /// **'Total Claims'**
  String get totalClaims;

  /// No description provided for @claimsApprovedPct.
  ///
  /// In en, this message translates to:
  /// **'Claims Approved %'**
  String get claimsApprovedPct;

  /// No description provided for @percentValue.
  ///
  /// In en, this message translates to:
  /// **'{value}%'**
  String percentValue(String value);

  /// No description provided for @periodWeek.
  ///
  /// In en, this message translates to:
  /// **'Week'**
  String get periodWeek;

  /// No description provided for @periodMonth.
  ///
  /// In en, this message translates to:
  /// **'Month'**
  String get periodMonth;

  /// No description provided for @periodQuarter.
  ///
  /// In en, this message translates to:
  /// **'Quarter'**
  String get periodQuarter;

  /// No description provided for @periodYear.
  ///
  /// In en, this message translates to:
  /// **'Year'**
  String get periodYear;

  /// No description provided for @supervisorsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to load supervisors.'**
  String get supervisorsLoadFailed;

  /// No description provided for @noSupervisors.
  ///
  /// In en, this message translates to:
  /// **'No supervisors found.'**
  String get noSupervisors;

  /// No description provided for @addSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Invite supervisor'**
  String get addSupervisor;

  /// No description provided for @youTag.
  ///
  /// In en, this message translates to:
  /// **'(you)'**
  String get youTag;

  /// No description provided for @inactiveTag.
  ///
  /// In en, this message translates to:
  /// **'(inactive)'**
  String get inactiveTag;

  /// No description provided for @cannotDeleteSelf.
  ///
  /// In en, this message translates to:
  /// **'You cannot delete your own account.'**
  String get cannotDeleteSelf;

  /// No description provided for @deleteSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Delete Supervisor'**
  String get deleteSupervisor;

  /// No description provided for @deleteSupervisorConfirm.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to delete {name}?'**
  String deleteSupervisorConfirm(String name);

  /// No description provided for @supervisorDeleteFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to delete supervisor.'**
  String get supervisorDeleteFailed;

  /// No description provided for @selectPermission.
  ///
  /// In en, this message translates to:
  /// **'Select at least one permission.'**
  String get selectPermission;

  /// No description provided for @supervisorSaveFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to save supervisor.'**
  String get supervisorSaveFailed;

  /// No description provided for @editSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Edit Supervisor'**
  String get editSupervisor;

  /// No description provided for @inviteSupervisor.
  ///
  /// In en, this message translates to:
  /// **'Invite Supervisor'**
  String get inviteSupervisor;

  /// No description provided for @phoneOptional.
  ///
  /// In en, this message translates to:
  /// **'Phone (optional)'**
  String get phoneOptional;

  /// No description provided for @permissions.
  ///
  /// In en, this message translates to:
  /// **'Permissions'**
  String get permissions;

  /// No description provided for @active.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get active;

  /// No description provided for @permManageAgents.
  ///
  /// In en, this message translates to:
  /// **'Manage agents'**
  String get permManageAgents;

  /// No description provided for @permViewOrders.
  ///
  /// In en, this message translates to:
  /// **'View orders'**
  String get permViewOrders;

  /// No description provided for @permAssignOrders.
  ///
  /// In en, this message translates to:
  /// **'Assign orders'**
  String get permAssignOrders;

  /// No description provided for @permViewReports.
  ///
  /// In en, this message translates to:
  /// **'View reports'**
  String get permViewReports;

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

  /// No description provided for @statusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statusActive;

  /// No description provided for @statusOnShift.
  ///
  /// In en, this message translates to:
  /// **'On Shift'**
  String get statusOnShift;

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

  /// No description provided for @statusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get statusSubmitted;

  /// No description provided for @statusUnderReview.
  ///
  /// In en, this message translates to:
  /// **'Under Review'**
  String get statusUnderReview;

  /// No description provided for @statusApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get statusApproved;

  /// No description provided for @statusCompensated.
  ///
  /// In en, this message translates to:
  /// **'Compensated'**
  String get statusCompensated;

  /// No description provided for @statusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get statusRejected;

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusPending;

  /// No description provided for @statusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get statusPaid;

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

  /// No description provided for @statusInTransit.
  ///
  /// In en, this message translates to:
  /// **'In Transit'**
  String get statusInTransit;

  /// No description provided for @statusOutForDelivery.
  ///
  /// In en, this message translates to:
  /// **'Out for Delivery'**
  String get statusOutForDelivery;

  /// No description provided for @statusShipped.
  ///
  /// In en, this message translates to:
  /// **'Shipped'**
  String get statusShipped;

  /// No description provided for @statusReturned.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get statusReturned;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusScheduled.
  ///
  /// In en, this message translates to:
  /// **'Scheduled'**
  String get statusScheduled;

  /// No description provided for @statusNoShow.
  ///
  /// In en, this message translates to:
  /// **'No Show'**
  String get statusNoShow;

  /// No description provided for @statusProcessing.
  ///
  /// In en, this message translates to:
  /// **'Processing'**
  String get statusProcessing;

  /// No description provided for @statusCreated.
  ///
  /// In en, this message translates to:
  /// **'Created'**
  String get statusCreated;

  /// No description provided for @statusReadyToShip.
  ///
  /// In en, this message translates to:
  /// **'Ready to Ship'**
  String get statusReadyToShip;

  /// No description provided for @statusAwaitingPickup.
  ///
  /// In en, this message translates to:
  /// **'Awaiting Pickup'**
  String get statusAwaitingPickup;

  /// No description provided for @claimTypeLost.
  ///
  /// In en, this message translates to:
  /// **'Lost'**
  String get claimTypeLost;

  /// No description provided for @claimTypeDamaged.
  ///
  /// In en, this message translates to:
  /// **'Damaged'**
  String get claimTypeDamaged;

  /// No description provided for @claimTypeDelayed.
  ///
  /// In en, this message translates to:
  /// **'Delayed'**
  String get claimTypeDelayed;

  /// No description provided for @claimTypeWrongItem.
  ///
  /// In en, this message translates to:
  /// **'Wrong item'**
  String get claimTypeWrongItem;

  /// No description provided for @claimTypeOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get claimTypeOther;

  /// No description provided for @paymentCod.
  ///
  /// In en, this message translates to:
  /// **'Cash on delivery'**
  String get paymentCod;

  /// No description provided for @paymentCard.
  ///
  /// In en, this message translates to:
  /// **'Card'**
  String get paymentCard;

  /// No description provided for @paymentWallet.
  ///
  /// In en, this message translates to:
  /// **'Wallet'**
  String get paymentWallet;

  /// No description provided for @paymentCash.
  ///
  /// In en, this message translates to:
  /// **'Cash'**
  String get paymentCash;

  /// No description provided for @paymentBankTransfer.
  ///
  /// In en, this message translates to:
  /// **'Bank transfer'**
  String get paymentBankTransfer;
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
