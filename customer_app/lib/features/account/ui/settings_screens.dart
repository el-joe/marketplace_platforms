import 'package:barcode/barcode.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_router.dart' show rootNavigatorKey;
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/html_text.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_models.dart';
import '../data/account_repository.dart';
import '../providers/account_providers.dart';
import 'account_screen.dart' show clearAccountCaches;
import 'account_widgets.dart';

// ───────────────────────── QR code ─────────────────────────

/// Account › My QR code (`GET /profile/qr-code`). The QR is drawn on the
/// device from the referral link (same payload as the server PNG), so it
/// works offline and on web, where `/storage` images have no CORS (P4 note).
class QrCodeScreen extends ConsumerStatefulWidget {
  const QrCodeScreen({super.key});

  @override
  ConsumerState<QrCodeScreen> createState() => _QrCodeScreenState();
}

class _QrCodeScreenState extends ConsumerState<QrCodeScreen> {
  bool _busy = false;

  Future<void> _regenerate() async {
    final l10n = context.l10n;
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).regenerateQr();
      ref.invalidate(qrProvider);
      if (mounted) NawyToast.show(context, l10n.qrRegenerated, type: ToastType.success);
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final name = ref.watch(authProvider).customer?.name ?? '';
    return AccountPage(
      title: l10n.acctQr,
      body: AsyncList<QrInfo>(
        value: ref.watch(qrProvider),
        onRetry: () => ref.invalidate(qrProvider),
        isEmpty: (q) => q.payload == null,
        empty: EmptyState(illustration: Illustrations.errorGeneric, title: l10n.qrUnavailable),
        builder: (q) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            SurfaceCard(
              id: 'qr.card',
              padding: const EdgeInsets.all(NawySpace.s24),
              child: Column(
                children: [
                  Text(name, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
                  const SizedBox(height: NawySpace.s16),
                  TestId(
                    id: 'qr.image',
                    child: Semantics(image: true, label: l10n.acctQr, child: SvgPicture.string(qrSvg(q.payload!), width: 220, height: 220)),
                  ),
                  const SizedBox(height: NawySpace.s16),
                  if (q.referralCode != null) Text(q.referralCode!, style: NawyText.titleLg.copyWith(color: c.textPrimary, letterSpacing: 2)),
                  const SizedBox(height: NawySpace.s8),
                  Text(
                    l10n.qrBody,
                    textAlign: TextAlign.center,
                    style: NawyText.bodyMd.copyWith(color: c.textSecondary),
                  ),
                ],
              ),
            ),
            const SizedBox(height: NawySpace.s16),
            if (q.referralLink != null)
              NawyButton(
                id: 'qr.copy',
                label: l10n.qrCopyLink,
                style: NawyButtonStyle.secondary,
                expand: true,
                onPressed: () {
                  Clipboard.setData(ClipboardData(text: q.referralLink!));
                  NawyToast.show(context, l10n.copied);
                },
              ),
            const SizedBox(height: NawySpace.s8),
            NawyButton(id: 'qr.regenerate', label: l10n.qrRegenerate, style: NawyButtonStyle.ghost, expand: true, loading: _busy, onPressed: _regenerate),
          ],
        ),
      ),
    );
  }
}

/// QR code as SVG markup (dark modules on transparent background).
String qrSvg(String data) => Barcode.qrCode(errorCorrectLevel: BarcodeQRCorrectionLevel.medium).toSvg(data, width: 220, height: 220);

// ───────────────────────── Notifications ─────────────────────────

IconData _notifIcon(String? icon) => switch (icon) {
  'order' => LucideIcons.package,
  'wallet' => LucideIcons.wallet,
  'gift' => LucideIcons.gift,
  'shield' => LucideIcons.shieldCheck,
  _ => LucideIcons.bell,
};

/// Where a notification (or, later, a tapped push message) leads.
String? notificationTarget(String? actionType, String? actionId) {
  final id = actionId ?? '';
  return switch (actionType) {
    'order' when id.isNotEmpty => Routes.order(id),
    'return' when id.isNotEmpty => Routes.returnDetail(id),
    'dispute' when id.isNotEmpty => Routes.dispute(id),
    'product' when id.isNotEmpty => Routes.product(id),
    'wallet' => Routes.wallet,
    _ => null,
  };
}

/// Account › Notifications: in-app list (`GET /notifications`), mark one /
/// all as read. Push is not wired (no Firebase); see `core/push/push_service.dart`.
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(notificationsProvider);
    final hasUnread = async.value?.any((n) => !n.read) ?? false;
    return AccountPage(
      title: l10n.acctNotifications,
      actions: [
        if (hasUnread)
          TestId(
            id: 'notifications.readall',
            child: IconButton(
              tooltip: l10n.notificationsMarkAll,
              icon: const Icon(LucideIcons.checkCheck),
              onPressed: () => ref.read(notificationsProvider.notifier).markAll(),
            ),
          ),
        TestId(
          id: 'notifications.settings',
          child: IconButton(tooltip: l10n.notificationsPrefs, icon: const Icon(LucideIcons.settings), onPressed: () => context.push(Routes.notificationPrefs)),
        ),
      ],
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(notificationsProvider.future),
        child: AsyncList<List<AppNotification>>(
          value: async,
          onRetry: () => ref.invalidate(notificationsProvider),
          empty: EmptyState(illustration: Illustrations.emptyNotifications, title: l10n.notificationsEmpty, body: l10n.notificationsEmptyBody),
          builder: (list) => ListView(
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              ListGroup(
                children: [
                  for (final (i, n) in list.indexed)
                    TestId(
                      id: 'notifications.item.${n.id}',
                      child: InkWell(
                        onTap: () {
                          if (!n.read) ref.read(notificationsProvider.notifier).markRead(n.id);
                          final to = notificationTarget(n.actionType, n.actionId);
                          if (to != null) context.push(to);
                        },
                        child: Container(
                          color: n.read ? null : c.brandPrimarySubtle.withValues(alpha: 0.4),
                          child: Column(
                            children: [
                              Padding(
                                padding: const EdgeInsets.all(NawySpace.s12),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    CircleAvatar(
                                      radius: 18,
                                      backgroundColor: c.brandPrimarySubtle,
                                      child: Icon(_notifIcon(n.icon), size: 18, color: c.iconBrand),
                                    ),
                                    const SizedBox(width: NawySpace.s12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(context.tr(n.title), style: (n.read ? NawyText.bodyMd : NawyText.bodyMdStrong).copyWith(color: c.textPrimary)),
                                          if (n.body.isNotEmpty) Text(context.tr(n.body), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                          const SizedBox(height: NawySpace.s2),
                                          Text(
                                            n.createdAt != null ? dateTime(context, n.createdAt!) : (n.createdLabel ?? ''),
                                            style: NawyText.caption.copyWith(color: c.textTertiary),
                                          ),
                                        ],
                                      ),
                                    ),
                                    if (!n.read)
                                      Padding(
                                        padding: const EdgeInsets.only(top: NawySpace.s4),
                                        child: CircleAvatar(key: ValueKey('notifications.unread.${n.id}'), radius: 4, backgroundColor: c.statusError),
                                      ),
                                  ],
                                ),
                              ),
                              if (i < list.length - 1) const Divider(indent: 60, endIndent: NawySpace.gutter),
                            ],
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class NotificationPrefsScreen extends ConsumerStatefulWidget {
  const NotificationPrefsScreen({super.key});

  @override
  ConsumerState<NotificationPrefsScreen> createState() => _NotificationPrefsScreenState();
}

class _NotificationPrefsScreenState extends ConsumerState<NotificationPrefsScreen> {
  NotificationPrefs? _prefs;

  Future<void> _set(NotificationPrefs p) async {
    final l10n = context.l10n;
    final old = _prefs;
    setState(() => _prefs = p);
    try {
      await ref.read(accountRepositoryProvider).updateNotificationPrefs(p);
      if (mounted) NawyToast.show(context, l10n.prefsSaved, type: ToastType.success);
    } catch (e) {
      if (!mounted) return;
      setState(() => _prefs = old);
      NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.notificationsPrefs,
      body: AsyncList<NotificationPrefs>(
        value: ref.watch(notificationPrefsProvider),
        onRetry: () => ref.invalidate(notificationPrefsProvider),
        isEmpty: (_) => false,
        empty: const SizedBox.shrink(),
        builder: (server) {
          final p = _prefs ?? server;
          return ListView(
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              GroupTitle(l10n.prefsMarketing),
              ListGroup(
                children: [
                  ListRow(
                    id: 'prefs.email',
                    icon: LucideIcons.mail,
                    title: l10n.prefsEmail,
                    type: ListRowType.toggle,
                    toggled: p.email,
                    onToggle: (v) => _set(p.copyWith(email: v)),
                  ),
                  ListRow(
                    id: 'prefs.sms',
                    icon: LucideIcons.messageSquare,
                    title: l10n.prefsSms,
                    type: ListRowType.toggle,
                    toggled: p.sms,
                    onToggle: (v) => _set(p.copyWith(sms: v)),
                  ),
                  ListRow(
                    id: 'prefs.whatsapp',
                    icon: LucideIcons.messageCircle,
                    title: l10n.prefsWhatsapp,
                    type: ListRowType.toggle,
                    toggled: p.whatsapp,
                    divider: false,
                    onToggle: (v) => _set(p.copyWith(whatsapp: v)),
                  ),
                ],
              ),
              const SizedBox(height: NawySpace.s16),
              GroupTitle(l10n.prefsPushTitle),
              ListGroup(
                children: [
                  ListRow(
                    id: 'prefs.push',
                    icon: LucideIcons.bellRing,
                    title: l10n.prefsPush,
                    type: ListRowType.toggle,
                    toggled: p.push,
                    divider: false,
                    onToggle: (v) => _set(p.copyWith(push: v)),
                  ),
                ],
              ),
              const SizedBox(height: NawySpace.s8),
              Text(l10n.prefsPushHint, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
            ],
          );
        },
      ),
    );
  }
}

// ───────────────────────── Security ─────────────────────────

/// Account › Security: change password, signed-in devices (remove one / log
/// out of all) and delete account. Changing the password, logging out of all
/// devices and deleting the account all end this session on the server too.
class SecurityScreen extends ConsumerWidget {
  const SecurityScreen({super.key});

  Future<void> _endSession(BuildContext context, WidgetRef ref, String message) async {
    await ref.read(authProvider.notifier).signedOutByServer();
    clearAccountCaches(ref);
    if (!context.mounted) return;
    NawyToast.show(context, message, type: ToastType.success);
    context.go(Routes.account);
  }

  Future<void> _logoutAll(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final ok = await confirmDialog(
      context,
      title: l10n.securityLogoutAll,
      body: l10n.securityLogoutAllBody,
      confirmLabel: l10n.logout,
      idPrefix: 'security.logoutall',
    );
    if (!ok || !context.mounted) return;
    try {
      await ref.read(accountRepositoryProvider).revokeAllSessions();
      if (context.mounted) await _endSession(context, ref, l10n.loggedOut);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  Future<void> _deleteAccount(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    const word = 'DELETE';
    final ok = await showDialog<bool>(
      context: context,
      builder: (_) => const _DeleteAccountDialog(word: word),
    );
    if (ok != true || !context.mounted) return;
    try {
      await ref.read(accountRepositoryProvider).deleteAccount();
      if (context.mounted) await _endSession(context, ref, l10n.securityDeleted);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  String _platform(AppLocalizations l10n, String? p) => switch (p) {
    'web' => l10n.platformWeb,
    'ios' => l10n.platformIos,
    'android' => l10n.platformAndroid,
    _ => p ?? '',
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final sessions = ref.watch(sessionsProvider);
    return AccountPage(
      title: l10n.acctSecurity,
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          ListGroup(
            children: [
              ListRow(
                id: 'security.password',
                icon: LucideIcons.keyRound,
                title: l10n.securityPassword,
                divider: false,
                onTap: () =>
                    NawyBottomSheet.show<void>(context, title: l10n.securityPassword, id: 'security.password.sheet', child: const _ChangePasswordForm()),
              ),
            ],
          ),
          const SizedBox(height: NawySpace.s16),
          GroupTitle(l10n.securityDevices),
          AsyncList<List<DeviceSession>>(
            value: sessions,
            onRetry: () => ref.invalidate(sessionsProvider),
            empty: SurfaceCard(
              child: Text(
                l10n.securityNoDevices,
                textAlign: TextAlign.center,
                style: NawyText.bodyMd.copyWith(color: c.textSecondary),
              ),
            ),
            builder: (list) => ListGroup(
              children: [
                for (final (i, d) in list.indexed)
                  TestId(
                    id: 'security.device.${d.id}',
                    child: Column(
                      children: [
                        Padding(
                          padding: const EdgeInsetsDirectional.fromSTEB(NawySpace.gutter, NawySpace.s8, NawySpace.s4, NawySpace.s8),
                          child: Row(
                            children: [
                              Icon(d.platform == 'web' ? LucideIcons.monitor : LucideIcons.smartphone, size: 22, color: c.iconPrimary),
                              const SizedBox(width: NawySpace.s12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('${_platform(l10n, d.platform)}  ${d.tokenMasked ?? ''}', style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                                    if (d.lastUsedAt != null)
                                      Text(l10n.securityLastUsed(dateTime(context, d.lastUsedAt!)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                  ],
                                ),
                              ),
                              TestId(
                                id: 'security.device.${d.id}.remove',
                                child: TextButton(
                                  onPressed: () async {
                                    try {
                                      await ref.read(accountRepositoryProvider).revokeSession(d.id);
                                      ref.invalidate(sessionsProvider);
                                      if (context.mounted) NawyToast.show(context, l10n.securityRevoked, type: ToastType.success);
                                    } catch (e) {
                                      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                                    }
                                  },
                                  child: Text(l10n.securityRevoke, style: NawyText.labelMd.copyWith(color: c.statusError)),
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (i < list.length - 1) const Divider(indent: NawySpace.gutter, endIndent: NawySpace.gutter),
                      ],
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: NawySpace.s16),
          ListGroup(
            children: [
              ListRow(id: 'security.logoutall', icon: LucideIcons.logOut, title: l10n.securityLogoutAll, onTap: () => _logoutAll(context, ref)),
              ListRow(
                id: 'security.delete',
                icon: LucideIcons.userX,
                title: l10n.securityDeleteAccount,
                type: ListRowType.destructive,
                divider: false,
                onTap: () => _deleteAccount(context, ref),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ChangePasswordForm extends ConsumerStatefulWidget {
  const _ChangePasswordForm();

  @override
  ConsumerState<_ChangePasswordForm> createState() => _ChangePasswordFormState();
}

class _ChangePasswordFormState extends ConsumerState<_ChangePasswordForm> {
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  final Map<String, String> _errs = {};
  bool _busy = false;

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    setState(() {
      _errs
        ..clear()
        ..addAll({
          if (_current.text.isEmpty) 'current_password': l10n.fieldRequired,
          if (_new.text.length < 8) 'new_password': l10n.passwordTooShort,
          if (_confirm.text != _new.text) 'confirm': l10n.passwordsDontMatch,
        });
    });
    if (_errs.isNotEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).changePassword(current: _current.text, password: _new.text);
      await ref.read(authProvider.notifier).signedOutByServer();
      if (!mounted) return;
      clearAccountCaches(ref);
      final router = GoRouter.of(context);
      Navigator.of(context).pop();
      final root = rootNavigatorKey.currentContext;
      if (root != null && root.mounted) NawyToast.show(root, l10n.securityPasswordChanged, type: ToastType.success);
      router.push(Routes.login(from: Routes.account));
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        if (e is ApiException && e.errors.isNotEmpty) {
          for (final f in ['current_password', 'new_password']) {
            final m = e.fieldError(f);
            if (m != null) _errs[f] = m;
          }
        } else {
          _errs['current_password'] = apiErrorText(l10n, e);
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        NawyTextField(id: 'security.current', label: l10n.securityCurrentPassword, controller: _current, obscure: true, errorText: _errs['current_password']),
        const SizedBox(height: NawySpace.s12),
        NawyTextField(
          id: 'security.new',
          label: l10n.newPassword,
          controller: _new,
          obscure: true,
          errorText: _errs['new_password'],
          helperText: l10n.passwordHint,
        ),
        const SizedBox(height: NawySpace.s12),
        NawyTextField(
          id: 'security.confirm',
          label: l10n.confirmNewPassword,
          controller: _confirm,
          obscure: true,
          errorText: _errs['confirm'],
          onSubmitted: (_) => _submit(),
        ),
        const SizedBox(height: NawySpace.s16),
        NawyButton(id: 'security.password.save', label: l10n.save, expand: true, loading: _busy, onPressed: _submit),
      ],
    );
  }
}

/// Strong confirmation: the destructive button stays disabled until the user
/// types [word] exactly.
class _DeleteAccountDialog extends StatefulWidget {
  const _DeleteAccountDialog({required this.word});
  final String word;

  @override
  State<_DeleteAccountDialog> createState() => _DeleteAccountDialogState();
}

class _DeleteAccountDialogState extends State<_DeleteAccountDialog> {
  final _text = TextEditingController();

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final ok = _text.text.trim() == widget.word;
    return AlertDialog(
      title: Text(l10n.securityDeleteTitle),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l10n.securityDeleteBody(widget.word)),
          const SizedBox(height: NawySpace.s12),
          TestId(
            id: 'security.delete.input',
            child: TextField(
              controller: _text,
              autocorrect: false,
              textCapitalization: TextCapitalization.characters,
              decoration: InputDecoration(hintText: widget.word),
              onChanged: (_) => setState(() {}),
            ),
          ),
        ],
      ),
      actions: [
        TestId(
          id: 'security.delete.cancel',
          child: TextButton(onPressed: () => Navigator.pop(context, false), child: Text(l10n.cancel)),
        ),
        TestId(
          id: 'security.delete.confirm',
          child: TextButton(
            onPressed: ok ? () => Navigator.pop(context, true) : null,
            child: Text(l10n.securityDeleteAccount, style: TextStyle(color: ok ? c.statusError : c.textDisabled)),
          ),
        ),
      ],
    );
  }
}

// ───────────────────────── Help center & static pages ─────────────────────────

/// Help center (`GET /help-center/tree`, public). Entries whose text carries
/// the reference brand are filtered out by the model (G9/G21); a contact row
/// opens a support ticket.
class HelpCenterScreen extends ConsumerWidget {
  const HelpCenterScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final loggedIn = ref.watch(authProvider).isLoggedIn;
    final contact = ListGroup(
      children: [
        ListRow(
          id: 'help.contact',
          icon: LucideIcons.messageSquare,
          title: l10n.helpContact,
          divider: false,
          onTap: () => loggedIn ? context.push(Routes.ticketNew) : context.push(Routes.login(from: Routes.tickets)),
        ),
      ],
    );
    return AccountPage(
      title: l10n.helpCenter,
      body: AsyncList<List<HelpCategory>>(
        value: ref.watch(helpTreeProvider),
        onRetry: () => ref.invalidate(helpTreeProvider),
        empty: ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            EmptyState(illustration: Illustrations.emptySearch, title: l10n.helpEmpty, size: 120),
            GroupTitle(l10n.helpStillNeed),
            contact,
          ],
        ),
        builder: (cats) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            for (final cat in cats) ...[
              TestId(
                id: 'help.category.${cat.id}',
                child: Material(
                  color: c.bgSurface,
                  borderRadius: BorderRadius.circular(NawyRadius.xl),
                  clipBehavior: Clip.antiAlias,
                  child: ExpansionTile(
                    shape: const Border(),
                    title: Text(context.tr(cat.title), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                    subtitle: cat.description.isEmpty
                        ? null
                        : Text(
                            context.tr(cat.description),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: NawyText.bodySm.copyWith(color: c.textSecondary),
                          ),
                    children: [
                      for (final a in [...cat.articles, for (final ch in cat.children) ...ch.articles])
                        ListRow(
                          id: 'help.article.${a.slug}',
                          title: context.tr(a.title),
                          onTap: () => context.push(Routes.helpArticle(cat.id, a.id), extra: a),
                        ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: NawySpace.s8),
            ],
            const SizedBox(height: NawySpace.s8),
            GroupTitle(l10n.helpStillNeed),
            contact,
          ],
        ),
      ),
    );
  }
}

class HelpArticleScreen extends ConsumerWidget {
  const HelpArticleScreen({super.key, required this.articleId, this.article});
  final String articleId;
  final HelpArticle? article;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    var a = article;
    if (a == null) {
      final cats = ref.watch(helpTreeProvider).value ?? const [];
      Iterable<HelpArticle> all(List<HelpCategory> cs) => cs.expand((x) => [...x.articles, ...all(x.children)]);
      a = all(cats).where((x) => x.id == articleId).firstOrNull;
    }
    return AccountPage(
      title: a == null ? context.l10n.helpCenter : context.tr(a.title),
      body: a == null
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(NawySpace.gutter),
              children: [
                SurfaceCard(
                  id: 'help.article.body',
                  child: Text(htmlToPlainText(context.tr(a.body)), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                ),
              ],
            ),
    );
  }
}

/// `/pages/:slug` (about-us, privacy-policy…), public.
class StaticPageScreen extends ConsumerWidget {
  const StaticPageScreen({super.key, required this.slug});
  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final async = ref.watch(staticPageProvider(slug));
    return AccountPage(
      title: async.value == null ? '' : context.tr(async.value!.title),
      body: AsyncList<StaticPage>(
        value: async,
        onRetry: () => ref.invalidate(staticPageProvider(slug)),
        isEmpty: (p) => p.content.isEmpty,
        empty: const ComingSoonView(id: 'page.empty'),
        builder: (p) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            SurfaceCard(
              id: 'page.body',
              child: Text(htmlToPlainText(context.tr(p.content)), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
            ),
          ],
        ),
      ),
    );
  }
}
