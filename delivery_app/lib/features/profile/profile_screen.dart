import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../auth/auth_provider.dart';
import '../dashboard/dashboard_provider.dart';
import '../notifications/notifications_provider.dart';
import '../notifications/fcm_service.dart';
import 'profile_provider.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profileAsync = ref.watch(profileProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.profileTitle)),
      body: profileAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(message: e is ApiException ? e.message : l10n.profileLoadFailed),
        data: (agent) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            DCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(agent.name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 4),
                  Text(agent.email ?? agent.phone ?? '', style: TextStyle(color: Colors.grey.shade600)),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      const Icon(Icons.star, color: Colors.amber, size: 18),
                      const SizedBox(width: 4),
                      Text(agent.ratingAvg?.toStringAsFixed(1) ?? '-'),
                      const SizedBox(width: 16),
                      const Icon(Icons.local_shipping_outlined, size: 18, color: Colors.grey),
                      const SizedBox(width: 4),
                      Text(l10n.deliveriesCount(agent.totalDeliveries)),
                    ],
                  ),
                  if (agent.vehicleType != null || agent.vehiclePlate != null) ...[
                    const SizedBox(height: 8),
                    Text('${agent.vehicleType == null ? '-' : vehicleTypeLabel(l10n, agent.vehicleType!)} · ${agent.vehiclePlate ?? '-'}'),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 16),
            _MenuTile(icon: Icons.badge_outlined, label: l10n.documents, onTap: () => context.push('/profile/documents')),
            _MenuTile(icon: Icons.lock_outline, label: l10n.changePassword, onTap: () => context.push('/profile/change-password')),
            _MenuTile(icon: Icons.account_balance_wallet_outlined, label: l10n.wallet, onTap: () => context.push('/wallet')),
            _MenuTile(icon: Icons.receipt_long_outlined, label: l10n.codSettlements, onTap: () => context.push('/cod-settlements')),
            _MenuTile(icon: Icons.support_agent_outlined, label: l10n.support, onTap: () => context.push('/support')),
            _MenuTile(
              icon: Icons.language,
              label: '${l10n.language} · ${context.lang == 'ar' ? l10n.languageArabic : l10n.languageEnglish}',
              onTap: () => _pickLanguage(context, ref),
            ),
            const SizedBox(height: 16),
            _MenuTile(
              icon: Icons.logout,
              label: l10n.logout,
              color: AppTheme.danger,
              onTap: () async {
                await FcmService.instance.unregister();
                await ref.read(authProvider.notifier).logout();
              },
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _pickLanguage(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final current = context.lang;
    final picked = await showModalBottomSheet<String>(
      context: context,
      builder: (sheetContext) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(title: Text(l10n.language, style: Theme.of(sheetContext).textTheme.titleMedium)),
            for (final option in [('en', l10n.languageEnglish), ('ar', l10n.languageArabic)])
              ListTile(
                title: Text(option.$2),
                trailing: option.$1 == current ? const Icon(Icons.check, color: AppTheme.primary) : null,
                onTap: () => Navigator.of(sheetContext).pop(option.$1),
              ),
          ],
        ),
      ),
    );
    if (picked != null && picked != current) {
      await ref.read(localeProvider.notifier).set(picked);
      // Server-side texts (messages, zone names) are fetched again in the new language.
      ref.invalidate(profileProvider);
      ref.invalidate(dashboardProvider);
      ref.invalidate(notificationsProvider);
    }
  }
}

class _MenuTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final Color? color;

  const _MenuTile({required this.icon, required this.label, required this.onTap, this.color});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.only(bottom: 10),
      child: DCard(
        onTap: onTap,
        child: Row(
          children: [
            Icon(icon, color: color ?? Colors.grey.shade700),
            const SizedBox(width: 12),
            Expanded(child: Text(label, style: TextStyle(color: color))),
            const Icon(Icons.chevron_right, color: Colors.grey),
          ],
        ),
      ),
    );
  }
}
