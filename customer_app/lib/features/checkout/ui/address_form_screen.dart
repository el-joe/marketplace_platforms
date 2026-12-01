import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';
import 'commerce_widgets.dart';

/// Add / edit address (Figma 09b `19:3520`). No map in v1 (no maps key):
/// city comes from `/v1/countries/{site}/cities`. Pops with the saved [Address].
/// Reusable by P7's Account › Addresses.
class AddressFormScreen extends ConsumerStatefulWidget {
  const AddressFormScreen({super.key, this.initial, this.editId});

  final Address? initial;

  /// Edit by id when [initial] wasn't passed (deep link): loaded from `/addresses`.
  final int? editId;

  @override
  ConsumerState<AddressFormScreen> createState() => _AddressFormScreenState();
}

class _AddressFormScreenState extends ConsumerState<AddressFormScreen> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _area = TextEditingController();
  final _street = TextEditingController();
  final _building = TextEditingController();
  final _floor = TextEditingController();
  final _apt = TextEditingController();
  final _landmark = TextEditingController();
  String? _cityId;
  String _type = 'home';
  bool _default = false;
  bool _saving = false;
  ApiException? _apiError;
  final Map<String, String> _local = {};
  bool _filled = false;

  @override
  void initState() {
    super.initState();
    final a = widget.initial;
    if (a != null) _fill(a);
  }

  void _fill(Address a) {
    _filled = true;
    _name.text = a.recipientName;
    _phone.text = a.recipientPhone;
    _area.text = a.area ?? '';
    _street.text = a.street;
    _building.text = a.building ?? '';
    _floor.text = a.floor ?? '';
    _apt.text = a.apartment ?? '';
    _landmark.text = a.landmark ?? '';
    _cityId = a.cityId;
    _type = a.addressType;
    _default = a.isDefault;
  }

  @override
  void dispose() {
    for (final c in [_name, _phone, _area, _street, _building, _floor, _apt, _landmark]) {
      c.dispose();
    }
    super.dispose();
  }

  bool get _isEdit => widget.initial != null || widget.editId != null;

  Future<void> _save() async {
    final l10n = context.l10n;
    final req = l10n.addressRequired;
    setState(() {
      _local
        ..clear()
        ..addAll({
          if (_name.text.trim().isEmpty) 'recipient_name': req,
          if (_phone.text.trim().length < 7) 'recipient_phone': req,
          if (_cityId == null) 'city_id': req,
          if (_street.text.trim().isEmpty) 'street_address': req,
        });
      _apiError = null;
    });
    if (_local.isNotEmpty) return;
    final input = AddressInput(
      recipientName: _name.text,
      recipientPhone: _phone.text,
      cityId: _cityId!,
      street: _street.text,
      area: _area.text,
      building: _building.text,
      floor: _floor.text,
      apartment: _apt.text,
      landmark: _landmark.text,
      addressType: _type,
      label: switch (_type) {
        'home' => l10n.addressTypeHome,
        'work' => l10n.addressTypeWork,
        _ => l10n.addressTypeOther,
      },
      isDefault: _default,
    );
    setState(() => _saving = true);
    try {
      final repo = ref.read(checkoutRepositoryProvider);
      final id = widget.initial?.id ?? widget.editId;
      final saved = id != null ? await repo.updateAddress(id, input) : await repo.createAddress(input);
      ref.invalidate(addressesProvider);
      if (!mounted) return;
      NawyToast.show(context, l10n.addressSaved, type: ToastType.success);
      context.pop(saved);
    } catch (e) {
      if (mounted) {
        setState(() {
          _saving = false;
          _apiError = e is ApiException ? e : null;
        });
        if (e is! ApiException || e.errors.isEmpty) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
      }
    }
  }

  String? _err(String field) => _local[field] ?? _apiError?.fieldError(field);

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cities = ref.watch(citiesProvider);
    if (!_filled && widget.initial == null && widget.editId != null) {
      final a = ref.watch(addressesProvider).value?.where((x) => x.id == widget.editId).firstOrNull;
      if (a != null) _fill(a);
    }
    final city = cities.value?.where((x) => x.id == _cityId).firstOrNull;
    final dial = ref.watch(siteProvider)?.country?.phonePrefix;

    Widget field(String id, String label, TextEditingController ctl, {String? err, TextInputType? kb, String? hint, String? prefix}) => Padding(
      padding: const EdgeInsets.only(bottom: NawySpace.s12),
      child: NawyTextField(id: 'address.$id', label: label, controller: ctl, errorText: err, keyboardType: kb, hint: hint, prefixText: prefix),
    );

    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(_isEdit ? l10n.addressEditTitle : l10n.addressAddTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      ),
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          field('name', l10n.addressRecipient, _name, err: _err('recipient_name')),
          field('phone', l10n.addressPhone, _phone, err: _err('recipient_phone'), kb: TextInputType.phone, hint: dial == null ? null : '$dial 50 123 4567'),
          // City picker (dropdown look, Figma "City" field).
          Text(l10n.addressCity, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s6),
          TestId(
            id: 'address.city',
            child: Semantics(
              button: true,
              label: '${l10n.addressCity}: ${city?.name ?? l10n.addressCityPick}',
              excludeSemantics: true,
              child: InkWell(
                onTap: () {
                  final list = cities.value;
                  if (list != null) {
                    _pickCity(list);
                  } else if (cities.hasError) {
                    NawyToast.show(context, apiErrorText(l10n, cities.error!), type: ToastType.error);
                    ref.invalidate(citiesProvider);
                  }
                },
                borderRadius: BorderRadius.circular(NawyRadius.md),
                child: Container(
                  height: NawySize.input,
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16),
                  decoration: BoxDecoration(
                    color: c.bgSurface,
                    borderRadius: BorderRadius.circular(NawyRadius.md),
                    border: Border.all(color: _err('city_id') != null ? c.statusError : c.borderStrong),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(city?.name ?? l10n.addressCityPick, style: NawyText.bodyLg.copyWith(color: city == null ? c.textTertiary : c.textPrimary)),
                      ),
                      if (cities.isLoading) const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                      Icon(LucideIcons.chevronDown, size: NawySize.iconMd, color: c.iconSecondary),
                    ],
                  ),
                ),
              ),
            ),
          ),
          if (_err('city_id') != null)
            Padding(
              padding: const EdgeInsets.only(top: NawySpace.s4),
              child: Text(_err('city_id')!, style: NawyText.bodySm.copyWith(color: c.statusError)),
            ),
          if (city != null && !city.codAvailable)
            Padding(
              padding: const EdgeInsets.only(top: NawySpace.s4),
              child: Text(l10n.addressCodUnavailable, style: NawyText.bodySm.copyWith(color: c.statusWarning)),
            ),
          const SizedBox(height: NawySpace.s12),
          field('area', l10n.addressArea, _area, err: _err('area')),
          field('street', l10n.addressStreet, _street, err: _err('street_address'), hint: l10n.addressStreetHint),
          Row(
            children: [
              Expanded(child: field('building', l10n.addressBuilding, _building)),
              const SizedBox(width: NawySpace.s8),
              Expanded(child: field('floor', l10n.addressFloor, _floor)),
              const SizedBox(width: NawySpace.s8),
              Expanded(child: field('apartment', l10n.addressApartment, _apt)),
            ],
          ),
          field('landmark', l10n.addressLandmark, _landmark),
          Wrap(
            spacing: NawySpace.s8,
            children: [
              for (final (t, label) in [('home', l10n.addressTypeHome), ('work', l10n.addressTypeWork), ('shipping', l10n.addressTypeOther)])
                NawyChip(id: 'address.type.$t', label: label, type: NawyChipType.choice, selected: _type == t, onTap: () => setState(() => _type = t)),
            ],
          ),
          const SizedBox(height: NawySpace.s8),
          ListRow(
            id: 'address.default',
            type: ListRowType.toggle,
            title: l10n.addressMakeDefault,
            toggled: _default,
            divider: false,
            onToggle: (v) => setState(() => _default = v),
          ),
        ],
      ),
      bottomNavigationBar: StickyActionBar(id: 'address.save', label: l10n.addressSave, loading: _saving, onPressed: _save),
    );
  }

  Future<void> _pickCity(List<City> cities) async {
    final l10n = context.l10n;
    final picked = await NawyBottomSheet.show<String>(
      context,
      id: 'address.city.sheet',
      title: l10n.addressCityPick,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          for (final city in cities)
            ListRow(
              id: 'address.city.${city.id}',
              type: ListRowType.radio,
              title: city.name,
              toggled: city.id == _cityId,
              onTap: () => Navigator.of(context, rootNavigator: true).pop(city.id),
            ),
        ],
      ),
    );
    if (picked != null) setState(() => _cityId = picked);
  }
}
