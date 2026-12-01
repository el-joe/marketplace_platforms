import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/widgets.dart';

Future<(int, int)?> loadImageSize(String url) {
  final c = Completer<(int, int)?>();
  final stream = CachedNetworkImageProvider(url).resolve(ImageConfiguration.empty);
  late final ImageStreamListener l;
  l = ImageStreamListener((info, _) {
    if (!c.isCompleted) c.complete((info.image.width, info.image.height));
    stream.removeListener(l);
  }, onError: (_, _) {
    if (!c.isCompleted) c.complete(null);
    stream.removeListener(l);
  });
  stream.addListener(l);
  return c.future;
}
