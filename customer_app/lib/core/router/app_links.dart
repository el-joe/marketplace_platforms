import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import 'routes.dart';

/// What a server link (`link_url`, `cta_url`, `view_all_url`, typed
/// `link_type` + `link_reference_id`) resolves to inside the app.
sealed class AppLinkTarget {
  const AppLinkTarget();
}

/// An in-app location; [tab] = true means switch tab with `go`, else `push`.
class InternalLink extends AppLinkTarget {
  const InternalLink(this.location, {this.tab = false});
  final String location;
  final bool tab;

  @override
  bool operator ==(Object other) => other is InternalLink && other.location == location && other.tab == tab;
  @override
  int get hashCode => Object.hash(location, tab);
  @override
  String toString() => 'InternalLink($location, tab: $tab)';
}

class ExternalLink extends AppLinkTarget {
  const ExternalLink(this.uri);
  final Uri uri;
  @override
  bool operator ==(Object other) => other is ExternalLink && other.uri == uri;
  @override
  int get hashCode => uri.hashCode;
}

/// Server links are **web paths** (API_CONTRACT §2.1). Pure mapping, unit-tested.
abstract final class AppLinks {
  static const _ownHosts = {'nawyweb.com', 'www.nawyweb.com', 'api.nawyweb.com'};

  /// Resolves a typed link first (`link_type` product|category|brand|url),
  /// then the raw [url]. Returns null when there is nothing to open.
  static AppLinkTarget? resolve(String? url, {String? linkType, String? referenceId}) {
    final ref = referenceId?.trim();
    if (linkType != null && ref != null && ref.isNotEmpty) {
      switch (linkType) {
        case 'product':
        case 'listing':
          return InternalLink(Routes.product(ref));
        case 'category':
          return InternalLink(Routes.listing(category: ref));
        case 'brand':
          return InternalLink(Routes.listing(brand: ref));
      }
    }
    final raw = url?.trim();
    if (raw == null || raw.isEmpty || raw == '#') return null;
    var uri = Uri.tryParse(raw);
    if (uri == null) return null;
    if (uri.hasScheme) {
      if (uri.scheme != 'http' && uri.scheme != 'https') return ExternalLink(uri);
      if (!_ownHosts.contains(uri.host)) return ExternalLink(uri);
      uri = Uri(path: uri.path, query: uri.query.isEmpty ? null : uri.query);
    }
    var segs = uri.pathSegments.where((s) => s.isNotEmpty).toList();
    // Drop a leading locale or site prefix: /en/..., /ar/..., /uae/...
    const prefixes = {'en', 'ar', 'uae', 'egy', 'ksa', 'kwt', 'omn'};
    while (segs.isNotEmpty && prefixes.contains(segs.first.toLowerCase())) {
      segs = segs.sublist(1);
    }
    if (segs.isEmpty) return const InternalLink(Routes.home, tab: true);
    final first = segs.first.toLowerCase();
    final rest = segs.length > 1 ? segs[1] : null;
    final q = uri.queryParameters;
    switch (first) {
      case 'products':
      case 'product':
      case 'p':
      case 'l':
        if (rest != null) return InternalLink(Routes.product(rest));
        return InternalLink(Routes.listing(category: q['category'], q: q['q'], brand: q['brand']));
      case 'search':
        return InternalLink(Routes.listing(q: q['q'] ?? q['query'] ?? ''));
      case 'browse':
        if (segs.length >= 3) {
          final type = segs[1];
          final id = segs[2];
          if (type == 'product') return InternalLink(Routes.listing(category: id));
          if (type == 'classified') return InternalLink(Routes.classifiedSection(id));
          if (type == 'travel') return const InternalLink(Routes.travel);
        }
        return null;
      // WP4: tracked short links (web pages r/[code], s/[token], n/[token], c/[token]).
      // The API records the visit for this session, then the app opens the target.
      case 'r':
      case 's':
      case 'n':
      case 'c':
        return rest == null ? const InternalLink(Routes.home, tab: true) : InternalLink(Routes.shortLink(first, rest, channel: q['c']));
      case 'category':
      case 'categories':
        if (rest == null) {
          // Web `/category?scope=&sort=` = Categories tab on that section.
          final scoped = q['scope'] != null || q['sort'] != null;
          return InternalLink(scoped ? Routes.categoriesWith(scope: q['scope'], sort: q['sort']) : Routes.categories, tab: true);
        }
        return InternalLink(Routes.listing(category: rest));
      case 'campaigns':
      case 'campaign':
        // Campaign landing (PROMO-ENGINE §9), not a category listing.
        return rest == null ? const InternalLink(Routes.deals, tab: true) : InternalLink(Routes.campaign(rest));
      case 'nawy-options':
        return const InternalLink(Routes.nawyOptions);
      case 'brands':
      case 'brand':
        return rest == null ? null : InternalLink(Routes.listing(brand: rest));
      case 'deals':
        return const InternalLink(Routes.deals, tab: true);
      case 'cart':
        return const InternalLink(Routes.cart, tab: true);
      case 'classified':
      case 'classifieds':
        if (rest == null) return const InternalLink(Routes.classifieds);
        // Web ad page: /classified/find/{slug}.
        if (rest == 'find') return segs.length >= 3 ? InternalLink(Routes.classified(segs[2])) : const InternalLink(Routes.classifieds);
        return InternalLink(Routes.classifiedSection(rest));
      case 'travel':
        return rest == null ? const InternalLink(Routes.travel) : InternalLink(Routes.travelPackage(rest));
      case 'flights':
        // Web trip page: /flights/packages/{slug}.
        return rest == 'packages' && segs.length >= 3 ? InternalLink(Routes.travelPackage(segs[2])) : const InternalLink(Routes.travel);
      case 'marketers':
      case 'marketer':
        return rest == null ? const InternalLink(Routes.marketers) : InternalLink(Routes.marketer(rest));
      case 'special-requests':
        if (rest == 'create') return const InternalLink(Routes.specialRequestNew);
        return rest == null ? const InternalLink(Routes.specialRequests) : InternalLink(Routes.specialRequest(rest));
      case 'live':
      case 'live-streams':
        return rest == null ? const InternalLink(Routes.live) : InternalLink(Routes.liveStream(rest));
      case 'gift-cards':
        return const InternalLink(Routes.giftCardStore);
      case 'vendors':
      case 'sellers':
      case 'seller':
      case 'store':
        return rest == null ? null : InternalLink(Routes.vendor(rest));
      case 'pages':
        return rest == null ? null : InternalLink(Routes.staticPage(rest));
      default:
        // Bare `/{slug}` = category (or custom page) listing.
        return InternalLink(Routes.listing(category: segs.first));
    }
  }

  /// Incoming OS deep link / app link (`https://nawyweb.com/...`) whose path is
  /// not an app route: the in-app location for the matching web page, or null.
  /// Called by the router's redirect only for unmatched locations.
  static String? incoming(Uri uri) {
    final path = Uri(path: uri.path, query: uri.query.isEmpty ? null : uri.query).toString();
    return switch (resolve(path)) {
      InternalLink(:final location) when location != path => location,
      _ => null,
    };
  }

  /// Resolves and navigates. Returns false when the link was empty.
  static bool open(BuildContext context, String? url, {String? linkType, String? referenceId}) {
    final target = resolve(url, linkType: linkType, referenceId: referenceId);
    switch (target) {
      case null:
        return false;
      case InternalLink(:final location, :final tab):
        tab ? context.go(location) : context.push(location);
        return true;
      case ExternalLink(:final uri):
        launchUrl(uri, mode: LaunchMode.externalApplication).ignore();
        return true;
    }
  }
}
