import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:video_player/video_player.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../../home/ui/home_header.dart';
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'vertical_widgets.dart';

String _when(BuildContext context, LiveStreamItem s) {
  final l10n = context.l10n;
  return switch (s.status) {
    StreamStatus.live => l10n.lvStarted(agoLabel(context, s.startedAt ?? s.scheduledAt)),
    StreamStatus.scheduled => l10n.lvStartsAt(fullDay(context, s.scheduledAt)),
    _ => fullDay(context, s.endedAt ?? s.startedAt ?? s.scheduledAt),
  };
}

class _ViewersPill extends StatelessWidget {
  const _ViewersPill(this.count);
  final int count;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
    decoration: BoxDecoration(color: Colors.black87, borderRadius: BorderRadius.circular(NawyRadius.xs)),
    child: Row(mainAxisSize: MainAxisSize.min, children: [
      const Icon(LucideIcons.eye, size: 12, color: Colors.white),
      const SizedBox(width: 4),
      Text(Money.compactCount(count), style: NawyText.micro.copyWith(color: Colors.white)),
    ]),
  );
}

// ───────────────────────── List (Figma 20 `23:4705`) ─────────────────────────

class LiveScreen extends ConsumerStatefulWidget {
  const LiveScreen({super.key});

  @override
  ConsumerState<LiveScreen> createState() => _LiveScreenState();
}

class _LiveScreenState extends ConsumerState<LiveScreen> {
  final _q = TextEditingController();

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(streamsProvider);
    final q = _q.text.trim().toLowerCase();
    final all = (v.value ?? const <LiveStreamItem>[])
        .where((s) => q.isEmpty || [s.title.en, s.title.ar].any((t) => t != null && t.toLowerCase().contains(q)))
        .toList();
    final live = all.where((s) => s.status == StreamStatus.live).toList();
    final rest = all.where((s) => s.status != StreamStatus.live).toList()
      ..sort((a, b) {
        // Upcoming first (soonest), then replays/ended (newest).
        if (a.status == StreamStatus.scheduled && b.status != StreamStatus.scheduled) return -1;
        if (b.status == StreamStatus.scheduled && a.status != StreamStatus.scheduled) return 1;
        final da = a.scheduledAt ?? a.startedAt ?? DateTime(2000);
        final db = b.scheduledAt ?? b.startedAt ?? DateTime(2000);
        return a.status == StreamStatus.scheduled ? da.compareTo(db) : db.compareTo(da);
      });

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () async => ref.invalidate(streamsProvider),
        child: ListView(padding: EdgeInsets.zero, children: [
          VerticalHeader(service: HomeService.live, hint: l10n.lvSearchHint, controller: _q, onChanged: (_) => setState(() {}), idPrefix: 'live'),
          if (v.hasError && !v.hasValue)
            ErrorState(error: v.error!, onRetry: () => ref.invalidate(streamsProvider))
          else if (!v.hasValue)
            const Padding(padding: EdgeInsets.all(16), child: Skeleton(type: SkeletonType.banner))
          else if (all.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 32),
              child: TestId(id: 'live.empty', child: EmptyState(illustration: Illustrations.tileLive, title: l10n.lvEmpty, body: l10n.lvEmptyBody)),
            )
          else ...[
            if (live.isNotEmpty) ...[
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                child: Text(l10n.lvLiveNow, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
              ),
              for (final s in live) Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 12), child: _LiveCard(s: s)),
            ],
            if (rest.isNotEmpty) ...[
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
                child: Text(l10n.lvUpcoming, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
              ),
              for (final s in rest) Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 8), child: _StreamRow(s: s)),
            ],
            const SizedBox(height: 24),
          ],
        ]),
      ),
    );
  }
}

class _LiveCard extends StatelessWidget {
  const _LiveCard({required this.s});
  final LiveStreamItem s;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return TestId(
      id: 'live.stream.${s.id}',
      child: Material(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => context.push(Routes.liveStream(s.id)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Stack(children: [
              NawyNetworkImage(url: s.thumbnail, fit: BoxFit.cover, height: 200, width: double.infinity),
              PositionedDirectional(
                top: 12,
                start: 12,
                child: Row(children: [const LiveBadge(), const SizedBox(width: 6), _ViewersPill(s.viewers)]),
              ),
              if (s.isAudio) PositionedDirectional(bottom: 12, end: 12, child: NawyTag(label: l10n.lvAudio, background: Colors.black54, foreground: Colors.white)),
            ]),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(context.tr(s.title), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyLg.copyWith(color: c.textPrimary)),
                Text('${_when(context, s)} · ${l10n.lvLikes(s.likes)}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              ]),
            ),
          ]),
        ),
      ),
    );
  }
}

class _StreamRow extends StatelessWidget {
  const _StreamRow({required this.s});
  final LiveStreamItem s;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final (label, bg) = switch (s.status) {
      StreamStatus.scheduled => (l10n.lvScheduled, c.brandAccentSubtle),
      _ when s.source == 'recorded' => (l10n.lvReplay, c.brandPrimarySubtle),
      _ => (l10n.lvEnded, c.bgSurfaceAlt),
    };
    return TestId(
      id: 'live.stream.${s.id}',
      child: Material(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => context.push(Routes.liveStream(s.id)),
          child: Padding(
            padding: const EdgeInsets.all(8),
            child: Row(children: [
              ClipRRect(borderRadius: BorderRadius.circular(NawyRadius.md), child: NawyNetworkImage(url: s.thumbnail, width: 120, height: 76, fit: BoxFit.cover)),
              const SizedBox(width: 12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  NawyTag(label: label, background: bg, foreground: c.textPrimary),
                  const SizedBox(height: 4),
                  Text(context.tr(s.title), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                  Text(_when(context, s), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
            ]),
          ),
        ),
      ),
    );
  }
}

// ───────────────────────── Player (Figma 20b `23:4830`) ─────────────────────────

/// Plays a recorded channel / replay (HLS, MP4 or audio) with `video_player`.
/// WebRTC live sources and streams without a URL show a clean fallback.
/// Shop-the-stream has no API (G7), so no product sheet is shown.
class LivePlayerScreen extends ConsumerWidget {
  const LivePlayerScreen({super.key, required this.id});
  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final v = ref.watch(streamProvider(id));
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: Colors.black,
        body: v.when(
          data: (s) => _Player(key: ValueKey(s.playbackUrl), s: s),
          loading: () => const Center(child: CircularProgressIndicator(color: Colors.white)),
          error: (e, _) => _Overlay(
            title: null,
            child: ErrorState(error: e, onRetry: () => ref.invalidate(streamProvider(id))),
          ),
        ),
      ),
    );
  }
}

class _Overlay extends StatelessWidget {
  const _Overlay({required this.title, required this.child, this.s});
  final String? title;
  final Widget child;
  final LiveStreamItem? s;

  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.paddingOf(context).top;
    return Stack(children: [
      Positioned.fill(child: child),
      PositionedDirectional(
        top: top + 8,
        start: 16,
        end: 16,
        child: Row(children: [
          if (title != null)
            Expanded(
              child: Text(title!, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: Colors.white, shadows: const [Shadow(blurRadius: 4)])),
            )
          else
            const Spacer(),
          if (s?.status == StreamStatus.live) ...[const LiveBadge(), const SizedBox(width: 6)],
          if (s != null) ...[_ViewersPill(s!.viewers), const SizedBox(width: 8)],
          NawyIconButton(
            id: 'live.player.close',
            icon: LucideIcons.x,
            tooltip: context.l10n.close,
            background: Colors.black87,
            foreground: Colors.white,
            onPressed: () => verticalBack(context),
          ),
        ]),
      ),
    ]);
  }
}

class _Player extends StatefulWidget {
  const _Player({super.key, required this.s});
  final LiveStreamItem s;

  @override
  State<_Player> createState() => _PlayerState();
}

class _PlayerState extends State<_Player> {
  VideoPlayerController? _ctrl;
  bool _failed = false;
  Timer? _hideTimer;
  bool _controls = true;

  LiveStreamItem get s => widget.s;

  @override
  void initState() {
    super.initState();
    if (s.canPlay && s.status != StreamStatus.scheduled) _init();
  }

  Future<void> _init() async {
    final url = s.playbackUrl!;
    final ctrl = VideoPlayerController.networkUrl(
      Uri.parse(url),
      formatHint: url.contains('.m3u8') ? VideoFormat.hls : null,
    );
    _ctrl = ctrl;
    try {
      await ctrl.initialize();
      if (!mounted) return;
      final live = s.status == StreamStatus.live;
      await ctrl.setLooping(live);
      // Synced channel: join where the broadcast is now (the file loops).
      final len = ctrl.value.duration.inSeconds;
      if (live && s.offsetSeconds > 0 && len > 0) await ctrl.seekTo(Duration(seconds: s.offsetSeconds % len));
      await ctrl.play();
      _scheduleHide();
      setState(() {});
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  void _scheduleHide() {
    _hideTimer?.cancel();
    _hideTimer = Timer(const Duration(seconds: 3), () {
      if (mounted) setState(() => _controls = false);
    });
  }

  @override
  void dispose() {
    _hideTimer?.cancel();
    _ctrl?.dispose();
    super.dispose();
  }

  Widget _fallback(String message, {bool retry = false}) {
    return Stack(fit: StackFit.expand, children: [
      if (s.thumbnail != null) Opacity(opacity: 0.35, child: NawyNetworkImage(url: s.thumbnail, fit: BoxFit.cover)),
      Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(LucideIcons.videoOff, color: Colors.white70, size: 40),
            const SizedBox(height: 12),
            TestId(id: 'live.player.fallback', child: Text(message, textAlign: TextAlign.center, style: NawyText.bodyLg.copyWith(color: Colors.white))),
            if (retry) ...[
              const SizedBox(height: 12),
              NawyButton(
                id: 'live.player.retry',
                label: context.l10n.retry,
                style: NawyButtonStyle.accent,
                size: NawyButtonSize.medium,
                onPressed: () {
                  setState(() => _failed = false);
                  _ctrl?.dispose();
                  _ctrl = null;
                  _init();
                },
              ),
            ],
          ]),
        ),
      ),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final ctrl = _ctrl;
    Widget body;
    if (s.status == StreamStatus.scheduled) {
      body = _fallback('${l10n.lvNotStarted}\n${l10n.lvStartsAt(fullDay(context, s.scheduledAt))}');
    } else if (!s.canPlay) {
      body = _fallback(s.status == StreamStatus.live ? l10n.lvNotPlayable : l10n.lvEndedNoReplay);
    } else if (_failed) {
      body = _fallback(l10n.lvPlaybackError, retry: true);
    } else if (ctrl == null || !ctrl.value.isInitialized) {
      body = Stack(fit: StackFit.expand, children: [
        if (s.thumbnail != null) Opacity(opacity: 0.5, child: NawyNetworkImage(url: s.thumbnail, fit: BoxFit.cover)),
        const Center(child: CircularProgressIndicator(color: Colors.white)),
      ]);
    } else {
      final media = s.isAudio
          ? Stack(fit: StackFit.expand, children: [
              if (s.thumbnail != null) NawyNetworkImage(url: s.thumbnail, fit: BoxFit.cover),
              Center(child: Icon(LucideIcons.audioLines, size: 64, color: c.brandAccent)),
            ])
          : Center(child: AspectRatio(aspectRatio: ctrl.value.aspectRatio == 0 ? 16 / 9 : ctrl.value.aspectRatio, child: VideoPlayer(ctrl)));
      body = GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () {
          setState(() => _controls = !_controls);
          if (_controls) _scheduleHide();
        },
        child: Stack(fit: StackFit.expand, children: [
          TestId(id: 'live.player.video', child: media),
          AnimatedOpacity(
            opacity: _controls ? 1 : 0,
            duration: const Duration(milliseconds: 200),
            child: Center(
              child: ValueListenableBuilder<VideoPlayerValue>(
                valueListenable: ctrl,
                builder: (_, val, _) => NawyIconButton(
                  id: 'live.player.toggle',
                  size: 64,
                  iconSize: 32,
                  icon: val.isPlaying ? LucideIcons.pause : LucideIcons.play,
                  tooltip: val.isPlaying ? l10n.lvPause : l10n.lvPlay,
                  background: Colors.black54,
                  foreground: Colors.white,
                  onPressed: () {
                    val.isPlaying ? ctrl.pause() : ctrl.play();
                    _scheduleHide();
                  },
                ),
              ),
            ),
          ),
          if (s.status != StreamStatus.live)
            Positioned(
              left: 16,
              right: 16,
              bottom: MediaQuery.paddingOf(context).bottom + 16,
              child: VideoProgressIndicator(ctrl, allowScrubbing: true, colors: VideoProgressColors(playedColor: c.brandAccent)),
            ),
        ]),
      );
    }

    return _Overlay(
      title: context.tr(s.title),
      s: s,
      child: Stack(fit: StackFit.expand, children: [
        body,
        if (s.comments.isNotEmpty)
          PositionedDirectional(
            start: 16,
            end: 80,
            bottom: MediaQuery.paddingOf(context).bottom + 48,
            child: IgnorePointer(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                for (final (author, body) in s.comments.take(3).toList().reversed)
                  Container(
                    margin: const EdgeInsets.only(top: 6),
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(NawyRadius.full)),
                    child: Text.rich(TextSpan(children: [
                      TextSpan(text: '$author  ', style: NawyText.bodySmStrong.copyWith(color: c.brandAccent)),
                      TextSpan(text: body, style: NawyText.bodySm.copyWith(color: Colors.white)),
                    ])),
                  ),
              ]),
            ),
          ),
      ]),
    );
  }
}
