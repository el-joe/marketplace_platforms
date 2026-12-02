import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/product_actions.dart';
import '../data/ai_repository.dart';
import '../providers/ai_providers.dart';
import 'ai_widgets.dart';

/// "Try it on" button under the PDP gallery (web productView/try-on, M2-10).
/// Renders nothing unless try-on is on and this listing's category has a
/// live try-on type (`ai/try-on/availability`).
class TryOnEntry extends ConsumerWidget {
  const TryOnEntry({super.key, required this.listingType, required this.listingId});

  final String listingType;
  final String listingId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    if ((listingType != 'vendor' && listingType != 'admin') || listingId.isEmpty) return const SizedBox.shrink();
    final flag = ref.watch(aiFeaturesProvider).value?.tryOn;
    if (flag == null || !flag.enabled) return const SizedBox.shrink();
    final key = '$listingType|$listingId';
    final a = ref.watch(tryOnAvailabilityProvider(key)).value;
    if (a == null || !a.available) return const SizedBox.shrink();
    final c = context.colors;
    final l10n = context.l10n;
    return Container(
      color: c.bgSurface,
      margin: const EdgeInsets.only(bottom: 1),
      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s12),
      child: Row(children: [
        NawyButton(
          id: 'pdp.tryon',
          label: l10n.aiTryOnButton,
          icon: LucideIcons.sparkles,
          style: NawyButtonStyle.secondary,
          size: NawyButtonSize.small,
          onPressed: () async {
            if (a.needsLogin) {
              context.push(Routes.login(from: currentLocation(context)));
              return;
            }
            await TryOnSheet.show(context, listingType: listingType, listingId: listingId, availability: a);
            ref.invalidate(tryOnAvailabilityProvider(key));
          },
        ),
        const SizedBox(width: NawySpace.s8),
        AiPill(l10n.aiTryOnBeta),
      ]),
    );
  }
}

enum _Step { consent, pick, processing, result, error }

/// Consent → photo → polling (3 s, up to 4 min) → result with feedback and
/// "Delete my photo". Same flow as the web `useTryOn`.
class TryOnSheet extends ConsumerStatefulWidget {
  const TryOnSheet({super.key, required this.listingType, required this.listingId, required this.availability});

  final String listingType;
  final String listingId;
  final TryOnAvailability availability;

  static Future<void> show(BuildContext context, {required String listingType, required String listingId, required TryOnAvailability availability}) =>
      NawyBottomSheet.show<void>(
        context,
        title: context.l10n.aiTryOnTitle,
        id: 'ai.tryon.sheet',
        child: TryOnSheet(listingType: listingType, listingId: listingId, availability: availability),
      );

  @override
  ConsumerState<TryOnSheet> createState() => _TryOnSheetState();
}

class _TryOnSheetState extends ConsumerState<TryOnSheet> {
  static const _pollEvery = Duration(seconds: 3);
  static const _pollLimit = Duration(minutes: 4);
  static const _maxBytes = 10 * 1024 * 1024;

  _Step _step = _Step.consent;
  TryOnSession? _session;
  Object? _error;
  bool _busy = false;
  bool _deleted = false;
  bool _feedbackSent = false;
  Timer? _timer;
  DateTime? _pollStarted;

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  String _tip(BuildContext context) {
    final l10n = context.l10n;
    return switch (widget.availability.type) {
      'glasses' => l10n.aiTryOnTipGlasses,
      'watch' => l10n.aiTryOnTipWatch,
      'shoes' => l10n.aiTryOnTipShoes,
      _ => l10n.aiTryOnTipApparel,
    };
  }

  Future<void> _pick() async {
    final l10n = context.l10n;
    final photo = await pickAiPhoto(context, title: l10n.aiTryOnTitle, subtitle: _tip(context), id: 'ai.tryon', maxWidth: 2000);
    if (photo == null || !mounted) return;
    setState(() {
      _busy = true;
      _error = null;
      _deleted = false;
      _feedbackSent = false;
    });
    try {
      final bytes = await photo.readAsBytes();
      if (bytes.length > _maxBytes) throw StateError('too large');
      final s = await ref.read(aiRepositoryProvider).startTryOn(bytes, photo.name, listingType: widget.listingType, listingId: widget.listingId);
      if (!mounted) return;
      setState(() {
        _session = s;
        _step = _Step.processing;
      });
      _poll();
    } catch (e) {
      if (mounted) setState(() => _fail(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _fail(Object? e) {
    _timer?.cancel();
    _error = e;
    _step = _Step.error;
  }

  void _poll() {
    _timer?.cancel();
    _pollStarted = DateTime.now();
    _timer = Timer.periodic(_pollEvery, (_) async {
      final id = _session?.id;
      if (id == null) return;
      try {
        final s = await ref.read(aiRepositoryProvider).tryOnSession(id);
        if (!mounted) return;
        if (s.isCompleted) {
          _timer?.cancel();
          setState(() {
            _session = s;
            _step = _Step.result;
          });
        } else if (s.isFailed) {
          setState(() => _fail(s.error));
        } else if (DateTime.now().difference(_pollStarted!) > _pollLimit) {
          setState(() => _fail(null));
        }
      } catch (e) {
        if (mounted) setState(() => _fail(e));
      }
    });
  }

  Future<void> _deletePhoto() async {
    final id = _session?.id;
    if (id == null) return;
    setState(() => _busy = true);
    try {
      await ref.read(aiRepositoryProvider).deleteTryOn(id);
      if (mounted) {
        setState(() {
          _deleted = true;
          _session = _session?.withoutResult();
        });
      }
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(context.l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _feedback(int rating) {
    final id = _session?.id;
    if (id == null) return;
    setState(() => _feedbackSent = true);
    ref.read(aiRepositoryProvider).tryOnFeedback(id, rating).ignore();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final a = widget.availability;
    final body = NawyText.bodyMd.copyWith(color: c.textSecondary);
    return TestId(
      id: 'ai.tryon.${_step.name}',
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: switch (_step) {
          _Step.consent => [
              Text(l10n.aiTryOnConsentTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s8),
              Text(l10n.aiTryOnConsentText(a.retentionHours), style: body),
              const SizedBox(height: NawySpace.s20),
              NawyButton(id: 'ai.tryon.agree', label: l10n.aiTryOnConsentAgree, expand: true, onPressed: () => setState(() => _step = _Step.pick)),
            ],
          _Step.pick => [
              Text(_tip(context), style: body),
              const SizedBox(height: NawySpace.s8),
              Text(
                a.remainingToday > 0 ? l10n.aiTryOnRemaining(a.remainingToday) : l10n.aiTryOnNoneLeft,
                style: NawyText.bodySm.copyWith(color: a.remainingToday > 0 ? c.textTertiary : c.textNegative),
              ),
              const SizedBox(height: NawySpace.s20),
              NawyButton(
                id: 'ai.tryon.pick',
                label: l10n.aiTakePhoto,
                icon: LucideIcons.camera,
                expand: true,
                loading: _busy,
                onPressed: a.remainingToday > 0 && !_busy ? _pick : null,
              ),
            ],
          _Step.processing => [
              const SizedBox(height: NawySpace.s16),
              const Center(child: CircularProgressIndicator()),
              const SizedBox(height: NawySpace.s16),
              Text(l10n.aiTryOnProcessing, textAlign: TextAlign.center, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s4),
              Text(l10n.aiTryOnProcessingHint, textAlign: TextAlign.center, style: body),
              const SizedBox(height: NawySpace.s16),
            ],
          _Step.result => [
              if (_deleted)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: NawySpace.s24),
                  child: Text(l10n.aiTryOnDeleted, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textPositive)),
                )
              else if (_session?.resultUrl != null)
                AspectRatio(
                  aspectRatio: 3 / 4,
                  child: NawyNetworkImage(url: _session!.resultUrl, borderRadius: BorderRadius.circular(NawyRadius.lg), background: c.bgCanvas),
                ),
              const SizedBox(height: NawySpace.s8),
              Text(l10n.aiTryOnResultDisclaimer, style: NawyText.caption.copyWith(color: c.textTertiary)),
              const SizedBox(height: NawySpace.s12),
              if (_feedbackSent)
                Text(l10n.aiTryOnThanks, style: NawyText.bodySm.copyWith(color: c.textPositive))
              else if (!_deleted)
                Wrap(spacing: NawySpace.s8, children: [
                  NawyChip(id: 'ai.tryon.helpful', label: l10n.aiTryOnHelpful, onTap: () => _feedback(1)),
                  NawyChip(id: 'ai.tryon.nothelpful', label: l10n.aiTryOnNotHelpful, onTap: () => _feedback(-1)),
                ]),
              const SizedBox(height: NawySpace.s16),
              if (!_deleted)
                NawyButton(
                  id: 'ai.tryon.delete',
                  label: l10n.aiTryOnDeletePhoto,
                  icon: LucideIcons.trash2,
                  style: NawyButtonStyle.ghost,
                  expand: true,
                  loading: _busy,
                  onPressed: _busy ? null : _deletePhoto,
                ),
              NawyButton(
                id: 'ai.tryon.again',
                label: l10n.aiTryOnTryAgain,
                style: NawyButtonStyle.secondary,
                expand: true,
                onPressed: () => setState(() {
                  _session = null;
                  _step = _Step.pick;
                }),
              ),
            ],
          _Step.error => [
              const SizedBox(height: NawySpace.s8),
              Icon(LucideIcons.circleAlert, size: 40, color: c.statusError),
              const SizedBox(height: NawySpace.s12),
              Text(
                _error is String ? _error as String : (_error == null || _error is StateError ? l10n.aiErrorGeneric : apiErrorText(l10n, _error!)),
                textAlign: TextAlign.center,
                style: body,
              ),
              const SizedBox(height: NawySpace.s20),
              NawyButton(
                id: 'ai.tryon.retry',
                label: l10n.aiTryOnTryAgain,
                expand: true,
                onPressed: () => setState(() {
                  _session = null;
                  _error = null;
                  _step = _Step.pick;
                }),
              ),
            ],
        },
      ),
    );
  }
}
