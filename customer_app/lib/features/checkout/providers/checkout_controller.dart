import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../data/checkout_models.dart';

/// Choices made across the checkout steps. Lives as long as the app (the
/// steps are separate routes); [reset] after an order is placed.
class CheckoutState {
  const CheckoutState({
    this.addressId,
    this.receiverId,
    this.gateway,
    this.useWallet = false,
    this.loyaltyPoints = 0,
    this.deliveryInstruction,
    this.notes = '',
    this.idempotencyKey,
    this.contractAcceptances = const {},
  });

  final int? addressId;

  /// null = deliver to the address contact.
  final String? receiverId;
  final PaymentGateway? gateway;
  final bool useWallet;

  /// Nawy points to redeem on this order (0 = none). Sent as
  /// `loyalty_points_to_use` on place-order.
  final num loyaltyPoints;
  final String? deliveryInstruction;
  final String notes;

  /// One key per place-order *attempt*. A retry after a network error reuses
  /// it (so the server can't create the order twice); a fresh attempt after a
  /// definite rejection gets a new one.
  final String? idempotencyKey;

  /// marketer id → acceptance id of their contract, sent with place-order.
  final Map<String, String> contractAcceptances;

  CheckoutState copyWith({
    int? addressId,
    String? receiverId,
    bool clearReceiver = false,
    PaymentGateway? gateway,
    bool? useWallet,
    num? loyaltyPoints,
    String? deliveryInstruction,
    String? notes,
    String? idempotencyKey,
    bool clearKey = false,
    Map<String, String>? contractAcceptances,
  }) =>
      CheckoutState(
        addressId: addressId ?? this.addressId,
        receiverId: clearReceiver ? null : (receiverId ?? this.receiverId),
        gateway: gateway ?? this.gateway,
        useWallet: useWallet ?? this.useWallet,
        loyaltyPoints: loyaltyPoints ?? this.loyaltyPoints,
        deliveryInstruction: deliveryInstruction ?? this.deliveryInstruction,
        notes: notes ?? this.notes,
        idempotencyKey: clearKey ? null : (idempotencyKey ?? this.idempotencyKey),
        contractAcceptances: contractAcceptances ?? this.contractAcceptances,
      );
}

class CheckoutController extends Notifier<CheckoutState> {
  @override
  CheckoutState build() => const CheckoutState();

  void setAddress(int id) => state = state.copyWith(addressId: id);
  void setReceiver(String? id) => state = id == null ? state.copyWith(clearReceiver: true) : state.copyWith(receiverId: id);
  void setGateway(PaymentGateway g) => state = state.copyWith(gateway: g, clearKey: true);
  void setUseWallet(bool v) => state = state.copyWith(useWallet: v, clearKey: true);
  void setLoyaltyPoints(num points) => state = state.copyWith(loyaltyPoints: points < 0 ? 0 : points, clearKey: true);
  void setInstruction(String key) => state = state.copyWith(deliveryInstruction: key);
  void setNotes(String v) => state = state.copyWith(notes: v);

  /// The body of place-order changes with the acceptances: a new attempt key.
  void acceptContract(String marketerId, String acceptanceId) =>
      state = state.copyWith(contractAcceptances: {...state.contractAcceptances, marketerId: acceptanceId}, clearKey: true);

  /// The key for this attempt (created on first use).
  String attemptKey() {
    final k = state.idempotencyKey ?? const Uuid().v4();
    state = state.copyWith(idempotencyKey: k);
    return k;
  }

  /// After a definite (4xx) rejection the next attempt is a new one.
  void newAttempt() => state = state.copyWith(clearKey: true);

  void reset() => state = const CheckoutState();
}

final checkoutProvider = NotifierProvider<CheckoutController, CheckoutState>(CheckoutController.new);
