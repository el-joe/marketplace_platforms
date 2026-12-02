import 'package:dio/dio.dart';

import '../i18n/locale_controller.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors});

  final String message;
  final int? statusCode;
  final Map<String, dynamic>? errors;

  /// First validation message, else [message].
  String get firstError {
    final e = errors;
    if (e != null) {
      for (final v in e.values) {
        if (v is List && v.isNotEmpty) return '${v.first}';
        if (v is String) return v;
      }
    }
    return message;
  }

  factory ApiException.from(Object error) {
    if (error is ApiException) return error;
    final strings = AppLanguage.strings;
    if (error is! DioException) return ApiException(strings.errorGeneric);
    final data = error.response?.data;
    var message = strings.errorGeneric;
    Map<String, dynamic>? errors;
    if (data is Map) {
      message = (data['message'] as String?) ?? message;
      final raw = data['errors'];
      if (raw is Map) errors = Map<String, dynamic>.from(raw);
    } else if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.sendTimeout) {
      message = strings.errorTimeout;
    } else if (error.type == DioExceptionType.connectionError) {
      message = strings.errorNetwork;
    }
    return ApiException(message, statusCode: error.response?.statusCode, errors: errors);
  }

  @override
  String toString() => message;
}

/// User-facing message for any error thrown by a repository.
String errorMessage(Object error) => ApiException.from(error).message;
