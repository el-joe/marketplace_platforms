import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/utils/json.dart';
import 'order_models.dart';

/// A picked photo (bytes, so it works on web too).
class PickedPhoto {
  const PickedPhoto(this.name, this.bytes);
  final String name;
  final Uint8List bytes;
}

/// Orders, tracking, invoice, cancel, returns, reviews, disputes
/// (API_CONTRACT §9, JWT). **Writes: local backend only (PLAN §8).**
class OrdersRepository {
  OrdersRepository(this._api);
  final ApiClient _api;

  Future<Paginated<Order>> list({String? status, int page = 1}) =>
      _api.getPage('/orders', query: {'status': ?status}, page: page, item: Order.fromJson);

  Future<Order> detail(String n) => _api.get('/orders/$n', parse: (d) => Order.fromJson(asMap(d) ?? const {}));

  /// Success screen (`checkout/{n}/confirmation`).
  Future<Order> confirmation(String n) => _api.get('/checkout/$n/confirmation', parse: (d) => Order.fromJson(asMap(d) ?? const {}));

  /// Per sub-order timeline. The path segment is the **sub-order number**
  /// although the route names it `{id}` (G28).
  Future<SubOrder> trackSubOrder(String subOrderNumber) =>
      _api.post('/sub-orders/$subOrderNumber/track', parse: (d) => SubOrder.fromJson(asMap(d) ?? const {}));

  /// Invoice data. The working path is `/api-orders/{n}/invoice` (G4).
  Future<Invoice> invoice(String n) => _api.get('/api-orders/$n/invoice', parse: Invoice.fromJson);

  Future<void> cancel(String n, String reason) => _api.post('/orders/$n/cancel', body: {'reason': reason}, parse: (_) {});

  Future<ReturnRequest> requestReturn(String n, {required List<String> itemIds, required String reason, required String type, String? comments}) =>
      _api.post(
        '/orders/$n/returns',
        body: {'order_item_ids': itemIds, 'reason': reason, 'return_type': type, if (comments != null && comments.trim().isNotEmpty) 'comments': comments.trim()},
        parse: (d) => ReturnRequest.fromJson(asMap(d) ?? const {}),
      );

  /// Return photos go as messages with an attachment (the create endpoint has
  /// no image field — G29).
  Future<void> returnMessage(String returnNumber, String message, {PickedPhoto? photo}) => _api.post(
        '/return-requests/$returnNumber/messages',
        scope: ApiScope.global,
        body: FormData.fromMap({
          'message': message,
          if (photo != null) 'attachment': MultipartFile.fromBytes(photo.bytes, filename: photo.name),
        }),
        parse: (_) {},
      );

  Future<Paginated<ReturnRequest>> returns({int page = 1}) => _api.getPage('/returns', page: page, item: ReturnRequest.fromJson);
  Future<ReturnRequest> returnDetail(String n) => _api.get('/returns/$n', parse: (d) => ReturnRequest.fromJson(asMap(d) ?? const {}));

  Future<void> review(String n, {required String orderItemId, required int rating, String? comment, List<PickedPhoto> photos = const []}) =>
      _api.post(
        '/orders/$n/reviews',
        body: FormData.fromMap({
          'order_item_id': orderItemId,
          'rating': rating,
          if (comment != null && comment.trim().isNotEmpty) 'comment': comment.trim(),
          for (final (i, p) in photos.indexed) 'images[$i]': MultipartFile.fromBytes(p.bytes, filename: p.name),
        }),
        parse: (_) {},
      );

  Future<Dispute> openDispute(String n, {required String reason, required String description}) => _api.post(
        '/orders/$n/disputes',
        body: {'reason': reason, 'description': description.trim()},
        parse: (d) => Dispute.fromJson(asMap(d) ?? const {}),
      );

  Future<Paginated<Dispute>> disputes({int page = 1}) => _api.getPage('/disputes', page: page, item: Dispute.fromJson);
  Future<Dispute> dispute(String n) => _api.get('/disputes/$n', parse: (d) => Dispute.fromJson(asMap(d) ?? const {}));
  Future<void> disputeMessage(String n, String message) =>
      _api.post('/disputes/$n/messages', body: {'message': message.trim()}, parse: (_) {});
}

final ordersRepositoryProvider = Provider((ref) => OrdersRepository(ref.watch(apiClientProvider)));

final orderDetailProvider = FutureProvider.family<Order, String>((ref, n) => ref.watch(ordersRepositoryProvider).detail(n));
final orderConfirmationProvider = FutureProvider.family<Order, String>((ref, n) => ref.watch(ordersRepositoryProvider).confirmation(n));
final subOrderTrackingProvider = FutureProvider.family<SubOrder, String>((ref, n) => ref.watch(ordersRepositoryProvider).trackSubOrder(n));
final invoiceProvider = FutureProvider.family<Invoice, String>((ref, n) => ref.watch(ordersRepositoryProvider).invoice(n));
final disputeProvider = FutureProvider.family<Dispute, String>((ref, n) => ref.watch(ordersRepositoryProvider).dispute(n));
final returnsProvider = FutureProvider<Paginated<ReturnRequest>>((ref) => ref.watch(ordersRepositoryProvider).returns());
final disputesProvider = FutureProvider<Paginated<Dispute>>((ref) => ref.watch(ordersRepositoryProvider).disputes());
final returnDetailProvider = FutureProvider.family<ReturnRequest, String>((ref, n) => ref.watch(ordersRepositoryProvider).returnDetail(n));
