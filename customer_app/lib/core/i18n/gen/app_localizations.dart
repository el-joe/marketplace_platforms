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

  /// No description provided for @acctSrTitle.
  ///
  /// In en, this message translates to:
  /// **'Special requests'**
  String get acctSrTitle;

  /// No description provided for @acctSrNew.
  ///
  /// In en, this message translates to:
  /// **'New request'**
  String get acctSrNew;

  /// No description provided for @acctSrEmpty.
  ///
  /// In en, this message translates to:
  /// **'No special requests yet'**
  String get acctSrEmpty;

  /// No description provided for @acctSrEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Can\'t find what you need? Post a request and matching brokers will contact you.'**
  String get acctSrEmptyBody;

  /// No description provided for @acctSrIntro.
  ///
  /// In en, this message translates to:
  /// **'Tell us what you\'re looking for. We\'ll notify the brokers who deal in that category.'**
  String get acctSrIntro;

  /// No description provided for @acctSrStatusOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get acctSrStatusOpen;

  /// No description provided for @acctSrStatusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In progress'**
  String get acctSrStatusInProgress;

  /// No description provided for @acctSrStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get acctSrStatusClosed;

  /// No description provided for @acctSrClose.
  ///
  /// In en, this message translates to:
  /// **'Close request'**
  String get acctSrClose;

  /// No description provided for @acctSrCloseConfirm.
  ///
  /// In en, this message translates to:
  /// **'Close this request?'**
  String get acctSrCloseConfirm;

  /// No description provided for @acctSrClosed.
  ///
  /// In en, this message translates to:
  /// **'Request closed'**
  String get acctSrClosed;

  /// No description provided for @acctSrAllCities.
  ///
  /// In en, this message translates to:
  /// **'All cities'**
  String get acctSrAllCities;

  /// No description provided for @acctSrCategory.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get acctSrCategory;

  /// No description provided for @acctSrSelectCategory.
  ///
  /// In en, this message translates to:
  /// **'Select a category'**
  String get acctSrSelectCategory;

  /// No description provided for @acctSrCity.
  ///
  /// In en, this message translates to:
  /// **'City'**
  String get acctSrCity;

  /// No description provided for @acctSrFieldTitle.
  ///
  /// In en, this message translates to:
  /// **'What are you looking for?'**
  String get acctSrFieldTitle;

  /// No description provided for @acctSrDescription.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get acctSrDescription;

  /// No description provided for @acctSrDescriptionHint.
  ///
  /// In en, this message translates to:
  /// **'Model, condition, quantity and any details that help'**
  String get acctSrDescriptionHint;

  /// No description provided for @acctSrBudget.
  ///
  /// In en, this message translates to:
  /// **'Budget'**
  String get acctSrBudget;

  /// No description provided for @acctSrOptional.
  ///
  /// In en, this message translates to:
  /// **'optional'**
  String get acctSrOptional;

  /// No description provided for @acctSrCurrency.
  ///
  /// In en, this message translates to:
  /// **'Currency'**
  String get acctSrCurrency;

  /// No description provided for @acctSrSubmit.
  ///
  /// In en, this message translates to:
  /// **'Post request'**
  String get acctSrSubmit;

  /// No description provided for @acctSrPosted.
  ///
  /// In en, this message translates to:
  /// **'Request posted'**
  String get acctSrPosted;

  /// No description provided for @acctSrBrokersNotified.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{We\'ll notify matching brokers as soon as they\'re available.} =1{1 broker has been notified.} other{{count} brokers have been notified.}}'**
  String acctSrBrokersNotified(int count);

  /// No description provided for @acctSrViewMine.
  ///
  /// In en, this message translates to:
  /// **'View my requests'**
  String get acctSrViewMine;

  /// No description provided for @acctSrBrokersLabel.
  ///
  /// In en, this message translates to:
  /// **'Brokers notified'**
  String get acctSrBrokersLabel;

  /// No description provided for @acctSrCategoryRequired.
  ///
  /// In en, this message translates to:
  /// **'Choose a category'**
  String get acctSrCategoryRequired;

  /// No description provided for @acctSrTitleRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter at least 3 characters'**
  String get acctSrTitleRequired;

  /// No description provided for @acctSrDescriptionShort.
  ///
  /// In en, this message translates to:
  /// **'Describe your request in at least 10 characters'**
  String get acctSrDescriptionShort;

  /// No description provided for @acctSrBudgetInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a whole number'**
  String get acctSrBudgetInvalid;

  /// No description provided for @linkOpening.
  ///
  /// In en, this message translates to:
  /// **'Opening link…'**
  String get linkOpening;

  /// No description provided for @vertCalSelectDates.
  ///
  /// In en, this message translates to:
  /// **'Select dates'**
  String get vertCalSelectDates;

  /// No description provided for @vertCalPrevMonth.
  ///
  /// In en, this message translates to:
  /// **'Previous month'**
  String get vertCalPrevMonth;

  /// No description provided for @vertCalNextMonth.
  ///
  /// In en, this message translates to:
  /// **'Next month'**
  String get vertCalNextMonth;

  /// No description provided for @vertCalUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Availability couldn\'t be loaded'**
  String get vertCalUnavailable;

  /// No description provided for @vertCalNoDates.
  ///
  /// In en, this message translates to:
  /// **'No available dates this month'**
  String get vertCalNoDates;

  /// No description provided for @vertCalTimeSlot.
  ///
  /// In en, this message translates to:
  /// **'Time slot'**
  String get vertCalTimeSlot;

  /// No description provided for @vertCalFullDay.
  ///
  /// In en, this message translates to:
  /// **'Full day'**
  String get vertCalFullDay;

  /// No description provided for @vertCalSlotMorning.
  ///
  /// In en, this message translates to:
  /// **'Morning'**
  String get vertCalSlotMorning;

  /// No description provided for @vertCalSlotEvening.
  ///
  /// In en, this message translates to:
  /// **'Evening'**
  String get vertCalSlotEvening;

  /// No description provided for @vertCalSlotCustom.
  ///
  /// In en, this message translates to:
  /// **'Slot'**
  String get vertCalSlotCustom;

  /// No description provided for @vertCalOvernight.
  ///
  /// In en, this message translates to:
  /// **'Include overnight stay'**
  String get vertCalOvernight;

  /// No description provided for @vertCalRangeUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Some of these dates aren\'t available. Pick another range.'**
  String get vertCalRangeUnavailable;

  /// No description provided for @vertCalSubtotal.
  ///
  /// In en, this message translates to:
  /// **'Unit subtotal'**
  String get vertCalSubtotal;

  /// No description provided for @vertCalIncluded.
  ///
  /// In en, this message translates to:
  /// **'Added to the trip total'**
  String get vertCalIncluded;

  /// No description provided for @discCampaignNotAvailable.
  ///
  /// In en, this message translates to:
  /// **'This campaign is not available.'**
  String get discCampaignNotAvailable;

  /// No description provided for @discCampaignNoProducts.
  ///
  /// In en, this message translates to:
  /// **'No products in this campaign yet.'**
  String get discCampaignNoProducts;

  /// No description provided for @discStartsIn.
  ///
  /// In en, this message translates to:
  /// **'Starts in'**
  String get discStartsIn;

  /// No description provided for @discEndsIn.
  ///
  /// In en, this message translates to:
  /// **'Ends in'**
  String get discEndsIn;

  /// No description provided for @discCountdown.
  ///
  /// In en, this message translates to:
  /// **'{d}d {h}:{m}:{s}'**
  String discCountdown(int d, String h, String m, String s);

  /// No description provided for @discOfferFree.
  ///
  /// In en, this message translates to:
  /// **'Buy {qty}, get {free} free'**
  String discOfferFree(int qty, int free);

  /// No description provided for @discOfferAmount.
  ///
  /// In en, this message translates to:
  /// **'Buy {qty}, save {value} {currency} each'**
  String discOfferAmount(int qty, String value, String currency);

  /// No description provided for @discOfferPercent.
  ///
  /// In en, this message translates to:
  /// **'Buy {qty}, save {value}%'**
  String discOfferPercent(int qty, String value);

  /// No description provided for @discNawyOptions.
  ///
  /// In en, this message translates to:
  /// **'Nawy Options'**
  String get discNawyOptions;

  /// No description provided for @discJustForYou.
  ///
  /// In en, this message translates to:
  /// **'Just for you'**
  String get discJustForYou;

  /// No description provided for @discNawyTopPicks.
  ///
  /// In en, this message translates to:
  /// **'Nawy top picks'**
  String get discNawyTopPicks;

  /// No description provided for @discScopeTabsLabel.
  ///
  /// In en, this message translates to:
  /// **'Category sections'**
  String get discScopeTabsLabel;

  /// No description provided for @discScopeAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get discScopeAll;

  /// No description provided for @discScopeGeneral.
  ///
  /// In en, this message translates to:
  /// **'General'**
  String get discScopeGeneral;

  /// No description provided for @discScopeGlobal.
  ///
  /// In en, this message translates to:
  /// **'Global'**
  String get discScopeGlobal;

  /// No description provided for @discSortLabel.
  ///
  /// In en, this message translates to:
  /// **'Sort'**
  String get discSortLabel;

  /// No description provided for @discSortDefault.
  ///
  /// In en, this message translates to:
  /// **'Recommended'**
  String get discSortDefault;

  /// No description provided for @discSortName.
  ///
  /// In en, this message translates to:
  /// **'A–Z'**
  String get discSortName;

  /// No description provided for @discSortNewest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get discSortNewest;

  /// No description provided for @discSortOldest.
  ///
  /// In en, this message translates to:
  /// **'Oldest'**
  String get discSortOldest;

  /// No description provided for @discCategoriesEmpty.
  ///
  /// In en, this message translates to:
  /// **'No categories in this section yet.'**
  String get discCategoriesEmpty;

  /// No description provided for @discFeaturedMarketers.
  ///
  /// In en, this message translates to:
  /// **'Featured marketers'**
  String get discFeaturedMarketers;

  /// No description provided for @discViewProduct.
  ///
  /// In en, this message translates to:
  /// **'View product'**
  String get discViewProduct;

  /// No description provided for @discClose.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get discClose;

  /// No description provided for @aiErrorGeneric.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get aiErrorGeneric;

  /// No description provided for @aiTakePhoto.
  ///
  /// In en, this message translates to:
  /// **'Take a photo'**
  String get aiTakePhoto;

  /// No description provided for @aiChooseGallery.
  ///
  /// In en, this message translates to:
  /// **'Choose from gallery'**
  String get aiChooseGallery;

  /// No description provided for @aiImageSearchOpen.
  ///
  /// In en, this message translates to:
  /// **'Search by photo'**
  String get aiImageSearchOpen;

  /// No description provided for @aiImageSearchSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Snap or upload a photo of a product and we\'ll find similar items.'**
  String get aiImageSearchSubtitle;

  /// No description provided for @aiImageSearchPrivacy.
  ///
  /// In en, this message translates to:
  /// **'Your photo is used only for this search and is not stored.'**
  String get aiImageSearchPrivacy;

  /// No description provided for @aiImageSearchSearching.
  ///
  /// In en, this message translates to:
  /// **'Looking for similar products…'**
  String get aiImageSearchSearching;

  /// No description provided for @aiImageSearchResultsTitle.
  ///
  /// In en, this message translates to:
  /// **'Similar to your photo'**
  String get aiImageSearchResultsTitle;

  /// No description provided for @aiImageSearchResultsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 product} other{{count} products}}'**
  String aiImageSearchResultsCount(int count);

  /// No description provided for @aiImageSearchNoResults.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t find similar products. Try another photo or search by text.'**
  String get aiImageSearchNoResults;

  /// No description provided for @aiImageSearchRefine.
  ///
  /// In en, this message translates to:
  /// **'Search for “{query}”'**
  String aiImageSearchRefine(String query);

  /// No description provided for @aiImageSearchTryAnother.
  ///
  /// In en, this message translates to:
  /// **'Try another photo'**
  String get aiImageSearchTryAnother;

  /// No description provided for @aiAssistantEntry.
  ///
  /// In en, this message translates to:
  /// **'Nawy AI'**
  String get aiAssistantEntry;

  /// No description provided for @aiAssistantTitle.
  ///
  /// In en, this message translates to:
  /// **'Nawy AI assistant'**
  String get aiAssistantTitle;

  /// No description provided for @aiAssistantSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Tell me what you need — I\'ll find it on Nawy.'**
  String get aiAssistantSubtitle;

  /// No description provided for @aiAssistantWelcome.
  ///
  /// In en, this message translates to:
  /// **'Hi! Describe what you\'re looking for, who it\'s for and your budget.'**
  String get aiAssistantWelcome;

  /// No description provided for @aiAssistantPlaceholder.
  ///
  /// In en, this message translates to:
  /// **'e.g. a gift for my mom under 200'**
  String get aiAssistantPlaceholder;

  /// No description provided for @aiAssistantSend.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get aiAssistantSend;

  /// No description provided for @aiAssistantNewChat.
  ///
  /// In en, this message translates to:
  /// **'New chat'**
  String get aiAssistantNewChat;

  /// No description provided for @aiAssistantThinking.
  ///
  /// In en, this message translates to:
  /// **'Finding the best picks…'**
  String get aiAssistantThinking;

  /// No description provided for @aiAssistantOverBudget.
  ///
  /// In en, this message translates to:
  /// **'Nothing fits the budget exactly — these are the closest options.'**
  String get aiAssistantOverBudget;

  /// No description provided for @aiAssistantDisclaimer.
  ///
  /// In en, this message translates to:
  /// **'AI suggestions. Prices and stock come from the store.'**
  String get aiAssistantDisclaimer;

  /// No description provided for @aiAssistantStarter1.
  ///
  /// In en, this message translates to:
  /// **'Gift for my mom under 200'**
  String get aiAssistantStarter1;

  /// No description provided for @aiAssistantStarter2.
  ///
  /// In en, this message translates to:
  /// **'Wireless headphones'**
  String get aiAssistantStarter2;

  /// No description provided for @aiAssistantStarter3.
  ///
  /// In en, this message translates to:
  /// **'Kitchen essentials'**
  String get aiAssistantStarter3;

  /// No description provided for @aiTryOnButton.
  ///
  /// In en, this message translates to:
  /// **'Try it on'**
  String get aiTryOnButton;

  /// No description provided for @aiTryOnBeta.
  ///
  /// In en, this message translates to:
  /// **'Beta'**
  String get aiTryOnBeta;

  /// No description provided for @aiTryOnTitle.
  ///
  /// In en, this message translates to:
  /// **'Virtual try-on'**
  String get aiTryOnTitle;

  /// No description provided for @aiTryOnConsentTitle.
  ///
  /// In en, this message translates to:
  /// **'Before you start'**
  String get aiTryOnConsentTitle;

  /// No description provided for @aiTryOnConsentText.
  ///
  /// In en, this message translates to:
  /// **'Your photo is processed by AI to create this preview. It is kept for at most {hours} hours, is never used to train AI models, and you can delete it at any time.'**
  String aiTryOnConsentText(int hours);

  /// No description provided for @aiTryOnConsentAgree.
  ///
  /// In en, this message translates to:
  /// **'I agree, continue'**
  String get aiTryOnConsentAgree;

  /// No description provided for @aiTryOnTipGlasses.
  ///
  /// In en, this message translates to:
  /// **'Use a clear, front-facing photo of your face in good light.'**
  String get aiTryOnTipGlasses;

  /// No description provided for @aiTryOnTipWatch.
  ///
  /// In en, this message translates to:
  /// **'Use a photo of your wrist, in good light, with the wrist visible.'**
  String get aiTryOnTipWatch;

  /// No description provided for @aiTryOnTipApparel.
  ///
  /// In en, this message translates to:
  /// **'Use a full-body photo, standing straight, plain background.'**
  String get aiTryOnTipApparel;

  /// No description provided for @aiTryOnTipShoes.
  ///
  /// In en, this message translates to:
  /// **'Use a photo of your feet in good light.'**
  String get aiTryOnTipShoes;

  /// No description provided for @aiTryOnRemaining.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 free try-on left today} other{{count} free try-ons left today}}'**
  String aiTryOnRemaining(int count);

  /// No description provided for @aiTryOnNoneLeft.
  ///
  /// In en, this message translates to:
  /// **'You\'ve used today\'s free try-ons. Come back tomorrow.'**
  String get aiTryOnNoneLeft;

  /// No description provided for @aiTryOnProcessing.
  ///
  /// In en, this message translates to:
  /// **'Creating your preview…'**
  String get aiTryOnProcessing;

  /// No description provided for @aiTryOnProcessingHint.
  ///
  /// In en, this message translates to:
  /// **'This can take up to a minute.'**
  String get aiTryOnProcessingHint;

  /// No description provided for @aiTryOnResultDisclaimer.
  ///
  /// In en, this message translates to:
  /// **'AI preview — the actual product may differ.'**
  String get aiTryOnResultDisclaimer;

  /// No description provided for @aiTryOnDeletePhoto.
  ///
  /// In en, this message translates to:
  /// **'Delete my photo'**
  String get aiTryOnDeletePhoto;

  /// No description provided for @aiTryOnDeleted.
  ///
  /// In en, this message translates to:
  /// **'Your photo has been deleted.'**
  String get aiTryOnDeleted;

  /// No description provided for @aiTryOnTryAgain.
  ///
  /// In en, this message translates to:
  /// **'Try another photo'**
  String get aiTryOnTryAgain;

  /// No description provided for @aiTryOnHelpful.
  ///
  /// In en, this message translates to:
  /// **'Helpful'**
  String get aiTryOnHelpful;

  /// No description provided for @aiTryOnNotHelpful.
  ///
  /// In en, this message translates to:
  /// **'Not helpful'**
  String get aiTryOnNotHelpful;

  /// No description provided for @aiTryOnThanks.
  ///
  /// In en, this message translates to:
  /// **'Thanks for your feedback!'**
  String get aiTryOnThanks;

  /// No description provided for @aiTryOnLoginRequired.
  ///
  /// In en, this message translates to:
  /// **'Sign in to try this product on with your own photo.'**
  String get aiTryOnLoginRequired;

  /// No description provided for @aiTryOnLogin.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get aiTryOnLogin;

  /// No description provided for @appName.
  ///
  /// In en, this message translates to:
  /// **'Nawy'**
  String get appName;

  /// No description provided for @tabHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get tabHome;

  /// No description provided for @tabCategories.
  ///
  /// In en, this message translates to:
  /// **'Categories'**
  String get tabCategories;

  /// No description provided for @tabDeals.
  ///
  /// In en, this message translates to:
  /// **'Deals'**
  String get tabDeals;

  /// No description provided for @tabAccount.
  ///
  /// In en, this message translates to:
  /// **'Account'**
  String get tabAccount;

  /// No description provided for @tabCart.
  ///
  /// In en, this message translates to:
  /// **'Cart'**
  String get tabCart;

  /// No description provided for @welcomeTitle.
  ///
  /// In en, this message translates to:
  /// **'Welcome to Nawy'**
  String get welcomeTitle;

  /// No description provided for @welcomeBody.
  ///
  /// In en, this message translates to:
  /// **'Choose where you shop and your language. You can change this later in Account.'**
  String get welcomeBody;

  /// No description provided for @language.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get language;

  /// No description provided for @shipTo.
  ///
  /// In en, this message translates to:
  /// **'Ship to'**
  String get shipTo;

  /// No description provided for @country.
  ///
  /// In en, this message translates to:
  /// **'Country'**
  String get country;

  /// No description provided for @english.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get english;

  /// No description provided for @arabic.
  ///
  /// In en, this message translates to:
  /// **'العربية'**
  String get arabic;

  /// No description provided for @continueLabel.
  ///
  /// In en, this message translates to:
  /// **'Continue'**
  String get continueLabel;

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

  /// No description provided for @close.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get close;

  /// No description provided for @back.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get back;

  /// No description provided for @ok.
  ///
  /// In en, this message translates to:
  /// **'OK'**
  String get ok;

  /// No description provided for @errorGenericTitle.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong'**
  String get errorGenericTitle;

  /// No description provided for @errorGeneric.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get errorGeneric;

  /// No description provided for @errorNetworkTitle.
  ///
  /// In en, this message translates to:
  /// **'No connection'**
  String get errorNetworkTitle;

  /// No description provided for @errorNetwork.
  ///
  /// In en, this message translates to:
  /// **'Check your internet connection and try again.'**
  String get errorNetwork;

  /// No description provided for @errorTimeout.
  ///
  /// In en, this message translates to:
  /// **'The request timed out. Please try again.'**
  String get errorTimeout;

  /// No description provided for @errorRateLimited.
  ///
  /// In en, this message translates to:
  /// **'Too many attempts. Please wait a minute and try again.'**
  String get errorRateLimited;

  /// No description provided for @errorNotFound.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t find what you were looking for.'**
  String get errorNotFound;

  /// No description provided for @sessionExpired.
  ///
  /// In en, this message translates to:
  /// **'Your session has expired. Please log in again.'**
  String get sessionExpired;

  /// No description provided for @loginTitle.
  ///
  /// In en, this message translates to:
  /// **'Welcome back'**
  String get loginTitle;

  /// No description provided for @signupTitle.
  ///
  /// In en, this message translates to:
  /// **'Create your Nawy account'**
  String get signupTitle;

  /// No description provided for @logIn.
  ///
  /// In en, this message translates to:
  /// **'Log in'**
  String get logIn;

  /// No description provided for @signUp.
  ///
  /// In en, this message translates to:
  /// **'Sign up'**
  String get signUp;

  /// No description provided for @logInOrSignUp.
  ///
  /// In en, this message translates to:
  /// **'Log in / Sign up'**
  String get logInOrSignUp;

  /// No description provided for @emailOrMobile.
  ///
  /// In en, this message translates to:
  /// **'Email or mobile number'**
  String get emailOrMobile;

  /// No description provided for @emailOrMobileHint.
  ///
  /// In en, this message translates to:
  /// **'Enter your email or mobile number'**
  String get emailOrMobileHint;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @emailHint.
  ///
  /// In en, this message translates to:
  /// **'name@example.com'**
  String get emailHint;

  /// No description provided for @fullName.
  ///
  /// In en, this message translates to:
  /// **'Full name'**
  String get fullName;

  /// No description provided for @fullNameHint.
  ///
  /// In en, this message translates to:
  /// **'Your name'**
  String get fullNameHint;

  /// No description provided for @mobileOptional.
  ///
  /// In en, this message translates to:
  /// **'Mobile number (optional)'**
  String get mobileOptional;

  /// No description provided for @password.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get password;

  /// No description provided for @passwordHint.
  ///
  /// In en, this message translates to:
  /// **'At least 8 characters'**
  String get passwordHint;

  /// No description provided for @confirmPassword.
  ///
  /// In en, this message translates to:
  /// **'Confirm password'**
  String get confirmPassword;

  /// No description provided for @forgotPassword.
  ///
  /// In en, this message translates to:
  /// **'Forgot password?'**
  String get forgotPassword;

  /// No description provided for @showPassword.
  ///
  /// In en, this message translates to:
  /// **'Show password'**
  String get showPassword;

  /// No description provided for @hidePassword.
  ///
  /// In en, this message translates to:
  /// **'Hide password'**
  String get hidePassword;

  /// No description provided for @clearText.
  ///
  /// In en, this message translates to:
  /// **'Clear'**
  String get clearText;

  /// No description provided for @termsPrefix.
  ///
  /// In en, this message translates to:
  /// **'By continuing, you agree to our '**
  String get termsPrefix;

  /// No description provided for @terms.
  ///
  /// In en, this message translates to:
  /// **'Terms'**
  String get terms;

  /// No description provided for @and.
  ///
  /// In en, this message translates to:
  /// **' and '**
  String get and;

  /// No description provided for @privacyPolicy.
  ///
  /// In en, this message translates to:
  /// **'Privacy Policy'**
  String get privacyPolicy;

  /// No description provided for @male.
  ///
  /// In en, this message translates to:
  /// **'Male'**
  String get male;

  /// No description provided for @female.
  ///
  /// In en, this message translates to:
  /// **'Female'**
  String get female;

  /// No description provided for @haveReferralCode.
  ///
  /// In en, this message translates to:
  /// **'Have a referral code?'**
  String get haveReferralCode;

  /// No description provided for @referralCode.
  ///
  /// In en, this message translates to:
  /// **'Referral code'**
  String get referralCode;

  /// No description provided for @createAccount.
  ///
  /// In en, this message translates to:
  /// **'Create account'**
  String get createAccount;

  /// No description provided for @verifyPhoneTitle.
  ///
  /// In en, this message translates to:
  /// **'Verify your mobile number'**
  String get verifyPhoneTitle;

  /// No description provided for @verifyEmailTitle.
  ///
  /// In en, this message translates to:
  /// **'Verify your email'**
  String get verifyEmailTitle;

  /// No description provided for @otpSentTo.
  ///
  /// In en, this message translates to:
  /// **'Enter the 6-digit code we sent to {destination}.'**
  String otpSentTo(String destination);

  /// No description provided for @didntGetCode.
  ///
  /// In en, this message translates to:
  /// **'Didn\'t get the code?'**
  String get didntGetCode;

  /// No description provided for @resendIn.
  ///
  /// In en, this message translates to:
  /// **'Resend in {time}'**
  String resendIn(String time);

  /// No description provided for @resend.
  ///
  /// In en, this message translates to:
  /// **'Resend code'**
  String get resend;

  /// No description provided for @verify.
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get verify;

  /// No description provided for @otpDigit.
  ///
  /// In en, this message translates to:
  /// **'Digit {index} of {count}'**
  String otpDigit(int index, int count);

  /// No description provided for @skipForNow.
  ///
  /// In en, this message translates to:
  /// **'Skip for now'**
  String get skipForNow;

  /// No description provided for @phoneVerified.
  ///
  /// In en, this message translates to:
  /// **'Your mobile number is verified.'**
  String get phoneVerified;

  /// No description provided for @emailVerified.
  ///
  /// In en, this message translates to:
  /// **'Your email is verified.'**
  String get emailVerified;

  /// No description provided for @forgotTitle.
  ///
  /// In en, this message translates to:
  /// **'Forgot your password?'**
  String get forgotTitle;

  /// No description provided for @forgotBody.
  ///
  /// In en, this message translates to:
  /// **'Enter your email or mobile number and we\'ll send you a code to reset your password.'**
  String get forgotBody;

  /// No description provided for @sendCode.
  ///
  /// In en, this message translates to:
  /// **'Send code'**
  String get sendCode;

  /// No description provided for @resetTitle.
  ///
  /// In en, this message translates to:
  /// **'Reset your password'**
  String get resetTitle;

  /// No description provided for @resetBody.
  ///
  /// In en, this message translates to:
  /// **'Enter the code sent to {destination} and choose a new password.'**
  String resetBody(String destination);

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

  /// No description provided for @resetPassword.
  ///
  /// In en, this message translates to:
  /// **'Reset password'**
  String get resetPassword;

  /// No description provided for @passwordResetDone.
  ///
  /// In en, this message translates to:
  /// **'Your password has been reset. Log in with your new password.'**
  String get passwordResetDone;

  /// No description provided for @fieldRequired.
  ///
  /// In en, this message translates to:
  /// **'This field is required'**
  String get fieldRequired;

  /// No description provided for @invalidEmail.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid email address'**
  String get invalidEmail;

  /// No description provided for @passwordTooShort.
  ///
  /// In en, this message translates to:
  /// **'Use at least 8 characters'**
  String get passwordTooShort;

  /// No description provided for @passwordsDontMatch.
  ///
  /// In en, this message translates to:
  /// **'Passwords don\'t match'**
  String get passwordsDontMatch;

  /// No description provided for @otpIncomplete.
  ///
  /// In en, this message translates to:
  /// **'Enter the 6-digit code'**
  String get otpIncomplete;

  /// No description provided for @welcomeUser.
  ///
  /// In en, this message translates to:
  /// **'Welcome, {name}'**
  String welcomeUser(String name);

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Log out'**
  String get logout;

  /// No description provided for @logoutConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'Log out?'**
  String get logoutConfirmTitle;

  /// No description provided for @logoutConfirmBody.
  ///
  /// In en, this message translates to:
  /// **'You can log back in at any time.'**
  String get logoutConfirmBody;

  /// No description provided for @loggedOut.
  ///
  /// In en, this message translates to:
  /// **'You have been logged out.'**
  String get loggedOut;

  /// No description provided for @accountGuestTitle.
  ///
  /// In en, this message translates to:
  /// **'Shop smarter with Nawy'**
  String get accountGuestTitle;

  /// No description provided for @accountGuestBody.
  ///
  /// In en, this message translates to:
  /// **'Sign in to track orders, save favourites and check out faster.'**
  String get accountGuestBody;

  /// No description provided for @helpCenter.
  ///
  /// In en, this message translates to:
  /// **'Help center'**
  String get helpCenter;

  /// No description provided for @aboutNawy.
  ///
  /// In en, this message translates to:
  /// **'About Nawy'**
  String get aboutNawy;

  /// No description provided for @policies.
  ///
  /// In en, this message translates to:
  /// **'Policies'**
  String get policies;

  /// No description provided for @versionLabel.
  ///
  /// In en, this message translates to:
  /// **'Version {version} ({build}) · © 2026 Nawy'**
  String versionLabel(String version, String build);

  /// No description provided for @verifyPhone.
  ///
  /// In en, this message translates to:
  /// **'Verify mobile number'**
  String get verifyPhone;

  /// No description provided for @verifyEmail.
  ///
  /// In en, this message translates to:
  /// **'Verify email'**
  String get verifyEmail;

  /// No description provided for @verified.
  ///
  /// In en, this message translates to:
  /// **'Verified'**
  String get verified;

  /// No description provided for @comingSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'Coming soon'**
  String get comingSoonTitle;

  /// No description provided for @comingSoonBody.
  ///
  /// In en, this message translates to:
  /// **'This screen is being built ({phase}).'**
  String comingSoonBody(String phase);

  /// No description provided for @fastDelivery.
  ///
  /// In en, this message translates to:
  /// **'Fast delivery'**
  String get fastDelivery;

  /// No description provided for @tomorrow.
  ///
  /// In en, this message translates to:
  /// **'Tomorrow'**
  String get tomorrow;

  /// No description provided for @bestSeller.
  ///
  /// In en, this message translates to:
  /// **'Best Seller'**
  String get bestSeller;

  /// No description provided for @ad.
  ///
  /// In en, this message translates to:
  /// **'Ad'**
  String get ad;

  /// No description provided for @endsIn.
  ///
  /// In en, this message translates to:
  /// **'Ends in {time}'**
  String endsIn(String time);

  /// No description provided for @soldOut.
  ///
  /// In en, this message translates to:
  /// **'Sold out'**
  String get soldOut;

  /// No description provided for @lowStock.
  ///
  /// In en, this message translates to:
  /// **'Only {count} left'**
  String lowStock(int count);

  /// No description provided for @freeDelivery.
  ///
  /// In en, this message translates to:
  /// **'Free delivery'**
  String get freeDelivery;

  /// No description provided for @live.
  ///
  /// In en, this message translates to:
  /// **'LIVE'**
  String get live;

  /// No description provided for @off.
  ///
  /// In en, this message translates to:
  /// **'{pct}% off'**
  String off(int pct);

  /// No description provided for @viewAll.
  ///
  /// In en, this message translates to:
  /// **'View all'**
  String get viewAll;

  /// No description provided for @searchHint.
  ///
  /// In en, this message translates to:
  /// **'What are you looking for?'**
  String get searchHint;

  /// No description provided for @addToWishlist.
  ///
  /// In en, this message translates to:
  /// **'Add to wishlist'**
  String get addToWishlist;

  /// No description provided for @removeFromWishlist.
  ///
  /// In en, this message translates to:
  /// **'Remove from wishlist'**
  String get removeFromWishlist;

  /// No description provided for @addToCart.
  ///
  /// In en, this message translates to:
  /// **'Add to cart'**
  String get addToCart;

  /// No description provided for @quickAdd.
  ///
  /// In en, this message translates to:
  /// **'Quick add'**
  String get quickAdd;

  /// No description provided for @increase.
  ///
  /// In en, this message translates to:
  /// **'Increase quantity'**
  String get increase;

  /// No description provided for @decrease.
  ///
  /// In en, this message translates to:
  /// **'Decrease quantity'**
  String get decrease;

  /// No description provided for @remove.
  ///
  /// In en, this message translates to:
  /// **'Remove'**
  String get remove;

  /// No description provided for @quantity.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get quantity;

  /// No description provided for @ratingLabel.
  ///
  /// In en, this message translates to:
  /// **'Rated {value} out of 5, {count} reviews'**
  String ratingLabel(String value, int count);

  /// No description provided for @cartBadge.
  ///
  /// In en, this message translates to:
  /// **'{count} items in cart'**
  String cartBadge(int count);

  /// No description provided for @emptyStateTitle.
  ///
  /// In en, this message translates to:
  /// **'Nothing here yet'**
  String get emptyStateTitle;

  /// No description provided for @exploreCategories.
  ///
  /// In en, this message translates to:
  /// **'Explore categories'**
  String get exploreCategories;

  /// No description provided for @widgetGallery.
  ///
  /// In en, this message translates to:
  /// **'Widget gallery'**
  String get widgetGallery;

  /// No description provided for @debugTools.
  ///
  /// In en, this message translates to:
  /// **'Debug tools'**
  String get debugTools;

  /// No description provided for @changeCountryTitle.
  ///
  /// In en, this message translates to:
  /// **'Change country?'**
  String get changeCountryTitle;

  /// No description provided for @changeCountryBody.
  ///
  /// In en, this message translates to:
  /// **'Your cart is saved per country. Switching shows the cart for the new country.'**
  String get changeCountryBody;

  /// No description provided for @invalidCredentials.
  ///
  /// In en, this message translates to:
  /// **'Incorrect email/mobile number or password.'**
  String get invalidCredentials;

  /// No description provided for @wishlistAdded.
  ///
  /// In en, this message translates to:
  /// **'Added to your wishlist'**
  String get wishlistAdded;

  /// No description provided for @wishlistRemoved.
  ///
  /// In en, this message translates to:
  /// **'Removed from your wishlist'**
  String get wishlistRemoved;

  /// No description provided for @view.
  ///
  /// In en, this message translates to:
  /// **'View'**
  String get view;

  /// No description provided for @addedToCart.
  ///
  /// In en, this message translates to:
  /// **'Added to cart'**
  String get addedToCart;

  /// No description provided for @cartTotal.
  ///
  /// In en, this message translates to:
  /// **'Cart total:'**
  String get cartTotal;

  /// No description provided for @continueShopping.
  ///
  /// In en, this message translates to:
  /// **'Continue shopping'**
  String get continueShopping;

  /// No description provided for @viewCart.
  ///
  /// In en, this message translates to:
  /// **'View cart'**
  String get viewCart;

  /// No description provided for @shopDeals.
  ///
  /// In en, this message translates to:
  /// **'Shop deals'**
  String get shopDeals;

  /// No description provided for @serviceShop.
  ///
  /// In en, this message translates to:
  /// **'Shop'**
  String get serviceShop;

  /// No description provided for @serviceClassifieds.
  ///
  /// In en, this message translates to:
  /// **'Classifieds'**
  String get serviceClassifieds;

  /// No description provided for @serviceTravel.
  ///
  /// In en, this message translates to:
  /// **'Travel'**
  String get serviceTravel;

  /// No description provided for @serviceMarketers.
  ///
  /// In en, this message translates to:
  /// **'Marketers'**
  String get serviceMarketers;

  /// No description provided for @serviceLive.
  ///
  /// In en, this message translates to:
  /// **'Live'**
  String get serviceLive;

  /// No description provided for @deliverTo.
  ///
  /// In en, this message translates to:
  /// **'Deliver to {place}'**
  String deliverTo(String place);

  /// No description provided for @changeLocation.
  ///
  /// In en, this message translates to:
  /// **'Change country'**
  String get changeLocation;

  /// No description provided for @searchHintTerm.
  ///
  /// In en, this message translates to:
  /// **'Search \"{term}\"'**
  String searchHintTerm(String term);

  /// No description provided for @homeEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Your home page is on its way'**
  String get homeEmptyTitle;

  /// No description provided for @homeEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Browse categories and deals while we set up this store.'**
  String get homeEmptyBody;

  /// No description provided for @browseDeals.
  ///
  /// In en, this message translates to:
  /// **'Browse deals'**
  String get browseDeals;

  /// No description provided for @backToTop.
  ///
  /// In en, this message translates to:
  /// **'Back to top'**
  String get backToTop;

  /// No description provided for @noCategories.
  ///
  /// In en, this message translates to:
  /// **'No categories yet'**
  String get noCategories;

  /// No description provided for @viewAllIn.
  ///
  /// In en, this message translates to:
  /// **'View all {name}'**
  String viewAllIn(String name);

  /// No description provided for @searchLooking.
  ///
  /// In en, this message translates to:
  /// **'What are you looking for?'**
  String get searchLooking;

  /// No description provided for @recentSearches.
  ///
  /// In en, this message translates to:
  /// **'Recent searches'**
  String get recentSearches;

  /// No description provided for @trendingSearches.
  ///
  /// In en, this message translates to:
  /// **'Trending searches'**
  String get trendingSearches;

  /// No description provided for @clear.
  ///
  /// In en, this message translates to:
  /// **'Clear'**
  String get clear;

  /// No description provided for @inCategory.
  ///
  /// In en, this message translates to:
  /// **'in {name}'**
  String inCategory(String name);

  /// No description provided for @fillSearch.
  ///
  /// In en, this message translates to:
  /// **'Use this search'**
  String get fillSearch;

  /// No description provided for @removeRecent.
  ///
  /// In en, this message translates to:
  /// **'Remove {term}'**
  String removeRecent(String term);

  /// No description provided for @noSuggestions.
  ///
  /// In en, this message translates to:
  /// **'No suggestions. Press search to see all results.'**
  String get noSuggestions;

  /// No description provided for @sortRecommended.
  ///
  /// In en, this message translates to:
  /// **'Recommended'**
  String get sortRecommended;

  /// No description provided for @sortPriceAsc.
  ///
  /// In en, this message translates to:
  /// **'Price: low to high'**
  String get sortPriceAsc;

  /// No description provided for @sortPriceDesc.
  ///
  /// In en, this message translates to:
  /// **'Price: high to low'**
  String get sortPriceDesc;

  /// No description provided for @sortTopRated.
  ///
  /// In en, this message translates to:
  /// **'Top rated'**
  String get sortTopRated;

  /// No description provided for @sortNewest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get sortNewest;

  /// No description provided for @sortBestSelling.
  ///
  /// In en, this message translates to:
  /// **'Best selling'**
  String get sortBestSelling;

  /// No description provided for @sortBy.
  ///
  /// In en, this message translates to:
  /// **'Sort by'**
  String get sortBy;

  /// No description provided for @sort.
  ///
  /// In en, this message translates to:
  /// **'Sort'**
  String get sort;

  /// No description provided for @filters.
  ///
  /// In en, this message translates to:
  /// **'Filters'**
  String get filters;

  /// No description provided for @filter.
  ///
  /// In en, this message translates to:
  /// **'Filter'**
  String get filter;

  /// No description provided for @filterCount.
  ///
  /// In en, this message translates to:
  /// **'Filter · {count}'**
  String filterCount(int count);

  /// No description provided for @clearAll.
  ///
  /// In en, this message translates to:
  /// **'Clear all'**
  String get clearAll;

  /// No description provided for @apply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get apply;

  /// No description provided for @delivery.
  ///
  /// In en, this message translates to:
  /// **'Delivery'**
  String get delivery;

  /// No description provided for @priceWithCurrency.
  ///
  /// In en, this message translates to:
  /// **'Price ({currency})'**
  String priceWithCurrency(String currency);

  /// No description provided for @price.
  ///
  /// In en, this message translates to:
  /// **'Price'**
  String get price;

  /// No description provided for @rating.
  ///
  /// In en, this message translates to:
  /// **'Rating'**
  String get rating;

  /// No description provided for @starsAndUp.
  ///
  /// In en, this message translates to:
  /// **'{count}★ & up'**
  String starsAndUp(int count);

  /// No description provided for @resultsFor.
  ///
  /// In en, this message translates to:
  /// **'{total} results for \"{q}\"'**
  String resultsFor(int total, String q);

  /// No description provided for @resultsCount.
  ///
  /// In en, this message translates to:
  /// **'{total} results'**
  String resultsCount(int total);

  /// No description provided for @noResultsTitle.
  ///
  /// In en, this message translates to:
  /// **'No results found'**
  String get noResultsTitle;

  /// No description provided for @noResultsBody.
  ///
  /// In en, this message translates to:
  /// **'Try a different word or remove some filters.'**
  String get noResultsBody;

  /// No description provided for @noProductsTitle.
  ///
  /// In en, this message translates to:
  /// **'No products here yet'**
  String get noProductsTitle;

  /// No description provided for @noProductsBody.
  ///
  /// In en, this message translates to:
  /// **'New products are added all the time. Check back soon.'**
  String get noProductsBody;

  /// No description provided for @loadMoreFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load more.'**
  String get loadMoreFailed;

  /// No description provided for @products.
  ///
  /// In en, this message translates to:
  /// **'Products'**
  String get products;

  /// No description provided for @offersForItem.
  ///
  /// In en, this message translates to:
  /// **'{count} offers for this item'**
  String offersForItem(int count);

  /// No description provided for @soldBy.
  ///
  /// In en, this message translates to:
  /// **'Sold by {name}'**
  String soldBy(String name);

  /// No description provided for @sizeGuide.
  ///
  /// In en, this message translates to:
  /// **'Size guide'**
  String get sizeGuide;

  /// No description provided for @size.
  ///
  /// In en, this message translates to:
  /// **'Size'**
  String get size;

  /// No description provided for @howToMeasure.
  ///
  /// In en, this message translates to:
  /// **'How to measure'**
  String get howToMeasure;

  /// No description provided for @share.
  ///
  /// In en, this message translates to:
  /// **'Share'**
  String get share;

  /// No description provided for @linkCopied.
  ///
  /// In en, this message translates to:
  /// **'Link copied'**
  String get linkCopied;

  /// No description provided for @ratingsCount.
  ///
  /// In en, this message translates to:
  /// **'{count} ratings'**
  String ratingsCount(int count);

  /// No description provided for @soldRecently.
  ///
  /// In en, this message translates to:
  /// **'{count} sold recently'**
  String soldRecently(int count);

  /// No description provided for @bestSellerRank.
  ///
  /// In en, this message translates to:
  /// **'#{rank} in {category}'**
  String bestSellerRank(int rank, String category);

  /// No description provided for @percentOff.
  ///
  /// In en, this message translates to:
  /// **'{pct}% OFF'**
  String percentOff(int pct);

  /// No description provided for @pdpMeasureTitle.
  ///
  /// In en, this message translates to:
  /// **'Your measurements'**
  String get pdpMeasureTitle;

  /// No description provided for @pdpMeasureHint.
  ///
  /// In en, this message translates to:
  /// **'Enter your measurements so this item is made to fit you.'**
  String get pdpMeasureHint;

  /// No description provided for @pdpMeasureUseLast.
  ///
  /// In en, this message translates to:
  /// **'Use my last measurements'**
  String get pdpMeasureUseLast;

  /// No description provided for @pdpMeasureNoneSaved.
  ///
  /// In en, this message translates to:
  /// **'No saved measurements yet'**
  String get pdpMeasureNoneSaved;

  /// No description provided for @pdpMeasureRequired.
  ///
  /// In en, this message translates to:
  /// **'{field} is required'**
  String pdpMeasureRequired(String field);

  /// No description provided for @pdpMeasureRange.
  ///
  /// In en, this message translates to:
  /// **'{field} must be between {min} and {max} {unit}'**
  String pdpMeasureRange(String field, String min, String max, String unit);

  /// No description provided for @pdpMeasureSelect.
  ///
  /// In en, this message translates to:
  /// **'Select'**
  String get pdpMeasureSelect;

  /// No description provided for @pdpCampaignLabel.
  ///
  /// In en, this message translates to:
  /// **'Campaign: {name}'**
  String pdpCampaignLabel(String name);

  /// No description provided for @pdpQtyOffersTitle.
  ///
  /// In en, this message translates to:
  /// **'Buy more, save more'**
  String get pdpQtyOffersTitle;

  /// No description provided for @pdpQtyOfferCampaignOnly.
  ///
  /// In en, this message translates to:
  /// **'during the campaign'**
  String get pdpQtyOfferCampaignOnly;

  /// No description provided for @pdpPaymentOffers.
  ///
  /// In en, this message translates to:
  /// **'Payment offers'**
  String get pdpPaymentOffers;

  /// No description provided for @pdpWalletBalance.
  ///
  /// In en, this message translates to:
  /// **'Balance {amount}'**
  String pdpWalletBalance(String amount);

  /// No description provided for @pdpBnplHint.
  ///
  /// In en, this message translates to:
  /// **'Split your payment into instalments'**
  String get pdpBnplHint;

  /// No description provided for @pdpLearnMore.
  ///
  /// In en, this message translates to:
  /// **'Learn more'**
  String get pdpLearnMore;

  /// No description provided for @cartNawyOptionsLabel.
  ///
  /// In en, this message translates to:
  /// **'Nawy Options'**
  String get cartNawyOptionsLabel;

  /// No description provided for @ckContractTitle.
  ///
  /// In en, this message translates to:
  /// **'Seller contract'**
  String get ckContractTitle;

  /// No description provided for @ckContractNotice.
  ///
  /// In en, this message translates to:
  /// **'This seller requires you to read and accept their contract before you place the order.'**
  String get ckContractNotice;

  /// No description provided for @ckContractLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'The contract could not be loaded. Try again.'**
  String get ckContractLoadFailed;

  /// No description provided for @ckContractDownload.
  ///
  /// In en, this message translates to:
  /// **'Download PDF'**
  String get ckContractDownload;

  /// No description provided for @ckContractReadConfirm.
  ///
  /// In en, this message translates to:
  /// **'I have read the contract'**
  String get ckContractReadConfirm;

  /// No description provided for @ckContractScrollHint.
  ///
  /// In en, this message translates to:
  /// **'Scroll to the end of the contract to accept it.'**
  String get ckContractScrollHint;

  /// No description provided for @ckContractAccept.
  ///
  /// In en, this message translates to:
  /// **'Accept contract'**
  String get ckContractAccept;

  /// No description provided for @ckContractReview.
  ///
  /// In en, this message translates to:
  /// **'Review'**
  String get ckContractReview;

  /// No description provided for @ckContractAccepted.
  ///
  /// In en, this message translates to:
  /// **'Seller contract accepted'**
  String get ckContractAccepted;

  /// No description provided for @ckBankTitle.
  ///
  /// In en, this message translates to:
  /// **'Pay by bank transfer'**
  String get ckBankTitle;

  /// No description provided for @ckBankInstructions.
  ///
  /// In en, this message translates to:
  /// **'Transfer the order total to the account below, using your order number as the reference.'**
  String get ckBankInstructions;

  /// No description provided for @ckBankName.
  ///
  /// In en, this message translates to:
  /// **'Bank'**
  String get ckBankName;

  /// No description provided for @ckBankAccountName.
  ///
  /// In en, this message translates to:
  /// **'Account name'**
  String get ckBankAccountName;

  /// No description provided for @ckBankAccountNumber.
  ///
  /// In en, this message translates to:
  /// **'Account number'**
  String get ckBankAccountNumber;

  /// No description provided for @ckBankIban.
  ///
  /// In en, this message translates to:
  /// **'IBAN'**
  String get ckBankIban;

  /// No description provided for @ckBankSwift.
  ///
  /// In en, this message translates to:
  /// **'SWIFT'**
  String get ckBankSwift;

  /// No description provided for @ckBankReference.
  ///
  /// In en, this message translates to:
  /// **'Reference'**
  String get ckBankReference;

  /// No description provided for @ckCopied.
  ///
  /// In en, this message translates to:
  /// **'Copied'**
  String get ckCopied;

  /// No description provided for @ckProofTitle.
  ///
  /// In en, this message translates to:
  /// **'Upload your transfer receipt'**
  String get ckProofTitle;

  /// No description provided for @ckProofDesc.
  ///
  /// In en, this message translates to:
  /// **'A photo or screenshot of the receipt (JPG or PNG, up to 10 MB).'**
  String get ckProofDesc;

  /// No description provided for @ckProofNote.
  ///
  /// In en, this message translates to:
  /// **'Note (optional)'**
  String get ckProofNote;

  /// No description provided for @ckProofChoose.
  ///
  /// In en, this message translates to:
  /// **'Choose image'**
  String get ckProofChoose;

  /// No description provided for @ckProofSubmit.
  ///
  /// In en, this message translates to:
  /// **'Upload'**
  String get ckProofSubmit;

  /// No description provided for @ckProofUploaded.
  ///
  /// In en, this message translates to:
  /// **'Receipt uploaded. We\'ll confirm your payment soon.'**
  String get ckProofUploaded;

  /// No description provided for @ckProofTooLarge.
  ///
  /// In en, this message translates to:
  /// **'The file is larger than 10 MB.'**
  String get ckProofTooLarge;

  /// No description provided for @flashSaleEnds.
  ///
  /// In en, this message translates to:
  /// **'Flash sale ends in {time}'**
  String flashSaleEnds(String time);

  /// No description provided for @installmentsTitle.
  ///
  /// In en, this message translates to:
  /// **'Pay in installments'**
  String get installmentsTitle;

  /// No description provided for @couponCopied.
  ///
  /// In en, this message translates to:
  /// **'Code {code} copied'**
  String couponCopied(String code);

  /// No description provided for @getItBy.
  ///
  /// In en, this message translates to:
  /// **'Get it {date}'**
  String getItBy(String date);

  /// No description provided for @orderWithin.
  ///
  /// In en, this message translates to:
  /// **'Order within {time}'**
  String orderWithin(String time);

  /// No description provided for @free.
  ///
  /// In en, this message translates to:
  /// **'Free'**
  String get free;

  /// No description provided for @today.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get today;

  /// No description provided for @moreDeliveryOptions.
  ///
  /// In en, this message translates to:
  /// **'More delivery options'**
  String get moreDeliveryOptions;

  /// No description provided for @onlyLeft.
  ///
  /// In en, this message translates to:
  /// **'Only {count} left in stock — order soon'**
  String onlyLeft(int count);

  /// No description provided for @outOfStock.
  ///
  /// In en, this message translates to:
  /// **'Out of stock'**
  String get outOfStock;

  /// No description provided for @selectedValue.
  ///
  /// In en, this message translates to:
  /// **'{name}: {value}'**
  String selectedValue(String name, String value);

  /// No description provided for @unavailable.
  ///
  /// In en, this message translates to:
  /// **'Unavailable'**
  String get unavailable;

  /// No description provided for @hassleFree.
  ///
  /// In en, this message translates to:
  /// **'Hassle-free shopping'**
  String get hassleFree;

  /// No description provided for @easyReturns.
  ///
  /// In en, this message translates to:
  /// **'Easy returns'**
  String get easyReturns;

  /// No description provided for @warrantyMonths.
  ///
  /// In en, this message translates to:
  /// **'{months}-month warranty'**
  String warrantyMonths(int months);

  /// No description provided for @codAvailable.
  ///
  /// In en, this message translates to:
  /// **'Cash on delivery available'**
  String get codAvailable;

  /// No description provided for @securePayments.
  ///
  /// In en, this message translates to:
  /// **'Secure payments'**
  String get securePayments;

  /// No description provided for @positiveRatings.
  ///
  /// In en, this message translates to:
  /// **'{pct}% positive ratings'**
  String positiveRatings(int pct);

  /// No description provided for @itemAsShown.
  ///
  /// In en, this message translates to:
  /// **'Item as shown {pct}%'**
  String itemAsShown(int pct);

  /// No description provided for @partnerSince.
  ///
  /// In en, this message translates to:
  /// **'Partner since {years}+ years'**
  String partnerSince(int years);

  /// No description provided for @moreOffersFrom.
  ///
  /// In en, this message translates to:
  /// **'{count} more offers from'**
  String moreOffersFrom(int count);

  /// No description provided for @protectPurchase.
  ///
  /// In en, this message translates to:
  /// **'Protect your purchase'**
  String get protectPurchase;

  /// No description provided for @noWarranty.
  ///
  /// In en, this message translates to:
  /// **'No extra warranty'**
  String get noWarranty;

  /// No description provided for @productOverview.
  ///
  /// In en, this message translates to:
  /// **'Product overview'**
  String get productOverview;

  /// No description provided for @highlights.
  ///
  /// In en, this message translates to:
  /// **'Highlights'**
  String get highlights;

  /// No description provided for @specifications.
  ///
  /// In en, this message translates to:
  /// **'Specifications'**
  String get specifications;

  /// No description provided for @description.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get description;

  /// No description provided for @boughtTogether.
  ///
  /// In en, this message translates to:
  /// **'Frequently bought together'**
  String get boughtTogether;

  /// No description provided for @totalForItems.
  ///
  /// In en, this message translates to:
  /// **'Total for {count} items'**
  String totalForItems(int count);

  /// No description provided for @addNToCart.
  ///
  /// In en, this message translates to:
  /// **'Add {count} to cart'**
  String addNToCart(int count);

  /// No description provided for @ratingsReviews.
  ///
  /// In en, this message translates to:
  /// **'Ratings & reviews'**
  String get ratingsReviews;

  /// No description provided for @seeAllReviews.
  ///
  /// In en, this message translates to:
  /// **'See all {count} reviews'**
  String seeAllReviews(int count);

  /// No description provided for @verifiedPurchase.
  ///
  /// In en, this message translates to:
  /// **'Verified purchase'**
  String get verifiedPurchase;

  /// No description provided for @noReviewsYet.
  ///
  /// In en, this message translates to:
  /// **'No reviews yet'**
  String get noReviewsYet;

  /// No description provided for @noReviewsBody.
  ///
  /// In en, this message translates to:
  /// **'Reviews from customers who bought this item will appear here.'**
  String get noReviewsBody;

  /// No description provided for @youMayAlsoLike.
  ///
  /// In en, this message translates to:
  /// **'You may also like'**
  String get youMayAlsoLike;

  /// No description provided for @moreFrom.
  ///
  /// In en, this message translates to:
  /// **'More from {brand}'**
  String moreFrom(String brand);

  /// No description provided for @topPicks.
  ///
  /// In en, this message translates to:
  /// **'Top picks for you'**
  String get topPicks;

  /// No description provided for @recentlyViewed.
  ///
  /// In en, this message translates to:
  /// **'Recently viewed'**
  String get recentlyViewed;

  /// No description provided for @qty.
  ///
  /// In en, this message translates to:
  /// **'QTY'**
  String get qty;

  /// No description provided for @sellerReply.
  ///
  /// In en, this message translates to:
  /// **'Seller reply'**
  String get sellerReply;

  /// No description provided for @helpfulCount.
  ///
  /// In en, this message translates to:
  /// **'{count} found this helpful'**
  String helpfulCount(int count);

  /// No description provided for @searchDeals.
  ///
  /// In en, this message translates to:
  /// **'Search deals'**
  String get searchDeals;

  /// No description provided for @allDeals.
  ///
  /// In en, this message translates to:
  /// **'All deals'**
  String get allDeals;

  /// No description provided for @biggestDiscounts.
  ///
  /// In en, this message translates to:
  /// **'Biggest discounts'**
  String get biggestDiscounts;

  /// No description provided for @popularNow.
  ///
  /// In en, this message translates to:
  /// **'Popular right now'**
  String get popularNow;

  /// No description provided for @noDealsTitle.
  ///
  /// In en, this message translates to:
  /// **'No deals right now'**
  String get noDealsTitle;

  /// No description provided for @noDealsBody.
  ///
  /// In en, this message translates to:
  /// **'New deals drop often. Check back soon.'**
  String get noDealsBody;

  /// No description provided for @wishlistTitle.
  ///
  /// In en, this message translates to:
  /// **'Wishlist'**
  String get wishlistTitle;

  /// No description provided for @allItems.
  ///
  /// In en, this message translates to:
  /// **'All items ({count})'**
  String allItems(int count);

  /// No description provided for @newList.
  ///
  /// In en, this message translates to:
  /// **'New list'**
  String get newList;

  /// No description provided for @listName.
  ///
  /// In en, this message translates to:
  /// **'List name'**
  String get listName;

  /// No description provided for @create.
  ///
  /// In en, this message translates to:
  /// **'Create'**
  String get create;

  /// No description provided for @wishlistEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Your wishlist is empty'**
  String get wishlistEmptyTitle;

  /// No description provided for @wishlistEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Tap the heart on any product to save it here.'**
  String get wishlistEmptyBody;

  /// No description provided for @startShopping.
  ///
  /// In en, this message translates to:
  /// **'Start shopping'**
  String get startShopping;

  /// No description provided for @movedToCart.
  ///
  /// In en, this message translates to:
  /// **'Moved to cart'**
  String get movedToCart;

  /// No description provided for @moveToCart.
  ///
  /// In en, this message translates to:
  /// **'Move to cart'**
  String get moveToCart;

  /// No description provided for @moreFromThisBrand.
  ///
  /// In en, this message translates to:
  /// **'More from this brand'**
  String get moreFromThisBrand;

  /// No description provided for @cartTitle.
  ///
  /// In en, this message translates to:
  /// **'Cart'**
  String get cartTitle;

  /// No description provided for @cartItemsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 item} other{{count} items}}'**
  String cartItemsCount(int count);

  /// No description provided for @cartEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Your cart is empty'**
  String get cartEmptyTitle;

  /// No description provided for @cartEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'What are you waiting for?'**
  String get cartEmptyBody;

  /// No description provided for @cartBestsellers.
  ///
  /// In en, this message translates to:
  /// **'Bestsellers for you'**
  String get cartBestsellers;

  /// No description provided for @cartYouMightLike.
  ///
  /// In en, this message translates to:
  /// **'You might also like'**
  String get cartYouMightLike;

  /// No description provided for @cartCheckout.
  ///
  /// In en, this message translates to:
  /// **'Checkout'**
  String get cartCheckout;

  /// No description provided for @cartSaved.
  ///
  /// In en, this message translates to:
  /// **'{amount} saved!'**
  String cartSaved(String amount);

  /// No description provided for @cartRemoved.
  ///
  /// In en, this message translates to:
  /// **'Item removed from cart'**
  String get cartRemoved;

  /// No description provided for @cartUndo.
  ///
  /// In en, this message translates to:
  /// **'Undo'**
  String get cartUndo;

  /// No description provided for @cartOutOfStock.
  ///
  /// In en, this message translates to:
  /// **'Out of stock — remove it to check out'**
  String get cartOutOfStock;

  /// No description provided for @cartPriceChanged.
  ///
  /// In en, this message translates to:
  /// **'Price changed since you added it'**
  String get cartPriceChanged;

  /// No description provided for @cartOnlyLeft.
  ///
  /// In en, this message translates to:
  /// **'Only {count} left in stock'**
  String cartOnlyLeft(int count);

  /// No description provided for @cartSoldBy.
  ///
  /// In en, this message translates to:
  /// **'Sold by {name}'**
  String cartSoldBy(String name);

  /// No description provided for @cartGetIt.
  ///
  /// In en, this message translates to:
  /// **'Get it {date}'**
  String cartGetIt(String date);

  /// No description provided for @cartShipmentStandard.
  ///
  /// In en, this message translates to:
  /// **'Standard delivery'**
  String get cartShipmentStandard;

  /// No description provided for @cartGroupFreeDelivery.
  ///
  /// In en, this message translates to:
  /// **'Free delivery on this shipment'**
  String get cartGroupFreeDelivery;

  /// No description provided for @cartOrderSummary.
  ///
  /// In en, this message translates to:
  /// **'Order summary'**
  String get cartOrderSummary;

  /// No description provided for @cartSubtotalItems.
  ///
  /// In en, this message translates to:
  /// **'Subtotal ({count, plural, =1{1 item} other{{count} items}})'**
  String cartSubtotalItems(int count);

  /// No description provided for @cartShippingFee.
  ///
  /// In en, this message translates to:
  /// **'Shipping'**
  String get cartShippingFee;

  /// No description provided for @cartDiscount.
  ///
  /// In en, this message translates to:
  /// **'Discount'**
  String get cartDiscount;

  /// No description provided for @cartTax.
  ///
  /// In en, this message translates to:
  /// **'VAT'**
  String get cartTax;

  /// No description provided for @cartWarranty.
  ///
  /// In en, this message translates to:
  /// **'Warranty'**
  String get cartWarranty;

  /// No description provided for @cartWalletCredit.
  ///
  /// In en, this message translates to:
  /// **'Wallet credit'**
  String get cartWalletCredit;

  /// No description provided for @cartTotalLabel.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get cartTotalLabel;

  /// No description provided for @cartTaxIncluded.
  ///
  /// In en, this message translates to:
  /// **'Inclusive of VAT'**
  String get cartTaxIncluded;

  /// No description provided for @cartCouponTitle.
  ///
  /// In en, this message translates to:
  /// **'Coupons & offers'**
  String get cartCouponTitle;

  /// No description provided for @cartCouponHint.
  ///
  /// In en, this message translates to:
  /// **'Enter coupon code'**
  String get cartCouponHint;

  /// No description provided for @cartCouponApplied.
  ///
  /// In en, this message translates to:
  /// **'Coupon {code} applied'**
  String cartCouponApplied(String code);

  /// No description provided for @cartCouponRemoved.
  ///
  /// In en, this message translates to:
  /// **'Coupon removed'**
  String get cartCouponRemoved;

  /// No description provided for @cartCouponApply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get cartCouponApply;

  /// No description provided for @cartCouponRemove.
  ///
  /// In en, this message translates to:
  /// **'Remove'**
  String get cartCouponRemove;

  /// No description provided for @cartOffersAvailable.
  ///
  /// In en, this message translates to:
  /// **'Offers for your cart'**
  String get cartOffersAvailable;

  /// No description provided for @cartOfferSave.
  ///
  /// In en, this message translates to:
  /// **'Save {amount}'**
  String cartOfferSave(String amount);

  /// No description provided for @cartUseWallet.
  ///
  /// In en, this message translates to:
  /// **'Use wallet credit'**
  String get cartUseWallet;

  /// No description provided for @cartWalletBalance.
  ///
  /// In en, this message translates to:
  /// **'Balance {amount}'**
  String cartWalletBalance(String amount);

  /// No description provided for @cartGiftCardHint.
  ///
  /// In en, this message translates to:
  /// **'Have a gift card? Redeem it to your wallet'**
  String get cartGiftCardHint;

  /// No description provided for @cartExpires.
  ///
  /// In en, this message translates to:
  /// **'Items in your cart are reserved until {date}'**
  String cartExpires(String date);

  /// No description provided for @cartLoginToCheckout.
  ///
  /// In en, this message translates to:
  /// **'Log in to check out'**
  String get cartLoginToCheckout;

  /// No description provided for @cartLoginBody.
  ///
  /// In en, this message translates to:
  /// **'Your cart will be saved to your account.'**
  String get cartLoginBody;

  /// No description provided for @cartWarrantyAdd.
  ///
  /// In en, this message translates to:
  /// **'Add protection'**
  String get cartWarrantyAdd;

  /// No description provided for @cartWarrantyNone.
  ///
  /// In en, this message translates to:
  /// **'No protection'**
  String get cartWarrantyNone;

  /// No description provided for @cartClear.
  ///
  /// In en, this message translates to:
  /// **'Clear cart'**
  String get cartClear;

  /// No description provided for @cartClearConfirm.
  ///
  /// In en, this message translates to:
  /// **'Remove all items from your cart?'**
  String get cartClearConfirm;

  /// No description provided for @cartInstallments.
  ///
  /// In en, this message translates to:
  /// **'Pay in instalments'**
  String get cartInstallments;

  /// No description provided for @checkoutTitle.
  ///
  /// In en, this message translates to:
  /// **'Checkout'**
  String get checkoutTitle;

  /// No description provided for @checkoutStepAddress.
  ///
  /// In en, this message translates to:
  /// **'Address'**
  String get checkoutStepAddress;

  /// No description provided for @checkoutStepShipping.
  ///
  /// In en, this message translates to:
  /// **'Shipping'**
  String get checkoutStepShipping;

  /// No description provided for @checkoutStepPayment.
  ///
  /// In en, this message translates to:
  /// **'Payment'**
  String get checkoutStepPayment;

  /// No description provided for @checkoutStepReview.
  ///
  /// In en, this message translates to:
  /// **'Review'**
  String get checkoutStepReview;

  /// No description provided for @checkoutDeliverTo.
  ///
  /// In en, this message translates to:
  /// **'Deliver to'**
  String get checkoutDeliverTo;

  /// No description provided for @checkoutDefault.
  ///
  /// In en, this message translates to:
  /// **'Default'**
  String get checkoutDefault;

  /// No description provided for @checkoutAddAddress.
  ///
  /// In en, this message translates to:
  /// **'+ Add new address'**
  String get checkoutAddAddress;

  /// No description provided for @checkoutNoAddress.
  ///
  /// In en, this message translates to:
  /// **'Add a delivery address to continue'**
  String get checkoutNoAddress;

  /// No description provided for @checkoutReceiverRow.
  ///
  /// In en, this message translates to:
  /// **'Sending to someone else? Add receiver'**
  String get checkoutReceiverRow;

  /// No description provided for @checkoutReceiver.
  ///
  /// In en, this message translates to:
  /// **'Receiver'**
  String get checkoutReceiver;

  /// No description provided for @checkoutReceiverMe.
  ///
  /// In en, this message translates to:
  /// **'Me (address contact)'**
  String get checkoutReceiverMe;

  /// No description provided for @checkoutReceiverAdd.
  ///
  /// In en, this message translates to:
  /// **'Add receiver'**
  String get checkoutReceiverAdd;

  /// No description provided for @checkoutReceiverName.
  ///
  /// In en, this message translates to:
  /// **'Receiver name'**
  String get checkoutReceiverName;

  /// No description provided for @checkoutReceiverPhone.
  ///
  /// In en, this message translates to:
  /// **'Receiver mobile'**
  String get checkoutReceiverPhone;

  /// No description provided for @checkoutContinueShipping.
  ///
  /// In en, this message translates to:
  /// **'Continue to shipping'**
  String get checkoutContinueShipping;

  /// No description provided for @checkoutContinuePayment.
  ///
  /// In en, this message translates to:
  /// **'Continue to payment'**
  String get checkoutContinuePayment;

  /// No description provided for @checkoutReviewOrder.
  ///
  /// In en, this message translates to:
  /// **'Review order'**
  String get checkoutReviewOrder;

  /// No description provided for @checkoutPlaceOrder.
  ///
  /// In en, this message translates to:
  /// **'Place order'**
  String get checkoutPlaceOrder;

  /// No description provided for @checkoutShipmentOf.
  ///
  /// In en, this message translates to:
  /// **'Shipment {index} of {total}'**
  String checkoutShipmentOf(int index, int total);

  /// No description provided for @checkoutShipmentItems.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 item} other{{count} items}}'**
  String checkoutShipmentItems(int count);

  /// No description provided for @checkoutDeliveryDays.
  ///
  /// In en, this message translates to:
  /// **'Delivery in {min}–{max} days'**
  String checkoutDeliveryDays(String min, String max);

  /// No description provided for @checkoutDeliveryInstructions.
  ///
  /// In en, this message translates to:
  /// **'Delivery instructions'**
  String get checkoutDeliveryInstructions;

  /// No description provided for @checkoutNotes.
  ///
  /// In en, this message translates to:
  /// **'Notes for the seller (optional)'**
  String get checkoutNotes;

  /// No description provided for @checkoutPayWith.
  ///
  /// In en, this message translates to:
  /// **'Pay with'**
  String get checkoutPayWith;

  /// No description provided for @checkoutCodFee.
  ///
  /// In en, this message translates to:
  /// **'+ {amount} COD fee'**
  String checkoutCodFee(String amount);

  /// No description provided for @checkoutGatewayFee.
  ///
  /// In en, this message translates to:
  /// **'+ {amount} fee'**
  String checkoutGatewayFee(String amount);

  /// No description provided for @checkoutCardHint.
  ///
  /// In en, this message translates to:
  /// **'Visa, Mastercard · secure web checkout'**
  String get checkoutCardHint;

  /// No description provided for @checkoutBankHint.
  ///
  /// In en, this message translates to:
  /// **'Upload proof after placing the order'**
  String get checkoutBankHint;

  /// No description provided for @checkoutWalletHint.
  ///
  /// In en, this message translates to:
  /// **'Pay with your wallet balance'**
  String get checkoutWalletHint;

  /// No description provided for @checkoutCodHint.
  ///
  /// In en, this message translates to:
  /// **'Pay in cash when your order arrives'**
  String get checkoutCodHint;

  /// No description provided for @checkoutNoGateways.
  ///
  /// In en, this message translates to:
  /// **'No payment methods are available for this order.'**
  String get checkoutNoGateways;

  /// No description provided for @checkoutRedeemGiftCard.
  ///
  /// In en, this message translates to:
  /// **'Redeem a gift card to your wallet'**
  String get checkoutRedeemGiftCard;

  /// No description provided for @checkoutGiftCardCode.
  ///
  /// In en, this message translates to:
  /// **'Gift card code'**
  String get checkoutGiftCardCode;

  /// No description provided for @checkoutGiftCardRedeemed.
  ///
  /// In en, this message translates to:
  /// **'Gift card redeemed to your wallet'**
  String get checkoutGiftCardRedeemed;

  /// No description provided for @checkoutChange.
  ///
  /// In en, this message translates to:
  /// **'Change'**
  String get checkoutChange;

  /// No description provided for @checkoutItemsShipments.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 item} other{{count} items}} · {shipments, plural, =1{1 shipment} other{{shipments} shipments}}'**
  String checkoutItemsShipments(int count, int shipments);

  /// No description provided for @checkoutTotalToPay.
  ///
  /// In en, this message translates to:
  /// **'Total to pay'**
  String get checkoutTotalToPay;

  /// No description provided for @checkoutYouSave.
  ///
  /// In en, this message translates to:
  /// **'You save {amount}'**
  String checkoutYouSave(String amount);

  /// No description provided for @checkoutCodFeeRow.
  ///
  /// In en, this message translates to:
  /// **'COD fee'**
  String get checkoutCodFeeRow;

  /// No description provided for @checkoutCouponRow.
  ///
  /// In en, this message translates to:
  /// **'Coupon {code}'**
  String checkoutCouponRow(String code);

  /// No description provided for @checkoutLoyalty.
  ///
  /// In en, this message translates to:
  /// **'Loyalty discount'**
  String get checkoutLoyalty;

  /// No description provided for @checkoutGiftCard.
  ///
  /// In en, this message translates to:
  /// **'Gift card'**
  String get checkoutGiftCard;

  /// No description provided for @checkoutCustoms.
  ///
  /// In en, this message translates to:
  /// **'Customs duty'**
  String get checkoutCustoms;

  /// No description provided for @checkoutGatewayFeeRow.
  ///
  /// In en, this message translates to:
  /// **'Payment fee'**
  String get checkoutGatewayFeeRow;

  /// No description provided for @checkoutSubsidy.
  ///
  /// In en, this message translates to:
  /// **'Delivery subsidy'**
  String get checkoutSubsidy;

  /// No description provided for @checkoutTerms.
  ///
  /// In en, this message translates to:
  /// **'By placing your order you agree to Nawy\'s Terms of use and Privacy policy.'**
  String get checkoutTerms;

  /// No description provided for @checkoutFailedTitle.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t place your order'**
  String get checkoutFailedTitle;

  /// No description provided for @checkoutPaymentCancelled.
  ///
  /// In en, this message translates to:
  /// **'Payment was cancelled. Your order is saved; you can try again.'**
  String get checkoutPaymentCancelled;

  /// No description provided for @checkoutPaymentTitle.
  ///
  /// In en, this message translates to:
  /// **'Secure payment'**
  String get checkoutPaymentTitle;

  /// No description provided for @checkoutPaymentWeb.
  ///
  /// In en, this message translates to:
  /// **'Complete the payment in the new tab, then come back.'**
  String get checkoutPaymentWeb;

  /// No description provided for @checkoutPaymentDone.
  ///
  /// In en, this message translates to:
  /// **'I\'ve completed the payment'**
  String get checkoutPaymentDone;

  /// No description provided for @checkoutPaymentOpen.
  ///
  /// In en, this message translates to:
  /// **'Open payment page'**
  String get checkoutPaymentOpen;

  /// No description provided for @checkoutContractRequired.
  ///
  /// In en, this message translates to:
  /// **'This order needs a signed contract. Please finish it on the website.'**
  String get checkoutContractRequired;

  /// No description provided for @addressAddTitle.
  ///
  /// In en, this message translates to:
  /// **'Add address'**
  String get addressAddTitle;

  /// No description provided for @addressEditTitle.
  ///
  /// In en, this message translates to:
  /// **'Edit address'**
  String get addressEditTitle;

  /// No description provided for @addressRecipient.
  ///
  /// In en, this message translates to:
  /// **'Recipient name'**
  String get addressRecipient;

  /// No description provided for @addressPhone.
  ///
  /// In en, this message translates to:
  /// **'Mobile number'**
  String get addressPhone;

  /// No description provided for @addressCity.
  ///
  /// In en, this message translates to:
  /// **'City'**
  String get addressCity;

  /// No description provided for @addressCityPick.
  ///
  /// In en, this message translates to:
  /// **'Select city'**
  String get addressCityPick;

  /// No description provided for @addressArea.
  ///
  /// In en, this message translates to:
  /// **'Area'**
  String get addressArea;

  /// No description provided for @addressStreet.
  ///
  /// In en, this message translates to:
  /// **'Street & building'**
  String get addressStreet;

  /// No description provided for @addressStreetHint.
  ///
  /// In en, this message translates to:
  /// **'Street name, building / villa no.'**
  String get addressStreetHint;

  /// No description provided for @addressBuilding.
  ///
  /// In en, this message translates to:
  /// **'Building'**
  String get addressBuilding;

  /// No description provided for @addressFloor.
  ///
  /// In en, this message translates to:
  /// **'Floor'**
  String get addressFloor;

  /// No description provided for @addressApartment.
  ///
  /// In en, this message translates to:
  /// **'Apartment'**
  String get addressApartment;

  /// No description provided for @addressLandmark.
  ///
  /// In en, this message translates to:
  /// **'Landmark (optional)'**
  String get addressLandmark;

  /// No description provided for @addressTypeHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get addressTypeHome;

  /// No description provided for @addressTypeWork.
  ///
  /// In en, this message translates to:
  /// **'Work'**
  String get addressTypeWork;

  /// No description provided for @addressTypeOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get addressTypeOther;

  /// No description provided for @addressMakeDefault.
  ///
  /// In en, this message translates to:
  /// **'Set as default address'**
  String get addressMakeDefault;

  /// No description provided for @addressSave.
  ///
  /// In en, this message translates to:
  /// **'Save address'**
  String get addressSave;

  /// No description provided for @addressRequired.
  ///
  /// In en, this message translates to:
  /// **'Required'**
  String get addressRequired;

  /// No description provided for @addressCodUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Cash on delivery isn\'t available in this city'**
  String get addressCodUnavailable;

  /// No description provided for @addressSaved.
  ///
  /// In en, this message translates to:
  /// **'Address saved'**
  String get addressSaved;

  /// No description provided for @orderSuccessTitle.
  ///
  /// In en, this message translates to:
  /// **'Order placed!'**
  String get orderSuccessTitle;

  /// No description provided for @orderSuccessBody.
  ///
  /// In en, this message translates to:
  /// **'Thank you, {name}. We\'ve sent the details to your email.'**
  String orderSuccessBody(String name);

  /// No description provided for @orderNumber.
  ///
  /// In en, this message translates to:
  /// **'Order number'**
  String get orderNumber;

  /// No description provided for @orderExpected.
  ///
  /// In en, this message translates to:
  /// **'Expected delivery'**
  String get orderExpected;

  /// No description provided for @orderPayment.
  ///
  /// In en, this message translates to:
  /// **'Payment'**
  String get orderPayment;

  /// No description provided for @orderTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get orderTotal;

  /// No description provided for @orderTrack.
  ///
  /// In en, this message translates to:
  /// **'Track order'**
  String get orderTrack;

  /// No description provided for @ordersTitle.
  ///
  /// In en, this message translates to:
  /// **'My orders'**
  String get ordersTitle;

  /// No description provided for @ordersAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get ordersAll;

  /// No description provided for @ordersInProgress.
  ///
  /// In en, this message translates to:
  /// **'In progress'**
  String get ordersInProgress;

  /// No description provided for @ordersDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get ordersDelivered;

  /// No description provided for @ordersCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get ordersCancelled;

  /// No description provided for @ordersReturns.
  ///
  /// In en, this message translates to:
  /// **'Returns'**
  String get ordersReturns;

  /// No description provided for @ordersEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No orders yet'**
  String get ordersEmptyTitle;

  /// No description provided for @ordersEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'When you place an order, it will show up here.'**
  String get ordersEmptyBody;

  /// No description provided for @ordersPlacedOn.
  ///
  /// In en, this message translates to:
  /// **'Placed {date}'**
  String ordersPlacedOn(String date);

  /// No description provided for @ordersArriving.
  ///
  /// In en, this message translates to:
  /// **'Arriving {date}'**
  String ordersArriving(String date);

  /// No description provided for @ordersDeliveredOn.
  ///
  /// In en, this message translates to:
  /// **'Delivered on {date}'**
  String ordersDeliveredOn(String date);

  /// No description provided for @ordersCancelledByYou.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get ordersCancelledByYou;

  /// No description provided for @orderDetailTitle.
  ///
  /// In en, this message translates to:
  /// **'Order {number}'**
  String orderDetailTitle(String number);

  /// No description provided for @orderShipment.
  ///
  /// In en, this message translates to:
  /// **'Shipment {index} · {count, plural, =1{1 item} other{{count} items}}'**
  String orderShipment(int index, int count);

  /// No description provided for @orderQtyPrice.
  ///
  /// In en, this message translates to:
  /// **'Qty {qty} · {price}'**
  String orderQtyPrice(int qty, String price);

  /// No description provided for @orderTrackShipment.
  ///
  /// In en, this message translates to:
  /// **'Track shipment'**
  String get orderTrackShipment;

  /// No description provided for @orderPaymentSummary.
  ///
  /// In en, this message translates to:
  /// **'Payment summary'**
  String get orderPaymentSummary;

  /// No description provided for @orderInvoice.
  ///
  /// In en, this message translates to:
  /// **'Download invoice'**
  String get orderInvoice;

  /// No description provided for @orderRequestReturn.
  ///
  /// In en, this message translates to:
  /// **'Request a return'**
  String get orderRequestReturn;

  /// No description provided for @orderReturnItem.
  ///
  /// In en, this message translates to:
  /// **'Return item'**
  String get orderReturnItem;

  /// No description provided for @orderWriteReview.
  ///
  /// In en, this message translates to:
  /// **'Write a review'**
  String get orderWriteReview;

  /// No description provided for @orderCancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel order'**
  String get orderCancel;

  /// No description provided for @orderOpenDispute.
  ///
  /// In en, this message translates to:
  /// **'Report a problem'**
  String get orderOpenDispute;

  /// No description provided for @orderDeliveryOtp.
  ///
  /// In en, this message translates to:
  /// **'Delivery code'**
  String get orderDeliveryOtp;

  /// No description provided for @orderDeliveryOtpBody.
  ///
  /// In en, this message translates to:
  /// **'Share the code we sent you by SMS with the courier at delivery.'**
  String get orderDeliveryOtpBody;

  /// No description provided for @orderDeliveryOtpVerified.
  ///
  /// In en, this message translates to:
  /// **'Delivery code verified'**
  String get orderDeliveryOtpVerified;

  /// No description provided for @orderCourier.
  ///
  /// In en, this message translates to:
  /// **'Courier: {name}'**
  String orderCourier(String name);

  /// No description provided for @orderBankTransfer.
  ///
  /// In en, this message translates to:
  /// **'Bank transfer details'**
  String get orderBankTransfer;

  /// No description provided for @orderRefunds.
  ///
  /// In en, this message translates to:
  /// **'Refunds'**
  String get orderRefunds;

  /// No description provided for @orderStatusHistory.
  ///
  /// In en, this message translates to:
  /// **'Status history'**
  String get orderStatusHistory;

  /// No description provided for @trackingTitle.
  ///
  /// In en, this message translates to:
  /// **'Track shipment'**
  String get trackingTitle;

  /// No description provided for @trackingAwb.
  ///
  /// In en, this message translates to:
  /// **'{carrier} · AWB {number}'**
  String trackingAwb(String carrier, String number);

  /// No description provided for @trackingCopied.
  ///
  /// In en, this message translates to:
  /// **'Tracking number copied'**
  String get trackingCopied;

  /// No description provided for @trackingNoEvents.
  ///
  /// In en, this message translates to:
  /// **'Tracking updates will appear here once the seller ships your order.'**
  String get trackingNoEvents;

  /// No description provided for @trackingHelp.
  ///
  /// In en, this message translates to:
  /// **'Need help with this order?'**
  String get trackingHelp;

  /// No description provided for @trackingExpected.
  ///
  /// In en, this message translates to:
  /// **'Expected {date}'**
  String trackingExpected(String date);

  /// No description provided for @statusPlaced.
  ///
  /// In en, this message translates to:
  /// **'Order placed'**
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

  /// No description provided for @statusPacked.
  ///
  /// In en, this message translates to:
  /// **'Packed'**
  String get statusPacked;

  /// No description provided for @statusShipped.
  ///
  /// In en, this message translates to:
  /// **'Shipped'**
  String get statusShipped;

  /// No description provided for @statusOutForDelivery.
  ///
  /// In en, this message translates to:
  /// **'Out for delivery'**
  String get statusOutForDelivery;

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

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusRefunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get statusRefunded;

  /// No description provided for @statusDisputed.
  ///
  /// In en, this message translates to:
  /// **'Disputed'**
  String get statusDisputed;

  /// No description provided for @statusPartiallyShipped.
  ///
  /// In en, this message translates to:
  /// **'Partially shipped'**
  String get statusPartiallyShipped;

  /// No description provided for @statusPartiallyDelivered.
  ///
  /// In en, this message translates to:
  /// **'Partially delivered'**
  String get statusPartiallyDelivered;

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

  /// No description provided for @paymentStatusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get paymentStatusPaid;

  /// No description provided for @paymentStatusPending.
  ///
  /// In en, this message translates to:
  /// **'Payment pending'**
  String get paymentStatusPending;

  /// No description provided for @invoiceTitle.
  ///
  /// In en, this message translates to:
  /// **'Invoice'**
  String get invoiceTitle;

  /// No description provided for @invoiceShare.
  ///
  /// In en, this message translates to:
  /// **'Share PDF'**
  String get invoiceShare;

  /// No description provided for @invoiceBillTo.
  ///
  /// In en, this message translates to:
  /// **'Deliver to'**
  String get invoiceBillTo;

  /// No description provided for @invoiceSeller.
  ///
  /// In en, this message translates to:
  /// **'Seller: {name}'**
  String invoiceSeller(String name);

  /// No description provided for @invoiceItem.
  ///
  /// In en, this message translates to:
  /// **'Item'**
  String get invoiceItem;

  /// No description provided for @invoiceQty.
  ///
  /// In en, this message translates to:
  /// **'Qty'**
  String get invoiceQty;

  /// No description provided for @invoiceAmount.
  ///
  /// In en, this message translates to:
  /// **'Amount'**
  String get invoiceAmount;

  /// No description provided for @cancelTitle.
  ///
  /// In en, this message translates to:
  /// **'Cancel order'**
  String get cancelTitle;

  /// No description provided for @cancelWhy.
  ///
  /// In en, this message translates to:
  /// **'Why are you cancelling?'**
  String get cancelWhy;

  /// No description provided for @cancelReasonChangedMind.
  ///
  /// In en, this message translates to:
  /// **'I changed my mind'**
  String get cancelReasonChangedMind;

  /// No description provided for @cancelReasonBetterPrice.
  ///
  /// In en, this message translates to:
  /// **'Found a better price'**
  String get cancelReasonBetterPrice;

  /// No description provided for @cancelReasonDelivery.
  ///
  /// In en, this message translates to:
  /// **'Delivery takes too long'**
  String get cancelReasonDelivery;

  /// No description provided for @cancelReasonWrongItem.
  ///
  /// In en, this message translates to:
  /// **'Ordered the wrong item'**
  String get cancelReasonWrongItem;

  /// No description provided for @cancelReasonOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get cancelReasonOther;

  /// No description provided for @cancelDetails.
  ///
  /// In en, this message translates to:
  /// **'Tell us more (optional)'**
  String get cancelDetails;

  /// No description provided for @cancelConfirm.
  ///
  /// In en, this message translates to:
  /// **'Cancel order'**
  String get cancelConfirm;

  /// No description provided for @cancelDone.
  ///
  /// In en, this message translates to:
  /// **'Your order was cancelled'**
  String get cancelDone;

  /// No description provided for @cancelSubOrderNote.
  ///
  /// In en, this message translates to:
  /// **'The whole order is cancelled; single shipments can\'t be cancelled from the app.'**
  String get cancelSubOrderNote;

  /// No description provided for @returnTitle.
  ///
  /// In en, this message translates to:
  /// **'Request a return'**
  String get returnTitle;

  /// No description provided for @returnPickItems.
  ///
  /// In en, this message translates to:
  /// **'Which items?'**
  String get returnPickItems;

  /// No description provided for @returnReason.
  ///
  /// In en, this message translates to:
  /// **'Reason'**
  String get returnReason;

  /// No description provided for @returnType.
  ///
  /// In en, this message translates to:
  /// **'What would you like?'**
  String get returnType;

  /// No description provided for @returnTypeRefund.
  ///
  /// In en, this message translates to:
  /// **'Refund'**
  String get returnTypeRefund;

  /// No description provided for @returnTypeExchange.
  ///
  /// In en, this message translates to:
  /// **'Exchange'**
  String get returnTypeExchange;

  /// No description provided for @returnTypeCredit.
  ///
  /// In en, this message translates to:
  /// **'Store credit'**
  String get returnTypeCredit;

  /// No description provided for @returnComments.
  ///
  /// In en, this message translates to:
  /// **'Comments (optional)'**
  String get returnComments;

  /// No description provided for @returnPhotos.
  ///
  /// In en, this message translates to:
  /// **'Photos (optional, up to 5)'**
  String get returnPhotos;

  /// No description provided for @returnSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit request'**
  String get returnSubmit;

  /// No description provided for @returnDone.
  ///
  /// In en, this message translates to:
  /// **'Return request {number} submitted'**
  String returnDone(String number);

  /// No description provided for @returnNoneEligible.
  ///
  /// In en, this message translates to:
  /// **'No items in this order can be returned right now.'**
  String get returnNoneEligible;

  /// No description provided for @reasonChangedMind.
  ///
  /// In en, this message translates to:
  /// **'Changed my mind'**
  String get reasonChangedMind;

  /// No description provided for @reasonWrongItem.
  ///
  /// In en, this message translates to:
  /// **'Wrong item'**
  String get reasonWrongItem;

  /// No description provided for @reasonDefective.
  ///
  /// In en, this message translates to:
  /// **'Defective'**
  String get reasonDefective;

  /// No description provided for @reasonDamaged.
  ///
  /// In en, this message translates to:
  /// **'Damaged'**
  String get reasonDamaged;

  /// No description provided for @reasonNotAsDescribed.
  ///
  /// In en, this message translates to:
  /// **'Not as described'**
  String get reasonNotAsDescribed;

  /// No description provided for @reasonSizeIssue.
  ///
  /// In en, this message translates to:
  /// **'Size issue'**
  String get reasonSizeIssue;

  /// No description provided for @reasonQualityIssue.
  ///
  /// In en, this message translates to:
  /// **'Quality issue'**
  String get reasonQualityIssue;

  /// No description provided for @reasonArrivedLate.
  ///
  /// In en, this message translates to:
  /// **'Arrived late'**
  String get reasonArrivedLate;

  /// No description provided for @reasonOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get reasonOther;

  /// No description provided for @reasonItemNotReceived.
  ///
  /// In en, this message translates to:
  /// **'Item not received'**
  String get reasonItemNotReceived;

  /// No description provided for @reasonCounterfeit.
  ///
  /// In en, this message translates to:
  /// **'Counterfeit'**
  String get reasonCounterfeit;

  /// No description provided for @reasonSellerUnresponsive.
  ///
  /// In en, this message translates to:
  /// **'Seller not responding'**
  String get reasonSellerUnresponsive;

  /// No description provided for @reasonRefundNotReceived.
  ///
  /// In en, this message translates to:
  /// **'Refund not received'**
  String get reasonRefundNotReceived;

  /// No description provided for @reviewTitle.
  ///
  /// In en, this message translates to:
  /// **'Write a review'**
  String get reviewTitle;

  /// No description provided for @reviewRate.
  ///
  /// In en, this message translates to:
  /// **'How would you rate it?'**
  String get reviewRate;

  /// No description provided for @reviewComment.
  ///
  /// In en, this message translates to:
  /// **'Your review (optional)'**
  String get reviewComment;

  /// No description provided for @reviewPhotos.
  ///
  /// In en, this message translates to:
  /// **'Add photos (up to 5)'**
  String get reviewPhotos;

  /// No description provided for @reviewSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit review'**
  String get reviewSubmit;

  /// No description provided for @reviewDone.
  ///
  /// In en, this message translates to:
  /// **'Thanks for your review!'**
  String get reviewDone;

  /// No description provided for @reviewNoneEligible.
  ///
  /// In en, this message translates to:
  /// **'Items can be reviewed after delivery.'**
  String get reviewNoneEligible;

  /// No description provided for @disputeTitle.
  ///
  /// In en, this message translates to:
  /// **'Report a problem'**
  String get disputeTitle;

  /// No description provided for @disputeDescription.
  ///
  /// In en, this message translates to:
  /// **'Describe the problem'**
  String get disputeDescription;

  /// No description provided for @disputeSubmit.
  ///
  /// In en, this message translates to:
  /// **'Open dispute'**
  String get disputeSubmit;

  /// No description provided for @disputeDone.
  ///
  /// In en, this message translates to:
  /// **'Dispute {number} opened'**
  String disputeDone(String number);

  /// No description provided for @disputeMessages.
  ///
  /// In en, this message translates to:
  /// **'Messages'**
  String get disputeMessages;

  /// No description provided for @disputeMessageHint.
  ///
  /// In en, this message translates to:
  /// **'Write a message'**
  String get disputeMessageHint;

  /// No description provided for @disputeSend.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get disputeSend;

  /// No description provided for @disputesTitle.
  ///
  /// In en, this message translates to:
  /// **'Disputes'**
  String get disputesTitle;

  /// No description provided for @disputesEmpty.
  ///
  /// In en, this message translates to:
  /// **'No disputes'**
  String get disputesEmpty;

  /// No description provided for @returnsTitle.
  ///
  /// In en, this message translates to:
  /// **'Returns'**
  String get returnsTitle;

  /// No description provided for @returnsEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No returns'**
  String get returnsEmptyTitle;

  /// No description provided for @returnsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Return requests you make will show up here.'**
  String get returnsEmptyBody;

  /// No description provided for @returnRefundAmount.
  ///
  /// In en, this message translates to:
  /// **'Refund: {amount}'**
  String returnRefundAmount(String amount);

  /// No description provided for @photosAdd.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get photosAdd;

  /// No description provided for @subtotal.
  ///
  /// In en, this message translates to:
  /// **'Subtotal'**
  String get subtotal;

  /// No description provided for @deliveryTogether.
  ///
  /// In en, this message translates to:
  /// **'Get items together'**
  String get deliveryTogether;

  /// No description provided for @deliveryLeaveAtDoor.
  ///
  /// In en, this message translates to:
  /// **'Leave at door'**
  String get deliveryLeaveAtDoor;

  /// No description provided for @checkoutDeliveredBy.
  ///
  /// In en, this message translates to:
  /// **'Get it {date}'**
  String checkoutDeliveredBy(String date);

  /// No description provided for @checkoutOnlyOption.
  ///
  /// In en, this message translates to:
  /// **'Standard delivery'**
  String get checkoutOnlyOption;

  /// No description provided for @checkoutWalletApplied.
  ///
  /// In en, this message translates to:
  /// **'{amount} paid with wallet credit'**
  String checkoutWalletApplied(String amount);

  /// No description provided for @payCod.
  ///
  /// In en, this message translates to:
  /// **'Cash on delivery'**
  String get payCod;

  /// No description provided for @payWallet.
  ///
  /// In en, this message translates to:
  /// **'Wallet'**
  String get payWallet;

  /// No description provided for @payBank.
  ///
  /// In en, this message translates to:
  /// **'Bank transfer'**
  String get payBank;

  /// No description provided for @payCard.
  ///
  /// In en, this message translates to:
  /// **'Card'**
  String get payCard;

  /// No description provided for @invoiceDate.
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get invoiceDate;

  /// No description provided for @statusOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get statusOpen;

  /// No description provided for @statusResolved.
  ///
  /// In en, this message translates to:
  /// **'Resolved'**
  String get statusResolved;

  /// No description provided for @statusApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get statusApproved;

  /// No description provided for @statusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get statusRejected;

  /// No description provided for @acctHi.
  ///
  /// In en, this message translates to:
  /// **'Hi, {name}'**
  String acctHi(String name);

  /// No description provided for @acctMyAccount.
  ///
  /// In en, this message translates to:
  /// **'My account'**
  String get acctMyAccount;

  /// No description provided for @acctActivity.
  ///
  /// In en, this message translates to:
  /// **'Activity'**
  String get acctActivity;

  /// No description provided for @acctSettings.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get acctSettings;

  /// No description provided for @acctOrders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get acctOrders;

  /// No description provided for @acctReturns.
  ///
  /// In en, this message translates to:
  /// **'Returns'**
  String get acctReturns;

  /// No description provided for @acctWishlist.
  ///
  /// In en, this message translates to:
  /// **'Wishlist'**
  String get acctWishlist;

  /// No description provided for @acctCredits.
  ///
  /// In en, this message translates to:
  /// **'Credits'**
  String get acctCredits;

  /// No description provided for @acctProfile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get acctProfile;

  /// No description provided for @acctAddresses.
  ///
  /// In en, this message translates to:
  /// **'Addresses'**
  String get acctAddresses;

  /// No description provided for @acctPayments.
  ///
  /// In en, this message translates to:
  /// **'Payments'**
  String get acctPayments;

  /// No description provided for @acctWallet.
  ///
  /// In en, this message translates to:
  /// **'Wallet & credits'**
  String get acctWallet;

  /// No description provided for @acctGiftCards.
  ///
  /// In en, this message translates to:
  /// **'Gift cards'**
  String get acctGiftCards;

  /// No description provided for @acctWarranties.
  ///
  /// In en, this message translates to:
  /// **'Warranties & claims'**
  String get acctWarranties;

  /// No description provided for @acctDisputes.
  ///
  /// In en, this message translates to:
  /// **'Disputes'**
  String get acctDisputes;

  /// No description provided for @acctTickets.
  ///
  /// In en, this message translates to:
  /// **'Support tickets'**
  String get acctTickets;

  /// No description provided for @acctChats.
  ///
  /// In en, this message translates to:
  /// **'Chats'**
  String get acctChats;

  /// No description provided for @acctContracts.
  ///
  /// In en, this message translates to:
  /// **'Contracts'**
  String get acctContracts;

  /// No description provided for @acctBookings.
  ///
  /// In en, this message translates to:
  /// **'Bookings'**
  String get acctBookings;

  /// No description provided for @acctMyAds.
  ///
  /// In en, this message translates to:
  /// **'My classified ads'**
  String get acctMyAds;

  /// No description provided for @acctQr.
  ///
  /// In en, this message translates to:
  /// **'My QR code'**
  String get acctQr;

  /// No description provided for @acctNotifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get acctNotifications;

  /// No description provided for @acctSecurity.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get acctSecurity;

  /// No description provided for @acctSignOut.
  ///
  /// In en, this message translates to:
  /// **'Sign out'**
  String get acctSignOut;

  /// No description provided for @acctLoyalty.
  ///
  /// In en, this message translates to:
  /// **'{tier} member · {points} points'**
  String acctLoyalty(String tier, String points);

  /// No description provided for @acctTierStandard.
  ///
  /// In en, this message translates to:
  /// **'Standard'**
  String get acctTierStandard;

  /// No description provided for @acctTierSilver.
  ///
  /// In en, this message translates to:
  /// **'Silver'**
  String get acctTierSilver;

  /// No description provided for @acctTierGold.
  ///
  /// In en, this message translates to:
  /// **'Gold'**
  String get acctTierGold;

  /// No description provided for @acctTierPlatinum.
  ///
  /// In en, this message translates to:
  /// **'Platinum'**
  String get acctTierPlatinum;

  /// No description provided for @acctProfileCompletion.
  ///
  /// In en, this message translates to:
  /// **'Your profile is {pct}% complete'**
  String acctProfileCompletion(int pct);

  /// No description provided for @acctComingSoonBody.
  ///
  /// In en, this message translates to:
  /// **'This section is coming soon to the app.'**
  String get acctComingSoonBody;

  /// No description provided for @save.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get save;

  /// No description provided for @edit.
  ///
  /// In en, this message translates to:
  /// **'Edit'**
  String get edit;

  /// No description provided for @delete.
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get delete;

  /// No description provided for @copied.
  ///
  /// In en, this message translates to:
  /// **'Copied'**
  String get copied;

  /// No description provided for @send.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get send;

  /// No description provided for @profilePhone.
  ///
  /// In en, this message translates to:
  /// **'Mobile number'**
  String get profilePhone;

  /// No description provided for @profileDob.
  ///
  /// In en, this message translates to:
  /// **'Date of birth'**
  String get profileDob;

  /// No description provided for @profileGender.
  ///
  /// In en, this message translates to:
  /// **'Gender'**
  String get profileGender;

  /// No description provided for @profileGenderNone.
  ///
  /// In en, this message translates to:
  /// **'Prefer not to say'**
  String get profileGenderNone;

  /// No description provided for @profileNationality.
  ///
  /// In en, this message translates to:
  /// **'Nationality'**
  String get profileNationality;

  /// No description provided for @profileTourist.
  ///
  /// In en, this message translates to:
  /// **'I\'m visiting (tourist)'**
  String get profileTourist;

  /// No description provided for @profileSave.
  ///
  /// In en, this message translates to:
  /// **'Save changes'**
  String get profileSave;

  /// No description provided for @profileSaved.
  ///
  /// In en, this message translates to:
  /// **'Profile updated'**
  String get profileSaved;

  /// No description provided for @profileEmailLocked.
  ///
  /// In en, this message translates to:
  /// **'To change your email, contact support.'**
  String get profileEmailLocked;

  /// No description provided for @profilePhoneChanged.
  ///
  /// In en, this message translates to:
  /// **'Number saved. Verify it to secure your account.'**
  String get profilePhoneChanged;

  /// No description provided for @profileAvatarUpdated.
  ///
  /// In en, this message translates to:
  /// **'Profile photo updated'**
  String get profileAvatarUpdated;

  /// No description provided for @profileChangePhoto.
  ///
  /// In en, this message translates to:
  /// **'Change profile photo'**
  String get profileChangePhoto;

  /// No description provided for @profileMemberSince.
  ///
  /// In en, this message translates to:
  /// **'Member since {date}'**
  String profileMemberSince(String date);

  /// No description provided for @profileNotVerified.
  ///
  /// In en, this message translates to:
  /// **'Not verified'**
  String get profileNotVerified;

  /// No description provided for @profileReferral.
  ///
  /// In en, this message translates to:
  /// **'Referral code'**
  String get profileReferral;

  /// No description provided for @addressesEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No saved addresses'**
  String get addressesEmptyTitle;

  /// No description provided for @addressesEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Add an address for a faster checkout.'**
  String get addressesEmptyBody;

  /// No description provided for @addressesAddNew.
  ///
  /// In en, this message translates to:
  /// **'Add new address'**
  String get addressesAddNew;

  /// No description provided for @addressSetDefault.
  ///
  /// In en, this message translates to:
  /// **'Set as default'**
  String get addressSetDefault;

  /// No description provided for @addressDefaultSet.
  ///
  /// In en, this message translates to:
  /// **'Default address updated'**
  String get addressDefaultSet;

  /// No description provided for @addressDeleteTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete this address?'**
  String get addressDeleteTitle;

  /// No description provided for @addressDeleteBody.
  ///
  /// In en, this message translates to:
  /// **'This can\'t be undone.'**
  String get addressDeleteBody;

  /// No description provided for @addressDeleted.
  ///
  /// In en, this message translates to:
  /// **'Address deleted'**
  String get addressDeleted;

  /// No description provided for @cartAddAddress.
  ///
  /// In en, this message translates to:
  /// **'Add a delivery address'**
  String get cartAddAddress;

  /// No description provided for @cartChooseAddress.
  ///
  /// In en, this message translates to:
  /// **'Where should we deliver?'**
  String get cartChooseAddress;

  /// No description provided for @cartManageAddresses.
  ///
  /// In en, this message translates to:
  /// **'Manage addresses'**
  String get cartManageAddresses;

  /// No description provided for @paymentsMethods.
  ///
  /// In en, this message translates to:
  /// **'Payment methods'**
  String get paymentsMethods;

  /// No description provided for @paymentsSavedCardsSoon.
  ///
  /// In en, this message translates to:
  /// **'Saved cards are coming soon. You enter card details securely at checkout.'**
  String get paymentsSavedCardsSoon;

  /// No description provided for @paymentsHistory.
  ///
  /// In en, this message translates to:
  /// **'Payment history'**
  String get paymentsHistory;

  /// No description provided for @paymentsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No payments yet'**
  String get paymentsEmpty;

  /// No description provided for @paymentTypeSale.
  ///
  /// In en, this message translates to:
  /// **'Order payment'**
  String get paymentTypeSale;

  /// No description provided for @paymentTypeRefund.
  ///
  /// In en, this message translates to:
  /// **'Refund'**
  String get paymentTypeRefund;

  /// No description provided for @walletTitle.
  ///
  /// In en, this message translates to:
  /// **'Wallet'**
  String get walletTitle;

  /// No description provided for @walletAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available balance'**
  String get walletAvailable;

  /// No description provided for @walletHint.
  ///
  /// In en, this message translates to:
  /// **'Use it at checkout. Credits never expire.'**
  String get walletHint;

  /// No description provided for @walletPending.
  ///
  /// In en, this message translates to:
  /// **'Pending: {amount}'**
  String walletPending(String amount);

  /// No description provided for @walletWithdraw.
  ///
  /// In en, this message translates to:
  /// **'Withdraw'**
  String get walletWithdraw;

  /// No description provided for @walletWithdrawSoon.
  ///
  /// In en, this message translates to:
  /// **'Bank withdrawals are coming soon to the app.'**
  String get walletWithdrawSoon;

  /// No description provided for @walletRedeemGiftCard.
  ///
  /// In en, this message translates to:
  /// **'Redeem gift card'**
  String get walletRedeemGiftCard;

  /// No description provided for @walletTransactions.
  ///
  /// In en, this message translates to:
  /// **'Transactions'**
  String get walletTransactions;

  /// No description provided for @walletEmptyTx.
  ///
  /// In en, this message translates to:
  /// **'No transactions yet'**
  String get walletEmptyTx;

  /// No description provided for @walletFrozen.
  ///
  /// In en, this message translates to:
  /// **'Your wallet is on hold. Please contact support.'**
  String get walletFrozen;

  /// No description provided for @walletTxCredit.
  ///
  /// In en, this message translates to:
  /// **'Credit'**
  String get walletTxCredit;

  /// No description provided for @walletTxDebit.
  ///
  /// In en, this message translates to:
  /// **'Debit'**
  String get walletTxDebit;

  /// No description provided for @walletTxWarranty.
  ///
  /// In en, this message translates to:
  /// **'Warranty purchase'**
  String get walletTxWarranty;

  /// No description provided for @walletTxCashback.
  ///
  /// In en, this message translates to:
  /// **'Cashback'**
  String get walletTxCashback;

  /// No description provided for @walletTxRefund.
  ///
  /// In en, this message translates to:
  /// **'Refund'**
  String get walletTxRefund;

  /// No description provided for @walletTxGiftCard.
  ///
  /// In en, this message translates to:
  /// **'Gift card redeemed'**
  String get walletTxGiftCard;

  /// No description provided for @walletTxOrder.
  ///
  /// In en, this message translates to:
  /// **'Used at checkout'**
  String get walletTxOrder;

  /// No description provided for @walletTxAdjustment.
  ///
  /// In en, this message translates to:
  /// **'Balance adjustment'**
  String get walletTxAdjustment;

  /// No description provided for @giftCardsBuy.
  ///
  /// In en, this message translates to:
  /// **'Buy'**
  String get giftCardsBuy;

  /// No description provided for @giftCardsMine.
  ///
  /// In en, this message translates to:
  /// **'My cards & redeem'**
  String get giftCardsMine;

  /// No description provided for @giftHaveCard.
  ///
  /// In en, this message translates to:
  /// **'Have a gift card?'**
  String get giftHaveCard;

  /// No description provided for @giftCode.
  ///
  /// In en, this message translates to:
  /// **'Gift card code'**
  String get giftCode;

  /// No description provided for @giftCodeHint.
  ///
  /// In en, this message translates to:
  /// **'XXXX-XXXX-XXXX-XXXX'**
  String get giftCodeHint;

  /// No description provided for @giftPin.
  ///
  /// In en, this message translates to:
  /// **'PIN'**
  String get giftPin;

  /// No description provided for @giftPinHint.
  ///
  /// In en, this message translates to:
  /// **'4 digits'**
  String get giftPinHint;

  /// No description provided for @giftRedeem.
  ///
  /// In en, this message translates to:
  /// **'Redeem'**
  String get giftRedeem;

  /// No description provided for @giftCheckBalance.
  ///
  /// In en, this message translates to:
  /// **'Check balance'**
  String get giftCheckBalance;

  /// No description provided for @giftRedeemed.
  ///
  /// In en, this message translates to:
  /// **'{amount} added to your wallet'**
  String giftRedeemed(String amount);

  /// No description provided for @giftBalanceIs.
  ///
  /// In en, this message translates to:
  /// **'Card balance: {amount}'**
  String giftBalanceIs(String amount);

  /// No description provided for @giftNotFound.
  ///
  /// In en, this message translates to:
  /// **'No active gift card found for this code'**
  String get giftNotFound;

  /// No description provided for @giftCodeInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter the 16-character code'**
  String get giftCodeInvalid;

  /// No description provided for @giftPinInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter the 4-digit PIN'**
  String get giftPinInvalid;

  /// No description provided for @giftWalletBalance.
  ///
  /// In en, this message translates to:
  /// **'Wallet balance'**
  String get giftWalletBalance;

  /// No description provided for @giftMyCards.
  ///
  /// In en, this message translates to:
  /// **'Gift cards you bought'**
  String get giftMyCards;

  /// No description provided for @giftNoCards.
  ///
  /// In en, this message translates to:
  /// **'No gift cards yet'**
  String get giftNoCards;

  /// No description provided for @giftHistory.
  ///
  /// In en, this message translates to:
  /// **'Gift card history'**
  String get giftHistory;

  /// No description provided for @giftBuyBody.
  ///
  /// In en, this message translates to:
  /// **'Send a Nawy gift card to someone special.'**
  String get giftBuyBody;

  /// No description provided for @giftBrowseStore.
  ///
  /// In en, this message translates to:
  /// **'Browse gift cards'**
  String get giftBrowseStore;

  /// No description provided for @giftExpires.
  ///
  /// In en, this message translates to:
  /// **'Expires {date}'**
  String giftExpires(String date);

  /// No description provided for @warrantiesMine.
  ///
  /// In en, this message translates to:
  /// **'My warranties'**
  String get warrantiesMine;

  /// No description provided for @warrantiesClaims.
  ///
  /// In en, this message translates to:
  /// **'Claims'**
  String get warrantiesClaims;

  /// No description provided for @warrantiesEmpty.
  ///
  /// In en, this message translates to:
  /// **'No warranties yet'**
  String get warrantiesEmpty;

  /// No description provided for @warrantiesEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Add an extended warranty to eligible items in your cart.'**
  String get warrantiesEmptyBody;

  /// No description provided for @claimsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No claims yet'**
  String get claimsEmpty;

  /// No description provided for @warrantyCoverage.
  ///
  /// In en, this message translates to:
  /// **'Covered until {date}'**
  String warrantyCoverage(String date);

  /// No description provided for @warrantyStarted.
  ///
  /// In en, this message translates to:
  /// **'Started {date}'**
  String warrantyStarted(String date);

  /// No description provided for @warrantyPlan.
  ///
  /// In en, this message translates to:
  /// **'Plan'**
  String get warrantyPlan;

  /// No description provided for @warrantyPaid.
  ///
  /// In en, this message translates to:
  /// **'Price paid'**
  String get warrantyPaid;

  /// No description provided for @warrantyFeatures.
  ///
  /// In en, this message translates to:
  /// **'What\'s covered'**
  String get warrantyFeatures;

  /// No description provided for @warrantyFileClaim.
  ///
  /// In en, this message translates to:
  /// **'File a claim'**
  String get warrantyFileClaim;

  /// No description provided for @claimTitle.
  ///
  /// In en, this message translates to:
  /// **'New warranty claim'**
  String get claimTitle;

  /// No description provided for @claimIssueType.
  ///
  /// In en, this message translates to:
  /// **'What\'s wrong?'**
  String get claimIssueType;

  /// No description provided for @claimIssueDefective.
  ///
  /// In en, this message translates to:
  /// **'Defective'**
  String get claimIssueDefective;

  /// No description provided for @claimIssueNotWorking.
  ///
  /// In en, this message translates to:
  /// **'Not working'**
  String get claimIssueNotWorking;

  /// No description provided for @claimIssuePhysical.
  ///
  /// In en, this message translates to:
  /// **'Physical damage'**
  String get claimIssuePhysical;

  /// No description provided for @claimIssueMissing.
  ///
  /// In en, this message translates to:
  /// **'Missing parts'**
  String get claimIssueMissing;

  /// No description provided for @claimIssueSoftware.
  ///
  /// In en, this message translates to:
  /// **'Software issue'**
  String get claimIssueSoftware;

  /// No description provided for @claimIssueOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get claimIssueOther;

  /// No description provided for @claimDescription.
  ///
  /// In en, this message translates to:
  /// **'Describe the issue'**
  String get claimDescription;

  /// No description provided for @claimDescriptionShort.
  ///
  /// In en, this message translates to:
  /// **'Please write at least 10 characters'**
  String get claimDescriptionShort;

  /// No description provided for @claimEvidence.
  ///
  /// In en, this message translates to:
  /// **'Photos (optional)'**
  String get claimEvidence;

  /// No description provided for @claimSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit claim'**
  String get claimSubmit;

  /// No description provided for @claimSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Claim submitted'**
  String get claimSubmitted;

  /// No description provided for @claimCoveredPlatform.
  ///
  /// In en, this message translates to:
  /// **'Covered by your Nawy warranty'**
  String get claimCoveredPlatform;

  /// No description provided for @claimCoveredBrand.
  ///
  /// In en, this message translates to:
  /// **'Brand warranty'**
  String get claimCoveredBrand;

  /// No description provided for @messageHint.
  ///
  /// In en, this message translates to:
  /// **'Write a message'**
  String get messageHint;

  /// No description provided for @messageSent.
  ///
  /// In en, this message translates to:
  /// **'Message sent'**
  String get messageSent;

  /// No description provided for @statusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get statusSubmitted;

  /// No description provided for @statusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statusActive;

  /// No description provided for @statusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get statusExpired;

  /// No description provided for @statusPendingDocuments.
  ///
  /// In en, this message translates to:
  /// **'Documents needed'**
  String get statusPendingDocuments;

  /// No description provided for @ticketsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No support tickets'**
  String get ticketsEmpty;

  /// No description provided for @ticketsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Need help with an order or your account? Open a ticket.'**
  String get ticketsEmptyBody;

  /// No description provided for @ticketNew.
  ///
  /// In en, this message translates to:
  /// **'New ticket'**
  String get ticketNew;

  /// No description provided for @ticketCategory.
  ///
  /// In en, this message translates to:
  /// **'Topic'**
  String get ticketCategory;

  /// No description provided for @ticketCatOrder.
  ///
  /// In en, this message translates to:
  /// **'Order issue'**
  String get ticketCatOrder;

  /// No description provided for @ticketCatPayment.
  ///
  /// In en, this message translates to:
  /// **'Payment issue'**
  String get ticketCatPayment;

  /// No description provided for @ticketCatAccount.
  ///
  /// In en, this message translates to:
  /// **'Account'**
  String get ticketCatAccount;

  /// No description provided for @ticketCatTechnical.
  ///
  /// In en, this message translates to:
  /// **'App problem'**
  String get ticketCatTechnical;

  /// No description provided for @ticketCatProduct.
  ///
  /// In en, this message translates to:
  /// **'Product question'**
  String get ticketCatProduct;

  /// No description provided for @ticketCatPolicy.
  ///
  /// In en, this message translates to:
  /// **'Policies'**
  String get ticketCatPolicy;

  /// No description provided for @ticketCatOther.
  ///
  /// In en, this message translates to:
  /// **'Something else'**
  String get ticketCatOther;

  /// No description provided for @ticketSubject.
  ///
  /// In en, this message translates to:
  /// **'Subject'**
  String get ticketSubject;

  /// No description provided for @ticketMessage.
  ///
  /// In en, this message translates to:
  /// **'How can we help?'**
  String get ticketMessage;

  /// No description provided for @ticketOrder.
  ///
  /// In en, this message translates to:
  /// **'Order number (optional)'**
  String get ticketOrder;

  /// No description provided for @ticketCreated.
  ///
  /// In en, this message translates to:
  /// **'Ticket created'**
  String get ticketCreated;

  /// No description provided for @ticketCreateFailed.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t open your ticket right now. Please try again later.'**
  String get ticketCreateFailed;

  /// No description provided for @ticketThreadUnavailable.
  ///
  /// In en, this message translates to:
  /// **'We can\'t show this conversation right now. Our team will reply by email.'**
  String get ticketThreadUnavailable;

  /// No description provided for @ticketSupport.
  ///
  /// In en, this message translates to:
  /// **'Nawy support'**
  String get ticketSupport;

  /// No description provided for @ticketYou.
  ///
  /// In en, this message translates to:
  /// **'You'**
  String get ticketYou;

  /// No description provided for @chatsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No chats yet'**
  String get chatsEmpty;

  /// No description provided for @chatsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Chat with marketers from their profile page.'**
  String get chatsEmptyBody;

  /// No description provided for @contractsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No contracts yet'**
  String get contractsEmpty;

  /// No description provided for @contractsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Contracts you sign for classified ads appear here.'**
  String get contractsEmptyBody;

  /// No description provided for @contractSignedOn.
  ///
  /// In en, this message translates to:
  /// **'Signed {date}'**
  String contractSignedOn(String date);

  /// No description provided for @contractSigner.
  ///
  /// In en, this message translates to:
  /// **'Signed by'**
  String get contractSigner;

  /// No description provided for @contractListing.
  ///
  /// In en, this message translates to:
  /// **'Listing'**
  String get contractListing;

  /// No description provided for @bookingsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No bookings yet'**
  String get bookingsEmpty;

  /// No description provided for @bookingsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Your travel bookings appear here.'**
  String get bookingsEmptyBody;

  /// No description provided for @bookingTravelers.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 traveler} other{{count} travelers}}'**
  String bookingTravelers(int count);

  /// No description provided for @bookingDates.
  ///
  /// In en, this message translates to:
  /// **'Dates'**
  String get bookingDates;

  /// No description provided for @bookingAgency.
  ///
  /// In en, this message translates to:
  /// **'Agency'**
  String get bookingAgency;

  /// No description provided for @bookingPassport.
  ///
  /// In en, this message translates to:
  /// **'Passport'**
  String get bookingPassport;

  /// No description provided for @bookingPassportUploaded.
  ///
  /// In en, this message translates to:
  /// **'Uploaded'**
  String get bookingPassportUploaded;

  /// No description provided for @bookingPassportMissing.
  ///
  /// In en, this message translates to:
  /// **'Not uploaded yet'**
  String get bookingPassportMissing;

  /// No description provided for @bookingCancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel booking'**
  String get bookingCancel;

  /// No description provided for @bookingCancelReason.
  ///
  /// In en, this message translates to:
  /// **'Why are you cancelling?'**
  String get bookingCancelReason;

  /// No description provided for @bookingCancelled.
  ///
  /// In en, this message translates to:
  /// **'Booking cancelled'**
  String get bookingCancelled;

  /// No description provided for @qrBody.
  ///
  /// In en, this message translates to:
  /// **'Friends can scan this code to sign up with your referral.'**
  String get qrBody;

  /// No description provided for @qrRegenerate.
  ///
  /// In en, this message translates to:
  /// **'Generate a new code'**
  String get qrRegenerate;

  /// No description provided for @qrRegenerated.
  ///
  /// In en, this message translates to:
  /// **'New QR code created'**
  String get qrRegenerated;

  /// No description provided for @qrCopyLink.
  ///
  /// In en, this message translates to:
  /// **'Copy link'**
  String get qrCopyLink;

  /// No description provided for @qrUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Your QR code isn\'t available yet'**
  String get qrUnavailable;

  /// No description provided for @notificationsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No notifications yet'**
  String get notificationsEmpty;

  /// No description provided for @notificationsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Order updates and offers will show up here.'**
  String get notificationsEmptyBody;

  /// No description provided for @notificationsMarkAll.
  ///
  /// In en, this message translates to:
  /// **'Mark all as read'**
  String get notificationsMarkAll;

  /// No description provided for @notificationsPrefs.
  ///
  /// In en, this message translates to:
  /// **'Notification settings'**
  String get notificationsPrefs;

  /// No description provided for @prefsMarketing.
  ///
  /// In en, this message translates to:
  /// **'Offers and news'**
  String get prefsMarketing;

  /// No description provided for @prefsEmail.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get prefsEmail;

  /// No description provided for @prefsSms.
  ///
  /// In en, this message translates to:
  /// **'SMS'**
  String get prefsSms;

  /// No description provided for @prefsWhatsapp.
  ///
  /// In en, this message translates to:
  /// **'WhatsApp'**
  String get prefsWhatsapp;

  /// No description provided for @prefsSaved.
  ///
  /// In en, this message translates to:
  /// **'Preferences saved'**
  String get prefsSaved;

  /// No description provided for @prefsPushTitle.
  ///
  /// In en, this message translates to:
  /// **'Push notifications'**
  String get prefsPushTitle;

  /// No description provided for @prefsPush.
  ///
  /// In en, this message translates to:
  /// **'Allow push notifications'**
  String get prefsPush;

  /// No description provided for @prefsPushHint.
  ///
  /// In en, this message translates to:
  /// **'Order updates and offers sent to your devices. Your in-app notification list is kept either way.'**
  String get prefsPushHint;

  /// No description provided for @securityPassword.
  ///
  /// In en, this message translates to:
  /// **'Change password'**
  String get securityPassword;

  /// No description provided for @securityCurrentPassword.
  ///
  /// In en, this message translates to:
  /// **'Current password'**
  String get securityCurrentPassword;

  /// No description provided for @securityPasswordChanged.
  ///
  /// In en, this message translates to:
  /// **'Password changed. Please log in again.'**
  String get securityPasswordChanged;

  /// No description provided for @securityDevices.
  ///
  /// In en, this message translates to:
  /// **'Signed-in devices'**
  String get securityDevices;

  /// No description provided for @securityNoDevices.
  ///
  /// In en, this message translates to:
  /// **'No signed-in devices'**
  String get securityNoDevices;

  /// No description provided for @securityLastUsed.
  ///
  /// In en, this message translates to:
  /// **'Last used {date}'**
  String securityLastUsed(String date);

  /// No description provided for @securityRevoke.
  ///
  /// In en, this message translates to:
  /// **'Remove'**
  String get securityRevoke;

  /// No description provided for @securityRevoked.
  ///
  /// In en, this message translates to:
  /// **'Device removed'**
  String get securityRevoked;

  /// No description provided for @securityLogoutAll.
  ///
  /// In en, this message translates to:
  /// **'Log out of all devices'**
  String get securityLogoutAll;

  /// No description provided for @securityLogoutAllBody.
  ///
  /// In en, this message translates to:
  /// **'You\'ll be logged out on this device too.'**
  String get securityLogoutAllBody;

  /// No description provided for @securityDeleteAccount.
  ///
  /// In en, this message translates to:
  /// **'Delete account'**
  String get securityDeleteAccount;

  /// No description provided for @securityDeleteTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete your account?'**
  String get securityDeleteTitle;

  /// No description provided for @securityDeleteBody.
  ///
  /// In en, this message translates to:
  /// **'Your account will be closed and you\'ll be logged out. You can\'t sign in with it again. Type {word} to confirm.'**
  String securityDeleteBody(String word);

  /// No description provided for @securityDeleted.
  ///
  /// In en, this message translates to:
  /// **'Your account has been deleted'**
  String get securityDeleted;

  /// No description provided for @platformWeb.
  ///
  /// In en, this message translates to:
  /// **'Web browser'**
  String get platformWeb;

  /// No description provided for @platformAndroid.
  ///
  /// In en, this message translates to:
  /// **'Android'**
  String get platformAndroid;

  /// No description provided for @platformIos.
  ///
  /// In en, this message translates to:
  /// **'iPhone'**
  String get platformIos;

  /// No description provided for @helpEmpty.
  ///
  /// In en, this message translates to:
  /// **'Help articles are coming soon'**
  String get helpEmpty;

  /// No description provided for @helpStillNeed.
  ///
  /// In en, this message translates to:
  /// **'Still need help?'**
  String get helpStillNeed;

  /// No description provided for @helpContact.
  ///
  /// In en, this message translates to:
  /// **'Contact support'**
  String get helpContact;

  /// No description provided for @clsSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Search cars, property, jobs…'**
  String get clsSearchHint;

  /// No description provided for @clsBrowseSections.
  ///
  /// In en, this message translates to:
  /// **'Browse by section'**
  String get clsBrowseSections;

  /// No description provided for @clsAdsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 ad} other{{count} ads}}'**
  String clsAdsCount(int count);

  /// No description provided for @clsNewestIn.
  ///
  /// In en, this message translates to:
  /// **'Newest in {name}'**
  String clsNewestIn(String name);

  /// No description provided for @clsLatestAds.
  ///
  /// In en, this message translates to:
  /// **'Latest ads'**
  String get clsLatestAds;

  /// No description provided for @clsPostAd.
  ///
  /// In en, this message translates to:
  /// **'+ Post a free ad'**
  String get clsPostAd;

  /// No description provided for @clsRent.
  ///
  /// In en, this message translates to:
  /// **'Rent'**
  String get clsRent;

  /// No description provided for @clsSale.
  ///
  /// In en, this message translates to:
  /// **'Sale'**
  String get clsSale;

  /// No description provided for @clsAllCities.
  ///
  /// In en, this message translates to:
  /// **'All cities'**
  String get clsAllCities;

  /// No description provided for @clsCity.
  ///
  /// In en, this message translates to:
  /// **'City'**
  String get clsCity;

  /// No description provided for @clsPrice.
  ///
  /// In en, this message translates to:
  /// **'Price'**
  String get clsPrice;

  /// No description provided for @clsMap.
  ///
  /// In en, this message translates to:
  /// **'Map'**
  String get clsMap;

  /// No description provided for @clsMapSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'Map view is coming soon'**
  String get clsMapSoonTitle;

  /// No description provided for @clsMapSoonBody.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 ad in this list has a location. It is listed below.} other{{count} ads in this list have a location. They are listed below.}}'**
  String clsMapSoonBody(int count);

  /// No description provided for @clsForRent.
  ///
  /// In en, this message translates to:
  /// **'For rent'**
  String get clsForRent;

  /// No description provided for @clsForSale.
  ///
  /// In en, this message translates to:
  /// **'For sale'**
  String get clsForSale;

  /// No description provided for @clsNegotiable.
  ///
  /// In en, this message translates to:
  /// **'Negotiable'**
  String get clsNegotiable;

  /// No description provided for @clsExclusive.
  ///
  /// In en, this message translates to:
  /// **'Exclusive'**
  String get clsExclusive;

  /// No description provided for @clsPosted.
  ///
  /// In en, this message translates to:
  /// **'Posted {date}'**
  String clsPosted(String date);

  /// No description provided for @clsDescription.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get clsDescription;

  /// No description provided for @clsDetails.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get clsDetails;

  /// No description provided for @clsViews.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 view} other{{count} views}}'**
  String clsViews(int count);

  /// No description provided for @clsSellerAgency.
  ///
  /// In en, this message translates to:
  /// **'Agency'**
  String get clsSellerAgency;

  /// No description provided for @clsSellerIndividual.
  ///
  /// In en, this message translates to:
  /// **'Individual'**
  String get clsSellerIndividual;

  /// No description provided for @clsMemberSince.
  ///
  /// In en, this message translates to:
  /// **'Member since {year}'**
  String clsMemberSince(String year);

  /// No description provided for @clsActiveAds.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 active ad} other{{count} active ads}}'**
  String clsActiveAds(int count);

  /// No description provided for @clsPositive.
  ///
  /// In en, this message translates to:
  /// **'{pct}% positive'**
  String clsPositive(int pct);

  /// No description provided for @clsChat.
  ///
  /// In en, this message translates to:
  /// **'Chat'**
  String get clsChat;

  /// No description provided for @clsChatSoon.
  ///
  /// In en, this message translates to:
  /// **'Chatting with sellers is coming soon. Send an inquiry instead.'**
  String get clsChatSoon;

  /// No description provided for @clsSendInquiry.
  ///
  /// In en, this message translates to:
  /// **'Send inquiry'**
  String get clsSendInquiry;

  /// No description provided for @clsInquiryTitle.
  ///
  /// In en, this message translates to:
  /// **'Send an inquiry'**
  String get clsInquiryTitle;

  /// No description provided for @clsInquiryMessage.
  ///
  /// In en, this message translates to:
  /// **'Your message'**
  String get clsInquiryMessage;

  /// No description provided for @clsInquiryHint.
  ///
  /// In en, this message translates to:
  /// **'Hi, is this still available?'**
  String get clsInquiryHint;

  /// No description provided for @clsInquiryPhone.
  ///
  /// In en, this message translates to:
  /// **'Phone (optional)'**
  String get clsInquiryPhone;

  /// No description provided for @clsInquirySent.
  ///
  /// In en, this message translates to:
  /// **'Inquiry sent. The seller will contact you.'**
  String get clsInquirySent;

  /// No description provided for @clsInquiryRequired.
  ///
  /// In en, this message translates to:
  /// **'Please write a message'**
  String get clsInquiryRequired;

  /// No description provided for @clsSimilar.
  ///
  /// In en, this message translates to:
  /// **'Similar ads'**
  String get clsSimilar;

  /// No description provided for @clsNoAds.
  ///
  /// In en, this message translates to:
  /// **'No ads here yet'**
  String get clsNoAds;

  /// No description provided for @clsNoAdsBody.
  ///
  /// In en, this message translates to:
  /// **'Check back soon, or post your own ad.'**
  String get clsNoAdsBody;

  /// No description provided for @clsClearFilters.
  ///
  /// In en, this message translates to:
  /// **'Clear filters'**
  String get clsClearFilters;

  /// No description provided for @clsPriceRange.
  ///
  /// In en, this message translates to:
  /// **'Price range'**
  String get clsPriceRange;

  /// No description provided for @clsMinPrice.
  ///
  /// In en, this message translates to:
  /// **'Min'**
  String get clsMinPrice;

  /// No description provided for @clsMaxPrice.
  ///
  /// In en, this message translates to:
  /// **'Max'**
  String get clsMaxPrice;

  /// No description provided for @clsApply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get clsApply;

  /// No description provided for @ctrTitle.
  ///
  /// In en, this message translates to:
  /// **'Purchase agreement'**
  String get ctrTitle;

  /// No description provided for @ctrIntro.
  ///
  /// In en, this message translates to:
  /// **'Accept this agreement before you contact the seller.'**
  String get ctrIntro;

  /// No description provided for @ctrSignerName.
  ///
  /// In en, this message translates to:
  /// **'Full name (your signature)'**
  String get ctrSignerName;

  /// No description provided for @ctrAccept.
  ///
  /// In en, this message translates to:
  /// **'I have read and accept the agreement'**
  String get ctrAccept;

  /// No description provided for @ctrSign.
  ///
  /// In en, this message translates to:
  /// **'Sign and continue'**
  String get ctrSign;

  /// No description provided for @ctrSigned.
  ///
  /// In en, this message translates to:
  /// **'Signed by {name} on {date}'**
  String ctrSigned(String name, String date);

  /// No description provided for @ctrSignedToast.
  ///
  /// In en, this message translates to:
  /// **'Agreement signed'**
  String get ctrSignedToast;

  /// No description provided for @ctrNameRequired.
  ///
  /// In en, this message translates to:
  /// **'Type your full name'**
  String get ctrNameRequired;

  /// No description provided for @ctrAcceptRequired.
  ///
  /// In en, this message translates to:
  /// **'Please accept the agreement'**
  String get ctrAcceptRequired;

  /// No description provided for @ctrNotRequired.
  ///
  /// In en, this message translates to:
  /// **'No agreement is needed for this ad.'**
  String get ctrNotRequired;

  /// No description provided for @myAdsTabAds.
  ///
  /// In en, this message translates to:
  /// **'My ads'**
  String get myAdsTabAds;

  /// No description provided for @myAdsTabInquiries.
  ///
  /// In en, this message translates to:
  /// **'Inquiries sent'**
  String get myAdsTabInquiries;

  /// No description provided for @myAdsEmpty.
  ///
  /// In en, this message translates to:
  /// **'You haven\'t posted any ads'**
  String get myAdsEmpty;

  /// No description provided for @myAdsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Sell or rent out something in minutes.'**
  String get myAdsEmptyBody;

  /// No description provided for @myAdsInquiriesEmpty.
  ///
  /// In en, this message translates to:
  /// **'No inquiries sent yet'**
  String get myAdsInquiriesEmpty;

  /// No description provided for @adStatusDraft.
  ///
  /// In en, this message translates to:
  /// **'Draft'**
  String get adStatusDraft;

  /// No description provided for @adStatusPendingContract.
  ///
  /// In en, this message translates to:
  /// **'Contract needed'**
  String get adStatusPendingContract;

  /// No description provided for @adStatusPendingReview.
  ///
  /// In en, this message translates to:
  /// **'In review'**
  String get adStatusPendingReview;

  /// No description provided for @adStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get adStatusActive;

  /// No description provided for @adStatusPaused.
  ///
  /// In en, this message translates to:
  /// **'Paused'**
  String get adStatusPaused;

  /// No description provided for @adStatusSold.
  ///
  /// In en, this message translates to:
  /// **'Sold'**
  String get adStatusSold;

  /// No description provided for @adStatusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get adStatusExpired;

  /// No description provided for @adStatusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get adStatusRejected;

  /// No description provided for @inqStatusNew.
  ///
  /// In en, this message translates to:
  /// **'Sent'**
  String get inqStatusNew;

  /// No description provided for @inqStatusReplied.
  ///
  /// In en, this message translates to:
  /// **'Replied'**
  String get inqStatusReplied;

  /// No description provided for @inqStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get inqStatusClosed;

  /// No description provided for @myAdDelete.
  ///
  /// In en, this message translates to:
  /// **'Delete ad'**
  String get myAdDelete;

  /// No description provided for @myAdDeleteConfirm.
  ///
  /// In en, this message translates to:
  /// **'Delete this ad?'**
  String get myAdDeleteConfirm;

  /// No description provided for @myAdDeleted.
  ///
  /// In en, this message translates to:
  /// **'Ad deleted'**
  String get myAdDeleted;

  /// No description provided for @myAdRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected: {reason}'**
  String myAdRejected(String reason);

  /// No description provided for @myAdEditLocked.
  ///
  /// In en, this message translates to:
  /// **'Ads in review or live can\'t be edited.'**
  String get myAdEditLocked;

  /// No description provided for @myAdReceived.
  ///
  /// In en, this message translates to:
  /// **'Inquiries received'**
  String get myAdReceived;

  /// No description provided for @myAdNoInquiries.
  ///
  /// In en, this message translates to:
  /// **'No inquiries received yet'**
  String get myAdNoInquiries;

  /// No description provided for @myAdViewLive.
  ///
  /// In en, this message translates to:
  /// **'View ad'**
  String get myAdViewLive;

  /// No description provided for @postAdTitle.
  ///
  /// In en, this message translates to:
  /// **'Post an ad'**
  String get postAdTitle;

  /// No description provided for @editAdTitle.
  ///
  /// In en, this message translates to:
  /// **'Edit ad'**
  String get editAdTitle;

  /// No description provided for @postSection.
  ///
  /// In en, this message translates to:
  /// **'Section'**
  String get postSection;

  /// No description provided for @postPurpose.
  ///
  /// In en, this message translates to:
  /// **'Ad type'**
  String get postPurpose;

  /// No description provided for @postTitleEn.
  ///
  /// In en, this message translates to:
  /// **'Title (English)'**
  String get postTitleEn;

  /// No description provided for @postTitleAr.
  ///
  /// In en, this message translates to:
  /// **'Title (Arabic)'**
  String get postTitleAr;

  /// No description provided for @postDescEn.
  ///
  /// In en, this message translates to:
  /// **'Description (English)'**
  String get postDescEn;

  /// No description provided for @postDescAr.
  ///
  /// In en, this message translates to:
  /// **'Description (Arabic)'**
  String get postDescAr;

  /// No description provided for @postPrice.
  ///
  /// In en, this message translates to:
  /// **'Price'**
  String get postPrice;

  /// No description provided for @postNegotiable.
  ///
  /// In en, this message translates to:
  /// **'Price is negotiable'**
  String get postNegotiable;

  /// No description provided for @postCity.
  ///
  /// In en, this message translates to:
  /// **'City'**
  String get postCity;

  /// No description provided for @postPhotos.
  ///
  /// In en, this message translates to:
  /// **'Photos'**
  String get postPhotos;

  /// No description provided for @postAddPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get postAddPhoto;

  /// No description provided for @postPhotosRequired.
  ///
  /// In en, this message translates to:
  /// **'Add at least one photo'**
  String get postPhotosRequired;

  /// No description provided for @postRequired.
  ///
  /// In en, this message translates to:
  /// **'Required'**
  String get postRequired;

  /// No description provided for @postSubmit.
  ///
  /// In en, this message translates to:
  /// **'Post ad'**
  String get postSubmit;

  /// No description provided for @postSave.
  ///
  /// In en, this message translates to:
  /// **'Save changes'**
  String get postSave;

  /// No description provided for @postSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Ad submitted for review'**
  String get postSubmitted;

  /// No description provided for @postSaved.
  ///
  /// In en, this message translates to:
  /// **'Ad updated'**
  String get postSaved;

  /// No description provided for @postChoose.
  ///
  /// In en, this message translates to:
  /// **'Choose'**
  String get postChoose;

  /// No description provided for @postNewPhotosReplace.
  ///
  /// In en, this message translates to:
  /// **'New photos replace the current ones.'**
  String get postNewPhotosReplace;

  /// No description provided for @trSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Where to?'**
  String get trSearchHint;

  /// No description provided for @trAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get trAll;

  /// No description provided for @trNights.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 night} other{{count} nights}}'**
  String trNights(int count);

  /// No description provided for @trFrom.
  ///
  /// In en, this message translates to:
  /// **'from'**
  String get trFrom;

  /// No description provided for @trPerPerson.
  ///
  /// In en, this message translates to:
  /// **'/ person'**
  String get trPerPerson;

  /// No description provided for @trSeatsLeft.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 seat left} other{{count} seats left}}'**
  String trSeatsLeft(int count);

  /// No description provided for @trSoldOut.
  ///
  /// In en, this message translates to:
  /// **'Fully booked'**
  String get trSoldOut;

  /// No description provided for @trBy.
  ///
  /// In en, this message translates to:
  /// **'By {name}'**
  String trBy(String name);

  /// No description provided for @trIncluded.
  ///
  /// In en, this message translates to:
  /// **'What\'s included'**
  String get trIncluded;

  /// No description provided for @trChooseOption.
  ///
  /// In en, this message translates to:
  /// **'Choose your option'**
  String get trChooseOption;

  /// No description provided for @trStandard.
  ///
  /// In en, this message translates to:
  /// **'Standard package'**
  String get trStandard;

  /// No description provided for @trCapacity.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{Up to 1 guest} other{Up to {count} guests}}'**
  String trCapacity(int count);

  /// No description provided for @trTravellers.
  ///
  /// In en, this message translates to:
  /// **'Travellers'**
  String get trTravellers;

  /// No description provided for @trTravellersCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 traveller} other{{count} travellers}}'**
  String trTravellersCount(int count);

  /// No description provided for @trBookNow.
  ///
  /// In en, this message translates to:
  /// **'Book now'**
  String get trBookNow;

  /// No description provided for @trInquire.
  ///
  /// In en, this message translates to:
  /// **'Ask a question'**
  String get trInquire;

  /// No description provided for @trAbout.
  ///
  /// In en, this message translates to:
  /// **'About this trip'**
  String get trAbout;

  /// No description provided for @trNoPackages.
  ///
  /// In en, this message translates to:
  /// **'No trips available'**
  String get trNoPackages;

  /// No description provided for @trNoPackagesBody.
  ///
  /// In en, this message translates to:
  /// **'New trips are added often. Check back soon.'**
  String get trNoPackagesBody;

  /// No description provided for @trBookTitle.
  ///
  /// In en, this message translates to:
  /// **'Book your trip'**
  String get trBookTitle;

  /// No description provided for @trTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get trTotal;

  /// No description provided for @trBookConfirm.
  ///
  /// In en, this message translates to:
  /// **'Confirm booking'**
  String get trBookConfirm;

  /// No description provided for @trBooked.
  ///
  /// In en, this message translates to:
  /// **'Booking {number} received'**
  String trBooked(String number);

  /// No description provided for @trBookedBody.
  ///
  /// In en, this message translates to:
  /// **'The agency will review it. Upload your passport from My bookings to confirm.'**
  String get trBookedBody;

  /// No description provided for @trSignContract.
  ///
  /// In en, this message translates to:
  /// **'Sign the travel contract'**
  String get trSignContract;

  /// No description provided for @trSignatureHint.
  ///
  /// In en, this message translates to:
  /// **'Type your full name as your signature'**
  String get trSignatureHint;

  /// No description provided for @trSign.
  ///
  /// In en, this message translates to:
  /// **'Sign'**
  String get trSign;

  /// No description provided for @trContractSigned.
  ///
  /// In en, this message translates to:
  /// **'Contract signed'**
  String get trContractSigned;

  /// No description provided for @trViewBookings.
  ///
  /// In en, this message translates to:
  /// **'My bookings'**
  String get trViewBookings;

  /// No description provided for @trInquiryTitle.
  ///
  /// In en, this message translates to:
  /// **'Ask the agency'**
  String get trInquiryTitle;

  /// No description provided for @trName.
  ///
  /// In en, this message translates to:
  /// **'Full name'**
  String get trName;

  /// No description provided for @trEmail.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get trEmail;

  /// No description provided for @trPhone.
  ///
  /// In en, this message translates to:
  /// **'Phone (optional)'**
  String get trPhone;

  /// No description provided for @trMessage.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get trMessage;

  /// No description provided for @trInquirySent.
  ///
  /// In en, this message translates to:
  /// **'Thanks! The agency will reply by email.'**
  String get trInquirySent;

  /// No description provided for @trLicense.
  ///
  /// In en, this message translates to:
  /// **'License {number}'**
  String trLicense(String number);

  /// No description provided for @trDates.
  ///
  /// In en, this message translates to:
  /// **'{from} – {to}'**
  String trDates(String from, String to);

  /// No description provided for @trLoginToBook.
  ///
  /// In en, this message translates to:
  /// **'Log in to book this trip'**
  String get trLoginToBook;

  /// No description provided for @mkSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Search creators & marketers'**
  String get mkSearchHint;

  /// No description provided for @mkTypeInfluencer.
  ///
  /// In en, this message translates to:
  /// **'Influencers'**
  String get mkTypeInfluencer;

  /// No description provided for @mkTypeAffiliate.
  ///
  /// In en, this message translates to:
  /// **'Affiliates'**
  String get mkTypeAffiliate;

  /// No description provided for @mkTypeAgency.
  ///
  /// In en, this message translates to:
  /// **'Agencies'**
  String get mkTypeAgency;

  /// No description provided for @mkTypeBroker.
  ///
  /// In en, this message translates to:
  /// **'Brokers'**
  String get mkTypeBroker;

  /// No description provided for @mkTypeOther.
  ///
  /// In en, this message translates to:
  /// **'Marketers'**
  String get mkTypeOther;

  /// No description provided for @mkCampaigns.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 campaign} other{{count} campaigns}}'**
  String mkCampaigns(int count);

  /// No description provided for @mkAdsFrom.
  ///
  /// In en, this message translates to:
  /// **'Ads from '**
  String get mkAdsFrom;

  /// No description provided for @mkConversions.
  ///
  /// In en, this message translates to:
  /// **'Conversions'**
  String get mkConversions;

  /// No description provided for @mkCampaignsLabel.
  ///
  /// In en, this message translates to:
  /// **'Campaigns'**
  String get mkCampaignsLabel;

  /// No description provided for @mkListings.
  ///
  /// In en, this message translates to:
  /// **'Listings'**
  String get mkListings;

  /// No description provided for @mkFollowers.
  ///
  /// In en, this message translates to:
  /// **'Followers'**
  String get mkFollowers;

  /// No description provided for @mkEngagement.
  ///
  /// In en, this message translates to:
  /// **'Engagement'**
  String get mkEngagement;

  /// No description provided for @mkBookAd.
  ///
  /// In en, this message translates to:
  /// **'Book an ad'**
  String get mkBookAd;

  /// No description provided for @mkBookAdSoon.
  ///
  /// In en, this message translates to:
  /// **'Ad booking is coming soon. Chat with the marketer to arrange it.'**
  String get mkBookAdSoon;

  /// No description provided for @mkChat.
  ///
  /// In en, this message translates to:
  /// **'Chat'**
  String get mkChat;

  /// No description provided for @mkPicks.
  ///
  /// In en, this message translates to:
  /// **'{name}\'s picks'**
  String mkPicks(String name);

  /// No description provided for @mkNoPicks.
  ///
  /// In en, this message translates to:
  /// **'No deals from this marketer yet'**
  String get mkNoPicks;

  /// No description provided for @mkAbout.
  ///
  /// In en, this message translates to:
  /// **'About'**
  String get mkAbout;

  /// No description provided for @mkEmpty.
  ///
  /// In en, this message translates to:
  /// **'No marketers yet'**
  String get mkEmpty;

  /// No description provided for @lvLiveNow.
  ///
  /// In en, this message translates to:
  /// **'Live now'**
  String get lvLiveNow;

  /// No description provided for @lvUpcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming & replays'**
  String get lvUpcoming;

  /// No description provided for @lvScheduled.
  ///
  /// In en, this message translates to:
  /// **'Scheduled'**
  String get lvScheduled;

  /// No description provided for @lvReplay.
  ///
  /// In en, this message translates to:
  /// **'Replay'**
  String get lvReplay;

  /// No description provided for @lvEnded.
  ///
  /// In en, this message translates to:
  /// **'Ended'**
  String get lvEnded;

  /// No description provided for @lvStarted.
  ///
  /// In en, this message translates to:
  /// **'Started {time}'**
  String lvStarted(String time);

  /// No description provided for @lvStartsAt.
  ///
  /// In en, this message translates to:
  /// **'Starts {time}'**
  String lvStartsAt(String time);

  /// No description provided for @lvLikes.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 like} other{{count} likes}}'**
  String lvLikes(int count);

  /// No description provided for @lvEmpty.
  ///
  /// In en, this message translates to:
  /// **'No live streams right now'**
  String get lvEmpty;

  /// No description provided for @lvEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Watch here when sellers go live.'**
  String get lvEmptyBody;

  /// No description provided for @lvNotPlayable.
  ///
  /// In en, this message translates to:
  /// **'This live stream can\'t be watched in the app yet.'**
  String get lvNotPlayable;

  /// No description provided for @lvEndedNoReplay.
  ///
  /// In en, this message translates to:
  /// **'This stream has ended and has no replay.'**
  String get lvEndedNoReplay;

  /// No description provided for @lvNotStarted.
  ///
  /// In en, this message translates to:
  /// **'This stream hasn\'t started yet.'**
  String get lvNotStarted;

  /// No description provided for @lvPlaybackError.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t play this stream.'**
  String get lvPlaybackError;

  /// No description provided for @lvAudio.
  ///
  /// In en, this message translates to:
  /// **'Audio stream'**
  String get lvAudio;

  /// No description provided for @lvComments.
  ///
  /// In en, this message translates to:
  /// **'Comments'**
  String get lvComments;

  /// No description provided for @gsTitle.
  ///
  /// In en, this message translates to:
  /// **'Gift card store'**
  String get gsTitle;

  /// No description provided for @gsChooseAmount.
  ///
  /// In en, this message translates to:
  /// **'Choose an amount'**
  String get gsChooseAmount;

  /// No description provided for @gsHaveCard.
  ///
  /// In en, this message translates to:
  /// **'Have a gift card?'**
  String get gsHaveCard;

  /// No description provided for @gsRedeemCta.
  ///
  /// In en, this message translates to:
  /// **'Redeem a card'**
  String get gsRedeemCta;

  /// No description provided for @gsNawyCard.
  ///
  /// In en, this message translates to:
  /// **'Nawy gift card'**
  String get gsNawyCard;

  /// No description provided for @gsSoldOut.
  ///
  /// In en, this message translates to:
  /// **'Sold out'**
  String get gsSoldOut;

  /// No description provided for @gsQuantity.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get gsQuantity;

  /// No description provided for @gsForSomeone.
  ///
  /// In en, this message translates to:
  /// **'Send as a gift'**
  String get gsForSomeone;

  /// No description provided for @gsRecipientName.
  ///
  /// In en, this message translates to:
  /// **'Recipient name'**
  String get gsRecipientName;

  /// No description provided for @gsRecipientEmail.
  ///
  /// In en, this message translates to:
  /// **'Recipient email'**
  String get gsRecipientEmail;

  /// No description provided for @gsMessage.
  ///
  /// In en, this message translates to:
  /// **'Message (optional)'**
  String get gsMessage;

  /// No description provided for @gsPayWith.
  ///
  /// In en, this message translates to:
  /// **'Pay with'**
  String get gsPayWith;

  /// No description provided for @gsTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get gsTotal;

  /// No description provided for @gsBuy.
  ///
  /// In en, this message translates to:
  /// **'Buy'**
  String get gsBuy;

  /// No description provided for @gsBought.
  ///
  /// In en, this message translates to:
  /// **'Gift card bought ({number})'**
  String gsBought(String number);

  /// No description provided for @gsMyPurchases.
  ///
  /// In en, this message translates to:
  /// **'Cards you bought'**
  String get gsMyPurchases;

  /// No description provided for @gsNoPurchases.
  ///
  /// In en, this message translates to:
  /// **'No gift cards bought yet'**
  String get gsNoPurchases;

  /// No description provided for @gsDeliveryPending.
  ///
  /// In en, this message translates to:
  /// **'Being delivered'**
  String get gsDeliveryPending;

  /// No description provided for @gsDeliverySent.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get gsDeliverySent;

  /// No description provided for @gsDeliveryFailed.
  ///
  /// In en, this message translates to:
  /// **'Delivery failed'**
  String get gsDeliveryFailed;

  /// No description provided for @gsResend.
  ///
  /// In en, this message translates to:
  /// **'Resend email'**
  String get gsResend;

  /// No description provided for @gsResent.
  ///
  /// In en, this message translates to:
  /// **'Email sent again'**
  String get gsResent;

  /// No description provided for @gsCode.
  ///
  /// In en, this message translates to:
  /// **'Card code'**
  String get gsCode;

  /// No description provided for @gsShowCode.
  ///
  /// In en, this message translates to:
  /// **'Show code'**
  String get gsShowCode;

  /// No description provided for @gsCopy.
  ///
  /// In en, this message translates to:
  /// **'Copy'**
  String get gsCopy;

  /// No description provided for @gsCopied.
  ///
  /// In en, this message translates to:
  /// **'Copied'**
  String get gsCopied;

  /// No description provided for @gsTo.
  ///
  /// In en, this message translates to:
  /// **'To {name}'**
  String gsTo(String name);

  /// No description provided for @gsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No gift cards available right now'**
  String get gsEmpty;

  /// No description provided for @gsPendingPayment.
  ///
  /// In en, this message translates to:
  /// **'Waiting for payment confirmation'**
  String get gsPendingPayment;

  /// No description provided for @gsPaid.
  ///
  /// In en, this message translates to:
  /// **'Payment received for {number}. Your gift card is sent once the payment is confirmed.'**
  String gsPaid(String number);

  /// No description provided for @gsPaymentFailed.
  ///
  /// In en, this message translates to:
  /// **'The gift card payment wasn\'t completed. You can try again from the gift card store.'**
  String get gsPaymentFailed;

  /// No description provided for @gsEmailInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid email'**
  String get gsEmailInvalid;

  /// No description provided for @gsCardTitle.
  ///
  /// In en, this message translates to:
  /// **'Your gift card'**
  String get gsCardTitle;

  /// No description provided for @gsWalletBalance.
  ///
  /// In en, this message translates to:
  /// **'Wallet balance: {amount}'**
  String gsWalletBalance(String amount);

  /// No description provided for @gsLoginToBuy.
  ///
  /// In en, this message translates to:
  /// **'Log in to buy a gift card'**
  String get gsLoginToBuy;

  /// No description provided for @gsPin.
  ///
  /// In en, this message translates to:
  /// **'PIN is sent by email with the card.'**
  String get gsPin;

  /// No description provided for @acctInquiries.
  ///
  /// In en, this message translates to:
  /// **'My inquiries'**
  String get acctInquiries;

  /// No description provided for @categoriesServices.
  ///
  /// In en, this message translates to:
  /// **'More from Nawy'**
  String get categoriesServices;

  /// No description provided for @trPhoneReq.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get trPhoneReq;

  /// No description provided for @lvSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Search streams'**
  String get lvSearchHint;

  /// No description provided for @agoMinutes.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 min ago} other{{count} min ago}}'**
  String agoMinutes(int count);

  /// No description provided for @agoHours.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 h ago} other{{count} h ago}}'**
  String agoHours(int count);

  /// No description provided for @agoDays.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 day ago} other{{count} days ago}}'**
  String agoDays(int count);

  /// No description provided for @mkOneInfluencer.
  ///
  /// In en, this message translates to:
  /// **'Influencer'**
  String get mkOneInfluencer;

  /// No description provided for @mkOneAffiliate.
  ///
  /// In en, this message translates to:
  /// **'Affiliate'**
  String get mkOneAffiliate;

  /// No description provided for @mkOneAgency.
  ///
  /// In en, this message translates to:
  /// **'Agency'**
  String get mkOneAgency;

  /// No description provided for @mkOneBroker.
  ///
  /// In en, this message translates to:
  /// **'Broker'**
  String get mkOneBroker;

  /// No description provided for @mkOneOther.
  ///
  /// In en, this message translates to:
  /// **'Marketer'**
  String get mkOneOther;

  /// No description provided for @lvPlay.
  ///
  /// In en, this message translates to:
  /// **'Play'**
  String get lvPlay;

  /// No description provided for @lvPause.
  ///
  /// In en, this message translates to:
  /// **'Pause'**
  String get lvPause;

  /// No description provided for @bookingUploadPassport.
  ///
  /// In en, this message translates to:
  /// **'Upload passport photo'**
  String get bookingUploadPassport;

  /// No description provided for @bookingPassportSent.
  ///
  /// In en, this message translates to:
  /// **'Passport uploaded. Your booking is confirmed.'**
  String get bookingPassportSent;

  /// No description provided for @ncTitle.
  ///
  /// In en, this message translates to:
  /// **'Nawy card & points'**
  String get ncTitle;

  /// No description provided for @ncSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Show your card at any Nawy store to earn and spend points. Online and in-store points share one balance.'**
  String get ncSubtitle;

  /// No description provided for @ncBrand.
  ///
  /// In en, this message translates to:
  /// **'Nawy'**
  String get ncBrand;

  /// No description provided for @ncBalance.
  ///
  /// In en, this message translates to:
  /// **'Points balance'**
  String get ncBalance;

  /// No description provided for @ncWorth.
  ///
  /// In en, this message translates to:
  /// **'Worth {value}'**
  String ncWorth(String value);

  /// No description provided for @ncPending.
  ///
  /// In en, this message translates to:
  /// **'+{points} pending (available after the return window)'**
  String ncPending(String points);

  /// No description provided for @ncQrLabel.
  ///
  /// In en, this message translates to:
  /// **'Nawy membership QR code'**
  String get ncQrLabel;

  /// No description provided for @ncQrUnavailable.
  ///
  /// In en, this message translates to:
  /// **'QR unavailable'**
  String get ncQrUnavailable;

  /// No description provided for @ncRefresh.
  ///
  /// In en, this message translates to:
  /// **'Refresh'**
  String get ncRefresh;

  /// No description provided for @ncQrRefreshIn.
  ///
  /// In en, this message translates to:
  /// **'New code in {seconds}s'**
  String ncQrRefreshIn(int seconds);

  /// No description provided for @ncShowQr.
  ///
  /// In en, this message translates to:
  /// **'Show member QR'**
  String get ncShowQr;

  /// No description provided for @ncMemberNumber.
  ///
  /// In en, this message translates to:
  /// **'Member no.'**
  String get ncMemberNumber;

  /// No description provided for @ncMemberCopied.
  ///
  /// In en, this message translates to:
  /// **'Member number copied'**
  String get ncMemberCopied;

  /// No description provided for @ncMemberSince.
  ///
  /// In en, this message translates to:
  /// **'Member since {date}'**
  String ncMemberSince(String date);

  /// No description provided for @ncExpiring.
  ///
  /// In en, this message translates to:
  /// **'{points} pts expire on {date}'**
  String ncExpiring(String points, String date);

  /// No description provided for @ncToNextTier.
  ///
  /// In en, this message translates to:
  /// **'{points} points to {tier}'**
  String ncToNextTier(String points, String tier);

  /// No description provided for @ncTopTier.
  ///
  /// In en, this message translates to:
  /// **'You are at the top tier'**
  String get ncTopTier;

  /// No description provided for @ncHowItWorks.
  ///
  /// In en, this message translates to:
  /// **'How it works'**
  String get ncHowItWorks;

  /// No description provided for @ncEarnRule.
  ///
  /// In en, this message translates to:
  /// **'Earn {rate} point for every 1 {currency} you spend online or in our stores.'**
  String ncEarnRule(String rate, String currency);

  /// No description provided for @ncRedeemRule.
  ///
  /// In en, this message translates to:
  /// **'100 points = {value}. Use from {min} points, up to {pct}% of a bill.'**
  String ncRedeemRule(String value, String min, String pct);

  /// No description provided for @ncExpiryRule.
  ///
  /// In en, this message translates to:
  /// **'Points expire {months} months after you earn them (oldest first).'**
  String ncExpiryRule(String months);

  /// No description provided for @ncInStoreHint.
  ///
  /// In en, this message translates to:
  /// **'In store: open this screen and let the cashier scan your QR. The code changes every minute, so a screenshot will not work.'**
  String get ncInStoreHint;

  /// No description provided for @ncDisabled.
  ///
  /// In en, this message translates to:
  /// **'The Nawy card is not available in this country yet.'**
  String get ncDisabled;

  /// No description provided for @ncSummary.
  ///
  /// In en, this message translates to:
  /// **'Summary'**
  String get ncSummary;

  /// No description provided for @ncSummaryAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available'**
  String get ncSummaryAvailable;

  /// No description provided for @ncSummaryPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get ncSummaryPending;

  /// No description provided for @ncSummaryValue.
  ///
  /// In en, this message translates to:
  /// **'Value'**
  String get ncSummaryValue;

  /// No description provided for @ncSummaryTier.
  ///
  /// In en, this message translates to:
  /// **'Tier'**
  String get ncSummaryTier;

  /// No description provided for @ncHistory.
  ///
  /// In en, this message translates to:
  /// **'Points history'**
  String get ncHistory;

  /// No description provided for @ncEmptyHistory.
  ///
  /// In en, this message translates to:
  /// **'No points movements yet.'**
  String get ncEmptyHistory;

  /// No description provided for @ncLoadMore.
  ///
  /// In en, this message translates to:
  /// **'Load more'**
  String get ncLoadMore;

  /// No description provided for @ncExpiresOn.
  ///
  /// In en, this message translates to:
  /// **'Expires {date}'**
  String ncExpiresOn(String date);

  /// No description provided for @ncFilterAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get ncFilterAll;

  /// No description provided for @ncFilterInStore.
  ///
  /// In en, this message translates to:
  /// **'In store'**
  String get ncFilterInStore;

  /// No description provided for @ncFilterOnline.
  ///
  /// In en, this message translates to:
  /// **'Online'**
  String get ncFilterOnline;

  /// No description provided for @ncFilterRedeemed.
  ///
  /// In en, this message translates to:
  /// **'Redeemed'**
  String get ncFilterRedeemed;

  /// No description provided for @ncFilterExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get ncFilterExpired;

  /// No description provided for @ncStorePurchases.
  ///
  /// In en, this message translates to:
  /// **'In-store purchases'**
  String get ncStorePurchases;

  /// No description provided for @ncEmptyPurchases.
  ///
  /// In en, this message translates to:
  /// **'No in-store purchases yet.'**
  String get ncEmptyPurchases;

  /// No description provided for @ncItems.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 item} other{{count} items}}'**
  String ncItems(int count);

  /// No description provided for @ncPointsEarned.
  ///
  /// In en, this message translates to:
  /// **'+{points} pts'**
  String ncPointsEarned(String points);

  /// No description provided for @ncPointsRedeemed.
  ///
  /// In en, this message translates to:
  /// **'−{points} pts'**
  String ncPointsRedeemed(String points);

  /// No description provided for @ncPts.
  ///
  /// In en, this message translates to:
  /// **'{points} pts'**
  String ncPts(String points);

  /// No description provided for @ncSaleCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get ncSaleCompleted;

  /// No description provided for @ncSaleVoided.
  ///
  /// In en, this message translates to:
  /// **'Voided'**
  String get ncSaleVoided;

  /// No description provided for @ncSalePartiallyRefunded.
  ///
  /// In en, this message translates to:
  /// **'Partly refunded'**
  String get ncSalePartiallyRefunded;

  /// No description provided for @ncSaleRefunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get ncSaleRefunded;

  /// No description provided for @ncTypeEarn.
  ///
  /// In en, this message translates to:
  /// **'Points earned'**
  String get ncTypeEarn;

  /// No description provided for @ncTypeRedeem.
  ///
  /// In en, this message translates to:
  /// **'Points spent'**
  String get ncTypeRedeem;

  /// No description provided for @ncTypeExpire.
  ///
  /// In en, this message translates to:
  /// **'Points expired'**
  String get ncTypeExpire;

  /// No description provided for @ncTypeReverseEarn.
  ///
  /// In en, this message translates to:
  /// **'Points reversed (refund)'**
  String get ncTypeReverseEarn;

  /// No description provided for @ncTypeReverseRedeem.
  ///
  /// In en, this message translates to:
  /// **'Points returned'**
  String get ncTypeReverseRedeem;

  /// No description provided for @ncTypeAdjust.
  ///
  /// In en, this message translates to:
  /// **'Adjustment'**
  String get ncTypeAdjust;

  /// No description provided for @ncTypeSignupBonus.
  ///
  /// In en, this message translates to:
  /// **'Welcome bonus'**
  String get ncTypeSignupBonus;

  /// No description provided for @ncTypeReferralBonus.
  ///
  /// In en, this message translates to:
  /// **'Referral bonus'**
  String get ncTypeReferralBonus;

  /// No description provided for @ncTypeMigrationOpening.
  ///
  /// In en, this message translates to:
  /// **'Opening balance'**
  String get ncTypeMigrationOpening;

  /// No description provided for @ncStatusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get ncStatusPending;

  /// No description provided for @ncStatusAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available'**
  String get ncStatusAvailable;

  /// No description provided for @ncStatusVoid.
  ///
  /// In en, this message translates to:
  /// **'Void'**
  String get ncStatusVoid;

  /// No description provided for @ncReceipt.
  ///
  /// In en, this message translates to:
  /// **'Receipt {number}'**
  String ncReceipt(String number);

  /// No description provided for @ncSubtotal.
  ///
  /// In en, this message translates to:
  /// **'Subtotal'**
  String get ncSubtotal;

  /// No description provided for @ncDiscount.
  ///
  /// In en, this message translates to:
  /// **'Discount'**
  String get ncDiscount;

  /// No description provided for @ncTax.
  ///
  /// In en, this message translates to:
  /// **'Tax'**
  String get ncTax;

  /// No description provided for @ncTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get ncTotal;

  /// No description provided for @ncPayments.
  ///
  /// In en, this message translates to:
  /// **'Payments'**
  String get ncPayments;

  /// No description provided for @ncRefundedQty.
  ///
  /// In en, this message translates to:
  /// **'{qty} refunded'**
  String ncRefundedQty(String qty);

  /// No description provided for @loadingLabel.
  ///
  /// In en, this message translates to:
  /// **'Loading'**
  String get loadingLabel;

  /// No description provided for @notFoundTitle.
  ///
  /// In en, this message translates to:
  /// **'Not found'**
  String get notFoundTitle;

  /// No description provided for @notFoundBody.
  ///
  /// In en, this message translates to:
  /// **'This page doesn\'t exist or is no longer available.'**
  String get notFoundBody;

  /// No description provided for @notFoundCta.
  ///
  /// In en, this message translates to:
  /// **'Go to home'**
  String get notFoundCta;

  /// No description provided for @checkoutUsePoints.
  ///
  /// In en, this message translates to:
  /// **'Use Nawy points'**
  String get checkoutUsePoints;

  /// No description provided for @checkoutPointsBalance.
  ///
  /// In en, this message translates to:
  /// **'{points} points available (worth {value})'**
  String checkoutPointsBalance(String points, String value);

  /// No description provided for @checkoutPointsToUse.
  ///
  /// In en, this message translates to:
  /// **'Points to use'**
  String get checkoutPointsToUse;

  /// No description provided for @checkoutPointsSave.
  ///
  /// In en, this message translates to:
  /// **'Points discount: {amount}'**
  String checkoutPointsSave(String amount);

  /// No description provided for @checkoutPointsChecking.
  ///
  /// In en, this message translates to:
  /// **'Checking your points discount…'**
  String get checkoutPointsChecking;

  /// No description provided for @checkoutPointsMin.
  ///
  /// In en, this message translates to:
  /// **'Use at least {min} points.'**
  String checkoutPointsMin(String min);

  /// No description provided for @checkoutPointsMaxBalance.
  ///
  /// In en, this message translates to:
  /// **'You don\'t have that many points.'**
  String get checkoutPointsMaxBalance;

  /// No description provided for @checkoutPointsMaxOrder.
  ///
  /// In en, this message translates to:
  /// **'You can use up to {max} points on this order.'**
  String checkoutPointsMaxOrder(String max);

  /// No description provided for @checkoutPointsNeedMin.
  ///
  /// In en, this message translates to:
  /// **'Collect at least {min} points to start using them.'**
  String checkoutPointsNeedMin(String min);

  /// No description provided for @checkoutPointsOrderTooSmall.
  ///
  /// In en, this message translates to:
  /// **'Points can\'t be used on this order because its value is below the redemption minimum.'**
  String get checkoutPointsOrderTooSmall;

  /// No description provided for @checkoutPointsApplied.
  ///
  /// In en, this message translates to:
  /// **'{points} points · {amount} off'**
  String checkoutPointsApplied(String points, String amount);

  /// No description provided for @sellerTitle.
  ///
  /// In en, this message translates to:
  /// **'Seller'**
  String get sellerTitle;

  /// No description provided for @sellerSince.
  ///
  /// In en, this message translates to:
  /// **'Selling on Nawy since {date}'**
  String sellerSince(String date);

  /// No description provided for @sellerCustomers.
  ///
  /// In en, this message translates to:
  /// **'{count} customers in the last 90 days'**
  String sellerCustomers(String count);

  /// No description provided for @sellerProducts.
  ///
  /// In en, this message translates to:
  /// **'Products from this seller ({count})'**
  String sellerProducts(int count);

  /// No description provided for @sellerNoProducts.
  ///
  /// In en, this message translates to:
  /// **'This seller has no products available in your country right now.'**
  String get sellerNoProducts;

  /// No description provided for @sellerRatingsTitle.
  ///
  /// In en, this message translates to:
  /// **'Seller ratings'**
  String get sellerRatingsTitle;

  /// No description provided for @walletWithdrawTitle.
  ///
  /// In en, this message translates to:
  /// **'Withdraw to bank'**
  String get walletWithdrawTitle;

  /// No description provided for @walletWithdrawAvailable.
  ///
  /// In en, this message translates to:
  /// **'Available to withdraw: {amount}'**
  String walletWithdrawAvailable(String amount);

  /// No description provided for @walletWithdrawAmount.
  ///
  /// In en, this message translates to:
  /// **'Amount'**
  String get walletWithdrawAmount;

  /// No description provided for @walletWithdrawBank.
  ///
  /// In en, this message translates to:
  /// **'Bank name'**
  String get walletWithdrawBank;

  /// No description provided for @walletWithdrawIban.
  ///
  /// In en, this message translates to:
  /// **'IBAN'**
  String get walletWithdrawIban;

  /// No description provided for @walletWithdrawIbanHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. AE07 0331 2345 6789 0123 456'**
  String get walletWithdrawIbanHint;

  /// No description provided for @walletWithdrawNote.
  ///
  /// In en, this message translates to:
  /// **'Our team reviews each request and transfers the money to your bank account. The amount is held until then.'**
  String get walletWithdrawNote;

  /// No description provided for @walletWithdrawSubmit.
  ///
  /// In en, this message translates to:
  /// **'Request withdrawal'**
  String get walletWithdrawSubmit;

  /// No description provided for @walletWithdrawSent.
  ///
  /// In en, this message translates to:
  /// **'Withdrawal request sent. We\'ll let you know when it\'s processed.'**
  String get walletWithdrawSent;

  /// No description provided for @walletWithdrawAmountInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid amount.'**
  String get walletWithdrawAmountInvalid;

  /// No description provided for @walletWithdrawAboveBalance.
  ///
  /// In en, this message translates to:
  /// **'The amount is more than your wallet balance.'**
  String get walletWithdrawAboveBalance;

  /// No description provided for @clsSearchIn.
  ///
  /// In en, this message translates to:
  /// **'Search in {section}'**
  String clsSearchIn(String section);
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
