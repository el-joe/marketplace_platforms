import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_links.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../ai/ui/assistant_screen.dart';
import '../../ai/ui/image_search.dart';
import '../data/search_repository.dart';

/// Search (Figma 05 `14:1604` idle, 05b `14:1751` typing).
///
/// Idle: recent searches (local) + trending (`/search/popular`). Typing:
/// suggestions from `/search/suggestions` (debounced 300 ms): category chips,
/// product rows (→ PDP) and query rows (→ results). Submit → results listing.
class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key, this.initialQuery});

  final String? initialQuery;

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  late final _controller = TextEditingController(text: widget.initialQuery ?? '');
  final _focus = FocusNode();
  Timer? _debounce;
  String _term = '';
  AsyncValue<SearchSuggestions>? _suggestions;
  int _seq = 0;

  static const debounce = Duration(milliseconds: 300);

  @override
  void initState() {
    super.initState();
    _term = _controller.text.trim();
    if (_term.isNotEmpty) _load(_term);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _focus.requestFocus();
    });
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    _focus.dispose();
    super.dispose();
  }

  void _onChanged(String v) {
    _debounce?.cancel();
    final t = v.trim();
    setState(() {
      _term = t;
      if (t.isEmpty) _suggestions = null;
    });
    if (t.length < 2) return;
    _debounce = Timer(debounce, () => _load(t));
  }

  Future<void> _load(String t) async {
    final seq = ++_seq;
    setState(() => _suggestions = const AsyncLoading());
    try {
      final r = await ref.read(searchRepositoryProvider).suggestions(t);
      if (mounted && seq == _seq) setState(() => _suggestions = AsyncData(r));
    } catch (e, st) {
      if (mounted && seq == _seq) setState(() => _suggestions = AsyncError(e, st));
    }
  }

  void _submit(String term) {
    final t = term.trim();
    if (t.isEmpty) return;
    ref.read(recentSearchesProvider.notifier).add(t);
    _focus.unfocus();
    context.push(Routes.listing(q: t));
  }

  void _fill(String term) {
    _controller.value = TextEditingValue(text: term, selection: TextSelection.collapsed(offset: term.length));
    _onChanged(term);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Scaffold(
      backgroundColor: c.bgSurface,
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s8),
              child: Row(children: [
                Expanded(
                  child: NawySearchBar(
                    id: 'search.input',
                    controller: _controller,
                    focusNode: _focus,
                    hint: l10n.searchLooking,
                    showClear: true,
                    onChanged: _onChanged,
                    onSubmitted: _submit,
                    onBack: () => context.pop(),
                  ),
                ),
                // WP3 Nawy AI entry points (each hides itself while its feature is off).
                const ImageSearchButton(),
                const AssistantButton(),
              ]),
            ),
            Expanded(child: _term.isEmpty ? _idle(context) : _typing(context)),
          ],
        ),
      ),
    );
  }

  Widget _idle(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final recent = ref.watch(recentSearchesProvider);
    final popular = ref.watch(popularSearchesProvider);
    return ListView(
      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s24),
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      children: [
        if (recent.isNotEmpty) ...[
          Row(children: [
            Expanded(child: Text(l10n.recentSearches, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
            TestId(
              id: 'search.recent.clear',
              child: TextButton(
                onPressed: () => ref.read(recentSearchesProvider.notifier).clear(),
                child: Text(l10n.clear, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
          ]),
          const SizedBox(height: NawySpace.s4),
          Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
            for (var i = 0; i < recent.length; i++)
              _IconChip(id: 'search.recent.$i', icon: LucideIcons.history, label: recent[i], onTap: () => _submit(recent[i])),
          ]),
          const SizedBox(height: NawySpace.s24),
        ],
        ...popular.when(
          data: (terms) => terms.isEmpty
              ? const <Widget>[]
              : [
                  Text(l10n.trendingSearches, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  const SizedBox(height: NawySpace.s12),
                  Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
                    for (var i = 0; i < terms.length; i++)
                      _IconChip(id: 'search.trending.$i', icon: LucideIcons.trendingUp, label: terms[i], onTap: () => _submit(terms[i])),
                  ]),
                ],
          loading: () => const [Shimmer(child: SkeletonBox(width: 220, height: 32, radius: 16))],
          error: (_, _) => const <Widget>[],
        ),
      ],
    );
  }

  Widget _typing(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = _suggestions?.value;
    final loading = _suggestions?.isLoading ?? false;
    final rows = <Widget>[
      // "Search for <term>" is always first, so Enter is never the only way.
      _SuggestionRow(
        id: 'search.submit',
        term: _term,
        text: _term,
        leading: Icon(LucideIcons.search, size: NawySize.iconMd, color: c.iconSecondary),
        onTap: () => _submit(_term),
        onFill: null,
      ),
    ];
    if (s != null) {
      for (var i = 0; i < s.products.length && i < 6; i++) {
        final p = s.products[i];
        rows.add(_SuggestionRow(
          id: 'search.product.$i',
          term: _term,
          text: p.name,
          leading: NawyNetworkImage(url: p.imageUrl, width: 36, height: 36, borderRadius: BorderRadius.circular(NawyRadius.sm)),
          onTap: () => context.push(Routes.product(p.id)),
          onFill: () => _fill(p.name),
        ));
      }
      for (var i = 0; i < s.queries.length && i < 6; i++) {
        final q = s.queries[i];
        if (s.products.any((p) => p.name == q)) continue;
        rows.add(_SuggestionRow(
          id: 'search.query.$i',
          term: _term,
          text: q,
          leading: Icon(LucideIcons.search, size: NawySize.iconMd, color: c.iconSecondary),
          onTap: () => _submit(q),
          onFill: () => _fill(q),
        ));
      }
    }
    return ListView(
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      padding: const EdgeInsets.only(bottom: NawySpace.s24),
      children: [
        if (s != null && s.categories.isNotEmpty)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s4, NawySpace.gutter, NawySpace.s8),
            child: Row(children: [
              for (var i = 0; i < s.categories.length; i++) ...[
                if (i > 0) const SizedBox(width: NawySpace.s8),
                _IconChip(
                  id: 'search.category.$i',
                  icon: LucideIcons.layoutGrid,
                  label: l10n.inCategory(context.tr(s.categories[i].name)),
                  onTap: () {
                    final cat = s.categories[i];
                    if (cat.id != null || cat.slug != null) {
                      ref.read(recentSearchesProvider.notifier).add(_term);
                      context.push(Routes.listing(q: _term, category: cat.id ?? cat.slug));
                    } else {
                      AppLinks.open(context, cat.link);
                    }
                  },
                ),
              ],
            ]),
          ),
        if (loading) const LinearProgressIndicator(minHeight: 2),
        ...rows,
        if (s != null && s.isEmpty && !loading)
          Padding(
            padding: const EdgeInsets.all(NawySpace.gutter),
            child: Text(l10n.noSuggestions, style: NawyText.bodyMd.copyWith(color: c.textTertiary)),
          ),
      ],
    );
  }
}

class _IconChip extends StatelessWidget {
  const _IconChip({required this.id, required this.icon, required this.label, required this.onTap});

  final String id;
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Material(
        color: c.bgSurface,
        shape: StadiumBorder(side: BorderSide(color: c.borderStrong)),
        child: InkWell(
          customBorder: const StadiumBorder(),
          onTap: onTap,
          child: Container(
            height: 36,
            constraints: const BoxConstraints(maxWidth: 280),
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12),
            child: Row(mainAxisSize: MainAxisSize.min, children: [
              Icon(icon, size: NawySize.iconSm, color: c.iconPrimary),
              const SizedBox(width: NawySpace.s6),
              Flexible(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
            ]),
          ),
        ),
      ),
    );
  }
}

/// Suggestion row: leading thumb/icon, text with the typed part in bold, and an
/// arrow that copies the suggestion into the field (mirrored in RTL).
class _SuggestionRow extends StatelessWidget {
  const _SuggestionRow({required this.id, required this.term, required this.text, required this.leading, required this.onTap, this.onFill});

  final String id;
  final String term;
  final String text;
  final Widget leading;
  final VoidCallback onTap;
  final VoidCallback? onFill;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final base = NawyText.bodyMd.copyWith(color: c.textPrimary);
    final i = text.toLowerCase().indexOf(term.toLowerCase());
    final spans = i < 0 || term.isEmpty
        ? [TextSpan(text: text, style: base)]
        : [
            if (i > 0) TextSpan(text: text.substring(0, i), style: base),
            TextSpan(text: text.substring(i, i + term.length), style: base.copyWith(fontWeight: FontWeight.w700)),
            TextSpan(text: text.substring(i + term.length), style: base),
          ];
    return TestId(
      id: id,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: 10),
          child: Row(children: [
            SizedBox(width: 36, height: 36, child: Center(child: leading)),
            const SizedBox(width: NawySpace.s12),
            Expanded(child: Text.rich(TextSpan(children: spans), maxLines: 1, overflow: TextOverflow.ellipsis)),
            if (onFill != null)
              IconButton(
                tooltip: context.l10n.fillSearch,
                visualDensity: VisualDensity.compact,
                onPressed: onFill,
                icon: Transform.flip(
                  flipX: context.isRtl,
                  child: Icon(LucideIcons.arrowUpLeft, size: NawySize.iconMd, color: c.iconSecondary),
                ),
              ),
          ]),
        ),
      ),
    );
  }
}
