import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import 'test_id.dart';

/// Text field (Figma 5:210): label above (body/sm-strong, secondary), 48px
/// input, radius 8, border/strong 1px; focus = teal 1.5px; error = status/error
/// border + helper below. Filled fields show a clear (x) button; password
/// fields show an eye toggle instead.
class NawyTextField extends StatefulWidget {
  const NawyTextField({
    super.key,
    required this.label,
    this.controller,
    this.hint,
    this.errorText,
    this.helperText,
    this.obscure = false,
    this.keyboardType,
    this.textInputAction,
    this.autofillHints,
    this.onChanged,
    this.onSubmitted,
    this.enabled = true,
    this.clearable = true,
    this.prefixText,
    this.inputFormatters,
    this.focusNode,
    this.id,
  });

  final String label;
  final TextEditingController? controller;
  final String? hint;
  final String? errorText;
  final String? helperText;
  final bool obscure;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final Iterable<String>? autofillHints;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onSubmitted;
  final bool enabled;
  final bool clearable;
  final String? prefixText;
  final List<TextInputFormatter>? inputFormatters;
  final FocusNode? focusNode;
  final String? id;

  @override
  State<NawyTextField> createState() => _NawyTextFieldState();
}

class _NawyTextFieldState extends State<NawyTextField> {
  late final TextEditingController _controller = widget.controller ?? TextEditingController();
  late bool _hidden = widget.obscure;

  @override
  void initState() {
    super.initState();
    _controller.addListener(_onText);
  }

  void _onText() => setState(() {});

  @override
  void dispose() {
    _controller.removeListener(_onText);
    if (widget.controller == null) _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final hasError = widget.errorText != null;
    OutlineInputBorder border(Color color, double width) => OutlineInputBorder(
          borderRadius: BorderRadius.circular(NawyRadius.md),
          borderSide: BorderSide(color: color, width: width),
        );

    Widget? suffix;
    if (widget.obscure) {
      suffix = IconButton(
        tooltip: _hidden ? l10n.showPassword : l10n.hidePassword,
        icon: Icon(_hidden ? LucideIcons.eye : LucideIcons.eyeOff, size: 18, color: c.iconSecondary),
        onPressed: () => setState(() => _hidden = !_hidden),
      );
    } else if (widget.clearable && widget.enabled && _controller.text.isNotEmpty) {
      suffix = IconButton(
        tooltip: l10n.clearText,
        icon: Icon(LucideIcons.x, size: 18, color: c.iconSecondary),
        onPressed: () {
          _controller.clear();
          widget.onChanged?.call('');
        },
      );
    }

    return TestId(
      id: widget.id,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(widget.label, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s6),
          TextField(
            controller: _controller,
            focusNode: widget.focusNode,
            enabled: widget.enabled,
            obscureText: _hidden,
            keyboardType: widget.keyboardType,
            textInputAction: widget.textInputAction,
            autofillHints: widget.autofillHints,
            inputFormatters: widget.inputFormatters,
            onChanged: widget.onChanged,
            onSubmitted: widget.onSubmitted,
            style: NawyText.bodyLg.copyWith(color: widget.enabled ? c.textPrimary : c.textDisabled),
            cursorColor: c.brandPrimary,
            decoration: InputDecoration(
              isDense: true,
              hintText: widget.hint,
              hintStyle: NawyText.bodyLg.copyWith(color: c.textTertiary),
              prefixText: widget.prefixText,
              prefixStyle: NawyText.bodyLg.copyWith(color: c.textPrimary),
              filled: true,
              fillColor: widget.enabled ? c.bgSurface : c.bgDisabled,
              hoverColor: Colors.transparent,
              constraints: const BoxConstraints(minHeight: NawySize.input),
              contentPadding: const EdgeInsetsDirectional.fromSTEB(NawySpace.s16, 12, NawySpace.s8, 12),
              suffixIcon: suffix,
              suffixIconConstraints: const BoxConstraints(minWidth: 40, minHeight: 40),
              enabledBorder: border(hasError ? c.statusError : c.borderStrong, hasError ? 1.5 : 1),
              focusedBorder: border(hasError ? c.statusError : c.borderSelected, 1.5),
              disabledBorder: border(c.borderDefault, 1),
              errorBorder: border(c.statusError, 1.5),
              focusedErrorBorder: border(c.statusError, 1.5),
            ),
          ),
          if (hasError || widget.helperText != null) ...[
            const SizedBox(height: NawySpace.s4),
            Text(
              widget.errorText ?? widget.helperText!,
              style: NawyText.bodySm.copyWith(color: hasError ? c.statusError : c.textTertiary),
            ),
          ],
        ],
      ),
    );
  }
}
