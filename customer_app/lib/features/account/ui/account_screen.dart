import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/app_info.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../cart/providers/cart_count_provider.dart';
import '../../checkout/data/checkout_repository.dart';
import '../../checkout/providers/checkout_controller.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_repository.dart';
import '../providers/account_providers.dart';

/// Account tab. Guest: Figma 11 `20:3351`. Signed in: Figma 11b `20:3554`
/// (header + loyalty strip, quick tiles, My account / Activity / Settings).
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final auth = ref.watch(authProvider);
    final info = ref.watch(appInfoProvider);

    // Keep the server's language (emails/SMS/push) in step with the app.
    ref.listen(localeProvider, (prev, next) {
      if (prev?.languageCode != next.languageCode && ref.read(authProvider).isLoggedIn) {
        ref.read(accountRepositoryProvider).syncLocale(next.languageCode).catchError((_) {});
      }
    });

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: c.bgCanvas,
        body: RefreshIndicator(
          onRefresh: () async {
            if (!auth.isLoggedIn) return;
            ref.invalidate(walletProvider);
            ref.invalidate(unreadNotificationsProvider);
            ref.invalidate(unreadChatsProvider);
            ref.invalidate(hubProfileProvider);
            ref.invalidate(addressesProvider);
            await ref.read(authProvider.notifier).refreshProfile();
          },
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              auth.isLoggedIn ? const _SignedInHeader() : const _GuestHero(),
              Padding(
                padding: const EdgeInsets.all(NawySpace.gutter),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (auth.isLoggedIn) const _SignedInBody() else const _GuestBody(),
                    const SizedBox(height: NawySpace.s16),
                    Text(
                      l10n.versionLabel(info.version, info.buildNumber),
                      textAlign: TextAlign.center,
                      style: NawyText.bodySm.copyWith(color: c.textTertiary),
                    ),
                    const SizedBox(height: NawySpace.s24),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ───────────────────────── Guest (Figma 11) ─────────────────────────

class _GuestHero extends StatelessWidget {
  const _GuestHero();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final top = MediaQuery.paddingOf(context).top;
    return Container(
      padding: EdgeInsets.fromLTRB(NawySpace.gutter, top + NawySpace.s16, NawySpace.gutter, NawySpace.s24),
      decoration: BoxDecoration(
        color: c.bgHeader,
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(NawyRadius.xxl)),
      ),
      child: Column(
        children: [
          Image.asset(Illustrations.onboardWelcome, width: 120, height: 120, excludeFromSemantics: true),
          const SizedBox(height: NawySpace.s8),
          Text(
            l10n.accountGuestTitle,
            textAlign: TextAlign.center,
            style: NawyText.titleMd.copyWith(color: c.textOnBrand),
          ),
          const SizedBox(height: NawySpace.s4),
          Text(
            l10n.accountGuestBody,
            textAlign: TextAlign.center,
            style: NawyText.bodyMd.copyWith(color: c.textOnBrand),
          ),
        ],
      ),
    );
  }
}

class _GuestBody extends ConsumerWidget {
  const _GuestBody();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final lang = ref.watch(localeProvider).languageCode;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        NawyButton(id: 'account.login', label: l10n.logInOrSignUp, expand: true, onPressed: () => context.push(Routes.login())),
        const SizedBox(height: NawySpace.s16),
        ListGroup(
          children: [
            ListRow(
              icon: LucideIcons.languages,
              title: l10n.language,
              trailing: SizedBox(
                width: 150,
                child: NawySegmentedControl(
                  id: 'account.language',
                  height: 36,
                  labels: const ['English', 'العربية'],
                  selectedIndex: lang == 'ar' ? 1 : 0,
                  onChanged: (i) => ref.read(localeProvider.notifier).set(i == 1 ? 'ar' : 'en'),
                ),
              ),
            ),
            const _CountryRow(divider: false),
          ],
        ),
        const SizedBox(height: NawySpace.s12),
        const _HelpGroup(),
      ],
    );
  }
}

// ───────────────────────── Signed in (Figma 11b) ─────────────────────────

class _SignedInHeader extends ConsumerWidget {
  const _SignedInHeader();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final customer = ref.watch(authProvider).customer;
    final profile = ref.watch(hubProfileProvider).value;
    final top = MediaQuery.paddingOf(context).top;
    final name = profile?.name ?? customer?.name ?? '';
    final sub = profile?.email ?? customer?.email ?? customer?.phone;
    final points = profile?.loyaltyPoints ?? customer?.loyaltyPoints ?? 0;
    return Container(
      padding: EdgeInsets.fromLTRB(NawySpace.gutter, top + NawySpace.s12, NawySpace.gutter, NawySpace.s20),
      decoration: BoxDecoration(
        color: c.bgHeader,
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(NawyRadius.xxl)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              TestId(
                id: 'account.avatar',
                child: InkWell(
                  customBorder: const CircleBorder(),
                  onTap: () => context.go(Routes.profile),
                  child: CircleAvatar(
                    radius: 28,
                    backgroundColor: c.brandAccent,
                    foregroundImage: profile?.avatarUrl == null ? null : NetworkImage(profile!.avatarUrl!),
                    child: Text(name.isNotEmpty ? name.characters.first.toUpperCase() : '?', style: NawyText.titleLg.copyWith(color: c.textOnAccent)),
                  ),
                ),
              ),
              const SizedBox(width: NawySpace.s12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Semantics(
                      identifier: 'account.name',
                      child: Text(
                        l10n.acctHi(name),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: NawyText.titleMd.copyWith(color: c.textOnBrand),
                      ),
                    ),
                    if (sub != null)
                      Text(
                        sub,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: NawyText.bodySm.copyWith(color: c.textOnBrand),
                      ),
                  ],
                ),
              ),
              TestId(
                id: 'account.qr',
                child: Material(
                  color: c.bgHeaderDeep,
                  shape: const CircleBorder(),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: () => context.go(Routes.qrCode),
                    child: SizedBox(
                      width: 40,
                      height: 40,
                      child: Icon(LucideIcons.qrCode, size: NawySize.iconMd, color: c.iconOnBrand, semanticLabel: l10n.acctQr),
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: NawySpace.s12),
          TestId(
            id: 'account.loyalty',
            child: Material(
              color: c.bgHeaderDeep,
              borderRadius: BorderRadius.circular(NawyRadius.lg),
              child: InkWell(
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                onTap: () => context.go(Routes.nawyCard),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
                  child: Row(
                    children: [
                      Icon(Icons.star_rounded, size: 18, color: c.brandAccent),
                      const SizedBox(width: NawySpace.s8),
                      Expanded(
                        child: Text(
                          l10n.acctLoyalty(tierLabel(l10n, profile?.loyaltyTier), NumberFormat.decimalPattern('en').format(points)),
                          style: NawyText.labelMd.copyWith(color: c.textOnBrand),
                        ),
                      ),
                      Icon(LucideIcons.chevronRightDir, size: NawySize.iconSm, color: c.iconOnBrand),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

String tierLabel(AppLocalizations l10n, String? tier) => switch (tier) {
  'silver' => l10n.acctTierSilver,
  'gold' => l10n.acctTierGold,
  'platinum' => l10n.acctTierPlatinum,
  _ => l10n.acctTierStandard,
};

class _SignedInBody extends ConsumerWidget {
  const _SignedInBody();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final wallet = ref.watch(walletProvider).value;
    final addresses = ref.watch(addressesProvider).value;
    final unread = ref.watch(unreadNotificationsProvider).value ?? 0;
    final chats = ref.watch(unreadChatsProvider).value ?? 0;
    final lang = ref.watch(localeProvider).languageCode;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            _QuickTile(id: 'account.tile.orders', icon: LucideIcons.package, label: l10n.acctOrders, onTap: () => context.go(Routes.orders)),
            const SizedBox(width: NawySpace.s8),
            _QuickTile(id: 'account.tile.returns', icon: LucideIcons.rotateCcw, label: l10n.acctReturns, onTap: () => context.go(Routes.returns)),
            const SizedBox(width: NawySpace.s8),
            _QuickTile(id: 'account.tile.wishlist', icon: LucideIcons.heart, label: l10n.acctWishlist, onTap: () => context.go(Routes.wishlist)),
            const SizedBox(width: NawySpace.s8),
            _QuickTile(id: 'account.tile.credits', icon: LucideIcons.wallet, label: l10n.acctCredits, onTap: () => context.go(Routes.wallet)),
          ],
        ),
        const SizedBox(height: NawySpace.s12),
        GroupTitleText(l10n.acctMyAccount),
        ListGroup(
          children: [
            ListRow(id: 'account.profile', icon: LucideIcons.circleUser, title: l10n.acctProfile, onTap: () => context.go(Routes.profile)),
            ListRow(
              id: 'account.addresses',
              icon: LucideIcons.mapPin,
              title: l10n.acctAddresses,
              value: addresses == null || addresses.isEmpty ? null : '${addresses.length}',
              onTap: () => context.go(Routes.addresses),
            ),
            ListRow(id: 'account.payments', icon: LucideIcons.creditCard, title: l10n.acctPayments, onTap: () => context.go(Routes.payments)),
            ListRow(
              id: 'account.wallet',
              icon: LucideIcons.wallet,
              title: l10n.acctWallet,
              value: wallet == null ? null : moneyStr(context, wallet.balance, wallet.currency),
              onTap: () => context.go(Routes.wallet),
            ),
            ListRow(id: 'account.nawycard', icon: LucideIcons.idCard, title: l10n.ncTitle, onTap: () => context.go(Routes.nawyCard)),
            ListRow(id: 'account.giftcards', icon: LucideIcons.gift, title: l10n.acctGiftCards, onTap: () => context.go(Routes.giftCards)),
            ListRow(id: 'account.warranties', icon: LucideIcons.shieldCheck, title: l10n.acctWarranties, onTap: () => context.go(Routes.warranties)),
            ListRow(id: 'account.disputes', icon: LucideIcons.info, title: l10n.acctDisputes, divider: false, onTap: () => context.go(Routes.disputes)),
          ],
        ),
        const SizedBox(height: NawySpace.s12),
        GroupTitleText(l10n.acctActivity),
        ListGroup(
          children: [
            ListRow(id: 'account.tickets', icon: LucideIcons.messageSquare, title: l10n.acctTickets, onTap: () => context.go(Routes.tickets)),
            ListRow(
              id: 'account.chats',
              icon: LucideIcons.messageCircle,
              title: l10n.acctChats,
              value: chats > 0 ? '$chats' : null,
              onTap: () => context.go(Routes.chats),
            ),
            ListRow(id: 'account.contracts', icon: LucideIcons.fileText, title: l10n.acctContracts, onTap: () => context.go(Routes.contracts)),
            ListRow(id: 'account.bookings', icon: LucideIcons.calendar, title: l10n.acctBookings, onTap: () => context.go(Routes.bookings)),
            ListRow(id: 'account.myads', icon: LucideIcons.layoutList, title: l10n.acctMyAds, onTap: () => context.go(Routes.myAds)),
            ListRow(id: 'account.specialrequests', icon: LucideIcons.messageSquarePlus, title: l10n.acctSrTitle, onTap: () => context.go(Routes.specialRequests)),
            ListRow(id: 'account.qrcode', icon: LucideIcons.qrCode, title: l10n.acctQr, onTap: () => context.go(Routes.qrCode)),
            ListRow(
              id: 'account.notifications',
              icon: LucideIcons.bell,
              title: l10n.acctNotifications,
              value: unread > 0 ? '$unread' : null,
              divider: false,
              onTap: () => context.go(Routes.notifications),
            ),
          ],
        ),
        const SizedBox(height: NawySpace.s12),
        GroupTitleText(l10n.acctSettings),
        ListGroup(
          children: [
            ListRow(id: 'account.security', icon: LucideIcons.lock, title: l10n.acctSecurity, onTap: () => context.go(Routes.security)),
            ListRow(
              id: 'account.language',
              icon: LucideIcons.languages,
              title: l10n.language,
              value: lang == 'ar' ? 'العربية' : 'English',
              onTap: () => context.go(Routes.language),
            ),
            const _CountryRow(),
            ListRow(id: 'account.help', icon: LucideIcons.circleHelp, title: l10n.helpCenter, onTap: () => context.push(Routes.help)),
            ListRow(id: 'account.about', icon: LucideIcons.fileText, title: l10n.aboutNawy, onTap: () => context.push(Routes.staticPage('about-us'))),
            ListRow(
              id: 'account.policies',
              icon: LucideIcons.shieldCheck,
              title: l10n.policies,
              onTap: () => context.push(Routes.staticPage('privacy-policy')),
            ),
            if (!kReleaseMode)
              ListRow(id: 'account.gallery', icon: LucideIcons.layoutGrid, title: l10n.widgetGallery, onTap: () => context.push(Routes.widgetGallery)),
            ListRow(
              id: 'account.logout',
              icon: LucideIcons.logOut,
              title: l10n.acctSignOut,
              type: ListRowType.destructive,
              divider: false,
              onTap: () => _logout(context, ref),
            ),
          ],
        ),
      ],
    );
  }

  Future<void> _logout(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.logoutConfirmTitle),
        content: Text(l10n.logoutConfirmBody),
        actions: [
          TestId(
            id: 'logout.cancel',
            child: TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          ),
          TestId(
            id: 'logout.confirm',
            child: TextButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.logout)),
          ),
        ],
      ),
    );
    if (ok != true) return;
    await ref.read(authProvider.notifier).logout();
    clearAccountCaches(ref);
    if (context.mounted) NawyToast.show(context, l10n.loggedOut);
  }
}

/// Drops per-customer data cached outside the auth-keyed providers.
void clearAccountCaches(WidgetRef ref) {
  ref.invalidate(cartProvider);
  ref.read(checkoutProvider.notifier).reset();
}

/// Section caption above a grouped card (Figma 11b "My account", title/sm secondary).
class GroupTitleText extends StatelessWidget {
  const GroupTitleText(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: NawySpace.s8),
    child: Text(text, style: NawyText.titleSm.copyWith(color: context.colors.textSecondary)),
  );
}

/// Quick tile (Figma 9:568): white, radius 12, 76 high, icon 24 + label/sm.
class _QuickTile extends StatelessWidget {
  const _QuickTile({required this.id, required this.icon, required this.label, required this.onTap});
  final String id;
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Expanded(
      child: TestId(
        id: id,
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          child: InkWell(
            borderRadius: BorderRadius.circular(NawyRadius.lg),
            onTap: onTap,
            child: SizedBox(
              height: 76,
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(icon, size: NawySize.iconLg, color: c.iconPrimary),
                  const SizedBox(height: NawySpace.s6),
                  Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: NawyText.labelSm.copyWith(color: c.textPrimary),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _CountryRow extends ConsumerWidget {
  const _CountryRow({this.divider = true});
  final bool divider;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final site = ref.watch(siteProvider);
    return ListRow(
      id: 'account.country',
      icon: LucideIcons.globe,
      title: context.l10n.country,
      value: site?.country == null ? null : '${site!.country!.flagEmoji}  ${context.tr(site.country!.shortName)}',
      divider: divider,
      onTap: () => context.go(Routes.country),
    );
  }
}

class _HelpGroup extends StatelessWidget {
  const _HelpGroup();

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return ListGroup(
      children: [
        ListRow(id: 'account.help', icon: LucideIcons.circleHelp, title: l10n.helpCenter, onTap: () => context.push(Routes.help)),
        ListRow(id: 'account.about', icon: LucideIcons.fileText, title: l10n.aboutNawy, onTap: () => context.push(Routes.staticPage('about-us'))),
        ListRow(
          id: 'account.policies',
          icon: LucideIcons.shieldCheck,
          title: l10n.policies,
          divider: !kReleaseMode,
          onTap: () => context.push(Routes.staticPage('privacy-policy')),
        ),
        if (!kReleaseMode)
          ListRow(
            id: 'account.gallery',
            icon: LucideIcons.layoutGrid,
            title: l10n.widgetGallery,
            divider: false,
            onTap: () => context.push(Routes.widgetGallery),
          ),
      ],
    );
  }
}
