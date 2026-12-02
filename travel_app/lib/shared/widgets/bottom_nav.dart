import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';

class BottomNavShell extends StatelessWidget {
  const BottomNavShell({super.key, required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final items = [
      (icon: Icons.home_outlined, activeIcon: Icons.home, label: l10n.navDashboard),
      (icon: Icons.flight_takeoff_outlined, activeIcon: Icons.flight_takeoff, label: l10n.navPackages),
      (icon: Icons.book_online_outlined, activeIcon: Icons.book_online, label: l10n.navBookings),
      (icon: Icons.account_balance_wallet_outlined, activeIcon: Icons.account_balance_wallet, label: l10n.navFinance),
      (icon: Icons.person_outline, activeIcon: Icons.person, label: l10n.navProfile),
    ];
    return Scaffold(
      body: navigationShell,
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: navigationShell.currentIndex,
        onTap: (index) => navigationShell.goBranch(
          index,
          initialLocation: index == navigationShell.currentIndex,
        ),
        items: [
          for (final item in items)
            BottomNavigationBarItem(
              icon: Icon(item.icon),
              activeIcon: Icon(item.activeIcon),
              label: item.label,
            ),
        ],
      ),
    );
  }
}
