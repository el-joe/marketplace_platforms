import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/short_link_repository.dart';

/// Opens a tracked short link (`/r/{code}`, `/s/{token}`, `/n/{token}`,
/// `/c/{token}`): the API records the visit for this session, then the screen
/// is replaced by the product / classified / trip / store it points to.
class ShortLinkScreen extends ConsumerStatefulWidget {
  const ShortLinkScreen({super.key, required this.type, required this.code, this.channel});
  final String type;
  final String code;
  final String? channel;

  @override
  ConsumerState<ShortLinkScreen> createState() => _ShortLinkScreenState();
}

class _ShortLinkScreenState extends ConsumerState<ShortLinkScreen> {
  Object? _error;

  @override
  void initState() {
    super.initState();
    _resolve();
  }

  Future<void> _resolve() async {
    setState(() => _error = null);
    try {
      final target = await ref.read(shortLinkRepositoryProvider).resolve(widget.type, widget.code, channel: widget.channel);
      if (!mounted) return;
      final (location, tab) = target.location;
      final router = GoRouter.of(context);
      if (tab) {
        router.go(location);
      } else {
        // Land on the target with Home underneath, so Back leaves the app's
        // normal stack instead of returning to this blank resolver page.
        router.go(Routes.home);
        router.push(location);
      }
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final error = _error;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: error == null ? null : AppBar(backgroundColor: c.bgSurface),
      body: TestId(
        id: 'shortlink',
        child: error == null
            ? Center(
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: NawySpace.s12),
                  Text(context.l10n.linkOpening, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                ]),
              )
            : ErrorState(error: error, onRetry: _resolve),
      ),
    );
  }
}
