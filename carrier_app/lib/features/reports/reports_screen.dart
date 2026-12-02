import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';

import 'claims_tab.dart';
import 'cod_settlements_tab.dart';
import 'earnings_tab.dart';
import 'orders_tab.dart';
import 'payouts_tab.dart';
import 'performance_tab.dart';

class ReportsScreen extends StatelessWidget {
  const ReportsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return DefaultTabController(
      length: 6,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.navReports),
          bottom: TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: l10n.tabOrders),
              Tab(text: l10n.tabEarnings),
              Tab(text: l10n.tabPayouts),
              Tab(text: l10n.tabCodSettlements),
              Tab(text: l10n.tabPerformance),
              Tab(text: l10n.tabClaims),
            ],
          ),
        ),
        body: const TabBarView(
          children: [
            OrdersTab(),
            EarningsTab(),
            PayoutsTab(),
            CodSettlementsTab(),
            PerformanceTab(),
            ClaimsTab(),
          ],
        ),
      ),
    );
  }
}
