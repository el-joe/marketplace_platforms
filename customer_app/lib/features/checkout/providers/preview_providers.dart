import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../cart/providers/cart_controller.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';

/// Country gateways (public list). Only used to pick a provisional gateway for
/// the first `prepare` call (which requires one).
final countryGatewaysProvider = FutureProvider<List<PaymentGateway>>((ref) => ref.watch(checkoutRepositoryProvider).gateways());

typedef PreviewKey = ({int addressId, String gatewayId, String? receiverId});

/// `POST /checkout/prepare`. Re-runs whenever the cart changes (shipping
/// method, coupon, wallet...).
final checkoutPreviewProvider = FutureProvider.family<CheckoutPreview, PreviewKey>((ref, k) async {
  await ref.watch(cartProvider.future);
  return ref.watch(checkoutRepositoryProvider).prepare(addressId: k.addressId, gatewayId: k.gatewayId, receiverId: k.receiverId);
});

typedef PointsPreviewKey = ({PreviewKey base, num points});

/// `POST /checkout/prepare` with `loyalty_points_to_use`: the server's exact
/// points discount and the totals after it (same calculation as place-order).
/// Errors carry the server's validation message.
final checkoutPointsPreviewProvider = FutureProvider.family<CheckoutPreview, PointsPreviewKey>((ref, k) async {
  await ref.watch(cartProvider.future);
  final b = k.base;
  return ref
      .watch(checkoutRepositoryProvider)
      .prepare(addressId: b.addressId, gatewayId: b.gatewayId, receiverId: b.receiverId, loyaltyPoints: k.points);
});

/// BNPL / card offers for a total (shown only when the API returns some, G8).
final paymentOptionsProvider = FutureProvider.family<List<Map<String, dynamic>>, num>(
  (ref, total) => ref.watch(checkoutRepositoryProvider).paymentOptions(total),
);

/// Provisional gateway for the payment step's first `prepare`: COD, else the first.
PaymentGateway? provisionalGateway(List<PaymentGateway> list) {
  if (list.isEmpty) return null;
  return list.firstWhere((g) => g.isCod, orElse: () => list.first);
}
