import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'cart_controller.dart';

export 'cart_controller.dart' show cartProvider;

/// Cart tab badge = `cart.summary.item_count`, derived from [cartProvider]
/// so the badge and the Cart tab never disagree and only one `GET /cart` runs.
/// After any cart write, `ref.invalidate(cartProvider)` (or use
/// [CartController]'s methods, which refresh it themselves).
final cartCountProvider = FutureProvider<int>((ref) async {
  final cart = await ref.watch(cartProvider.future);
  return cart.itemCount;
});
