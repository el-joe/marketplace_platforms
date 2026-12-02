// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get acctSrTitle => 'الطلبات الخاصة';

  @override
  String get acctSrNew => 'طلب جديد';

  @override
  String get acctSrEmpty => 'لا توجد طلبات خاصة بعد';

  @override
  String get acctSrEmptyBody =>
      'لم تجد ما تبحث عنه؟ أرسل طلبًا وسيتواصل معك الوسطاء المناسبون.';

  @override
  String get acctSrIntro =>
      'أخبرنا بما تبحث عنه، وسنُبلغ الوسطاء المتخصصين في هذه الفئة.';

  @override
  String get acctSrStatusOpen => 'مفتوح';

  @override
  String get acctSrStatusInProgress => 'قيد التنفيذ';

  @override
  String get acctSrStatusClosed => 'مغلق';

  @override
  String get acctSrClose => 'إغلاق الطلب';

  @override
  String get acctSrCloseConfirm => 'هل تريد إغلاق هذا الطلب؟';

  @override
  String get acctSrClosed => 'تم إغلاق الطلب';

  @override
  String get acctSrAllCities => 'كل المدن';

  @override
  String get acctSrCategory => 'الفئة';

  @override
  String get acctSrSelectCategory => 'اختر فئة';

  @override
  String get acctSrCity => 'المدينة';

  @override
  String get acctSrFieldTitle => 'ما الذي تبحث عنه؟';

  @override
  String get acctSrDescription => 'الوصف';

  @override
  String get acctSrDescriptionHint => 'الطراز والحالة والكمية وأي تفاصيل مفيدة';

  @override
  String get acctSrBudget => 'الميزانية';

  @override
  String get acctSrOptional => 'اختياري';

  @override
  String get acctSrCurrency => 'العملة';

  @override
  String get acctSrSubmit => 'إرسال الطلب';

  @override
  String get acctSrPosted => 'تم إرسال طلبك';

  @override
  String acctSrBrokersNotified(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'تم إبلاغ $count وسيط.',
      many: 'تم إبلاغ $count وسيطًا.',
      few: 'تم إبلاغ $count وسطاء.',
      two: 'تم إبلاغ وسيطَين.',
      one: 'تم إبلاغ وسيط واحد.',
      zero: 'سنُبلغ الوسطاء المناسبين فور توفرهم.',
    );
    return '$_temp0';
  }

  @override
  String get acctSrViewMine => 'عرض طلباتي';

  @override
  String get acctSrBrokersLabel => 'الوسطاء المُبلَّغون';

  @override
  String get acctSrCategoryRequired => 'اختر الفئة';

  @override
  String get acctSrTitleRequired => 'أدخل 3 أحرف على الأقل';

  @override
  String get acctSrDescriptionShort => 'صِف طلبك في 10 أحرف على الأقل';

  @override
  String get acctSrBudgetInvalid => 'أدخل رقمًا صحيحًا';

  @override
  String get linkOpening => 'جارٍ فتح الرابط…';

  @override
  String get vertCalSelectDates => 'اختر التواريخ';

  @override
  String get vertCalPrevMonth => 'الشهر السابق';

  @override
  String get vertCalNextMonth => 'الشهر التالي';

  @override
  String get vertCalUnavailable => 'تعذّر تحميل التوفّر';

  @override
  String get vertCalNoDates => 'لا توجد تواريخ متاحة هذا الشهر';

  @override
  String get vertCalTimeSlot => 'الفترة الزمنية';

  @override
  String get vertCalFullDay => 'يوم كامل';

  @override
  String get vertCalSlotMorning => 'صباحية';

  @override
  String get vertCalSlotEvening => 'مسائية';

  @override
  String get vertCalSlotCustom => 'فترة';

  @override
  String get vertCalOvernight => 'يشمل المبيت';

  @override
  String get vertCalRangeUnavailable =>
      'بعض هذه التواريخ غير متاحة. اختر فترة أخرى.';

  @override
  String get vertCalSubtotal => 'المجموع الفرعي للوحدة';

  @override
  String get vertCalIncluded => 'يُضاف إلى إجمالي الرحلة';

  @override
  String get discCampaignNotAvailable => 'هذه الحملة غير متاحة.';

  @override
  String get discCampaignNoProducts => 'لا توجد منتجات في هذه الحملة بعد.';

  @override
  String get discStartsIn => 'تبدأ خلال';

  @override
  String get discEndsIn => 'تنتهي خلال';

  @override
  String discCountdown(int d, String h, String m, String s) {
    return '$dي $h:$m:$s';
  }

  @override
  String discOfferFree(int qty, int free) {
    return 'اشترِ $qty واحصل على $free مجانًا';
  }

  @override
  String discOfferAmount(int qty, String value, String currency) {
    return 'اشترِ $qty ووفّر $value $currency للقطعة';
  }

  @override
  String discOfferPercent(int qty, String value) {
    return 'اشترِ $qty ووفّر $value%';
  }

  @override
  String get discNawyOptions => 'ناوي أوبشن';

  @override
  String get discJustForYou => 'مختارة لك';

  @override
  String get discNawyTopPicks => 'أفضل اختيارات ناوي';

  @override
  String get discScopeTabsLabel => 'أقسام الفئات';

  @override
  String get discScopeAll => 'الكل';

  @override
  String get discScopeGeneral => 'عامة';

  @override
  String get discScopeGlobal => 'عالمي';

  @override
  String get discSortLabel => 'الترتيب';

  @override
  String get discSortDefault => 'المقترح';

  @override
  String get discSortName => 'أبجديًا';

  @override
  String get discSortNewest => 'الأحدث';

  @override
  String get discSortOldest => 'الأقدم';

  @override
  String get discCategoriesEmpty => 'لا توجد فئات في هذا القسم بعد.';

  @override
  String get discFeaturedMarketers => 'مسوقون مميزون';

  @override
  String get discViewProduct => 'عرض المنتج';

  @override
  String get discClose => 'إغلاق';

  @override
  String get aiErrorGeneric => 'حدث خطأ ما. حاول مرة أخرى.';

  @override
  String get aiTakePhoto => 'التقط صورة';

  @override
  String get aiChooseGallery => 'اختر من المعرض';

  @override
  String get aiImageSearchOpen => 'البحث بالصورة';

  @override
  String get aiImageSearchSubtitle =>
      'التقط أو ارفع صورة منتج وسنجد لك منتجات مشابهة.';

  @override
  String get aiImageSearchPrivacy =>
      'تُستخدم صورتك لهذا البحث فقط ولا يتم حفظها.';

  @override
  String get aiImageSearchSearching => 'نبحث عن منتجات مشابهة…';

  @override
  String get aiImageSearchResultsTitle => 'مشابه لصورتك';

  @override
  String aiImageSearchResultsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتج',
      few: '$count منتجات',
      two: 'منتجان',
      one: 'منتج واحد',
    );
    return '$_temp0';
  }

  @override
  String get aiImageSearchNoResults =>
      'لم نجد منتجات مشابهة. جرّب صورة أخرى أو ابحث بالكلمات.';

  @override
  String aiImageSearchRefine(String query) {
    return 'ابحث عن «$query»';
  }

  @override
  String get aiImageSearchTryAnother => 'جرّب صورة أخرى';

  @override
  String get aiAssistantEntry => 'ناوي AI';

  @override
  String get aiAssistantTitle => 'مساعد ناوي الذكي';

  @override
  String get aiAssistantSubtitle => 'أخبرني بما تحتاجه — وسأجده لك على ناوي.';

  @override
  String get aiAssistantWelcome => 'أهلًا! صف ما تبحث عنه، ولمن، وميزانيتك.';

  @override
  String get aiAssistantPlaceholder => 'مثال: هدية لأمي بميزانية 200';

  @override
  String get aiAssistantSend => 'إرسال';

  @override
  String get aiAssistantNewChat => 'محادثة جديدة';

  @override
  String get aiAssistantThinking => 'نبحث عن أفضل الاختيارات…';

  @override
  String get aiAssistantOverBudget =>
      'لا يوجد ما يناسب الميزانية تمامًا — هذه أقرب الخيارات.';

  @override
  String get aiAssistantDisclaimer =>
      'اقتراحات بالذكاء الاصطناعي. الأسعار والتوفر من المتجر.';

  @override
  String get aiAssistantStarter1 => 'هدية لأمي بميزانية 200';

  @override
  String get aiAssistantStarter2 => 'سماعات لاسلكية';

  @override
  String get aiAssistantStarter3 => 'أدوات مطبخ';

  @override
  String get aiTryOnButton => 'جرّبه عليك';

  @override
  String get aiTryOnBeta => 'تجريبي';

  @override
  String get aiTryOnTitle => 'التجربة الافتراضية';

  @override
  String get aiTryOnConsentTitle => 'قبل أن تبدأ';

  @override
  String aiTryOnConsentText(int hours) {
    return 'تتم معالجة صورتك بالذكاء الاصطناعي لإنشاء هذه المعاينة. تُحفظ لمدة أقصاها $hours ساعة، ولا تُستخدم أبدًا لتدريب نماذج الذكاء الاصطناعي، ويمكنك حذفها في أي وقت.';
  }

  @override
  String get aiTryOnConsentAgree => 'أوافق، متابعة';

  @override
  String get aiTryOnTipGlasses =>
      'استخدم صورة واضحة لوجهك من الأمام بإضاءة جيدة.';

  @override
  String get aiTryOnTipWatch =>
      'استخدم صورة لمعصمك بإضاءة جيدة مع ظهور المعصم بوضوح.';

  @override
  String get aiTryOnTipApparel =>
      'استخدم صورة لكامل الجسم واقفًا بشكل مستقيم وبخلفية سادة.';

  @override
  String get aiTryOnTipShoes => 'استخدم صورة لقدميك بإضاءة جيدة.';

  @override
  String aiTryOnRemaining(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'متبقٍ $count تجربة مجانية اليوم',
      few: 'متبقٍ $count تجارب مجانية اليوم',
      two: 'متبقٍ تجربتان مجانيتان اليوم',
      one: 'متبقٍ تجربة مجانية واحدة اليوم',
      zero: 'لا توجد تجارب مجانية متبقية اليوم',
    );
    return '$_temp0';
  }

  @override
  String get aiTryOnNoneLeft => 'استخدمت التجارب المجانية لليوم. عُد غدًا.';

  @override
  String get aiTryOnProcessing => 'نُنشئ المعاينة…';

  @override
  String get aiTryOnProcessingHint => 'قد يستغرق ذلك حتى دقيقة.';

  @override
  String get aiTryOnResultDisclaimer =>
      'معاينة بالذكاء الاصطناعي — قد يختلف المنتج الفعلي.';

  @override
  String get aiTryOnDeletePhoto => 'احذف صورتي';

  @override
  String get aiTryOnDeleted => 'تم حذف صورتك.';

  @override
  String get aiTryOnTryAgain => 'جرّب صورة أخرى';

  @override
  String get aiTryOnHelpful => 'مفيد';

  @override
  String get aiTryOnNotHelpful => 'غير مفيد';

  @override
  String get aiTryOnThanks => 'شكرًا لملاحظاتك!';

  @override
  String get aiTryOnLoginRequired => 'سجّل الدخول لتجربة هذا المنتج على صورتك.';

  @override
  String get aiTryOnLogin => 'تسجيل الدخول';

  @override
  String get appName => 'ناوي';

  @override
  String get tabHome => 'الرئيسية';

  @override
  String get tabCategories => 'الفئات';

  @override
  String get tabDeals => 'العروض';

  @override
  String get tabAccount => 'حسابي';

  @override
  String get tabCart => 'السلة';

  @override
  String get welcomeTitle => 'أهلاً بك في ناوي';

  @override
  String get welcomeBody =>
      'اختر بلد التسوق واللغة. يمكنك تغيير ذلك لاحقاً من حسابي.';

  @override
  String get language => 'اللغة';

  @override
  String get shipTo => 'الشحن إلى';

  @override
  String get country => 'الدولة';

  @override
  String get english => 'English';

  @override
  String get arabic => 'العربية';

  @override
  String get continueLabel => 'متابعة';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get close => 'إغلاق';

  @override
  String get back => 'رجوع';

  @override
  String get ok => 'حسناً';

  @override
  String get errorGenericTitle => 'حدث خطأ ما';

  @override
  String get errorGeneric => 'حدث خطأ ما. يرجى المحاولة مرة أخرى.';

  @override
  String get errorNetworkTitle => 'لا يوجد اتصال';

  @override
  String get errorNetwork => 'تحقق من اتصالك بالإنترنت وحاول مرة أخرى.';

  @override
  String get errorTimeout => 'انتهت مهلة الطلب. يرجى المحاولة مرة أخرى.';

  @override
  String get errorRateLimited =>
      'محاولات كثيرة. يرجى الانتظار دقيقة ثم المحاولة مجدداً.';

  @override
  String get errorNotFound => 'لم نعثر على ما تبحث عنه.';

  @override
  String get sessionExpired => 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.';

  @override
  String get loginTitle => 'مرحباً بعودتك';

  @override
  String get signupTitle => 'أنشئ حسابك في ناوي';

  @override
  String get logIn => 'تسجيل الدخول';

  @override
  String get signUp => 'إنشاء حساب';

  @override
  String get logInOrSignUp => 'تسجيل الدخول / إنشاء حساب';

  @override
  String get emailOrMobile => 'البريد الإلكتروني أو رقم الجوال';

  @override
  String get emailOrMobileHint => 'أدخل بريدك الإلكتروني أو رقم جوالك';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get emailHint => 'name@example.com';

  @override
  String get fullName => 'الاسم الكامل';

  @override
  String get fullNameHint => 'اسمك';

  @override
  String get mobileOptional => 'رقم الجوال (اختياري)';

  @override
  String get password => 'كلمة المرور';

  @override
  String get passwordHint => '8 أحرف على الأقل';

  @override
  String get confirmPassword => 'تأكيد كلمة المرور';

  @override
  String get forgotPassword => 'نسيت كلمة المرور؟';

  @override
  String get showPassword => 'إظهار كلمة المرور';

  @override
  String get hidePassword => 'إخفاء كلمة المرور';

  @override
  String get clearText => 'مسح';

  @override
  String get termsPrefix => 'بالمتابعة، أنت توافق على ';

  @override
  String get terms => 'الشروط';

  @override
  String get and => ' و';

  @override
  String get privacyPolicy => 'سياسة الخصوصية';

  @override
  String get male => 'ذكر';

  @override
  String get female => 'أنثى';

  @override
  String get haveReferralCode => 'لديك رمز إحالة؟';

  @override
  String get referralCode => 'رمز الإحالة';

  @override
  String get createAccount => 'إنشاء الحساب';

  @override
  String get verifyPhoneTitle => 'تحقق من رقم جوالك';

  @override
  String get verifyEmailTitle => 'تحقق من بريدك الإلكتروني';

  @override
  String otpSentTo(String destination) {
    return 'أدخل الرمز المكوّن من 6 أرقام الذي أرسلناه إلى $destination.';
  }

  @override
  String get didntGetCode => 'لم يصلك الرمز؟';

  @override
  String resendIn(String time) {
    return 'إعادة الإرسال خلال $time';
  }

  @override
  String get resend => 'إعادة إرسال الرمز';

  @override
  String get verify => 'تحقق';

  @override
  String otpDigit(int index, int count) {
    return 'الرقم $index من $count';
  }

  @override
  String get skipForNow => 'تخطي الآن';

  @override
  String get phoneVerified => 'تم التحقق من رقم جوالك.';

  @override
  String get emailVerified => 'تم التحقق من بريدك الإلكتروني.';

  @override
  String get forgotTitle => 'نسيت كلمة المرور؟';

  @override
  String get forgotBody =>
      'أدخل بريدك الإلكتروني أو رقم جوالك وسنرسل إليك رمزاً لإعادة تعيين كلمة المرور.';

  @override
  String get sendCode => 'إرسال الرمز';

  @override
  String get resetTitle => 'إعادة تعيين كلمة المرور';

  @override
  String resetBody(String destination) {
    return 'أدخل الرمز المرسل إلى $destination واختر كلمة مرور جديدة.';
  }

  @override
  String get newPassword => 'كلمة المرور الجديدة';

  @override
  String get confirmNewPassword => 'تأكيد كلمة المرور الجديدة';

  @override
  String get resetPassword => 'إعادة تعيين كلمة المرور';

  @override
  String get passwordResetDone =>
      'تمت إعادة تعيين كلمة المرور. سجّل الدخول بكلمة المرور الجديدة.';

  @override
  String get fieldRequired => 'هذا الحقل مطلوب';

  @override
  String get invalidEmail => 'أدخل بريداً إلكترونياً صحيحاً';

  @override
  String get passwordTooShort => 'استخدم 8 أحرف على الأقل';

  @override
  String get passwordsDontMatch => 'كلمتا المرور غير متطابقتين';

  @override
  String get otpIncomplete => 'أدخل الرمز المكوّن من 6 أرقام';

  @override
  String welcomeUser(String name) {
    return 'أهلاً، $name';
  }

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get logoutConfirmTitle => 'تسجيل الخروج؟';

  @override
  String get logoutConfirmBody => 'يمكنك تسجيل الدخول مجدداً في أي وقت.';

  @override
  String get loggedOut => 'تم تسجيل خروجك.';

  @override
  String get accountGuestTitle => 'تسوّق بذكاء مع ناوي';

  @override
  String get accountGuestBody =>
      'سجّل الدخول لتتبع طلباتك وحفظ المفضلة وإتمام الشراء أسرع.';

  @override
  String get helpCenter => 'مركز المساعدة';

  @override
  String get aboutNawy => 'عن ناوي';

  @override
  String get policies => 'السياسات';

  @override
  String versionLabel(String version, String build) {
    return 'الإصدار $version ($build) · © 2026 ناوي';
  }

  @override
  String get verifyPhone => 'التحقق من رقم الجوال';

  @override
  String get verifyEmail => 'التحقق من البريد الإلكتروني';

  @override
  String get verified => 'تم التحقق';

  @override
  String get comingSoonTitle => 'قريباً';

  @override
  String comingSoonBody(String phase) {
    return 'هذه الشاشة قيد الإنشاء ($phase).';
  }

  @override
  String get fastDelivery => 'توصيل سريع';

  @override
  String get tomorrow => 'غداً';

  @override
  String get bestSeller => 'الأكثر مبيعاً';

  @override
  String get ad => 'إعلان';

  @override
  String endsIn(String time) {
    return 'ينتهي خلال $time';
  }

  @override
  String get soldOut => 'نفدت الكمية';

  @override
  String lowStock(int count) {
    return 'متبقٍ $count فقط';
  }

  @override
  String get freeDelivery => 'توصيل مجاني';

  @override
  String get live => 'مباشر';

  @override
  String off(int pct) {
    return 'خصم $pct%';
  }

  @override
  String get viewAll => 'عرض الكل';

  @override
  String get searchHint => 'عمّ تبحث؟';

  @override
  String get addToWishlist => 'أضف إلى المفضلة';

  @override
  String get removeFromWishlist => 'إزالة من المفضلة';

  @override
  String get addToCart => 'أضف إلى السلة';

  @override
  String get quickAdd => 'إضافة سريعة';

  @override
  String get increase => 'زيادة الكمية';

  @override
  String get decrease => 'تقليل الكمية';

  @override
  String get remove => 'إزالة';

  @override
  String get quantity => 'الكمية';

  @override
  String ratingLabel(String value, int count) {
    return 'التقييم $value من 5، $count مراجعة';
  }

  @override
  String cartBadge(int count) {
    return '$count منتجات في السلة';
  }

  @override
  String get emptyStateTitle => 'لا يوجد شيء هنا بعد';

  @override
  String get exploreCategories => 'تصفح الفئات';

  @override
  String get widgetGallery => 'معرض المكونات';

  @override
  String get debugTools => 'أدوات المطور';

  @override
  String get changeCountryTitle => 'تغيير الدولة؟';

  @override
  String get changeCountryBody =>
      'سلتك محفوظة لكل دولة. عند التبديل ستظهر سلة الدولة الجديدة.';

  @override
  String get invalidCredentials =>
      'البريد الإلكتروني/رقم الجوال أو كلمة المرور غير صحيحة.';

  @override
  String get wishlistAdded => 'تمت الإضافة إلى قائمة الأمنيات';

  @override
  String get wishlistRemoved => 'تمت الإزالة من قائمة الأمنيات';

  @override
  String get view => 'عرض';

  @override
  String get addedToCart => 'تمت الإضافة إلى السلة';

  @override
  String get cartTotal => 'إجمالي السلة:';

  @override
  String get continueShopping => 'متابعة التسوق';

  @override
  String get viewCart => 'عرض السلة';

  @override
  String get shopDeals => 'تسوّق العروض';

  @override
  String get serviceShop => 'تسوّق';

  @override
  String get serviceClassifieds => 'الإعلانات المبوبة';

  @override
  String get serviceTravel => 'السفر';

  @override
  String get serviceMarketers => 'المسوّقون';

  @override
  String get serviceLive => 'مباشر';

  @override
  String deliverTo(String place) {
    return 'التوصيل إلى $place';
  }

  @override
  String get changeLocation => 'تغيير الدولة';

  @override
  String searchHintTerm(String term) {
    return 'ابحث عن \"$term\"';
  }

  @override
  String get homeEmptyTitle => 'صفحتك الرئيسية قيد التجهيز';

  @override
  String get homeEmptyBody => 'تصفّح الفئات والعروض بينما نجهّز هذا المتجر.';

  @override
  String get browseDeals => 'تصفّح العروض';

  @override
  String get backToTop => 'العودة للأعلى';

  @override
  String get noCategories => 'لا توجد فئات بعد';

  @override
  String viewAllIn(String name) {
    return 'عرض كل $name';
  }

  @override
  String get searchLooking => 'عمّ تبحث؟';

  @override
  String get recentSearches => 'عمليات البحث الأخيرة';

  @override
  String get trendingSearches => 'الأكثر بحثاً';

  @override
  String get clear => 'مسح';

  @override
  String inCategory(String name) {
    return 'في $name';
  }

  @override
  String get fillSearch => 'استخدم هذا البحث';

  @override
  String removeRecent(String term) {
    return 'إزالة $term';
  }

  @override
  String get noSuggestions => 'لا توجد اقتراحات. اضغط بحث لعرض كل النتائج.';

  @override
  String get sortRecommended => 'مقترح';

  @override
  String get sortPriceAsc => 'السعر: من الأقل للأعلى';

  @override
  String get sortPriceDesc => 'السعر: من الأعلى للأقل';

  @override
  String get sortTopRated => 'الأعلى تقييماً';

  @override
  String get sortNewest => 'الأحدث';

  @override
  String get sortBestSelling => 'الأكثر مبيعاً';

  @override
  String get sortBy => 'ترتيب حسب';

  @override
  String get sort => 'ترتيب';

  @override
  String get filters => 'الفلاتر';

  @override
  String get filter => 'فلتر';

  @override
  String filterCount(int count) {
    return 'فلتر · $count';
  }

  @override
  String get clearAll => 'مسح الكل';

  @override
  String get apply => 'تطبيق';

  @override
  String get delivery => 'التوصيل';

  @override
  String priceWithCurrency(String currency) {
    return 'السعر ($currency)';
  }

  @override
  String get price => 'السعر';

  @override
  String get rating => 'التقييم';

  @override
  String starsAndUp(int count) {
    return '$count★ فأكثر';
  }

  @override
  String resultsFor(int total, String q) {
    return '$total نتيجة لـ \"$q\"';
  }

  @override
  String resultsCount(int total) {
    return '$total نتيجة';
  }

  @override
  String get noResultsTitle => 'لا توجد نتائج';

  @override
  String get noResultsBody => 'جرّب كلمة أخرى أو أزل بعض الفلاتر.';

  @override
  String get noProductsTitle => 'لا توجد منتجات هنا بعد';

  @override
  String get noProductsBody => 'نضيف منتجات جديدة باستمرار. عد قريباً.';

  @override
  String get loadMoreFailed => 'تعذّر تحميل المزيد.';

  @override
  String get products => 'المنتجات';

  @override
  String offersForItem(int count) {
    return '$count عروض لهذا المنتج';
  }

  @override
  String soldBy(String name) {
    return 'يباع بواسطة $name';
  }

  @override
  String get sizeGuide => 'دليل المقاسات';

  @override
  String get size => 'المقاس';

  @override
  String get howToMeasure => 'طريقة القياس';

  @override
  String get share => 'مشاركة';

  @override
  String get linkCopied => 'تم نسخ الرابط';

  @override
  String ratingsCount(int count) {
    return '$count تقييم';
  }

  @override
  String soldRecently(int count) {
    return 'تم بيع $count مؤخراً';
  }

  @override
  String bestSellerRank(int rank, String category) {
    return 'رقم $rank في $category';
  }

  @override
  String percentOff(int pct) {
    return 'خصم $pct%';
  }

  @override
  String get pdpMeasureTitle => 'مقاساتك';

  @override
  String get pdpMeasureHint => 'أدخل مقاساتك ليُفصَّل المنتج على مقاسك.';

  @override
  String get pdpMeasureUseLast => 'استخدم مقاساتي السابقة';

  @override
  String get pdpMeasureNoneSaved => 'لا توجد مقاسات محفوظة بعد';

  @override
  String pdpMeasureRequired(String field) {
    return 'حقل $field مطلوب';
  }

  @override
  String pdpMeasureRange(String field, String min, String max, String unit) {
    return 'يجب أن يكون $field بين $min و$max $unit';
  }

  @override
  String get pdpMeasureSelect => 'اختر';

  @override
  String pdpCampaignLabel(String name) {
    return 'الحملة: $name';
  }

  @override
  String get pdpQtyOffersTitle => 'اشترِ أكثر ووفّر أكثر';

  @override
  String get pdpQtyOfferCampaignOnly => 'خلال الحملة';

  @override
  String get pdpPaymentOffers => 'عروض الدفع';

  @override
  String pdpWalletBalance(String amount) {
    return 'الرصيد $amount';
  }

  @override
  String get pdpBnplHint => 'قسّم دفعتك على أقساط';

  @override
  String get pdpLearnMore => 'اعرف المزيد';

  @override
  String get cartNawyOptionsLabel => 'خيارات ناوي';

  @override
  String get ckContractTitle => 'عقد البائع';

  @override
  String get ckContractNotice =>
      'يشترط هذا البائع قراءة عقده والموافقة عليه قبل إتمام الطلب.';

  @override
  String get ckContractLoadFailed => 'تعذّر تحميل العقد. حاول مرة أخرى.';

  @override
  String get ckContractDownload => 'تنزيل ملف PDF';

  @override
  String get ckContractReadConfirm => 'قرأت العقد';

  @override
  String get ckContractScrollHint =>
      'مرّر حتى نهاية العقد لتتمكن من الموافقة عليه.';

  @override
  String get ckContractAccept => 'الموافقة على العقد';

  @override
  String get ckContractReview => 'مراجعة';

  @override
  String get ckContractAccepted => 'تمت الموافقة على عقد البائع';

  @override
  String get ckBankTitle => 'الدفع بالتحويل البنكي';

  @override
  String get ckBankInstructions =>
      'حوّل إجمالي الطلب إلى الحساب أدناه، واستخدم رقم طلبك مرجعًا للتحويل.';

  @override
  String get ckBankName => 'البنك';

  @override
  String get ckBankAccountName => 'اسم الحساب';

  @override
  String get ckBankAccountNumber => 'رقم الحساب';

  @override
  String get ckBankIban => 'رقم الآيبان';

  @override
  String get ckBankSwift => 'رمز السويفت';

  @override
  String get ckBankReference => 'المرجع';

  @override
  String get ckCopied => 'تم النسخ';

  @override
  String get ckProofTitle => 'ارفع إيصال التحويل';

  @override
  String get ckProofDesc =>
      'صورة أو لقطة شاشة للإيصال (JPG أو PNG، حتى 10 ميغابايت).';

  @override
  String get ckProofNote => 'ملاحظة (اختياري)';

  @override
  String get ckProofChoose => 'اختر صورة';

  @override
  String get ckProofSubmit => 'رفع';

  @override
  String get ckProofUploaded => 'تم رفع الإيصال. سنؤكد دفعتك قريبًا.';

  @override
  String get ckProofTooLarge => 'حجم الملف أكبر من 10 ميغابايت.';

  @override
  String flashSaleEnds(String time) {
    return 'ينتهي العرض السريع خلال $time';
  }

  @override
  String get installmentsTitle => 'ادفع على أقساط';

  @override
  String couponCopied(String code) {
    return 'تم نسخ الرمز $code';
  }

  @override
  String getItBy(String date) {
    return 'احصل عليه $date';
  }

  @override
  String orderWithin(String time) {
    return 'اطلب خلال $time';
  }

  @override
  String get free => 'مجاني';

  @override
  String get today => 'اليوم';

  @override
  String get moreDeliveryOptions => 'خيارات توصيل أخرى';

  @override
  String onlyLeft(int count) {
    return 'متبقي $count فقط — اطلب الآن';
  }

  @override
  String get outOfStock => 'غير متوفر';

  @override
  String selectedValue(String name, String value) {
    return '$name: $value';
  }

  @override
  String get unavailable => 'غير متاح';

  @override
  String get hassleFree => 'تسوّق بلا متاعب';

  @override
  String get easyReturns => 'إرجاع سهل';

  @override
  String warrantyMonths(int months) {
    return 'ضمان $months شهر';
  }

  @override
  String get codAvailable => 'الدفع عند الاستلام متاح';

  @override
  String get securePayments => 'مدفوعات آمنة';

  @override
  String positiveRatings(int pct) {
    return '$pct% تقييمات إيجابية';
  }

  @override
  String itemAsShown(int pct) {
    return 'المنتج كما في الوصف $pct%';
  }

  @override
  String partnerSince(int years) {
    return 'شريك منذ أكثر من $years سنوات';
  }

  @override
  String moreOffersFrom(int count) {
    return '$count عروض أخرى تبدأ من';
  }

  @override
  String get protectPurchase => 'احمِ مشترياتك';

  @override
  String get noWarranty => 'بدون ضمان إضافي';

  @override
  String get productOverview => 'نظرة عامة على المنتج';

  @override
  String get highlights => 'أبرز المزايا';

  @override
  String get specifications => 'المواصفات';

  @override
  String get description => 'الوصف';

  @override
  String get boughtTogether => 'يُشترى معاً غالباً';

  @override
  String totalForItems(int count) {
    return 'الإجمالي لـ $count منتجات';
  }

  @override
  String addNToCart(int count) {
    return 'أضف $count إلى السلة';
  }

  @override
  String get ratingsReviews => 'التقييمات والمراجعات';

  @override
  String seeAllReviews(int count) {
    return 'عرض كل المراجعات ($count)';
  }

  @override
  String get verifiedPurchase => 'شراء موثّق';

  @override
  String get noReviewsYet => 'لا توجد مراجعات بعد';

  @override
  String get noReviewsBody =>
      'ستظهر هنا مراجعات العملاء الذين اشتروا هذا المنتج.';

  @override
  String get youMayAlsoLike => 'قد يعجبك أيضاً';

  @override
  String moreFrom(String brand) {
    return 'المزيد من $brand';
  }

  @override
  String get topPicks => 'اختيارات مميزة لك';

  @override
  String get recentlyViewed => 'شوهدت مؤخراً';

  @override
  String get qty => 'الكمية';

  @override
  String get sellerReply => 'رد البائع';

  @override
  String helpfulCount(int count) {
    return '$count وجدوا هذا مفيداً';
  }

  @override
  String get searchDeals => 'ابحث في العروض';

  @override
  String get allDeals => 'كل العروض';

  @override
  String get biggestDiscounts => 'أكبر الخصومات';

  @override
  String get popularNow => 'الأكثر رواجاً الآن';

  @override
  String get noDealsTitle => 'لا توجد عروض حالياً';

  @override
  String get noDealsBody => 'نضيف عروضاً جديدة باستمرار. عد قريباً.';

  @override
  String get wishlistTitle => 'قائمة الأمنيات';

  @override
  String allItems(int count) {
    return 'كل المنتجات ($count)';
  }

  @override
  String get newList => 'قائمة جديدة';

  @override
  String get listName => 'اسم القائمة';

  @override
  String get create => 'إنشاء';

  @override
  String get wishlistEmptyTitle => 'قائمة أمنياتك فارغة';

  @override
  String get wishlistEmptyBody => 'اضغط على القلب في أي منتج لحفظه هنا.';

  @override
  String get startShopping => 'ابدأ التسوق';

  @override
  String get movedToCart => 'تم النقل إلى السلة';

  @override
  String get moveToCart => 'نقل إلى السلة';

  @override
  String get moreFromThisBrand => 'المزيد من هذه العلامة';

  @override
  String get cartTitle => 'السلة';

  @override
  String cartItemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتجات',
      one: 'منتج واحد',
    );
    return '$_temp0';
  }

  @override
  String get cartEmptyTitle => 'سلتك فارغة';

  @override
  String get cartEmptyBody => 'ماذا تنتظر؟';

  @override
  String get cartBestsellers => 'الأكثر مبيعاً لك';

  @override
  String get cartYouMightLike => 'قد يعجبك أيضاً';

  @override
  String get cartCheckout => 'إتمام الشراء';

  @override
  String cartSaved(String amount) {
    return 'وفّرت $amount!';
  }

  @override
  String get cartRemoved => 'تمت إزالة المنتج من السلة';

  @override
  String get cartUndo => 'تراجع';

  @override
  String get cartOutOfStock => 'غير متوفر — أزله لإتمام الشراء';

  @override
  String get cartPriceChanged => 'تغيّر السعر منذ إضافته';

  @override
  String cartOnlyLeft(int count) {
    return 'تبقّى $count فقط';
  }

  @override
  String cartSoldBy(String name) {
    return 'يبيعه $name';
  }

  @override
  String cartGetIt(String date) {
    return 'احصل عليه $date';
  }

  @override
  String get cartShipmentStandard => 'توصيل عادي';

  @override
  String get cartGroupFreeDelivery => 'توصيل مجاني لهذه الشحنة';

  @override
  String get cartOrderSummary => 'ملخص الطلب';

  @override
  String cartSubtotalItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتجات',
      one: 'منتج واحد',
    );
    return 'المجموع الفرعي ($_temp0)';
  }

  @override
  String get cartShippingFee => 'الشحن';

  @override
  String get cartDiscount => 'الخصم';

  @override
  String get cartTax => 'ضريبة القيمة المضافة';

  @override
  String get cartWarranty => 'الضمان';

  @override
  String get cartWalletCredit => 'رصيد المحفظة';

  @override
  String get cartTotalLabel => 'الإجمالي';

  @override
  String get cartTaxIncluded => 'شامل ضريبة القيمة المضافة';

  @override
  String get cartCouponTitle => 'القسائم والعروض';

  @override
  String get cartCouponHint => 'أدخل رمز القسيمة';

  @override
  String cartCouponApplied(String code) {
    return 'تم تطبيق القسيمة $code';
  }

  @override
  String get cartCouponRemoved => 'تمت إزالة القسيمة';

  @override
  String get cartCouponApply => 'تطبيق';

  @override
  String get cartCouponRemove => 'إزالة';

  @override
  String get cartOffersAvailable => 'عروض لسلتك';

  @override
  String cartOfferSave(String amount) {
    return 'وفّر $amount';
  }

  @override
  String get cartUseWallet => 'استخدم رصيد المحفظة';

  @override
  String cartWalletBalance(String amount) {
    return 'الرصيد $amount';
  }

  @override
  String get cartGiftCardHint => 'لديك بطاقة هدية؟ استبدلها في محفظتك';

  @override
  String cartExpires(String date) {
    return 'المنتجات في سلتك محجوزة حتى $date';
  }

  @override
  String get cartLoginToCheckout => 'سجّل الدخول لإتمام الشراء';

  @override
  String get cartLoginBody => 'سيتم حفظ سلتك في حسابك.';

  @override
  String get cartWarrantyAdd => 'أضف حماية';

  @override
  String get cartWarrantyNone => 'بدون حماية';

  @override
  String get cartClear => 'إفراغ السلة';

  @override
  String get cartClearConfirm => 'إزالة جميع المنتجات من سلتك؟';

  @override
  String get cartInstallments => 'ادفع بالتقسيط';

  @override
  String get checkoutTitle => 'إتمام الشراء';

  @override
  String get checkoutStepAddress => 'العنوان';

  @override
  String get checkoutStepShipping => 'الشحن';

  @override
  String get checkoutStepPayment => 'الدفع';

  @override
  String get checkoutStepReview => 'المراجعة';

  @override
  String get checkoutDeliverTo => 'التوصيل إلى';

  @override
  String get checkoutDefault => 'افتراضي';

  @override
  String get checkoutAddAddress => '+ إضافة عنوان جديد';

  @override
  String get checkoutNoAddress => 'أضف عنوان توصيل للمتابعة';

  @override
  String get checkoutReceiverRow => 'ترسل لشخص آخر؟ أضف مستلماً';

  @override
  String get checkoutReceiver => 'المستلم';

  @override
  String get checkoutReceiverMe => 'أنا (جهة اتصال العنوان)';

  @override
  String get checkoutReceiverAdd => 'إضافة مستلم';

  @override
  String get checkoutReceiverName => 'اسم المستلم';

  @override
  String get checkoutReceiverPhone => 'جوال المستلم';

  @override
  String get checkoutContinueShipping => 'المتابعة إلى الشحن';

  @override
  String get checkoutContinuePayment => 'المتابعة إلى الدفع';

  @override
  String get checkoutReviewOrder => 'مراجعة الطلب';

  @override
  String get checkoutPlaceOrder => 'تأكيد الطلب';

  @override
  String checkoutShipmentOf(int index, int total) {
    return 'الشحنة $index من $total';
  }

  @override
  String checkoutShipmentItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتجات',
      one: 'منتج واحد',
    );
    return '$_temp0';
  }

  @override
  String checkoutDeliveryDays(String min, String max) {
    return 'التوصيل خلال $min–$max أيام';
  }

  @override
  String get checkoutDeliveryInstructions => 'تعليمات التوصيل';

  @override
  String get checkoutNotes => 'ملاحظات للبائع (اختياري)';

  @override
  String get checkoutPayWith => 'الدفع بواسطة';

  @override
  String checkoutCodFee(String amount) {
    return '+ $amount رسوم الدفع عند الاستلام';
  }

  @override
  String checkoutGatewayFee(String amount) {
    return '+ $amount رسوم';
  }

  @override
  String get checkoutCardHint => 'فيزا، ماستركارد · دفع آمن عبر الويب';

  @override
  String get checkoutBankHint => 'ارفع إثبات التحويل بعد تأكيد الطلب';

  @override
  String get checkoutWalletHint => 'ادفع من رصيد محفظتك';

  @override
  String get checkoutCodHint => 'ادفع نقداً عند وصول طلبك';

  @override
  String get checkoutNoGateways => 'لا توجد طرق دفع متاحة لهذا الطلب.';

  @override
  String get checkoutRedeemGiftCard => 'استبدل بطاقة هدية في محفظتك';

  @override
  String get checkoutGiftCardCode => 'رمز بطاقة الهدية';

  @override
  String get checkoutGiftCardRedeemed => 'تم استبدال بطاقة الهدية في محفظتك';

  @override
  String get checkoutChange => 'تغيير';

  @override
  String checkoutItemsShipments(int count, int shipments) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتجات',
      one: 'منتج واحد',
    );
    String _temp1 = intl.Intl.pluralLogic(
      shipments,
      locale: localeName,
      other: '$shipments شحنات',
      one: 'شحنة واحدة',
    );
    return '$_temp0 · $_temp1';
  }

  @override
  String get checkoutTotalToPay => 'المبلغ المستحق';

  @override
  String checkoutYouSave(String amount) {
    return 'وفّرت $amount';
  }

  @override
  String get checkoutCodFeeRow => 'رسوم الدفع عند الاستلام';

  @override
  String checkoutCouponRow(String code) {
    return 'القسيمة $code';
  }

  @override
  String get checkoutLoyalty => 'خصم نقاط الولاء';

  @override
  String get checkoutGiftCard => 'بطاقة هدية';

  @override
  String get checkoutCustoms => 'الرسوم الجمركية';

  @override
  String get checkoutGatewayFeeRow => 'رسوم الدفع';

  @override
  String get checkoutSubsidy => 'دعم التوصيل';

  @override
  String get checkoutTerms =>
      'بتأكيد طلبك فإنك توافق على شروط الاستخدام وسياسة الخصوصية لدى ناوي.';

  @override
  String get checkoutFailedTitle => 'تعذّر تأكيد طلبك';

  @override
  String get checkoutPaymentCancelled =>
      'تم إلغاء الدفع. طلبك محفوظ ويمكنك المحاولة مجدداً.';

  @override
  String get checkoutPaymentTitle => 'دفع آمن';

  @override
  String get checkoutPaymentWeb =>
      'أكمل الدفع في التبويب الجديد ثم عد إلى هنا.';

  @override
  String get checkoutPaymentDone => 'أكملت الدفع';

  @override
  String get checkoutPaymentOpen => 'فتح صفحة الدفع';

  @override
  String get checkoutContractRequired =>
      'يتطلب هذا الطلب توقيع عقد. يرجى إكماله عبر الموقع.';

  @override
  String get addressAddTitle => 'إضافة عنوان';

  @override
  String get addressEditTitle => 'تعديل العنوان';

  @override
  String get addressRecipient => 'اسم المستلم';

  @override
  String get addressPhone => 'رقم الجوال';

  @override
  String get addressCity => 'المدينة';

  @override
  String get addressCityPick => 'اختر المدينة';

  @override
  String get addressArea => 'المنطقة';

  @override
  String get addressStreet => 'الشارع والمبنى';

  @override
  String get addressStreetHint => 'اسم الشارع، رقم المبنى / الفيلا';

  @override
  String get addressBuilding => 'المبنى';

  @override
  String get addressFloor => 'الطابق';

  @override
  String get addressApartment => 'الشقة';

  @override
  String get addressLandmark => 'معلم قريب (اختياري)';

  @override
  String get addressTypeHome => 'المنزل';

  @override
  String get addressTypeWork => 'العمل';

  @override
  String get addressTypeOther => 'أخرى';

  @override
  String get addressMakeDefault => 'تعيين كعنوان افتراضي';

  @override
  String get addressSave => 'حفظ العنوان';

  @override
  String get addressRequired => 'مطلوب';

  @override
  String get addressCodUnavailable =>
      'الدفع عند الاستلام غير متاح في هذه المدينة';

  @override
  String get addressSaved => 'تم حفظ العنوان';

  @override
  String get orderSuccessTitle => 'تم تأكيد الطلب!';

  @override
  String orderSuccessBody(String name) {
    return 'شكراً $name. أرسلنا التفاصيل إلى بريدك الإلكتروني.';
  }

  @override
  String get orderNumber => 'رقم الطلب';

  @override
  String get orderExpected => 'التوصيل المتوقع';

  @override
  String get orderPayment => 'الدفع';

  @override
  String get orderTotal => 'الإجمالي';

  @override
  String get orderTrack => 'تتبع الطلب';

  @override
  String get ordersTitle => 'طلباتي';

  @override
  String get ordersAll => 'الكل';

  @override
  String get ordersInProgress => 'قيد التنفيذ';

  @override
  String get ordersDelivered => 'تم التوصيل';

  @override
  String get ordersCancelled => 'ملغي';

  @override
  String get ordersReturns => 'المرتجعات';

  @override
  String get ordersEmptyTitle => 'لا توجد طلبات بعد';

  @override
  String get ordersEmptyBody => 'ستظهر طلباتك هنا عند تقديمها.';

  @override
  String ordersPlacedOn(String date) {
    return 'تم الطلب $date';
  }

  @override
  String ordersArriving(String date) {
    return 'يصل $date';
  }

  @override
  String ordersDeliveredOn(String date) {
    return 'تم التوصيل في $date';
  }

  @override
  String get ordersCancelledByYou => 'تم الإلغاء';

  @override
  String orderDetailTitle(String number) {
    return 'الطلب $number';
  }

  @override
  String orderShipment(int index, int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتجات',
      one: 'منتج واحد',
    );
    return 'الشحنة $index · $_temp0';
  }

  @override
  String orderQtyPrice(int qty, String price) {
    return 'الكمية $qty · $price';
  }

  @override
  String get orderTrackShipment => 'تتبع الشحنة';

  @override
  String get orderPaymentSummary => 'ملخص الدفع';

  @override
  String get orderInvoice => 'تحميل الفاتورة';

  @override
  String get orderRequestReturn => 'طلب إرجاع';

  @override
  String get orderReturnItem => 'إرجاع المنتج';

  @override
  String get orderWriteReview => 'اكتب تقييماً';

  @override
  String get orderCancel => 'إلغاء الطلب';

  @override
  String get orderOpenDispute => 'الإبلاغ عن مشكلة';

  @override
  String get orderDeliveryOtp => 'رمز التوصيل';

  @override
  String get orderDeliveryOtpBody =>
      'شارك الرمز المرسل إليك برسالة نصية مع المندوب عند التسليم.';

  @override
  String get orderDeliveryOtpVerified => 'تم التحقق من رمز التوصيل';

  @override
  String orderCourier(String name) {
    return 'المندوب: $name';
  }

  @override
  String get orderBankTransfer => 'بيانات التحويل البنكي';

  @override
  String get orderRefunds => 'المبالغ المستردة';

  @override
  String get orderStatusHistory => 'سجل الحالة';

  @override
  String get trackingTitle => 'تتبع الشحنة';

  @override
  String trackingAwb(String carrier, String number) {
    return '$carrier · رقم الشحنة $number';
  }

  @override
  String get trackingCopied => 'تم نسخ رقم التتبع';

  @override
  String get trackingNoEvents =>
      'ستظهر تحديثات التتبع هنا عندما يشحن البائع طلبك.';

  @override
  String get trackingHelp => 'تحتاج مساعدة بخصوص هذا الطلب؟';

  @override
  String trackingExpected(String date) {
    return 'متوقع $date';
  }

  @override
  String get statusPlaced => 'تم الطلب';

  @override
  String get statusConfirmed => 'تم التأكيد';

  @override
  String get statusProcessing => 'قيد التجهيز';

  @override
  String get statusPacked => 'تم التغليف';

  @override
  String get statusShipped => 'تم الشحن';

  @override
  String get statusOutForDelivery => 'خرج للتوصيل';

  @override
  String get statusDelivered => 'تم التوصيل';

  @override
  String get statusCompleted => 'مكتمل';

  @override
  String get statusCancelled => 'ملغي';

  @override
  String get statusRefunded => 'مسترد';

  @override
  String get statusDisputed => 'قيد النزاع';

  @override
  String get statusPartiallyShipped => 'شُحن جزئياً';

  @override
  String get statusPartiallyDelivered => 'سُلّم جزئياً';

  @override
  String get statusReturnRequested => 'طُلب الإرجاع';

  @override
  String get statusPending => 'قيد الانتظار';

  @override
  String get paymentStatusPaid => 'مدفوع';

  @override
  String get paymentStatusPending => 'الدفع معلّق';

  @override
  String get invoiceTitle => 'الفاتورة';

  @override
  String get invoiceShare => 'مشاركة PDF';

  @override
  String get invoiceBillTo => 'التوصيل إلى';

  @override
  String invoiceSeller(String name) {
    return 'البائع: $name';
  }

  @override
  String get invoiceItem => 'المنتج';

  @override
  String get invoiceQty => 'الكمية';

  @override
  String get invoiceAmount => 'المبلغ';

  @override
  String get cancelTitle => 'إلغاء الطلب';

  @override
  String get cancelWhy => 'لماذا تريد الإلغاء؟';

  @override
  String get cancelReasonChangedMind => 'غيّرت رأيي';

  @override
  String get cancelReasonBetterPrice => 'وجدت سعراً أفضل';

  @override
  String get cancelReasonDelivery => 'التوصيل يستغرق وقتاً طويلاً';

  @override
  String get cancelReasonWrongItem => 'طلبت منتجاً خاطئاً';

  @override
  String get cancelReasonOther => 'سبب آخر';

  @override
  String get cancelDetails => 'أخبرنا المزيد (اختياري)';

  @override
  String get cancelConfirm => 'إلغاء الطلب';

  @override
  String get cancelDone => 'تم إلغاء طلبك';

  @override
  String get cancelSubOrderNote =>
      'يُلغى الطلب كاملاً؛ لا يمكن إلغاء شحنة واحدة من التطبيق.';

  @override
  String get returnTitle => 'طلب إرجاع';

  @override
  String get returnPickItems => 'أي المنتجات؟';

  @override
  String get returnReason => 'السبب';

  @override
  String get returnType => 'ماذا تفضّل؟';

  @override
  String get returnTypeRefund => 'استرداد المبلغ';

  @override
  String get returnTypeExchange => 'استبدال';

  @override
  String get returnTypeCredit => 'رصيد في المتجر';

  @override
  String get returnComments => 'ملاحظات (اختياري)';

  @override
  String get returnPhotos => 'صور (اختياري، حتى 5)';

  @override
  String get returnSubmit => 'إرسال الطلب';

  @override
  String returnDone(String number) {
    return 'تم إرسال طلب الإرجاع $number';
  }

  @override
  String get returnNoneEligible => 'لا يمكن إرجاع أي منتج من هذا الطلب حالياً.';

  @override
  String get reasonChangedMind => 'غيّرت رأيي';

  @override
  String get reasonWrongItem => 'منتج خاطئ';

  @override
  String get reasonDefective => 'معيب';

  @override
  String get reasonDamaged => 'تالف';

  @override
  String get reasonNotAsDescribed => 'غير مطابق للوصف';

  @override
  String get reasonSizeIssue => 'مشكلة في المقاس';

  @override
  String get reasonQualityIssue => 'مشكلة في الجودة';

  @override
  String get reasonArrivedLate => 'وصل متأخراً';

  @override
  String get reasonOther => 'أخرى';

  @override
  String get reasonItemNotReceived => 'لم أستلم المنتج';

  @override
  String get reasonCounterfeit => 'منتج مقلّد';

  @override
  String get reasonSellerUnresponsive => 'البائع لا يرد';

  @override
  String get reasonRefundNotReceived => 'لم أستلم المبلغ المسترد';

  @override
  String get reviewTitle => 'اكتب تقييماً';

  @override
  String get reviewRate => 'كيف تقيّم المنتج؟';

  @override
  String get reviewComment => 'تقييمك (اختياري)';

  @override
  String get reviewPhotos => 'أضف صوراً (حتى 5)';

  @override
  String get reviewSubmit => 'إرسال التقييم';

  @override
  String get reviewDone => 'شكراً على تقييمك!';

  @override
  String get reviewNoneEligible => 'يمكن تقييم المنتجات بعد التوصيل.';

  @override
  String get disputeTitle => 'الإبلاغ عن مشكلة';

  @override
  String get disputeDescription => 'صف المشكلة';

  @override
  String get disputeSubmit => 'فتح نزاع';

  @override
  String disputeDone(String number) {
    return 'تم فتح النزاع $number';
  }

  @override
  String get disputeMessages => 'الرسائل';

  @override
  String get disputeMessageHint => 'اكتب رسالة';

  @override
  String get disputeSend => 'إرسال';

  @override
  String get disputesTitle => 'النزاعات';

  @override
  String get disputesEmpty => 'لا توجد نزاعات';

  @override
  String get returnsTitle => 'المرتجعات';

  @override
  String get returnsEmptyTitle => 'لا توجد مرتجعات';

  @override
  String get returnsEmptyBody => 'ستظهر طلبات الإرجاع هنا.';

  @override
  String returnRefundAmount(String amount) {
    return 'المبلغ المسترد: $amount';
  }

  @override
  String get photosAdd => 'إضافة صورة';

  @override
  String get subtotal => 'المجموع الفرعي';

  @override
  String get deliveryTogether => 'جمع الطلبات معاً';

  @override
  String get deliveryLeaveAtDoor => 'اتركه عند الباب';

  @override
  String checkoutDeliveredBy(String date) {
    return 'احصل عليه $date';
  }

  @override
  String get checkoutOnlyOption => 'توصيل عادي';

  @override
  String checkoutWalletApplied(String amount) {
    return '$amount مدفوعة من رصيد المحفظة';
  }

  @override
  String get payCod => 'الدفع عند الاستلام';

  @override
  String get payWallet => 'المحفظة';

  @override
  String get payBank => 'تحويل بنكي';

  @override
  String get payCard => 'بطاقة';

  @override
  String get invoiceDate => 'التاريخ';

  @override
  String get statusOpen => 'مفتوح';

  @override
  String get statusResolved => 'تم الحل';

  @override
  String get statusApproved => 'تمت الموافقة';

  @override
  String get statusRejected => 'مرفوض';

  @override
  String acctHi(String name) {
    return 'مرحباً، $name';
  }

  @override
  String get acctMyAccount => 'حسابي';

  @override
  String get acctActivity => 'النشاط';

  @override
  String get acctSettings => 'الإعدادات';

  @override
  String get acctOrders => 'الطلبات';

  @override
  String get acctReturns => 'المرتجعات';

  @override
  String get acctWishlist => 'المفضلة';

  @override
  String get acctCredits => 'الرصيد';

  @override
  String get acctProfile => 'الملف الشخصي';

  @override
  String get acctAddresses => 'العناوين';

  @override
  String get acctPayments => 'المدفوعات';

  @override
  String get acctWallet => 'المحفظة والرصيد';

  @override
  String get acctGiftCards => 'بطاقات الهدايا';

  @override
  String get acctWarranties => 'الضمانات والمطالبات';

  @override
  String get acctDisputes => 'النزاعات';

  @override
  String get acctTickets => 'تذاكر الدعم';

  @override
  String get acctChats => 'المحادثات';

  @override
  String get acctContracts => 'العقود';

  @override
  String get acctBookings => 'الحجوزات';

  @override
  String get acctMyAds => 'إعلاناتي المبوبة';

  @override
  String get acctQr => 'رمز QR الخاص بي';

  @override
  String get acctNotifications => 'الإشعارات';

  @override
  String get acctSecurity => 'الأمان';

  @override
  String get acctSignOut => 'تسجيل الخروج';

  @override
  String acctLoyalty(String tier, String points) {
    return 'عضو $tier · $points نقطة';
  }

  @override
  String get acctTierStandard => 'عادي';

  @override
  String get acctTierSilver => 'فضي';

  @override
  String get acctTierGold => 'ذهبي';

  @override
  String get acctTierPlatinum => 'بلاتيني';

  @override
  String acctProfileCompletion(int pct) {
    return 'اكتمل ملفك الشخصي بنسبة $pct%';
  }

  @override
  String get acctComingSoonBody => 'هذا القسم قادم قريباً إلى التطبيق.';

  @override
  String get save => 'حفظ';

  @override
  String get edit => 'تعديل';

  @override
  String get delete => 'حذف';

  @override
  String get copied => 'تم النسخ';

  @override
  String get send => 'إرسال';

  @override
  String get profilePhone => 'رقم الجوال';

  @override
  String get profileDob => 'تاريخ الميلاد';

  @override
  String get profileGender => 'الجنس';

  @override
  String get profileGenderNone => 'أفضّل عدم الذكر';

  @override
  String get profileNationality => 'الجنسية';

  @override
  String get profileTourist => 'أنا زائر (سائح)';

  @override
  String get profileSave => 'حفظ التغييرات';

  @override
  String get profileSaved => 'تم تحديث الملف الشخصي';

  @override
  String get profileEmailLocked => 'لتغيير بريدك الإلكتروني، تواصل مع الدعم.';

  @override
  String get profilePhoneChanged => 'تم حفظ الرقم. تحقق منه لتأمين حسابك.';

  @override
  String get profileAvatarUpdated => 'تم تحديث صورة الملف الشخصي';

  @override
  String get profileChangePhoto => 'تغيير صورة الملف الشخصي';

  @override
  String profileMemberSince(String date) {
    return 'عضو منذ $date';
  }

  @override
  String get profileNotVerified => 'غير موثّق';

  @override
  String get profileReferral => 'رمز الإحالة';

  @override
  String get addressesEmptyTitle => 'لا توجد عناوين محفوظة';

  @override
  String get addressesEmptyBody => 'أضف عنواناً لإتمام الطلب بشكل أسرع.';

  @override
  String get addressesAddNew => 'إضافة عنوان جديد';

  @override
  String get addressSetDefault => 'تعيين كافتراضي';

  @override
  String get addressDefaultSet => 'تم تحديث العنوان الافتراضي';

  @override
  String get addressDeleteTitle => 'حذف هذا العنوان؟';

  @override
  String get addressDeleteBody => 'لا يمكن التراجع عن ذلك.';

  @override
  String get addressDeleted => 'تم حذف العنوان';

  @override
  String get cartAddAddress => 'أضف عنوان التوصيل';

  @override
  String get cartChooseAddress => 'إلى أين نوصل طلبك؟';

  @override
  String get cartManageAddresses => 'إدارة العناوين';

  @override
  String get paymentsMethods => 'طرق الدفع';

  @override
  String get paymentsSavedCardsSoon =>
      'البطاقات المحفوظة قريباً. تُدخل بيانات البطاقة بأمان عند الدفع.';

  @override
  String get paymentsHistory => 'سجل المدفوعات';

  @override
  String get paymentsEmpty => 'لا توجد مدفوعات بعد';

  @override
  String get paymentTypeSale => 'دفع طلب';

  @override
  String get paymentTypeRefund => 'استرداد';

  @override
  String get walletTitle => 'المحفظة';

  @override
  String get walletAvailable => 'الرصيد المتاح';

  @override
  String get walletHint => 'استخدمه عند الدفع. الرصيد لا تنتهي صلاحيته.';

  @override
  String walletPending(String amount) {
    return 'قيد الانتظار: $amount';
  }

  @override
  String get walletWithdraw => 'سحب';

  @override
  String get walletWithdrawSoon =>
      'السحب إلى حسابك البنكي قادم قريباً إلى التطبيق.';

  @override
  String get walletRedeemGiftCard => 'استبدال بطاقة هدية';

  @override
  String get walletTransactions => 'المعاملات';

  @override
  String get walletEmptyTx => 'لا توجد معاملات بعد';

  @override
  String get walletFrozen => 'محفظتك معلّقة. يرجى التواصل مع الدعم.';

  @override
  String get walletTxCredit => 'إضافة رصيد';

  @override
  String get walletTxDebit => 'خصم';

  @override
  String get walletTxWarranty => 'شراء ضمان';

  @override
  String get walletTxCashback => 'استرداد نقدي';

  @override
  String get walletTxRefund => 'استرداد';

  @override
  String get walletTxGiftCard => 'استبدال بطاقة هدية';

  @override
  String get walletTxOrder => 'استُخدم عند الدفع';

  @override
  String get walletTxAdjustment => 'تعديل الرصيد';

  @override
  String get giftCardsBuy => 'شراء';

  @override
  String get giftCardsMine => 'بطاقاتي والاستبدال';

  @override
  String get giftHaveCard => 'لديك بطاقة هدية؟';

  @override
  String get giftCode => 'رمز بطاقة الهدية';

  @override
  String get giftCodeHint => 'XXXX-XXXX-XXXX-XXXX';

  @override
  String get giftPin => 'الرمز السري';

  @override
  String get giftPinHint => '4 أرقام';

  @override
  String get giftRedeem => 'استبدال';

  @override
  String get giftCheckBalance => 'تحقق من الرصيد';

  @override
  String giftRedeemed(String amount) {
    return 'تمت إضافة $amount إلى محفظتك';
  }

  @override
  String giftBalanceIs(String amount) {
    return 'رصيد البطاقة: $amount';
  }

  @override
  String get giftNotFound => 'لا توجد بطاقة هدية فعّالة بهذا الرمز';

  @override
  String get giftCodeInvalid => 'أدخل الرمز المكوّن من 16 خانة';

  @override
  String get giftPinInvalid => 'أدخل الرمز السري المكوّن من 4 أرقام';

  @override
  String get giftWalletBalance => 'رصيد المحفظة';

  @override
  String get giftMyCards => 'بطاقات الهدايا التي اشتريتها';

  @override
  String get giftNoCards => 'لا توجد بطاقات هدايا بعد';

  @override
  String get giftHistory => 'سجل بطاقات الهدايا';

  @override
  String get giftBuyBody => 'أرسل بطاقة هدية من ناوي لشخص مميز.';

  @override
  String get giftBrowseStore => 'تصفح بطاقات الهدايا';

  @override
  String giftExpires(String date) {
    return 'تنتهي في $date';
  }

  @override
  String get warrantiesMine => 'ضماناتي';

  @override
  String get warrantiesClaims => 'المطالبات';

  @override
  String get warrantiesEmpty => 'لا توجد ضمانات بعد';

  @override
  String get warrantiesEmptyBody =>
      'أضف ضماناً ممتداً للمنتجات المؤهلة في سلتك.';

  @override
  String get claimsEmpty => 'لا توجد مطالبات بعد';

  @override
  String warrantyCoverage(String date) {
    return 'مشمول حتى $date';
  }

  @override
  String warrantyStarted(String date) {
    return 'بدأ في $date';
  }

  @override
  String get warrantyPlan => 'الخطة';

  @override
  String get warrantyPaid => 'المبلغ المدفوع';

  @override
  String get warrantyFeatures => 'ما يشمله الضمان';

  @override
  String get warrantyFileClaim => 'تقديم مطالبة';

  @override
  String get claimTitle => 'مطالبة ضمان جديدة';

  @override
  String get claimIssueType => 'ما المشكلة؟';

  @override
  String get claimIssueDefective => 'معيب';

  @override
  String get claimIssueNotWorking => 'لا يعمل';

  @override
  String get claimIssuePhysical => 'تلف مادي';

  @override
  String get claimIssueMissing => 'أجزاء ناقصة';

  @override
  String get claimIssueSoftware => 'مشكلة برمجية';

  @override
  String get claimIssueOther => 'أخرى';

  @override
  String get claimDescription => 'صف المشكلة';

  @override
  String get claimDescriptionShort => 'يرجى كتابة 10 أحرف على الأقل';

  @override
  String get claimEvidence => 'صور (اختياري)';

  @override
  String get claimSubmit => 'إرسال المطالبة';

  @override
  String get claimSubmitted => 'تم إرسال المطالبة';

  @override
  String get claimCoveredPlatform => 'مشمولة بضمان ناوي';

  @override
  String get claimCoveredBrand => 'ضمان العلامة التجارية';

  @override
  String get messageHint => 'اكتب رسالة';

  @override
  String get messageSent => 'تم إرسال الرسالة';

  @override
  String get statusSubmitted => 'تم الإرسال';

  @override
  String get statusActive => 'فعّال';

  @override
  String get statusExpired => 'منتهي';

  @override
  String get statusPendingDocuments => 'بانتظار المستندات';

  @override
  String get ticketsEmpty => 'لا توجد تذاكر دعم';

  @override
  String get ticketsEmptyBody => 'تحتاج مساعدة في طلب أو في حسابك؟ افتح تذكرة.';

  @override
  String get ticketNew => 'تذكرة جديدة';

  @override
  String get ticketCategory => 'الموضوع';

  @override
  String get ticketCatOrder => 'مشكلة في الطلب';

  @override
  String get ticketCatPayment => 'مشكلة في الدفع';

  @override
  String get ticketCatAccount => 'الحساب';

  @override
  String get ticketCatTechnical => 'مشكلة في التطبيق';

  @override
  String get ticketCatProduct => 'استفسار عن منتج';

  @override
  String get ticketCatPolicy => 'السياسات';

  @override
  String get ticketCatOther => 'أمر آخر';

  @override
  String get ticketSubject => 'العنوان';

  @override
  String get ticketMessage => 'كيف يمكننا مساعدتك؟';

  @override
  String get ticketOrder => 'رقم الطلب (اختياري)';

  @override
  String get ticketCreated => 'تم إنشاء التذكرة';

  @override
  String get ticketCreateFailed =>
      'تعذّر فتح التذكرة الآن. يرجى المحاولة لاحقاً.';

  @override
  String get ticketThreadUnavailable =>
      'لا يمكننا عرض هذه المحادثة الآن. سيرد فريقنا عبر البريد الإلكتروني.';

  @override
  String get ticketSupport => 'دعم ناوي';

  @override
  String get ticketYou => 'أنت';

  @override
  String get chatsEmpty => 'لا توجد محادثات بعد';

  @override
  String get chatsEmptyBody => 'تحدث مع المسوّقين من صفحتهم الشخصية.';

  @override
  String get contractsEmpty => 'لا توجد عقود بعد';

  @override
  String get contractsEmptyBody =>
      'تظهر هنا العقود التي توقّعها للإعلانات المبوبة.';

  @override
  String contractSignedOn(String date) {
    return 'تم التوقيع في $date';
  }

  @override
  String get contractSigner => 'وقّعه';

  @override
  String get contractListing => 'الإعلان';

  @override
  String get bookingsEmpty => 'لا توجد حجوزات بعد';

  @override
  String get bookingsEmptyBody => 'تظهر حجوزات السفر هنا.';

  @override
  String bookingTravelers(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مسافر',
      many: '$count مسافراً',
      few: '$count مسافرين',
      two: 'مسافران',
      one: 'مسافر واحد',
    );
    return '$_temp0';
  }

  @override
  String get bookingDates => 'التواريخ';

  @override
  String get bookingAgency => 'الوكالة';

  @override
  String get bookingPassport => 'جواز السفر';

  @override
  String get bookingPassportUploaded => 'تم الرفع';

  @override
  String get bookingPassportMissing => 'لم يُرفع بعد';

  @override
  String get bookingCancel => 'إلغاء الحجز';

  @override
  String get bookingCancelReason => 'لماذا تلغي الحجز؟';

  @override
  String get bookingCancelled => 'تم إلغاء الحجز';

  @override
  String get qrBody => 'يمكن لأصدقائك مسح هذا الرمز للتسجيل عبر إحالتك.';

  @override
  String get qrRegenerate => 'إنشاء رمز جديد';

  @override
  String get qrRegenerated => 'تم إنشاء رمز جديد';

  @override
  String get qrCopyLink => 'نسخ الرابط';

  @override
  String get qrUnavailable => 'رمز QR الخاص بك غير متاح بعد';

  @override
  String get notificationsEmpty => 'لا توجد إشعارات بعد';

  @override
  String get notificationsEmptyBody => 'ستظهر هنا تحديثات الطلبات والعروض.';

  @override
  String get notificationsMarkAll => 'تحديد الكل كمقروء';

  @override
  String get notificationsPrefs => 'إعدادات الإشعارات';

  @override
  String get prefsMarketing => 'العروض والأخبار';

  @override
  String get prefsEmail => 'البريد الإلكتروني';

  @override
  String get prefsSms => 'رسائل نصية';

  @override
  String get prefsWhatsapp => 'واتساب';

  @override
  String get prefsSaved => 'تم حفظ التفضيلات';

  @override
  String get prefsPushTitle => 'الإشعارات الفورية';

  @override
  String get prefsPush => 'السماح بالإشعارات الفورية';

  @override
  String get prefsPushHint =>
      'تحديثات الطلبات والعروض التي تصل إلى أجهزتك. تبقى قائمة الإشعارات داخل التطبيق متاحة في كل الأحوال.';

  @override
  String get securityPassword => 'تغيير كلمة المرور';

  @override
  String get securityCurrentPassword => 'كلمة المرور الحالية';

  @override
  String get securityPasswordChanged =>
      'تم تغيير كلمة المرور. يرجى تسجيل الدخول مجدداً.';

  @override
  String get securityDevices => 'الأجهزة المسجّل دخولها';

  @override
  String get securityNoDevices => 'لا توجد أجهزة مسجّل دخولها';

  @override
  String securityLastUsed(String date) {
    return 'آخر استخدام $date';
  }

  @override
  String get securityRevoke => 'إزالة';

  @override
  String get securityRevoked => 'تمت إزالة الجهاز';

  @override
  String get securityLogoutAll => 'تسجيل الخروج من جميع الأجهزة';

  @override
  String get securityLogoutAllBody => 'سيتم تسجيل خروجك من هذا الجهاز أيضاً.';

  @override
  String get securityDeleteAccount => 'حذف الحساب';

  @override
  String get securityDeleteTitle => 'حذف حسابك؟';

  @override
  String securityDeleteBody(String word) {
    return 'سيُغلق حسابك وسيتم تسجيل خروجك، ولن تتمكن من تسجيل الدخول به مجدداً. اكتب $word للتأكيد.';
  }

  @override
  String get securityDeleted => 'تم حذف حسابك';

  @override
  String get platformWeb => 'متصفح ويب';

  @override
  String get platformAndroid => 'أندرويد';

  @override
  String get platformIos => 'آيفون';

  @override
  String get helpEmpty => 'مقالات المساعدة قريباً';

  @override
  String get helpStillNeed => 'ما زلت بحاجة إلى مساعدة؟';

  @override
  String get helpContact => 'تواصل مع الدعم';

  @override
  String get clsSearchHint => 'ابحث عن سيارات، عقارات، وظائف…';

  @override
  String get clsBrowseSections => 'تصفّح حسب القسم';

  @override
  String clsAdsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count إعلان',
      many: '$count إعلانًا',
      few: '$count إعلانات',
      two: 'إعلانان',
      one: 'إعلان واحد',
      zero: 'لا إعلانات',
    );
    return '$_temp0';
  }

  @override
  String clsNewestIn(String name) {
    return 'الأحدث في $name';
  }

  @override
  String get clsLatestAds => 'أحدث الإعلانات';

  @override
  String get clsPostAd => '+ انشر إعلانًا مجانًا';

  @override
  String get clsRent => 'إيجار';

  @override
  String get clsSale => 'بيع';

  @override
  String get clsAllCities => 'كل المدن';

  @override
  String get clsCity => 'المدينة';

  @override
  String get clsPrice => 'السعر';

  @override
  String get clsMap => 'الخريطة';

  @override
  String get clsMapSoonTitle => 'عرض الخريطة قريبًا';

  @override
  String clsMapSoonBody(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count إعلان في هذه القائمة لها موقع، وهي معروضة أدناه.',
      many: '$count إعلانًا في هذه القائمة لها موقع، وهي معروضة أدناه.',
      few: '$count إعلانات في هذه القائمة لها موقع، وهي معروضة أدناه.',
      two: 'إعلانان في هذه القائمة لهما موقع، وهما معروضان أدناه.',
      one: 'إعلان واحد في هذه القائمة له موقع، وهو معروض أدناه.',
      zero: 'لا توجد إعلانات لها موقع.',
    );
    return '$_temp0';
  }

  @override
  String get clsForRent => 'للإيجار';

  @override
  String get clsForSale => 'للبيع';

  @override
  String get clsNegotiable => 'قابل للتفاوض';

  @override
  String get clsExclusive => 'حصري';

  @override
  String clsPosted(String date) {
    return 'نُشر $date';
  }

  @override
  String get clsDescription => 'الوصف';

  @override
  String get clsDetails => 'التفاصيل';

  @override
  String clsViews(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مشاهدة',
      many: '$count مشاهدة',
      few: '$count مشاهدات',
      two: 'مشاهدتان',
      one: 'مشاهدة واحدة',
      zero: 'لا مشاهدات',
    );
    return '$_temp0';
  }

  @override
  String get clsSellerAgency => 'وكالة';

  @override
  String get clsSellerIndividual => 'فرد';

  @override
  String clsMemberSince(String year) {
    return 'عضو منذ $year';
  }

  @override
  String clsActiveAds(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count إعلان نشط',
      many: '$count إعلانًا نشطًا',
      few: '$count إعلانات نشطة',
      two: 'إعلانان نشطان',
      one: 'إعلان نشط واحد',
      zero: 'لا إعلانات نشطة',
    );
    return '$_temp0';
  }

  @override
  String clsPositive(int pct) {
    return '$pct% تقييم إيجابي';
  }

  @override
  String get clsChat => 'محادثة';

  @override
  String get clsChatSoon =>
      'المحادثة مع البائعين قريبًا. أرسل استفسارًا بدلًا من ذلك.';

  @override
  String get clsSendInquiry => 'أرسل استفسارًا';

  @override
  String get clsInquiryTitle => 'إرسال استفسار';

  @override
  String get clsInquiryMessage => 'رسالتك';

  @override
  String get clsInquiryHint => 'مرحبًا، هل ما زال متاحًا؟';

  @override
  String get clsInquiryPhone => 'الهاتف (اختياري)';

  @override
  String get clsInquirySent => 'تم إرسال الاستفسار. سيتواصل معك البائع.';

  @override
  String get clsInquiryRequired => 'يرجى كتابة رسالة';

  @override
  String get clsSimilar => 'إعلانات مشابهة';

  @override
  String get clsNoAds => 'لا توجد إعلانات هنا بعد';

  @override
  String get clsNoAdsBody => 'عُد قريبًا أو انشر إعلانك.';

  @override
  String get clsClearFilters => 'مسح الفلاتر';

  @override
  String get clsPriceRange => 'نطاق السعر';

  @override
  String get clsMinPrice => 'الأدنى';

  @override
  String get clsMaxPrice => 'الأعلى';

  @override
  String get clsApply => 'تطبيق';

  @override
  String get ctrTitle => 'اتفاقية الشراء';

  @override
  String get ctrIntro => 'وافق على هذه الاتفاقية قبل التواصل مع البائع.';

  @override
  String get ctrSignerName => 'الاسم الكامل (توقيعك)';

  @override
  String get ctrAccept => 'قرأت الاتفاقية وأوافق عليها';

  @override
  String get ctrSign => 'وقّع وتابع';

  @override
  String ctrSigned(String name, String date) {
    return 'وقّعها $name في $date';
  }

  @override
  String get ctrSignedToast => 'تم توقيع الاتفاقية';

  @override
  String get ctrNameRequired => 'اكتب اسمك الكامل';

  @override
  String get ctrAcceptRequired => 'يرجى الموافقة على الاتفاقية';

  @override
  String get ctrNotRequired => 'لا يلزم توقيع اتفاقية لهذا الإعلان.';

  @override
  String get myAdsTabAds => 'إعلاناتي';

  @override
  String get myAdsTabInquiries => 'الاستفسارات المرسلة';

  @override
  String get myAdsEmpty => 'لم تنشر أي إعلان بعد';

  @override
  String get myAdsEmptyBody => 'بِع أو أجّر أي شيء خلال دقائق.';

  @override
  String get myAdsInquiriesEmpty => 'لم ترسل أي استفسار بعد';

  @override
  String get adStatusDraft => 'مسودة';

  @override
  String get adStatusPendingContract => 'بانتظار العقد';

  @override
  String get adStatusPendingReview => 'قيد المراجعة';

  @override
  String get adStatusActive => 'نشط';

  @override
  String get adStatusPaused => 'متوقف';

  @override
  String get adStatusSold => 'تم البيع';

  @override
  String get adStatusExpired => 'منتهي';

  @override
  String get adStatusRejected => 'مرفوض';

  @override
  String get inqStatusNew => 'مُرسل';

  @override
  String get inqStatusReplied => 'تم الرد';

  @override
  String get inqStatusClosed => 'مغلق';

  @override
  String get myAdDelete => 'حذف الإعلان';

  @override
  String get myAdDeleteConfirm => 'حذف هذا الإعلان؟';

  @override
  String get myAdDeleted => 'تم حذف الإعلان';

  @override
  String myAdRejected(String reason) {
    return 'مرفوض: $reason';
  }

  @override
  String get myAdEditLocked =>
      'لا يمكن تعديل الإعلانات قيد المراجعة أو المنشورة.';

  @override
  String get myAdReceived => 'الاستفسارات الواردة';

  @override
  String get myAdNoInquiries => 'لا توجد استفسارات واردة بعد';

  @override
  String get myAdViewLive => 'عرض الإعلان';

  @override
  String get postAdTitle => 'نشر إعلان';

  @override
  String get editAdTitle => 'تعديل الإعلان';

  @override
  String get postSection => 'القسم';

  @override
  String get postPurpose => 'نوع الإعلان';

  @override
  String get postTitleEn => 'العنوان (بالإنجليزية)';

  @override
  String get postTitleAr => 'العنوان (بالعربية)';

  @override
  String get postDescEn => 'الوصف (بالإنجليزية)';

  @override
  String get postDescAr => 'الوصف (بالعربية)';

  @override
  String get postPrice => 'السعر';

  @override
  String get postNegotiable => 'السعر قابل للتفاوض';

  @override
  String get postCity => 'المدينة';

  @override
  String get postPhotos => 'الصور';

  @override
  String get postAddPhoto => 'إضافة صورة';

  @override
  String get postPhotosRequired => 'أضف صورة واحدة على الأقل';

  @override
  String get postRequired => 'مطلوب';

  @override
  String get postSubmit => 'انشر الإعلان';

  @override
  String get postSave => 'حفظ التغييرات';

  @override
  String get postSubmitted => 'تم إرسال الإعلان للمراجعة';

  @override
  String get postSaved => 'تم تحديث الإعلان';

  @override
  String get postChoose => 'اختر';

  @override
  String get postNewPhotosReplace => 'الصور الجديدة تحل محل الحالية.';

  @override
  String get trSearchHint => 'إلى أين؟';

  @override
  String get trAll => 'الكل';

  @override
  String trNights(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count ليلة',
      many: '$count ليلة',
      few: '$count ليالٍ',
      two: 'ليلتان',
      one: 'ليلة واحدة',
    );
    return '$_temp0';
  }

  @override
  String get trFrom => 'من';

  @override
  String get trPerPerson => '/ للشخص';

  @override
  String trSeatsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مقعد متبقٍ',
      many: '$count مقعدًا متبقيًا',
      few: '$count مقاعد متبقية',
      two: 'مقعدان متبقيان',
      one: 'مقعد واحد متبقٍ',
    );
    return '$_temp0';
  }

  @override
  String get trSoldOut => 'محجوز بالكامل';

  @override
  String trBy(String name) {
    return 'بواسطة $name';
  }

  @override
  String get trIncluded => 'ما الذي يشمله';

  @override
  String get trChooseOption => 'اختر الخيار';

  @override
  String get trStandard => 'الباقة الأساسية';

  @override
  String trCapacity(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'حتى $count ضيف',
      many: 'حتى $count ضيفًا',
      few: 'حتى $count ضيوف',
      two: 'حتى ضيفين',
      one: 'لضيف واحد',
    );
    return '$_temp0';
  }

  @override
  String get trTravellers => 'المسافرون';

  @override
  String trTravellersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مسافر',
      many: '$count مسافرًا',
      few: '$count مسافرين',
      two: 'مسافران',
      one: 'مسافر واحد',
    );
    return '$_temp0';
  }

  @override
  String get trBookNow => 'احجز الآن';

  @override
  String get trInquire => 'اطرح سؤالًا';

  @override
  String get trAbout => 'عن هذه الرحلة';

  @override
  String get trNoPackages => 'لا توجد رحلات متاحة';

  @override
  String get trNoPackagesBody => 'نضيف رحلات جديدة باستمرار. عُد قريبًا.';

  @override
  String get trBookTitle => 'احجز رحلتك';

  @override
  String get trTotal => 'الإجمالي';

  @override
  String get trBookConfirm => 'تأكيد الحجز';

  @override
  String trBooked(String number) {
    return 'تم استلام الحجز $number';
  }

  @override
  String get trBookedBody =>
      'ستراجعه الوكالة. ارفع جواز سفرك من «حجوزاتي» للتأكيد.';

  @override
  String get trSignContract => 'وقّع عقد السفر';

  @override
  String get trSignatureHint => 'اكتب اسمك الكامل كتوقيع';

  @override
  String get trSign => 'توقيع';

  @override
  String get trContractSigned => 'تم توقيع العقد';

  @override
  String get trViewBookings => 'حجوزاتي';

  @override
  String get trInquiryTitle => 'اسأل الوكالة';

  @override
  String get trName => 'الاسم الكامل';

  @override
  String get trEmail => 'البريد الإلكتروني';

  @override
  String get trPhone => 'الهاتف (اختياري)';

  @override
  String get trMessage => 'الرسالة';

  @override
  String get trInquirySent => 'شكرًا! سترد الوكالة عبر البريد الإلكتروني.';

  @override
  String trLicense(String number) {
    return 'ترخيص $number';
  }

  @override
  String trDates(String from, String to) {
    return '$from – $to';
  }

  @override
  String get trLoginToBook => 'سجّل الدخول لحجز الرحلة';

  @override
  String get mkSearchHint => 'ابحث عن صنّاع المحتوى والمسوّقين';

  @override
  String get mkTypeInfluencer => 'المؤثرون';

  @override
  String get mkTypeAffiliate => 'المسوّقون بالعمولة';

  @override
  String get mkTypeAgency => 'الوكالات';

  @override
  String get mkTypeBroker => 'الوسطاء';

  @override
  String get mkTypeOther => 'المسوّقون';

  @override
  String mkCampaigns(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count حملة',
      many: '$count حملة',
      few: '$count حملات',
      two: 'حملتان',
      one: 'حملة واحدة',
      zero: 'لا حملات',
    );
    return '$_temp0';
  }

  @override
  String get mkAdsFrom => 'إعلانات من ';

  @override
  String get mkConversions => 'التحويلات';

  @override
  String get mkCampaignsLabel => 'الحملات';

  @override
  String get mkListings => 'الإعلانات';

  @override
  String get mkFollowers => 'المتابعون';

  @override
  String get mkEngagement => 'التفاعل';

  @override
  String get mkBookAd => 'احجز إعلانًا';

  @override
  String get mkBookAdSoon => 'حجز الإعلانات قريبًا. تحدّث مع المسوّق لترتيبه.';

  @override
  String get mkChat => 'محادثة';

  @override
  String mkPicks(String name) {
    return 'اختيارات $name';
  }

  @override
  String get mkNoPicks => 'لا توجد عروض من هذا المسوّق بعد';

  @override
  String get mkAbout => 'نبذة';

  @override
  String get mkEmpty => 'لا يوجد مسوّقون بعد';

  @override
  String get lvLiveNow => 'مباشر الآن';

  @override
  String get lvUpcoming => 'القادم والإعادات';

  @override
  String get lvScheduled => 'مجدول';

  @override
  String get lvReplay => 'إعادة';

  @override
  String get lvEnded => 'انتهى';

  @override
  String lvStarted(String time) {
    return 'بدأ $time';
  }

  @override
  String lvStartsAt(String time) {
    return 'يبدأ $time';
  }

  @override
  String lvLikes(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count إعجاب',
      many: '$count إعجابًا',
      few: '$count إعجابات',
      two: 'إعجابان',
      one: 'إعجاب واحد',
      zero: 'لا إعجابات',
    );
    return '$_temp0';
  }

  @override
  String get lvEmpty => 'لا يوجد بث مباشر الآن';

  @override
  String get lvEmptyBody => 'شاهد هنا عندما يبدأ البائعون البث.';

  @override
  String get lvNotPlayable => 'لا يمكن مشاهدة هذا البث في التطبيق بعد.';

  @override
  String get lvEndedNoReplay => 'انتهى هذا البث ولا توجد إعادة.';

  @override
  String get lvNotStarted => 'لم يبدأ هذا البث بعد.';

  @override
  String get lvPlaybackError => 'تعذّر تشغيل هذا البث.';

  @override
  String get lvAudio => 'بث صوتي';

  @override
  String get lvComments => 'التعليقات';

  @override
  String get gsTitle => 'متجر بطاقات الهدايا';

  @override
  String get gsChooseAmount => 'اختر المبلغ';

  @override
  String get gsHaveCard => 'لديك بطاقة هدايا؟';

  @override
  String get gsRedeemCta => 'استرداد بطاقة';

  @override
  String get gsNawyCard => 'بطاقة هدايا نوي';

  @override
  String get gsSoldOut => 'نفدت الكمية';

  @override
  String get gsQuantity => 'الكمية';

  @override
  String get gsForSomeone => 'أرسلها كهدية';

  @override
  String get gsRecipientName => 'اسم المستلم';

  @override
  String get gsRecipientEmail => 'بريد المستلم';

  @override
  String get gsMessage => 'رسالة (اختياري)';

  @override
  String get gsPayWith => 'الدفع عبر';

  @override
  String get gsTotal => 'الإجمالي';

  @override
  String get gsBuy => 'شراء';

  @override
  String gsBought(String number) {
    return 'تم شراء بطاقة الهدايا ($number)';
  }

  @override
  String get gsMyPurchases => 'البطاقات التي اشتريتها';

  @override
  String get gsNoPurchases => 'لم تشترِ أي بطاقة بعد';

  @override
  String get gsDeliveryPending => 'قيد الإرسال';

  @override
  String get gsDeliverySent => 'تم الإرسال';

  @override
  String get gsDeliveryFailed => 'فشل الإرسال';

  @override
  String get gsResend => 'إعادة إرسال البريد';

  @override
  String get gsResent => 'تمت إعادة إرسال البريد';

  @override
  String get gsCode => 'رمز البطاقة';

  @override
  String get gsShowCode => 'إظهار الرمز';

  @override
  String get gsCopy => 'نسخ';

  @override
  String get gsCopied => 'تم النسخ';

  @override
  String gsTo(String name) {
    return 'إلى $name';
  }

  @override
  String get gsEmpty => 'لا توجد بطاقات هدايا متاحة الآن';

  @override
  String get gsPendingPayment => 'بانتظار تأكيد الدفع';

  @override
  String gsPaid(String number) {
    return 'تم استلام الدفع للطلب $number. سنرسل بطاقة الهدايا فور تأكيد الدفع.';
  }

  @override
  String get gsPaymentFailed =>
      'لم تكتمل عملية دفع بطاقة الهدايا. يمكنك المحاولة مرة أخرى من متجر بطاقات الهدايا.';

  @override
  String get gsEmailInvalid => 'أدخل بريدًا إلكترونيًا صحيحًا';

  @override
  String get gsCardTitle => 'بطاقة الهدايا';

  @override
  String gsWalletBalance(String amount) {
    return 'رصيد المحفظة: $amount';
  }

  @override
  String get gsLoginToBuy => 'سجّل الدخول لشراء بطاقة هدايا';

  @override
  String get gsPin => 'يُرسل الرقم السري مع البطاقة عبر البريد.';

  @override
  String get acctInquiries => 'استفساراتي';

  @override
  String get categoriesServices => 'المزيد من نوي';

  @override
  String get trPhoneReq => 'الهاتف';

  @override
  String get lvSearchHint => 'ابحث في البث';

  @override
  String agoMinutes(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count دقيقة',
      many: 'منذ $count دقيقة',
      few: 'منذ $count دقائق',
      two: 'منذ دقيقتين',
      one: 'منذ دقيقة',
    );
    return '$_temp0';
  }

  @override
  String agoHours(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count ساعة',
      many: 'منذ $count ساعة',
      few: 'منذ $count ساعات',
      two: 'منذ ساعتين',
      one: 'منذ ساعة',
    );
    return '$_temp0';
  }

  @override
  String agoDays(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count يوم',
      many: 'منذ $count يومًا',
      few: 'منذ $count أيام',
      two: 'منذ يومين',
      one: 'منذ يوم',
    );
    return '$_temp0';
  }

  @override
  String get mkOneInfluencer => 'مؤثر';

  @override
  String get mkOneAffiliate => 'مسوّق بالعمولة';

  @override
  String get mkOneAgency => 'وكالة';

  @override
  String get mkOneBroker => 'وسيط';

  @override
  String get mkOneOther => 'مسوّق';

  @override
  String get lvPlay => 'تشغيل';

  @override
  String get lvPause => 'إيقاف مؤقت';

  @override
  String get bookingUploadPassport => 'ارفع صورة جواز السفر';

  @override
  String get bookingPassportSent => 'تم رفع جواز السفر. تم تأكيد حجزك.';

  @override
  String get ncTitle => 'بطاقة ناوي والنقاط';

  @override
  String get ncSubtitle =>
      'اعرض بطاقتك في أي فرع من فروع ناوي لتكسب النقاط وتستخدمها. نقاط الموقع والفروع في رصيد واحد.';

  @override
  String get ncBrand => 'ناوي';

  @override
  String get ncBalance => 'رصيد النقاط';

  @override
  String ncWorth(String value) {
    return 'قيمتها $value';
  }

  @override
  String ncPending(String points) {
    return '+$points معلّقة (تتاح بعد انتهاء فترة الإرجاع)';
  }

  @override
  String get ncQrLabel => 'رمز QR لعضوية ناوي';

  @override
  String get ncQrUnavailable => 'الرمز غير متاح';

  @override
  String get ncRefresh => 'تحديث';

  @override
  String ncQrRefreshIn(int seconds) {
    return 'رمز جديد خلال $seconds ث';
  }

  @override
  String get ncShowQr => 'اعرض رمز العضوية';

  @override
  String get ncMemberNumber => 'رقم العضوية';

  @override
  String get ncMemberCopied => 'تم نسخ رقم العضوية';

  @override
  String ncMemberSince(String date) {
    return 'عضو منذ $date';
  }

  @override
  String ncExpiring(String points, String date) {
    return 'تنتهي $points نقطة في $date';
  }

  @override
  String ncToNextTier(String points, String tier) {
    return 'باقي $points نقطة للوصول إلى $tier';
  }

  @override
  String get ncTopTier => 'أنت في أعلى مستوى';

  @override
  String get ncHowItWorks => 'كيف تعمل';

  @override
  String ncEarnRule(String rate, String currency) {
    return 'اكسب $rate نقطة لكل 1 $currency تنفقه أونلاين أو في فروعنا.';
  }

  @override
  String ncRedeemRule(String value, String min, String pct) {
    return '100 نقطة = $value. تُستخدم من $min نقطة، وحتى $pct% من الفاتورة.';
  }

  @override
  String ncExpiryRule(String months) {
    return 'تنتهي النقاط بعد $months شهرًا من كسبها (الأقدم أولًا).';
  }

  @override
  String get ncInStoreHint =>
      'في الفرع: افتح هذه الشاشة ودع الكاشير يمسح رمز QR. الرمز يتغير كل دقيقة، لذلك لن تعمل لقطة الشاشة.';

  @override
  String get ncDisabled => 'بطاقة ناوي غير متاحة في هذا البلد بعد.';

  @override
  String get ncSummary => 'الملخص';

  @override
  String get ncSummaryAvailable => 'المتاحة';

  @override
  String get ncSummaryPending => 'المعلّقة';

  @override
  String get ncSummaryValue => 'القيمة';

  @override
  String get ncSummaryTier => 'المستوى';

  @override
  String get ncHistory => 'سجل النقاط';

  @override
  String get ncEmptyHistory => 'لا توجد حركات نقاط بعد.';

  @override
  String get ncLoadMore => 'عرض المزيد';

  @override
  String ncExpiresOn(String date) {
    return 'تنتهي $date';
  }

  @override
  String get ncFilterAll => 'الكل';

  @override
  String get ncFilterInStore => 'في الفرع';

  @override
  String get ncFilterOnline => 'أونلاين';

  @override
  String get ncFilterRedeemed => 'المستخدمة';

  @override
  String get ncFilterExpired => 'المنتهية';

  @override
  String get ncStorePurchases => 'المشتريات من الفروع';

  @override
  String get ncEmptyPurchases => 'لا توجد مشتريات من الفروع بعد.';

  @override
  String ncItems(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count منتج',
      few: '$count منتجات',
      two: 'منتجان',
      one: 'منتج واحد',
    );
    return '$_temp0';
  }

  @override
  String ncPointsEarned(String points) {
    return '+$points نقطة';
  }

  @override
  String ncPointsRedeemed(String points) {
    return '−$points نقطة';
  }

  @override
  String ncPts(String points) {
    return '$points نقطة';
  }

  @override
  String get ncSaleCompleted => 'مكتملة';

  @override
  String get ncSaleVoided => 'ملغاة';

  @override
  String get ncSalePartiallyRefunded => 'مسترجعة جزئيًا';

  @override
  String get ncSaleRefunded => 'مسترجعة';

  @override
  String get ncTypeEarn => 'نقاط مكتسبة';

  @override
  String get ncTypeRedeem => 'نقاط مستخدمة';

  @override
  String get ncTypeExpire => 'نقاط منتهية';

  @override
  String get ncTypeReverseEarn => 'نقاط مسحوبة (استرجاع)';

  @override
  String get ncTypeReverseRedeem => 'نقاط مُعادة';

  @override
  String get ncTypeAdjust => 'تعديل';

  @override
  String get ncTypeSignupBonus => 'مكافأة الترحيب';

  @override
  String get ncTypeReferralBonus => 'مكافأة الإحالة';

  @override
  String get ncTypeMigrationOpening => 'الرصيد الافتتاحي';

  @override
  String get ncStatusPending => 'معلّقة';

  @override
  String get ncStatusAvailable => 'متاحة';

  @override
  String get ncStatusVoid => 'ملغاة';

  @override
  String ncReceipt(String number) {
    return 'الإيصال $number';
  }

  @override
  String get ncSubtotal => 'المجموع الفرعي';

  @override
  String get ncDiscount => 'الخصم';

  @override
  String get ncTax => 'الضريبة';

  @override
  String get ncTotal => 'الإجمالي';

  @override
  String get ncPayments => 'المدفوعات';

  @override
  String ncRefundedQty(String qty) {
    return '$qty مسترجعة';
  }

  @override
  String get loadingLabel => 'جارٍ التحميل';

  @override
  String get notFoundTitle => 'الصفحة غير موجودة';

  @override
  String get notFoundBody => 'هذه الصفحة غير موجودة أو لم تعد متاحة.';

  @override
  String get notFoundCta => 'العودة إلى الرئيسية';

  @override
  String get checkoutUsePoints => 'استخدم نقاط ناوي';

  @override
  String checkoutPointsBalance(String points, String value) {
    return 'لديك $points نقطة متاحة (بقيمة $value)';
  }

  @override
  String get checkoutPointsToUse => 'عدد النقاط المراد استخدامها';

  @override
  String checkoutPointsSave(String amount) {
    return 'خصم النقاط: $amount';
  }

  @override
  String get checkoutPointsChecking => 'جارٍ احتساب خصم النقاط…';

  @override
  String checkoutPointsMin(String min) {
    return 'استخدم $min نقطة على الأقل.';
  }

  @override
  String get checkoutPointsMaxBalance => 'رصيد نقاطك لا يكفي لهذا العدد.';

  @override
  String checkoutPointsMaxOrder(String max) {
    return 'يمكنك استخدام $max نقطة كحد أقصى في هذا الطلب.';
  }

  @override
  String checkoutPointsNeedMin(String min) {
    return 'اجمع $min نقطة على الأقل لتتمكن من استخدامها.';
  }

  @override
  String get checkoutPointsOrderTooSmall =>
      'لا يمكن استخدام النقاط في هذا الطلب لأن قيمته أقل من الحد الأدنى للاستبدال.';

  @override
  String checkoutPointsApplied(String points, String amount) {
    return '$points نقطة · خصم $amount';
  }

  @override
  String get sellerTitle => 'البائع';

  @override
  String sellerSince(String date) {
    return 'يبيع على ناوي منذ $date';
  }

  @override
  String sellerCustomers(String count) {
    return '$count عميل خلال آخر 90 يومًا';
  }

  @override
  String sellerProducts(int count) {
    return 'منتجات هذا البائع ($count)';
  }

  @override
  String get sellerNoProducts => 'لا تتوفر منتجات لهذا البائع في بلدك حاليًا.';

  @override
  String get sellerRatingsTitle => 'تقييمات البائع';

  @override
  String get walletWithdrawTitle => 'السحب إلى حساب بنكي';

  @override
  String walletWithdrawAvailable(String amount) {
    return 'المبلغ المتاح للسحب: $amount';
  }

  @override
  String get walletWithdrawAmount => 'المبلغ';

  @override
  String get walletWithdrawBank => 'اسم البنك';

  @override
  String get walletWithdrawIban => 'رقم الآيبان (IBAN)';

  @override
  String get walletWithdrawIbanHint => 'مثال: AE07 0331 2345 6789 0123 456';

  @override
  String get walletWithdrawNote =>
      'يراجع فريقنا كل طلب ثم يحوّل المبلغ إلى حسابك البنكي، ويبقى المبلغ محجوزًا حتى ذلك الحين.';

  @override
  String get walletWithdrawSubmit => 'طلب السحب';

  @override
  String get walletWithdrawSent => 'تم إرسال طلب السحب، وسنُعلمك عند تنفيذه.';

  @override
  String get walletWithdrawAmountInvalid => 'أدخل مبلغًا صحيحًا.';

  @override
  String get walletWithdrawAboveBalance => 'المبلغ أكبر من رصيد محفظتك.';

  @override
  String clsSearchIn(String section) {
    return 'ابحث في $section';
  }
}
