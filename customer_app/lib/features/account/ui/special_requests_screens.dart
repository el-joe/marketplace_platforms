import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/currency.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../categories/data/categories_repository.dart';
import '../../checkout/data/checkout_models.dart';
import '../../checkout/data/checkout_repository.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/special_requests_repository.dart';
import 'account_widgets.dart';

// Web parity: frontend/src/features/noon/profile/special-requests (list, create, detail, close).

String specialRequestStatusLabel(AppLocalizations l10n, String status) => switch (status) {
  'in_progress' => l10n.acctSrStatusInProgress,
  'closed' => l10n.acctSrStatusClosed,
  _ => l10n.acctSrStatusOpen,
};

Widget _statusPill(AppLocalizations l10n, String status) =>
    StatusPill(status: status == 'closed' ? 'closed' : (status == 'open' ? 'open' : 'processing'), label: specialRequestStatusLabel(l10n, status));

/// Asks, closes, refreshes. Returns true when the request was closed.
Future<bool> _closeRequest(BuildContext context, WidgetRef ref, String id) async {
  final l10n = context.l10n;
  final ok = await confirmDialog(context, title: l10n.acctSrCloseConfirm, confirmLabel: l10n.acctSrClose, idPrefix: 'specialrequest.close');
  if (!ok || !context.mounted) return false;
  try {
    await ref.read(specialRequestsRepositoryProvider).close(id);
    ref.invalidate(specialRequestsProvider);
    ref.invalidate(specialRequestProvider(id));
    if (context.mounted) NawyToast.show(context, l10n.acctSrClosed, type: ToastType.success);
    return true;
  } catch (e) {
    if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    return false;
  }
}

// ───────────────────────── List ─────────────────────────

class SpecialRequestsScreen extends ConsumerWidget {
  const SpecialRequestsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctSrTitle,
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(specialRequestsProvider.future),
        child: AsyncList<List<SpecialRequest>>(
          value: ref.watch(specialRequestsProvider),
          onRetry: () => ref.invalidate(specialRequestsProvider),
          empty: EmptyState(
            illustration: Illustrations.emptyNotifications,
            title: l10n.acctSrEmpty,
            body: l10n.acctSrEmptyBody,
            ctaLabel: l10n.acctSrNew,
            ctaId: 'specialrequests.empty.cta',
            onCta: () => context.push(Routes.specialRequestNew),
          ),
          builder: (list) => ListView.separated(
            padding: const EdgeInsets.all(NawySpace.gutter),
            itemCount: list.length,
            separatorBuilder: (_, _) => const SizedBox(height: NawySpace.s8),
            itemBuilder: (context, i) {
              final r = list[i];
              final where = r.city == null ? l10n.acctSrAllCities : context.tr(r.city!);
              return TestId(
                id: 'specialrequests.item.${r.id}',
                child: InkWell(
                  borderRadius: BorderRadius.circular(NawyRadius.lg),
                  onTap: () => context.push(Routes.specialRequest(r.id)),
                  child: SurfaceCard(
                    child: Row(children: [
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(context.tr(r.title), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                          const SizedBox(height: 2),
                          Text(
                            [context.tr(r.category), where].where((s) => s.isNotEmpty).join(' · '),
                            style: NawyText.bodySm.copyWith(color: c.textSecondary),
                          ),
                          if (r.createdAt != null) Text(dayLabel(context, r.createdAt), style: NawyText.caption.copyWith(color: c.textTertiary)),
                        ]),
                      ),
                      const SizedBox(width: NawySpace.s8),
                      _statusPill(l10n, r.status),
                      Icon(context.isRtl ? LucideIcons.chevronLeft : LucideIcons.chevronRight, size: NawySize.iconMd, color: c.iconSecondary),
                    ]),
                  ),
                ),
              );
            },
          ),
        ),
      ),
      bottomBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.all(NawySpace.s12),
          child: NawyButton(id: 'specialrequests.new', label: '+ ${l10n.acctSrNew}', expand: true, onPressed: () => context.push(Routes.specialRequestNew)),
        ),
      ),
    );
  }
}

// ───────────────────────── Detail ─────────────────────────

class SpecialRequestScreen extends ConsumerWidget {
  const SpecialRequestScreen({super.key, required this.id});
  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(specialRequestProvider(id));
    Widget row(String label, String value) => Padding(
      padding: const EdgeInsets.symmetric(vertical: NawySpace.s6),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        SizedBox(width: 130, child: Text(label, style: NawyText.bodySm.copyWith(color: c.textSecondary))),
        Expanded(child: Text(value, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
      ]),
    );
    return AccountPage(
      title: l10n.acctSrTitle,
      body: AsyncList<SpecialRequest>(
        value: v,
        onRetry: () => ref.invalidate(specialRequestProvider(id)),
        empty: const SizedBox.shrink(),
        builder: (r) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            SurfaceCard(
              id: 'specialrequest.header',
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  Expanded(child: Text(context.tr(r.title), style: NawyText.titleSm.copyWith(color: c.textPrimary))),
                  _statusPill(l10n, r.status),
                ]),
                if (r.createdAt != null) Text(dayLabel(context, r.createdAt), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                const SizedBox(height: NawySpace.s8),
                Text(context.tr(r.description), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
              ]),
            ),
            const SizedBox(height: NawySpace.s12),
            SurfaceCard(
              id: 'specialrequest.details',
              child: Column(children: [
                row(l10n.acctSrCategory, context.tr(r.category)),
                row(l10n.acctSrCity, r.city == null ? l10n.acctSrAllCities : context.tr(r.city!)),
                row(l10n.acctSrBudget, r.budget == null ? '—' : moneyStr(context, r.budget, r.budgetCurrency)),
                row(l10n.acctSrBrokersLabel, '${r.brokersNotified}'),
              ]),
            ),
          ],
        ),
      ),
      bottomBar: v.value?.canClose == true
          ? SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.all(NawySpace.s12),
                child: NawyButton(
                  id: 'specialrequest.close',
                  label: l10n.acctSrClose,
                  style: NawyButtonStyle.secondary,
                  expand: true,
                  onPressed: () => _closeRequest(context, ref, id),
                ),
              ),
            )
          : null,
    );
  }
}

// ───────────────────────── Create ─────────────────────────

/// Leaf categories only (the backend requires an assignable category), like
/// the web's `flattenLeafCategories`.
List<Category> _leaves(List<Category> tree) => [
  for (final n in tree) ...(n.children.isEmpty ? [n] : _leaves(n.children)),
];

class NewSpecialRequestScreen extends ConsumerStatefulWidget {
  const NewSpecialRequestScreen({super.key});

  @override
  ConsumerState<NewSpecialRequestScreen> createState() => _NewSpecialRequestScreenState();
}

class _NewSpecialRequestScreenState extends ConsumerState<NewSpecialRequestScreen> {
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _budget = TextEditingController();
  Category? _category;
  City? _city;
  String? _currency;
  final Map<String, String> _errs = {};
  bool _busy = false;
  int? _notified;

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _budget.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    final budgetText = _budget.text.trim();
    setState(() {
      _errs
        ..clear()
        ..addAll({
          if (_category == null) 'category_id': l10n.acctSrCategoryRequired,
          if (_title.text.trim().length < 3) 'title_en': l10n.acctSrTitleRequired,
          if (_description.text.trim().length < 10) 'description_en': l10n.acctSrDescriptionShort,
          if (budgetText.isNotEmpty && !RegExp(r'^\d+$').hasMatch(budgetText)) 'budget': l10n.acctSrBudgetInvalid,
        });
    });
    if (_errs.isNotEmpty) return;
    setState(() => _busy = true);
    try {
      final n = await ref.read(specialRequestsRepositoryProvider).create(
        categoryId: _category!.id,
        cityId: _city?.id,
        title: _title.text.trim(),
        description: _description.text.trim(),
        budget: budgetText.isEmpty ? null : num.parse(budgetText),
        budgetCurrency: _currency,
      );
      ref.invalidate(specialRequestsProvider);
      if (mounted) setState(() => _notified = n);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        if (e is ApiException && e.errors.isNotEmpty) {
          for (final f in ['category_id', 'city_id', 'title_en', 'description_en', 'budget', 'budget_currency']) {
            final m = e.fieldError(f);
            if (m != null) _errs[f] = m;
          }
        } else {
          NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<T?> _pick<T>({required String title, required String id, required List<(T?, String)> options, required T? current}) {
    return NawyBottomSheet.show<T>(
      context,
      id: id,
      title: title,
      child: SingleChildScrollView(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          for (final (i, o) in options.indexed)
            ListRow(
              id: '$id.$i',
              type: ListRowType.radio,
              title: o.$2,
              toggled: o.$1 == current,
              onTap: () => Navigator.of(context, rootNavigator: true).pop(o.$1),
            ),
        ]),
      ),
    );
  }

  Widget _selectField({required String id, required String label, required String? value, required String placeholder, String? error, required VoidCallback? onTap, bool loading = false}) {
    final c = context.colors;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(label, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
      const SizedBox(height: NawySpace.s6),
      TestId(
        id: id,
        child: Semantics(
          button: true,
          label: '$label: ${value ?? placeholder}',
          excludeSemantics: true,
          child: InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(NawyRadius.md),
            child: Container(
              height: NawySize.input,
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16),
              decoration: BoxDecoration(
                color: c.bgSurface,
                borderRadius: BorderRadius.circular(NawyRadius.md),
                border: Border.all(color: error != null ? c.statusError : c.borderStrong),
              ),
              child: Row(children: [
                Expanded(child: Text(value ?? placeholder, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyLg.copyWith(color: value == null ? c.textTertiary : c.textPrimary))),
                if (loading) const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                Icon(LucideIcons.chevronDown, size: NawySize.iconMd, color: c.iconSecondary),
              ]),
            ),
          ),
        ),
      ),
      if (error != null)
        Padding(padding: const EdgeInsets.only(top: NawySpace.s4), child: Text(error, style: NawyText.bodySm.copyWith(color: c.statusError))),
      const SizedBox(height: NawySpace.s12),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;

    if (_notified != null) {
      return AccountPage(
        title: l10n.acctSrNew,
        body: TestId(
          id: 'specialrequest.posted',
          child: EmptyState(
            illustration: Illustrations.emptyNotifications,
            title: l10n.acctSrPosted,
            body: l10n.acctSrBrokersNotified(_notified!),
            ctaLabel: l10n.acctSrViewMine,
            ctaId: 'specialrequest.posted.cta',
            onCta: () => context.pop(),
          ),
        ),
      );
    }

    final cats = ref.watch(categoriesProvider);
    final cities = ref.watch(citiesProvider);
    final currencies = ref.watch(currenciesProvider).value ?? const <CurrencyInfo>[];
    final siteCurrency = ref.watch(siteProvider)?.currency;
    final currency = _currency ?? siteCurrency;

    return AccountPage(
      title: l10n.acctSrNew,
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          Text(l10n.acctSrIntro, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s12),
          SurfaceCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              _selectField(
                id: 'specialrequest.category',
                label: l10n.acctSrCategory,
                value: _category == null ? null : context.tr(_category!.name),
                placeholder: l10n.acctSrSelectCategory,
                error: _errs['category_id'],
                loading: cats.isLoading,
                onTap: cats.value == null
                    ? () => ref.invalidate(categoriesProvider)
                    : () async {
                        final leaves = _leaves(cats.value!);
                        final picked = await _pick<Category>(
                          id: 'specialrequest.category.sheet',
                          title: l10n.acctSrSelectCategory,
                          current: _category,
                          options: [for (final l in leaves) (l, context.tr(l.name))],
                        );
                        if (picked != null) setState(() => _category = picked);
                      },
              ),
              _selectField(
                id: 'specialrequest.city',
                label: l10n.acctSrCity,
                value: _city?.name ?? l10n.acctSrAllCities,
                placeholder: l10n.acctSrAllCities,
                error: _errs['city_id'],
                loading: cities.isLoading,
                onTap: cities.value == null
                    ? () => ref.invalidate(citiesProvider)
                    : () async {
                        const all = City(id: '', name: '');
                        final picked = await _pick<City>(
                          id: 'specialrequest.city.sheet',
                          title: l10n.acctSrCity,
                          current: _city ?? all,
                          options: [(all, l10n.acctSrAllCities), for (final x in cities.value!) (x, x.name)],
                        );
                        if (picked != null) setState(() => _city = picked.id.isEmpty ? null : picked);
                      },
              ),
              NawyTextField(id: 'specialrequest.title', label: l10n.acctSrFieldTitle, controller: _title, errorText: _errs['title_en']),
              const SizedBox(height: NawySpace.s12),
              Text(l10n.acctSrDescription, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
              const SizedBox(height: NawySpace.s6),
              TestId(
                id: 'specialrequest.description',
                child: TextField(
                  controller: _description,
                  minLines: 4,
                  maxLines: 8,
                  maxLength: 5000,
                  decoration: InputDecoration(errorText: _errs['description_en'], hintText: l10n.acctSrDescriptionHint),
                ),
              ),
              const SizedBox(height: NawySpace.s8),
              Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Expanded(
                  flex: 3,
                  child: NawyTextField(
                    id: 'specialrequest.budget',
                    label: '${l10n.acctSrBudget} (${l10n.acctSrOptional})',
                    controller: _budget,
                    keyboardType: TextInputType.number,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                    errorText: _errs['budget'],
                  ),
                ),
                const SizedBox(width: NawySpace.s8),
                Expanded(
                  flex: 2,
                  child: _selectField(
                    id: 'specialrequest.currency',
                    label: l10n.acctSrCurrency,
                    value: currency,
                    placeholder: '—',
                    error: _errs['budget_currency'],
                    onTap: currencies.isEmpty
                        ? null
                        : () async {
                            final picked = await _pick<String>(
                              id: 'specialrequest.currency.sheet',
                              title: l10n.acctSrCurrency,
                              current: currency,
                              options: [for (final x in currencies) (x.code, x.code)],
                            );
                            if (picked != null) setState(() => _currency = picked);
                          },
                  ),
                ),
              ]),
            ]),
          ),
          const SizedBox(height: NawySpace.s24),
          NawyButton(id: 'specialrequest.submit', label: l10n.acctSrSubmit, expand: true, loading: _busy, onPressed: _busy ? null : _submit),
        ],
      ),
    );
  }
}

