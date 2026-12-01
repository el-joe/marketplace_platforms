import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/auth_repository.dart';
import '../providers/auth_controller.dart';
import 'auth_validators.dart';

/// Shared layout of the OTP frames (10c `20:3242`, 10d `20:3287`): back bar,
/// 56px icon tile, title, body, content, sticky primary button.
class _OtpScaffold extends StatelessWidget {
  const _OtpScaffold({
    required this.icon,
    required this.title,
    required this.body,
    required this.children,
    required this.button,
  });

  final IconData icon;
  final String title;
  final String body;
  final List<Widget> children;
  final Widget button;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Scaffold(
      backgroundColor: c.bgSurface,
      body: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(
              height: NawySize.appBar,
              child: Align(
                alignment: AlignmentDirectional.centerStart,
                child: NawyIconButton(
                  icon: LucideIcons.chevronLeftDir,
                  iconSize: NawySize.iconLg,
                  tooltip: context.l10n.back,
                  background: Colors.transparent,
                  id: 'otp.back',
                  onPressed: () => context.canPop() ? context.pop() : context.go(Routes.account),
                ),
              ),
            ),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: NawySpace.s8),
                    Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                      child: Icon(icon, size: NawySize.iconLg, color: c.iconBrand),
                    ),
                    const SizedBox(height: NawySpace.s16),
                    Text(title, style: NawyText.titleLg.copyWith(color: c.textPrimary)),
                    const SizedBox(height: NawySpace.s8),
                    Text(body, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                    const SizedBox(height: NawySpace.s20),
                    ...children,
                  ],
                ),
              ),
            ),
            Padding(padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s16), child: button),
          ],
        ),
      ),
    );
  }
}

/// "Didn't get the code? Resend in 0:42" with a 60 s cooldown.
class _ResendRow extends StatefulWidget {
  const _ResendRow({required this.onResend});

  final Future<void> Function() onResend;

  @override
  State<_ResendRow> createState() => _ResendRowState();
}

class _ResendRowState extends State<_ResendRow> {
  static const cooldown = 60;
  int _left = cooldown;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _start();
  }

  void _start() {
    _timer?.cancel();
    setState(() => _left = cooldown);
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) return;
      setState(() => _left--);
      if (_left <= 0) t.cancel();
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final mmss = '${_left ~/ 60}:${(_left % 60).toString().padLeft(2, '0')}';
    return Row(
      children: [
        Text(l10n.didntGetCode, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
        const SizedBox(width: NawySpace.s4),
        if (_left > 0)
          Text(l10n.resendIn(mmss), style: NawyText.bodyMd.copyWith(color: c.textTertiary))
        else
          TestId(
            id: 'otp.resend',
            child: InkWell(
              onTap: () async {
                await widget.onResend();
                if (mounted) _start();
              },
              child: Text(l10n.resend, style: NawyText.labelMd.copyWith(color: c.textLink)),
            ),
          ),
      ],
    );
  }
}

/// Verify phone/email after login or sign-up (`security/verify-{phone|email}`).
class OtpVerifyScreen extends ConsumerStatefulWidget {
  const OtpVerifyScreen({super.key, required this.channel, this.destination, this.from});

  final OtpChannel channel;
  final String? destination;
  final String? from;

  @override
  ConsumerState<OtpVerifyScreen> createState() => _OtpVerifyScreenState();
}

class _OtpVerifyScreenState extends ConsumerState<OtpVerifyScreen> {
  String _code = '';
  String? _error;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _send());
  }

  Future<void> _send() async {
    try {
      await ref.read(authRepositoryProvider).sendVerificationOtp(widget.channel);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = apiErrorText(context.l10n, e));
    }
  }

  Future<void> _verify() async {
    final l10n = context.l10n;
    if (_code.length != 6) {
      setState(() => _error = l10n.otpIncomplete);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).verifyOtp(widget.channel, _code);
      await ref.read(authProvider.notifier).refreshProfile();
      if (!mounted) return;
      NawyToast.show(context, widget.channel == OtpChannel.phone ? l10n.phoneVerified : l10n.emailVerified, type: ToastType.success);
      _leave();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.fieldError('otp') ?? apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _leave() {
    final from = widget.from;
    if (from != null && from.isNotEmpty) {
      context.go(from);
    } else if (context.canPop()) {
      context.pop(true);
    } else {
      context.go(Routes.account);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final customer = ref.watch(authProvider).customer;
    final isPhone = widget.channel == OtpChannel.phone;
    final dest = widget.destination ?? (isPhone ? customer?.phone : customer?.email) ?? '';
    return _OtpScaffold(
      icon: isPhone ? LucideIcons.phone : LucideIcons.mail,
      title: isPhone ? l10n.verifyPhoneTitle : l10n.verifyEmailTitle,
      body: l10n.otpSentTo(dest),
      button: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          NawyButton(label: l10n.verify, onPressed: _verify, loading: _busy, expand: true, id: 'otp.submit'),
          const SizedBox(height: NawySpace.s4),
          NawyButton(label: l10n.skipForNow, onPressed: _leave, style: NawyButtonStyle.ghost, size: NawyButtonSize.medium, id: 'otp.skip'),
        ],
      ),
      children: [
        OtpInput(
          hasError: _error != null,
          onChanged: (v) => setState(() {
            _code = v;
            _error = null;
          }),
          onCompleted: (_) => _verify(),
        ),
        if (_error != null) ...[
          const SizedBox(height: NawySpace.s8),
          Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError)),
        ],
        const SizedBox(height: NawySpace.s16),
        _ResendRow(onResend: _send),
      ],
    );
  }
}

/// Forgot password, step 1: ask for email/phone and `POST /v1/otp/send`.
class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key, this.prefill});

  final String? prefill;

  @override
  ConsumerState<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  late final _id = TextEditingController(text: widget.prefill);
  String? _error;
  bool _busy = false;

  @override
  void dispose() {
    _id.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final l10n = context.l10n;
    final err = requiredField(l10n, _id.text);
    setState(() => _error = err);
    if (err != null) return;
    setState(() => _busy = true);
    try {
      await ref.read(authRepositoryProvider).sendResetOtp(_id.text);
      if (mounted) context.pushReplacement(Routes.authReset(_id.text.trim()));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.fieldError('email_or_phone') ?? apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return _OtpScaffold(
      icon: LucideIcons.lock,
      title: l10n.forgotTitle,
      body: l10n.forgotBody,
      button: NawyButton(label: l10n.sendCode, onPressed: _send, loading: _busy, expand: true, id: 'forgot.submit'),
      children: [
        NawyTextField(
          id: 'forgot.email',
          label: l10n.emailOrMobile,
          hint: l10n.emailOrMobileHint,
          controller: _id,
          errorText: _error,
          keyboardType: TextInputType.emailAddress,
          onSubmitted: (_) => _send(),
        ),
      ],
    );
  }
}

/// Forgot password, step 2 (Figma 10d): code + new password → `POST /v1/otp/verify`.
class ResetPasswordScreen extends ConsumerStatefulWidget {
  const ResetPasswordScreen({super.key, required this.emailOrPhone});

  final String emailOrPhone;

  @override
  ConsumerState<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends ConsumerState<ResetPasswordScreen> {
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  String _code = '';
  Map<String, String?> _errors = {};
  String? _formError;
  bool _busy = false;

  @override
  void dispose() {
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    final errors = {
      'otp': _code.length == 6 ? null : l10n.otpIncomplete,
      'new_password': validatePassword(l10n, _password.text),
      'new_password_confirmation': _confirm.text == _password.text ? null : l10n.passwordsDontMatch,
    };
    setState(() {
      _errors = errors;
      _formError = null;
    });
    if (errors.values.any((e) => e != null)) return;
    setState(() => _busy = true);
    try {
      await ref.read(authRepositoryProvider).resetPassword(emailOrPhone: widget.emailOrPhone, otp: _code, password: _password.text);
      if (!mounted) return;
      NawyToast.show(context, l10n.passwordResetDone, type: ToastType.success);
      context.pushReplacement(Routes.login());
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _errors = {for (final k in ['otp', 'new_password', 'new_password_confirmation']) k: e.fieldError(k)};
        _formError = e.errors.isEmpty ? apiErrorText(l10n, e) : null;
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    return _OtpScaffold(
      icon: LucideIcons.lock,
      title: l10n.resetTitle,
      body: l10n.resetBody(widget.emailOrPhone),
      button: NawyButton(label: l10n.resetPassword, onPressed: _submit, loading: _busy, expand: true, id: 'reset.submit'),
      children: [
        OtpInput(hasError: _errors['otp'] != null, onChanged: (v) => setState(() => _code = v)),
        if (_errors['otp'] != null) ...[
          const SizedBox(height: NawySpace.s8),
          Text(_errors['otp']!, style: NawyText.bodySm.copyWith(color: c.statusError)),
        ],
        const SizedBox(height: NawySpace.s16),
        _ResendRow(onResend: () => ref.read(authRepositoryProvider).sendResetOtp(widget.emailOrPhone)),
        const SizedBox(height: NawySpace.s20),
        NawyTextField(
          id: 'reset.password',
          label: l10n.newPassword,
          controller: _password,
          obscure: true,
          errorText: _errors['new_password'],
          autofillHints: const [AutofillHints.newPassword],
        ),
        const SizedBox(height: 14),
        NawyTextField(
          id: 'reset.confirm',
          label: l10n.confirmNewPassword,
          controller: _confirm,
          obscure: true,
          errorText: _errors['new_password_confirmation'],
        ),
        if (_formError != null) ...[
          const SizedBox(height: NawySpace.s12),
          Text(_formError!, style: NawyText.bodyMd.copyWith(color: c.statusError)),
        ],
      ],
    );
  }
}
