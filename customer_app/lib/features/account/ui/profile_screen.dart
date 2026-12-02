import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_models.dart';
import '../data/account_repository.dart';
import '../providers/account_providers.dart';
import 'account_widgets.dart';

/// Account › Profile: view + edit (`GET/PUT /profile`). No Figma frame: built
/// from the form components of 09b. Email is read-only (no change-email API,
/// G37); a new phone number clears verification, so the screen offers the OTP
/// right after saving. Tapping the avatar picks a photo and uploads it
/// (`POST /profile/avatar`).
class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(profileProvider);
    return AccountPage(
      title: context.l10n.acctProfile,
      body: AsyncList<Profile>(
        value: async,
        onRetry: () => ref.invalidate(profileProvider),
        empty: const SizedBox.shrink(),
        isEmpty: (_) => false,
        builder: (p) => _ProfileForm(key: ValueKey(p.id), profile: p),
      ),
    );
  }
}

class _ProfileForm extends ConsumerStatefulWidget {
  const _ProfileForm({super.key, required this.profile});
  final Profile profile;

  @override
  ConsumerState<_ProfileForm> createState() => _ProfileFormState();
}

class _ProfileFormState extends ConsumerState<_ProfileForm> {
  late final _name = TextEditingController(text: widget.profile.name);
  late final _phone = TextEditingController(text: widget.profile.phone ?? '');
  late final _nationality = TextEditingController(text: widget.profile.nationality ?? '');
  late final _email = TextEditingController(text: widget.profile.email ?? '');
  late DateTime? _dob = widget.profile.dateOfBirth;
  late String? _gender = widget.profile.gender;
  late bool _tourist = widget.profile.isTourist;
  bool _saving = false;
  bool _uploading = false;
  late String? _avatarUrl = widget.profile.avatarUrl;
  ApiException? _error;
  String? _nameError;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _nationality.dispose();
    _email.dispose();
    super.dispose();
  }

  Future<void> _pickDob() async {
    final now = DateTime.now();
    final d = await showDatePicker(
      context: context,
      initialDate: _dob ?? DateTime(now.year - 25),
      firstDate: DateTime(1900),
      lastDate: now.subtract(const Duration(days: 1)),
    );
    if (d != null) setState(() => _dob = d);
  }

  Future<void> _pickAvatar() async {
    final l10n = context.l10n;
    final x = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85, maxWidth: 1200, maxHeight: 1200);
    if (x == null || !mounted) return;
    setState(() => _uploading = true);
    try {
      final saved = await ref.read(accountRepositoryProvider).uploadAvatar((bytes: await x.readAsBytes(), name: x.name));
      ref.invalidate(hubProfileProvider);
      if (!mounted) return;
      setState(() => _avatarUrl = saved.avatarUrl);
      NawyToast.show(context, l10n.profileAvatarUpdated, type: ToastType.success);
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  Future<void> _save() async {
    final l10n = context.l10n;
    setState(() {
      _nameError = _name.text.trim().isEmpty ? l10n.fieldRequired : null;
      _error = null;
    });
    if (_nameError != null) return;
    setState(() => _saving = true);
    final oldPhone = widget.profile.phone ?? '';
    try {
      final saved = await ref
          .read(accountRepositoryProvider)
          .updateProfile(
            ProfileInput(name: _name.text, phone: _phone.text, gender: _gender, nationality: _nationality.text, dateOfBirth: _dob, isTourist: _tourist),
          );
      await ref.read(authProvider.notifier).refreshProfile();
      ref.invalidate(hubProfileProvider);
      ref.invalidate(profileProvider);
      if (!mounted) return;
      final phoneChanged = (saved.phone ?? '').isNotEmpty && saved.phone != oldPhone && !saved.phoneVerified;
      NawyToast.show(context, phoneChanged ? l10n.profilePhoneChanged : l10n.profileSaved, type: ToastType.success);
      if (phoneChanged) context.push(Routes.authVerify(channel: 'phone', destination: saved.phone, from: Routes.profile));
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e is ApiException ? e : null);
      if (e is! ApiException || e.errors.isEmpty) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final p = widget.profile;
    final dial = ref.watch(siteProvider)?.country?.phonePrefix;
    return ListView(
      padding: const EdgeInsets.all(NawySpace.gutter),
      children: [
        Center(
          child: Column(
            children: [
              TestId(
                id: 'profile.avatar',
                child: Semantics(
                  button: true,
                  label: l10n.profileChangePhoto,
                  child: InkWell(
                  customBorder: const CircleBorder(),
                  onTap: _uploading ? null : _pickAvatar,
                  child: Stack(
                    children: [
                      CircleAvatar(
                        radius: 40,
                        backgroundColor: c.brandAccent,
                        foregroundImage: _avatarUrl == null || _uploading ? null : NetworkImage(_avatarUrl!),
                        child: _uploading
                            ? CircularProgressIndicator(color: c.textOnAccent)
                            : Text(p.name.isNotEmpty ? p.name.characters.first.toUpperCase() : '?', style: NawyText.display.copyWith(color: c.textOnAccent)),
                      ),
                      PositionedDirectional(
                        end: 0,
                        bottom: 0,
                        child: CircleAvatar(
                          radius: 13,
                          backgroundColor: c.bgSurface,
                          child: Icon(LucideIcons.camera, size: 14, color: c.iconSecondary),
                        ),
                      ),
                    ],
                  ),
                ),
                ),
              ),
              const SizedBox(height: NawySpace.s8),
              if (p.memberSince != null)
                Text(l10n.profileMemberSince(dayLabel(context, p.memberSince)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            ],
          ),
        ),
        if (p.completionPct != null && p.completionPct! < 100) ...[
          const SizedBox(height: NawySpace.s16),
          SurfaceCard(
            id: 'profile.completion',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l10n.acctProfileCompletion(p.completionPct!), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                const SizedBox(height: NawySpace.s8),
                ClipRRect(
                  borderRadius: BorderRadius.circular(NawyRadius.full),
                  child: LinearProgressIndicator(value: p.completionPct! / 100, minHeight: 6, color: c.brandPrimary, backgroundColor: c.bgSurfaceAlt),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: NawySpace.s16),
        SurfaceCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              NawyTextField(
                id: 'profile.name',
                label: l10n.fullName,
                controller: _name,
                errorText: _nameError ?? _error?.fieldError('name'),
                textInputAction: TextInputAction.next,
              ),
              const SizedBox(height: NawySpace.s12),
              NawyTextField(id: 'profile.email', label: l10n.email, controller: _email, enabled: false, helperText: l10n.profileEmailLocked),
              _VerifyLine(
                id: 'account.verify.email',
                verified: p.emailVerified,
                onVerify: (p.email ?? '').isEmpty ? null : () => context.push(Routes.authVerify(channel: 'email', destination: p.email, from: Routes.profile)),
              ),
              const SizedBox(height: NawySpace.s12),
              NawyTextField(
                id: 'profile.phone',
                label: l10n.profilePhone,
                controller: _phone,
                hint: dial == null ? null : '$dial 50 123 4567',
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9+ ]'))],
                errorText: _error?.fieldError('phone'),
              ),
              if ((p.phone ?? '').isNotEmpty)
                _VerifyLine(
                  id: 'account.verify.phone',
                  verified: p.phoneVerified,
                  onVerify: () => context.push(Routes.authVerify(channel: 'phone', destination: p.phone, from: Routes.profile)),
                ),
              const SizedBox(height: NawySpace.s12),
              Text(l10n.profileDob, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
              const SizedBox(height: NawySpace.s6),
              TestId(
                id: 'profile.dob',
                child: OutlinedButton(
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size.fromHeight(NawySize.input),
                    alignment: AlignmentDirectional.centerStart,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.md)),
                    side: BorderSide(color: _error?.fieldError('date_of_birth') != null ? c.statusError : c.borderStrong),
                  ),
                  onPressed: _pickDob,
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          _dob == null ? '—' : shortDate(context, _dob!, weekday: false, year: true),
                          style: NawyText.bodyLg.copyWith(color: _dob == null ? c.textTertiary : c.textPrimary),
                        ),
                      ),
                      Icon(LucideIcons.calendar, size: NawySize.iconMd, color: c.iconSecondary),
                    ],
                  ),
                ),
              ),
              if (_error?.fieldError('date_of_birth') case final err?)
                Padding(
                  padding: const EdgeInsets.only(top: NawySpace.s4),
                  child: Text(err, style: NawyText.bodySm.copyWith(color: c.statusError)),
                ),
              const SizedBox(height: NawySpace.s12),
              Text(l10n.profileGender, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
              const SizedBox(height: NawySpace.s6),
              NawySegmentedControl(
                id: 'profile.gender',
                labels: [l10n.male, l10n.female, l10n.profileGenderNone],
                selectedIndex: switch (_gender) {
                  'male' => 0,
                  'female' => 1,
                  _ => 2,
                },
                onChanged: (i) => setState(
                  () => _gender = switch (i) {
                    0 => 'male',
                    1 => 'female',
                    _ => null,
                  },
                ),
              ),
              const SizedBox(height: NawySpace.s12),
              NawyTextField(id: 'profile.nationality', label: l10n.profileNationality, controller: _nationality, errorText: _error?.fieldError('nationality')),
              const SizedBox(height: NawySpace.s4),
              ListRow(
                id: 'profile.tourist',
                title: l10n.profileTourist,
                type: ListRowType.toggle,
                toggled: _tourist,
                divider: false,
                onToggle: (v) => setState(() => _tourist = v),
              ),
            ],
          ),
        ),
        if ((p.referralCode ?? '').isNotEmpty) ...[
          const SizedBox(height: NawySpace.s12),
          ListGroup(
            children: [
              ListRow(
                id: 'profile.referral',
                icon: LucideIcons.userPlus,
                title: l10n.profileReferral,
                value: p.referralCode,
                trailing: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(p.referralCode!, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    const SizedBox(width: NawySpace.s8),
                    Icon(LucideIcons.copy, size: NawySize.iconSm, color: c.iconSecondary),
                  ],
                ),
                divider: false,
                onTap: () {
                  Clipboard.setData(ClipboardData(text: p.referralCode!));
                  NawyToast.show(context, l10n.copied);
                },
              ),
            ],
          ),
        ],
        const SizedBox(height: NawySpace.s24),
        NawyButton(id: 'profile.save', label: l10n.profileSave, expand: true, loading: _saving, onPressed: _save),
        const SizedBox(height: NawySpace.s24),
      ],
    );
  }
}

class _VerifyLine extends StatelessWidget {
  const _VerifyLine({required this.id, required this.verified, this.onVerify});
  final String id;
  final bool verified;
  final VoidCallback? onVerify;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Padding(
      padding: const EdgeInsets.only(top: NawySpace.s4),
      child: Row(
        children: [
          Icon(verified ? LucideIcons.badgeCheck : LucideIcons.circleAlert, size: NawySize.iconSm, color: verified ? c.statusSuccess : c.statusWarning),
          const SizedBox(width: NawySpace.s4),
          Text(verified ? l10n.verified : l10n.profileNotVerified, style: NawyText.bodySm.copyWith(color: verified ? c.statusSuccess : c.statusWarning)),
          const Spacer(),
          if (!verified && onVerify != null)
            TestId(
              id: id,
              child: TextButton(
                onPressed: onVerify,
                child: Text(l10n.verify, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
        ],
      ),
    );
  }
}
