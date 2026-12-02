// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get acctSrTitle => 'Special requests';

  @override
  String get acctSrNew => 'New request';

  @override
  String get acctSrEmpty => 'No special requests yet';

  @override
  String get acctSrEmptyBody =>
      'Can\'t find what you need? Post a request and matching brokers will contact you.';

  @override
  String get acctSrIntro =>
      'Tell us what you\'re looking for. We\'ll notify the brokers who deal in that category.';

  @override
  String get acctSrStatusOpen => 'Open';

  @override
  String get acctSrStatusInProgress => 'In progress';

  @override
  String get acctSrStatusClosed => 'Closed';

  @override
  String get acctSrClose => 'Close request';

  @override
  String get acctSrCloseConfirm => 'Close this request?';

  @override
  String get acctSrClosed => 'Request closed';

  @override
  String get acctSrAllCities => 'All cities';

  @override
  String get acctSrCategory => 'Category';

  @override
  String get acctSrSelectCategory => 'Select a category';

  @override
  String get acctSrCity => 'City';

  @override
  String get acctSrFieldTitle => 'What are you looking for?';

  @override
  String get acctSrDescription => 'Description';

  @override
  String get acctSrDescriptionHint =>
      'Model, condition, quantity and any details that help';

  @override
  String get acctSrBudget => 'Budget';

  @override
  String get acctSrOptional => 'optional';

  @override
  String get acctSrCurrency => 'Currency';

  @override
  String get acctSrSubmit => 'Post request';

  @override
  String get acctSrPosted => 'Request posted';

  @override
  String acctSrBrokersNotified(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count brokers have been notified.',
      one: '1 broker has been notified.',
      zero: 'We\'ll notify matching brokers as soon as they\'re available.',
    );
    return '$_temp0';
  }

  @override
  String get acctSrViewMine => 'View my requests';

  @override
  String get acctSrBrokersLabel => 'Brokers notified';

  @override
  String get acctSrCategoryRequired => 'Choose a category';

  @override
  String get acctSrTitleRequired => 'Enter at least 3 characters';

  @override
  String get acctSrDescriptionShort =>
      'Describe your request in at least 10 characters';

  @override
  String get acctSrBudgetInvalid => 'Enter a whole number';

  @override
  String get linkOpening => 'Opening link…';

  @override
  String get vertCalSelectDates => 'Select dates';

  @override
  String get vertCalPrevMonth => 'Previous month';

  @override
  String get vertCalNextMonth => 'Next month';

  @override
  String get vertCalUnavailable => 'Availability couldn\'t be loaded';

  @override
  String get vertCalNoDates => 'No available dates this month';

  @override
  String get vertCalTimeSlot => 'Time slot';

  @override
  String get vertCalFullDay => 'Full day';

  @override
  String get vertCalSlotMorning => 'Morning';

  @override
  String get vertCalSlotEvening => 'Evening';

  @override
  String get vertCalSlotCustom => 'Slot';

  @override
  String get vertCalOvernight => 'Include overnight stay';

  @override
  String get vertCalRangeUnavailable =>
      'Some of these dates aren\'t available. Pick another range.';

  @override
  String get vertCalSubtotal => 'Unit subtotal';

  @override
  String get vertCalIncluded => 'Added to the trip total';

  @override
  String get discCampaignNotAvailable => 'This campaign is not available.';

  @override
  String get discCampaignNoProducts => 'No products in this campaign yet.';

  @override
  String get discStartsIn => 'Starts in';

  @override
  String get discEndsIn => 'Ends in';

  @override
  String discCountdown(int d, String h, String m, String s) {
    return '${d}d $h:$m:$s';
  }

  @override
  String discOfferFree(int qty, int free) {
    return 'Buy $qty, get $free free';
  }

  @override
  String discOfferAmount(int qty, String value, String currency) {
    return 'Buy $qty, save $value $currency each';
  }

  @override
  String discOfferPercent(int qty, String value) {
    return 'Buy $qty, save $value%';
  }

  @override
  String get discNawyOptions => 'Nawy Options';

  @override
  String get discJustForYou => 'Just for you';

  @override
  String get discNawyTopPicks => 'Nawy top picks';

  @override
  String get discScopeTabsLabel => 'Category sections';

  @override
  String get discScopeAll => 'All';

  @override
  String get discScopeGeneral => 'General';

  @override
  String get discScopeGlobal => 'Global';

  @override
  String get discSortLabel => 'Sort';

  @override
  String get discSortDefault => 'Recommended';

  @override
  String get discSortName => 'A–Z';

  @override
  String get discSortNewest => 'Newest';

  @override
  String get discSortOldest => 'Oldest';

  @override
  String get discCategoriesEmpty => 'No categories in this section yet.';

  @override
  String get discFeaturedMarketers => 'Featured marketers';

  @override
  String get discViewProduct => 'View product';

  @override
  String get discClose => 'Close';

  @override
  String get aiErrorGeneric => 'Something went wrong. Please try again.';

  @override
  String get aiTakePhoto => 'Take a photo';

  @override
  String get aiChooseGallery => 'Choose from gallery';

  @override
  String get aiImageSearchOpen => 'Search by photo';

  @override
  String get aiImageSearchSubtitle =>
      'Snap or upload a photo of a product and we\'ll find similar items.';

  @override
  String get aiImageSearchPrivacy =>
      'Your photo is used only for this search and is not stored.';

  @override
  String get aiImageSearchSearching => 'Looking for similar products…';

  @override
  String get aiImageSearchResultsTitle => 'Similar to your photo';

  @override
  String aiImageSearchResultsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count products',
      one: '1 product',
    );
    return '$_temp0';
  }

  @override
  String get aiImageSearchNoResults =>
      'We couldn\'t find similar products. Try another photo or search by text.';

  @override
  String aiImageSearchRefine(String query) {
    return 'Search for “$query”';
  }

  @override
  String get aiImageSearchTryAnother => 'Try another photo';

  @override
  String get aiAssistantEntry => 'Nawy AI';

  @override
  String get aiAssistantTitle => 'Nawy AI assistant';

  @override
  String get aiAssistantSubtitle =>
      'Tell me what you need — I\'ll find it on Nawy.';

  @override
  String get aiAssistantWelcome =>
      'Hi! Describe what you\'re looking for, who it\'s for and your budget.';

  @override
  String get aiAssistantPlaceholder => 'e.g. a gift for my mom under 200';

  @override
  String get aiAssistantSend => 'Send';

  @override
  String get aiAssistantNewChat => 'New chat';

  @override
  String get aiAssistantThinking => 'Finding the best picks…';

  @override
  String get aiAssistantOverBudget =>
      'Nothing fits the budget exactly — these are the closest options.';

  @override
  String get aiAssistantDisclaimer =>
      'AI suggestions. Prices and stock come from the store.';

  @override
  String get aiAssistantStarter1 => 'Gift for my mom under 200';

  @override
  String get aiAssistantStarter2 => 'Wireless headphones';

  @override
  String get aiAssistantStarter3 => 'Kitchen essentials';

  @override
  String get aiTryOnButton => 'Try it on';

  @override
  String get aiTryOnBeta => 'Beta';

  @override
  String get aiTryOnTitle => 'Virtual try-on';

  @override
  String get aiTryOnConsentTitle => 'Before you start';

  @override
  String aiTryOnConsentText(int hours) {
    return 'Your photo is processed by AI to create this preview. It is kept for at most $hours hours, is never used to train AI models, and you can delete it at any time.';
  }

  @override
  String get aiTryOnConsentAgree => 'I agree, continue';

  @override
  String get aiTryOnTipGlasses =>
      'Use a clear, front-facing photo of your face in good light.';

  @override
  String get aiTryOnTipWatch =>
      'Use a photo of your wrist, in good light, with the wrist visible.';

  @override
  String get aiTryOnTipApparel =>
      'Use a full-body photo, standing straight, plain background.';

  @override
  String get aiTryOnTipShoes => 'Use a photo of your feet in good light.';

  @override
  String aiTryOnRemaining(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count free try-ons left today',
      one: '1 free try-on left today',
    );
    return '$_temp0';
  }

  @override
  String get aiTryOnNoneLeft =>
      'You\'ve used today\'s free try-ons. Come back tomorrow.';

  @override
  String get aiTryOnProcessing => 'Creating your preview…';

  @override
  String get aiTryOnProcessingHint => 'This can take up to a minute.';

  @override
  String get aiTryOnResultDisclaimer =>
      'AI preview — the actual product may differ.';

  @override
  String get aiTryOnDeletePhoto => 'Delete my photo';

  @override
  String get aiTryOnDeleted => 'Your photo has been deleted.';

  @override
  String get aiTryOnTryAgain => 'Try another photo';

  @override
  String get aiTryOnHelpful => 'Helpful';

  @override
  String get aiTryOnNotHelpful => 'Not helpful';

  @override
  String get aiTryOnThanks => 'Thanks for your feedback!';

  @override
  String get aiTryOnLoginRequired =>
      'Sign in to try this product on with your own photo.';

  @override
  String get aiTryOnLogin => 'Sign in';

  @override
  String get appName => 'Nawy';

  @override
  String get tabHome => 'Home';

  @override
  String get tabCategories => 'Categories';

  @override
  String get tabDeals => 'Deals';

  @override
  String get tabAccount => 'Account';

  @override
  String get tabCart => 'Cart';

  @override
  String get welcomeTitle => 'Welcome to Nawy';

  @override
  String get welcomeBody =>
      'Choose where you shop and your language. You can change this later in Account.';

  @override
  String get language => 'Language';

  @override
  String get shipTo => 'Ship to';

  @override
  String get country => 'Country';

  @override
  String get english => 'English';

  @override
  String get arabic => 'العربية';

  @override
  String get continueLabel => 'Continue';

  @override
  String get retry => 'Retry';

  @override
  String get cancel => 'Cancel';

  @override
  String get close => 'Close';

  @override
  String get back => 'Back';

  @override
  String get ok => 'OK';

  @override
  String get errorGenericTitle => 'Something went wrong';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorNetworkTitle => 'No connection';

  @override
  String get errorNetwork => 'Check your internet connection and try again.';

  @override
  String get errorTimeout => 'The request timed out. Please try again.';

  @override
  String get errorRateLimited =>
      'Too many attempts. Please wait a minute and try again.';

  @override
  String get errorNotFound => 'We couldn\'t find what you were looking for.';

  @override
  String get sessionExpired => 'Your session has expired. Please log in again.';

  @override
  String get loginTitle => 'Welcome back';

  @override
  String get signupTitle => 'Create your Nawy account';

  @override
  String get logIn => 'Log in';

  @override
  String get signUp => 'Sign up';

  @override
  String get logInOrSignUp => 'Log in / Sign up';

  @override
  String get emailOrMobile => 'Email or mobile number';

  @override
  String get emailOrMobileHint => 'Enter your email or mobile number';

  @override
  String get email => 'Email';

  @override
  String get emailHint => 'name@example.com';

  @override
  String get fullName => 'Full name';

  @override
  String get fullNameHint => 'Your name';

  @override
  String get mobileOptional => 'Mobile number (optional)';

  @override
  String get password => 'Password';

  @override
  String get passwordHint => 'At least 8 characters';

  @override
  String get confirmPassword => 'Confirm password';

  @override
  String get forgotPassword => 'Forgot password?';

  @override
  String get showPassword => 'Show password';

  @override
  String get hidePassword => 'Hide password';

  @override
  String get clearText => 'Clear';

  @override
  String get termsPrefix => 'By continuing, you agree to our ';

  @override
  String get terms => 'Terms';

  @override
  String get and => ' and ';

  @override
  String get privacyPolicy => 'Privacy Policy';

  @override
  String get male => 'Male';

  @override
  String get female => 'Female';

  @override
  String get haveReferralCode => 'Have a referral code?';

  @override
  String get referralCode => 'Referral code';

  @override
  String get createAccount => 'Create account';

  @override
  String get verifyPhoneTitle => 'Verify your mobile number';

  @override
  String get verifyEmailTitle => 'Verify your email';

  @override
  String otpSentTo(String destination) {
    return 'Enter the 6-digit code we sent to $destination.';
  }

  @override
  String get didntGetCode => 'Didn\'t get the code?';

  @override
  String resendIn(String time) {
    return 'Resend in $time';
  }

  @override
  String get resend => 'Resend code';

  @override
  String get verify => 'Verify';

  @override
  String otpDigit(int index, int count) {
    return 'Digit $index of $count';
  }

  @override
  String get skipForNow => 'Skip for now';

  @override
  String get phoneVerified => 'Your mobile number is verified.';

  @override
  String get emailVerified => 'Your email is verified.';

  @override
  String get forgotTitle => 'Forgot your password?';

  @override
  String get forgotBody =>
      'Enter your email or mobile number and we\'ll send you a code to reset your password.';

  @override
  String get sendCode => 'Send code';

  @override
  String get resetTitle => 'Reset your password';

  @override
  String resetBody(String destination) {
    return 'Enter the code sent to $destination and choose a new password.';
  }

  @override
  String get newPassword => 'New password';

  @override
  String get confirmNewPassword => 'Confirm new password';

  @override
  String get resetPassword => 'Reset password';

  @override
  String get passwordResetDone =>
      'Your password has been reset. Log in with your new password.';

  @override
  String get fieldRequired => 'This field is required';

  @override
  String get invalidEmail => 'Enter a valid email address';

  @override
  String get passwordTooShort => 'Use at least 8 characters';

  @override
  String get passwordsDontMatch => 'Passwords don\'t match';

  @override
  String get otpIncomplete => 'Enter the 6-digit code';

  @override
  String welcomeUser(String name) {
    return 'Welcome, $name';
  }

  @override
  String get logout => 'Log out';

  @override
  String get logoutConfirmTitle => 'Log out?';

  @override
  String get logoutConfirmBody => 'You can log back in at any time.';

  @override
  String get loggedOut => 'You have been logged out.';

  @override
  String get accountGuestTitle => 'Shop smarter with Nawy';

  @override
  String get accountGuestBody =>
      'Sign in to track orders, save favourites and check out faster.';

  @override
  String get helpCenter => 'Help center';

  @override
  String get aboutNawy => 'About Nawy';

  @override
  String get policies => 'Policies';

  @override
  String versionLabel(String version, String build) {
    return 'Version $version ($build) · © 2026 Nawy';
  }

  @override
  String get verifyPhone => 'Verify mobile number';

  @override
  String get verifyEmail => 'Verify email';

  @override
  String get verified => 'Verified';

  @override
  String get comingSoonTitle => 'Coming soon';

  @override
  String comingSoonBody(String phase) {
    return 'This screen is being built ($phase).';
  }

  @override
  String get fastDelivery => 'Fast delivery';

  @override
  String get tomorrow => 'Tomorrow';

  @override
  String get bestSeller => 'Best Seller';

  @override
  String get ad => 'Ad';

  @override
  String endsIn(String time) {
    return 'Ends in $time';
  }

  @override
  String get soldOut => 'Sold out';

  @override
  String lowStock(int count) {
    return 'Only $count left';
  }

  @override
  String get freeDelivery => 'Free delivery';

  @override
  String get live => 'LIVE';

  @override
  String off(int pct) {
    return '$pct% off';
  }

  @override
  String get viewAll => 'View all';

  @override
  String get searchHint => 'What are you looking for?';

  @override
  String get addToWishlist => 'Add to wishlist';

  @override
  String get removeFromWishlist => 'Remove from wishlist';

  @override
  String get addToCart => 'Add to cart';

  @override
  String get quickAdd => 'Quick add';

  @override
  String get increase => 'Increase quantity';

  @override
  String get decrease => 'Decrease quantity';

  @override
  String get remove => 'Remove';

  @override
  String get quantity => 'Quantity';

  @override
  String ratingLabel(String value, int count) {
    return 'Rated $value out of 5, $count reviews';
  }

  @override
  String cartBadge(int count) {
    return '$count items in cart';
  }

  @override
  String get emptyStateTitle => 'Nothing here yet';

  @override
  String get exploreCategories => 'Explore categories';

  @override
  String get widgetGallery => 'Widget gallery';

  @override
  String get debugTools => 'Debug tools';

  @override
  String get changeCountryTitle => 'Change country?';

  @override
  String get changeCountryBody =>
      'Your cart is saved per country. Switching shows the cart for the new country.';

  @override
  String get invalidCredentials => 'Incorrect email/mobile number or password.';

  @override
  String get wishlistAdded => 'Added to your wishlist';

  @override
  String get wishlistRemoved => 'Removed from your wishlist';

  @override
  String get view => 'View';

  @override
  String get addedToCart => 'Added to cart';

  @override
  String get cartTotal => 'Cart total:';

  @override
  String get continueShopping => 'Continue shopping';

  @override
  String get viewCart => 'View cart';

  @override
  String get shopDeals => 'Shop deals';

  @override
  String get serviceShop => 'Shop';

  @override
  String get serviceClassifieds => 'Classifieds';

  @override
  String get serviceTravel => 'Travel';

  @override
  String get serviceMarketers => 'Marketers';

  @override
  String get serviceLive => 'Live';

  @override
  String deliverTo(String place) {
    return 'Deliver to $place';
  }

  @override
  String get changeLocation => 'Change country';

  @override
  String searchHintTerm(String term) {
    return 'Search \"$term\"';
  }

  @override
  String get homeEmptyTitle => 'Your home page is on its way';

  @override
  String get homeEmptyBody =>
      'Browse categories and deals while we set up this store.';

  @override
  String get browseDeals => 'Browse deals';

  @override
  String get backToTop => 'Back to top';

  @override
  String get noCategories => 'No categories yet';

  @override
  String viewAllIn(String name) {
    return 'View all $name';
  }

  @override
  String get searchLooking => 'What are you looking for?';

  @override
  String get recentSearches => 'Recent searches';

  @override
  String get trendingSearches => 'Trending searches';

  @override
  String get clear => 'Clear';

  @override
  String inCategory(String name) {
    return 'in $name';
  }

  @override
  String get fillSearch => 'Use this search';

  @override
  String removeRecent(String term) {
    return 'Remove $term';
  }

  @override
  String get noSuggestions =>
      'No suggestions. Press search to see all results.';

  @override
  String get sortRecommended => 'Recommended';

  @override
  String get sortPriceAsc => 'Price: low to high';

  @override
  String get sortPriceDesc => 'Price: high to low';

  @override
  String get sortTopRated => 'Top rated';

  @override
  String get sortNewest => 'Newest';

  @override
  String get sortBestSelling => 'Best selling';

  @override
  String get sortBy => 'Sort by';

  @override
  String get sort => 'Sort';

  @override
  String get filters => 'Filters';

  @override
  String get filter => 'Filter';

  @override
  String filterCount(int count) {
    return 'Filter · $count';
  }

  @override
  String get clearAll => 'Clear all';

  @override
  String get apply => 'Apply';

  @override
  String get delivery => 'Delivery';

  @override
  String priceWithCurrency(String currency) {
    return 'Price ($currency)';
  }

  @override
  String get price => 'Price';

  @override
  String get rating => 'Rating';

  @override
  String starsAndUp(int count) {
    return '$count★ & up';
  }

  @override
  String resultsFor(int total, String q) {
    return '$total results for \"$q\"';
  }

  @override
  String resultsCount(int total) {
    return '$total results';
  }

  @override
  String get noResultsTitle => 'No results found';

  @override
  String get noResultsBody => 'Try a different word or remove some filters.';

  @override
  String get noProductsTitle => 'No products here yet';

  @override
  String get noProductsBody =>
      'New products are added all the time. Check back soon.';

  @override
  String get loadMoreFailed => 'Couldn\'t load more.';

  @override
  String get products => 'Products';

  @override
  String offersForItem(int count) {
    return '$count offers for this item';
  }

  @override
  String soldBy(String name) {
    return 'Sold by $name';
  }

  @override
  String get sizeGuide => 'Size guide';

  @override
  String get size => 'Size';

  @override
  String get howToMeasure => 'How to measure';

  @override
  String get share => 'Share';

  @override
  String get linkCopied => 'Link copied';

  @override
  String ratingsCount(int count) {
    return '$count ratings';
  }

  @override
  String soldRecently(int count) {
    return '$count sold recently';
  }

  @override
  String bestSellerRank(int rank, String category) {
    return '#$rank in $category';
  }

  @override
  String percentOff(int pct) {
    return '$pct% OFF';
  }

  @override
  String get pdpMeasureTitle => 'Your measurements';

  @override
  String get pdpMeasureHint =>
      'Enter your measurements so this item is made to fit you.';

  @override
  String get pdpMeasureUseLast => 'Use my last measurements';

  @override
  String get pdpMeasureNoneSaved => 'No saved measurements yet';

  @override
  String pdpMeasureRequired(String field) {
    return '$field is required';
  }

  @override
  String pdpMeasureRange(String field, String min, String max, String unit) {
    return '$field must be between $min and $max $unit';
  }

  @override
  String get pdpMeasureSelect => 'Select';

  @override
  String pdpCampaignLabel(String name) {
    return 'Campaign: $name';
  }

  @override
  String get pdpQtyOffersTitle => 'Buy more, save more';

  @override
  String get pdpQtyOfferCampaignOnly => 'during the campaign';

  @override
  String get pdpPaymentOffers => 'Payment offers';

  @override
  String pdpWalletBalance(String amount) {
    return 'Balance $amount';
  }

  @override
  String get pdpBnplHint => 'Split your payment into instalments';

  @override
  String get pdpLearnMore => 'Learn more';

  @override
  String get cartNawyOptionsLabel => 'Nawy Options';

  @override
  String get ckContractTitle => 'Seller contract';

  @override
  String get ckContractNotice =>
      'This seller requires you to read and accept their contract before you place the order.';

  @override
  String get ckContractLoadFailed =>
      'The contract could not be loaded. Try again.';

  @override
  String get ckContractDownload => 'Download PDF';

  @override
  String get ckContractReadConfirm => 'I have read the contract';

  @override
  String get ckContractScrollHint =>
      'Scroll to the end of the contract to accept it.';

  @override
  String get ckContractAccept => 'Accept contract';

  @override
  String get ckContractReview => 'Review';

  @override
  String get ckContractAccepted => 'Seller contract accepted';

  @override
  String get ckBankTitle => 'Pay by bank transfer';

  @override
  String get ckBankInstructions =>
      'Transfer the order total to the account below, using your order number as the reference.';

  @override
  String get ckBankName => 'Bank';

  @override
  String get ckBankAccountName => 'Account name';

  @override
  String get ckBankAccountNumber => 'Account number';

  @override
  String get ckBankIban => 'IBAN';

  @override
  String get ckBankSwift => 'SWIFT';

  @override
  String get ckBankReference => 'Reference';

  @override
  String get ckCopied => 'Copied';

  @override
  String get ckProofTitle => 'Upload your transfer receipt';

  @override
  String get ckProofDesc =>
      'A photo or screenshot of the receipt (JPG or PNG, up to 10 MB).';

  @override
  String get ckProofNote => 'Note (optional)';

  @override
  String get ckProofChoose => 'Choose image';

  @override
  String get ckProofSubmit => 'Upload';

  @override
  String get ckProofUploaded =>
      'Receipt uploaded. We\'ll confirm your payment soon.';

  @override
  String get ckProofTooLarge => 'The file is larger than 10 MB.';

  @override
  String flashSaleEnds(String time) {
    return 'Flash sale ends in $time';
  }

  @override
  String get installmentsTitle => 'Pay in installments';

  @override
  String couponCopied(String code) {
    return 'Code $code copied';
  }

  @override
  String getItBy(String date) {
    return 'Get it $date';
  }

  @override
  String orderWithin(String time) {
    return 'Order within $time';
  }

  @override
  String get free => 'Free';

  @override
  String get today => 'Today';

  @override
  String get moreDeliveryOptions => 'More delivery options';

  @override
  String onlyLeft(int count) {
    return 'Only $count left in stock — order soon';
  }

  @override
  String get outOfStock => 'Out of stock';

  @override
  String selectedValue(String name, String value) {
    return '$name: $value';
  }

  @override
  String get unavailable => 'Unavailable';

  @override
  String get hassleFree => 'Hassle-free shopping';

  @override
  String get easyReturns => 'Easy returns';

  @override
  String warrantyMonths(int months) {
    return '$months-month warranty';
  }

  @override
  String get codAvailable => 'Cash on delivery available';

  @override
  String get securePayments => 'Secure payments';

  @override
  String positiveRatings(int pct) {
    return '$pct% positive ratings';
  }

  @override
  String itemAsShown(int pct) {
    return 'Item as shown $pct%';
  }

  @override
  String partnerSince(int years) {
    return 'Partner since $years+ years';
  }

  @override
  String moreOffersFrom(int count) {
    return '$count more offers from';
  }

  @override
  String get protectPurchase => 'Protect your purchase';

  @override
  String get noWarranty => 'No extra warranty';

  @override
  String get productOverview => 'Product overview';

  @override
  String get highlights => 'Highlights';

  @override
  String get specifications => 'Specifications';

  @override
  String get description => 'Description';

  @override
  String get boughtTogether => 'Frequently bought together';

  @override
  String totalForItems(int count) {
    return 'Total for $count items';
  }

  @override
  String addNToCart(int count) {
    return 'Add $count to cart';
  }

  @override
  String get ratingsReviews => 'Ratings & reviews';

  @override
  String seeAllReviews(int count) {
    return 'See all $count reviews';
  }

  @override
  String get verifiedPurchase => 'Verified purchase';

  @override
  String get noReviewsYet => 'No reviews yet';

  @override
  String get noReviewsBody =>
      'Reviews from customers who bought this item will appear here.';

  @override
  String get youMayAlsoLike => 'You may also like';

  @override
  String moreFrom(String brand) {
    return 'More from $brand';
  }

  @override
  String get topPicks => 'Top picks for you';

  @override
  String get recentlyViewed => 'Recently viewed';

  @override
  String get qty => 'QTY';

  @override
  String get sellerReply => 'Seller reply';

  @override
  String helpfulCount(int count) {
    return '$count found this helpful';
  }

  @override
  String get searchDeals => 'Search deals';

  @override
  String get allDeals => 'All deals';

  @override
  String get biggestDiscounts => 'Biggest discounts';

  @override
  String get popularNow => 'Popular right now';

  @override
  String get noDealsTitle => 'No deals right now';

  @override
  String get noDealsBody => 'New deals drop often. Check back soon.';

  @override
  String get wishlistTitle => 'Wishlist';

  @override
  String allItems(int count) {
    return 'All items ($count)';
  }

  @override
  String get newList => 'New list';

  @override
  String get listName => 'List name';

  @override
  String get create => 'Create';

  @override
  String get wishlistEmptyTitle => 'Your wishlist is empty';

  @override
  String get wishlistEmptyBody =>
      'Tap the heart on any product to save it here.';

  @override
  String get startShopping => 'Start shopping';

  @override
  String get movedToCart => 'Moved to cart';

  @override
  String get moveToCart => 'Move to cart';

  @override
  String get moreFromThisBrand => 'More from this brand';

  @override
  String get cartTitle => 'Cart';

  @override
  String cartItemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return '$_temp0';
  }

  @override
  String get cartEmptyTitle => 'Your cart is empty';

  @override
  String get cartEmptyBody => 'What are you waiting for?';

  @override
  String get cartBestsellers => 'Bestsellers for you';

  @override
  String get cartYouMightLike => 'You might also like';

  @override
  String get cartCheckout => 'Checkout';

  @override
  String cartSaved(String amount) {
    return '$amount saved!';
  }

  @override
  String get cartRemoved => 'Item removed from cart';

  @override
  String get cartUndo => 'Undo';

  @override
  String get cartOutOfStock => 'Out of stock — remove it to check out';

  @override
  String get cartPriceChanged => 'Price changed since you added it';

  @override
  String cartOnlyLeft(int count) {
    return 'Only $count left in stock';
  }

  @override
  String cartSoldBy(String name) {
    return 'Sold by $name';
  }

  @override
  String cartGetIt(String date) {
    return 'Get it $date';
  }

  @override
  String get cartShipmentStandard => 'Standard delivery';

  @override
  String get cartGroupFreeDelivery => 'Free delivery on this shipment';

  @override
  String get cartOrderSummary => 'Order summary';

  @override
  String cartSubtotalItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return 'Subtotal ($_temp0)';
  }

  @override
  String get cartShippingFee => 'Shipping';

  @override
  String get cartDiscount => 'Discount';

  @override
  String get cartTax => 'VAT';

  @override
  String get cartWarranty => 'Warranty';

  @override
  String get cartWalletCredit => 'Wallet credit';

  @override
  String get cartTotalLabel => 'Total';

  @override
  String get cartTaxIncluded => 'Inclusive of VAT';

  @override
  String get cartCouponTitle => 'Coupons & offers';

  @override
  String get cartCouponHint => 'Enter coupon code';

  @override
  String cartCouponApplied(String code) {
    return 'Coupon $code applied';
  }

  @override
  String get cartCouponRemoved => 'Coupon removed';

  @override
  String get cartCouponApply => 'Apply';

  @override
  String get cartCouponRemove => 'Remove';

  @override
  String get cartOffersAvailable => 'Offers for your cart';

  @override
  String cartOfferSave(String amount) {
    return 'Save $amount';
  }

  @override
  String get cartUseWallet => 'Use wallet credit';

  @override
  String cartWalletBalance(String amount) {
    return 'Balance $amount';
  }

  @override
  String get cartGiftCardHint => 'Have a gift card? Redeem it to your wallet';

  @override
  String cartExpires(String date) {
    return 'Items in your cart are reserved until $date';
  }

  @override
  String get cartLoginToCheckout => 'Log in to check out';

  @override
  String get cartLoginBody => 'Your cart will be saved to your account.';

  @override
  String get cartWarrantyAdd => 'Add protection';

  @override
  String get cartWarrantyNone => 'No protection';

  @override
  String get cartClear => 'Clear cart';

  @override
  String get cartClearConfirm => 'Remove all items from your cart?';

  @override
  String get cartInstallments => 'Pay in instalments';

  @override
  String get checkoutTitle => 'Checkout';

  @override
  String get checkoutStepAddress => 'Address';

  @override
  String get checkoutStepShipping => 'Shipping';

  @override
  String get checkoutStepPayment => 'Payment';

  @override
  String get checkoutStepReview => 'Review';

  @override
  String get checkoutDeliverTo => 'Deliver to';

  @override
  String get checkoutDefault => 'Default';

  @override
  String get checkoutAddAddress => '+ Add new address';

  @override
  String get checkoutNoAddress => 'Add a delivery address to continue';

  @override
  String get checkoutReceiverRow => 'Sending to someone else? Add receiver';

  @override
  String get checkoutReceiver => 'Receiver';

  @override
  String get checkoutReceiverMe => 'Me (address contact)';

  @override
  String get checkoutReceiverAdd => 'Add receiver';

  @override
  String get checkoutReceiverName => 'Receiver name';

  @override
  String get checkoutReceiverPhone => 'Receiver mobile';

  @override
  String get checkoutContinueShipping => 'Continue to shipping';

  @override
  String get checkoutContinuePayment => 'Continue to payment';

  @override
  String get checkoutReviewOrder => 'Review order';

  @override
  String get checkoutPlaceOrder => 'Place order';

  @override
  String checkoutShipmentOf(int index, int total) {
    return 'Shipment $index of $total';
  }

  @override
  String checkoutShipmentItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return '$_temp0';
  }

  @override
  String checkoutDeliveryDays(String min, String max) {
    return 'Delivery in $min–$max days';
  }

  @override
  String get checkoutDeliveryInstructions => 'Delivery instructions';

  @override
  String get checkoutNotes => 'Notes for the seller (optional)';

  @override
  String get checkoutPayWith => 'Pay with';

  @override
  String checkoutCodFee(String amount) {
    return '+ $amount COD fee';
  }

  @override
  String checkoutGatewayFee(String amount) {
    return '+ $amount fee';
  }

  @override
  String get checkoutCardHint => 'Visa, Mastercard · secure web checkout';

  @override
  String get checkoutBankHint => 'Upload proof after placing the order';

  @override
  String get checkoutWalletHint => 'Pay with your wallet balance';

  @override
  String get checkoutCodHint => 'Pay in cash when your order arrives';

  @override
  String get checkoutNoGateways =>
      'No payment methods are available for this order.';

  @override
  String get checkoutRedeemGiftCard => 'Redeem a gift card to your wallet';

  @override
  String get checkoutGiftCardCode => 'Gift card code';

  @override
  String get checkoutGiftCardRedeemed => 'Gift card redeemed to your wallet';

  @override
  String get checkoutChange => 'Change';

  @override
  String checkoutItemsShipments(int count, int shipments) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    String _temp1 = intl.Intl.pluralLogic(
      shipments,
      locale: localeName,
      other: '$shipments shipments',
      one: '1 shipment',
    );
    return '$_temp0 · $_temp1';
  }

  @override
  String get checkoutTotalToPay => 'Total to pay';

  @override
  String checkoutYouSave(String amount) {
    return 'You save $amount';
  }

  @override
  String get checkoutCodFeeRow => 'COD fee';

  @override
  String checkoutCouponRow(String code) {
    return 'Coupon $code';
  }

  @override
  String get checkoutLoyalty => 'Loyalty discount';

  @override
  String get checkoutGiftCard => 'Gift card';

  @override
  String get checkoutCustoms => 'Customs duty';

  @override
  String get checkoutGatewayFeeRow => 'Payment fee';

  @override
  String get checkoutSubsidy => 'Delivery subsidy';

  @override
  String get checkoutTerms =>
      'By placing your order you agree to Nawy\'s Terms of use and Privacy policy.';

  @override
  String get checkoutFailedTitle => 'We couldn\'t place your order';

  @override
  String get checkoutPaymentCancelled =>
      'Payment was cancelled. Your order is saved; you can try again.';

  @override
  String get checkoutPaymentTitle => 'Secure payment';

  @override
  String get checkoutPaymentWeb =>
      'Complete the payment in the new tab, then come back.';

  @override
  String get checkoutPaymentDone => 'I\'ve completed the payment';

  @override
  String get checkoutPaymentOpen => 'Open payment page';

  @override
  String get checkoutContractRequired =>
      'This order needs a signed contract. Please finish it on the website.';

  @override
  String get addressAddTitle => 'Add address';

  @override
  String get addressEditTitle => 'Edit address';

  @override
  String get addressRecipient => 'Recipient name';

  @override
  String get addressPhone => 'Mobile number';

  @override
  String get addressCity => 'City';

  @override
  String get addressCityPick => 'Select city';

  @override
  String get addressArea => 'Area';

  @override
  String get addressStreet => 'Street & building';

  @override
  String get addressStreetHint => 'Street name, building / villa no.';

  @override
  String get addressBuilding => 'Building';

  @override
  String get addressFloor => 'Floor';

  @override
  String get addressApartment => 'Apartment';

  @override
  String get addressLandmark => 'Landmark (optional)';

  @override
  String get addressTypeHome => 'Home';

  @override
  String get addressTypeWork => 'Work';

  @override
  String get addressTypeOther => 'Other';

  @override
  String get addressMakeDefault => 'Set as default address';

  @override
  String get addressSave => 'Save address';

  @override
  String get addressRequired => 'Required';

  @override
  String get addressCodUnavailable =>
      'Cash on delivery isn\'t available in this city';

  @override
  String get addressSaved => 'Address saved';

  @override
  String get orderSuccessTitle => 'Order placed!';

  @override
  String orderSuccessBody(String name) {
    return 'Thank you, $name. We\'ve sent the details to your email.';
  }

  @override
  String get orderNumber => 'Order number';

  @override
  String get orderExpected => 'Expected delivery';

  @override
  String get orderPayment => 'Payment';

  @override
  String get orderTotal => 'Total';

  @override
  String get orderTrack => 'Track order';

  @override
  String get ordersTitle => 'My orders';

  @override
  String get ordersAll => 'All';

  @override
  String get ordersInProgress => 'In progress';

  @override
  String get ordersDelivered => 'Delivered';

  @override
  String get ordersCancelled => 'Cancelled';

  @override
  String get ordersReturns => 'Returns';

  @override
  String get ordersEmptyTitle => 'No orders yet';

  @override
  String get ordersEmptyBody =>
      'When you place an order, it will show up here.';

  @override
  String ordersPlacedOn(String date) {
    return 'Placed $date';
  }

  @override
  String ordersArriving(String date) {
    return 'Arriving $date';
  }

  @override
  String ordersDeliveredOn(String date) {
    return 'Delivered on $date';
  }

  @override
  String get ordersCancelledByYou => 'Cancelled';

  @override
  String orderDetailTitle(String number) {
    return 'Order $number';
  }

  @override
  String orderShipment(int index, int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return 'Shipment $index · $_temp0';
  }

  @override
  String orderQtyPrice(int qty, String price) {
    return 'Qty $qty · $price';
  }

  @override
  String get orderTrackShipment => 'Track shipment';

  @override
  String get orderPaymentSummary => 'Payment summary';

  @override
  String get orderInvoice => 'Download invoice';

  @override
  String get orderRequestReturn => 'Request a return';

  @override
  String get orderReturnItem => 'Return item';

  @override
  String get orderWriteReview => 'Write a review';

  @override
  String get orderCancel => 'Cancel order';

  @override
  String get orderOpenDispute => 'Report a problem';

  @override
  String get orderDeliveryOtp => 'Delivery code';

  @override
  String get orderDeliveryOtpBody =>
      'Share the code we sent you by SMS with the courier at delivery.';

  @override
  String get orderDeliveryOtpVerified => 'Delivery code verified';

  @override
  String orderCourier(String name) {
    return 'Courier: $name';
  }

  @override
  String get orderBankTransfer => 'Bank transfer details';

  @override
  String get orderRefunds => 'Refunds';

  @override
  String get orderStatusHistory => 'Status history';

  @override
  String get trackingTitle => 'Track shipment';

  @override
  String trackingAwb(String carrier, String number) {
    return '$carrier · AWB $number';
  }

  @override
  String get trackingCopied => 'Tracking number copied';

  @override
  String get trackingNoEvents =>
      'Tracking updates will appear here once the seller ships your order.';

  @override
  String get trackingHelp => 'Need help with this order?';

  @override
  String trackingExpected(String date) {
    return 'Expected $date';
  }

  @override
  String get statusPlaced => 'Order placed';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusProcessing => 'Processing';

  @override
  String get statusPacked => 'Packed';

  @override
  String get statusShipped => 'Shipped';

  @override
  String get statusOutForDelivery => 'Out for delivery';

  @override
  String get statusDelivered => 'Delivered';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusRefunded => 'Refunded';

  @override
  String get statusDisputed => 'Disputed';

  @override
  String get statusPartiallyShipped => 'Partially shipped';

  @override
  String get statusPartiallyDelivered => 'Partially delivered';

  @override
  String get statusReturnRequested => 'Return requested';

  @override
  String get statusPending => 'Pending';

  @override
  String get paymentStatusPaid => 'Paid';

  @override
  String get paymentStatusPending => 'Payment pending';

  @override
  String get invoiceTitle => 'Invoice';

  @override
  String get invoiceShare => 'Share PDF';

  @override
  String get invoiceBillTo => 'Deliver to';

  @override
  String invoiceSeller(String name) {
    return 'Seller: $name';
  }

  @override
  String get invoiceItem => 'Item';

  @override
  String get invoiceQty => 'Qty';

  @override
  String get invoiceAmount => 'Amount';

  @override
  String get cancelTitle => 'Cancel order';

  @override
  String get cancelWhy => 'Why are you cancelling?';

  @override
  String get cancelReasonChangedMind => 'I changed my mind';

  @override
  String get cancelReasonBetterPrice => 'Found a better price';

  @override
  String get cancelReasonDelivery => 'Delivery takes too long';

  @override
  String get cancelReasonWrongItem => 'Ordered the wrong item';

  @override
  String get cancelReasonOther => 'Other';

  @override
  String get cancelDetails => 'Tell us more (optional)';

  @override
  String get cancelConfirm => 'Cancel order';

  @override
  String get cancelDone => 'Your order was cancelled';

  @override
  String get cancelSubOrderNote =>
      'The whole order is cancelled; single shipments can\'t be cancelled from the app.';

  @override
  String get returnTitle => 'Request a return';

  @override
  String get returnPickItems => 'Which items?';

  @override
  String get returnReason => 'Reason';

  @override
  String get returnType => 'What would you like?';

  @override
  String get returnTypeRefund => 'Refund';

  @override
  String get returnTypeExchange => 'Exchange';

  @override
  String get returnTypeCredit => 'Store credit';

  @override
  String get returnComments => 'Comments (optional)';

  @override
  String get returnPhotos => 'Photos (optional, up to 5)';

  @override
  String get returnSubmit => 'Submit request';

  @override
  String returnDone(String number) {
    return 'Return request $number submitted';
  }

  @override
  String get returnNoneEligible =>
      'No items in this order can be returned right now.';

  @override
  String get reasonChangedMind => 'Changed my mind';

  @override
  String get reasonWrongItem => 'Wrong item';

  @override
  String get reasonDefective => 'Defective';

  @override
  String get reasonDamaged => 'Damaged';

  @override
  String get reasonNotAsDescribed => 'Not as described';

  @override
  String get reasonSizeIssue => 'Size issue';

  @override
  String get reasonQualityIssue => 'Quality issue';

  @override
  String get reasonArrivedLate => 'Arrived late';

  @override
  String get reasonOther => 'Other';

  @override
  String get reasonItemNotReceived => 'Item not received';

  @override
  String get reasonCounterfeit => 'Counterfeit';

  @override
  String get reasonSellerUnresponsive => 'Seller not responding';

  @override
  String get reasonRefundNotReceived => 'Refund not received';

  @override
  String get reviewTitle => 'Write a review';

  @override
  String get reviewRate => 'How would you rate it?';

  @override
  String get reviewComment => 'Your review (optional)';

  @override
  String get reviewPhotos => 'Add photos (up to 5)';

  @override
  String get reviewSubmit => 'Submit review';

  @override
  String get reviewDone => 'Thanks for your review!';

  @override
  String get reviewNoneEligible => 'Items can be reviewed after delivery.';

  @override
  String get disputeTitle => 'Report a problem';

  @override
  String get disputeDescription => 'Describe the problem';

  @override
  String get disputeSubmit => 'Open dispute';

  @override
  String disputeDone(String number) {
    return 'Dispute $number opened';
  }

  @override
  String get disputeMessages => 'Messages';

  @override
  String get disputeMessageHint => 'Write a message';

  @override
  String get disputeSend => 'Send';

  @override
  String get disputesTitle => 'Disputes';

  @override
  String get disputesEmpty => 'No disputes';

  @override
  String get returnsTitle => 'Returns';

  @override
  String get returnsEmptyTitle => 'No returns';

  @override
  String get returnsEmptyBody => 'Return requests you make will show up here.';

  @override
  String returnRefundAmount(String amount) {
    return 'Refund: $amount';
  }

  @override
  String get photosAdd => 'Add photo';

  @override
  String get subtotal => 'Subtotal';

  @override
  String get deliveryTogether => 'Get items together';

  @override
  String get deliveryLeaveAtDoor => 'Leave at door';

  @override
  String checkoutDeliveredBy(String date) {
    return 'Get it $date';
  }

  @override
  String get checkoutOnlyOption => 'Standard delivery';

  @override
  String checkoutWalletApplied(String amount) {
    return '$amount paid with wallet credit';
  }

  @override
  String get payCod => 'Cash on delivery';

  @override
  String get payWallet => 'Wallet';

  @override
  String get payBank => 'Bank transfer';

  @override
  String get payCard => 'Card';

  @override
  String get invoiceDate => 'Date';

  @override
  String get statusOpen => 'Open';

  @override
  String get statusResolved => 'Resolved';

  @override
  String get statusApproved => 'Approved';

  @override
  String get statusRejected => 'Rejected';

  @override
  String acctHi(String name) {
    return 'Hi, $name';
  }

  @override
  String get acctMyAccount => 'My account';

  @override
  String get acctActivity => 'Activity';

  @override
  String get acctSettings => 'Settings';

  @override
  String get acctOrders => 'Orders';

  @override
  String get acctReturns => 'Returns';

  @override
  String get acctWishlist => 'Wishlist';

  @override
  String get acctCredits => 'Credits';

  @override
  String get acctProfile => 'Profile';

  @override
  String get acctAddresses => 'Addresses';

  @override
  String get acctPayments => 'Payments';

  @override
  String get acctWallet => 'Wallet & credits';

  @override
  String get acctGiftCards => 'Gift cards';

  @override
  String get acctWarranties => 'Warranties & claims';

  @override
  String get acctDisputes => 'Disputes';

  @override
  String get acctTickets => 'Support tickets';

  @override
  String get acctChats => 'Chats';

  @override
  String get acctContracts => 'Contracts';

  @override
  String get acctBookings => 'Bookings';

  @override
  String get acctMyAds => 'My classified ads';

  @override
  String get acctQr => 'My QR code';

  @override
  String get acctNotifications => 'Notifications';

  @override
  String get acctSecurity => 'Security';

  @override
  String get acctSignOut => 'Sign out';

  @override
  String acctLoyalty(String tier, String points) {
    return '$tier member · $points points';
  }

  @override
  String get acctTierStandard => 'Standard';

  @override
  String get acctTierSilver => 'Silver';

  @override
  String get acctTierGold => 'Gold';

  @override
  String get acctTierPlatinum => 'Platinum';

  @override
  String acctProfileCompletion(int pct) {
    return 'Your profile is $pct% complete';
  }

  @override
  String get acctComingSoonBody => 'This section is coming soon to the app.';

  @override
  String get save => 'Save';

  @override
  String get edit => 'Edit';

  @override
  String get delete => 'Delete';

  @override
  String get copied => 'Copied';

  @override
  String get send => 'Send';

  @override
  String get profilePhone => 'Mobile number';

  @override
  String get profileDob => 'Date of birth';

  @override
  String get profileGender => 'Gender';

  @override
  String get profileGenderNone => 'Prefer not to say';

  @override
  String get profileNationality => 'Nationality';

  @override
  String get profileTourist => 'I\'m visiting (tourist)';

  @override
  String get profileSave => 'Save changes';

  @override
  String get profileSaved => 'Profile updated';

  @override
  String get profileEmailLocked => 'To change your email, contact support.';

  @override
  String get profilePhoneChanged =>
      'Number saved. Verify it to secure your account.';

  @override
  String get profileAvatarUpdated => 'Profile photo updated';

  @override
  String get profileChangePhoto => 'Change profile photo';

  @override
  String profileMemberSince(String date) {
    return 'Member since $date';
  }

  @override
  String get profileNotVerified => 'Not verified';

  @override
  String get profileReferral => 'Referral code';

  @override
  String get addressesEmptyTitle => 'No saved addresses';

  @override
  String get addressesEmptyBody => 'Add an address for a faster checkout.';

  @override
  String get addressesAddNew => 'Add new address';

  @override
  String get addressSetDefault => 'Set as default';

  @override
  String get addressDefaultSet => 'Default address updated';

  @override
  String get addressDeleteTitle => 'Delete this address?';

  @override
  String get addressDeleteBody => 'This can\'t be undone.';

  @override
  String get addressDeleted => 'Address deleted';

  @override
  String get cartAddAddress => 'Add a delivery address';

  @override
  String get cartChooseAddress => 'Where should we deliver?';

  @override
  String get cartManageAddresses => 'Manage addresses';

  @override
  String get paymentsMethods => 'Payment methods';

  @override
  String get paymentsSavedCardsSoon =>
      'Saved cards are coming soon. You enter card details securely at checkout.';

  @override
  String get paymentsHistory => 'Payment history';

  @override
  String get paymentsEmpty => 'No payments yet';

  @override
  String get paymentTypeSale => 'Order payment';

  @override
  String get paymentTypeRefund => 'Refund';

  @override
  String get walletTitle => 'Wallet';

  @override
  String get walletAvailable => 'Available balance';

  @override
  String get walletHint => 'Use it at checkout. Credits never expire.';

  @override
  String walletPending(String amount) {
    return 'Pending: $amount';
  }

  @override
  String get walletWithdraw => 'Withdraw';

  @override
  String get walletWithdrawSoon =>
      'Bank withdrawals are coming soon to the app.';

  @override
  String get walletRedeemGiftCard => 'Redeem gift card';

  @override
  String get walletTransactions => 'Transactions';

  @override
  String get walletEmptyTx => 'No transactions yet';

  @override
  String get walletFrozen => 'Your wallet is on hold. Please contact support.';

  @override
  String get walletTxCredit => 'Credit';

  @override
  String get walletTxDebit => 'Debit';

  @override
  String get walletTxWarranty => 'Warranty purchase';

  @override
  String get walletTxCashback => 'Cashback';

  @override
  String get walletTxRefund => 'Refund';

  @override
  String get walletTxGiftCard => 'Gift card redeemed';

  @override
  String get walletTxOrder => 'Used at checkout';

  @override
  String get walletTxAdjustment => 'Balance adjustment';

  @override
  String get giftCardsBuy => 'Buy';

  @override
  String get giftCardsMine => 'My cards & redeem';

  @override
  String get giftHaveCard => 'Have a gift card?';

  @override
  String get giftCode => 'Gift card code';

  @override
  String get giftCodeHint => 'XXXX-XXXX-XXXX-XXXX';

  @override
  String get giftPin => 'PIN';

  @override
  String get giftPinHint => '4 digits';

  @override
  String get giftRedeem => 'Redeem';

  @override
  String get giftCheckBalance => 'Check balance';

  @override
  String giftRedeemed(String amount) {
    return '$amount added to your wallet';
  }

  @override
  String giftBalanceIs(String amount) {
    return 'Card balance: $amount';
  }

  @override
  String get giftNotFound => 'No active gift card found for this code';

  @override
  String get giftCodeInvalid => 'Enter the 16-character code';

  @override
  String get giftPinInvalid => 'Enter the 4-digit PIN';

  @override
  String get giftWalletBalance => 'Wallet balance';

  @override
  String get giftMyCards => 'Gift cards you bought';

  @override
  String get giftNoCards => 'No gift cards yet';

  @override
  String get giftHistory => 'Gift card history';

  @override
  String get giftBuyBody => 'Send a Nawy gift card to someone special.';

  @override
  String get giftBrowseStore => 'Browse gift cards';

  @override
  String giftExpires(String date) {
    return 'Expires $date';
  }

  @override
  String get warrantiesMine => 'My warranties';

  @override
  String get warrantiesClaims => 'Claims';

  @override
  String get warrantiesEmpty => 'No warranties yet';

  @override
  String get warrantiesEmptyBody =>
      'Add an extended warranty to eligible items in your cart.';

  @override
  String get claimsEmpty => 'No claims yet';

  @override
  String warrantyCoverage(String date) {
    return 'Covered until $date';
  }

  @override
  String warrantyStarted(String date) {
    return 'Started $date';
  }

  @override
  String get warrantyPlan => 'Plan';

  @override
  String get warrantyPaid => 'Price paid';

  @override
  String get warrantyFeatures => 'What\'s covered';

  @override
  String get warrantyFileClaim => 'File a claim';

  @override
  String get claimTitle => 'New warranty claim';

  @override
  String get claimIssueType => 'What\'s wrong?';

  @override
  String get claimIssueDefective => 'Defective';

  @override
  String get claimIssueNotWorking => 'Not working';

  @override
  String get claimIssuePhysical => 'Physical damage';

  @override
  String get claimIssueMissing => 'Missing parts';

  @override
  String get claimIssueSoftware => 'Software issue';

  @override
  String get claimIssueOther => 'Other';

  @override
  String get claimDescription => 'Describe the issue';

  @override
  String get claimDescriptionShort => 'Please write at least 10 characters';

  @override
  String get claimEvidence => 'Photos (optional)';

  @override
  String get claimSubmit => 'Submit claim';

  @override
  String get claimSubmitted => 'Claim submitted';

  @override
  String get claimCoveredPlatform => 'Covered by your Nawy warranty';

  @override
  String get claimCoveredBrand => 'Brand warranty';

  @override
  String get messageHint => 'Write a message';

  @override
  String get messageSent => 'Message sent';

  @override
  String get statusSubmitted => 'Submitted';

  @override
  String get statusActive => 'Active';

  @override
  String get statusExpired => 'Expired';

  @override
  String get statusPendingDocuments => 'Documents needed';

  @override
  String get ticketsEmpty => 'No support tickets';

  @override
  String get ticketsEmptyBody =>
      'Need help with an order or your account? Open a ticket.';

  @override
  String get ticketNew => 'New ticket';

  @override
  String get ticketCategory => 'Topic';

  @override
  String get ticketCatOrder => 'Order issue';

  @override
  String get ticketCatPayment => 'Payment issue';

  @override
  String get ticketCatAccount => 'Account';

  @override
  String get ticketCatTechnical => 'App problem';

  @override
  String get ticketCatProduct => 'Product question';

  @override
  String get ticketCatPolicy => 'Policies';

  @override
  String get ticketCatOther => 'Something else';

  @override
  String get ticketSubject => 'Subject';

  @override
  String get ticketMessage => 'How can we help?';

  @override
  String get ticketOrder => 'Order number (optional)';

  @override
  String get ticketCreated => 'Ticket created';

  @override
  String get ticketCreateFailed =>
      'We couldn\'t open your ticket right now. Please try again later.';

  @override
  String get ticketThreadUnavailable =>
      'We can\'t show this conversation right now. Our team will reply by email.';

  @override
  String get ticketSupport => 'Nawy support';

  @override
  String get ticketYou => 'You';

  @override
  String get chatsEmpty => 'No chats yet';

  @override
  String get chatsEmptyBody => 'Chat with marketers from their profile page.';

  @override
  String get contractsEmpty => 'No contracts yet';

  @override
  String get contractsEmptyBody =>
      'Contracts you sign for classified ads appear here.';

  @override
  String contractSignedOn(String date) {
    return 'Signed $date';
  }

  @override
  String get contractSigner => 'Signed by';

  @override
  String get contractListing => 'Listing';

  @override
  String get bookingsEmpty => 'No bookings yet';

  @override
  String get bookingsEmptyBody => 'Your travel bookings appear here.';

  @override
  String bookingTravelers(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count travelers',
      one: '1 traveler',
    );
    return '$_temp0';
  }

  @override
  String get bookingDates => 'Dates';

  @override
  String get bookingAgency => 'Agency';

  @override
  String get bookingPassport => 'Passport';

  @override
  String get bookingPassportUploaded => 'Uploaded';

  @override
  String get bookingPassportMissing => 'Not uploaded yet';

  @override
  String get bookingCancel => 'Cancel booking';

  @override
  String get bookingCancelReason => 'Why are you cancelling?';

  @override
  String get bookingCancelled => 'Booking cancelled';

  @override
  String get qrBody =>
      'Friends can scan this code to sign up with your referral.';

  @override
  String get qrRegenerate => 'Generate a new code';

  @override
  String get qrRegenerated => 'New QR code created';

  @override
  String get qrCopyLink => 'Copy link';

  @override
  String get qrUnavailable => 'Your QR code isn\'t available yet';

  @override
  String get notificationsEmpty => 'No notifications yet';

  @override
  String get notificationsEmptyBody =>
      'Order updates and offers will show up here.';

  @override
  String get notificationsMarkAll => 'Mark all as read';

  @override
  String get notificationsPrefs => 'Notification settings';

  @override
  String get prefsMarketing => 'Offers and news';

  @override
  String get prefsEmail => 'Email';

  @override
  String get prefsSms => 'SMS';

  @override
  String get prefsWhatsapp => 'WhatsApp';

  @override
  String get prefsSaved => 'Preferences saved';

  @override
  String get prefsPushTitle => 'Push notifications';

  @override
  String get prefsPush => 'Allow push notifications';

  @override
  String get prefsPushHint =>
      'Order updates and offers sent to your devices. Your in-app notification list is kept either way.';

  @override
  String get securityPassword => 'Change password';

  @override
  String get securityCurrentPassword => 'Current password';

  @override
  String get securityPasswordChanged =>
      'Password changed. Please log in again.';

  @override
  String get securityDevices => 'Signed-in devices';

  @override
  String get securityNoDevices => 'No signed-in devices';

  @override
  String securityLastUsed(String date) {
    return 'Last used $date';
  }

  @override
  String get securityRevoke => 'Remove';

  @override
  String get securityRevoked => 'Device removed';

  @override
  String get securityLogoutAll => 'Log out of all devices';

  @override
  String get securityLogoutAllBody =>
      'You\'ll be logged out on this device too.';

  @override
  String get securityDeleteAccount => 'Delete account';

  @override
  String get securityDeleteTitle => 'Delete your account?';

  @override
  String securityDeleteBody(String word) {
    return 'Your account will be closed and you\'ll be logged out. You can\'t sign in with it again. Type $word to confirm.';
  }

  @override
  String get securityDeleted => 'Your account has been deleted';

  @override
  String get platformWeb => 'Web browser';

  @override
  String get platformAndroid => 'Android';

  @override
  String get platformIos => 'iPhone';

  @override
  String get helpEmpty => 'Help articles are coming soon';

  @override
  String get helpStillNeed => 'Still need help?';

  @override
  String get helpContact => 'Contact support';

  @override
  String get clsSearchHint => 'Search cars, property, jobs…';

  @override
  String get clsBrowseSections => 'Browse by section';

  @override
  String clsAdsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count ads',
      one: '1 ad',
    );
    return '$_temp0';
  }

  @override
  String clsNewestIn(String name) {
    return 'Newest in $name';
  }

  @override
  String get clsLatestAds => 'Latest ads';

  @override
  String get clsPostAd => '+ Post a free ad';

  @override
  String get clsRent => 'Rent';

  @override
  String get clsSale => 'Sale';

  @override
  String get clsAllCities => 'All cities';

  @override
  String get clsCity => 'City';

  @override
  String get clsPrice => 'Price';

  @override
  String get clsMap => 'Map';

  @override
  String get clsMapSoonTitle => 'Map view is coming soon';

  @override
  String clsMapSoonBody(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count ads in this list have a location. They are listed below.',
      one: '1 ad in this list has a location. It is listed below.',
    );
    return '$_temp0';
  }

  @override
  String get clsForRent => 'For rent';

  @override
  String get clsForSale => 'For sale';

  @override
  String get clsNegotiable => 'Negotiable';

  @override
  String get clsExclusive => 'Exclusive';

  @override
  String clsPosted(String date) {
    return 'Posted $date';
  }

  @override
  String get clsDescription => 'Description';

  @override
  String get clsDetails => 'Details';

  @override
  String clsViews(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count views',
      one: '1 view',
    );
    return '$_temp0';
  }

  @override
  String get clsSellerAgency => 'Agency';

  @override
  String get clsSellerIndividual => 'Individual';

  @override
  String clsMemberSince(String year) {
    return 'Member since $year';
  }

  @override
  String clsActiveAds(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count active ads',
      one: '1 active ad',
    );
    return '$_temp0';
  }

  @override
  String clsPositive(int pct) {
    return '$pct% positive';
  }

  @override
  String get clsChat => 'Chat';

  @override
  String get clsChatSoon =>
      'Chatting with sellers is coming soon. Send an inquiry instead.';

  @override
  String get clsSendInquiry => 'Send inquiry';

  @override
  String get clsInquiryTitle => 'Send an inquiry';

  @override
  String get clsInquiryMessage => 'Your message';

  @override
  String get clsInquiryHint => 'Hi, is this still available?';

  @override
  String get clsInquiryPhone => 'Phone (optional)';

  @override
  String get clsInquirySent => 'Inquiry sent. The seller will contact you.';

  @override
  String get clsInquiryRequired => 'Please write a message';

  @override
  String get clsSimilar => 'Similar ads';

  @override
  String get clsNoAds => 'No ads here yet';

  @override
  String get clsNoAdsBody => 'Check back soon, or post your own ad.';

  @override
  String get clsClearFilters => 'Clear filters';

  @override
  String get clsPriceRange => 'Price range';

  @override
  String get clsMinPrice => 'Min';

  @override
  String get clsMaxPrice => 'Max';

  @override
  String get clsApply => 'Apply';

  @override
  String get ctrTitle => 'Purchase agreement';

  @override
  String get ctrIntro => 'Accept this agreement before you contact the seller.';

  @override
  String get ctrSignerName => 'Full name (your signature)';

  @override
  String get ctrAccept => 'I have read and accept the agreement';

  @override
  String get ctrSign => 'Sign and continue';

  @override
  String ctrSigned(String name, String date) {
    return 'Signed by $name on $date';
  }

  @override
  String get ctrSignedToast => 'Agreement signed';

  @override
  String get ctrNameRequired => 'Type your full name';

  @override
  String get ctrAcceptRequired => 'Please accept the agreement';

  @override
  String get ctrNotRequired => 'No agreement is needed for this ad.';

  @override
  String get myAdsTabAds => 'My ads';

  @override
  String get myAdsTabInquiries => 'Inquiries sent';

  @override
  String get myAdsEmpty => 'You haven\'t posted any ads';

  @override
  String get myAdsEmptyBody => 'Sell or rent out something in minutes.';

  @override
  String get myAdsInquiriesEmpty => 'No inquiries sent yet';

  @override
  String get adStatusDraft => 'Draft';

  @override
  String get adStatusPendingContract => 'Contract needed';

  @override
  String get adStatusPendingReview => 'In review';

  @override
  String get adStatusActive => 'Active';

  @override
  String get adStatusPaused => 'Paused';

  @override
  String get adStatusSold => 'Sold';

  @override
  String get adStatusExpired => 'Expired';

  @override
  String get adStatusRejected => 'Rejected';

  @override
  String get inqStatusNew => 'Sent';

  @override
  String get inqStatusReplied => 'Replied';

  @override
  String get inqStatusClosed => 'Closed';

  @override
  String get myAdDelete => 'Delete ad';

  @override
  String get myAdDeleteConfirm => 'Delete this ad?';

  @override
  String get myAdDeleted => 'Ad deleted';

  @override
  String myAdRejected(String reason) {
    return 'Rejected: $reason';
  }

  @override
  String get myAdEditLocked => 'Ads in review or live can\'t be edited.';

  @override
  String get myAdReceived => 'Inquiries received';

  @override
  String get myAdNoInquiries => 'No inquiries received yet';

  @override
  String get myAdViewLive => 'View ad';

  @override
  String get postAdTitle => 'Post an ad';

  @override
  String get editAdTitle => 'Edit ad';

  @override
  String get postSection => 'Section';

  @override
  String get postPurpose => 'Ad type';

  @override
  String get postTitleEn => 'Title (English)';

  @override
  String get postTitleAr => 'Title (Arabic)';

  @override
  String get postDescEn => 'Description (English)';

  @override
  String get postDescAr => 'Description (Arabic)';

  @override
  String get postPrice => 'Price';

  @override
  String get postNegotiable => 'Price is negotiable';

  @override
  String get postCity => 'City';

  @override
  String get postPhotos => 'Photos';

  @override
  String get postAddPhoto => 'Add photo';

  @override
  String get postPhotosRequired => 'Add at least one photo';

  @override
  String get postRequired => 'Required';

  @override
  String get postSubmit => 'Post ad';

  @override
  String get postSave => 'Save changes';

  @override
  String get postSubmitted => 'Ad submitted for review';

  @override
  String get postSaved => 'Ad updated';

  @override
  String get postChoose => 'Choose';

  @override
  String get postNewPhotosReplace => 'New photos replace the current ones.';

  @override
  String get trSearchHint => 'Where to?';

  @override
  String get trAll => 'All';

  @override
  String trNights(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count nights',
      one: '1 night',
    );
    return '$_temp0';
  }

  @override
  String get trFrom => 'from';

  @override
  String get trPerPerson => '/ person';

  @override
  String trSeatsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count seats left',
      one: '1 seat left',
    );
    return '$_temp0';
  }

  @override
  String get trSoldOut => 'Fully booked';

  @override
  String trBy(String name) {
    return 'By $name';
  }

  @override
  String get trIncluded => 'What\'s included';

  @override
  String get trChooseOption => 'Choose your option';

  @override
  String get trStandard => 'Standard package';

  @override
  String trCapacity(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Up to $count guests',
      one: 'Up to 1 guest',
    );
    return '$_temp0';
  }

  @override
  String get trTravellers => 'Travellers';

  @override
  String trTravellersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count travellers',
      one: '1 traveller',
    );
    return '$_temp0';
  }

  @override
  String get trBookNow => 'Book now';

  @override
  String get trInquire => 'Ask a question';

  @override
  String get trAbout => 'About this trip';

  @override
  String get trNoPackages => 'No trips available';

  @override
  String get trNoPackagesBody => 'New trips are added often. Check back soon.';

  @override
  String get trBookTitle => 'Book your trip';

  @override
  String get trTotal => 'Total';

  @override
  String get trBookConfirm => 'Confirm booking';

  @override
  String trBooked(String number) {
    return 'Booking $number received';
  }

  @override
  String get trBookedBody =>
      'The agency will review it. Upload your passport from My bookings to confirm.';

  @override
  String get trSignContract => 'Sign the travel contract';

  @override
  String get trSignatureHint => 'Type your full name as your signature';

  @override
  String get trSign => 'Sign';

  @override
  String get trContractSigned => 'Contract signed';

  @override
  String get trViewBookings => 'My bookings';

  @override
  String get trInquiryTitle => 'Ask the agency';

  @override
  String get trName => 'Full name';

  @override
  String get trEmail => 'Email';

  @override
  String get trPhone => 'Phone (optional)';

  @override
  String get trMessage => 'Message';

  @override
  String get trInquirySent => 'Thanks! The agency will reply by email.';

  @override
  String trLicense(String number) {
    return 'License $number';
  }

  @override
  String trDates(String from, String to) {
    return '$from – $to';
  }

  @override
  String get trLoginToBook => 'Log in to book this trip';

  @override
  String get mkSearchHint => 'Search creators & marketers';

  @override
  String get mkTypeInfluencer => 'Influencers';

  @override
  String get mkTypeAffiliate => 'Affiliates';

  @override
  String get mkTypeAgency => 'Agencies';

  @override
  String get mkTypeBroker => 'Brokers';

  @override
  String get mkTypeOther => 'Marketers';

  @override
  String mkCampaigns(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count campaigns',
      one: '1 campaign',
    );
    return '$_temp0';
  }

  @override
  String get mkAdsFrom => 'Ads from ';

  @override
  String get mkConversions => 'Conversions';

  @override
  String get mkCampaignsLabel => 'Campaigns';

  @override
  String get mkListings => 'Listings';

  @override
  String get mkFollowers => 'Followers';

  @override
  String get mkEngagement => 'Engagement';

  @override
  String get mkBookAd => 'Book an ad';

  @override
  String get mkBookAdSoon =>
      'Ad booking is coming soon. Chat with the marketer to arrange it.';

  @override
  String get mkChat => 'Chat';

  @override
  String mkPicks(String name) {
    return '$name\'s picks';
  }

  @override
  String get mkNoPicks => 'No deals from this marketer yet';

  @override
  String get mkAbout => 'About';

  @override
  String get mkEmpty => 'No marketers yet';

  @override
  String get lvLiveNow => 'Live now';

  @override
  String get lvUpcoming => 'Upcoming & replays';

  @override
  String get lvScheduled => 'Scheduled';

  @override
  String get lvReplay => 'Replay';

  @override
  String get lvEnded => 'Ended';

  @override
  String lvStarted(String time) {
    return 'Started $time';
  }

  @override
  String lvStartsAt(String time) {
    return 'Starts $time';
  }

  @override
  String lvLikes(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count likes',
      one: '1 like',
    );
    return '$_temp0';
  }

  @override
  String get lvEmpty => 'No live streams right now';

  @override
  String get lvEmptyBody => 'Watch here when sellers go live.';

  @override
  String get lvNotPlayable =>
      'This live stream can\'t be watched in the app yet.';

  @override
  String get lvEndedNoReplay => 'This stream has ended and has no replay.';

  @override
  String get lvNotStarted => 'This stream hasn\'t started yet.';

  @override
  String get lvPlaybackError => 'We couldn\'t play this stream.';

  @override
  String get lvAudio => 'Audio stream';

  @override
  String get lvComments => 'Comments';

  @override
  String get gsTitle => 'Gift card store';

  @override
  String get gsChooseAmount => 'Choose an amount';

  @override
  String get gsHaveCard => 'Have a gift card?';

  @override
  String get gsRedeemCta => 'Redeem a card';

  @override
  String get gsNawyCard => 'Nawy gift card';

  @override
  String get gsSoldOut => 'Sold out';

  @override
  String get gsQuantity => 'Quantity';

  @override
  String get gsForSomeone => 'Send as a gift';

  @override
  String get gsRecipientName => 'Recipient name';

  @override
  String get gsRecipientEmail => 'Recipient email';

  @override
  String get gsMessage => 'Message (optional)';

  @override
  String get gsPayWith => 'Pay with';

  @override
  String get gsTotal => 'Total';

  @override
  String get gsBuy => 'Buy';

  @override
  String gsBought(String number) {
    return 'Gift card bought ($number)';
  }

  @override
  String get gsMyPurchases => 'Cards you bought';

  @override
  String get gsNoPurchases => 'No gift cards bought yet';

  @override
  String get gsDeliveryPending => 'Being delivered';

  @override
  String get gsDeliverySent => 'Delivered';

  @override
  String get gsDeliveryFailed => 'Delivery failed';

  @override
  String get gsResend => 'Resend email';

  @override
  String get gsResent => 'Email sent again';

  @override
  String get gsCode => 'Card code';

  @override
  String get gsShowCode => 'Show code';

  @override
  String get gsCopy => 'Copy';

  @override
  String get gsCopied => 'Copied';

  @override
  String gsTo(String name) {
    return 'To $name';
  }

  @override
  String get gsEmpty => 'No gift cards available right now';

  @override
  String get gsPendingPayment => 'Waiting for payment confirmation';

  @override
  String gsPaid(String number) {
    return 'Payment received for $number. Your gift card is sent once the payment is confirmed.';
  }

  @override
  String get gsPaymentFailed =>
      'The gift card payment wasn\'t completed. You can try again from the gift card store.';

  @override
  String get gsEmailInvalid => 'Enter a valid email';

  @override
  String get gsCardTitle => 'Your gift card';

  @override
  String gsWalletBalance(String amount) {
    return 'Wallet balance: $amount';
  }

  @override
  String get gsLoginToBuy => 'Log in to buy a gift card';

  @override
  String get gsPin => 'PIN is sent by email with the card.';

  @override
  String get acctInquiries => 'My inquiries';

  @override
  String get categoriesServices => 'More from Nawy';

  @override
  String get trPhoneReq => 'Phone';

  @override
  String get lvSearchHint => 'Search streams';

  @override
  String agoMinutes(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count min ago',
      one: '1 min ago',
    );
    return '$_temp0';
  }

  @override
  String agoHours(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count h ago',
      one: '1 h ago',
    );
    return '$_temp0';
  }

  @override
  String agoDays(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days ago',
      one: '1 day ago',
    );
    return '$_temp0';
  }

  @override
  String get mkOneInfluencer => 'Influencer';

  @override
  String get mkOneAffiliate => 'Affiliate';

  @override
  String get mkOneAgency => 'Agency';

  @override
  String get mkOneBroker => 'Broker';

  @override
  String get mkOneOther => 'Marketer';

  @override
  String get lvPlay => 'Play';

  @override
  String get lvPause => 'Pause';

  @override
  String get bookingUploadPassport => 'Upload passport photo';

  @override
  String get bookingPassportSent =>
      'Passport uploaded. Your booking is confirmed.';

  @override
  String get ncTitle => 'Nawy card & points';

  @override
  String get ncSubtitle =>
      'Show your card at any Nawy store to earn and spend points. Online and in-store points share one balance.';

  @override
  String get ncBrand => 'Nawy';

  @override
  String get ncBalance => 'Points balance';

  @override
  String ncWorth(String value) {
    return 'Worth $value';
  }

  @override
  String ncPending(String points) {
    return '+$points pending (available after the return window)';
  }

  @override
  String get ncQrLabel => 'Nawy membership QR code';

  @override
  String get ncQrUnavailable => 'QR unavailable';

  @override
  String get ncRefresh => 'Refresh';

  @override
  String ncQrRefreshIn(int seconds) {
    return 'New code in ${seconds}s';
  }

  @override
  String get ncShowQr => 'Show member QR';

  @override
  String get ncMemberNumber => 'Member no.';

  @override
  String get ncMemberCopied => 'Member number copied';

  @override
  String ncMemberSince(String date) {
    return 'Member since $date';
  }

  @override
  String ncExpiring(String points, String date) {
    return '$points pts expire on $date';
  }

  @override
  String ncToNextTier(String points, String tier) {
    return '$points points to $tier';
  }

  @override
  String get ncTopTier => 'You are at the top tier';

  @override
  String get ncHowItWorks => 'How it works';

  @override
  String ncEarnRule(String rate, String currency) {
    return 'Earn $rate point for every 1 $currency you spend online or in our stores.';
  }

  @override
  String ncRedeemRule(String value, String min, String pct) {
    return '100 points = $value. Use from $min points, up to $pct% of a bill.';
  }

  @override
  String ncExpiryRule(String months) {
    return 'Points expire $months months after you earn them (oldest first).';
  }

  @override
  String get ncInStoreHint =>
      'In store: open this screen and let the cashier scan your QR. The code changes every minute, so a screenshot will not work.';

  @override
  String get ncDisabled =>
      'The Nawy card is not available in this country yet.';

  @override
  String get ncSummary => 'Summary';

  @override
  String get ncSummaryAvailable => 'Available';

  @override
  String get ncSummaryPending => 'Pending';

  @override
  String get ncSummaryValue => 'Value';

  @override
  String get ncSummaryTier => 'Tier';

  @override
  String get ncHistory => 'Points history';

  @override
  String get ncEmptyHistory => 'No points movements yet.';

  @override
  String get ncLoadMore => 'Load more';

  @override
  String ncExpiresOn(String date) {
    return 'Expires $date';
  }

  @override
  String get ncFilterAll => 'All';

  @override
  String get ncFilterInStore => 'In store';

  @override
  String get ncFilterOnline => 'Online';

  @override
  String get ncFilterRedeemed => 'Redeemed';

  @override
  String get ncFilterExpired => 'Expired';

  @override
  String get ncStorePurchases => 'In-store purchases';

  @override
  String get ncEmptyPurchases => 'No in-store purchases yet.';

  @override
  String ncItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return '$_temp0';
  }

  @override
  String ncPointsEarned(String points) {
    return '+$points pts';
  }

  @override
  String ncPointsRedeemed(String points) {
    return '−$points pts';
  }

  @override
  String ncPts(String points) {
    return '$points pts';
  }

  @override
  String get ncSaleCompleted => 'Completed';

  @override
  String get ncSaleVoided => 'Voided';

  @override
  String get ncSalePartiallyRefunded => 'Partly refunded';

  @override
  String get ncSaleRefunded => 'Refunded';

  @override
  String get ncTypeEarn => 'Points earned';

  @override
  String get ncTypeRedeem => 'Points spent';

  @override
  String get ncTypeExpire => 'Points expired';

  @override
  String get ncTypeReverseEarn => 'Points reversed (refund)';

  @override
  String get ncTypeReverseRedeem => 'Points returned';

  @override
  String get ncTypeAdjust => 'Adjustment';

  @override
  String get ncTypeSignupBonus => 'Welcome bonus';

  @override
  String get ncTypeReferralBonus => 'Referral bonus';

  @override
  String get ncTypeMigrationOpening => 'Opening balance';

  @override
  String get ncStatusPending => 'Pending';

  @override
  String get ncStatusAvailable => 'Available';

  @override
  String get ncStatusVoid => 'Void';

  @override
  String ncReceipt(String number) {
    return 'Receipt $number';
  }

  @override
  String get ncSubtotal => 'Subtotal';

  @override
  String get ncDiscount => 'Discount';

  @override
  String get ncTax => 'Tax';

  @override
  String get ncTotal => 'Total';

  @override
  String get ncPayments => 'Payments';

  @override
  String ncRefundedQty(String qty) {
    return '$qty refunded';
  }

  @override
  String get loadingLabel => 'Loading';

  @override
  String get notFoundTitle => 'Not found';

  @override
  String get notFoundBody =>
      'This page doesn\'t exist or is no longer available.';

  @override
  String get notFoundCta => 'Go to home';

  @override
  String get checkoutUsePoints => 'Use Nawy points';

  @override
  String checkoutPointsBalance(String points, String value) {
    return '$points points available (worth $value)';
  }

  @override
  String get checkoutPointsToUse => 'Points to use';

  @override
  String checkoutPointsSave(String amount) {
    return 'Points discount: $amount';
  }

  @override
  String get checkoutPointsChecking => 'Checking your points discount…';

  @override
  String checkoutPointsMin(String min) {
    return 'Use at least $min points.';
  }

  @override
  String get checkoutPointsMaxBalance => 'You don\'t have that many points.';

  @override
  String checkoutPointsMaxOrder(String max) {
    return 'You can use up to $max points on this order.';
  }

  @override
  String checkoutPointsNeedMin(String min) {
    return 'Collect at least $min points to start using them.';
  }

  @override
  String get checkoutPointsOrderTooSmall =>
      'Points can\'t be used on this order because its value is below the redemption minimum.';

  @override
  String checkoutPointsApplied(String points, String amount) {
    return '$points points · $amount off';
  }

  @override
  String get sellerTitle => 'Seller';

  @override
  String sellerSince(String date) {
    return 'Selling on Nawy since $date';
  }

  @override
  String sellerCustomers(String count) {
    return '$count customers in the last 90 days';
  }

  @override
  String sellerProducts(int count) {
    return 'Products from this seller ($count)';
  }

  @override
  String get sellerNoProducts =>
      'This seller has no products available in your country right now.';

  @override
  String get sellerRatingsTitle => 'Seller ratings';

  @override
  String get walletWithdrawTitle => 'Withdraw to bank';

  @override
  String walletWithdrawAvailable(String amount) {
    return 'Available to withdraw: $amount';
  }

  @override
  String get walletWithdrawAmount => 'Amount';

  @override
  String get walletWithdrawBank => 'Bank name';

  @override
  String get walletWithdrawIban => 'IBAN';

  @override
  String get walletWithdrawIbanHint => 'e.g. AE07 0331 2345 6789 0123 456';

  @override
  String get walletWithdrawNote =>
      'Our team reviews each request and transfers the money to your bank account. The amount is held until then.';

  @override
  String get walletWithdrawSubmit => 'Request withdrawal';

  @override
  String get walletWithdrawSent =>
      'Withdrawal request sent. We\'ll let you know when it\'s processed.';

  @override
  String get walletWithdrawAmountInvalid => 'Enter a valid amount.';

  @override
  String get walletWithdrawAboveBalance =>
      'The amount is more than your wallet balance.';

  @override
  String clsSearchIn(String section) {
    return 'Search in $section';
  }
}
