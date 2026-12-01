import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_models.dart';

/// Standard account sub-page: grey canvas, white app bar with a title/md title
/// (Figma 14/15/16 headers).
class AccountPage extends StatelessWidget {
  const AccountPage({super.key, required this.title, required this.body, this.actions, this.bottom, this.bottomBar});

  final String title;
  final Widget body;
  final List<Widget>? actions;
  final PreferredSizeWidget? bottom;
  final Widget? bottomBar;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(title, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
        actions: actions,
        bottom: bottom,
      ),
      body: body,
      bottomNavigationBar: bottomBar,
    );
  }
}

/// Loading / error / empty / data switch for an [AsyncValue] list screen.
class AsyncList<T> extends StatelessWidget {
  const AsyncList({super.key, required this.value, required this.onRetry, required this.empty, required this.builder, this.isEmpty});

  final AsyncValue<T> value;
  final VoidCallback onRetry;
  final Widget empty;
  final Widget Function(T data) builder;
  final bool Function(T data)? isEmpty;

  @override
  Widget build(BuildContext context) {
    final v = value;
    if (v.hasValue) {
      final d = v.value as T;
      final e = isEmpty?.call(d) ?? (d is List ? d.isEmpty : false);
      return e ? empty : builder(d);
    }
    if (v.hasError) return ErrorState(error: v.error!, onRetry: onRetry);
    return const Padding(
      padding: EdgeInsets.all(NawySpace.gutter),
      child: Column(
        children: [
          Skeleton(type: SkeletonType.listRow),
          Skeleton(type: SkeletonType.listRow),
          Skeleton(type: SkeletonType.listRow),
        ],
      ),
    );
  }
}

/// Section title above a grouped card ("My account", "Transactions"…).
class GroupTitle extends StatelessWidget {
  const GroupTitle(this.text, {super.key, this.trailing});
  final String text;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(top: NawySpace.s4, bottom: NawySpace.s8),
    child: Row(
      children: [
        Expanded(
          child: Text(text, style: NawyText.titleSm.copyWith(color: context.colors.textSecondary)),
        ),
        ?trailing,
      ],
    ),
  );
}

/// "Coming soon" body for sections whose endpoint is missing or broken.
class ComingSoonView extends StatelessWidget {
  const ComingSoonView({super.key, this.body, this.id = 'account.comingsoon'});
  final String? body;
  final String id;

  @override
  Widget build(BuildContext context) => TestId(
    id: id,
    child: EmptyState(illustration: Illustrations.emptyNotifications, title: context.l10n.comingSoonTitle, body: body ?? context.l10n.acctComingSoonBody),
  );
}

/// Day + month (+ year when not this year), Western digits, in the app language.
String dayLabel(BuildContext context, DateTime? d) {
  if (d == null) return '';
  return shortDate(context, d, weekday: false, year: d.year != DateTime.now().year);
}

/// Chat-style message list with a composer (claims, tickets, marketer chats).
class ThreadView extends StatefulWidget {
  const ThreadView({
    super.key,
    required this.messages,
    required this.onSend,
    this.header,
    this.theirName,
    this.idPrefix = 'thread',
    this.enabled = true,
    this.controller,
  });

  final List<ThreadMessage> messages;

  /// Returns true when the message was sent (the field is then cleared).
  final Future<bool> Function(String text) onSend;
  final Widget? header;
  final String? theirName;
  final String idPrefix;
  final bool enabled;
  final ScrollController? controller;

  @override
  State<ThreadView> createState() => _ThreadViewState();
}

class _ThreadViewState extends State<ThreadView> {
  final _text = TextEditingController();
  bool _sending = false;

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final t = _text.text.trim();
    if (t.isEmpty || _sending) return;
    setState(() => _sending = true);
    final ok = await widget.onSend(t);
    if (!mounted) return;
    setState(() => _sending = false);
    if (ok) _text.clear();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Column(
      children: [
        Expanded(
          child: ListView(
            controller: widget.controller,
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              ?widget.header,
              for (final m in widget.messages)
                TestId(
                  id: '${widget.idPrefix}.message.${m.id}',
                  child: Align(
                    alignment: m.mine ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
                    child: Container(
                      constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * 0.78),
                      margin: const EdgeInsets.only(bottom: NawySpace.s8),
                      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
                      decoration: BoxDecoration(
                        color: m.mine ? c.brandPrimarySubtle : c.bgSurface,
                        borderRadius: BorderRadiusDirectional.only(
                          topStart: const Radius.circular(NawyRadius.lg),
                          topEnd: const Radius.circular(NawyRadius.lg),
                          bottomStart: Radius.circular(m.mine ? NawyRadius.lg : NawyRadius.xs),
                          bottomEnd: Radius.circular(m.mine ? NawyRadius.xs : NawyRadius.lg),
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (!m.mine && widget.theirName != null) Text(widget.theirName!, style: NawyText.bodySmStrong.copyWith(color: c.textBrand)),
                          Text(m.body, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                          if (m.createdAt != null) Text(dateTime(context, m.createdAt!), style: NawyText.caption.copyWith(color: c.textTertiary)),
                        ],
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
        if (widget.enabled)
          Material(
            color: c.bgSurface,
            child: SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.s8, NawySpace.s8),
                child: Row(
                  children: [
                    Expanded(
                      child: TestId(
                        id: '${widget.idPrefix}.input',
                        child: TextField(
                          controller: _text,
                          minLines: 1,
                          maxLines: 4,
                          textInputAction: TextInputAction.send,
                          decoration: InputDecoration(hintText: l10n.messageHint),
                          onSubmitted: (_) => _send(),
                        ),
                      ),
                    ),
                    const SizedBox(width: NawySpace.s8),
                    TestId(
                      id: '${widget.idPrefix}.send',
                      child: IconButton.filled(
                        tooltip: l10n.send,
                        onPressed: _sending ? null : _send,
                        icon: _sending
                            ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                            : Transform.flip(flipX: Directionality.of(context) == TextDirection.rtl, child: const Icon(LucideIcons.sendHorizontal)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// Bottom-sheet confirmation with a destructive action. Returns true on confirm.
Future<bool> confirmDialog(
  BuildContext context, {
  required String title,
  String? body,
  required String confirmLabel,
  String idPrefix = 'confirm',
  bool destructive = true,
}) async {
  final l10n = context.l10n;
  final c = context.colors;
  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: body == null ? null : Text(body),
      actions: [
        TestId(
          id: '$idPrefix.cancel',
          child: TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
        ),
        TestId(
          id: '$idPrefix.confirm',
          child: TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(confirmLabel, style: TextStyle(color: destructive ? c.statusError : c.textBrand)),
          ),
        ),
      ],
    ),
  );
  return ok == true;
}
