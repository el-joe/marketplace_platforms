// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'مندوب التوصيل';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get required => 'مطلوب';

  @override
  String get cancel => 'إلغاء';

  @override
  String get submit => 'إرسال';

  @override
  String get send => 'إرسال';

  @override
  String get callCustomer => 'الاتصال بالعميل';

  @override
  String get openInMaps => 'فتح في الخرائط';

  @override
  String get errorGeneric => 'حدث خطأ ما. يرجى المحاولة مرة أخرى.';

  @override
  String get errorTimeout => 'انتهت مهلة الاتصال.';

  @override
  String get errorNetwork => 'لا يوجد اتصال بالإنترنت.';

  @override
  String get failedToLoad => 'تعذّر التحميل.';

  @override
  String get justNow => 'الآن';

  @override
  String minutesAgo(int n) {
    return 'منذ $n د';
  }

  @override
  String hoursAgo(int n) {
    return 'منذ $n س';
  }

  @override
  String daysAgo(int n) {
    return 'منذ $n يوم';
  }

  @override
  String get navHome => 'الرئيسية';

  @override
  String get navDeliveries => 'التوصيلات';

  @override
  String get navEarnings => 'الأرباح';

  @override
  String get navAlerts => 'التنبيهات';

  @override
  String get navProfile => 'الملف الشخصي';

  @override
  String get loginSubtitle => 'سجّل الدخول لإدارة توصيلاتك';

  @override
  String get emailOrPhone => 'البريد الإلكتروني أو رقم الهاتف';

  @override
  String get password => 'كلمة المرور';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get loginFailed => 'فشل تسجيل الدخول. يرجى المحاولة مرة أخرى.';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get dashboardTitle => 'لوحة التحكم';

  @override
  String get dashboardLoadFailed => 'تعذّر تحميل لوحة التحكم.';

  @override
  String get earningsToday => 'أرباح اليوم';

  @override
  String get statCompleted => 'المكتملة';

  @override
  String get statActive => 'النشطة';

  @override
  String get statFailed => 'الفاشلة';

  @override
  String get pendingAssignments => 'المهام المعلّقة';

  @override
  String get noPendingAssignments => 'لا توجد مهام معلّقة حاليًا.';

  @override
  String get available => 'متاح';

  @override
  String get onBreak => 'في استراحة';

  @override
  String get availabilityUpdateFailed => 'تعذّر تحديث حالة التوفّر.';

  @override
  String zoneLabel(String zone) {
    return 'المنطقة: $zone';
  }

  @override
  String get startShift => 'بدء المناوبة';

  @override
  String get endShift => 'إنهاء المناوبة';

  @override
  String get startShiftFailed => 'تعذّر بدء المناوبة.';

  @override
  String get endShiftFailed => 'تعذّر إنهاء المناوبة.';

  @override
  String get locationDeniedForever =>
      'تم رفض إذن الموقع نهائيًا. فعّله من إعدادات التطبيق لبدء المناوبة.';

  @override
  String get locationRequired => 'إذن الموقع مطلوب لبدء المناوبة.';

  @override
  String get locationServicesDisabled => 'خدمات الموقع معطّلة. يرجى تفعيل GPS.';

  @override
  String get locationUnavailable => 'تعذّرت قراءة موقع الجهاز.';

  @override
  String get deliveriesTitle => 'التوصيلات';

  @override
  String get tabActive => 'النشطة';

  @override
  String get tabCompletedToday => 'المكتملة اليوم';

  @override
  String get assignmentsLoadFailed => 'تعذّر تحميل المهام.';

  @override
  String get noActiveDeliveries => 'لا توجد توصيلات نشطة.';

  @override
  String get noCompletedToday => 'لا توجد توصيلات مكتملة اليوم.';

  @override
  String get codLabel => 'الدفع عند الاستلام';

  @override
  String codAmount(String amount) {
    return 'الدفع عند الاستلام $amount';
  }

  @override
  String get deliveryDetailsTitle => 'تفاصيل التوصيل';

  @override
  String get deliveryLoadFailed => 'تعذّر تحميل التوصيل.';

  @override
  String get timelineAssigned => 'تم الإسناد';

  @override
  String get timelineAccepted => 'تم القبول';

  @override
  String get timelinePickedUp => 'تم الاستلام';

  @override
  String get timelineDelivered => 'تم التسليم';

  @override
  String get timelineFailed => 'فشل';

  @override
  String get customer => 'العميل';

  @override
  String get deliveryAddress => 'عنوان التوصيل';

  @override
  String landmark(String value) {
    return 'معلم قريب: $value';
  }

  @override
  String get items => 'المنتجات';

  @override
  String itemQuantity(int qty, String name) {
    return '$qty × $name';
  }

  @override
  String codToCollect(String amount) {
    return 'المبلغ المطلوب تحصيله: $amount';
  }

  @override
  String failureReasonValue(String reason) {
    return 'سبب الفشل: $reason';
  }

  @override
  String get acceptDelivery => 'قبول التوصيل';

  @override
  String get markPickedUp => 'تأكيد الاستلام';

  @override
  String get confirmDelivery => 'تأكيد التسليم';

  @override
  String get markFailed => 'تسجيل كفاشل';

  @override
  String get proofPhotoRequired => 'صورة إثبات التسليم مطلوبة.';

  @override
  String get failureCustomerNotAvailable => 'العميل غير متواجد';

  @override
  String get failureCustomerRejected => 'رفض العميل الطلب';

  @override
  String get failureIncorrectAddress => 'عنوان غير صحيح';

  @override
  String get failureCustomerUnreachable => 'تعذّر التواصل مع العميل';

  @override
  String get failureUnableToLocate => 'تعذّر العثور على العنوان';

  @override
  String get failureOther => 'أخرى';

  @override
  String get codSheetTitle => 'تحصيل الدفع عند الاستلام';

  @override
  String codExpected(String amount) {
    return 'المبلغ المتوقع: $amount';
  }

  @override
  String get amountCollected => 'المبلغ المحصّل';

  @override
  String get amountDiffers => 'المبلغ يختلف عن المتوقع — يرجى التوضيح.';

  @override
  String get discrepancyNote => 'ملاحظة الفرق';

  @override
  String get confirmCollection => 'تأكيد التحصيل';

  @override
  String get failSheetTitle => 'تسجيل التوصيل كفاشل';

  @override
  String get reason => 'السبب';

  @override
  String get customerRejectionReason => 'سبب رفض العميل';

  @override
  String get additionalNotesOptional => 'ملاحظات إضافية (اختياري)';

  @override
  String get confirmFailure => 'تأكيد الفشل';

  @override
  String get otpTitle => 'أدخل رمز التحقق للتسليم';

  @override
  String get otpSubtitle =>
      'اطلب من العميل الرمز المكوّن من 6 أرقام المُرسل إليه.';

  @override
  String otpAttemptsRemaining(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count محاولة متبقية',
      few: '$count محاولات متبقية',
      two: 'محاولتان متبقيتان',
      one: 'محاولة واحدة متبقية',
      zero: 'لا توجد محاولات متبقية',
    );
    return '$_temp0';
  }

  @override
  String get verifyAndConfirm => 'تحقّق وأكّد';

  @override
  String get earningsTitle => 'الأرباح';

  @override
  String get wallet => 'المحفظة';

  @override
  String get codSettlements => 'تسويات الدفع عند الاستلام';

  @override
  String get earningsLoadFailed => 'تعذّر تحميل الأرباح.';

  @override
  String get today => 'اليوم';

  @override
  String get noEarnings => 'لا توجد أرباح مسجّلة بعد.';

  @override
  String get earningBaseFee => 'رسوم التوصيل';

  @override
  String get earningCodHandling => 'رسوم تحصيل الدفع عند الاستلام';

  @override
  String get earningBonus => 'مكافأة';

  @override
  String get earningTip => 'إكرامية';

  @override
  String get earningPenalty => 'غرامة';

  @override
  String get earningAdjustment => 'تسوية';

  @override
  String get notificationsTitle => 'الإشعارات';

  @override
  String get markAllRead => 'تحديد الكل كمقروء';

  @override
  String get notificationsLoadFailed => 'تعذّر تحميل الإشعارات.';

  @override
  String get noNotifications => 'لا توجد إشعارات بعد.';

  @override
  String get notificationFallback => 'إشعار';

  @override
  String get walletLoadFailed => 'تعذّر تحميل المحفظة.';

  @override
  String get balance => 'الرصيد';

  @override
  String pendingAmount(String amount) {
    return 'قيد الانتظار: $amount';
  }

  @override
  String get walletFrozen => 'المحفظة مجمّدة — السحب غير متاح.';

  @override
  String get requestWithdrawal => 'طلب سحب';

  @override
  String get transactions => 'المعاملات';

  @override
  String get transactionsLoadFailed => 'تعذّر تحميل المعاملات.';

  @override
  String get noTransactions => 'لا توجد معاملات بعد.';

  @override
  String get amount => 'المبلغ';

  @override
  String get enterValidAmount => 'أدخل مبلغًا صحيحًا';

  @override
  String get bankName => 'اسم البنك';

  @override
  String get iban => 'رقم الآيبان (IBAN)';

  @override
  String get submitRequest => 'إرسال الطلب';

  @override
  String get withdrawalSubmitted => 'تم إرسال طلب السحب.';

  @override
  String get codCurrentUnsettled => 'الحالية (غير المسوّاة)';

  @override
  String get codCollected => 'المبالغ المحصّلة';

  @override
  String get earningsOwed => 'الأرباح المستحقة';

  @override
  String get netToRemit => 'الصافي المطلوب تسليمه';

  @override
  String get settlementHistory => 'سجل التسويات';

  @override
  String get noSettlements => 'لا توجد تسويات بعد.';

  @override
  String get netRemitted => 'الصافي المُسلَّم';

  @override
  String get settledOn => 'تاريخ التسوية';

  @override
  String get profileTitle => 'الملف الشخصي';

  @override
  String get profileLoadFailed => 'تعذّر تحميل الملف الشخصي.';

  @override
  String deliveriesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count توصيلة',
      few: '$count توصيلات',
      two: 'توصيلتان',
      one: 'توصيلة واحدة',
      zero: 'لا توجد توصيلات',
    );
    return '$_temp0';
  }

  @override
  String get documents => 'المستندات';

  @override
  String get changePassword => 'تغيير كلمة المرور';

  @override
  String get support => 'الدعم';

  @override
  String get language => 'اللغة';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get vehicleMotorcycle => 'دراجة نارية';

  @override
  String get vehicleCar => 'سيارة';

  @override
  String get vehicleVan => 'فان';

  @override
  String get vehicleBicycle => 'دراجة هوائية';

  @override
  String get documentsLoadFailed => 'تعذّر تحميل المستندات.';

  @override
  String get noDocuments => 'لا توجد مستندات بعد.';

  @override
  String get documentSubmitted => 'تم إرسال المستند للمراجعة.';

  @override
  String get reupload => 'إعادة الرفع';

  @override
  String get docNationalId => 'الهوية الوطنية';

  @override
  String get docDrivingLicense => 'رخصة القيادة';

  @override
  String get docVehicleRegistration => 'ملكية المركبة';

  @override
  String get docInsurance => 'التأمين';

  @override
  String get docProfilePhoto => 'الصورة الشخصية';

  @override
  String get currentPassword => 'كلمة المرور الحالية';

  @override
  String get newPassword => 'كلمة المرور الجديدة';

  @override
  String get confirmNewPassword => 'تأكيد كلمة المرور الجديدة';

  @override
  String minChars(int n) {
    return 'الحد الأدنى $n أحرف';
  }

  @override
  String get passwordsDoNotMatch => 'كلمتا المرور غير متطابقتين';

  @override
  String get updatePassword => 'تحديث كلمة المرور';

  @override
  String get passwordUpdated => 'تم تحديث كلمة المرور.';

  @override
  String get supportTitle => 'الدعم';

  @override
  String get ticketsLoadFailed => 'تعذّر تحميل التذاكر.';

  @override
  String get noTickets => 'لا توجد تذاكر دعم بعد.';

  @override
  String get newTicketTitle => 'تذكرة دعم جديدة';

  @override
  String get newTicket => 'تذكرة جديدة';

  @override
  String get category => 'الفئة';

  @override
  String get priority => 'الأولوية';

  @override
  String get subject => 'الموضوع';

  @override
  String get message => 'الرسالة';

  @override
  String get submitTicket => 'إرسال التذكرة';

  @override
  String get catOrderIssue => 'مشكلة في الطلب';

  @override
  String get catPaymentIssue => 'مشكلة في الدفع';

  @override
  String get catAccount => 'الحساب';

  @override
  String get catTechnical => 'مشكلة تقنية';

  @override
  String get catProductInquiry => 'استفسار عن منتج';

  @override
  String get catPolicy => 'السياسات';

  @override
  String get catPayout => 'المستحقات';

  @override
  String get catCatalog => 'الكتالوج';

  @override
  String get catOther => 'أخرى';

  @override
  String get priorityLow => 'منخفضة';

  @override
  String get priorityNormal => 'عادية';

  @override
  String get priorityHigh => 'مرتفعة';

  @override
  String get priorityUrgent => 'عاجلة';

  @override
  String get ticketLoadFailed => 'تعذّر تحميل التذكرة.';

  @override
  String ticketMeta(String category, String priority) {
    return 'الفئة: $category · الأولوية: $priority';
  }

  @override
  String get rateThisTicket => 'قيّم هذه التذكرة';

  @override
  String get rateDialogTitle => 'قيّم تجربة الدعم';

  @override
  String get commentOptional => 'تعليق (اختياري)';

  @override
  String get typeMessage => 'اكتب رسالة...';

  @override
  String get statusAssigned => 'مُسندة';

  @override
  String get statusAccepted => 'مقبولة';

  @override
  String get statusPickedUp => 'تم الاستلام';

  @override
  String get statusDelivered => 'تم التسليم';

  @override
  String get statusFailed => 'فاشلة';

  @override
  String get statusCancelled => 'ملغاة';

  @override
  String get statusOnShift => 'في المناوبة';

  @override
  String get statusActive => 'نشط';

  @override
  String get statusInactive => 'غير نشط';

  @override
  String get statusSuspended => 'موقوف';

  @override
  String get statusPending => 'قيد الانتظار';

  @override
  String get statusSettled => 'تمت التسوية';

  @override
  String get statusDisputed => 'متنازع عليها';

  @override
  String get statusOpen => 'مفتوحة';

  @override
  String get statusInProgress => 'قيد المعالجة';

  @override
  String get statusWaitingCustomer => 'بانتظار الرد';

  @override
  String get statusResolved => 'تم الحل';

  @override
  String get statusClosed => 'مغلقة';

  @override
  String get statusVerified => 'موثّق';

  @override
  String get statusRejected => 'مرفوض';

  @override
  String get statusExpired => 'منتهي الصلاحية';

  @override
  String get statusScheduled => 'مجدولة';

  @override
  String get statusCompleted => 'مكتملة';

  @override
  String get statusNoShow => 'لم يحضر';

  @override
  String get statusCredit => 'إيداع';

  @override
  String get statusDebit => 'خصم';

  @override
  String get statusPaid => 'مدفوع';

  @override
  String get statusApproved => 'موافق عليه';
}
