import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_interceptors.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/app_prefs.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';

/// One storefront AI switch from `GET ai/features`.
class AiFeatureFlag {
  const AiFeatureFlag({this.enabled = false, this.requiresLogin = false, this.available = false});

  final bool enabled;
  final bool requiresLogin;

  /// Enabled and allowed for this visitor (signed in, or guests allowed).
  final bool available;

  /// Show the entry point: available now, or enabled but needs sign-in.
  bool get visible => enabled;

  factory AiFeatureFlag.fromJson(Object? v) {
    final j = asMap(v) ?? const {};
    return AiFeatureFlag(
      enabled: asBool(j['enabled']),
      requiresLogin: asBool(j['requires_login']),
      available: asBool(j['available']),
    );
  }
}

/// `GET ai/features` — which AI entry points the app may show.
class AiFeatures {
  const AiFeatures({this.imageSearch = const AiFeatureFlag(), this.assistant = const AiFeatureFlag(), this.tryOn = const AiFeatureFlag()});

  final AiFeatureFlag imageSearch;
  final AiFeatureFlag assistant;
  final AiFeatureFlag tryOn;

  static const none = AiFeatures();

  factory AiFeatures.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return AiFeatures(
      imageSearch: AiFeatureFlag.fromJson(j['image_search']),
      assistant: AiFeatureFlag.fromJson(j['assistant']),
      tryOn: AiFeatureFlag.fromJson(j['tryon']),
    );
  }
}

/// `POST ai/image-search` result (cards use the listing ProductCard shape).
class ImageSearchResult {
  const ImageSearchResult({required this.queryId, required this.items, this.refineQuery = '', this.detected = ''});

  final String queryId;
  final List<ProductSummary> items;

  /// Short localized keywords for a "Search for …" text search.
  final String refineQuery;
  final String detected;

  factory ImageSearchResult.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return ImageSearchResult(
      queryId: asString(j['query_id']) ?? '',
      items: asMapList(j['items']).map(ProductSummary.fromJson).where((p) => p.listingId.isNotEmpty).toList(),
      refineQuery: (asString(j['refine_query']) ?? '').trim(),
      detected: asString(j['detected']) ?? '',
    );
  }
}

/// Assistant pick: a product card plus the AI's one-line reason.
class AssistantPick {
  const AssistantPick(this.product, this.reason);
  final ProductSummary product;
  final String? reason;
}

/// `POST ai/assistant/messages` reply.
class AssistantReply {
  const AssistantReply({required this.conversationId, required this.reply, this.items = const [], this.chips = const [], this.overBudget = false});

  final String conversationId;
  final String reply;
  final List<AssistantPick> items;
  final List<String> chips;
  final bool overBudget;

  factory AssistantReply.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return AssistantReply(
      conversationId: asString(j['conversation_id']) ?? '',
      reply: asString(j['reply']) ?? '',
      items: asMapList(j['items'])
          .map((m) => AssistantPick(ProductSummary.fromJson(m), asString(m['ai_reason'])))
          .where((p) => p.product.listingId.isNotEmpty)
          .toList(),
      chips: (j['chips'] is List ? j['chips'] as List : const []).map((e) => '$e'.trim()).where((s) => s.isNotEmpty).toList(),
      overBudget: asBool(j['over_budget']),
    );
  }
}

/// `GET ai/try-on/availability/{type}/{id}`.
class TryOnAvailability {
  const TryOnAvailability({
    this.available = false,
    this.type,
    this.requiresLogin = true,
    this.signedIn = false,
    this.remainingToday = 0,
    this.retentionHours = 24,
  });

  final bool available;

  /// glasses | watch | apparel | abaya | shoes.
  final String? type;
  final bool requiresLogin;
  final bool signedIn;
  final int remainingToday;
  final int retentionHours;

  bool get needsLogin => requiresLogin && !signedIn;

  factory TryOnAvailability.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return TryOnAvailability(
      available: asBool(j['available']),
      type: asString(j['type']),
      requiresLogin: asBool(j['requires_login']),
      signedIn: asBool(j['signed_in']),
      remainingToday: asInt(j['remaining_today']) ?? 0,
      retentionHours: asInt(j['retention_hours']) ?? 24,
    );
  }
}

/// `ai/try-on/{id}` session.
class TryOnSession {
  const TryOnSession({required this.id, required this.status, this.resultUrl, this.error});

  final String id;

  /// queued | processing | completed | failed.
  final String status;
  final String? resultUrl;
  final String? error;

  bool get isCompleted => status == 'completed';
  bool get isFailed => status == 'failed';

  TryOnSession withoutResult() => TryOnSession(id: id, status: status, error: error);

  factory TryOnSession.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return TryOnSession(
      id: asString(j['id']) ?? '',
      status: asString(j['status']) ?? 'queued',
      resultUrl: asString(j['result_url']),
      error: asString(j['error']),
    );
  }
}

/// Nawy AI storefront endpoints (`/{site}/ai/*`), same contract as the web
/// (`frontend/src/services/ai.ts`). Every call sends `X-Device-Id` (stable guest
/// identity for daily limits and conversation ownership).
class AiRepository {
  AiRepository(this._api, this._deviceId);

  final ApiClient _api;
  final String Function() _deviceId;

  Future<AiFeatures> features() async => AiFeatures.fromJson(await _send('GET', '/ai/features'));

  Future<ImageSearchResult> imageSearch(Uint8List bytes, String filename) async {
    final body = FormData.fromMap({'image': MultipartFile.fromBytes(bytes, filename: _name(filename))});
    return ImageSearchResult.fromJson(await _send('POST', '/ai/image-search', body: body));
  }

  Future<void> imageSearchClick(String queryId, String productId) =>
      _send('POST', '/ai/image-search/$queryId/click', body: {'product_id': productId});

  Future<AssistantReply> sendAssistantMessage(String text, {String? conversationId}) async => AssistantReply.fromJson(
        await _send('POST', '/ai/assistant/messages', body: {'text': text, 'conversation_id': ?conversationId}),
      );

  Future<void> deleteConversation(String id) => _send('DELETE', '/ai/assistant/conversations/$id');

  Future<TryOnAvailability> tryOnAvailability(String listingType, String listingId) async =>
      TryOnAvailability.fromJson(await _send('GET', '/ai/try-on/availability/$listingType/$listingId'));

  Future<TryOnSession> startTryOn(Uint8List bytes, String filename, {required String listingType, required String listingId}) async {
    final body = FormData.fromMap({
      'photo': MultipartFile.fromBytes(bytes, filename: _name(filename)),
      'listing_type': listingType,
      'listing_id': listingId,
      'consent': '1',
    });
    return TryOnSession.fromJson(await _send('POST', '/ai/try-on', body: body));
  }

  Future<TryOnSession> tryOnSession(String id) async => TryOnSession.fromJson(await _send('GET', '/ai/try-on/$id'));

  Future<void> deleteTryOn(String id) => _send('DELETE', '/ai/try-on/$id');

  Future<void> tryOnFeedback(String id, int rating) => _send('POST', '/ai/try-on/$id/feedback', body: {'rating': rating});

  /// The API checks the extension (jpg, png, webp, heic); web picks may have none.
  static String _name(String name) {
    final n = name.split(RegExp(r'[/\\]')).last;
    return RegExp(r'\.(jpe?g|png|webp|heic|heif)$', caseSensitive: false).hasMatch(n) ? n : 'photo.jpg';
  }

  Future<Object?> _send(String method, String path, {Object? body}) async {
    try {
      final res = await _api.dio.request<dynamic>(
        _api.url(path),
        data: body,
        options: Options(
          method: method,
          contentType: body is FormData ? null : Headers.jsonContentType,
          headers: {'X-Device-Id': _deviceId()},
          extra: {ApiExtra.site: _api.site()},
          // AI uploads can take a while (caption + embeddings).
          receiveTimeout: const Duration(seconds: 90),
        ),
      );
      return ApiClient.unwrapEnvelope(res.statusCode, res.data);
    } on DioException catch (e) {
      throw _aiError(e);
    }
  }

  /// AI errors (`{success:false, message, reason}`) are friendly and localized
  /// even on 503 (provider off / not configured), so keep their message where
  /// [ApiException] would drop a 5xx message.
  static ApiException _aiError(DioException e) {
    final base = ApiException.fromDio(e);
    final body = e.response?.data;
    if (base.message == null && body is Map && body['reason'] is String && body['message'] is String) {
      return ApiException(kind: base.kind, message: body['message'] as String, statusCode: base.statusCode, code: body['reason'] as String);
    }
    return base;
  }
}

final aiRepositoryProvider = Provider<AiRepository>((ref) {
  final prefs = ref.read(appPrefsProvider);
  return AiRepository(ref.read(apiClientProvider), () => prefs.sessionId);
});
