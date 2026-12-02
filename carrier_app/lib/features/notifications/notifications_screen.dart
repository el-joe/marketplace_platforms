import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/skeleton_list.dart';
import 'notifications_provider.dart';

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final notificationsAsync = ref.watch(notificationsProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.notificationsTitle),
        actions: [
          TextButton(
            onPressed: () => ref.read(notificationsProvider.notifier).markAllRead(),
            child: Text(l10n.markAllRead),
          ),
        ],
      ),
      body: notificationsAsync.when(
        loading: () => const SkeletonList(padding: EdgeInsetsDirectional.fromSTEB(16, 16, 16, 16)),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.notificationsLoadFailed,
          onRetry: () => ref.read(notificationsProvider.notifier).refresh(),
        ),
        data: (paginated) => RefreshIndicator(
          onRefresh: () => ref.read(notificationsProvider.notifier).refresh(),
          child: paginated.items.isEmpty
              ? ListView(children: [
                  const SizedBox(height: 96),
                  EmptyView(message: l10n.noNotifications, icon: Icons.notifications_none),
                ])
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: paginated.items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
                  itemBuilder: (context, index) {
                    final n = paginated.items[index];
                    // Bilingual payloads (`title_ar`/`title_en`) win; plain `title`/`message` otherwise.
                    final title = context.field(n.data, 'title') ?? n.title;
                    final body = context.field(n.data, 'message') ?? context.field(n.data, 'body') ?? n.body;
                    return DCard(
                      padding: const EdgeInsets.all(14),
                      onTap: n.isRead ? null : () => ref.read(notificationsProvider.notifier).markRead(n.id),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              color: n.isRead ? AppTheme.background : AppTheme.primary.withValues(alpha: 0.16),
                              shape: BoxShape.circle,
                            ),
                            child: Icon(
                              Icons.notifications_none,
                              size: 20,
                              color: n.isRead ? AppTheme.textSecondary : AppTheme.primary,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(title,
                                    style: TextStyle(fontWeight: n.isRead ? FontWeight.normal : FontWeight.w700)),
                                if (body.isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  Text(body, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13)),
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
