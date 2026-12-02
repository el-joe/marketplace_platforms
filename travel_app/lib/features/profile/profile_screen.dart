import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/auth/auth_provider.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/net_image.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import '../dashboard/dashboard_repository.dart';
import 'profile_repository.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(profileProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(profileProvider.future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.navProfile)),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (p) => RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              TCard(
                child: Row(
                  children: [
                    ClipOval(child: NetImage(asStr(p['logo_url']), width: 56, height: 56, icon: Icons.business)),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${p['name'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                          const SizedBox(height: 6),
                          if (p['status'] != null) StatusChip(status: '${p['status']}', type: StatusChipType.agency),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              TCard(
                child: Column(
                  children: [
                    InfoRow(label: l10n.email, value: asStr(p['email'])),
                    InfoRow(label: l10n.phone, value: asStr(p['phone'])),
                    InfoRow(label: l10n.licenseNumber, value: asStr(p['license_number'])),
                    InfoRow(label: l10n.country, value: asStr(asMap(p['country'])['name'])),
                    InfoRow(label: l10n.approvedAt, value: DateFormatter.date(p['approved_at'])),
                    InfoRow(label: l10n.memberSince, value: DateFormatter.date(p['created_at'])),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              _MenuTile(icon: Icons.account_balance_outlined, label: l10n.bankAccounts, onTap: () => context.push('/profile/bank-accounts')),
              _MenuTile(icon: Icons.mail_outline, label: l10n.inquiries, onTap: () => context.push('/inquiries')),
              _MenuTile(icon: Icons.campaign_outlined, label: l10n.campaigns, onTap: () => context.push('/campaigns')),
              _MenuTile(icon: Icons.bar_chart, label: l10n.reports, onTap: () => context.push('/reports')),
              _MenuTile(icon: Icons.insights, label: l10n.performance, onTap: () => context.push('/performance')),
              _MenuTile(icon: Icons.notifications_outlined, label: l10n.notifications, onTap: () => context.push('/notifications')),
              _MenuTile(
                icon: Icons.language,
                label: '${l10n.language} · ${context.lang == 'ar' ? l10n.languageArabic : l10n.languageEnglish}',
                onTap: () => _pickLanguage(context, ref),
              ),
              const SizedBox(height: 8),
              _MenuTile(
                icon: Icons.logout,
                label: l10n.logout,
                color: AppColors.error,
                onTap: () => ref.read(authProvider.notifier).logout(),
              ),
            ],
          ),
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
                trailing: option.$1 == current ? const Icon(Icons.check, color: AppColors.primary) : null,
                onTap: () => Navigator.of(sheetContext).pop(option.$1),
              ),
          ],
        ),
      ),
    );
    if (picked != null && picked != current) {
      await ref.read(localeProvider.notifier).set(picked);
      // Server-side texts (messages, labels) are fetched again in the new language.
      ref.invalidate(profileProvider);
      ref.invalidate(dashboardProvider);
    }
  }
}

class _MenuTile extends StatelessWidget {
  const _MenuTile({required this.icon, required this.label, required this.onTap, this.color});

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: TCard(
        onTap: onTap,
        child: Row(
          children: [
            Icon(icon, color: color ?? AppColors.primary),
            const SizedBox(width: 12),
            Expanded(child: Text(label, style: TextStyle(color: color))),
            Icon(Icons.chevron_right, color: color ?? AppColors.textSecondary),
          ],
        ),
      ),
    );
  }
}
