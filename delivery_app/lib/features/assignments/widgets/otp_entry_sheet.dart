import 'package:flutter/material.dart';
import 'package:pin_code_fields/pin_code_fields.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../shared/widgets/primary_button.dart';

/// Bottom sheet collecting the 6-digit delivery OTP from the customer.
/// Returns the entered code, or null if dismissed.
Future<String?> showOtpEntrySheet(BuildContext context, {String? errorMessage, int? remainingAttempts}) {
  return showModalBottomSheet<String>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (context) => Padding(
      padding: EdgeInsetsDirectional.fromSTEB(20, 0, 20, MediaQuery.of(context).viewInsets.bottom + 24),
      child: _OtpSheetContent(errorMessage: errorMessage, remainingAttempts: remainingAttempts),
    ),
  );
}

class _OtpSheetContent extends StatefulWidget {
  final String? errorMessage;
  final int? remainingAttempts;

  const _OtpSheetContent({this.errorMessage, this.remainingAttempts});

  @override
  State<_OtpSheetContent> createState() => _OtpSheetContentState();
}

class _OtpSheetContentState extends State<_OtpSheetContent> {
  String _code = '';

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 56,
          height: 56,
          decoration: BoxDecoration(
            color: AppTheme.primary.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(16),
          ),
          child: const Icon(Icons.verified_user_outlined, color: AppTheme.primary, size: 28),
        ),
        const SizedBox(height: 12),
        Text(
          l10n.otpTitle,
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 8),
        Text(
          l10n.otpSubtitle,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppTheme.textSecondary),
        ),
        const SizedBox(height: 24),
        // The code is digits read left-to-right in both languages.
        Directionality(
          textDirection: TextDirection.ltr,
          child: PinCodeTextField(
            appContext: context,
            length: 6,
            keyboardType: TextInputType.number,
            animationType: AnimationType.fade,
            pinTheme: PinTheme(
              shape: PinCodeFieldShape.box,
              borderRadius: BorderRadius.circular(AppTheme.radiusControl),
              fieldHeight: 56,
              fieldWidth: 46,
              borderWidth: 1.5,
              activeColor: AppTheme.primary,
              selectedColor: AppTheme.primary,
              inactiveColor: AppTheme.border,
            ),
            onChanged: (value) => setState(() => _code = value),
            onCompleted: (value) => setState(() => _code = value),
          ),
        ),
        if (widget.errorMessage != null) ...[
          const SizedBox(height: 12),
          Text(widget.errorMessage!, textAlign: TextAlign.center, style: const TextStyle(color: AppTheme.danger)),
        ],
        if (widget.remainingAttempts != null) ...[
          const SizedBox(height: 4),
          Text(l10n.otpAttemptsRemaining(widget.remainingAttempts!), style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
        ],
        const SizedBox(height: 20),
        PrimaryButton(
          label: l10n.verifyAndConfirm,
          onPressed: _code.length == 6 ? () => Navigator.of(context).pop(_code) : null,
        ),
      ],
    );
  }
}
