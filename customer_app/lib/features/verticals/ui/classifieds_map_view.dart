import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/config/env.dart';
import '../data/vertical_models.dart';

/// Classified ads on a Google map.
///
/// The Maps key comes from the API at runtime (`/api/public/v1/settings` →
/// `google_maps_api_key`). `google_maps_flutter` can't use it: on Android the
/// Maps SDK only reads its key from AndroidManifest.xml at build time. So the
/// map is the Maps JavaScript API in a WebView (webview_flutter is already
/// used for card payments), loaded with the API host as base URL so a
/// referrer-restricted browser key works. Tapping a marker's info window
/// calls [onOpen] with the ad number.
class ClassifiedsMapView extends StatefulWidget {
  const ClassifiedsMapView({super.key, required this.apiKey, required this.pins, required this.language, required this.onOpen});
  final String apiKey;
  final List<ClassifiedPin> pins;
  final String language;
  final ValueChanged<String> onOpen;

  /// The WebView map works on Android/iOS only.
  static bool get supported => !kIsWeb && (defaultTargetPlatform == TargetPlatform.android || defaultTargetPlatform == TargetPlatform.iOS);

  @override
  State<ClassifiedsMapView> createState() => _ClassifiedsMapViewState();
}

class _ClassifiedsMapViewState extends State<ClassifiedsMapView> {
  late final WebViewController _web = WebViewController()
    ..setJavaScriptMode(JavaScriptMode.unrestricted)
    ..addJavaScriptChannel('NawyAds', onMessageReceived: (m) => widget.onOpen(m.message))
    ..setNavigationDelegate(NavigationDelegate(
      // Keep Google's own links (terms, "view on Google Maps") out of the map.
      onNavigationRequest: (req) => req.isMainFrame && !req.url.startsWith(Env.apiBase) && !req.url.startsWith('about:')
          ? NavigationDecision.prevent
          : NavigationDecision.navigate,
    ))
    ..loadHtmlString(_html(), baseUrl: Env.apiBase);

  String _html() {
    final pins = jsonEncode([
      for (final p in widget.pins) {'n': p.number, 't': p.title, 'lat': p.lat, 'lng': p.lng},
    ]);
    final key = Uri.encodeComponent(widget.apiKey);
    final lang = Uri.encodeComponent(widget.language);
    return '''<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">
<style>html,body,#m{height:100%;margin:0;padding:0}.t{font:14px sans-serif;max-width:220px;cursor:pointer;color:#0b57d0}</style></head>
<body><div id="m"></div><script>
var pins=$pins;
function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function init(){
  var map=new google.maps.Map(document.getElementById('m'),{center:{lat:24.45,lng:54.38},zoom:6,disableDefaultUI:true,zoomControl:true,gestureHandling:'greedy'});
  var info=new google.maps.InfoWindow(), bounds=new google.maps.LatLngBounds();
  pins.forEach(function(p){
    var mk=new google.maps.Marker({position:{lat:p.lat,lng:p.lng},map:map,title:p.t});
    bounds.extend(mk.getPosition());
    mk.addListener('click',function(){
      var el=document.createElement('div');el.className='t';el.innerHTML=esc(p.t);
      el.onclick=function(){NawyAds.postMessage(p.n);};
      info.setContent(el);info.open(map,mk);
    });
  });
  if(pins.length>1){map.fitBounds(bounds,40);}else if(pins.length==1){map.setCenter(bounds.getCenter());map.setZoom(13);}
}
</script><script async src="https://maps.googleapis.com/maps/api/js?key=$key&language=$lang&callback=init"></script></body></html>''';
  }

  @override
  Widget build(BuildContext context) => WebViewWidget(
        controller: _web,
        gestureRecognizers: {Factory<OneSequenceGestureRecognizer>(() => EagerGestureRecognizer())},
      );
}
