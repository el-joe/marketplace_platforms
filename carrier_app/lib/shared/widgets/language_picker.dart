import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';

/// App-bar action that opens the English / العربية picker. The carrier app
/// has no profile screen, so this lives on the dashboard and login screens.
class LanguageButton extends ConsumerWidget {
  /// Called after the language changed, e.g. to refetch server-side texts.
  final VoidCallback? onChanged;

  const LanguageButton({super.key, this.onChanged});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return IconButton(
      icon: const Icon(Icons.language),
      tooltip: context.l10n.language,
      onPressed: () => _pickLanguage(context, ref),
    );
  }

  Future<void> _pickLanguage(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final current = context.lang;
    final picked = await showModalBottomSheet<String>(
      context: context,
      builder: (sheetContext) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(title: Text(l10n.language, style: Theme.of(sheetContext).textTheme.titleMedium)),
            for (final option in [('en', l10n.languageEnglish), ('ar', l10n.languageArabic)])
              ListTile(
                title: Text(option.$2),
                trailing: option.$1 == current ? const Icon(Icons.check, color: AppTheme.primary) : null,
                onTap: () => Navigator.of(sheetContext).pop(option.$1),
              ),
          ],
        ),
      ),
    );
    if (picked != null && picked != current) {
      await ref.read(localeProvider.notifier).set(picked);
      onChanged?.call();
    }
  }
}
