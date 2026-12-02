import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../i18n/locale_controller.dart';
import '../router/routes.dart';
import '../theme/app_theme.dart';
import 'feedback_widgets.dart';

/// Fallback page for links the app can't open: unknown routes (the router's
/// `errorBuilder`), unknown `/browse/:type` types and debug-only routes in
/// release builds. Shows a localized "not found" state with a way home;
/// route details are never printed on screen.
class PlaceholderPage extends StatelessWidget {
  const PlaceholderPage({super.key, this.title, this.showAppBar = true});

  /// App-bar title; defaults to the localized "Not found".
  final String? title;
  final bool showAppBar;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: showAppBar ? AppBar(title: Text(title ?? l10n.notFoundTitle)) : null,
      body: Semantics(
        identifier: 'placeholder.notfound',
        child: EmptyState(
          illustration: Illustrations.errorGeneric,
          title: l10n.notFoundTitle,
          body: l10n.notFoundBody,
          ctaLabel: l10n.notFoundCta,
          ctaId: 'placeholder.home',
          onCta: () => context.go(Routes.home),
        ),
      ),
    );
  }
}
