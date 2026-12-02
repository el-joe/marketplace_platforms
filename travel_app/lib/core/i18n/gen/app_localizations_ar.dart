// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'نوي للسفر';

  @override
  String get navDashboard => 'الرئيسية';

  @override
  String get navPackages => 'الباقات';

  @override
  String get navBookings => 'الحجوزات';

  @override
  String get navFinance => 'المالية';

  @override
  String get navProfile => 'الملف الشخصي';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get emailRequired => 'أدخل بريدًا إلكترونيًا صحيحًا';

  @override
  String get passwordRequired => 'كلمة المرور مطلوبة';

  @override
  String get logIn => 'تسجيل الدخول';

  @override
  String get loginFailed => 'فشل تسجيل الدخول';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get forgotPassword => 'نسيت كلمة المرور؟';

  @override
  String get forgotPasswordTitle => 'نسيت كلمة المرور';

  @override
  String get forgotPasswordHint =>
      'أدخل البريد الإلكتروني لحسابك وسنرسل لك رابطًا لإعادة تعيين كلمة المرور مع رمز إعادة التعيين.';

  @override
  String get sendResetLink => 'إرسال رابط إعادة التعيين';

  @override
  String get resetLinkSent =>
      'إذا كان البريد مسجلًا، فقد أُرسل رابط إعادة التعيين.';

  @override
  String get haveResetCode => 'لدي رمز إعادة تعيين بالفعل';

  @override
  String get resetPasswordTitle => 'إعادة تعيين كلمة المرور';

  @override
  String get resetPasswordHint =>
      'أدخل رمز إعادة التعيين من البريد واختر كلمة مرور جديدة.';

  @override
  String get resetCode => 'رمز إعادة التعيين';

  @override
  String get resetCodeRequired => 'رمز إعادة التعيين مطلوب';

  @override
  String get newPassword => 'كلمة المرور الجديدة';

  @override
  String get confirmPassword => 'تأكيد كلمة المرور';

  @override
  String get passwordMin8 => '8 أحرف على الأقل';

  @override
  String get passwordsDontMatch => 'كلمتا المرور غير متطابقتين';

  @override
  String get resetPassword => 'إعادة تعيين كلمة المرور';

  @override
  String get passwordResetDone =>
      'تمت إعادة تعيين كلمة المرور. يمكنك تسجيل الدخول الآن.';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get nothingHere => 'لا يوجد شيء هنا بعد';

  @override
  String get seeAll => 'عرض الكل';

  @override
  String get filterAll => 'الكل';

  @override
  String get yes => 'نعم';

  @override
  String get no => 'لا';

  @override
  String get status => 'الحالة';

  @override
  String get createdAt => 'تاريخ الإنشاء';

  @override
  String get approvedAt => 'تاريخ الاعتماد';

  @override
  String get uploaded => 'مرفوع';

  @override
  String get notUploaded => 'غير مرفوع';

  @override
  String get name => 'الاسم';

  @override
  String get phone => 'الهاتف';

  @override
  String get country => 'الدولة';

  @override
  String get currency => 'العملة';

  @override
  String get total => 'الإجمالي';

  @override
  String get selectPeriod => 'اختيار الفترة';

  @override
  String get errorGeneric => 'حدث خطأ ما. يرجى المحاولة مرة أخرى.';

  @override
  String get errorTimeout => 'انتهت مهلة الطلب. يرجى المحاولة مرة أخرى.';

  @override
  String get errorNetwork => 'لا يوجد اتصال. تحقق من الإنترنت وحاول مرة أخرى.';

  @override
  String get justNow => 'الآن';

  @override
  String minutesAgo(int count) {
    return 'قبل $count د';
  }

  @override
  String hoursAgo(int count) {
    return 'قبل $count س';
  }

  @override
  String daysAgo(int count) {
    return 'قبل $count يوم';
  }

  @override
  String get activePackages => 'الباقات النشطة';

  @override
  String get totalBookings => 'إجمالي الحجوزات';

  @override
  String get pendingBookings => 'الحجوزات المعلقة';

  @override
  String get confirmedBookings => 'مؤكدة';

  @override
  String get openInquiries => 'الاستفسارات المفتوحة';

  @override
  String get bookingsThisMonth => 'حجوزات هذا الشهر';

  @override
  String get revenue => 'الإيرادات';

  @override
  String get recentBookings => 'أحدث الحجوزات';

  @override
  String get recentPackages => 'أحدث الباقات';

  @override
  String get recentInquiries => 'أحدث الاستفسارات';

  @override
  String get noRecentBookings => 'لا توجد حجوزات حديثة';

  @override
  String get noRecentPackages => 'لا توجد باقات حديثة';

  @override
  String get noRecentInquiries => 'لا توجد استفسارات حديثة';

  @override
  String get allBookings => 'كل الحجوزات';

  @override
  String get inquiries => 'الاستفسارات';

  @override
  String get campaigns => 'الحملات';

  @override
  String get reports => 'التقارير';

  @override
  String get performance => 'الأداء';

  @override
  String get notifications => 'الإشعارات';

  @override
  String get noPackages => 'لا توجد باقات';

  @override
  String get packageDetails => 'تفاصيل الباقة';

  @override
  String get package => 'الباقة';

  @override
  String daysNights(int days, int nights) {
    return '$days أيام / $nights ليالٍ';
  }

  @override
  String seatsLeft(int count) {
    return '$count مقاعد متبقية';
  }

  @override
  String rejectionReason(String reason) {
    return 'مرفوضة: $reason';
  }

  @override
  String get tripDetails => 'تفاصيل الرحلة';

  @override
  String get destination => 'الوجهة';

  @override
  String get duration => 'المدة';

  @override
  String get departureDate => 'المغادرة';

  @override
  String get returnDate => 'العودة';

  @override
  String get price => 'السعر';

  @override
  String get seats => 'المقاعد';

  @override
  String get seatsAvailable => 'المقاعد المتاحة';

  @override
  String get seatsBooked => 'المحجوزة';

  @override
  String get seatsRemaining => 'المتبقية';

  @override
  String get pricingTiers => 'شرائح الأسعار';

  @override
  String travelersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count مسافر',
      few: '$count مسافرين',
      two: 'مسافران',
      one: 'مسافر واحد',
    );
    return '$_temp0';
  }

  @override
  String get inclusions => 'يشمل';

  @override
  String get contract => 'العقد';

  @override
  String get noBookings => 'لا توجد حجوزات';

  @override
  String get bookingDetails => 'تفاصيل الحجز';

  @override
  String get booking => 'الحجز';

  @override
  String get travelers => 'المسافرون';

  @override
  String get passport => 'جواز السفر';

  @override
  String get contractSigned => 'توقيع العقد';

  @override
  String get customer => 'العميل';

  @override
  String get noInquiries => 'لا توجد استفسارات';

  @override
  String get markContacted => 'تم التواصل';

  @override
  String get markedContacted => 'تم وضع علامة \"تم التواصل\"';

  @override
  String closeReason(String reason) {
    return 'سبب الإغلاق: $reason';
  }

  @override
  String get noCampaigns => 'لا توجد حملات بعد';

  @override
  String get campaignDetails => 'تفاصيل الحملة';

  @override
  String get totalCampaigns => 'الإجمالي';

  @override
  String get activeCampaigns => 'النشطة';

  @override
  String get commissionSpent => 'العمولة المصروفة';

  @override
  String budgetSpentOf(String spent, String max) {
    return 'تم صرف $spent من $max';
  }

  @override
  String invitationsAccepted(int accepted, int total) {
    return '$accepted/$total مقبولة';
  }

  @override
  String endsOn(String date) {
    return 'ينتهي $date';
  }

  @override
  String get endsAt => 'تاريخ الانتهاء';

  @override
  String get trip => 'الرحلة';

  @override
  String get maxBudget => 'الحد الأقصى لميزانية العمولة';

  @override
  String get budgetSpent => 'الميزانية المصروفة';

  @override
  String get influencerReserved => 'محجوز للمؤثرين';

  @override
  String get openToAffiliates => 'مفتوحة للمسوقين';

  @override
  String get invitations => 'الدعوات';

  @override
  String get noInvitations => 'لا توجد دعوات بعد';

  @override
  String conversionsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count تحويلات',
      one: 'تحويل واحد',
    );
    return '$_temp0';
  }

  @override
  String get noNotifications => 'لا توجد إشعارات';

  @override
  String get markAllRead => 'تحديد الكل كمقروء';

  @override
  String get wallet => 'المحفظة';

  @override
  String get payouts => 'المدفوعات';

  @override
  String get salesReport => 'تقرير المبيعات';

  @override
  String get balance => 'الرصيد';

  @override
  String get pendingBalance => 'الرصيد المعلق';

  @override
  String get walletFrozen => 'هذه المحفظة مجمدة. تواصل مع الدعم.';

  @override
  String get walletUnavailable => 'تُنشأ محفظتك بعد إضافة أول باقة.';

  @override
  String get withdrawalRequests => 'طلبات السحب';

  @override
  String get transactions => 'المعاملات';

  @override
  String get noTransactions => 'لا توجد معاملات بعد';

  @override
  String commissionRate(String rate) {
    return 'عمولة المنصة: $rate';
  }

  @override
  String get noRevenue => 'لا توجد حجوزات مكتملة في هذه الفترة';

  @override
  String get gross => 'الإجمالي';

  @override
  String get commission => 'العمولة';

  @override
  String get netRevenue => 'صافي الإيرادات';

  @override
  String get net => 'الصافي';

  @override
  String get completedBookings => 'الحجوزات المكتملة';

  @override
  String get monthlyBreakdown => 'التفصيل الشهري';

  @override
  String bookingsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count حجوزات',
      one: 'حجز واحد',
    );
    return '$_temp0';
  }

  @override
  String get noPayouts => 'لا توجد مدفوعات بعد';

  @override
  String get payoutsHint => 'صافي المدفوعات شهريًا من الحجوزات المكتملة.';

  @override
  String get noSales => 'لا توجد حجوزات في هذه الفترة';

  @override
  String get noCompletedRevenue =>
      'لا توجد إيرادات من حجوزات مكتملة في هذه الفترة.';

  @override
  String dailyRevenue(String currency) {
    return 'الإيرادات اليومية ($currency)';
  }

  @override
  String get byStatus => 'حسب الحالة';

  @override
  String get bookingsOverTime => 'الحجوزات عبر الزمن';

  @override
  String get topPackages => 'أفضل الباقات';

  @override
  String get cancellationRate => 'نسبة الإلغاء';

  @override
  String get avgResponseTime => 'متوسط وقت الاستجابة';

  @override
  String minutesShort(int count) {
    return '$count د';
  }

  @override
  String get avgBookingValue => 'متوسط قيمة الحجز';

  @override
  String get packagePerformance => 'أداء الباقات';

  @override
  String get licenseNumber => 'رقم الترخيص';

  @override
  String get memberSince => 'عضو منذ';

  @override
  String get bankAccounts => 'الحسابات البنكية';

  @override
  String get language => 'اللغة';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get noBankAccounts => 'لا توجد حسابات بنكية بعد';

  @override
  String get primary => 'أساسي';

  @override
  String get accountHolder => 'صاحب الحساب';

  @override
  String get iban => 'الآيبان';

  @override
  String get swift => 'سويفت';

  @override
  String get branch => 'الفرع';

  @override
  String get statusPendingDocuments => 'بانتظار المستندات';

  @override
  String get statusConfirmed => 'مؤكد';

  @override
  String get statusCompleted => 'مكتمل';

  @override
  String get statusCancelled => 'ملغى';

  @override
  String get statusNoShow => 'لم يحضر';

  @override
  String get statusDraft => 'مسودة';

  @override
  String get statusPendingReview => 'قيد المراجعة';

  @override
  String get statusActive => 'نشط';

  @override
  String get statusInactive => 'غير نشط';

  @override
  String get statusSoldOut => 'نفدت';

  @override
  String get statusExpired => 'منتهية';

  @override
  String get statusWithdrawn => 'مسحوبة';

  @override
  String get statusPendingAdmin => 'بانتظار الموافقة';

  @override
  String get statusAutoApproved => 'معتمدة تلقائيًا';

  @override
  String get statusPaused => 'متوقفة مؤقتًا';

  @override
  String get statusRejected => 'مرفوض';

  @override
  String get statusNew => 'جديد';

  @override
  String get statusContacted => 'تم التواصل';

  @override
  String get statusConverted => 'تم التحويل';

  @override
  String get statusClosed => 'مغلق';

  @override
  String get statusPending => 'معلق';

  @override
  String get statusVerified => 'موثق';

  @override
  String get statusSuspended => 'موقوف';

  @override
  String get statusApproved => 'مقبول';

  @override
  String get statusPaid => 'مدفوع';

  @override
  String get statusAccepted => 'مقبولة';

  @override
  String get statusDeclined => 'مرفوضة';

  @override
  String get statusCredit => 'إيداع';

  @override
  String get statusDebit => 'خصم';
}
