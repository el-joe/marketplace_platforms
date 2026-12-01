import 'dart:typed_data';

import 'package:flutter/material.dart';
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
import '../../account/data/account_repository.dart' show UploadFile;
import '../../account/ui/account_widgets.dart';
import '../../checkout/data/checkout_repository.dart' show citiesProvider;
import '../../checkout/ui/commerce_widgets.dart' show StatusPill;
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'classifieds_screens.dart' show AsyncValueView;
import 'vertical_widgets.dart';

String adStatusLabel(AppLocalizations l10n, String? s) => switch (s) {
  'draft' => l10n.adStatusDraft,
  'pending_contract' => l10n.adStatusPendingContract,
  'pending_review' => l10n.adStatusPendingReview,
  'active' => l10n.adStatusActive,
  'paused' => l10n.adStatusPaused,
  'sold' => l10n.adStatusSold,
  'expired' => l10n.adStatusExpired,
  'rejected' => l10n.adStatusRejected,
  _ => (s ?? '').replaceAll('_', ' '),
};

String inquiryStatusLabel(AppLocalizations l10n, String? s) => switch (s) {
  'new' => l10n.inqStatusNew,
  'replied' => l10n.inqStatusReplied,
  'closed' => l10n.inqStatusClosed,
  _ => (s ?? '').replaceAll('_', ' '),
};

/// Pill colours via the P6 StatusPill keys.
String _pillKey(String? s) => switch (s) {
  'active' || 'replied' => 'delivered',
  'rejected' || 'expired' => 'cancelled',
  'sold' => 'completed',
  _ => 'pending',
};

// ───────────────────────── My classified ads (account hub) ─────────────────────────

class MyAdsScreen extends ConsumerStatefulWidget {
  const MyAdsScreen({super.key, this.initialTab = 0});
  final int initialTab;

  @override
  ConsumerState<MyAdsScreen> createState() => _MyAdsScreenState();
}

class _MyAdsScreenState extends ConsumerState<MyAdsScreen> {
  late int _tab = widget.initialTab;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctMyAds,
      bottom: PreferredSize(
        preferredSize: const Size.fromHeight(60),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s12),
          child: NawySegmentedControl(
            id: 'myads.tab',
            labels: [l10n.myAdsTabAds, l10n.myAdsTabInquiries],
            selectedIndex: _tab,
            onChanged: (i) => setState(() => _tab = i),
          ),
        ),
      ),
      bottomBar: _tab == 0
          ? VBottomBar(primary: NawyButton(id: 'myads.post', label: l10n.clsPostAd, style: NawyButtonStyle.accent, onPressed: () => context.push(Routes.myAdNew)))
          : null,
      body: _tab == 0 ? const _MyAdsList() : const _SentInquiries(),
    );
  }
}

class _MyAdsList extends ConsumerWidget {
  const _MyAdsList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final c = context.colors;
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(myAdsProvider),
      child: AsyncList(
        value: ref.watch(myAdsProvider),
        onRetry: () => ref.invalidate(myAdsProvider),
        isEmpty: (p) => p.items.isEmpty,
        empty: TestId(id: 'myads.empty', child: EmptyState(illustration: Illustrations.emptyClassifieds, title: l10n.myAdsEmpty, body: l10n.myAdsEmptyBody)),
        builder: (page) => ListView.separated(
          padding: const EdgeInsets.all(NawySpace.gutter),
          itemCount: page.items.length,
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (context, i) {
            final ad = page.items[i];
            return TestId(
              id: 'myads.item.${ad.number}',
              child: Material(
                color: c.bgSurface,
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: () => context.push(Routes.myAd(ad.number)),
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Row(children: [
                      ClipRRect(borderRadius: BorderRadius.circular(8), child: NawyNetworkImage(url: ad.image, width: 72, height: 72, fit: BoxFit.cover)),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(context.tr(ad.title), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                          const SizedBox(height: 2),
                          VPrice(ad.price, ad.currency, style: NawyText.bodySmStrong),
                          const SizedBox(height: 4),
                          Row(children: [
                            StatusPill(status: _pillKey(ad.status), label: adStatusLabel(l10n, ad.status)),
                            const SizedBox(width: 8),
                            Flexible(
                              child: Text('\u2066${ad.number}\u2069 · ${l10n.clsViews(ad.views ?? 0)}', maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.caption.copyWith(color: c.textTertiary)),
                            ),
                          ]),
                        ]),
                      ),
                      Icon(LucideIcons.chevronRightDir, color: c.iconSecondary),
                    ]),
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _SentInquiries extends ConsumerWidget {
  const _SentInquiries();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final c = context.colors;
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(sentInquiriesProvider),
      child: AsyncList(
        value: ref.watch(sentInquiriesProvider),
        onRetry: () => ref.invalidate(sentInquiriesProvider),
        isEmpty: (p) => p.items.isEmpty,
        empty: TestId(id: 'inquiries.empty', child: EmptyState(illustration: Illustrations.emptyClassifieds, title: l10n.myAdsInquiriesEmpty)),
        builder: (page) => ListView.separated(
          padding: const EdgeInsets.all(NawySpace.gutter),
          itemCount: page.items.length,
          separatorBuilder: (_, _) => const SizedBox(height: 8),
          itemBuilder: (context, i) {
            final q = page.items[i];
            return TestId(
              id: 'inquiries.item.${q.id}',
              child: Material(
                color: c.bgSurface,
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: q.adNumber == null ? null : () => context.push(Routes.classified(q.adNumber!)),
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [
                        Expanded(child: Text(context.tr(q.adTitle), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
                        StatusPill(status: _pillKey(q.status), label: inquiryStatusLabel(l10n, q.status)),
                      ]),
                      const SizedBox(height: 4),
                      Text(q.message, maxLines: 3, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                      const SizedBox(height: 4),
                      Text([if (q.adNumber != null) '\u2066${q.adNumber}\u2069', agoLabel(context, q.createdAt)].join(' · '), style: NawyText.caption.copyWith(color: c.textTertiary)),
                    ]),
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

// ───────────────────────── My ad detail ─────────────────────────

class MyAdDetailScreen extends ConsumerWidget {
  const MyAdDetailScreen({super.key, required this.number});
  final String number;

  Future<void> _delete(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final ok = await confirmDialog(context, title: l10n.myAdDeleteConfirm, confirmLabel: l10n.delete, idPrefix: 'myad.delete');
    if (!ok || !context.mounted) return;
    try {
      await ref.read(verticalsRepositoryProvider).deleteAd(number);
      ref.invalidate(myAdsProvider);
      if (!context.mounted) return;
      NawyToast.show(context, l10n.myAdDeleted, type: ToastType.success);
      context.pop();
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final c = context.colors;
    final v = ref.watch(myAdProvider(number));
    final inq = ref.watch(myAdInquiriesProvider(number));
    final ad = v.value;
    return AccountPage(
      title: number,
      actions: [
        if (ad != null && ad.canEdit)
          TestId(id: 'myad.edit', child: IconButton(tooltip: l10n.edit, icon: const Icon(LucideIcons.pencil), onPressed: () => context.push(Routes.myAdEdit(number)))),
        if (ad != null && ad.canDelete)
          TestId(id: 'myad.delete', child: IconButton(tooltip: l10n.myAdDelete, icon: Icon(LucideIcons.trash2, color: c.statusError), onPressed: () => _delete(context, ref))),
      ],
      body: AsyncValueView<MyAd>(
        value: v,
        onRetry: () => ref.invalidate(myAdProvider(number)),
        builder: (ad) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(myAdProvider(number));
            ref.invalidate(myAdInquiriesProvider(number));
          },
          child: ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
            SizedBox(
              height: 180,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: ad.images.isEmpty ? 1 : ad.images.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (_, i) => ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: NawyNetworkImage(url: ad.images.isEmpty ? ad.image : ad.images[i], width: 240, height: 180, fit: BoxFit.cover),
                ),
              ),
            ),
            VCard(
              id: 'myad.header',
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  StatusPill(status: _pillKey(ad.status), label: adStatusLabel(l10n, ad.status)),
                  const Spacer(),
                  Text(l10n.clsViews(ad.views ?? 0), style: NawyText.caption.copyWith(color: c.textTertiary)),
                ]),
                const SizedBox(height: 8),
                Text(context.tr(ad.title), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                const SizedBox(height: 4),
                VPrice(ad.price, ad.currency, style: NawyText.priceMd, suffix: ad.purpose == 'rent' ? l10n.clsForRent : l10n.clsForSale),
                if (ad.categoryName.isNotEmpty) ...[const SizedBox(height: 8), InfoPill(context.tr(ad.categoryName))],
                if (ad.rejectionReason != null && ad.status == 'rejected') ...[
                  const SizedBox(height: 8),
                  Text(l10n.myAdRejected(ad.rejectionReason!), style: NawyText.bodySm.copyWith(color: c.statusError)),
                ],
                if (!ad.canEdit && ad.status != 'active') ...[
                  const SizedBox(height: 8),
                  Text(l10n.myAdEditLocked, style: NawyText.caption.copyWith(color: c.textTertiary)),
                ],
                if (ad.status == 'active') ...[
                  const SizedBox(height: 8),
                  NawyButton(id: 'myad.view', label: l10n.myAdViewLive, style: NawyButtonStyle.secondary, size: NawyButtonSize.small, onPressed: () => context.push(Routes.classified(ad.number))),
                ],
              ]),
            ),
            if (ad.description.isNotEmpty)
              VCard(title: l10n.clsDescription, child: Text(context.tr(ad.description), style: NawyText.bodyMd.copyWith(color: c.textSecondary))),
            VCard(
              id: 'myad.inquiries',
              title: l10n.myAdReceived,
              child: inq.when(
                data: (p) => p.items.isEmpty
                    ? Text(l10n.myAdNoInquiries, style: NawyText.bodySm.copyWith(color: c.textTertiary))
                    : Column(children: [
                        for (final q in p.items)
                          TestId(
                            id: 'myad.inquiry.${q.id}',
                            child: Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                CircleAvatar(radius: 16, backgroundColor: c.brandPrimarySubtle, child: Icon(LucideIcons.user, size: 16, color: c.iconBrand)),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                    Text([?q.buyerName, ?q.phone].join(' · '), style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                                    Text(q.message, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                    Text(agoLabel(context, q.createdAt), style: NawyText.caption.copyWith(color: c.textTertiary)),
                                  ]),
                                ),
                              ]),
                            ),
                          ),
                      ]),
                loading: () => const LinearProgressIndicator(),
                error: (e, _) => Text(apiErrorText(l10n, e), style: NawyText.bodySm.copyWith(color: c.statusError)),
              ),
            ),
          ]),
        ),
      ),
    );
  }
}

// ───────────────────────── Post / edit an ad ─────────────────────────

class AdFormScreen extends ConsumerStatefulWidget {
  const AdFormScreen({super.key, this.editNumber});

  /// Null = post a new ad.
  final String? editNumber;

  @override
  ConsumerState<AdFormScreen> createState() => _AdFormScreenState();
}

class _AdFormScreenState extends ConsumerState<AdFormScreen> {
  final _titleEn = TextEditingController();
  final _titleAr = TextEditingController();
  final _descEn = TextEditingController();
  final _descAr = TextEditingController();
  final _price = TextEditingController();
  String? _categoryId;
  String _purpose = 'sale';
  String? _cityId;
  bool _negotiable = false;
  final List<UploadFile> _photos = [];
  List<String> _existing = const [];
  Map<String, String> _errors = const {};
  String? _error;
  bool _busy = false;
  bool _prefilled = false;

  bool get _editing => widget.editNumber != null;

  void _prefill(MyAd ad) {
    if (_prefilled) return;
    _prefilled = true;
    _titleEn.text = ad.title.en ?? '';
    _titleAr.text = ad.title.ar ?? '';
    _descEn.text = ad.description.en ?? '';
    _descAr.text = ad.description.ar ?? '';
    _price.text = ad.price == null ? '' : (ad.price! % 1 == 0 ? ad.price!.toInt().toString() : ad.price.toString());
    _categoryId = ad.categoryId;
    _purpose = ad.purpose ?? 'sale';
    _cityId = ad.cityId;
    _negotiable = ad.negotiable;
    _existing = ad.images;
  }

  Future<void> _addPhoto() async {
    final picked = await ImagePicker().pickMultiImage(imageQuality: 80, maxWidth: 1600, limit: 8 - _photos.length);
    for (final x in picked.take(8 - _photos.length)) {
      _photos.add((bytes: await x.readAsBytes(), name: x.name));
    }
    if (mounted) setState(() {});
  }

  Future<void> _pick<T>(String title, String id, List<(T, String)> options, T? current, ValueChanged<T> onPick) async {
    final v = await NawyBottomSheet.show<T>(
      context,
      title: title,
      id: '$id.sheet',
      child: Builder(
        builder: (sheet) => Column(mainAxisSize: MainAxisSize.min, children: [
          for (final (val, label) in options)
            ListRow(id: '$id.$val', title: label, type: ListRowType.radio, toggled: val == current, onTap: () => Navigator.pop(sheet, val)),
        ]),
      ),
    );
    if (v != null) setState(() => onPick(v));
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    final errs = <String, String>{
      if (_categoryId == null) 'classified_category_id': l10n.postRequired,
      if (_titleEn.text.trim().isEmpty) 'title_en': l10n.postRequired,
      if (_titleAr.text.trim().isEmpty) 'title_ar': l10n.postRequired,
      if (num.tryParse(_price.text.trim()) == null) 'price': l10n.postRequired,
      if (!_editing && _photos.isEmpty) 'images': l10n.postPhotosRequired,
    };
    setState(() {
      _errors = errs;
      _error = null;
    });
    if (errs.isNotEmpty) return;
    final site = ref.read(siteProvider);
    final input = AdInput(
      categoryId: _categoryId!,
      purpose: _purpose,
      titleEn: _titleEn.text.trim(),
      titleAr: _titleAr.text.trim(),
      descriptionEn: _descEn.text.trim(),
      descriptionAr: _descAr.text.trim(),
      price: num.parse(_price.text.trim()),
      currency: site?.currency ?? 'AED',
      countryId: site?.country?.id ?? '',
      cityId: _cityId,
      negotiable: _negotiable,
    );
    setState(() => _busy = true);
    try {
      final repo = ref.read(verticalsRepositoryProvider);
      final ad = _editing ? await repo.updateAd(widget.editNumber!, input, _photos) : await repo.postAd(input, _photos);
      ref.invalidate(myAdsProvider);
      if (_editing) ref.invalidate(myAdProvider(widget.editNumber!));
      if (!mounted) return;
      NawyToast.show(context, _editing ? l10n.postSaved : l10n.postSubmitted, type: ToastType.success);
      if (_editing || ad.number.isEmpty) {
        context.pop();
      } else {
        context.pushReplacement(Routes.myAd(ad.number));
      }
    } catch (e) {
      if (!mounted) return;
      final fe = <String, String>{};
      if (e is ApiException) {
        for (final k in ['classified_category_id', 'title_en', 'title_ar', 'price', 'city_id', 'images', 'listing_purpose', 'country_id']) {
          final m = e.fieldError(k) ?? (k == 'images' ? e.fieldError('images.0') : null);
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
    if (_editing) {
      final v = ref.watch(myAdProvider(widget.editNumber!));
      if (!v.hasValue) {
        return AccountPage(title: l10n.editAdTitle, body: AsyncValueView<MyAd>(value: v, onRetry: () => ref.invalidate(myAdProvider(widget.editNumber!)), builder: (_) => const SizedBox()));
      }
      _prefill(v.value!);
    }
    final sections = ref.watch(classifiedSectionsProvider).value ?? const <ClassifiedSection>[];
    final options = <(String, String)>[
      for (final s in sections) ...[
        (s.id, context.tr(s.name)),
        for (final ch in s.children) (ch.id, '${context.tr(s.name)} › ${context.tr(ch.name)}'),
      ],
    ];
    final cities = ref.watch(citiesProvider).value ?? const [];
    final catLabel = options.where((o) => o.$1 == _categoryId).map((o) => o.$2).firstOrNull ?? l10n.postChoose;
    final cityLabel = cities.where((x) => x.id == _cityId).map((x) => x.name).firstOrNull ?? l10n.postChoose;

    Widget picker(String id, String label, String value, VoidCallback onTap, String? err) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(label, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
      const SizedBox(height: 6),
      TestId(
        id: id,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          child: Container(
            height: NawySize.input,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            decoration: BoxDecoration(border: Border.all(color: err != null ? c.statusError : c.borderDefault), borderRadius: BorderRadius.circular(NawyRadius.lg), color: c.bgSurface),
            child: Row(children: [
              Expanded(child: Text(value, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
              Icon(LucideIcons.chevronDown, size: 18, color: c.iconSecondary),
            ]),
          ),
        ),
      ),
      if (err != null) Padding(padding: const EdgeInsets.only(top: 4), child: Text(err, style: NawyText.caption.copyWith(color: c.statusError))),
    ]);

    return AccountPage(
      title: _editing ? l10n.editAdTitle : l10n.postAdTitle,
      bottomBar: VBottomBar(
        primary: NawyButton(id: 'adform.submit', label: _editing ? l10n.postSave : l10n.postSubmit, loading: _busy, onPressed: _busy ? null : _submit),
      ),
      body: ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
        VCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            picker('adform.section', l10n.postSection, catLabel, () => _pick<String>(l10n.postSection, 'adform.section', options, _categoryId, (v) => _categoryId = v), _errors['classified_category_id']),
            const SizedBox(height: 12),
            Text(l10n.postPurpose, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
            const SizedBox(height: 6),
            NawySegmentedControl(id: 'adform.purpose', labels: [l10n.clsSale, l10n.clsRent], selectedIndex: _purpose == 'rent' ? 1 : 0, onChanged: (i) => setState(() => _purpose = i == 1 ? 'rent' : 'sale')),
            const SizedBox(height: 12),
            NawyTextField(id: 'adform.title.en', label: l10n.postTitleEn, controller: _titleEn, errorText: _errors['title_en']),
            const SizedBox(height: 12),
            NawyTextField(id: 'adform.title.ar', label: l10n.postTitleAr, controller: _titleAr, errorText: _errors['title_ar']),
            const SizedBox(height: 12),
            NawyTextField(id: 'adform.price', label: l10n.postPrice, controller: _price, keyboardType: const TextInputType.numberWithOptions(decimal: true), errorText: _errors['price']),
            Row(children: [
              NawyCheckbox(id: 'adform.negotiable', value: _negotiable, onChanged: (b) => setState(() => _negotiable = b)),
              Text(l10n.postNegotiable, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
            ]),
            picker('adform.city', l10n.postCity, cityLabel, () => _pick<String>(l10n.postCity, 'adform.city', [for (final x in cities) (x.id, x.name)], _cityId, (v) => _cityId = v), _errors['city_id']),
          ]),
        ),
        VCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            MultiLineField(id: 'adform.desc.en', label: l10n.postDescEn, controller: _descEn),
            const SizedBox(height: 8),
            MultiLineField(id: 'adform.desc.ar', label: l10n.postDescAr, controller: _descAr),
          ]),
        ),
        VCard(
          title: l10n.postPhotos,
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            if (_editing && _existing.isNotEmpty && _photos.isEmpty)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Wrap(spacing: 8, runSpacing: 8, children: [
                  for (final u in _existing) ClipRRect(borderRadius: BorderRadius.circular(8), child: NawyNetworkImage(url: u, width: 72, height: 72, fit: BoxFit.cover)),
                ]),
              ),
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final (i, p) in _photos.indexed)
                Stack(children: [
                  ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.memory(Uint8List.fromList(p.bytes), width: 72, height: 72, fit: BoxFit.cover)),
                  PositionedDirectional(
                    top: 0,
                    end: 0,
                    child: TestId(
                      id: 'adform.photo.$i.remove',
                      child: InkWell(onTap: () => setState(() => _photos.removeAt(i)), child: const CircleAvatar(radius: 10, backgroundColor: Colors.black54, child: Icon(Icons.close, size: 12, color: Colors.white))),
                    ),
                  ),
                ]),
              if (_photos.length < 8)
                TestId(
                  id: 'adform.photos',
                  child: InkWell(
                    onTap: _addPhoto,
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 72,
                      height: 72,
                      decoration: BoxDecoration(border: Border.all(color: _errors['images'] != null ? c.statusError : c.borderStrong), borderRadius: BorderRadius.circular(8)),
                      child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                        Icon(LucideIcons.imagePlus, color: c.iconBrand),
                        Text(l10n.postAddPhoto, style: NawyText.caption.copyWith(color: c.textSecondary), textAlign: TextAlign.center),
                      ]),
                    ),
                  ),
                ),
            ]),
            if (_editing && _existing.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(l10n.postNewPhotosReplace, style: NawyText.caption.copyWith(color: c.textTertiary))),
            if (_errors['images'] != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(_errors['images']!, style: NawyText.caption.copyWith(color: c.statusError))),
          ]),
        ),
        if (_error != null)
          Padding(padding: const EdgeInsets.only(top: 12), child: TestId(id: 'adform.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError)))),
        const SizedBox(height: 24),
      ]),
    );
  }
}
