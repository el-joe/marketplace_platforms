// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'بوابة الشركاء';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get required => 'مطلوب';

  @override
  String get cancel => 'إلغاء';

  @override
  String get close => 'إغلاق';

  @override
  String get seeAll => 'عرض الكل';

  @override
  String get nothingHere => 'لا يوجد شيء هنا بعد.';

  @override
  String get errorGeneric => 'حدث خطأ ما. حاول مرة أخرى.';

  @override
  String get errorTimeout => 'انتهت مهلة الاتصال.';

  @override
  String get errorNetwork => 'لا يوجد اتصال بالإنترنت.';

  @override
  String get justNow => 'الآن';

  @override
  String minutesAgo(Object n) {
    return 'منذ $n د';
  }

  @override
  String hoursAgo(Object n) {
    return 'منذ $n س';
  }

  @override
  String daysAgo(Object n) {
    return 'منذ $n يوم';
  }

  @override
  String get navHome => 'الرئيسية';

  @override
  String get navOrders => 'الطلبات';

  @override
  String get navInventory => 'المخزون';

  @override
  String get navFinance => 'المالية';

  @override
  String get navProfile => 'الحساب';

  @override
  String get loginSubtitle => 'سجّل الدخول لمتابعة متجرك';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get loginFailed => 'فشل تسجيل الدخول. حاول مرة أخرى.';

  @override
  String get dashboard => 'لوحة التحكم';

  @override
  String get dashboardLoadFailed => 'تعذّر تحميل لوحة التحكم.';

  @override
  String get revenueLast7Days => 'الإيرادات — آخر 7 أيام';

  @override
  String get recentOrders => 'أحدث الطلبات';

  @override
  String get noRecentOrders => 'لا توجد طلبات حديثة.';

  @override
  String get todaysRevenue => 'إيرادات اليوم';

  @override
  String get pendingOrders => 'طلبات معلّقة';

  @override
  String get activeListings => 'منتجات نشطة';

  @override
  String get lowStock => 'مخزون منخفض';

  @override
  String get openReturns => 'مرتجعات مفتوحة';

  @override
  String get pendingPayout => 'دفعات معلّقة';

  @override
  String get listings => 'المنتجات';

  @override
  String get returns => 'المرتجعات';

  @override
  String get warranty => 'الضمان';

  @override
  String get classifieds => 'الإعلانات المبوبة';

  @override
  String get performance => 'الأداء';

  @override
  String get warehouses => 'المستودعات';

  @override
  String get noRevenueData => 'لا توجد بيانات إيرادات بعد.';

  @override
  String get performance30Days => 'الأداء (30 يومًا)';

  @override
  String get onTimeShipRate => 'نسبة الشحن في الموعد';

  @override
  String get cancellationRate => 'نسبة الإلغاء';

  @override
  String get averageRating => 'متوسط التقييم';

  @override
  String get slaBreaches => 'مخالفات اتفاقية الخدمة';

  @override
  String get statusPlaced => 'تم الطلب';

  @override
  String get statusConfirmed => 'مؤكد';

  @override
  String get statusProcessing => 'قيد التجهيز';

  @override
  String get statusShipped => 'تم الشحن';

  @override
  String get statusDelivered => 'تم التوصيل';

  @override
  String get statusCompleted => 'مكتمل';

  @override
  String get statusApproved => 'معتمد';

  @override
  String get statusReceived => 'مستلم';

  @override
  String get statusResolved => 'تم الحل';

  @override
  String get statusActive => 'نشط';

  @override
  String get statusInStock => 'متوفر';

  @override
  String get statusPaid => 'مدفوع';

  @override
  String get statusCancelled => 'ملغي';

  @override
  String get statusRejected => 'مرفوض';

  @override
  String get statusFailed => 'فشل';

  @override
  String get statusDeclined => 'مرفوض';

  @override
  String get statusExpired => 'منتهي';

  @override
  String get statusReturned => 'مُرتجع';

  @override
  String get statusRefunded => 'مُسترد';

  @override
  String get statusReturnRequested => 'طُلب الإرجاع';

  @override
  String get statusPending => 'معلّق';

  @override
  String get statusRequested => 'مطلوب';

  @override
  String get statusAwaitingPickup => 'بانتظار الاستلام';

  @override
  String get statusInTransit => 'قيد النقل';

  @override
  String get statusSubmitted => 'مُرسَل';

  @override
  String get statusUnderReview => 'قيد المراجعة';

  @override
  String get statusProcessingPayout => 'جارٍ صرف الدفعة';

  @override
  String get statusDraft => 'مسودة';

  @override
  String get statusInactive => 'غير نشط';

  @override
  String get statusPaused => 'متوقف مؤقتًا';

  @override
  String get statusOutOfStock => 'نفد المخزون';

  @override
  String get statusScheduled => 'مجدول';

  @override
  String get statusOpen => 'مفتوح';

  @override
  String get statusClosed => 'مغلق';

  @override
  String get statusSold => 'مُباع';

  @override
  String get statusArchived => 'مؤرشف';

  @override
  String get statusOnHold => 'معلّق مؤقتًا';

  @override
  String get statusReadyToShip => 'جاهز للشحن';

  @override
  String get statusPickedUp => 'تم الاستلام من البائع';

  @override
  String get statusOutForDelivery => 'خرج للتوصيل';

  @override
  String get statusVerified => 'موثّق';

  @override
  String get statusUnverified => 'غير موثّق';

  @override
  String get statusPendingReview => 'بانتظار المراجعة';

  @override
  String get statusPartiallyShipped => 'شُحن جزئيًا';

  @override
  String get statusDeleted => 'محذوف';

  @override
  String get statusLowStock => 'مخزون منخفض';

  @override
  String get statusSent => 'مُرسل';

  @override
  String get statusInspected => 'تم الفحص';

  @override
  String get statusReplaced => 'تم الاستبدال';

  @override
  String get statusRepaired => 'تم الإصلاح';

  @override
  String get statusCredit => 'دائن';

  @override
  String get statusPacked => 'تم التغليف';

  @override
  String get statusDebit => 'مدين';

  @override
  String get profileLoadFailed => 'تعذّر تحميل الملف الشخصي.';

  @override
  String get business => 'النشاط التجاري';

  @override
  String get businessName => 'اسم النشاط';

  @override
  String get businessType => 'نوع النشاط';

  @override
  String get registrationNumber => 'رقم السجل';

  @override
  String get taxId => 'الرقم الضريبي';

  @override
  String get status => 'الحالة';

  @override
  String get partnerSince => 'شريك منذ';

  @override
  String yearsCount(Object n) {
    return '$n سنوات';
  }

  @override
  String monthsCount(Object n) {
    return '$n أشهر';
  }

  @override
  String get documents => 'المستندات';

  @override
  String get logout => 'تسجيل الخروج';

  @override
  String get language => 'اللغة';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get storeQrCode => 'رمز QR للمتجر';

  @override
  String get storeQrHint => 'شارك رمز QR لمتجرك مع العملاء.';

  @override
  String get copyStoreLink => 'نسخ رابط المتجر';

  @override
  String get linkCopied => 'تم نسخ الرابط';

  @override
  String get documentsLoadFailed => 'تعذّر تحميل المستندات.';

  @override
  String get noDocuments => 'لا توجد مستندات مسجّلة.';

  @override
  String expiresOn(Object date) {
    return 'تنتهي في: $date';
  }

  @override
  String get financeSummaryLoadFailed => 'تعذّر تحميل الملخص المالي.';

  @override
  String get payoutOnHold => 'الدفعات موقوفة';

  @override
  String nextPayout(Object date, Object schedule) {
    return 'الدفعة القادمة: $date ($schedule)';
  }

  @override
  String lastPayout(Object date) {
    return 'آخر دفعة: $date';
  }

  @override
  String get totalGmv => 'إجمالي المبيعات';

  @override
  String get commissionPaid => 'العمولة المدفوعة';

  @override
  String get details => 'التفاصيل';

  @override
  String get payouts => 'الدفعات';

  @override
  String get transactions => 'المعاملات';

  @override
  String get ledger => 'دفتر الحسابات';

  @override
  String get commissionRates => 'نسب العمولة';

  @override
  String get salesReport => 'تقرير المبيعات';

  @override
  String get bankAccounts => 'الحسابات البنكية';

  @override
  String get payoutsLoadFailed => 'تعذّر تحميل الدفعات.';

  @override
  String get noPayouts => 'لا توجد دفعات بعد.';

  @override
  String get payout => 'الدفعة';

  @override
  String get payoutLoadFailed => 'تعذّر تحميل الدفعة.';

  @override
  String referenceValue(Object ref) {
    return 'المرجع: $ref';
  }

  @override
  String failedReason(Object reason) {
    return 'فشل: $reason';
  }

  @override
  String get deductions => 'الخصومات';

  @override
  String get commission => 'العمولة';

  @override
  String get refunds => 'المبالغ المستردة';

  @override
  String get chargebacks => 'المبالغ المعكوسة';

  @override
  String get storageFees => 'رسوم التخزين';

  @override
  String get adFees => 'رسوم الإعلانات';

  @override
  String get otherAdjustments => 'تسويات أخرى';

  @override
  String get grossSales => 'إجمالي المبيعات';

  @override
  String get netAmount => 'صافي المبلغ';

  @override
  String get bankAccount => 'الحساب البنكي';

  @override
  String get subOrders => 'الطلبات الفرعية';

  @override
  String subOrderNumber(Object id) {
    return 'طلب فرعي #$id';
  }

  @override
  String get transactionsLoadFailed => 'تعذّر تحميل المعاملات.';

  @override
  String get noTransactions => 'لا توجد معاملات بعد.';

  @override
  String get ledgerLoadFailed => 'تعذّر تحميل دفتر الحسابات.';

  @override
  String get noLedgerEntries => 'لا توجد قيود.';

  @override
  String get commissionRatesLoadFailed => 'تعذّر تحميل نسب العمولة.';

  @override
  String get noCommissionRules => 'لا توجد قواعد عمولة مُعدّة.';

  @override
  String get allCategories => 'كل الفئات';

  @override
  String scopeValue(Object scope) {
    return 'النطاق: $scope';
  }

  @override
  String get salesReportLoadFailed => 'تعذّر تحميل تقرير المبيعات.';

  @override
  String get shippingChargedToCustomers => 'الشحن المحصّل من العملاء';

  @override
  String get platformSubsidy => 'دعم المنصة';

  @override
  String get yourShippingContribution => 'مساهمتك في الشحن';

  @override
  String get shipments => 'الشحنات';

  @override
  String get noShipmentsInPeriod => 'لا توجد شحنات في هذه الفترة.';

  @override
  String yourContribution(Object amount) {
    return 'مساهمتك: $amount';
  }

  @override
  String get bankAccountsLoadFailed => 'تعذّر تحميل الحسابات البنكية.';

  @override
  String get noBankAccounts => 'لا توجد حسابات بنكية مسجّلة.';

  @override
  String statusValue(Object status) {
    return 'الحالة: $status';
  }

  @override
  String get searchSubOrder => 'ابحث برقم الطلب الفرعي';

  @override
  String get allStatuses => 'كل الحالات';

  @override
  String get issuesOnly => 'المشكلات فقط';

  @override
  String get ordersLoadFailed => 'تعذّر تحميل الطلبات.';

  @override
  String get noOrdersFound => 'لا توجد طلبات.';

  @override
  String itemsCity(Object count, Object city) {
    return '$count منتج · $city';
  }

  @override
  String get slaBreached => 'تجاوز مهلة الخدمة';

  @override
  String get orderLoadFailed => 'تعذّر تحميل الطلب.';

  @override
  String orderNumber(Object number) {
    return 'طلب #$number';
  }

  @override
  String placedAt(Object date) {
    return 'تاريخ الطلب: $date';
  }

  @override
  String trackingValue(Object number, Object carrier) {
    return 'التتبع: $number ($carrier)';
  }

  @override
  String get customer => 'العميل';

  @override
  String itemsCount(Object count) {
    return 'المنتجات ($count)';
  }

  @override
  String get item => 'منتج';

  @override
  String qtySku(Object qty, Object sku) {
    return 'الكمية $qty · SKU $sku';
  }

  @override
  String get financials => 'البيانات المالية';

  @override
  String get subtotal => 'المجموع الفرعي';

  @override
  String get shipping => 'الشحن';

  @override
  String get tax => 'الضريبة';

  @override
  String get platformCommission => 'عمولة المنصة';

  @override
  String get gatewayFee => 'رسوم بوابة الدفع';

  @override
  String get yourPayout => 'مستحقاتك';

  @override
  String get tracking => 'التتبع';

  @override
  String get returnsLoadFailed => 'تعذّر تحميل المرتجعات.';

  @override
  String get noReturnRequests => 'لا توجد طلبات إرجاع.';

  @override
  String get returnLoadFailed => 'تعذّر تحميل طلب الإرجاع.';

  @override
  String orderLabel(Object number) {
    return 'الطلب $number';
  }

  @override
  String reasonValue(Object reason) {
    return 'السبب: $reason';
  }

  @override
  String typeValue(Object type) {
    return 'النوع: $type';
  }

  @override
  String get items => 'المنتجات';

  @override
  String conditionRestock(Object condition, Object restock) {
    return 'الحالة: $condition · إعادة التخزين: $restock';
  }

  @override
  String get conversation => 'المحادثة';

  @override
  String get message => 'رسالة';

  @override
  String get warrantyClaims => 'مطالبات الضمان';

  @override
  String get warrantyClaimsLoadFailed => 'تعذّر تحميل مطالبات الضمان.';

  @override
  String get noWarrantyClaims => 'لا توجد مطالبات ضمان.';

  @override
  String get warrantyClaim => 'مطالبة ضمان';

  @override
  String get claimLoadFailed => 'تعذّر تحميل المطالبة.';

  @override
  String customerValue(Object name) {
    return 'العميل: $name';
  }

  @override
  String issueValue(Object issue) {
    return 'المشكلة: $issue';
  }

  @override
  String resolutionValue(Object notes) {
    return 'الحل: $notes';
  }

  @override
  String get searchListings => 'ابحث في المنتجات';

  @override
  String get listingsLoadFailed => 'تعذّر تحميل المنتجات.';

  @override
  String get noListingsFound => 'لا توجد منتجات.';

  @override
  String get listing => 'المنتج';

  @override
  String soldCount(Object count) {
    return 'تم بيع $count';
  }

  @override
  String get listingLoadFailed => 'تعذّر تحميل المنتج.';

  @override
  String skuValue(Object sku) {
    return 'SKU: $sku';
  }

  @override
  String conditionValue(Object condition) {
    return 'الحالة: $condition';
  }

  @override
  String rejectionReason(Object reason) {
    return 'سبب الرفض: $reason';
  }

  @override
  String get productQrCode => 'رمز QR للمنتج';

  @override
  String get productQrHint => 'شارك هذا المنتج مع العملاء.';

  @override
  String get copyProductLink => 'نسخ رابط المنتج';

  @override
  String get fulfillment => 'التنفيذ';

  @override
  String fulfillmentModel(Object model) {
    return 'النموذج: $model';
  }

  @override
  String vendorCoversDelivery(Object answer) {
    return 'البائع يتحمّل التوصيل: $answer';
  }

  @override
  String get yes => 'نعم';

  @override
  String get no => 'لا';

  @override
  String get lowStockOnly => 'المخزون المنخفض فقط';

  @override
  String get transfers => 'التحويلات';

  @override
  String get inventoryLoadFailed => 'تعذّر تحميل المخزون.';

  @override
  String get noInventoryRecords => 'لا توجد سجلات مخزون.';

  @override
  String itemNumber(Object id) {
    return 'منتج #$id';
  }

  @override
  String binValue(Object warehouse, Object bin) {
    return '$warehouse · الرف $bin';
  }

  @override
  String availableCount(Object count) {
    return '$count متاح';
  }

  @override
  String reservedCount(Object count) {
    return '$count محجوز';
  }

  @override
  String get stockMovements => 'حركات المخزون';

  @override
  String get movementsLoadFailed => 'تعذّر تحميل الحركات.';

  @override
  String get noStockMovements => 'لا توجد حركات مخزون مسجّلة.';

  @override
  String get inventoryTransfers => 'تحويلات المخزون';

  @override
  String get transfersLoadFailed => 'تعذّر تحميل التحويلات.';

  @override
  String get noInventoryTransfers => 'لا توجد تحويلات مخزون.';

  @override
  String get transferLoadFailed => 'تعذّر تحميل التحويل.';

  @override
  String carrierValue(Object carrier) {
    return 'شركة الشحن: $carrier';
  }

  @override
  String trackingNumberValue(Object number) {
    return 'رقم التتبع: $number';
  }

  @override
  String expectedValue(Object date) {
    return 'الوصول المتوقع: $date';
  }

  @override
  String listingNumber(Object id) {
    return 'منتج #$id';
  }

  @override
  String get warehousesLoadFailed => 'تعذّر تحميل المستودعات.';

  @override
  String get noWarehouses => 'لا توجد مستودعات مخصّصة لمتجرك.';

  @override
  String get myClassifieds => 'إعلاناتي المبوبة';

  @override
  String get classifiedsLoadFailed => 'تعذّر تحميل الإعلانات المبوبة.';

  @override
  String get noClassifieds => 'لا توجد إعلانات مبوبة.';

  @override
  String viewsInquiries(Object views, Object inquiries) {
    return '$views مشاهدة · $inquiries استفسار';
  }

  @override
  String get classified => 'إعلان مبوب';

  @override
  String get inquiries => 'الاستفسارات';

  @override
  String get classifiedLoadFailed => 'تعذّر تحميل الإعلان.';

  @override
  String categoryValue(Object name) {
    return 'الفئة: $name';
  }

  @override
  String purposeSeller(Object purpose, Object seller) {
    return 'الغرض: $purpose · البائع: $seller';
  }

  @override
  String viewsCount(Object count) {
    return '$count مشاهدة';
  }

  @override
  String inquiriesCount(Object count) {
    return '$count استفسار';
  }

  @override
  String get inquiriesLoadFailed => 'تعذّر تحميل الاستفسارات.';

  @override
  String get noInquiries => 'لا توجد استفسارات بعد.';

  @override
  String get performanceLoadFailed => 'تعذّر تحميل الأداء.';

  @override
  String daysCount(Object count) {
    return '$count يومًا';
  }

  @override
  String get storeRating => 'تقييم المتجر';

  @override
  String get totalReviews => 'إجمالي التقييمات';

  @override
  String get slaCompliance => 'الالتزام بمهلة الخدمة';

  @override
  String get returnRate => 'نسبة المرتجعات';

  @override
  String get periodComparison => 'مقارنة الفترات';

  @override
  String ordersCount(Object count) {
    return '$count طلب';
  }

  @override
  String cancelRate(Object rate) {
    return 'إلغاء $rate%';
  }

  @override
  String get viewReviews => 'عرض التقييمات';

  @override
  String get reviews => 'التقييمات';

  @override
  String get reviewsLoadFailed => 'تعذّر تحميل التقييمات.';

  @override
  String get noReviews => 'لا توجد تقييمات بعد.';

  @override
  String get notifications => 'الإشعارات';

  @override
  String get markAllRead => 'تعليم الكل كمقروء';

  @override
  String get notificationsLoadFailed => 'تعذّر تحميل الإشعارات.';

  @override
  String get noNotifications => 'لا توجد إشعارات بعد.';

  @override
  String get notification => 'إشعار';

  @override
  String get cpTitle => 'مقترحات الحملات';

  @override
  String get cpShortTitle => 'الحملات';

  @override
  String get cpNewProposal => 'اقترح حملة';

  @override
  String get cpEditProposal => 'تعديل المقترح';

  @override
  String get cpIntro =>
      'اقترح حملتك الخاصة على ناوي: اختر المنتجات والأسعار والتواريخ والرسوم التي تعرضها وهل تحتاج بانر. ستراجع ناوي المقترح وترد عليك هنا.';

  @override
  String get cpNone => 'لا توجد مقترحات بعد.';

  @override
  String get cpAll => 'الكل';

  @override
  String get cpLoadFailed => 'تعذّر تحميل المقترحات.';

  @override
  String get cpRetry => 'إعادة المحاولة';

  @override
  String get cpStepType => 'النوع والتواريخ';

  @override
  String get cpStepProducts => 'المنتجات والأسعار';

  @override
  String get cpStepFee => 'الرسوم والبانر';

  @override
  String get cpStepReview => 'المراجعة';

  @override
  String get cpNext => 'التالي';

  @override
  String get cpBack => 'رجوع';

  @override
  String get cpSaveDraft => 'حفظ كمسودة';

  @override
  String get cpSubmit => 'إرسال إلى ناوي';

  @override
  String get cpResubmit => 'تعديل وإعادة الإرسال';

  @override
  String get cpWithdraw => 'سحب المقترح';

  @override
  String get cpWithdrawConfirm =>
      'هل تريد سحب هذا المقترح؟ ستتوقف ناوي عن مراجعته.';

  @override
  String get cpCancel => 'إلغاء';

  @override
  String get cpFieldTitle => 'عنوان الحملة';

  @override
  String get cpFieldType => 'نوع الحملة';

  @override
  String get cpFieldStart => 'تاريخ البدء';

  @override
  String get cpFieldDays => 'المدة (أيام)';

  @override
  String cpDaysShort(Object n) {
    return '$n يوم';
  }

  @override
  String get cpFieldProducts => 'المنتجات';

  @override
  String get cpFieldProduct => 'المنتج';

  @override
  String get cpFieldDiscountType => 'الخصم';

  @override
  String get cpFieldDiscountValue => 'القيمة';

  @override
  String get cpFieldMaxQty => 'أقصى كمية';

  @override
  String get cpAddProduct => 'إضافة منتج';

  @override
  String get cpRemove => 'حذف';

  @override
  String get cpNoListings => 'لا توجد لديك منتجات نشطة في هذه الدولة.';

  @override
  String get cpQuantityOfferIntro =>
      'المنتجات التي لديها عرض كمية (اشترِ أكثر ووفّر أكثر) تنضم بعرضها تلقائيًا.';

  @override
  String get cpFieldFeeModel => 'الرسوم التي تعرضها';

  @override
  String get cpFeeFixed => 'مبلغ ثابت';

  @override
  String get cpFeePercentOfSales => 'نسبة من مبيعات الحملة بعد الخصم';

  @override
  String get cpFeeBoth => 'الاثنان معًا';

  @override
  String get cpFieldFeeFixed => 'المبلغ الثابت';

  @override
  String get cpFieldFeePercent => 'النسبة من المبيعات';

  @override
  String get cpFieldNeedsBanner => 'أحتاج بانر لهذه الحملة';

  @override
  String get cpFieldBannerPricing => 'طريقة تسعير البانر';

  @override
  String get cpFieldBannerPeriod => 'مدة البانر';

  @override
  String get cpFieldBannerSlot => 'مكان الظهور';

  @override
  String get cpFieldBannerPlacement => 'ملاحظات مكان الظهور';

  @override
  String get cpFieldNotes => 'ملاحظات لناوي';

  @override
  String get cpRequired => 'مطلوب';

  @override
  String get cpPickStart => 'اختر تاريخ بدء في المستقبل';

  @override
  String get cpCampaignTypePriceDiscount => 'خصم على السعر';

  @override
  String get cpCampaignTypeQuantityBundle => 'اشترِ أكثر ووفّر أكثر';

  @override
  String get cpCampaignTypeBoth => 'الاثنان معًا';

  @override
  String get cpTypePriceDiscount => 'يقدّم البائع سعرًا مخفّضًا للحملة.';

  @override
  String get cpTypeQuantityBundle =>
      'تنضم المنتجات التي لديها عروض كمية تلقائيًا.';

  @override
  String get cpTypeBoth => 'سعر الحملة ثم عرض الكمية عليه.';

  @override
  String get cpBannerPricingFixedDaily => 'ثابت يومي';

  @override
  String get cpBannerPricingFixedWeekly => 'ثابت أسبوعي';

  @override
  String get cpBannerPricingFixedMonthly => 'ثابت شهري';

  @override
  String get cpBannerPricingCpm => 'CPM (لكل 1000 ظهور)';

  @override
  String get cpBannerPricingCpc => 'CPC (لكل نقرة)';

  @override
  String get cpBannerPeriodWeekly => 'أسبوعي';

  @override
  String get cpBannerPeriodMonthly => 'شهري';

  @override
  String get cpBannerPeriodCampaign => 'طوال الحملة';

  @override
  String get cpStatusDraft => 'مسودة';

  @override
  String get cpStatusSubmitted => 'مُرسَل';

  @override
  String get cpStatusUnderReview => 'قيد المراجعة';

  @override
  String get cpStatusChangesRequested => 'مطلوب تعديلات';

  @override
  String get cpStatusAccepted => 'مقبول';

  @override
  String get cpStatusRejected => 'مرفوض';

  @override
  String get cpStatusWithdrawn => 'مسحوب';

  @override
  String get cpMessages => 'المحادثة';

  @override
  String get cpReply => 'رد';

  @override
  String get cpSend => 'إرسال';

  @override
  String get cpNawy => 'ناوي';

  @override
  String get cpYou => 'أنت';

  @override
  String get cpNoMessages => 'لا توجد رسائل بعد.';

  @override
  String get cpAdminReply => 'رد ناوي';

  @override
  String get cpCampaignCreated => 'الحملة التي أُنشئت من هذا المقترح';

  @override
  String get cpFees => 'الرسوم';

  @override
  String get cpFeeKindFixed => 'رسوم ثابتة';

  @override
  String get cpFeeKindPercent => 'نسبة من المبيعات';

  @override
  String get cpFeeStatusPending => 'معلّقة (الكشف القادم)';

  @override
  String get cpFeeStatusPaid => 'مدفوعة';

  @override
  String get cpFeeStatusVoided => 'ملغاة';

  @override
  String get cpCreatedAt => 'تاريخ الإنشاء';

  @override
  String cpItemsCount(Object n) {
    return '$n منتج';
  }

  @override
  String get cpSaved => 'تم حفظ المقترح.';

  @override
  String get cpSubmitted => 'تم إرسال المقترح إلى ناوي.';

  @override
  String get cpWithdrawn => 'تم سحب المقترح.';

  @override
  String get cpMessageSent => 'تم إرسال الرسالة.';

  @override
  String get cpGenericError => 'حدث خطأ ما. حاول مرة أخرى.';
}
