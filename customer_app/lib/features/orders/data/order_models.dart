import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// Order line (list, detail and confirmation shapes all differ slightly).
class OrderItem {
  const OrderItem({
    required this.id,
    this.name = Translated.empty,
    this.imageUrl,
    this.quantity = 1,
    this.unitPrice = 0,
    this.lineTotal = 0,
    this.fulfillmentStatus,
    this.canReturn = false,
    this.canReview = false,
    this.listingId,
    this.listingType,
    this.sku,
  });

  final String id;
  final Translated name;
  final String? imageUrl;
  final int quantity;
  final num unitPrice;
  final num lineTotal;
  final String? fulfillmentStatus;
  final bool canReturn;
  final bool canReview;
  final String? listingId;
  final String? listingType;
  final String? sku;

  factory OrderItem.fromJson(Map<String, dynamic> j) {
    final product = asMap(j['product']) ?? const {};
    final thumb = j['thumbnail'];
    return OrderItem(
      id: asString(j['id']) ?? '',
      name: Translated.firstOf(j, ['name']).isNotEmpty ? Translated.firstOf(j, ['name']) : Translated.firstOf(product, ['name']),
      imageUrl: (thumb is Map ? asString(thumb['url']) : asString(thumb)) ??
          asString(product['thumbnail_url']) ??
          asString(asMap(product['image'])?['url']),
      quantity: asInt(j['quantity']) ?? 1,
      unitPrice: asNum(j['unit_price']) ?? 0,
      lineTotal: asNum(j['line_total']) ?? 0,
      fulfillmentStatus: asString(j['fulfillment_status']),
      canReturn: asBool(j['can_return']),
      canReview: asBool(j['can_review']),
      listingId: asString(product['listing_id']) ?? asString(j['listing_id']),
      listingType: asString(j['listing_type']),
      sku: asString(j['sku']),
    );
  }
}

class TimelineEvent {
  const TimelineEvent({required this.status, this.label = Translated.empty, this.at, this.location, this.description});
  final String status;
  final Translated label;
  final DateTime? at;
  final String? location;
  final String? description;

  factory TimelineEvent.fromJson(Map<String, dynamic> j) => TimelineEvent(
        status: asString(j['status']) ?? '',
        label: Translated(en: asString(j['status_label_en']), ar: asString(j['status_label_ar'])),
        at: DateTime.tryParse(asString(j['occurred_at']) ?? ''),
        location: asString(j['location']),
        description: asString(j['description']),
      );
}

class SubOrder {
  const SubOrder({
    required this.number,
    this.id,
    this.status = 'placed',
    this.vendorName,
    this.fulfillmentModel,
    this.items = const [],
    this.trackingNumber,
    this.carrier,
    this.estimatedDate,
    this.shippedAt,
    this.deliveredAt,
    this.events = const [],
    this.agentName,
    this.otpRequired = false,
    this.otpVerified = false,
    this.subtotal,
    this.shipping,
  });

  final String number;
  final String? id;
  final String status;
  final String? vendorName;
  final String? fulfillmentModel;
  final List<OrderItem> items;
  final String? trackingNumber;
  final String? carrier;
  final DateTime? estimatedDate;
  final DateTime? shippedAt;
  final DateTime? deliveredAt;
  final List<TimelineEvent> events;
  final String? agentName;
  final bool otpRequired;
  final bool otpVerified;
  final num? subtotal;
  final num? shipping;

  factory SubOrder.fromJson(Map<String, dynamic> j) {
    final tracking = asMap(j['tracking']) ?? const {};
    final agent = asMap(j['delivery_agent']);
    final carrier = j['carrier'] ?? tracking['carrier'];
    DateTime? d(Object? v) => DateTime.tryParse(asString(v) ?? '');
    return SubOrder(
      number: asString(j['sub_order_number']) ?? '',
      id: asString(j['id']),
      status: asString(j['status']) ?? 'placed',
      vendorName: asString(asMap(j['vendor'])?['store_name']) ?? asString(j['vendor_name']) ?? (j['vendor'] is String ? j['vendor'] as String : null),
      fulfillmentModel: asString(j['fulfillment_model']),
      items: asMapList(j['items']).map(OrderItem.fromJson).toList(),
      trackingNumber: asString(j['tracking_number']) ?? asString(tracking['tracking_number']),
      carrier: carrier is Map ? asString(carrier['name']) : asString(carrier),
      estimatedDate: d(j['estimated_delivery_date'] ?? tracking['estimated_delivery_date']),
      shippedAt: d(j['shipped_at'] ?? tracking['shipped_at']),
      deliveredAt: d(j['delivered_at'] ?? tracking['delivered_at']),
      events: [
        ...asMapList(j['timeline']).map(TimelineEvent.fromJson),
        if (asMapList(j['timeline']).isEmpty) ...asMapList(tracking['events']).map(TimelineEvent.fromJson),
      ],
      agentName: asString(agent?['name']),
      otpRequired: asBool(agent?['otp_required']),
      otpVerified: asBool(agent?['otp_verified']),
      subtotal: asNum(j['subtotal']),
      shipping: asNum(j['shipping']),
    );
  }
}

/// `/orders` list item and `/orders/{n}` detail (superset).
class Order {
  const Order({
    required this.number,
    this.status = 'placed',
    this.statusLabel = Translated.empty,
    this.paymentMethod,
    this.paymentStatus,
    this.currency = 'AED',
    this.total = 0,
    this.placedAt,
    this.summary = const {},
    this.address = const {},
    this.subOrders = const [],
    this.bankTransfer,
    this.refunds = const [],
  });

  final String number;
  final String status;
  final Translated statusLabel;
  final String? paymentMethod;
  final String? paymentStatus;
  final String currency;
  final num total;
  final DateTime? placedAt;

  /// `summary` (detail) or the flat money keys (list) — for [PriceBreakdown.fromOrderSummary].
  final Map<String, dynamic> summary;
  final Map<String, dynamic> address;
  final List<SubOrder> subOrders;
  final Map<String, dynamic>? bankTransfer;
  final List<Map<String, dynamic>> refunds;

  List<OrderItem> get items => [for (final s in subOrders) ...s.items];
  int get itemCount => items.fold(0, (s, i) => s + i.quantity);

  /// Customer can cancel before anything ships (server re-checks).
  bool get canCancel => const {'placed', 'confirmed', 'pending_payment', 'processing'}.contains(status);
  bool get canReturn => items.any((i) => i.canReturn);
  bool get canReview => items.any((i) => i.canReview);
  bool get isDelivered => const {'delivered', 'completed', 'partially_delivered'}.contains(status);

  DateTime? get estimatedDate {
    final dates = [for (final s in subOrders) ?s.estimatedDate]..sort();
    return dates.isEmpty ? null : dates.first;
  }

  DateTime? get deliveredAt {
    final dates = [for (final s in subOrders) ?s.deliveredAt]..sort();
    return dates.isEmpty ? null : dates.last;
  }

  /// Address one-liner from the snapshot (city may be `{ar,en}` or a string).
  String addressLine(String lang) {
    final a = address;
    final city = a['city'] is Map ? Translated.parse(a['city']).resolve(lang) : asString(a['city']);
    return [
      [asString(a['building']), asString(a['street_address']), asString(a['area'])].whereType<String>().join(', '),
      ?city,
      ?asString(a['recipient_phone']),
    ].where((s) => s.isNotEmpty).join(' · ');
  }

  factory Order.fromJson(Map<String, dynamic> j) {
    final summary = asMap(j['summary']) ??
        {
          for (final k in ['subtotal', 'discount', 'shipping', 'tax', 'cod_fee', 'total', 'coupon_code_used']) k: j[k],
        };
    return Order(
      number: asString(j['order_number']) ?? '',
      status: asString(j['status']) ?? 'placed',
      statusLabel: Translated(en: asString(j['status_label_en']), ar: asString(j['status_label_ar'])),
      paymentMethod: asString(j['payment_method']),
      paymentStatus: asString(j['payment_status']),
      currency: asString(j['currency']) ?? 'AED',
      total: asNum(summary['total']) ?? asNum(j['total']) ?? 0,
      placedAt: DateTime.tryParse(asString(j['placed_at']) ?? ''),
      summary: summary,
      address: asMap(j['shipping_address']) ?? const {},
      subOrders: asMapList(j['sub_orders']).map(SubOrder.fromJson).toList(),
      bankTransfer: asMap(j['bank_transfer_details']),
      refunds: asMapList(j['refunds']),
    );
  }
}

/// `/api-orders/{n}/invoice`.
class Invoice {
  const Invoice({required this.order, required this.lines});
  final Order order;

  /// Per seller: (seller, items).
  final List<(String, List<InvoiceLine>)> lines;

  factory Invoice.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return Invoice(
      order: Order.fromJson(j),
      lines: [
        for (final s in asMapList(j['sub_orders']))
          (asString(s['vendor_name']) ?? '', asMapList(s['items']).map(InvoiceLine.fromJson).toList()),
      ],
    );
  }
}

class InvoiceLine {
  const InvoiceLine({required this.name, this.sku, this.quantity = 1, this.unitPrice = 0, this.tax = 0, this.discount = 0, this.total = 0});
  final Translated name;
  final String? sku;
  final int quantity;
  final num unitPrice;
  final num tax;
  final num discount;
  final num total;

  factory InvoiceLine.fromJson(Map<String, dynamic> j) => InvoiceLine(
        name: Translated.field(j, 'name'),
        sku: asString(j['sku']),
        quantity: asInt(j['quantity']) ?? 1,
        unitPrice: asNum(j['unit_price']) ?? 0,
        tax: asNum(j['line_tax']) ?? 0,
        discount: asNum(j['line_discount']) ?? 0,
        total: asNum(j['line_total']) ?? 0,
      );
}

class ReturnRequest {
  const ReturnRequest({required this.number, this.orderNumber, this.status, this.reason, this.type, this.refundAmount, this.createdAt, this.rejection});
  final String number;
  final String? orderNumber;
  final String? status;
  final String? reason;
  final String? type;
  final num? refundAmount;
  final DateTime? createdAt;
  final String? rejection;

  factory ReturnRequest.fromJson(Map<String, dynamic> j) => ReturnRequest(
        number: asString(j['return_number']) ?? '',
        orderNumber: asString(j['order_number']),
        status: asString(j['status']),
        reason: asString(j['reason']),
        type: asString(j['return_type']),
        refundAmount: asNum(j['refund_amount']),
        createdAt: DateTime.tryParse(asString(j['created_at']) ?? ''),
        rejection: asString(j['rejection_reason']),
      );
}

class Dispute {
  const Dispute({required this.number, this.orderNumber, this.status, this.reason, this.description, this.messages = const []});
  final String number;
  final String? orderNumber;
  final String? status;
  final String? reason;
  final String? description;
  final List<DisputeMessage> messages;

  factory Dispute.fromJson(Map<String, dynamic> j) => Dispute(
        number: asString(j['dispute_number']) ?? '',
        orderNumber: asString(j['order_number']) ?? asString(asMap(j['order'])?['order_number']),
        status: asString(j['status']),
        reason: asString(j['reason']),
        description: asString(j['description']),
        messages: asMapList(j['messages']).map(DisputeMessage.fromJson).toList(),
      );
}

class DisputeMessage {
  const DisputeMessage({required this.body, this.fromCustomer = false, this.author, this.at});
  final String body;
  final bool fromCustomer;
  final String? author;
  final DateTime? at;

  factory DisputeMessage.fromJson(Map<String, dynamic> j) {
    final type = asString(j['sender_role']) ?? asString(j['sender_type']) ?? asString(j['author_type']) ?? '';
    return DisputeMessage(
      body: asString(j['message']) ?? asString(j['body']) ?? '',
      fromCustomer: type.toLowerCase().contains('customer') || asBool(j['is_customer']) || asBool(j['is_mine']),
      author: asString(j['sender_name']) ?? asString(j['author_name']),
      at: DateTime.tryParse(asString(j['created_at']) ?? ''),
    );
  }
}

/// Order status filter chips → API `status` values.
const orderStatusFilters = <String?>[null, 'placed', 'shipped', 'delivered', 'cancelled'];

/// Return reasons (`ReturnRequestReason`) and dispute reasons (`DisputeReason`).
const returnReasons = ['changed_mind', 'wrong_item', 'defective', 'damaged', 'not_as_described', 'size_issue', 'quality_issue', 'arrived_late', 'other'];
const returnTypes = ['refund', 'exchange', 'store_credit'];
const disputeReasons = [
  'item_not_received',
  'item_damaged',
  'item_not_as_described',
  'counterfeit',
  'wrong_item',
  'quality_issue',
  'seller_unresponsive',
  'refund_not_received',
  'other',
];
