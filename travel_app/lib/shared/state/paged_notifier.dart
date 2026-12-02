import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/paginated.dart';

class PagedState<T> {
  const PagedState({
    this.items = const [],
    this.page = 0,
    this.lastPage = 1,
    this.total = 0,
    this.extra = const {},
    this.isLoading = true,
    this.isLoadingMore = false,
    this.error,
  });

  final List<T> items;
  final int page;
  final int lastPage;
  final int total;
  final Map<String, dynamic> extra;
  final bool isLoading;
  final bool isLoadingMore;
  final Object? error;

  bool get hasMore => page < lastPage;
}

/// Page-by-page list loader: first page on creation, [loadMore] appends.
class PagedNotifier<T> extends StateNotifier<PagedState<T>> {
  PagedNotifier(this._fetch) : super(PagedState<T>()) {
    refresh();
  }

  final Future<Paginated<T>> Function(int page) _fetch;

  Future<void> refresh() async {
    state = PagedState<T>(items: state.items, extra: state.extra, isLoading: state.items.isEmpty);
    try {
      final first = await _fetch(1);
      if (!mounted) return;
      state = PagedState<T>(
        items: first.items,
        page: first.currentPage,
        lastPage: first.lastPage,
        total: first.total,
        extra: first.extra,
        isLoading: false,
      );
    } catch (e) {
      if (!mounted) return;
      state = PagedState<T>(error: e, isLoading: false);
    }
  }

  Future<void> loadMore() async {
    if (state.isLoading || state.isLoadingMore || !state.hasMore) return;
    final current = state;
    state = PagedState<T>(
      items: current.items,
      page: current.page,
      lastPage: current.lastPage,
      total: current.total,
      extra: current.extra,
      isLoading: false,
      isLoadingMore: true,
    );
    try {
      final next = await _fetch(current.page + 1);
      if (!mounted) return;
      state = PagedState<T>(
        items: [...current.items, ...next.items],
        page: next.currentPage,
        lastPage: next.lastPage,
        total: next.total,
        extra: current.extra,
        isLoading: false,
      );
    } catch (_) {
      if (!mounted) return;
      state = PagedState<T>(
        items: current.items,
        page: current.page,
        lastPage: current.lastPage,
        total: current.total,
        extra: current.extra,
        isLoading: false,
      );
    }
  }

  /// Local edit of loaded rows (e.g. mark a notification read).
  void updateItems(List<T> Function(List<T> items) edit) {
    final c = state;
    state = PagedState<T>(
      items: edit(c.items),
      page: c.page,
      lastPage: c.lastPage,
      total: c.total,
      extra: c.extra,
      isLoading: c.isLoading,
      isLoadingMore: c.isLoadingMore,
      error: c.error,
    );
  }
}
