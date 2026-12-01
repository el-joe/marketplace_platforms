import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';

/// In-app splash (ASSETS.md §3.2, Figma 01 `11:3`). Continues the native
/// splash: teal + 112dp mark, then the mark grows to 140dp and moves up while
/// the lockup cross-fades in; loader dots run until the session is restored.
class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key});

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen> with TickerProviderStateMixin {
  late final AnimationController _intro = AnimationController(vsync: this, duration: const Duration(milliseconds: 350));
  late final AnimationController _dots = AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..repeat();

  @override
  void initState() {
    super.initState();
    Future<void>.delayed(const Duration(milliseconds: 150), () {
      if (mounted) _intro.forward();
    });
    // Minimum on-screen time so the hand-off doesn't flash; the router waits
    // for the session restore as well.
    Future<void>.delayed(const Duration(milliseconds: 900), () {
      if (mounted) ref.read(splashDoneProvider.notifier).set();
    });
  }

  @override
  void dispose() {
    _intro.dispose();
    _dots.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final t = CurvedAnimation(parent: _intro, curve: Curves.easeOutCubic);
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: c.bgHeader,
        body: Semantics(
          identifier: 'splash',
          label: context.l10n.appName,
          child: Stack(
            children: [
              Center(
                child: AnimatedBuilder(
                  animation: t,
                  builder: (context, _) {
                    final v = t.value;
                    return Transform.translate(
                      offset: Offset(0, -20 * v),
                      child: SizedBox(
                        width: 140,
                        height: 140,
                        child: Stack(
                          alignment: Alignment.center,
                          children: [
                            Opacity(
                              opacity: 1 - v,
                              child: SvgPicture.asset('assets/brand/logo_mark.svg', width: 112 + 28 * v),
                            ),
                            Opacity(
                              opacity: v,
                              child: SvgPicture.asset('assets/brand/logo_lockup.svg', width: 140),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              ),
              Positioned(
                left: 0,
                right: 0,
                bottom: MediaQuery.paddingOf(context).bottom + 76,
                child: AnimatedBuilder(
                  animation: _dots,
                  builder: (context, _) {
                    final active = (_dots.value * 3).floor() % 3;
                    return Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        for (var i = 0; i < 3; i++)
                          Container(
                            width: 8,
                            height: 8,
                            margin: const EdgeInsets.symmetric(horizontal: 4),
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: i == active ? c.brandAccent : c.textOnBrand.withValues(alpha: 0.5),
                            ),
                          ),
                      ],
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
