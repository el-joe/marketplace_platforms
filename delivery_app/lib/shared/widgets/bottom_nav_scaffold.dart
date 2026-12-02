import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';

class BottomNavScaffold extends StatelessWidget {
  final Widget child;
  final String location;

  const BottomNavScaffold({super.key, required this.child, required this.location});

  static const _tabs = [
    (path: '/dashboard', icon: Icons.home_outlined, activeIcon: Icons.home),
    (path: '/assignments', icon: Icons.local_shipping_outlined, activeIcon: Icons.local_shipping),
    (path: '/earnings', icon: Icons.account_balance_wallet_outlined, activeIcon: Icons.account_balance_wallet),
    (path: '/notifications', icon: Icons.notifications_outlined, activeIcon: Icons.notifications),
    (path: '/profile', icon: Icons.person_outline, activeIcon: Icons.person),
  ];

  int get _currentIndex {
    final index = _tabs.indexWhere((t) => location.startsWith(t.path));
    return index == -1 ? 0 : index;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final labels = [l10n.navHome, l10n.navDeliveries, l10n.navEarnings, l10n.navAlerts, l10n.navProfile];
    return Scaffold(
      body: child,
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentIndex,
        onTap: (index) => context.go(_tabs[index].path),
        items: [
          for (var i = 0; i < _tabs.length; i++)
            BottomNavigationBarItem(
              icon: Icon(_tabs[i].icon),
              activeIcon: Icon(_tabs[i].activeIcon),
              label: labels[i],
            ),
        ],
      ),
    );
  }
}
