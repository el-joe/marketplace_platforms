import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../shared/models/paginated.dart';
import 'campaign_proposals_repository.dart';

final campaignProposalsRepositoryProvider = Provider((ref) => CampaignProposalsRepository());

final campaignProposalsStatusFilterProvider = StateProvider<String?>((ref) => null);

final campaignProposalsProvider = AsyncNotifierProvider<CampaignProposalsNotifier, Paginated<Map<String, dynamic>>>(
  CampaignProposalsNotifier.new,
);

class CampaignProposalsNotifier extends AsyncNotifier<Paginated<Map<String, dynamic>>> {
  CampaignProposalsRepository get _repository => ref.read(campaignProposalsRepositoryProvider);

  @override
  Future<Paginated<Map<String, dynamic>>> build() {
    final status = ref.watch(campaignProposalsStatusFilterProvider);
    return _repository.list(status: status);
  }

  Future<void> refresh() async {
    final status = ref.read(campaignProposalsStatusFilterProvider);
    state = await AsyncValue.guard(() => _repository.list(status: status));
  }
}

final campaignProposalDetailProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, id) => ref.read(campaignProposalsRepositoryProvider).show(id),
);

final campaignProposalFormDataProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.read(campaignProposalsRepositoryProvider).formData(),
);
