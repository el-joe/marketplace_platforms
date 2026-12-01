import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import 'nawy_button.dart';
import 'selection_controls.dart';
import 'test_id.dart';

/// Section header (Figma 7:542): title/md + optional "View all" link (text/link + chevron).
class SectionHeader extends StatelessWidget {
  const SectionHeader({super.key, required this.title, this.actionLabel, this.onAction, this.id});

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      child: Row(
        children: [
          Expanded(child: Text(title, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
          if (onAction != null)
            TestId(
              id: id == null ? null : '$id.action',
              child: InkWell(
                onTap: onAction,
                borderRadius: BorderRadius.circular(NawyRadius.sm),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: NawySpace.s8, horizontal: NawySpace.s4),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(actionLabel ?? context.l10n.viewAll, style: NawyText.labelMd.copyWith(color: c.textLink)),
                      Icon(LucideIcons.chevronRightDir, size: NawySize.iconSm, color: c.textLink),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Search bar (Figma 6:285). `onTap` makes it a read-only entry (home header);
/// with a [controller] it is the typing field. Camera is hidden in v1 (PLAN §7).
class NawySearchBar extends StatelessWidget {
  const NawySearchBar({
    super.key,
    this.hint,
    this.onTap,
    this.controller,
    this.onChanged,
    this.onSubmitted,
    this.onBack,
    this.autofocus = false,
    this.id = 'search.bar',
    this.focusNode,
    this.showClear = false,
  });

  final String? hint;
  final VoidCallback? onTap;
  final TextEditingController? controller;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onSubmitted;
  final VoidCallback? onBack;
  final bool autofocus;
  final String? id;
  final FocusNode? focusNode;

  /// Typing mode: shows an × that clears the field (Figma 05b).
  final bool showClear;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final hintText = hint ?? context.l10n.searchHint;
    final readOnly = onTap != null;
    final field = Container(
      height: NawySize.search,
      decoration: BoxDecoration(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        border: Border.all(color: c.borderDefault),
      ),
      padding: EdgeInsetsDirectional.only(start: onBack != null ? NawySpace.s4 : NawySpace.s12, end: NawySpace.s12),
      child: Row(
        children: [
          // Figma 6:285 "Back" type: the back arrow sits inside the field.
          if (onBack != null)
            TestId(
              id: 'search.back',
              child: IconButton(
                visualDensity: VisualDensity.compact,
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints.tightFor(width: 32, height: 40),
                tooltip: context.l10n.back,
                icon: Icon(LucideIcons.chevronLeftDir, size: NawySize.iconLg, color: c.iconPrimary),
                onPressed: onBack,
              ),
            )
          else
            Icon(LucideIcons.search, size: NawySize.iconMd, color: c.iconSecondary),
          const SizedBox(width: NawySpace.s8),
          Expanded(
            child: readOnly
                ? Semantics(
                    button: true,
                    label: hintText,
                    excludeSemantics: true,
                    child: GestureDetector(
                      behavior: HitTestBehavior.opaque,
                      onTap: onTap,
                      child: SizedBox(
                        height: NawySize.search,
                        child: Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: Text(hintText,
                              maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textTertiary)),
                        ),
                      ),
                    ),
                  )
                : TextField(
                    controller: controller,
                    focusNode: focusNode,
                    autofocus: autofocus,
                    onChanged: onChanged,
                    onSubmitted: onSubmitted,
                    textInputAction: TextInputAction.search,
                    style: NawyText.bodyMd.copyWith(color: c.textPrimary),
                    decoration: InputDecoration(
                      isDense: true,
                      border: InputBorder.none,
                      hintText: hintText,
                      hintStyle: NawyText.bodyMd.copyWith(color: c.textTertiary),
                    ),
                  ),
          ),
          if (showClear && controller != null)
            ValueListenableBuilder<TextEditingValue>(
              valueListenable: controller!,
              builder: (context, v, _) => v.text.isEmpty
                  ? const SizedBox.shrink()
                  : TestId(
                      id: 'search.clear',
                      child: IconButton(
                        visualDensity: VisualDensity.compact,
                        tooltip: context.l10n.clearText,
                        icon: Icon(LucideIcons.x, size: NawySize.iconMd, color: c.iconSecondary),
                        onPressed: () {
                          controller!.clear();
                          onChanged?.call('');
                        },
                      ),
                    ),
            ),
        ],
      ),
    );
    final whole = TestId(id: id, child: field);
    // Read-only bar without a back button: the whole field is the tap target.
    if (readOnly && onBack == null) {
      return GestureDetector(onTap: onTap, child: whole);
    }
    return whole;
  }
}

enum ListRowType { navigation, value, toggle, destructive, radio }

/// List row (Figma 9:380): 52h, 22px leading icon, divider inset 16.
class ListRow extends StatelessWidget {
  const ListRow({
    super.key,
    required this.title,
    this.icon,
    this.type = ListRowType.navigation,
    this.value,
    this.trailing,
    this.toggled = false,
    this.onTap,
    this.onToggle,
    this.divider = true,
    this.id,
  });

  final String title;
  final IconData? icon;
  final ListRowType type;
  final String? value;
  final Widget? trailing;
  final bool toggled;
  final VoidCallback? onTap;
  final ValueChanged<bool>? onToggle;
  final bool divider;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final destructive = type == ListRowType.destructive;
    final fg = destructive ? c.statusError : c.textPrimary;
    Widget? end = trailing;
    end ??= switch (type) {
      ListRowType.navigation || ListRowType.value => Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (value != null) Text(value!, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            const SizedBox(width: NawySpace.s4),
            Icon(LucideIcons.chevronRightDir, size: NawySize.iconMd, color: c.iconSecondary),
          ],
        ),
      ListRowType.toggle => NawySwitch(value: toggled, onChanged: onToggle),
      ListRowType.radio => NawyRadio(selected: toggled),
      ListRowType.destructive => null,
    };
    return TestId(
      id: id,
      child: Semantics(
        button: onTap != null,
        selected: type == ListRowType.radio ? toggled : null,
        child: InkWell(
          onTap: onTap ?? (type == ListRowType.toggle ? () => onToggle?.call(!toggled) : null),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              SizedBox(
                height: 52,
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
                  child: Row(
                    children: [
                      if (icon != null) ...[
                        Icon(icon, size: 22, color: destructive ? c.statusError : c.iconPrimary),
                        const SizedBox(width: NawySpace.s12),
                      ],
                      Expanded(child: Text(title, style: NawyText.bodyLg.copyWith(color: fg))),
                      ?end,
                    ],
                  ),
                ),
              ),
              if (divider) const Divider(indent: NawySpace.gutter, endIndent: NawySpace.gutter),
            ],
          ),
        ),
      ),
    );
  }
}

/// White grouped card (radius 16) holding [ListRow]s; the last divider is dropped by the caller.
class ListGroup extends StatelessWidget {
  const ListGroup({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Material(
        color: context.colors.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.xl),
        clipBehavior: Clip.antiAlias,
        child: Column(mainAxisSize: MainAxisSize.min, children: children),
      );
}

/// Bottom sheet (Figma 9:422): handle 40×4, top radius 24, 50% scrim, max
/// 85% height, title/md + 32px close circle, 16 padding, optional full-width footer.
abstract final class NawyBottomSheet {
  static Future<T?> show<T>(
    BuildContext context, {
    required String title,
    required Widget child,
    Widget? footer,
    String? id,
  }) {
    return showModalBottomSheet<T>(
      context: context,
      useRootNavigator: true,
      isScrollControlled: true,
      showDragHandle: false,
      constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * 0.85),
      builder: (ctx) => NawySheetScaffold(title: title, footer: footer, id: id, child: child),
    );
  }
}

class NawySheetScaffold extends StatelessWidget {
  const NawySheetScaffold({super.key, required this.title, required this.child, this.footer, this.id});

  final String title;
  final Widget child;
  final Widget? footer;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Container(
        decoration: BoxDecoration(
          color: c.bgSurface,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(NawyRadius.xxl)),
          boxShadow: NawyShadows.e3,
        ),
        child: SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const SizedBox(height: NawySpace.s8),
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(color: c.borderStrong, borderRadius: BorderRadius.circular(NawyRadius.full)),
                ),
              ),
              Padding(
                padding: const EdgeInsetsDirectional.fromSTEB(NawySpace.s16, NawySpace.s8, NawySpace.s8, NawySpace.s4),
                child: Row(
                  children: [
                    Expanded(child: Text(title, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
                    NawyIconButton(
                      icon: LucideIcons.x,
                      size: 32,
                      iconSize: 18,
                      tooltip: context.l10n.close,
                      onPressed: () => Navigator.of(context).maybePop(),
                      id: id == null ? 'sheet.close' : '$id.close',
                    ),
                  ],
                ),
              ),
              Flexible(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(NawySpace.s16),
                  child: child,
                ),
              ),
              if (footer != null)
                Padding(
                  padding: const EdgeInsets.fromLTRB(NawySpace.s16, 0, NawySpace.s16, NawySpace.s12),
                  child: footer,
                ),
            ],
          ),
        ),
      ),
    );
  }
}
