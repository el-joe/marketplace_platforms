// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Partner Portal';

  @override
  String get retry => 'Retry';

  @override
  String get required => 'Required';

  @override
  String get cancel => 'Cancel';

  @override
  String get close => 'Close';

  @override
  String get seeAll => 'See all';

  @override
  String get nothingHere => 'Nothing here yet.';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorTimeout => 'Connection timed out.';

  @override
  String get errorNetwork => 'No internet connection.';

  @override
  String get justNow => 'Just now';

  @override
  String minutesAgo(Object n) {
    return '${n}m ago';
  }

  @override
  String hoursAgo(Object n) {
    return '${n}h ago';
  }

  @override
  String daysAgo(Object n) {
    return '${n}d ago';
  }

  @override
  String get navHome => 'Home';

  @override
  String get navOrders => 'Orders';

  @override
  String get navInventory => 'Inventory';

  @override
  String get navFinance => 'Finance';

  @override
  String get navProfile => 'Profile';

  @override
  String get loginSubtitle => 'Sign in to monitor your store';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get signIn => 'Sign in';

  @override
  String get loginFailed => 'Login failed. Please try again.';

  @override
  String get dashboard => 'Dashboard';

  @override
  String get dashboardLoadFailed => 'Failed to load dashboard.';

  @override
  String get revenueLast7Days => 'Revenue — last 7 days';

  @override
  String get recentOrders => 'Recent orders';

  @override
  String get noRecentOrders => 'No recent orders.';

  @override
  String get todaysRevenue => 'Today\'s revenue';

  @override
  String get pendingOrders => 'Pending orders';

  @override
  String get activeListings => 'Active listings';

  @override
  String get lowStock => 'Low stock';

  @override
  String get openReturns => 'Open returns';

  @override
  String get pendingPayout => 'Pending payout';

  @override
  String get listings => 'Listings';

  @override
  String get returns => 'Returns';

  @override
  String get warranty => 'Warranty';

  @override
  String get classifieds => 'Classifieds';

  @override
  String get performance => 'Performance';

  @override
  String get warehouses => 'Warehouses';

  @override
  String get noRevenueData => 'No revenue data yet.';

  @override
  String get performance30Days => 'Performance (30 days)';

  @override
  String get onTimeShipRate => 'On-time ship rate';

  @override
  String get cancellationRate => 'Cancellation rate';

  @override
  String get averageRating => 'Average rating';

  @override
  String get slaBreaches => 'SLA breaches';

  @override
  String get statusPlaced => 'Placed';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusProcessing => 'Processing';

  @override
  String get statusShipped => 'Shipped';

  @override
  String get statusDelivered => 'Delivered';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusApproved => 'Approved';

  @override
  String get statusReceived => 'Received';

  @override
  String get statusResolved => 'Resolved';

  @override
  String get statusActive => 'Active';

  @override
  String get statusInStock => 'In stock';

  @override
  String get statusPaid => 'Paid';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusRejected => 'Rejected';

  @override
  String get statusFailed => 'Failed';

  @override
  String get statusDeclined => 'Declined';

  @override
  String get statusExpired => 'Expired';

  @override
  String get statusReturned => 'Returned';

  @override
  String get statusRefunded => 'Refunded';

  @override
  String get statusReturnRequested => 'Return requested';

  @override
  String get statusPending => 'Pending';

  @override
  String get statusRequested => 'Requested';

  @override
  String get statusAwaitingPickup => 'Awaiting pickup';

  @override
  String get statusInTransit => 'In transit';

  @override
  String get statusSubmitted => 'Submitted';

  @override
  String get statusUnderReview => 'Under review';

  @override
  String get statusProcessingPayout => 'Processing payout';

  @override
  String get statusDraft => 'Draft';

  @override
  String get statusInactive => 'Inactive';

  @override
  String get statusPaused => 'Paused';

  @override
  String get statusOutOfStock => 'Out of stock';

  @override
  String get statusScheduled => 'Scheduled';

  @override
  String get statusOpen => 'Open';

  @override
  String get statusClosed => 'Closed';

  @override
  String get statusSold => 'Sold';

  @override
  String get statusArchived => 'Archived';

  @override
  String get statusOnHold => 'On hold';

  @override
  String get statusReadyToShip => 'Ready to ship';

  @override
  String get statusPickedUp => 'Picked up';

  @override
  String get statusOutForDelivery => 'Out for delivery';

  @override
  String get statusVerified => 'Verified';

  @override
  String get statusUnverified => 'Unverified';

  @override
  String get statusPendingReview => 'Pending review';

  @override
  String get statusPartiallyShipped => 'Partially shipped';

  @override
  String get statusDeleted => 'Deleted';

  @override
  String get statusLowStock => 'Low stock';

  @override
  String get statusSent => 'Sent';

  @override
  String get statusInspected => 'Inspected';

  @override
  String get statusReplaced => 'Replaced';

  @override
  String get statusRepaired => 'Repaired';

  @override
  String get statusCredit => 'Credit';

  @override
  String get statusPacked => 'Packed';

  @override
  String get statusDebit => 'Debit';

  @override
  String get profileLoadFailed => 'Failed to load profile.';

  @override
  String get business => 'Business';

  @override
  String get businessName => 'Business name';

  @override
  String get businessType => 'Business type';

  @override
  String get registrationNumber => 'Registration #';

  @override
  String get taxId => 'Tax ID';

  @override
  String get status => 'Status';

  @override
  String get partnerSince => 'Partner since';

  @override
  String yearsCount(Object n) {
    return '$n years';
  }

  @override
  String monthsCount(Object n) {
    return '$n months';
  }

  @override
  String get documents => 'Documents';

  @override
  String get logout => 'Logout';

  @override
  String get language => 'Language';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageArabic => 'العربية';

  @override
  String get storeQrCode => 'Store QR Code';

  @override
  String get storeQrHint => 'Share your store QR code with customers.';

  @override
  String get copyStoreLink => 'Copy store link';

  @override
  String get linkCopied => 'Link copied';

  @override
  String get documentsLoadFailed => 'Failed to load documents.';

  @override
  String get noDocuments => 'No documents on file.';

  @override
  String expiresOn(Object date) {
    return 'Expires: $date';
  }

  @override
  String get financeSummaryLoadFailed => 'Failed to load finance summary.';

  @override
  String get payoutOnHold => 'Payout on hold';

  @override
  String nextPayout(Object date, Object schedule) {
    return 'Next payout: $date ($schedule)';
  }

  @override
  String lastPayout(Object date) {
    return 'Last payout: $date';
  }

  @override
  String get totalGmv => 'Total GMV';

  @override
  String get commissionPaid => 'Commission paid';

  @override
  String get details => 'Details';

  @override
  String get payouts => 'Payouts';

  @override
  String get transactions => 'Transactions';

  @override
  String get ledger => 'Ledger';

  @override
  String get commissionRates => 'Commission rates';

  @override
  String get salesReport => 'Sales report';

  @override
  String get bankAccounts => 'Bank accounts';

  @override
  String get payoutsLoadFailed => 'Failed to load payouts.';

  @override
  String get noPayouts => 'No payouts yet.';

  @override
  String get payout => 'Payout';

  @override
  String get payoutLoadFailed => 'Failed to load payout.';

  @override
  String referenceValue(Object ref) {
    return 'Ref: $ref';
  }

  @override
  String failedReason(Object reason) {
    return 'Failed: $reason';
  }

  @override
  String get deductions => 'Deductions';

  @override
  String get commission => 'Commission';

  @override
  String get refunds => 'Refunds';

  @override
  String get chargebacks => 'Chargebacks';

  @override
  String get storageFees => 'Storage fees';

  @override
  String get adFees => 'Ad fees';

  @override
  String get otherAdjustments => 'Other adjustments';

  @override
  String get grossSales => 'Gross sales';

  @override
  String get netAmount => 'Net amount';

  @override
  String get bankAccount => 'Bank account';

  @override
  String get subOrders => 'Sub-orders';

  @override
  String subOrderNumber(Object id) {
    return 'Sub-order #$id';
  }

  @override
  String get transactionsLoadFailed => 'Failed to load transactions.';

  @override
  String get noTransactions => 'No transactions yet.';

  @override
  String get ledgerLoadFailed => 'Failed to load ledger.';

  @override
  String get noLedgerEntries => 'No ledger entries.';

  @override
  String get commissionRatesLoadFailed => 'Failed to load commission rates.';

  @override
  String get noCommissionRules => 'No commission rules configured.';

  @override
  String get allCategories => 'All Categories';

  @override
  String scopeValue(Object scope) {
    return 'Scope: $scope';
  }

  @override
  String get salesReportLoadFailed => 'Failed to load sales report.';

  @override
  String get shippingChargedToCustomers => 'Shipping charged to customers';

  @override
  String get platformSubsidy => 'Platform subsidy';

  @override
  String get yourShippingContribution => 'Your shipping contribution';

  @override
  String get shipments => 'Shipments';

  @override
  String get noShipmentsInPeriod => 'No shipments in this period.';

  @override
  String yourContribution(Object amount) {
    return 'Your contribution: $amount';
  }

  @override
  String get bankAccountsLoadFailed => 'Failed to load bank accounts.';

  @override
  String get noBankAccounts => 'No bank accounts on file.';

  @override
  String statusValue(Object status) {
    return 'Status: $status';
  }

  @override
  String get searchSubOrder => 'Search sub-order #';

  @override
  String get allStatuses => 'All statuses';

  @override
  String get issuesOnly => 'Issues only';

  @override
  String get ordersLoadFailed => 'Failed to load orders.';

  @override
  String get noOrdersFound => 'No orders found.';

  @override
  String itemsCity(Object count, Object city) {
    return '$count item(s) · $city';
  }

  @override
  String get slaBreached => 'SLA breached';

  @override
  String get orderLoadFailed => 'Failed to load order.';

  @override
  String orderNumber(Object number) {
    return 'Order #$number';
  }

  @override
  String placedAt(Object date) {
    return 'Placed: $date';
  }

  @override
  String trackingValue(Object number, Object carrier) {
    return 'Tracking: $number ($carrier)';
  }

  @override
  String get customer => 'Customer';

  @override
  String itemsCount(Object count) {
    return 'Items ($count)';
  }

  @override
  String get item => 'Item';

  @override
  String qtySku(Object qty, Object sku) {
    return 'Qty $qty · SKU $sku';
  }

  @override
  String get financials => 'Financials';

  @override
  String get subtotal => 'Subtotal';

  @override
  String get shipping => 'Shipping';

  @override
  String get tax => 'Tax';

  @override
  String get platformCommission => 'Platform commission';

  @override
  String get gatewayFee => 'Gateway fee';

  @override
  String get yourPayout => 'Your payout';

  @override
  String get tracking => 'Tracking';

  @override
  String get returnsLoadFailed => 'Failed to load returns.';

  @override
  String get noReturnRequests => 'No return requests.';

  @override
  String get returnLoadFailed => 'Failed to load return.';

  @override
  String orderLabel(Object number) {
    return 'Order $number';
  }

  @override
  String reasonValue(Object reason) {
    return 'Reason: $reason';
  }

  @override
  String typeValue(Object type) {
    return 'Type: $type';
  }

  @override
  String get items => 'Items';

  @override
  String conditionRestock(Object condition, Object restock) {
    return 'Condition: $condition · Restock: $restock';
  }

  @override
  String get conversation => 'Conversation';

  @override
  String get message => 'Message';

  @override
  String get warrantyClaims => 'Warranty Claims';

  @override
  String get warrantyClaimsLoadFailed => 'Failed to load warranty claims.';

  @override
  String get noWarrantyClaims => 'No warranty claims.';

  @override
  String get warrantyClaim => 'Warranty Claim';

  @override
  String get claimLoadFailed => 'Failed to load claim.';

  @override
  String customerValue(Object name) {
    return 'Customer: $name';
  }

  @override
  String issueValue(Object issue) {
    return 'Issue: $issue';
  }

  @override
  String resolutionValue(Object notes) {
    return 'Resolution: $notes';
  }

  @override
  String get searchListings => 'Search listings';

  @override
  String get listingsLoadFailed => 'Failed to load listings.';

  @override
  String get noListingsFound => 'No listings found.';

  @override
  String get listing => 'Listing';

  @override
  String soldCount(Object count) {
    return '$count sold';
  }

  @override
  String get listingLoadFailed => 'Failed to load listing.';

  @override
  String skuValue(Object sku) {
    return 'SKU: $sku';
  }

  @override
  String conditionValue(Object condition) {
    return 'Condition: $condition';
  }

  @override
  String rejectionReason(Object reason) {
    return 'Rejection reason: $reason';
  }

  @override
  String get productQrCode => 'Product QR Code';

  @override
  String get productQrHint => 'Share this product with customers.';

  @override
  String get copyProductLink => 'Copy product link';

  @override
  String get fulfillment => 'Fulfillment';

  @override
  String fulfillmentModel(Object model) {
    return 'Model: $model';
  }

  @override
  String vendorCoversDelivery(Object answer) {
    return 'Vendor covers delivery: $answer';
  }

  @override
  String get yes => 'Yes';

  @override
  String get no => 'No';

  @override
  String get lowStockOnly => 'Low stock only';

  @override
  String get transfers => 'Transfers';

  @override
  String get inventoryLoadFailed => 'Failed to load inventory.';

  @override
  String get noInventoryRecords => 'No inventory records.';

  @override
  String itemNumber(Object id) {
    return 'Item #$id';
  }

  @override
  String binValue(Object warehouse, Object bin) {
    return '$warehouse · Bin $bin';
  }

  @override
  String availableCount(Object count) {
    return '$count available';
  }

  @override
  String reservedCount(Object count) {
    return '$count reserved';
  }

  @override
  String get stockMovements => 'Stock Movements';

  @override
  String get movementsLoadFailed => 'Failed to load movements.';

  @override
  String get noStockMovements => 'No stock movements recorded.';

  @override
  String get inventoryTransfers => 'Inventory Transfers';

  @override
  String get transfersLoadFailed => 'Failed to load transfers.';

  @override
  String get noInventoryTransfers => 'No inventory transfers.';

  @override
  String get transferLoadFailed => 'Failed to load transfer.';

  @override
  String carrierValue(Object carrier) {
    return 'Carrier: $carrier';
  }

  @override
  String trackingNumberValue(Object number) {
    return 'Tracking: $number';
  }

  @override
  String expectedValue(Object date) {
    return 'Expected: $date';
  }

  @override
  String listingNumber(Object id) {
    return 'Listing #$id';
  }

  @override
  String get warehousesLoadFailed => 'Failed to load warehouses.';

  @override
  String get noWarehouses => 'No warehouses assigned to your store.';

  @override
  String get myClassifieds => 'My Classifieds';

  @override
  String get classifiedsLoadFailed => 'Failed to load classifieds.';

  @override
  String get noClassifieds => 'No classified listings.';

  @override
  String viewsInquiries(Object views, Object inquiries) {
    return '$views views · $inquiries inquiries';
  }

  @override
  String get classified => 'Classified';

  @override
  String get inquiries => 'Inquiries';

  @override
  String get classifiedLoadFailed => 'Failed to load classified.';

  @override
  String categoryValue(Object name) {
    return 'Category: $name';
  }

  @override
  String purposeSeller(Object purpose, Object seller) {
    return 'Purpose: $purpose · Seller: $seller';
  }

  @override
  String viewsCount(Object count) {
    return '$count views';
  }

  @override
  String inquiriesCount(Object count) {
    return '$count inquiries';
  }

  @override
  String get inquiriesLoadFailed => 'Failed to load inquiries.';

  @override
  String get noInquiries => 'No inquiries yet.';

  @override
  String get performanceLoadFailed => 'Failed to load performance.';

  @override
  String daysCount(Object count) {
    return '$count days';
  }

  @override
  String get storeRating => 'Store rating';

  @override
  String get totalReviews => 'Total reviews';

  @override
  String get slaCompliance => 'SLA compliance';

  @override
  String get returnRate => 'Return rate';

  @override
  String get periodComparison => 'Period comparison';

  @override
  String ordersCount(Object count) {
    return '$count orders';
  }

  @override
  String cancelRate(Object rate) {
    return 'Cancel $rate%';
  }

  @override
  String get viewReviews => 'View reviews';

  @override
  String get reviews => 'Reviews';

  @override
  String get reviewsLoadFailed => 'Failed to load reviews.';

  @override
  String get noReviews => 'No reviews yet.';

  @override
  String get notifications => 'Notifications';

  @override
  String get markAllRead => 'Mark all read';

  @override
  String get notificationsLoadFailed => 'Failed to load notifications.';

  @override
  String get noNotifications => 'No notifications yet.';

  @override
  String get notification => 'Notification';

  @override
  String get cpTitle => 'Campaign proposals';

  @override
  String get cpShortTitle => 'Campaigns';

  @override
  String get cpNewProposal => 'Propose a campaign';

  @override
  String get cpEditProposal => 'Edit proposal';

  @override
  String get cpIntro =>
      'Propose your own campaign to Nawy: choose the products, prices and dates, the fee you offer and whether you need a banner. Nawy reviews it and replies here.';

  @override
  String get cpNone => 'No proposals yet.';

  @override
  String get cpAll => 'All';

  @override
  String get cpLoadFailed => 'Failed to load proposals.';

  @override
  String get cpRetry => 'Retry';

  @override
  String get cpStepType => 'Type & dates';

  @override
  String get cpStepProducts => 'Products & prices';

  @override
  String get cpStepFee => 'Fee & banner';

  @override
  String get cpStepReview => 'Review';

  @override
  String get cpNext => 'Next';

  @override
  String get cpBack => 'Back';

  @override
  String get cpSaveDraft => 'Save draft';

  @override
  String get cpSubmit => 'Submit to Nawy';

  @override
  String get cpResubmit => 'Edit & resubmit';

  @override
  String get cpWithdraw => 'Withdraw';

  @override
  String get cpWithdrawConfirm =>
      'Withdraw this proposal? Nawy will stop reviewing it.';

  @override
  String get cpCancel => 'Cancel';

  @override
  String get cpFieldTitle => 'Campaign title';

  @override
  String get cpFieldType => 'Campaign type';

  @override
  String get cpFieldStart => 'Start date';

  @override
  String get cpFieldDays => 'Duration (days)';

  @override
  String cpDaysShort(Object n) {
    return '$n days';
  }

  @override
  String get cpFieldProducts => 'Products';

  @override
  String get cpFieldProduct => 'Listing';

  @override
  String get cpFieldDiscountType => 'Discount';

  @override
  String get cpFieldDiscountValue => 'Value';

  @override
  String get cpFieldMaxQty => 'Max units';

  @override
  String get cpAddProduct => 'Add product';

  @override
  String get cpRemove => 'Remove';

  @override
  String get cpNoListings => 'You have no active listings in this country.';

  @override
  String get cpQuantityOfferIntro =>
      'Listings with a quantity offer (buy more, save more) join with that offer automatically.';

  @override
  String get cpFieldFeeModel => 'Fee you offer';

  @override
  String get cpFeeFixed => 'Fixed amount';

  @override
  String get cpFeePercentOfSales => '% of campaign sales after discount';

  @override
  String get cpFeeBoth => 'Both';

  @override
  String get cpFieldFeeFixed => 'Fixed amount';

  @override
  String get cpFieldFeePercent => '% of sales';

  @override
  String get cpFieldNeedsBanner => 'I need a banner for this campaign';

  @override
  String get cpFieldBannerPricing => 'Banner pricing model';

  @override
  String get cpFieldBannerPeriod => 'Banner period';

  @override
  String get cpFieldBannerSlot => 'Placement';

  @override
  String get cpFieldBannerPlacement => 'Placement notes';

  @override
  String get cpFieldNotes => 'Notes for Nawy';

  @override
  String get cpRequired => 'Required';

  @override
  String get cpPickStart => 'Pick a start date in the future';

  @override
  String get cpCampaignTypePriceDiscount => 'Price discount';

  @override
  String get cpCampaignTypeQuantityBundle => 'Buy more, save more';

  @override
  String get cpCampaignTypeBoth => 'Both';

  @override
  String get cpTypePriceDiscount => 'Sellers submit a lower campaign price.';

  @override
  String get cpTypeQuantityBundle =>
      'Listings with quantity offers join automatically.';

  @override
  String get cpTypeBoth => 'Campaign price, then the quantity offer on top.';

  @override
  String get cpBannerPricingFixedDaily => 'Fixed daily';

  @override
  String get cpBannerPricingFixedWeekly => 'Fixed weekly';

  @override
  String get cpBannerPricingFixedMonthly => 'Fixed monthly';

  @override
  String get cpBannerPricingCpm => 'CPM (per 1,000 views)';

  @override
  String get cpBannerPricingCpc => 'CPC (per click)';

  @override
  String get cpBannerPeriodWeekly => 'Weekly';

  @override
  String get cpBannerPeriodMonthly => 'Monthly';

  @override
  String get cpBannerPeriodCampaign => 'Whole campaign';

  @override
  String get cpStatusDraft => 'Draft';

  @override
  String get cpStatusSubmitted => 'Submitted';

  @override
  String get cpStatusUnderReview => 'Under review';

  @override
  String get cpStatusChangesRequested => 'Changes requested';

  @override
  String get cpStatusAccepted => 'Accepted';

  @override
  String get cpStatusRejected => 'Rejected';

  @override
  String get cpStatusWithdrawn => 'Withdrawn';

  @override
  String get cpMessages => 'Conversation';

  @override
  String get cpReply => 'Reply';

  @override
  String get cpSend => 'Send';

  @override
  String get cpNawy => 'Nawy';

  @override
  String get cpYou => 'You';

  @override
  String get cpNoMessages => 'No messages yet.';

  @override
  String get cpAdminReply => 'Nawy reply';

  @override
  String get cpCampaignCreated => 'Campaign created from this proposal';

  @override
  String get cpFees => 'Fees';

  @override
  String get cpFeeKindFixed => 'Fixed fee';

  @override
  String get cpFeeKindPercent => '% of sales';

  @override
  String get cpFeeStatusPending => 'Pending (next statement)';

  @override
  String get cpFeeStatusPaid => 'Paid';

  @override
  String get cpFeeStatusVoided => 'Voided';

  @override
  String get cpCreatedAt => 'Created';

  @override
  String cpItemsCount(Object n) {
    return '$n products';
  }

  @override
  String get cpSaved => 'Proposal saved.';

  @override
  String get cpSubmitted => 'Proposal sent to Nawy.';

  @override
  String get cpWithdrawn => 'Proposal withdrawn.';

  @override
  String get cpMessageSent => 'Message sent.';

  @override
  String get cpGenericError => 'Something went wrong. Please try again.';
}
