// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'بوابة شركة الشحن';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get delete => 'حذف';

  @override
  String get required => 'مطلوب';

  @override
  String get minChars8 => '8 أحرف على الأقل';

  @override
  String get unassigned => 'غير معيّن';

  @override
  String get all => 'الكل';

  @override
  String get somethingWentWrong => 'حدث خطأ ما.';

  @override
  String get errorGeneric => 'حدث خطأ ما. يرجى المحاولة مرة أخرى.';

  @override
  String get errorTimeout => 'انتهت مهلة الاتصال.';

  @override
  String get errorNetwork => 'لا يوجد اتصال بالإنترنت.';

  @override
  String get noPermission => 'ليس لديك صلاحية للوصول إلى هذه الصفحة.';

  @override
  String get language => 'اللغة';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get justNow => 'الآن';

  @override
  String minutesAgo(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count دقيقة',
      few: 'منذ $count دقائق',
      two: 'منذ دقيقتين',
      one: 'منذ دقيقة',
    );
    return '$_temp0';
  }

  @override
  String hoursAgo(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count ساعة',
      few: 'منذ $count ساعات',
      two: 'منذ ساعتين',
      one: 'منذ ساعة',
    );
    return '$_temp0';
  }

  @override
  String daysAgo(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'منذ $count يوماً',
      few: 'منذ $count أيام',
      two: 'منذ يومين',
      one: 'منذ يوم',
    );
    return '$_temp0';
  }

  @override
  String get navHome => 'الرئيسية';

  @override
  String get navAgents => 'المندوبون';

  @override
  String get navOrders => 'الطلبات';

  @override
  String get navReports => 'التقارير';

  @override
  String get navAlerts => 'التنبيهات';

  @override
  String get loginSubtitle => 'سجّل الدخول لإدارة عمليات التوصيل';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get invalidCredentials => 'بيانات الدخول غير صحيحة.';

  @override
  String get loginFailed => 'تعذّر تسجيل الدخول. يرجى المحاولة مرة أخرى.';

  @override
  String get dashboardTitle => 'لوحة التحكم';

  @override
  String get dashboardLoadFailed => 'تعذّر تحميل لوحة التحكم.';

  @override
  String get statTotal => 'الإجمالي';

  @override
  String get statOnShift => 'في المناوبة';

  @override
  String get statAvailable => 'متاحون';

  @override
  String get todaysAssignments => 'مهام اليوم';

  @override
  String get statCompleted => 'مكتملة';

  @override
  String get statInTransit => 'قيد النقل';

  @override
  String get statFailed => 'فاشلة';

  @override
  String get statDelivered => 'تم تسليمها';

  @override
  String get quickActions => 'إجراءات سريعة';

  @override
  String get recentAssignments => 'أحدث المهام';

  @override
  String get noRecentAssignments => 'لا توجد مهام حديثة.';

  @override
  String get unassignedShipments => 'الشحنات غير المعيّنة';

  @override
  String get manageAgents => 'إدارة المندوبين';

  @override
  String get supervisors => 'المشرفون';

  @override
  String get agentDetails => 'تفاصيل المندوب';

  @override
  String get agentLoadFailed => 'تعذّر تحميل بيانات المندوب.';

  @override
  String get editAgentTooltip => 'تعديل';

  @override
  String deliveriesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count عملية توصيل',
      few: '$count عمليات توصيل',
      two: 'عمليتا توصيل',
      one: 'عملية توصيل واحدة',
      zero: 'لا توجد عمليات توصيل',
    );
    return '$_temp0';
  }

  @override
  String get zone => 'المنطقة';

  @override
  String get changeZone => 'تغيير المنطقة';

  @override
  String get emergencyContact => 'جهة اتصال الطوارئ';

  @override
  String get resetPassword => 'إعادة تعيين كلمة المرور';

  @override
  String get activateAgent => 'تفعيل المندوب';

  @override
  String get suspendAgent => 'إيقاف المندوب';

  @override
  String get newPasswordMin8 => 'كلمة المرور الجديدة (8 أحرف على الأقل)';

  @override
  String get passwordResetDone => 'تمت إعادة تعيين كلمة المرور.';

  @override
  String get reset => 'إعادة تعيين';

  @override
  String get zonesLoadFailed => 'تعذّر تحميل المناطق.';

  @override
  String get atCapacity => 'بلغت الحد الأقصى';

  @override
  String get editAgent => 'تعديل المندوب';

  @override
  String get newAgent => 'مندوب جديد';

  @override
  String get agentSaveFailed => 'تعذّر حفظ بيانات المندوب.';

  @override
  String get name => 'الاسم';

  @override
  String get phone => 'الهاتف';

  @override
  String get newPasswordOptional => 'كلمة المرور الجديدة (اختياري)';

  @override
  String get vehicleType => 'نوع المركبة';

  @override
  String get vehiclePlateOptional => 'رقم لوحة المركبة (اختياري)';

  @override
  String get zoneOptional => 'المنطقة (اختياري)';

  @override
  String get nationalIdOptional => 'رقم الهوية الوطنية (اختياري)';

  @override
  String get emergencyNameOptional => 'اسم جهة اتصال الطوارئ (اختياري)';

  @override
  String get emergencyPhoneOptional => 'هاتف جهة اتصال الطوارئ (اختياري)';

  @override
  String get saveChanges => 'حفظ التغييرات';

  @override
  String get createAgent => 'إنشاء مندوب';

  @override
  String get addAgent => 'إضافة مندوب';

  @override
  String get searchAgentsHint => 'ابحث بالاسم أو البريد الإلكتروني';

  @override
  String get agentsLoadFailed => 'تعذّر تحميل المندوبين.';

  @override
  String get noAgentsFound => 'لم يتم العثور على مندوبين.';

  @override
  String zoneLabel(String name) {
    return 'المنطقة: $name';
  }

  @override
  String get vehicleMotorcycle => 'دراجة نارية';

  @override
  String get vehicleCar => 'سيارة';

  @override
  String get vehicleVan => 'شاحنة صغيرة';

  @override
  String get vehicleBicycle => 'دراجة هوائية';

  @override
  String get assignmentDetails => 'تفاصيل المهمة';

  @override
  String get assignmentLoadFailed => 'تعذّر تحميل المهمة.';

  @override
  String trackingLabel(String number) {
    return 'رقم التتبع: $number';
  }

  @override
  String get agent => 'المندوب';

  @override
  String get timeline => 'المسار الزمني';

  @override
  String get timelineAssigned => 'تم التعيين';

  @override
  String get timelineAccepted => 'تم القبول';

  @override
  String get timelinePickedUp => 'تم الاستلام';

  @override
  String get timelineDelivered => 'تم التسليم';

  @override
  String get trackingEvents => 'أحداث التتبع';

  @override
  String codCollected(String amount) {
    return 'المبلغ المحصّل عند الاستلام: $amount';
  }

  @override
  String deliveryOtp(String otp) {
    return 'رمز التسليم: $otp';
  }

  @override
  String get reassignAgent => 'إعادة تعيين المندوب';

  @override
  String get noOtherAgents => 'لا يوجد مندوبون نشطون آخرون.';

  @override
  String get newAgentLabel => 'المندوب الجديد';

  @override
  String get assignmentReassigned => 'تمت إعادة تعيين المهمة.';

  @override
  String get reassignFailed => 'تعذّرت إعادة التعيين.';

  @override
  String get reassign => 'إعادة تعيين';

  @override
  String get ordersLoadFailed => 'تعذّر تحميل الطلبات.';

  @override
  String get noAssignmentsFound => 'لم يتم العثور على مهام.';

  @override
  String get unassignedLoadFailed => 'تعذّر تحميل الشحنات غير المعيّنة.';

  @override
  String get noUnassignedShipments => 'لا توجد شحنات غير معيّنة.';

  @override
  String get assign => 'تعيين';

  @override
  String assignShipment(String number) {
    return 'تعيين $number';
  }

  @override
  String get assignFailed => 'تعذّر تعيين الشحنة.';

  @override
  String get noActiveAgents => 'لا يوجد مندوبون نشطون.';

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
  String get tabOrders => 'الطلبات';

  @override
  String get tabEarnings => 'الأرباح';

  @override
  String get tabPayouts => 'المدفوعات';

  @override
  String get tabCodSettlements => 'تسويات الدفع عند الاستلام';

  @override
  String get tabPerformance => 'الأداء';

  @override
  String get tabClaims => 'المطالبات';

  @override
  String get claimDetails => 'تفاصيل المطالبة';

  @override
  String get claimLoadFailed => 'تعذّر تحميل المطالبة.';

  @override
  String claimTypeLabel(String type) {
    return 'النوع: $type';
  }

  @override
  String agentLabel(String name) {
    return 'المندوب: $name';
  }

  @override
  String createdLabel(String date) {
    return 'تاريخ الإنشاء: $date';
  }

  @override
  String get amounts => 'المبالغ';

  @override
  String claimedLabel(String amount) {
    return 'المبلغ المطالب به: $amount';
  }

  @override
  String compensatedLabel(String amount) {
    return 'مبلغ التعويض: $amount';
  }

  @override
  String get description => 'الوصف';

  @override
  String get resolution => 'قرار المعالجة';

  @override
  String resolvedLabel(String date) {
    return 'تاريخ المعالجة: $date';
  }

  @override
  String get claimsLoadFailed => 'تعذّر تحميل المطالبات.';

  @override
  String get noClaimsFound => 'لم يتم العثور على مطالبات.';

  @override
  String get codReportLoadFailed =>
      'تعذّر تحميل تقرير تسويات الدفع عند الاستلام.';

  @override
  String get pendingCash => 'نقد معلّق';

  @override
  String get settledMonth => 'المسوّى (هذا الشهر)';

  @override
  String get disputed => 'متنازع عليها';

  @override
  String get discrepancies => 'الفروقات';

  @override
  String get noCodSettlements => 'لا توجد تسويات للدفع عند الاستلام.';

  @override
  String get colAgent => 'المندوب';

  @override
  String get colPeriod => 'الفترة';

  @override
  String get colCollected => 'المحصّل';

  @override
  String get colNetToRemit => 'الصافي المستحق للتوريد';

  @override
  String get colStatus => 'الحالة';

  @override
  String get earningsLoadFailed => 'تعذّر تحميل تقرير الأرباح.';

  @override
  String get totalGross => 'إجمالي الأرباح';

  @override
  String get statPending => 'معلّقة';

  @override
  String get statPaid => 'مدفوعة';

  @override
  String get byAgent => 'حسب المندوب';

  @override
  String get noEarnings => 'لا توجد أرباح مسجّلة.';

  @override
  String get colBaseFee => 'الرسوم الأساسية';

  @override
  String get colCodHandling => 'رسوم التحصيل عند الاستلام';

  @override
  String get colBonus => 'المكافأة';

  @override
  String get colTip => 'الإكرامية';

  @override
  String get colDeductions => 'الخصومات';

  @override
  String get colTotal => 'الإجمالي';

  @override
  String get ordersReportLoadFailed => 'تعذّر تحميل تقرير الطلبات.';

  @override
  String get codUnremitted => 'تحصيلات غير مورّدة';

  @override
  String get shippingRevenue => 'إيرادات الشحن';

  @override
  String get noOrdersFound => 'لم يتم العثور على طلبات.';

  @override
  String get colOrder => 'الطلب';

  @override
  String get colPayment => 'طريقة الدفع';

  @override
  String get colShippingCost => 'تكلفة الشحن';

  @override
  String get payoutsLoadFailed => 'تعذّر تحميل تقرير المدفوعات.';

  @override
  String get totalNetPaid => 'صافي المبالغ المدفوعة';

  @override
  String get pendingCount => 'عدد المعلّقة';

  @override
  String get noPayouts => 'لم يتم العثور على مدفوعات.';

  @override
  String get colPayoutNumber => 'رقم الدفعة';

  @override
  String get colDeliveries => 'عمليات التوصيل';

  @override
  String get colNetAmount => 'المبلغ الصافي';

  @override
  String get performanceLoadFailed => 'تعذّر تحميل تقرير الأداء.';

  @override
  String get trendLoadFailed => 'تعذّر تحميل اتجاه التقييم.';

  @override
  String get ratingTrend => 'اتجاه التقييم';

  @override
  String get noTrendData => 'لا توجد بيانات لاتجاه التقييم بعد.';

  @override
  String get agentRatings => 'تقييمات المندوبين';

  @override
  String get noAgentRatings => 'لا توجد تقييمات للمندوبين بعد.';

  @override
  String get colAvgRating => 'متوسط التقييم';

  @override
  String get colTotalRatings => 'إجمالي التقييمات';

  @override
  String get colOnTime => 'في الموعد';

  @override
  String get onTimePct => 'نسبة التسليم في الموعد';

  @override
  String get totalClaims => 'إجمالي المطالبات';

  @override
  String get claimsApprovedPct => 'نسبة المطالبات المعتمدة';

  @override
  String percentValue(String value) {
    return '$value٪';
  }

  @override
  String get periodWeek => 'أسبوع';

  @override
  String get periodMonth => 'شهر';

  @override
  String get periodQuarter => 'ربع سنة';

  @override
  String get periodYear => 'سنة';

  @override
  String get supervisorsLoadFailed => 'تعذّر تحميل المشرفين.';

  @override
  String get noSupervisors => 'لم يتم العثور على مشرفين.';

  @override
  String get addSupervisor => 'دعوة مشرف';

  @override
  String get youTag => '(أنت)';

  @override
  String get inactiveTag => '(غير نشط)';

  @override
  String get cannotDeleteSelf => 'لا يمكنك حذف حسابك.';

  @override
  String get deleteSupervisor => 'حذف المشرف';

  @override
  String deleteSupervisorConfirm(String name) {
    return 'هل أنت متأكد من حذف $name؟';
  }

  @override
  String get supervisorDeleteFailed => 'تعذّر حذف المشرف.';

  @override
  String get selectPermission => 'اختر صلاحية واحدة على الأقل.';

  @override
  String get supervisorSaveFailed => 'تعذّر حفظ بيانات المشرف.';

  @override
  String get editSupervisor => 'تعديل المشرف';

  @override
  String get inviteSupervisor => 'دعوة مشرف';

  @override
  String get phoneOptional => 'الهاتف (اختياري)';

  @override
  String get permissions => 'الصلاحيات';

  @override
  String get active => 'نشط';

  @override
  String get permManageAgents => 'إدارة المندوبين';

  @override
  String get permViewOrders => 'عرض الطلبات';

  @override
  String get permAssignOrders => 'تعيين الطلبات';

  @override
  String get permViewReports => 'عرض التقارير';

  @override
  String get statusAssigned => 'معيّنة';

  @override
  String get statusAccepted => 'مقبولة';

  @override
  String get statusPickedUp => 'تم الاستلام';

  @override
  String get statusDelivered => 'تم التسليم';

  @override
  String get statusFailed => 'فشلت';

  @override
  String get statusCancelled => 'ملغاة';

  @override
  String get statusActive => 'نشط';

  @override
  String get statusOnShift => 'في المناوبة';

  @override
  String get statusInactive => 'غير نشط';

  @override
  String get statusSuspended => 'موقوف';

  @override
  String get statusSubmitted => 'مقدّمة';

  @override
  String get statusUnderReview => 'قيد المراجعة';

  @override
  String get statusApproved => 'معتمدة';

  @override
  String get statusCompensated => 'تم التعويض';

  @override
  String get statusRejected => 'مرفوضة';

  @override
  String get statusPending => 'معلّقة';

  @override
  String get statusPaid => 'مدفوعة';

  @override
  String get statusSettled => 'مسوّاة';

  @override
  String get statusDisputed => 'متنازع عليها';

  @override
  String get statusInTransit => 'قيد النقل';

  @override
  String get statusOutForDelivery => 'خرجت للتوصيل';

  @override
  String get statusShipped => 'تم الشحن';

  @override
  String get statusReturned => 'مرتجعة';

  @override
  String get statusCompleted => 'مكتملة';

  @override
  String get statusScheduled => 'مجدولة';

  @override
  String get statusNoShow => 'لم يحضر';

  @override
  String get statusProcessing => 'قيد المعالجة';

  @override
  String get statusCreated => 'تم الإنشاء';

  @override
  String get statusReadyToShip => 'جاهزة للشحن';

  @override
  String get statusAwaitingPickup => 'بانتظار الاستلام';

  @override
  String get claimTypeLost => 'مفقودة';

  @override
  String get claimTypeDamaged => 'تالفة';

  @override
  String get claimTypeDelayed => 'متأخرة';

  @override
  String get claimTypeWrongItem => 'منتج خاطئ';

  @override
  String get claimTypeOther => 'أخرى';

  @override
  String get paymentCod => 'الدفع عند الاستلام';

  @override
  String get paymentCard => 'بطاقة';

  @override
  String get paymentWallet => 'المحفظة';

  @override
  String get paymentCash => 'نقداً';

  @override
  String get paymentBankTransfer => 'تحويل بنكي';
}
