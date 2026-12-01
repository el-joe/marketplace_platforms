import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../providers/auth_controller.dart';
import 'auth_validators.dart';

/// Login / Sign-up tabs (Figma 10 `20:3112`, 10b `20:3162`).
/// Email + password per PLAN §5 G6; login accepts email **or** phone.
class AuthScreen extends ConsumerStatefulWidget {
  const AuthScreen({super.key, this.signUp = false, this.from});

  final bool signUp;

  /// Where to go after success (deep link that required login).
  final String? from;

  @override
  ConsumerState<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends ConsumerState<AuthScreen> {
  late int _tab = widget.signUp ? 1 : 0;
  bool _busy = false;
  String? _formError;
  Map<String, String?> _errors = {};

  // Login
  final _loginId = TextEditingController();
  final _loginPassword = TextEditingController();

  // Sign up
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _referral = TextEditingController();
  String? _gender;
  bool _showReferral = false;

  @override
  void dispose() {
    for (final c in [_loginId, _loginPassword, _name, _email, _phone, _password, _referral]) {
      c.dispose();
    }
    super.dispose();
  }

  void _setTab(int i) => setState(() {
        _tab = i;
        _errors = {};
        _formError = null;
      });

  /// Navigates through [router] (captured before the async call): the router
  /// refreshes on the auth change and may remount this screen meanwhile.
  void _done(GoRouter router, {String? verifyPhone}) {
    final from = widget.from;
    if (verifyPhone != null) {
      router.pushReplacement(Routes.authVerify(channel: 'phone', destination: verifyPhone, from: from));
    } else if (from != null && from.isNotEmpty) {
      router.go(from);
    } else {
      // `go` (not pop): a pushed page's pop is unreliable after the router
      // refreshed on the auth change. Callers that want to come back pass `from`.
      router.go(Routes.account);
    }
  }

  String? _fullPhone() {
    final raw = _phone.text.replaceAll(RegExp(r'\s'), '');
    if (raw.isEmpty) return null;
    if (raw.startsWith('+')) return raw;
    final prefix = ref.read(siteProvider)?.country?.phonePrefix ?? '';
    return '$prefix${raw.startsWith('0') ? raw.substring(1) : raw}';
  }

  Future<void> _submitLogin() async {
    final l10n = context.l10n;
    final errors = {
      'email_or_phone': requiredField(l10n, _loginId.text),
      'password': requiredField(l10n, _loginPassword.text),
    };
    setState(() {
      _errors = errors;
      _formError = null;
    });
    if (errors.values.any((e) => e != null)) return;
    final router = GoRouter.of(context);
    final auth = ref.read(authProvider.notifier);
    await _run(() async {
      await auth.login(_loginId.text, _loginPassword.text);
      _done(router);
    });
  }

  Future<void> _submitSignUp() async {
    final l10n = context.l10n;
    final errors = {
      'name': requiredField(l10n, _name.text),
      'email': validateEmail(l10n, _email.text),
      'password': validatePassword(l10n, _password.text),
    };
    setState(() {
      _errors = errors;
      _formError = null;
    });
    if (errors.values.any((e) => e != null)) return;
    final phone = _fullPhone();
    final router = GoRouter.of(context);
    final auth = ref.read(authProvider.notifier);
    await _run(() async {
      await auth.register(
            name: _name.text,
            email: _email.text,
            password: _password.text,
            phone: phone,
            gender: _gender,
            referralCode: _showReferral ? _referral.text : null,
          );
      _done(router, verifyPhone: phone);
    });
  }

  Future<void> _run(Future<void> Function() action) async {
    FocusScope.of(context).unfocus();
    setState(() => _busy = true);
    try {
      await action();
    } on ApiException catch (e) {
      if (!mounted) return;
      final l10n = context.l10n;
      setState(() {
        _errors = {
          for (final k in ['email_or_phone', 'password', 'name', 'email', 'phone', 'referral_code', 'gender']) k: e.fieldError(k),
        };
        // Field errors are shown inline; anything else goes above the button.
        // Login 401 = bad credentials. Localized here because the server
        // answers in Arabic until the X-Locale middleware is deployed (P1 G3).
        _formError = e.errors.isNotEmpty
            ? null
            : (_tab == 0 && e.kind == ApiErrorKind.unauthorized)
                ? l10n.invalidCredentials
                : apiErrorText(l10n, e);
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final isLogin = _tab == 0;
    return Scaffold(
      backgroundColor: c.bgSurface,
      body: SafeArea(
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SizedBox(
                height: NawySize.appBar,
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12),
                  child: Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: NawyIconButton(
                      icon: LucideIcons.x,
                      tooltip: l10n.close,
                      id: 'auth.close',
                      onPressed: () => context.canPop() ? context.pop() : context.go(Routes.home),
                    ),
                  ),
                ),
              ),
              Expanded(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (isLogin)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: NawySpace.s8),
                          child: Center(
                            child: Image.asset(Illustrations.onboardWelcome, width: 150, height: 150, excludeFromSemantics: true),
                          ),
                        ),
                      Text(
                        isLogin ? l10n.loginTitle : l10n.signupTitle,
                        textAlign: TextAlign.center,
                        style: NawyText.titleLg.copyWith(color: c.textPrimary),
                      ),
                      const SizedBox(height: 14),
                      Center(
                        child: SizedBox(
                          width: 280,
                          child: NawySegmentedControl(
                            labels: [l10n.logIn, l10n.signUp],
                            selectedIndex: _tab,
                            onChanged: _setTab,
                            id: 'auth.tab',
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      if (isLogin) ..._loginFields(context) else ..._signUpFields(context),
                    ],
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s16),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (_formError != null)
                      Padding(
                        padding: const EdgeInsets.only(bottom: NawySpace.s12),
                        child: Semantics(
                          liveRegion: true,
                          identifier: 'auth.error',
                          child: Container(
                            padding: const EdgeInsets.all(NawySpace.s12),
                            decoration: BoxDecoration(
                              color: c.statusErrorSubtle,
                              borderRadius: BorderRadius.circular(NawyRadius.md),
                            ),
                            child: Row(
                              children: [
                                Icon(LucideIcons.circleAlert, size: NawySize.iconMd, color: c.statusError),
                                const SizedBox(width: NawySpace.s8),
                                Expanded(child: Text(_formError!, style: NawyText.bodyMd.copyWith(color: c.statusError))),
                              ],
                            ),
                          ),
                        ),
                      ),
                    NawyButton(
                      label: isLogin ? l10n.logIn : l10n.createAccount,
                      expand: true,
                      loading: _busy,
                      id: isLogin ? 'login.submit' : 'signup.submit',
                      onPressed: isLogin ? _submitLogin : _submitSignUp,
                    ),
                    const SizedBox(height: 14),
                    _TermsLine(),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  List<Widget> _loginFields(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    return [
      NawyTextField(
        id: 'login.email',
        label: l10n.emailOrMobile,
        hint: l10n.emailOrMobileHint,
        controller: _loginId,
        errorText: _errors['email_or_phone'],
        keyboardType: TextInputType.emailAddress,
        textInputAction: TextInputAction.next,
        autofillHints: const [AutofillHints.username, AutofillHints.email],
      ),
      const SizedBox(height: 14),
      NawyTextField(
        id: 'login.password',
        label: l10n.password,
        hint: l10n.passwordHint,
        controller: _loginPassword,
        errorText: _errors['password'],
        obscure: true,
        textInputAction: TextInputAction.done,
        autofillHints: const [AutofillHints.password],
        onSubmitted: (_) => _submitLogin(),
      ),
      const SizedBox(height: 14),
      Align(
        alignment: AlignmentDirectional.centerEnd,
        child: TestId(
          id: 'login.forgot',
          child: InkWell(
            onTap: () => context.push(Routes.authForgot(prefill: _loginId.text)),
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
              child: Text(l10n.forgotPassword, style: NawyText.labelMd.copyWith(color: c.textLink)),
            ),
          ),
        ),
      ),
    ];
  }

  List<Widget> _signUpFields(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final prefix = ref.watch(siteProvider)?.country?.phonePrefix;
    return [
      NawyTextField(
        id: 'signup.name',
        label: l10n.fullName,
        hint: l10n.fullNameHint,
        controller: _name,
        errorText: _errors['name'],
        textInputAction: TextInputAction.next,
        autofillHints: const [AutofillHints.name],
      ),
      const SizedBox(height: 14),
      NawyTextField(
        id: 'signup.email',
        label: l10n.email,
        hint: l10n.emailHint,
        controller: _email,
        errorText: _errors['email'],
        keyboardType: TextInputType.emailAddress,
        textInputAction: TextInputAction.next,
        autofillHints: const [AutofillHints.email],
      ),
      const SizedBox(height: 14),
      NawyTextField(
        id: 'signup.phone',
        label: l10n.mobileOptional,
        controller: _phone,
        errorText: _errors['phone'],
        prefixText: prefix == null ? null : '$prefix  ',
        keyboardType: TextInputType.phone,
        textInputAction: TextInputAction.next,
        autofillHints: const [AutofillHints.telephoneNumberNational],
        inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9+ ]'))],
      ),
      const SizedBox(height: 14),
      NawyTextField(
        id: 'signup.password',
        label: l10n.password,
        hint: l10n.passwordHint,
        controller: _password,
        errorText: _errors['password'],
        obscure: true,
        autofillHints: const [AutofillHints.newPassword],
      ),
      const SizedBox(height: 14),
      Row(
        children: [
          NawyChip(
            id: 'signup.gender.male',
            label: l10n.male,
            type: NawyChipType.choice,
            selected: _gender == 'male',
            onTap: () => setState(() => _gender = _gender == 'male' ? null : 'male'),
          ),
          const SizedBox(width: NawySpace.s8),
          NawyChip(
            id: 'signup.gender.female',
            label: l10n.female,
            type: NawyChipType.choice,
            selected: _gender == 'female',
            onTap: () => setState(() => _gender = _gender == 'female' ? null : 'female'),
          ),
        ],
      ),
      const SizedBox(height: 14),
      if (_showReferral)
        NawyTextField(
          id: 'signup.referral',
          label: l10n.referralCode,
          controller: _referral,
          errorText: _errors['referral_code'],
          inputFormatters: [LengthLimitingTextInputFormatter(8)],
        )
      else
        Center(
          child: TestId(
            id: 'signup.referral.toggle',
            child: InkWell(
              onTap: () => setState(() => _showReferral = true),
              child: Padding(
                padding: const EdgeInsets.all(NawySpace.s4),
                child: Text(l10n.haveReferralCode, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
          ),
        ),
    ];
  }
}

class _TermsLine extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final base = NawyText.bodySm.copyWith(color: c.textSecondary);
    final link = base.copyWith(color: c.textLink);
    return Text.rich(
      TextSpan(children: [
        TextSpan(text: l10n.termsPrefix),
        TextSpan(
          text: l10n.terms,
          style: link,
          recognizer: TapGestureRecognizer()..onTap = () => context.push(Routes.staticPage('terms-and-conditions')),
        ),
        TextSpan(text: l10n.and),
        TextSpan(
          text: l10n.privacyPolicy,
          style: link,
          recognizer: TapGestureRecognizer()..onTap = () => context.push(Routes.staticPage('privacy-policy')),
        ),
      ]),
      textAlign: TextAlign.center,
      style: base,
    );
  }
}
