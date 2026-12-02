import '../../../core/utils/brand_guard.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// Account-hub models (API_CONTRACT §8). Every parser is lenient: absent or
/// odd-typed fields become null, never a cast error.

DateTime? _date(Object? v) => v is String ? DateTime.tryParse(v)?.toLocal() : null;

/// Profile extras on top of `Customer` (`GET /profile`).
class Profile {
  const Profile({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    this.gender,
    this.nationality,
    this.isTourist = false,
    this.dateOfBirth,
    this.completionPct,
    this.loyaltyPoints = 0,
    this.loyaltyTier,
    this.referralCode,
    this.referralLink,
    this.emailVerified = false,
    this.phoneVerified = false,
    this.memberSince,
    this.avatarUrl,
  });

  final String id;
  final String name;
  final String? email;
  final String? phone;
  final String? gender;
  final String? nationality;
  final bool isTourist;
  final DateTime? dateOfBirth;
  final int? completionPct;
  final num loyaltyPoints;
  final String? loyaltyTier;
  final String? referralCode;
  final String? referralLink;
  final bool emailVerified;
  final bool phoneVerified;
  final DateTime? memberSince;

  /// Profile photo (`avatar_url`, set via `POST /profile/avatar`).
  final String? avatarUrl;

  factory Profile.fromJson(Map<String, dynamic> j) => Profile(
    id: asString(j['id']) ?? '',
    avatarUrl: asString(j['avatar_url']),
    name: asString(j['name']) ?? '',
    email: asString(j['email']),
    phone: asString(j['phone']),
    gender: asString(j['gender']),
    nationality: asString(j['nationality']),
    isTourist: asBool(j['is_tourist']),
    dateOfBirth: _date(j['date_of_birth']),
    completionPct: asInt(asMap(j['profile_completion'])?['percentage']),
    loyaltyPoints: asNum(j['loyalty_points']) ?? 0,
    loyaltyTier: asString(j['loyalty_tier']),
    referralCode: asString(j['referral_code']),
    referralLink: asString(j['referral_link']),
    emailVerified: asBool(j['email_verified']),
    phoneVerified: asBool(j['phone_verified']),
    memberSince: _date(j['member_since']),
  );
}

/// Body for `PUT /profile`.
class ProfileInput {
  const ProfileInput({required this.name, this.phone, this.gender, this.nationality, this.dateOfBirth, this.isTourist = false});
  final String name;
  final String? phone;
  final String? gender;
  final String? nationality;
  final DateTime? dateOfBirth;
  final bool isTourist;

  Map<String, dynamic> toJson() {
    String? blank(String? s) => (s == null || s.trim().isEmpty) ? null : s.trim();
    final d = dateOfBirth;
    return {
      'name': name.trim(),
      'phone': blank(phone),
      'gender': gender,
      'nationality': blank(nationality),
      'date_of_birth': d == null ? null : '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}',
      'is_tourist': isTourist,
    };
  }
}

class Wallet {
  const Wallet({this.balance = 0, this.pending = 0, this.currency, this.frozen = false});
  final num balance;
  final num pending;
  final String? currency;
  final bool frozen;

  factory Wallet.fromJson(Map<String, dynamic> j) =>
      Wallet(balance: asNum(j['balance']) ?? 0, pending: asNum(j['pending_balance']) ?? 0, currency: asString(j['currency']), frozen: asBool(j['is_frozen']));
}

/// `GET /wallet/transactions` item. The API sends no direction (G41) and
/// `type` is free-form (`credit`, `gift_card_redemption`, `warranty_purchase`…),
/// so [isCredit] comes from the running balance when the list allows it
/// ([withDirections]), else from known credit types.
class WalletTx {
  const WalletTx({
    required this.id,
    required this.type,
    required this.amount,
    this.balanceAfter,
    this.sourceType,
    this.description,
    this.createdAt,
    this.credit,
  });
  final String id;
  final String type;
  final num amount;
  final num? balanceAfter;
  final String? sourceType;
  final String? description;
  final DateTime? createdAt;

  /// Direction when known (from [withDirections]); null = decide by [type].
  final bool? credit;

  static const creditTypes = {'credit', 'refund', 'cashback', 'gift_card_redemption', 'voucher_redemption', 'top_up', 'topup', 'deposit', 'reversal'};

  bool get isCredit => credit ?? creditTypes.contains(type);

  WalletTx _withCredit(bool c) => WalletTx(
    id: id,
    type: type,
    amount: amount,
    balanceAfter: balanceAfter,
    sourceType: sourceType,
    description: description,
    createdAt: createdAt,
    credit: c,
  );

  /// [items] newest first (API order): a row is a credit when its balance is
  /// above the next (older) row's balance; the oldest row credits when its
  /// balance equals its amount (the wallet started at 0).
  static List<WalletTx> withDirections(List<WalletTx> items) => [
    for (final (i, t) in items.indexed)
      if (t.balanceAfter == null)
        t
      else if (i + 1 < items.length && items[i + 1].balanceAfter != null)
        t._withCredit(t.balanceAfter! > items[i + 1].balanceAfter!)
      else if (i + 1 == items.length && t.balanceAfter == t.amount)
        t._withCredit(true)
      else
        t,
  ];

  factory WalletTx.fromJson(Map<String, dynamic> j) => WalletTx(
    id: asString(j['id']) ?? '',
    type: asString(j['type']) ?? 'credit',
    amount: (asNum(j['amount']) ?? 0).abs(),
    balanceAfter: asNum(j['balance_after']),
    sourceType: asString(j['source_type']),
    description: BrandGuard.cleanString(asString(j['description'])),
    createdAt: _date(j['created_at']),
  );
}

/// `GET /payment-history` item.
class PaymentRecord {
  const PaymentRecord({required this.id, this.orderNumber, this.type, this.gateway, this.amount = 0, this.currency, this.status, this.createdAt});
  final String id;
  final String? orderNumber;
  final String? type;
  final String? gateway;
  final num amount;
  final String? currency;
  final String? status;
  final DateTime? createdAt;

  factory PaymentRecord.fromJson(Map<String, dynamic> j) => PaymentRecord(
    id: asString(j['id']) ?? '',
    orderNumber: asString(j['order_number']),
    type: asString(j['type']),
    gateway: asString(j['gateway']),
    amount: asNum(j['amount']) ?? 0,
    currency: asString(j['currency']),
    status: asString(j['status']),
    createdAt: _date(j['created_at']),
  );
}

/// `POST /gift-card-wallet/gift-card/balance`.
class GiftCardBalance {
  const GiftCardBalance({required this.found, this.maskedCode, this.balance, this.currency, this.expiresAt});
  final bool found;
  final String? maskedCode;
  final num? balance;
  final String? currency;
  final DateTime? expiresAt;

  factory GiftCardBalance.fromJson(Map<String, dynamic> j) => GiftCardBalance(
    found: asBool(j['found']),
    maskedCode: asString(j['code_masked']),
    balance: asNum(j['remaining_balance']),
    currency: asString(j['currency_code']),
    expiresAt: _date(j['expires_at']),
  );
}

/// `POST /gift-card-wallet/redeem-gift-card` → amount credited + new wallet balance.
class GiftCardRedeemResult {
  const GiftCardRedeemResult({required this.amount, this.currency, this.newBalance});
  final num amount;
  final String? currency;
  final num? newBalance;

  factory GiftCardRedeemResult.fromJson(Map<String, dynamic> j) {
    final card = asMap(j['gift_card']) ?? const {};
    final wallet = asMap(j['wallet']) ?? const {};
    return GiftCardRedeemResult(
      amount: asNum(card['amount_credited']) ?? 0,
      currency: asString(card['currency_code']) ?? asString(wallet['currency_code']),
      newBalance: asNum(wallet['new_balance']),
    );
  }
}

/// Gift cards bought by the customer (`GET /gift-cards/mine`).
class OwnedGiftCard {
  const OwnedGiftCard({required this.id, this.maskedCode, this.amount, this.balance, this.currency, this.status, this.recipient, this.expiresAt});
  final String id;
  final String? maskedCode;
  final num? amount;
  final num? balance;
  final String? currency;
  final String? status;
  final String? recipient;
  final DateTime? expiresAt;

  factory OwnedGiftCard.fromJson(Map<String, dynamic> j) => OwnedGiftCard(
    id: asString(j['id']) ?? '',
    maskedCode: asString(j['code_masked']) ?? asString(j['masked_code']) ?? asString(j['code']),
    amount: asNum(j['amount']),
    balance: asNum(j['remaining_balance']),
    currency: asString(j['currency_code']) ?? asString(j['currency']),
    status: asString(j['status']),
    recipient: asString(j['recipient_name']) ?? asString(j['recipient_email']),
    expiresAt: _date(j['expires_at']),
  );
}

/// `GET /warranties` item (warranty purchase).
class Warranty {
  const Warranty({
    required this.id,
    this.status,
    this.startsAt,
    this.endsAt,
    this.pricePaid,
    this.currency,
    this.planName,
    this.durationLabel,
    this.features = const [],
    this.productName,
    this.productImage,
    this.orderItemId,
    this.claimable = false,
  });
  final String id;
  final String? status;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final num? pricePaid;
  final String? currency;
  final Translated? planName;
  final Translated? durationLabel;
  final List<String> features;
  final Translated? productName;
  final String? productImage;
  final String? orderItemId;
  final bool claimable;

  factory Warranty.fromJson(Map<String, dynamic> j) {
    final plan = asMap(j['plan']) ?? const {};
    final product = asMap(j['product']) ?? const {};
    final image = product['image'];
    final feats = plan['features'];
    return Warranty(
      id: asString(j['id']) ?? '',
      status: asString(j['status']),
      startsAt: _date(j['coverage_starts_at']),
      endsAt: _date(j['coverage_ends_at']),
      pricePaid: asNum(j['price_paid']),
      currency: asString(j['currency']),
      planName: Translated.field(plan, 'name'),
      durationLabel: Translated.field(plan, 'duration_label'),
      features: feats is List ? feats.map((e) => e.toString()).toList() : const [],
      productName: Translated.field(product, 'name'),
      productImage: image is Map ? asString(image['url']) : asString(image),
      orderItemId: asString(j['order_item_id']),
      claimable: asBool(j['is_claimable']),
    );
  }
}

/// One message in a thread (warranty claim, ticket, chat).
class ThreadMessage {
  const ThreadMessage({required this.id, required this.body, required this.mine, this.createdAt});
  final String id;
  final String body;

  /// Sent by the customer (shown on the end side).
  final bool mine;
  final DateTime? createdAt;
}

class WarrantyClaim {
  const WarrantyClaim({
    required this.id,
    required this.number,
    this.status,
    this.issueType,
    this.description,
    this.coveredByPlatform = false,
    this.expiresAt,
    this.createdAt,
    this.productName,
    this.productImage,
    this.vendorName,
    this.messages = const [],
  });
  final String id;
  final String number;
  final String? status;
  final String? issueType;
  final String? description;
  final bool coveredByPlatform;
  final DateTime? expiresAt;
  final DateTime? createdAt;
  final String? productName;
  final String? productImage;
  final String? vendorName;
  final List<ThreadMessage> messages;

  factory WarrantyClaim.fromJson(Map<String, dynamic> j) {
    final product = asMap(j['product']) ?? const {};
    return WarrantyClaim(
      id: asString(j['id']) ?? '',
      number: asString(j['claim_number']) ?? '',
      status: asString(j['status']),
      issueType: asString(j['issue_type']),
      description: asString(j['issue_description']),
      coveredByPlatform: asBool(j['covered_by_platform_warranty']),
      expiresAt: _date(j['warranty_expires_at']),
      createdAt: _date(j['created_at']),
      productName: asString(product['name']),
      productImage: asString(product['image']),
      vendorName: asString(asMap(j['vendor'])?['name']),
      messages: [
        for (final m in asMapList(j['messages']))
          ThreadMessage(
            id: asString(m['id']) ?? '',
            body: asString(m['message']) ?? '',
            mine: asString(m['sender_role']) == 'customer',
            createdAt: _date(m['created_at']),
          ),
      ],
    );
  }
}

/// `GET /support/tickets` item; `messages` only on the detail.
class SupportTicket {
  const SupportTicket({required this.id, required this.number, this.category, this.status, this.subject, this.createdAt, this.messages});
  final String id;
  final String number;
  final String? category;
  final String? status;
  final String? subject;
  final DateTime? createdAt;
  final List<ThreadMessage>? messages;

  factory SupportTicket.fromJson(Map<String, dynamic> j) => SupportTicket(
    id: asString(j['id']) ?? '',
    number: asString(j['ticket_number']) ?? '',
    category: asString(j['category']),
    status: asString(j['status']),
    subject: asString(j['subject']),
    createdAt: _date(j['created_at']),
    messages: j['messages'] is List
        ? [
            for (final m in asMapList(j['messages']))
              ThreadMessage(
                id: asString(m['id']) ?? '',
                body: asString(m['message']) ?? '',
                mine: asString(m['sender_role']) == 'customer',
                createdAt: _date(m['created_at']),
              ),
          ]
        : null,
  );
}

/// Marketer conversation (`GET /chats`, `GET /chats/{id}`).
class ChatConversation {
  const ChatConversation({
    required this.id,
    required this.marketerName,
    this.marketerSlug,
    this.avatarUrl,
    this.lastMessage,
    this.lastMessageAt,
    this.unread = false,
    this.messages = const [],
  });
  final String id;
  final String marketerName;
  final String? marketerSlug;
  final String? avatarUrl;
  final String? lastMessage;
  final DateTime? lastMessageAt;
  final bool unread;
  final List<ThreadMessage> messages;

  static ThreadMessage message(Map<String, dynamic> m) => ThreadMessage(
    id: asString(m['id']) ?? '',
    body: asString(m['body']) ?? '',
    mine: asString(m['sender_type']) == 'customer',
    createdAt: _date(m['created_at']),
  );

  factory ChatConversation.fromJson(Map<String, dynamic> j) {
    final mk = asMap(j['marketer']) ?? const {};
    final last = asMap(j['last_message']);
    return ChatConversation(
      id: asString(j['id']) ?? '',
      marketerName: asString(mk['name']) ?? '',
      marketerSlug: asString(mk['slug']),
      avatarUrl: asString(mk['avatar_url']),
      lastMessage: last == null ? null : asString(last['body']),
      lastMessageAt: _date(j['last_message_at']),
      unread: asBool(j['has_unread']),
      messages: [for (final m in asMapList(j['messages'])) message(m)],
    );
  }
}

/// `GET /account/contracts` item (detail adds `content`).
class CustomerContract {
  const CustomerContract({
    required this.id,
    this.name,
    this.status,
    this.listingTitle,
    this.listingNumber,
    this.category,
    this.signerName,
    this.signedAt,
    this.content,
  });
  final String id;
  final String? name;
  final String? status;
  final String? listingTitle;
  final String? listingNumber;
  final String? category;
  final String? signerName;
  final DateTime? signedAt;
  final String? content;

  factory CustomerContract.fromJson(Map<String, dynamic> j) {
    final listing = asMap(j['listing']) ?? const {};
    final name = j['name'];
    return CustomerContract(
      id: asString(j['id']) ?? '',
      name: name is Map ? Translated.parse(name).resolve('en') : asString(name),
      status: asString(j['status']),
      listingTitle: asString(listing['title']),
      listingNumber: asString(listing['number']),
      category: asString(asMap(j['category'])?['name']),
      signerName: asString(j['signer_name']),
      signedAt: _date(j['signed_at']),
      content: asString(j['content']),
    );
  }
}

/// `GET /account/travel-bookings` item.
class TravelBooking {
  const TravelBooking({
    required this.id,
    this.number,
    this.status,
    this.travelers,
    this.total,
    this.currency,
    this.packageTitle = Translated.empty,
    this.agency,
    this.cover,
    this.departure,
    this.returnDate,
    this.passportUploaded = false,
    this.createdAt,
  });
  final String id;
  final String? number;
  final String? status;
  final int? travelers;
  final num? total;
  final String? currency;
  final Translated packageTitle;
  final String? agency;
  final String? cover;
  final DateTime? departure;
  final DateTime? returnDate;
  final bool passportUploaded;
  final DateTime? createdAt;

  bool get cancellable => status == 'pending_documents' || status == 'confirmed';

  factory TravelBooking.fromJson(Map<String, dynamic> j) {
    final p = asMap(j['package']) ?? const {};
    return TravelBooking(
      id: asString(j['id']) ?? '',
      number: asString(j['booking_number']),
      status: asString(j['status']),
      travelers: asInt(j['travelers_count']),
      total: asNum(j['total_price']),
      currency: asString(j['currency']) ?? asString(p['currency']),
      packageTitle: Translated.field(p, 'title'),
      agency: asString(asMap(p['agency'])?['name']),
      cover: asString(p['cover_image']),
      departure: _date(p['departure_date']),
      returnDate: _date(p['return_date']),
      passportUploaded: asBool(j['passport_uploaded']),
      createdAt: _date(j['created_at']),
    );
  }
}

/// `GET /profile/qr-code`. This endpoint has no `{success,data}` envelope (G38).
class QrInfo {
  const QrInfo({this.qrUrl, this.referralCode, this.referralLink});
  final String? qrUrl;
  final String? referralCode;
  final String? referralLink;

  /// What the code encodes: the referral link, else the code itself.
  String? get payload => (referralLink?.isNotEmpty ?? false) ? referralLink : referralCode;

  factory QrInfo.fromJson(Map<String, dynamic> j) {
    final d = asMap(j['data']) ?? j;
    return QrInfo(qrUrl: asString(d['qr_url']), referralCode: asString(d['referral_code']), referralLink: asString(d['referral_link']));
  }
}

/// In-app notification (`GET /notifications`).
class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    this.actionType,
    this.actionId,
    this.icon,
    this.read = false,
    this.createdAt,
    this.createdLabel,
  });
  final String id;
  final Translated title;
  final Translated body;
  final String? actionType;
  final String? actionId;
  final String? icon;
  final bool read;
  final DateTime? createdAt;

  /// The API sends a humanized string ("2 hours ago") instead of a date (G42).
  final String? createdLabel;

  AppNotification copyWith({bool? read}) => AppNotification(
    id: id,
    title: title,
    body: body,
    actionType: actionType,
    actionId: actionId,
    icon: icon,
    read: read ?? this.read,
    createdAt: createdAt,
    createdLabel: createdLabel,
  );

  factory AppNotification.fromJson(Map<String, dynamic> j) {
    final d = asMap(j['data']) ?? const {};
    final created = asString(j['created_at']);
    final title = Translated.firstOf(d, ['title']);
    final body = Translated.firstOf(d, ['body', 'message']);
    return AppNotification(
      id: asString(j['id']) ?? '',
      title: BrandGuard.clean(Translated(en: asString(d['title_en']) ?? title.en, ar: asString(d['title_ar']) ?? title.ar)),
      body: BrandGuard.clean(Translated(en: asString(d['body_en']) ?? body.en, ar: asString(d['body_ar']) ?? body.ar)),
      actionType: asString(d['action_type']),
      actionId: asString(d['action_id']),
      icon: asString(d['icon']),
      read: j.containsKey('is_read') ? asBool(j['is_read']) : (asBool(j['read']) || j['read_at'] != null),
      createdAt: _date(created),
      createdLabel: _date(created) == null ? created : null,
    );
  }
}

class NotificationPrefs {
  const NotificationPrefs({this.email = true, this.sms = true, this.whatsapp = true, this.push = true, this.locale});
  final bool email;
  final bool sms;
  final bool whatsapp;

  /// `push_notifications`: off = the server sends no push to this account.
  final bool push;
  final String? locale;

  NotificationPrefs copyWith({bool? email, bool? sms, bool? whatsapp, bool? push}) => NotificationPrefs(
    email: email ?? this.email,
    sms: sms ?? this.sms,
    whatsapp: whatsapp ?? this.whatsapp,
    push: push ?? this.push,
    locale: locale,
  );

  Map<String, dynamic> toJson() => {
    'marketing_preferences': {'email': email, 'sms': sms, 'whatsapp': whatsapp},
    'push_notifications': push,
  };

  factory NotificationPrefs.fromJson(Map<String, dynamic> j) {
    final m = asMap(j['marketing_preferences']) ?? const {};
    return NotificationPrefs(
      email: asBool(m['email'], true),
      sms: asBool(m['sms'], true),
      whatsapp: asBool(m['whatsapp'], true),
      push: asBool(j['push_notifications'], true),
      locale: asString(j['locale']),
    );
  }
}

/// `GET /security/active-sessions` device.
class DeviceSession {
  const DeviceSession({required this.id, this.platform, this.lastUsedAt, this.tokenMasked});
  final String id;
  final String? platform;
  final DateTime? lastUsedAt;
  final String? tokenMasked;

  factory DeviceSession.fromJson(Map<String, dynamic> j) => DeviceSession(
    id: asString(j['id']) ?? '',
    platform: asString(j['platform']),
    lastUsedAt: _date(j['last_used_at']),
    tokenMasked: asString(j['token_masked']),
  );
}

/// Help-center category with its articles (`GET /help-center/tree`).
/// Text containing the reference brand is dropped (G9), and so is any
/// category or article left without a title.
class HelpCategory {
  const HelpCategory({required this.id, required this.title, this.description = Translated.empty, this.articles = const [], this.children = const []});
  final String id;
  final Translated title;
  final Translated description;
  final List<HelpArticle> articles;
  final List<HelpCategory> children;

  int get articleCount => articles.length + children.fold(0, (s, c) => s + c.articleCount);

  static List<HelpCategory> parseTree(Object? data) => [
    for (final c in asMapList(data))
      if (HelpCategory.fromJson(c) case final cat when cat.title.isNotEmpty && cat.articleCount > 0) cat,
  ];

  factory HelpCategory.fromJson(Map<String, dynamic> j) => HelpCategory(
    id: asString(j['id']) ?? '',
    title: BrandGuard.clean(Translated.field(j, 'title')),
    description: BrandGuard.clean(Translated.field(j, 'description')),
    articles: [
      for (final a in asMapList(j['articles']))
        if (HelpArticle.fromJson(a) case final art when art.title.isNotEmpty) art,
    ],
    children: parseTree(j['children']),
  );
}

class HelpArticle {
  const HelpArticle({required this.id, required this.slug, required this.title, this.body = Translated.empty});
  final String id;
  final String slug;
  final Translated title;
  final Translated body;

  factory HelpArticle.fromJson(Map<String, dynamic> j) => HelpArticle(
    id: asString(j['id']) ?? '',
    slug: asString(j['slug']) ?? '',
    title: BrandGuard.clean(Translated.field(j, 'title')),
    body: BrandGuard.clean(Translated.field(j, 'body')),
  );
}

/// `GET /static-pages/{slug}`.
class StaticPage {
  const StaticPage({required this.slug, required this.title, required this.content});
  final String slug;
  final Translated title;
  final Translated content;

  factory StaticPage.fromJson(Map<String, dynamic> j) => StaticPage(
    slug: asString(j['slug']) ?? '',
    title: BrandGuard.clean(Translated.field(j, 'title')),
    content: BrandGuard.clean(Translated.field(j, 'content')),
  );
}
