import 'package:flutter/material.dart';

import '../state/paged_notifier.dart';
import 'empty_state.dart';
import 'error_view.dart';

/// List body for a [PagedNotifier]: loading / error / empty states,
/// pull-to-refresh, and the next page loaded near the end of the scroll.
class PagedListView<T> extends StatelessWidget {
  const PagedListView({
    super.key,
    required this.state,
    required this.notifier,
    required this.itemBuilder,
    required this.emptyMessage,
    this.emptyIcon = Icons.inbox_outlined,
    this.header,
  });

  final PagedState<T> state;
  final PagedNotifier<T> notifier;
  final Widget Function(BuildContext context, T item) itemBuilder;
  final String emptyMessage;
  final IconData emptyIcon;

  /// Shown above the rows (stats, summary); also shown when the list is empty.
  final Widget? header;

  @override
  Widget build(BuildContext context) {
    if (state.isLoading && state.items.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (state.error != null && state.items.isEmpty) {
      return ErrorView(error: state.error!, onRetry: notifier.refresh);
    }
    final hasHeader = header != null;
    if (state.items.isEmpty) {
      return RefreshIndicator(
        onRefresh: notifier.refresh,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          children: [
            if (hasHeader) header!,
            SizedBox(height: hasHeader ? 24 : 100),
            EmptyState(message: emptyMessage, icon: emptyIcon),
          ],
        ),
      );
    }
    final offset = hasHeader ? 1 : 0;
    return RefreshIndicator(
      onRefresh: notifier.refresh,
      child: NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.extentAfter < 300) notifier.loadMore();
          return false;
        },
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          itemCount: state.items.length + offset + (state.hasMore ? 1 : 0),
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (context, i) {
            if (hasHeader && i == 0) return header!;
            final index = i - offset;
            if (index >= state.items.length) {
              return const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              );
            }
            return itemBuilder(context, state.items[index]);
          },
        ),
      ),
    );
  }
}
