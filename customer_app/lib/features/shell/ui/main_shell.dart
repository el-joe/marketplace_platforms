import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../cart/providers/cart_count_provider.dart';

/// Main shell: the 5 tab branches (each its own navigator stack) + tab bar.
/// Tapping the active tab pops that branch to its root.
class MainShell extends ConsumerWidget {
  const MainShell({super.key, required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final count = ref.watch(cartCountProvider).value ?? 0;
    ref.listen(authProvider.select((s) => s.expired), (prev, expired) {
      if (expired) NawyToast.show(context, context.l10n.sessionExpired, type: ToastType.error);
    });
    return Scaffold(
      body: shell,
      bottomNavigationBar: NawyTabBar(
        currentIndex: shell.currentIndex,
        cartCount: count,
        onTap: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
      ),
    );
  }
}
