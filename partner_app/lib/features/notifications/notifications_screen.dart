import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'notifications_provider.dart';
import '../../core/i18n/locale_controller.dart';

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final notificationsAsync = ref.watch(notificationsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.notifications),
        actions: [
          TextButton(
            onPressed: () => ref.read(notificationsProvider.notifier).markAllRead(),
            child: Text(context.l10n.markAllRead),
          ),
        ],
      ),
      body: notificationsAsync.when(
        loading: () => const SkeletonList(leading: true),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : context.l10n.notificationsLoadFailed,
          onRetry: () => ref.read(notificationsProvider.notifier).refresh(),
        ),
        data: (paginated) => RefreshIndicator(
          onRefresh: () => ref.read(notificationsProvider.notifier).refresh(),
          child: paginated.items.isEmpty
              ? ListView(children: [
                  const SizedBox(height: 120),
                  EmptyState(message: context.l10n.noNotifications, icon: Icons.notifications_none),
                ])
              : ListView.separated(
                  padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 16),
                  itemCount: paginated.items.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 8),
                  itemBuilder: (context, index) {
                    final n = paginated.items[index];
                    return PCard(
                      onTap: n.isRead ? null : () => ref.read(notificationsProvider.notifier).markRead(n.id),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          IconTile(
                            icon: n.isRead ? Icons.notifications_none : Icons.notifications_active_outlined,
                            color: n.isRead ? AppTheme.textSecondary : AppTheme.primary,
                            size: 36,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(n.title,
                                    style: TextStyle(fontWeight: n.isRead ? FontWeight.normal : FontWeight.bold)),
                                if (n.body.isNotEmpty) ...[
                                  const SizedBox(height: 4),
                                  Text(n.body, style: const TextStyle(color: AppTheme.textSecondary)),
                                ],
                                const SizedBox(height: 4),
                                Text(DateFormatter.relative(n.createdAt),
                                    style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                              ],
                            ),
                          ),
                          if (!n.isRead)
                            Container(
                              width: 8,
                              height: 8,
                              margin: const EdgeInsetsDirectional.only(start: 8, top: 6),
                              decoration: const BoxDecoration(color: AppTheme.primary, shape: BoxShape.circle),
                            ),
                        ],
                      ),
                    );
                  },
                ),
        ),
      ),
    );
  }
}
