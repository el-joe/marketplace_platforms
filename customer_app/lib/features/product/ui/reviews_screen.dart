import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/pdp.dart';
import '../data/product_repository.dart';
import 'product_screen.dart';

/// All reviews for a product (`GET /products/{slug}/reviews`, paginated).
class ReviewsScreen extends ConsumerStatefulWidget {
  const ReviewsScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<ReviewsScreen> createState() => _ReviewsScreenState();
}

class _ReviewsScreenState extends ConsumerState<ReviewsScreen> {
  final List<Review> _items = [];
  Map<int, double> _breakdown = const {};
  int _page = 0;
  int _last = 1;
  int _total = 0;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (_loading) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final p = await ref.read(productRepositoryProvider).reviews(widget.slug, page: _page + 1);
      if (!mounted) return;
      setState(() {
        _items.addAll(p.items);
        _page = p.page;
        _last = p.lastPage;
        _total = p.total;
        if (p.breakdown.isNotEmpty) _breakdown = p.breakdown;
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e;
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final avg = _items.isEmpty ? 0.0 : _items.fold<double>(0, (a, r) => a + r.rating) / _items.length;
    Widget body;
    if (_error != null && _items.isEmpty) {
      body = ErrorState(error: _error!, onRetry: _load);
    } else if (_loading && _items.isEmpty) {
      body = const Center(child: CircularProgressIndicator());
    } else if (_items.isEmpty) {
      body = EmptyState(illustration: Illustrations.emptySearch, title: l10n.noReviewsYet, body: l10n.noReviewsBody);
    } else {
      body = NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.extentAfter < 400 && _page < _last && !_loading) _load();
          return false;
        },
        child: ListView.separated(
          padding: const EdgeInsets.all(NawySpace.gutter),
          itemCount: _items.length + 2,
          separatorBuilder: (_, _) => const Divider(height: 32),
          itemBuilder: (context, i) {
            if (i == 0) return RatingBreakdown(average: avg, count: _total, breakdown: _breakdown);
            if (i == _items.length + 1) {
              return _page < _last ? const Center(child: CircularProgressIndicator()) : const SizedBox.shrink();
            }
            return ReviewTile(review: _items[i - 1]);
          },
        ),
      );
    }
    return Scaffold(
      backgroundColor: c.bgSurface,
      appBar: AppBar(
        title: Text(l10n.ratingsReviews, style: NawyText.titleSm),
        leading: BackButton(onPressed: () => context.pop()),
      ),
      body: body,
    );
  }
}
