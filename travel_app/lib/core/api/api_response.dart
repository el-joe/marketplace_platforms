import 'package:dio/dio.dart';

import '../utils/json.dart';

/// Payload of a response: `data` for `{success, data}` envelopes
/// (ApiResponse), else the whole body (the hand-rolled `response()->json`
/// endpoints: finance, reports, performance, campaigns, bank accounts).
Map<String, dynamic> payload(Response<dynamic> res) {
  final body = asMap(res.data);
  if (body.containsKey('success')) return asMap(body['data']);
  return body;
}
