import 'package:flutter/material.dart';

import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import 'feedback_widgets.dart';

/// TODO placeholder for screens owned by later phases (P5–P8). Each route in
/// `app_router.dart` that shows this names its phase; replace it there.
class PlaceholderPage extends StatelessWidget {
  const PlaceholderPage({super.key, required this.title, required this.phase, this.params = const {}, this.showAppBar = true});

  final String title;

  /// e.g. `P5`.
  final String phase;
  final Map<String, String> params;
  final bool showAppBar;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: showAppBar ? AppBar(title: Text(title)) : null,
      body: Semantics(
        identifier: 'placeholder.$phase',
        child: Column(
          children: [
            Expanded(
              child: EmptyState(
                illustration: Illustrations.onboardWelcome,
                title: l10n.comingSoonTitle,
                body: l10n.comingSoonBody(phase),
              ),
            ),
            if (params.isNotEmpty)
              Padding(
                padding: const EdgeInsets.all(NawySpace.s16),
                child: Text(
                  params.entries.map((e) => '${e.key}: ${e.value}').join('\n'),
                  style: NawyText.bodySm.copyWith(color: c.textTertiary),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
