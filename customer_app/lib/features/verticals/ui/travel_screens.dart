import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/html_text.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../home/ui/home_header.dart';
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'classifieds_screens.dart' show AsyncValueView;
import 'travel_calendar.dart';
import 'vertical_auth.dart';
import 'vertical_widgets.dart';

String _dates(BuildContext context, DateTime? a, DateTime? b) =>
    a == null ? '' : (b == null ? shortDay(context, a) : context.l10n.trDates(shortDay(context, a), shortDay(context, b)));

// ───────────────────────── List (Figma 18 `22:4353`) ─────────────────────────

class TravelScreen extends ConsumerStatefulWidget {
  const TravelScreen({super.key, this.categoryId});

  /// Preselected category (deep link `/browse/travel/{id}`).
  final String? categoryId;

  @override
  ConsumerState<TravelScreen> createState() => _TravelScreenState();
}

class _TravelScreenState extends ConsumerState<TravelScreen> {
  final _q = TextEditingController();
  late String? _cat = widget.categoryId;

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cats = ref.watch(travelCategoriesProvider).value ?? const <TravelCategory>[];
    final list = ref.watch(travelListProvider(_cat));
    final q = _q.text.trim().toLowerCase();

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () async => ref.invalidate(travelListProvider),
        child: CustomScrollView(slivers: [
          SliverToBoxAdapter(
            child: VerticalHeader(service: HomeService.travel, hint: l10n.trSearchHint, controller: _q, onChanged: (_) => setState(() {}), idPrefix: 'travel'),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.only(top: 8),
              child: ChipStrip(children: [
                NawyChip(id: 'travel.cat.all', label: l10n.trAll, type: NawyChipType.choice, selected: _cat == null, onTap: () => setState(() => _cat = null)),
                for (final cat in cats.where((x) => x.count > 0))
                  NawyChip(
                    id: 'travel.cat.${cat.slug}',
                    label: '${context.tr(cat.name)} (${cat.count})',
                    type: NawyChipType.choice,
                    selected: _cat == cat.id,
                    onTap: () => setState(() => _cat = cat.id),
                  ),
              ]),
            ),
          ),
          ...list.when(
            data: (page) {
              final items = page.items
                  .where((p) => q.isEmpty || [p.title.en, p.title.ar, p.destination.en, p.destination.ar].any((f) => f != null && f.toLowerCase().contains(q)))
                  .toList();
              if (items.isEmpty) {
                return [
                  SliverToBoxAdapter(
                    child: Padding(
                      padding: const EdgeInsets.only(top: 32),
                      child: TestId(id: 'travel.empty', child: EmptyState(illustration: Illustrations.emptyBookings, title: l10n.trNoPackages, body: l10n.trNoPackagesBody)),
                    ),
                  ),
                ];
              }
              return [
                SliverPadding(
                  padding: const EdgeInsets.all(16),
                  sliver: SliverList.separated(
                    itemCount: items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (context, i) => TravelCard(pkg: items[i]),
                  ),
                ),
              ];
            },
            loading: () => [const SliverToBoxAdapter(child: Padding(padding: EdgeInsets.all(16), child: Skeleton(type: SkeletonType.banner)))],
            error: (e, _) => [SliverToBoxAdapter(child: ErrorState(error: e, onRetry: () => ref.invalidate(travelListProvider(_cat))))],
          ),
        ]),
      ),
    );
  }
}

class TravelCard extends StatelessWidget {
  const TravelCard({super.key, required this.pkg});
  final TravelPackageCard pkg;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final seats = pkg.seatsRemaining;
    return TestId(
      id: 'travel.package.${pkg.slug}',
      child: Material(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => context.push(Routes.travelPackage(pkg.slug)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            NawyNetworkImage(url: pkg.thumbnail, fit: BoxFit.cover, height: 160, width: double.infinity),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(context.tr(pkg.title), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary, fontWeight: FontWeight.w500)),
                if (pkg.destination.isNotEmpty)
                  Text(context.tr(pkg.destination), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                const SizedBox(height: 4),
                Wrap(spacing: 12, children: [
                  for (final (icon, text) in [
                    (LucideIcons.calendar, _dates(context, pkg.departure, pkg.returnDate)),
                    if (pkg.nights != null) (LucideIcons.clock, l10n.trNights(pkg.nights!)),
                  ])
                    Row(mainAxisSize: MainAxisSize.min, children: [
                      Icon(icon, size: 14, color: c.iconSecondary),
                      const SizedBox(width: 4),
                      Text(text, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
                ]),
                const SizedBox(height: 6),
                // Wraps rather than overflows with long prices or large text.
                SizedBox(
                  width: double.infinity,
                  child: Wrap(alignment: WrapAlignment.spaceBetween, crossAxisAlignment: WrapCrossAlignment.end, spacing: 8, runSpacing: 4, children: [
                    Row(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.end, children: [
                      Text('${l10n.trFrom} ', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                      Flexible(child: VPrice(pkg.price, pkg.currency, style: NawyText.priceMd, suffix: l10n.trPerPerson)),
                    ]),
                    if (seats != null)
                      NawyTag(
                        label: seats <= 0 ? l10n.trSoldOut : l10n.trSeatsLeft(seats),
                        background: seats <= 5 ? c.badgeCountdownSubtle : c.brandAccentSubtle,
                        foreground: seats <= 5 ? c.statusError : c.textPrimary,
                      ),
                  ]),
                ),
              ]),
            ),
          ]),
        ),
      ),
    );
  }
}

// ───────────────────────── Detail (Figma 18b `22:4522`) ─────────────────────────

class TravelPackageScreen extends ConsumerStatefulWidget {
  const TravelPackageScreen({super.key, required this.slug});
  final String slug;

  @override
  ConsumerState<TravelPackageScreen> createState() => _TravelPackageScreenState();
}

class _TravelPackageScreenState extends ConsumerState<TravelPackageScreen> {
  String? _unit;
  int _travelers = 2;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(travelPackageProvider(widget.slug));
    final p = v.value;
    final total = p?.totalFor(_travelers);
    final seats = p?.seatsRemaining;
    final soldOut = seats != null && seats <= 0;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: AsyncValueView<TravelPackageDetail>(
        value: v,
        onRetry: () => ref.invalidate(travelPackageProvider(widget.slug)),
        builder: (p) => ListView(padding: EdgeInsets.zero, children: [
          VerticalGallery(images: p.images, height: 260, idPrefix: 'travel.gallery'),
          Container(
            color: c.bgSurface,
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(context.tr(p.title), style: NawyText.titleLg.copyWith(color: c.textPrimary)),
              if (p.destination.isNotEmpty) Text(context.tr(p.destination), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
              const SizedBox(height: 8),
              Wrap(spacing: 14, runSpacing: 4, crossAxisAlignment: WrapCrossAlignment.center, children: [
                _iconText(context, LucideIcons.calendar, _dates(context, p.departure, p.returnDate)),
                if (p.nights != null) _iconText(context, LucideIcons.clock, l10n.trNights(p.nights!)),
                if (seats != null) _iconText(context, LucideIcons.users, soldOut ? l10n.trSoldOut : l10n.trSeatsLeft(seats)),
              ]),
              if (p.agencyName != null) ...[
                const SizedBox(height: 8),
                Text(
                  [l10n.trBy(p.agencyName!), if (p.agencyLicense != null) l10n.trLicense(p.agencyLicense!)].join(' · '),
                  style: NawyText.bodySm.copyWith(color: c.textSecondary),
                ),
              ],
              if (p.categories.isNotEmpty) ...[
                const SizedBox(height: 8),
                Wrap(spacing: 6, runSpacing: 6, children: [for (final t in p.categories) InfoPill(context.tr(t))]),
              ],
            ]),
          ),
          if (p.inclusions.isNotEmpty)
            VCard(
              id: 'travel.included',
              title: l10n.trIncluded,
              child: Column(children: [
                for (final inc in p.inclusions)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Row(children: [
                      Icon(LucideIcons.check, size: 18, color: c.iconBrand),
                      const SizedBox(width: 8),
                      Expanded(child: Text(inc, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
                    ]),
                  ),
              ]),
            ),
          if (p.description.isNotEmpty)
            VCard(title: l10n.trAbout, child: Text(htmlToPlainText(context.tr(p.description)), style: NawyText.bodyMd.copyWith(color: c.textSecondary))),
          VCard(
            id: 'travel.options',
            title: l10n.trChooseOption,
            child: Column(children: [
              _OptionTile(id: 'travel.option.standard', title: l10n.trStandard, subtitle: null, price: p.price, currency: p.currency, selected: _unit == null, onTap: () => setState(() => _unit = null)),
              for (final u in p.units)
                _OptionTile(
                  id: 'travel.option.${u.id}',
                  title: context.tr(u.name),
                  subtitle: u.capacity == null ? null : l10n.trCapacity(u.capacity!),
                  price: null,
                  currency: p.currency,
                  selected: _unit == u.id,
                  onTap: () => setState(() => _unit = u.id),
                ),
              const SizedBox(height: 8),
              Row(children: [
                Expanded(child: Text(l10n.trTravellers, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
                QuantityStepper(
                  id: 'travel.travellers',
                  value: _travelers,
                  min: 1,
                  max: (seats == null || seats > 10) ? 10 : (seats < 1 ? 1 : seats),
                  style: StepperStyle.pdp,
                  onChanged: (n) => setState(() => _travelers = n),
                ),
              ]),
            ]),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: NawyButton(
              id: 'travel.inquire',
              label: l10n.trInquire,
              style: NawyButtonStyle.secondary,
              expand: true,
              onPressed: () => _showTravelInquiry(context, ref, p, _travelers),
            ),
          ),
        ]),
      ),
      bottomNavigationBar: p == null
          ? null
          : VBottomBar(
              leading: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
                TestId(id: 'travel.total', child: VPrice(total, p.currency, style: NawyText.priceMd)),
                Text(l10n.trTravellersCount(_travelers), style: NawyText.caption.copyWith(color: c.textSecondary)),
              ]),
              primary: NawyButton(
                id: 'travel.book',
                label: soldOut ? l10n.trSoldOut : l10n.trBookNow,
                onPressed: soldOut
                    ? null
                    : () {
                        if (ensureLoggedIn(context, ref)) {
                          context.push(Routes.travelBookWith(p.slug, travelers: _travelers, unit: _unit));
                        }
                      },
              ),
            ),
    );
  }

  Widget _iconText(BuildContext context, IconData icon, String text) {
    final c = context.colors;
    return Row(mainAxisSize: MainAxisSize.min, children: [
      Icon(icon, size: 16, color: c.iconBrand),
      const SizedBox(width: 4),
      Text(text, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
    ]);
  }
}

class _OptionTile extends StatelessWidget {
  const _OptionTile({required this.id, required this.title, required this.subtitle, required this.price, required this.currency, required this.selected, required this.onTap});
  final String id;
  final String title;
  final String? subtitle;
  final num? price;
  final String? currency;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: TestId(
        id: id,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            decoration: BoxDecoration(
              border: Border.all(color: selected ? c.borderSelected : c.borderDefault, width: selected ? 1.5 : 1),
              borderRadius: BorderRadius.circular(NawyRadius.lg),
            ),
            child: Row(children: [
              Icon(selected ? Icons.radio_button_checked : Icons.radio_button_unchecked, color: selected ? c.brandPrimary : c.iconSecondary),
              const SizedBox(width: 10),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(title, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                  if (subtitle != null) Text(subtitle!, style: NawyText.caption.copyWith(color: c.textSecondary)),
                ]),
              ),
              if (price != null) VPrice(price, currency, style: NawyText.bodyMdStrong, suffix: context.l10n.trPerPerson),
            ]),
          ),
        ),
      ),
    );
  }
}

Future<void> _showTravelInquiry(BuildContext context, WidgetRef ref, TravelPackageDetail p, int travelers) async {
  final sent = await NawyBottomSheet.show<bool>(
    context,
    title: context.l10n.trInquiryTitle,
    id: 'travel.inquiry.sheet',
    child: _TravelInquiryForm(slug: p.slug, travelers: travelers),
  );
  if (sent == true && context.mounted) NawyToast.show(context, context.l10n.trInquirySent, type: ToastType.success);
}

class _TravelInquiryForm extends ConsumerStatefulWidget {
  const _TravelInquiryForm({required this.slug, required this.travelers});
  final String slug;
  final int travelers;

  @override
  ConsumerState<_TravelInquiryForm> createState() => _TravelInquiryFormState();
}

class _TravelInquiryFormState extends ConsumerState<_TravelInquiryForm> {
  late final _name = TextEditingController(text: ref.read(authProvider).customer?.name ?? '');
  late final _email = TextEditingController(text: ref.read(authProvider).customer?.email ?? '');
  late final _phone = TextEditingController(text: ref.read(authProvider).customer?.phone ?? '');
  final _msg = TextEditingController();
  Map<String, String> _errors = const {};
  String? _error;
  bool _busy = false;

  Future<void> _send() async {
    final l10n = context.l10n;
    final errs = <String, String>{
      if (_name.text.trim().isEmpty) 'name': l10n.postRequired,
      if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(_email.text.trim())) 'email': l10n.gsEmailInvalid,
      // The API marks phone optional but the column is NOT NULL (500 without it, G52).
      if (_phone.text.trim().length < 6) 'phone': l10n.postRequired,
      if (_msg.text.trim().isEmpty) 'message': l10n.clsInquiryRequired,
    };
    setState(() {
      _errors = errs;
      _error = null;
    });
    if (errs.isNotEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(verticalsRepositoryProvider).travelInquiry(
            widget.slug,
            name: _name.text.trim(),
            email: _email.text.trim(),
            phone: _phone.text.trim(),
            travelers: widget.travelers,
            message: _msg.text.trim(),
          );
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (!mounted) return;
      final fe = <String, String>{};
      if (e is ApiException) {
        for (final k in ['name', 'email', 'phone', 'message']) {
          final m = e.fieldError(k);
          if (m != null) fe[k] = m;
        }
      }
      setState(() {
        _errors = fe;
        _error = fe.isEmpty ? apiErrorText(l10n, e) : null;
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    return Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      NawyTextField(id: 'travel.inquiry.name', label: l10n.trName, controller: _name, errorText: _errors['name']),
      const SizedBox(height: 10),
      NawyTextField(id: 'travel.inquiry.email', label: l10n.trEmail, controller: _email, keyboardType: TextInputType.emailAddress, errorText: _errors['email']),
      const SizedBox(height: 10),
      NawyTextField(id: 'travel.inquiry.phone', label: l10n.trPhoneReq, controller: _phone, keyboardType: TextInputType.phone, errorText: _errors['phone']),
      const SizedBox(height: 10),
      MultiLineField(id: 'travel.inquiry.message', label: l10n.trMessage, controller: _msg, errorText: _errors['message'], maxLength: 1000),
      if (_error != null) TestId(id: 'travel.inquiry.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
      const SizedBox(height: 12),
      NawyButton(id: 'travel.inquiry.send', label: l10n.send, loading: _busy, expand: true, onPressed: _busy ? null : _send),
    ]);
  }
}

// ───────────────────────── Book (no Figma frame) ─────────────────────────

class TravelBookScreen extends ConsumerStatefulWidget {
  const TravelBookScreen({super.key, required this.slug, this.travelers = 1, this.unitId});
  final String slug;
  final int travelers;
  final String? unitId;

  @override
  ConsumerState<TravelBookScreen> createState() => _TravelBookScreenState();
}

class _TravelBookScreenState extends ConsumerState<TravelBookScreen> {
  late int _travelers = widget.travelers;
  UnitSelection? _unitDays;
  TravelBookingResult? _result;
  bool _busy = false;
  String? _error;
  final _signature = TextEditingController();
  bool _signed = false;
  String? _sigError;

  Future<void> _book() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final r = await ref.read(verticalsRepositoryProvider).bookTravel(widget.slug, travelers: _travelers, unitId: widget.unitId, unitDays: _unitDays?.days);
      ref.invalidate(travelPackageProvider(widget.slug));
      if (mounted) setState(() => _result = r);
    } catch (e) {
      if (!mounted) return;
      final fe = e is ApiException ? (e.fieldError('travelers_count') ?? e.fieldError('unit_id') ?? e.fieldError('unit_days')) : null;
      setState(() => _error = fe ?? apiErrorText(context.l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Package total plus the picked unit days (web `booking-form.tsx`).
  num? _withUnit(num? total) => total == null ? null : total + (_unitDays?.subtotal ?? 0);

  Future<void> _sign() async {
    final l10n = context.l10n;
    if (_signature.text.trim().length < 2) {
      setState(() => _sigError = l10n.ctrNameRequired);
      return;
    }
    setState(() {
      _busy = true;
      _sigError = null;
    });
    try {
      await ref.read(verticalsRepositoryProvider).signTravelContract(widget.slug, _result!.number, _signature.text.trim());
      if (!mounted) return;
      setState(() => _signed = true);
      NawyToast.show(context, l10n.trContractSigned, type: ToastType.success);
    } catch (e) {
      if (mounted) setState(() => _sigError = apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(travelPackageProvider(widget.slug));
    final r = _result;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: verticalAppBar(context, l10n.trBookTitle, backId: 'travel.book.back'),
      body: AsyncValueView<TravelPackageDetail>(
        value: v,
        onRetry: () => ref.invalidate(travelPackageProvider(widget.slug)),
        builder: (p) {
          final unit = p.units.where((u) => u.id == widget.unitId).firstOrNull;
          return ListView(padding: const EdgeInsets.all(16), children: [
            VCard(
              id: 'travel.book.summary',
              child: Row(children: [
                ClipRRect(borderRadius: BorderRadius.circular(8), child: NawyNetworkImage(url: p.images.firstOrNull, width: 72, height: 72, fit: BoxFit.cover)),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(context.tr(p.title), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    Text(_dates(context, p.departure, p.returnDate), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    Text(unit == null ? l10n.trStandard : context.tr(unit.name), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  ]),
                ),
              ]),
            ),
            if (r == null && widget.unitId != null && widget.unitId!.isNotEmpty)
              UnitCalendarCard(unitId: widget.unitId!, currency: p.currency, onChanged: (s) => setState(() => _unitDays = s)),
            if (r == null)
              VCard(
                child: Column(children: [
                  Row(children: [
                    Expanded(child: Text(l10n.trTravellers, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
                    QuantityStepper(id: 'travel.book.travellers', value: _travelers, min: 1, max: (p.seatsRemaining ?? 10).clamp(1, 10), style: StepperStyle.pdp, onChanged: (n) => setState(() => _travelers = n)),
                  ]),
                  const Divider(height: 24),
                  Row(children: [
                    Expanded(child: Text(l10n.trTotal, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
                    TestId(id: 'travel.book.total', child: VPrice(_withUnit(p.totalFor(_travelers)), p.currency, style: NawyText.priceMd)),
                  ]),
                  if (_error != null) ...[
                    const SizedBox(height: 8),
                    TestId(id: 'travel.book.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
                  ],
                ]),
              )
            else ...[
              VCard(
                id: 'travel.book.done',
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    Icon(LucideIcons.circleCheck, color: c.statusSuccess),
                    const SizedBox(width: 8),
                    Expanded(child: Text(l10n.trBooked(r.number), style: NawyText.titleSm.copyWith(color: c.textPrimary))),
                  ]),
                  const SizedBox(height: 6),
                  Text(l10n.trBookedBody, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                  const SizedBox(height: 6),
                  VPrice(r.total, r.currency ?? p.currency, style: NawyText.priceMd),
                ]),
              ),
              VCard(
                id: 'travel.contract',
                title: l10n.trSignContract,
                child: _signed
                    ? TestId(id: 'travel.contract.signed', child: Text(l10n.trContractSigned, style: NawyText.bodyMdStrong.copyWith(color: c.textPositive)))
                    : Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        NawyTextField(id: 'travel.contract.signature', label: l10n.trSignatureHint, controller: _signature, errorText: _sigError),
                        const SizedBox(height: 10),
                        NawyButton(id: 'travel.contract.sign', label: l10n.trSign, loading: _busy, style: NawyButtonStyle.secondary, onPressed: _busy ? null : _sign),
                      ]),
              ),
            ],
          ]);
        },
      ),
      bottomNavigationBar: r == null
          ? VBottomBar(primary: NawyButton(id: 'travel.book.confirm', label: l10n.trBookConfirm, loading: _busy, onPressed: _busy || !v.hasValue ? null : _book))
          : VBottomBar(primary: NawyButton(id: 'travel.book.bookings', label: l10n.trViewBookings, onPressed: () => context.go(Routes.bookings))),
    );
  }
}
