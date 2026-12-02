import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/t_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'notifications_repository.dart';

class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(notificationsProvider);
    final notifier = ref.read(notificationsProvider.notifier);
    final l10n = context.l10n;
    final hasUnread = state.items.any((n) => n['read'] != true);

    Future<void> markRead(Map<String, dynamic> n) async {
      try {
        await ref.read(notificationsRepositoryProvider).markRead('${n['id']}');
        notifier.updateItems((items) => [for (final i in items) i['id'] == n['id'] ? {...i, 'read': true} : i]);
        ref.invalidate(unreadCountProvider);
      } catch (e) {
        if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(e))));
      }
    }

    Future<void> markAllRead() async {
      try {
        await ref.read(notificationsRepositoryProvider).markAllRead();
        notifier.updateItems((items) => [for (final i in items) {...i, 'read': true}]);
        ref.invalidate(unreadCountProvider);
      } catch (e) {
        if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(e))));
      }
    }

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.notifications),
        actions: [
          if (hasUnread) TextButton(onPressed: markAllRead, child: Text(l10n.markAllRead)),
        ],
      ),
      body: PagedListView<Map<String, dynamic>>(
        state: state,
        notifier: notifier,
        emptyMessage: l10n.noNotifications,
        emptyIcon: Icons.notifications_none,
        itemBuilder: (context, n) {
          final read = n['read'] == true;
          return TCard(
            onTap: read ? null : () => markRead(n),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                IconTile(
                  icon: read ? Icons.notifications_none : Icons.notifications_active_outlined,
                  color: read ? AppColors.textSecondary : AppColors.primary,
                  size: 36,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${n['title'] ?? ''}', style: TextStyle(fontWeight: read ? FontWeight.normal : FontWeight.bold)),
                      if ('${n['message'] ?? ''}'.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text('${n['message']}', style: const TextStyle(color: AppColors.textSecondary)),
                      ],
                      const SizedBox(height: 4),
                      Text(
                        DateFormatter.relative(n['created_at']),
                        style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                      ),
                    ],
                  ),
                ),
                Container(
                  width: 8,
                  height: 8,
                  margin: const EdgeInsetsDirectional.only(start: 8, top: 6),
                  decoration: BoxDecoration(
                    color: read ? Colors.transparent : AppColors.primary,
                    shape: BoxShape.circle,
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
