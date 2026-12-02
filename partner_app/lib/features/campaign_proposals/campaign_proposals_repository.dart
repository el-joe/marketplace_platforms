import '../../core/api/api_client.dart';
import '../../shared/models/paginated.dart';

/// Vendor campaign proposals (M2-18) — `/api/partner/v1/campaign-proposals/*`.
class CampaignProposalsRepository {
  final ApiClient _client = ApiClient.instance;

  Future<Paginated<Map<String, dynamic>>> list({String? status}) {
    return _client.request<Paginated<Map<String, dynamic>>>(
      (dio) => dio.get('/campaign-proposals', queryParameters: {'per_page': 50, if (status != null && status.isNotEmpty) 'status': status}),
      parse: (data) => Paginated.fromJson(data as Map<String, dynamic>, (json) => json),
    );
  }

  /// Active listings, banner slots and option lists for the wizard.
  Future<Map<String, dynamic>> formData() {
    return _client.request<Map<String, dynamic>>(
      (dio) => dio.get('/campaign-proposals/form-data'),
      parse: (data) => data as Map<String, dynamic>,
    );
  }

  Future<Map<String, dynamic>> show(String id) {
    return _client.request<Map<String, dynamic>>(
      (dio) => dio.get('/campaign-proposals/$id'),
      parse: (data) => data as Map<String, dynamic>,
    );
  }

  /// Creates ([id] null) or updates a draft / "changes requested" proposal.
  /// [submit] sends it to Nawy for review right after saving.
  Future<Map<String, dynamic>> save(Map<String, dynamic> body, {String? id, bool submit = false}) {
    final payload = {...body, 'action': submit ? 'submit' : 'draft'};
    return _client.request<Map<String, dynamic>>(
      (dio) => id == null ? dio.post('/campaign-proposals', data: payload) : dio.put('/campaign-proposals/$id', data: payload),
      parse: (data) => data as Map<String, dynamic>,
    );
  }

  Future<void> withdraw(String id) {
    return _client.request<void>((dio) => dio.post('/campaign-proposals/$id/withdraw'), parse: (_) {});
  }

  Future<Map<String, dynamic>> sendMessage(String id, String body) {
    return _client.request<Map<String, dynamic>>(
      (dio) => dio.post('/campaign-proposals/$id/messages', data: {'body': body}),
      parse: (data) => data as Map<String, dynamic>,
    );
  }
}
