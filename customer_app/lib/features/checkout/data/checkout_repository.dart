import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/utils/json.dart';
import '../../auth/providers/auth_controller.dart';
import 'checkout_models.dart';

/// Checkout calls (API_CONTRACT §6.2, JWT). **Local backend only (PLAN §8).**
class CheckoutRepository {
  CheckoutRepository(this._api);
  final ApiClient _api;

  // Addresses
  Future<List<Address>> addresses() =>
      _api.get('/addresses', parse: (d) => asMapList(d is Map ? (d['items'] ?? d['addresses']) : d).map(Address.fromJson).toList());
  Future<Address> createAddress(AddressInput a) => _api.post('/addresses', body: a.toJson(), parse: (d) => Address.fromJson(asMap(d)!));
  Future<Address> updateAddress(int id, AddressInput a) => _api.put('/addresses/$id', body: a.toJson(), parse: (d) => Address.fromJson(asMap(d)!));
  Future<void> deleteAddress(int id) => _api.delete('/addresses/$id', parse: (_) {});

  Future<List<City>> cities(String site) =>
      _api.get('/countries/$site/cities', scope: ApiScope.global, parse: (d) => asMapList(d).map(City.fromJson).toList());

  // Receivers ("deliver to someone else")
  Future<List<Receiver>> receivers() => _api.get('/receivers', parse: (d) => asMapList(d).map(Receiver.fromJson).toList());
  Future<Receiver> createReceiver(String name, String phone) =>
      _api.post('/receivers', body: {'name': name.trim(), 'phone': phone.replaceAll(' ', '')}, parse: (d) => Receiver.fromJson(asMap(d)!));

  /// Delivery options valid for one listing: the PDP's `delivery_options`.
  Future<List<ShippingOption>> deliveryOptions(String listingId) => _api.get('/l/$listingId',
      parse: (d) => asMapList(asMap(d)?['delivery_options']).map(ShippingOption.fromDeliveryOption).where((o) => o.id.isNotEmpty).toList());

  /// Country gateways (public). The payment step prefers `prepare`'s list,
  /// which drops unconfigured gateways and COD for cross-border carts.
  Future<List<PaymentGateway>> gateways() => _api.get('/payment-gateways',
      parse: (d) => asMapList(asMap(d)?['gateways']).map((j) => PaymentGateway.fromJson(j, storageBase: _api.apiBase)).toList());

  /// BNPL / card offers for the total (`payment-options`); empty on uae (G8).
  Future<List<Map<String, dynamic>>> paymentOptions(num total) =>
      _api.get('/checkout/payment-options', query: {'order_total': total}, parse: (d) => asMapList(asMap(d)?['payment_options']));

  Future<CheckoutPreview> prepare({required int addressId, required String gatewayId, String? receiverId, num loyaltyPoints = 0}) => _api.post(
        '/checkout/prepare',
        body: {
          'address_id': addressId,
          'country_payment_gateway_id': gatewayId,
          'receiver_id': ?receiverId,
          if (loyaltyPoints > 0) 'loyalty_points_to_use': loyaltyPoints,
        },
        parse: CheckoutPreview.fromJson,
      );

  Future<PlaceOrderResult> placeOrder({
    required int addressId,
    required String gatewayId,
    required String idempotencyKey,
    String? receiverId,
    num walletAmount = 0,
    num loyaltyPoints = 0,
    String? deliveryInstruction,
    String? notes,
  }) =>
      _api.post(
        '/checkout/place-order',
        body: {
          'address_id': addressId,
          'country_payment_gateway_id': gatewayId,
          'idempotency_key': idempotencyKey,
          'receiver_id': ?receiverId,
          if (walletAmount > 0) 'wallet_amount_to_use': walletAmount,
          if (loyaltyPoints > 0) 'loyalty_points_to_use': loyaltyPoints,
          'delivery_instruction': ?deliveryInstruction,
          if (notes != null && notes.trim().isNotEmpty) 'customer_notes': notes.trim(),
        },
        parse: PlaceOrderResult.fromJson,
      );

  /// Gift card → wallet (then pay with wallet credit). API_CONTRACT §6.2.
  Future<void> redeemGiftCard(String code) =>
      _api.post('/gift-card-wallet/redeem-gift-card', body: {'code': code.trim()}, parse: (_) {});
}

final checkoutRepositoryProvider = Provider((ref) => CheckoutRepository(ref.watch(apiClientProvider)));

/// The signed-in customer's address book, re-read when the customer changes (P7).
final addressesProvider = FutureProvider<List<Address>>((ref) {
  ref.watch(authProvider.select((s) => s.customer?.id));
  return ref.watch(checkoutRepositoryProvider).addresses();
});

final citiesProvider = FutureProvider<List<City>>((ref) {
  final site = currentSiteCode(ref.watch(siteProvider));
  return ref.watch(checkoutRepositoryProvider).cities(site);
});

final receiversProvider = FutureProvider<List<Receiver>>((ref) => ref.watch(checkoutRepositoryProvider).receivers());
