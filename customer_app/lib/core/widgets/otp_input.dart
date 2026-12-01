import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/app_theme.dart';
import 'test_id.dart';

/// 6 OTP boxes (Figma 10c/10d). One hidden text field drives the boxes so
/// paste and SMS autofill work; digits stay LTR in Arabic too.
class OtpInput extends StatefulWidget {
  const OtpInput({super.key, this.length = 6, required this.onChanged, this.onCompleted, this.hasError = false, this.id = 'otp.input'});

  final int length;
  final ValueChanged<String> onChanged;
  final ValueChanged<String>? onCompleted;
  final bool hasError;
  final String? id;

  @override
  State<OtpInput> createState() => _OtpInputState();
}

class _OtpInputState extends State<OtpInput> {
  final _controller = TextEditingController();
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    _focus.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _controller.dispose();
    _focus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final text = _controller.text;
    return TestId(
      id: widget.id,
      child: Directionality(
        textDirection: TextDirection.ltr,
        child: Stack(
          children: [
            // Real input, invisible, sized to the boxes so taps focus it.
            Positioned.fill(
              child: Opacity(
                opacity: 0,
                child: TextField(
                  controller: _controller,
                  focusNode: _focus,
                  autofocus: true,
                  keyboardType: TextInputType.number,
                  autofillHints: const [AutofillHints.oneTimeCode],
                  maxLength: widget.length,
                  showCursor: false,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: const InputDecoration(counterText: '', border: InputBorder.none),
                  onChanged: (v) {
                    setState(() {});
                    widget.onChanged(v);
                    if (v.length == widget.length) widget.onCompleted?.call(v);
                  },
                ),
              ),
            ),
            IgnorePointer(
              child: Row(
                children: [
                  for (var i = 0; i < widget.length; i++) ...[
                    if (i > 0) const SizedBox(width: NawySpace.s8),
                    Expanded(
                      child: Container(
                        height: 56,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: c.bgSurface,
                          borderRadius: BorderRadius.circular(NawyRadius.md),
                          border: Border.all(
                            color: widget.hasError
                                ? c.statusError
                                : (_focus.hasFocus && i == text.length.clamp(0, widget.length - 1))
                                    ? c.borderSelected
                                    : (i < text.length ? c.borderStrong : c.borderDefault),
                            width: (_focus.hasFocus && i == text.length) || widget.hasError ? 1.5 : 1,
                          ),
                        ),
                        child: i < text.length
                            ? Text(text[i], style: NawyText.titleLg.copyWith(color: c.textPrimary))
                            : (_focus.hasFocus && i == text.length)
                                ? Container(width: 2, height: 22, color: c.brandPrimary)
                                : null,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
