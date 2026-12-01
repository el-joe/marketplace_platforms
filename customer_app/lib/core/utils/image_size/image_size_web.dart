import 'dart:async';
import 'dart:js_interop';

import 'package:web/web.dart' as web;

Future<(int, int)?> loadImageSize(String url) {
  final c = Completer<(int, int)?>();
  final img = web.HTMLImageElement();
  img.onload = ((web.Event _) {
    if (!c.isCompleted) c.complete((img.naturalWidth, img.naturalHeight));
  }).toJS;
  img.onerror = ((web.Event _) {
    if (!c.isCompleted) c.complete(null);
  }).toJS;
  img.src = url;
  return c.future;
}
