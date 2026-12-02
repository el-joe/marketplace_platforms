import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';

/// AR/EN copy for the campaign-proposal screens (M2-18), worded like the partner
/// web (`lang/{en,ar}/promotions.php` → `proposals.*`).
///
/// The texts live in the app-wide ARB files (`cp*` keys in
/// `lib/core/i18n/arb/app_{en,ar}.arb`) and follow the language chosen in
/// Profile → Language; this class keeps the screens' named accessors.
class CpStrings {
  const CpStrings._(this._l);

  final AppLocalizations _l;

  bool get isAr => _l.localeName == 'ar';

  static CpStrings of(BuildContext context) => CpStrings._(AppLocalizations.of(context));

  String get title => _l.cpTitle;
  String get shortTitle => _l.cpShortTitle;
  String get newProposal => _l.cpNewProposal;
  String get editProposal => _l.cpEditProposal;
  String get intro => _l.cpIntro;
  String get none => _l.cpNone;
  String get all => _l.cpAll;
  String get loadFailed => _l.cpLoadFailed;
  String get retry => _l.cpRetry;

  // Steps
  String get stepType => _l.cpStepType;
  String get stepProducts => _l.cpStepProducts;
  String get stepFee => _l.cpStepFee;
  String get stepReview => _l.cpStepReview;
  String get next => _l.cpNext;
  String get back => _l.cpBack;
  String get saveDraft => _l.cpSaveDraft;
  String get submit => _l.cpSubmit;
  String get resubmit => _l.cpResubmit;
  String get withdraw => _l.cpWithdraw;
  String get withdrawConfirm =>
      _l.cpWithdrawConfirm;
  String get cancel => _l.cpCancel;

  // Fields
  String get fieldTitle => _l.cpFieldTitle;
  String get fieldType => _l.cpFieldType;
  String get fieldStart => _l.cpFieldStart;
  String get fieldDays => _l.cpFieldDays;
  String daysShort(Object n) => _l.cpDaysShort(n);
  String get fieldProducts => _l.cpFieldProducts;
  String get fieldProduct => _l.cpFieldProduct;
  String get fieldDiscountType => _l.cpFieldDiscountType;
  String get fieldDiscountValue => _l.cpFieldDiscountValue;
  String get fieldMaxQty => _l.cpFieldMaxQty;
  String get addProduct => _l.cpAddProduct;
  String get remove => _l.cpRemove;
  String get noListings => _l.cpNoListings;
  String get quantityOfferIntro => _l.cpQuantityOfferIntro;
  String get fieldFeeModel => _l.cpFieldFeeModel;
  String get feeFixed => _l.cpFeeFixed;
  String get feePercentOfSales => _l.cpFeePercentOfSales;
  String get feeBoth => _l.cpFeeBoth;
  String get fieldFeeFixed => _l.cpFieldFeeFixed;
  String get fieldFeePercent => _l.cpFieldFeePercent;
  String get fieldNeedsBanner => _l.cpFieldNeedsBanner;
  String get fieldBannerPricing => _l.cpFieldBannerPricing;
  String get fieldBannerPeriod => _l.cpFieldBannerPeriod;
  String get fieldBannerSlot => _l.cpFieldBannerSlot;
  String get fieldBannerPlacement => _l.cpFieldBannerPlacement;
  String get fieldNotes => _l.cpFieldNotes;
  String get required => _l.cpRequired;
  String get pickStart => _l.cpPickStart;

  String campaignType(String? type) => switch (type) {
    'price_discount' => _l.cpCampaignTypePriceDiscount,
    'quantity_bundle' => _l.cpCampaignTypeQuantityBundle,
    'both' => _l.cpCampaignTypeBoth,
    _ => type ?? '-',
  };

  String campaignTypeHint(String type) => switch (type) {
    'price_discount' => _l.cpTypePriceDiscount,
    'quantity_bundle' => _l.cpTypeQuantityBundle,
    'both' => _l.cpTypeBoth,
    _ => '',
  };

  String feeModel(String? model) => switch (model) {
    'fixed' => feeFixed,
    'percent_of_sales' => feePercentOfSales,
    'both' => feeBoth,
    _ => model ?? '-',
  };

  String bannerPricing(String? model) => switch (model) {
    'fixed_daily' => _l.cpBannerPricingFixedDaily,
    'fixed_weekly' => _l.cpBannerPricingFixedWeekly,
    'fixed_monthly' => _l.cpBannerPricingFixedMonthly,
    'cpm' => _l.cpBannerPricingCpm,
    'cpc' => _l.cpBannerPricingCpc,
    _ => model ?? '-',
  };

  String bannerPeriod(String? period) => switch (period) {
    'weekly' => _l.cpBannerPeriodWeekly,
    'monthly' => _l.cpBannerPeriodMonthly,
    'campaign' => _l.cpBannerPeriodCampaign,
    _ => period ?? '-',
  };

  String status(String? status) => switch (status) {
    'draft' => _l.cpStatusDraft,
    'submitted' => _l.cpStatusSubmitted,
    'under_review' => _l.cpStatusUnderReview,
    'changes_requested' => _l.cpStatusChangesRequested,
    'accepted' => _l.cpStatusAccepted,
    'rejected' => _l.cpStatusRejected,
    'withdrawn' => _l.cpStatusWithdrawn,
    _ => status ?? '-',
  };

  // Detail
  String get messages => _l.cpMessages;
  String get reply => _l.cpReply;
  String get send => _l.cpSend;
  String get nawy => _l.cpNawy;
  String get you => _l.cpYou;
  String get noMessages => _l.cpNoMessages;
  String get adminReply => _l.cpAdminReply;
  String get campaignCreated => _l.cpCampaignCreated;
  String get fees => _l.cpFees;
  String feeKind(String? kind) => switch (kind) {
    'fixed' => _l.cpFeeKindFixed,
    'percent' => _l.cpFeeKindPercent,
    _ => kind ?? '-',
  };
  String feeStatus(String? status) => switch (status) {
    'pending' => _l.cpFeeStatusPending,
    'paid' => _l.cpFeeStatusPaid,
    'voided' => _l.cpFeeStatusVoided,
    _ => status ?? '-',
  };
  String get createdAt => _l.cpCreatedAt;
  String itemsCount(int n) => _l.cpItemsCount(n);
  String get saved => _l.cpSaved;
  String get submitted => _l.cpSubmitted;
  String get withdrawn => _l.cpWithdrawn;
  String get messageSent => _l.cpMessageSent;
  String get genericError => _l.cpGenericError;
}

/// Kept for the screens that wrap themselves in it. Text direction now comes
/// from the app-wide locale (MaterialApp), so this is a pass-through.
class CpDirectionality extends StatelessWidget {
  const CpDirectionality({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) => child;
}
