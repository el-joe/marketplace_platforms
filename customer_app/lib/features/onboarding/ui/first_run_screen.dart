import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/env.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/country.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/countries_repository.dart';

/// First run — country & language (Figma 02 `11:27`). Also reused from
/// Account › Country ([changeMode]).
class FirstRunScreen extends ConsumerStatefulWidget {
  const FirstRunScreen({super.key, this.from, this.changeMode = false});

  final String? from;
  final bool changeMode;

  @override
  ConsumerState<FirstRunScreen> createState() => _FirstRunScreenState();
}

class _FirstRunScreenState extends ConsumerState<FirstRunScreen> {
  String? _selected;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _selected = ref.read(siteProvider)?.siteCode ?? Env.defaultSite;
  }

  Future<void> _continue(List<Country> countries) async {
    final country = countries.where((c) => c.siteCode == _selected).firstOrNull;
    if (country == null) return;
    setState(() => _saving = true);
    // Persist the language too, so first run never asks again.
    await ref.read(localeProvider.notifier).set(ref.read(localeProvider).languageCode);
    await ref.read(siteProvider.notifier).select(country);
    if (!mounted) return;
    setState(() => _saving = false);
    if (widget.changeMode) {
      context.canPop() ? context.pop() : context.go(Routes.account);
    } else {
      final from = widget.from;
      context.go(from != null && from.isNotEmpty ? from : Routes.home);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final countries = ref.watch(countriesProvider);
    final lang = ref.watch(localeProvider).languageCode;

    return Scaffold(
      backgroundColor: c.bgSurface,
      appBar: widget.changeMode ? AppBar(title: Text(l10n.country)) : null,
      body: SafeArea(
        top: widget.changeMode,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Expanded(
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (!widget.changeMode)
                      Container(
                        height: 200 + MediaQuery.paddingOf(context).top,
                        padding: EdgeInsets.only(top: MediaQuery.paddingOf(context).top),
                        color: c.brandPrimarySubtle,
                        alignment: Alignment.center,
                        child: Image.asset(Illustrations.onboardWelcome, width: 170, height: 170, excludeFromSemantics: true),
                      ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s20, NawySpace.gutter, 0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (!widget.changeMode) ...[
                            Text(l10n.welcomeTitle, style: NawyText.titleLg.copyWith(color: c.textPrimary)),
                            const SizedBox(height: NawySpace.s12),
                            Text(l10n.welcomeBody, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                            const SizedBox(height: NawySpace.s12),
                            Text(l10n.language, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                            const SizedBox(height: NawySpace.s12),
                            NawySegmentedControl(
                              id: 'welcome.language',
                              labels: const ['English', 'العربية'],
                              selectedIndex: lang == 'ar' ? 1 : 0,
                              onChanged: (i) => ref.read(localeProvider.notifier).set(i == 1 ? 'ar' : 'en'),
                            ),
                            const SizedBox(height: NawySpace.s12),
                          ],
                          Text(l10n.shipTo, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                          const SizedBox(height: NawySpace.s12),
                          countries.when(
                            data: (list) => _CountryList(
                              countries: list,
                              selected: _selected,
                              onSelect: (code) => setState(() => _selected = code),
                            ),
                            loading: () => Container(
                              decoration: BoxDecoration(
                                border: Border.all(color: c.borderDefault),
                                borderRadius: BorderRadius.circular(NawyRadius.lg),
                              ),
                              child: Column(children: [for (var i = 0; i < 5; i++) const Skeleton(type: SkeletonType.listRow)]),
                            ),
                            error: (e, _) => SizedBox(
                              height: 320,
                              child: ErrorState(error: e, onRetry: () => ref.invalidate(countriesProvider)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s24),
              child: NawyButton(
                id: 'welcome.continue',
                label: l10n.continueLabel,
                expand: true,
                loading: _saving,
                onPressed: countries.hasValue && _selected != null ? () => _continue(countries.value!) : null,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _CountryList extends StatelessWidget {
  const _CountryList({required this.countries, required this.selected, required this.onSelect});

  final List<Country> countries;
  final String? selected;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        border: Border.all(color: c.borderDefault),
        borderRadius: BorderRadius.circular(NawyRadius.lg),
      ),
      child: Column(
        children: [
          for (final country in countries)
            TestId(
              id: 'country.${country.siteCode}',
              child: Semantics(
                inMutuallyExclusiveGroup: true,
                selected: country.siteCode == selected,
                button: true,
                child: Material(
                  color: country.siteCode == selected ? c.brandPrimarySubtle : c.bgSurface,
                  child: InkWell(
                    onTap: () => onSelect(country.siteCode),
                    child: SizedBox(
                      height: 44,
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16),
                        child: Row(
                          children: [
                            Text(country.flagEmoji, style: NawyText.titleSm),
                            const SizedBox(width: NawySpace.s12),
                            Expanded(
                              child: Text(
                                context.tr(country.name),
                                style: (country.siteCode == selected ? NawyText.bodyMdStrong : NawyText.bodyMd)
                                    .copyWith(color: c.textPrimary),
                              ),
                            ),
                            Text(country.currencyCode, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
                            const SizedBox(width: NawySpace.s12),
                            NawyRadio(selected: country.siteCode == selected),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Account › Language: the same segmented switch as first run.
class LanguageScreen extends ConsumerWidget {
  const LanguageScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final lang = ref.watch(localeProvider).languageCode;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.language)),
      body: Padding(
        padding: const EdgeInsets.all(NawySpace.gutter),
        child: ListGroup(children: [
          ListRow(
            id: 'language.en',
            icon: LucideIcons.languages,
            title: 'English',
            type: ListRowType.radio,
            toggled: lang == 'en',
            onTap: () => ref.read(localeProvider.notifier).set('en'),
          ),
          ListRow(
            id: 'language.ar',
            icon: LucideIcons.languages,
            title: 'العربية',
            type: ListRowType.radio,
            toggled: lang == 'ar',
            divider: false,
            onTap: () => ref.read(localeProvider.notifier).set('ar'),
          ),
        ]),
      ),
    );
  }
}
