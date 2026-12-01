import 'dart:convert';
import 'dart:io';

/// Real production `uae` responses saved in test/fixtures (GETs, 2026-11-26).
Map<String, dynamic> fixture(String name) =>
    (jsonDecode(File('test/fixtures/$name').readAsStringSync()) as Map).cast<String, dynamic>();

/// The envelope's `data`.
Object? fixtureData(String name) => fixture(name)['data'];
