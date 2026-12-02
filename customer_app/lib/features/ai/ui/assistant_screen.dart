import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/ai_repository.dart';
import '../providers/ai_providers.dart';

/// "Nawy AI" chip next to the search field (web: header search bar, M2-35).
/// Hidden while the assistant is off; guests go to sign-in when required.
class AssistantButton extends ConsumerWidget {
  const AssistantButton({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final flag = ref.watch(aiFeaturesProvider).value?.assistant;
    if (flag == null || !flag.enabled) return const SizedBox.shrink();
    final c = context.colors;
    final l10n = context.l10n;
    return TestId(
      id: 'search.assistant',
      child: Tooltip(
        message: l10n.aiAssistantTitle,
        child: Material(
          color: c.brandAccentSubtle,
          shape: const StadiumBorder(),
          child: InkWell(
            customBorder: const StadiumBorder(),
            onTap: () => context.push(flag.available ? Routes.aiAssistant : Routes.login(from: Routes.aiAssistant)),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s6),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Icon(LucideIcons.sparkles, size: NawySize.iconSm, color: c.textPrimary),
                const SizedBox(width: NawySpace.s4),
                Text(l10n.aiAssistantEntry, style: NawyText.labelSm.copyWith(color: c.textPrimary, fontWeight: FontWeight.w700)),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

class _Msg {
  const _Msg.user(this.text)
      : isUser = true,
        reply = null;
  const _Msg.assistant(AssistantReply this.reply)
      : isUser = false,
        text = '';

  final bool isUser;
  final String text;
  final AssistantReply? reply;
}

/// Nawy AI shopping assistant chat (web `ai/assistant` sheet): free text in,
/// short reply + product cards + follow-up chips out. "New chat" deletes the
/// server conversation.
class AssistantScreen extends ConsumerStatefulWidget {
  const AssistantScreen({super.key});

  @override
  ConsumerState<AssistantScreen> createState() => _AssistantScreenState();
}

class _AssistantScreenState extends ConsumerState<AssistantScreen> {
  final _input = TextEditingController();
  final _scroll = ScrollController();
  final _messages = <_Msg>[];
  String? _conversationId;
  bool _busy = false;
  Object? _error;

  @override
  void dispose() {
    _input.dispose();
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _send(String raw) async {
    final text = raw.trim();
    if (text.isEmpty || _busy) return;
    final repo = ref.read(aiRepositoryProvider);
    _input.clear();
    setState(() {
      _messages.add(_Msg.user(text.length > 500 ? text.substring(0, 500) : text));
      _busy = true;
      _error = null;
    });
    _toBottom();
    try {
      final r = await repo.sendAssistantMessage(_messages.last.text, conversationId: _conversationId);
      if (!mounted) return;
      setState(() {
        _conversationId = r.conversationId.isEmpty ? _conversationId : r.conversationId;
        _messages.add(_Msg.assistant(r));
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
      _toBottom();
    }
  }

  Future<void> _newChat() async {
    final id = _conversationId;
    setState(() {
      _messages.clear();
      _conversationId = null;
      _error = null;
    });
    if (id != null) await ref.read(aiRepositoryProvider).deleteConversation(id).catchError((_) {});
  }

  void _toBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) _scroll.animateTo(_scroll.position.maxScrollExtent, duration: const Duration(milliseconds: 250), curve: Curves.easeOut);
    });
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final lastReply = _messages.isNotEmpty && !_messages.last.isUser ? _messages.last.reply : null;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Row(mainAxisSize: MainAxisSize.min, children: [
          Icon(LucideIcons.sparkles, size: NawySize.iconMd, color: c.iconBrand),
          const SizedBox(width: NawySpace.s8),
          Flexible(child: Text(l10n.aiAssistantTitle, overflow: TextOverflow.ellipsis, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
        ]),
        actions: [
          if (_messages.isNotEmpty)
            TestId(
              id: 'ai.assistant.new',
              child: IconButton(tooltip: l10n.aiAssistantNewChat, onPressed: _busy ? null : _newChat, icon: const Icon(LucideIcons.squarePen)),
            ),
        ],
      ),
      body: TestId(
        id: 'ai.assistant.screen',
        child: Column(children: [
          Expanded(
            child: ListView(
              controller: _scroll,
              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
              padding: const EdgeInsets.symmetric(vertical: NawySpace.s16),
              children: [
                _bubble(context, l10n.aiAssistantWelcome, user: false),
                if (_messages.isEmpty) _chips(context, [l10n.aiAssistantStarter1, l10n.aiAssistantStarter2, l10n.aiAssistantStarter3], 'starter'),
                for (final m in _messages) ...m.isUser ? [_bubble(context, m.text, user: true)] : _reply(context, m.reply!),
                if (_busy)
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s8),
                    child: Row(children: [
                      const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                      const SizedBox(width: NawySpace.s8),
                      Text(l10n.aiAssistantThinking, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
                  ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s8),
                    child: TestId(
                      id: 'ai.assistant.error',
                      child: Container(
                        padding: const EdgeInsets.all(NawySpace.s12),
                        decoration: BoxDecoration(color: c.statusErrorSubtle, borderRadius: BorderRadius.circular(NawyRadius.md)),
                        child: Text(apiErrorText(l10n, _error!), style: NawyText.bodyMd.copyWith(color: c.textNegative)),
                      ),
                    ),
                  ),
                if (!_busy && lastReply != null && lastReply.chips.isNotEmpty) _chips(context, lastReply.chips, 'chip'),
              ],
            ),
          ),
          _composer(context),
        ]),
      ),
    );
  }

  List<Widget> _reply(BuildContext context, AssistantReply r) {
    final c = context.colors;
    final l10n = context.l10n;
    return [
      if (r.reply.isNotEmpty) _bubble(context, r.reply, user: false),
      if (r.overBudget)
        Padding(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s8),
          child: Text(l10n.aiAssistantOverBudget, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
        ),
      if (r.items.isNotEmpty)
        Padding(
          padding: const EdgeInsets.only(bottom: NawySpace.s12),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
            child: IntrinsicHeight(
              child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                for (var i = 0; i < r.items.length; i++) ...[
                  if (i > 0) const SizedBox(width: NawySpace.gridGap),
                  SizedBox(
                    width: 160,
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      Expanded(child: ShopProductCard(product: r.items[i].product, layout: ProductCardLayout.rail, width: 160)),
                      if ((r.items[i].reason ?? '').isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: NawySpace.s4),
                          child: Text(r.items[i].reason!, maxLines: 3, overflow: TextOverflow.ellipsis, style: NawyText.caption.copyWith(color: c.textSecondary)),
                        ),
                    ]),
                  ),
                ],
              ]),
            ),
          ),
        ),
      if (r.items.isNotEmpty)
        Padding(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s8),
          child: Text(l10n.aiAssistantDisclaimer, style: NawyText.caption.copyWith(color: c.textTertiary)),
        ),
    ];
  }

  Widget _bubble(BuildContext context, String text, {required bool user}) {
    final c = context.colors;
    return Align(
      alignment: user ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
      child: Container(
        constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * 0.8),
        margin: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s4),
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
        decoration: BoxDecoration(
          color: user ? c.brandPrimary : c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          border: user ? null : Border.all(color: c.borderDefault),
        ),
        child: Text(text, style: NawyText.bodyMd.copyWith(color: user ? c.textOnBrand : c.textPrimary)),
      ),
    );
  }

  Widget _chips(BuildContext context, List<String> items, String id) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s8),
        child: Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
          for (var i = 0; i < items.length; i++) NawyChip(id: 'ai.assistant.$id.$i', label: items[i], onTap: () => _send(items[i])),
        ]),
      );

  Widget _composer(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Container(
      color: c.bgSurface,
      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.s8, NawySpace.s8),
      child: SafeArea(
        top: false,
        child: Row(children: [
          Expanded(
            child: TestId(
              id: 'ai.assistant.input',
              child: TextField(
                controller: _input,
                maxLength: 500,
                minLines: 1,
                maxLines: 4,
                textInputAction: TextInputAction.send,
                onSubmitted: _send,
                decoration: InputDecoration(
                  hintText: l10n.aiAssistantPlaceholder,
                  counterText: '',
                  isDense: true,
                  filled: true,
                  fillColor: c.bgCanvas,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(NawyRadius.lg), borderSide: BorderSide.none),
                ),
              ),
            ),
          ),
          const SizedBox(width: NawySpace.s4),
          NawyIconButton(
            id: 'ai.assistant.send',
            icon: LucideIcons.sendHorizontal,
            tooltip: l10n.aiAssistantSend,
            background: c.brandPrimary,
            foreground: c.textOnBrand,
            onPressed: _busy ? null : () => _send(_input.text),
          ),
        ]),
      ),
    );
  }
}
