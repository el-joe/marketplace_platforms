import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/router/routes.dart';
import '../../auth/providers/auth_controller.dart';
import '../../product/ui/product_actions.dart' show currentLocation;

/// True when signed in; otherwise opens login (which comes back here) and returns false.
bool ensureLoggedIn(BuildContext context, WidgetRef ref) {
  if (ref.read(authProvider).isLoggedIn) return true;
  context.push(Routes.login(from: currentLocation(context)));
  return false;
}
