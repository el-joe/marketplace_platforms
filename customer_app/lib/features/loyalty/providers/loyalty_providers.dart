import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/loyalty_models.dart';
import '../data/loyalty_repository.dart';

/// Screen providers are autoDispose (the route is auth-guarded): each visit re-reads the server.
LoyaltyRepository _repo(Ref ref) => ref.watch(loyaltyRepositoryProvider);

final loyaltySummaryProvider = FutureProvider.autoDispose<LoyaltySummary>((ref) => _repo(ref).summary());
final storePurchasesProvider = FutureProvider.autoDispose<List<StorePurchase>>((ref) => _repo(ref).storePurchases());
final storePurchaseProvider = FutureProvider.autoDispose.family<StorePurchase, String>((ref, n) => _repo(ref).storePurchase(n));

/// Points history: the selected filter chip plus the pages loaded so far.
class LoyaltyHistory {
  const LoyaltyHistory({required this.filter, required this.items, required this.page, required this.hasMore, this.loadingMore = false});

  final LoyaltyFilter filter;
  final List<LoyaltyTxn> items;
  final int page;
  final bool hasMore;
  final bool loadingMore;

  LoyaltyHistory copyWith({List<LoyaltyTxn>? items, int? page, bool? hasMore, bool? loadingMore}) => LoyaltyHistory(
    filter: filter,
    items: items ?? this.items,
    page: page ?? this.page,
    hasMore: hasMore ?? this.hasMore,
    loadingMore: loadingMore ?? this.loadingMore,
  );
}

/// The selected history chip; the history reloads from page 1 when it changes.
class LoyaltyFilterController extends Notifier<LoyaltyFilter> {
  @override
  LoyaltyFilter build() => LoyaltyFilter.all;
  void set(LoyaltyFilter filter) => state = filter;
}

final loyaltyFilterProvider = NotifierProvider.autoDispose<LoyaltyFilterController, LoyaltyFilter>(LoyaltyFilterController.new);

class LoyaltyHistoryController extends AsyncNotifier<LoyaltyHistory> {
  @override
  Future<LoyaltyHistory> build() async {
    final filter = ref.watch(loyaltyFilterProvider);
    final page = await ref.read(loyaltyRepositoryProvider).transactions(filter: filter);
    return LoyaltyHistory(filter: filter, items: page.items, page: page.currentPage, hasMore: page.hasMore);
  }

  Future<void> loadMore() async {
    final current = state.value;
    if (current == null || !current.hasMore || current.loadingMore) return;
    state = AsyncData(current.copyWith(loadingMore: true));
    try {
      final next = await ref.read(loyaltyRepositoryProvider).transactions(filter: current.filter, page: current.page + 1);
      if (!ref.mounted || state.value?.filter != current.filter) return;
      state = AsyncData(current.copyWith(items: [...current.items, ...next.items], page: next.currentPage, hasMore: next.hasMore, loadingMore: false));
    } catch (_) {
      if (ref.mounted) state = AsyncData(current.copyWith(loadingMore: false));
    }
  }
}

final loyaltyHistoryProvider = AsyncNotifierProvider.autoDispose<LoyaltyHistoryController, LoyaltyHistory>(LoyaltyHistoryController.new);
