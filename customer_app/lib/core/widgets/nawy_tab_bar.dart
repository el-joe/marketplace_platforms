import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import 'badges.dart';
import 'test_id.dart';

/// Bottom tab bar (Figma 7:510): Home · Categories · Deals (raised 52px
/// yellow circle, 3px white ring, overlapping the bar top by 22px) · Account
/// · Cart (red count badge, hidden at 0). Items 60h + 4 + bottom safe area,
/// top border border/default. Active = teal (filled icon where available) +
/// label/sm; inactive = icon/secondary + body/sm.
///
/// Test ids: `tab.home`, `tab.categories`, `tab.deals`, `tab.account`, `tab.cart`.
class NawyTabBar extends StatelessWidget {
  const NawyTabBar({super.key, required this.currentIndex, required this.onTap, this.cartCount = 0});

  final int currentIndex;
  final ValueChanged<int> onTap;
  final int cartCount;

  static const ids = ['tab.home', 'tab.categories', 'tab.deals', 'tab.account', 'tab.cart'];

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final bottom = MediaQuery.paddingOf(context).bottom;
    final labels = [l10n.tabHome, l10n.tabCategories, l10n.tabDeals, l10n.tabAccount, l10n.tabCart];

    Widget item(int i, IconData icon, IconData activeIcon) {
      final active = i == currentIndex;
      final color = active ? c.iconBrand : c.iconSecondary;
      Widget glyph = Icon(active ? activeIcon : icon, size: NawySize.iconLg, color: color);
      if (i == 4) {
        glyph = Stack(
          clipBehavior: Clip.none,
          children: [
            glyph,
            if (cartCount > 0)
              PositionedDirectional(
                start: 12,
                top: -8,
                child: TestId(id: 'tab.cart.badge', child: CountBadge(count: cartCount)),
              ),
          ],
        );
      }
      return Expanded(
        child: _TabSemantics(
          id: ids[i],
          label: i == 4 && cartCount > 0 ? '${labels[i]}, ${l10n.cartBadge(cartCount)}' : labels[i],
          selected: active,
          onTap: () => onTap(i),
          child: Padding(
            padding: const EdgeInsets.only(top: NawySpace.s6),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                SizedBox.square(dimension: 28, child: Center(child: glyph)),
                const SizedBox(height: NawySpace.s2),
                Text(
                  labels[i],
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: (active ? NawyText.labelSm : NawyText.bodySm).copyWith(color: active ? c.textBrand : c.textSecondary),
                ),
              ],
            ),
          ),
        ),
      );
    }

    final dealsActive = currentIndex == 2;
    final deals = Expanded(
      child: _TabSemantics(
        id: ids[2],
        label: labels[2],
        selected: dealsActive,
        onTap: () => onTap(2),
        child: Stack(
          clipBehavior: Clip.none,
          alignment: Alignment.bottomCenter,
          children: [
            Padding(
              padding: const EdgeInsets.only(bottom: NawySpace.s6),
              child: Text(
                labels[2],
                maxLines: 1,
                style: NawyText.labelSm.copyWith(color: dealsActive ? c.textBrand : c.textSecondary),
              ),
            ),
            Positioned(
              top: -22,
              child: Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: c.brandAccent,
                  shape: BoxShape.circle,
                  border: Border.all(color: c.bgSurface, width: 3),
                ),
                child: Icon(LucideIcons.percent, size: NawySize.iconLg, color: c.textOnAccent),
              ),
            ),
          ],
        ),
      ),
    );

    return Container(
      decoration: BoxDecoration(
        color: c.bgSurface,
        border: Border(top: BorderSide(color: c.borderDefault)),
      ),
      padding: EdgeInsets.only(bottom: bottom + 4),
      child: SizedBox(
        height: 60,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            item(0, LucideIcons.house, Icons.home_rounded),
            item(1, LucideIcons.layoutGrid, LucideIcons.layoutGrid),
            deals,
            item(3, LucideIcons.circleUser, Icons.account_circle),
            item(4, LucideIcons.shoppingCart, LucideIcons.shoppingCart),
          ],
        ),
      ),
    );
  }
}

class _TabSemantics extends StatelessWidget {
  const _TabSemantics({required this.id, required this.label, required this.selected, required this.onTap, required this.child});

  final String id;
  final String label;
  final bool selected;
  final VoidCallback onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) => KeyedSubtree(
        key: ValueKey(id),
        child: Semantics(
          identifier: id,
          container: true,
          button: true,
          selected: selected,
          label: label,
          excludeSemantics: true,
          child: GestureDetector(behavior: HitTestBehavior.opaque, onTap: onTap, child: child),
        ),
      );
}
