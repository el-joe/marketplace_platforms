import '../../../core/i18n/locale_controller.dart';

String? requiredField(AppLocalizations l10n, String v) => v.trim().isEmpty ? l10n.fieldRequired : null;

String? validateEmail(AppLocalizations l10n, String v) {
  if (v.trim().isEmpty) return l10n.fieldRequired;
  final ok = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.trim());
  return ok ? null : l10n.invalidEmail;
}

String? validatePassword(AppLocalizations l10n, String v) {
  if (v.isEmpty) return l10n.fieldRequired;
  return v.length < 8 ? l10n.passwordTooShort : null;
}
