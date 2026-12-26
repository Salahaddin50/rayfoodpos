import 'dart:convert';

import 'package:http/http.dart' as http;

import '../secrets.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({this.language = 'az'});

  String language;
  String? customerToken;

  Uri _uri(String path, [Map<String, String>? query]) {
    final base = Secrets.apiUrl.replaceAll(RegExp(r'/$'), '');
    return Uri.parse('$base/api/$path').replace(queryParameters: query);
  }

  Map<String, String> _headers({bool jsonBody = false}) {
    return {
      'Accept': 'application/json',
      if (jsonBody) 'Content-Type': 'application/json',
      'x-api-key': Secrets.apiKey,
      'x-localization': language,
      if (customerToken != null && customerToken!.isNotEmpty)
        'X-Customer-Session': customerToken!,
    };
  }

  Future<dynamic> get(String path, [Map<String, String>? query]) async {
    final response = await http.get(_uri(path, query), headers: _headers());
    return _decode(response);
  }

  Future<dynamic> post(String path, Map<String, dynamic> body) async {
    final response = await http.post(
      _uri(path),
      headers: _headers(jsonBody: true),
      body: jsonEncode(body),
    );
    return _decode(response);
  }

  dynamic _decode(http.Response response) {
    dynamic payload;
    try {
      payload = response.body.isEmpty ? null : jsonDecode(response.body);
    } catch (_) {
      payload = null;
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return payload;
    }

    final message = _message(payload) ?? 'Request failed (${response.statusCode})';
    throw ApiException(message, statusCode: response.statusCode);
  }

  String? _message(dynamic payload) {
    if (payload is! Map) return null;
    final errors = payload['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
      return first.toString();
    }
    final message = payload['message'];
    if (message is String && message.isNotEmpty) return message;
    return null;
  }
}

List<dynamic> asList(dynamic payload) {
  if (payload is List) return payload;
  if (payload is Map && payload['data'] is List) return payload['data'] as List;
  return const [];
}

Map<String, dynamic> asMap(dynamic payload) {
  if (payload is Map) {
    final map = Map<String, dynamic>.from(payload);
    final data = map['data'];
    if (data is Map) return Map<String, dynamic>.from(data);
    return map;
  }
  return <String, dynamic>{};
}

List<dynamic> asResourceList(dynamic value) {
  if (value is List) return value;
  if (value is Map && value['data'] is List) return value['data'] as List;
  return const [];
}

double asDouble(dynamic value) {
  if (value == null) return 0;
  if (value is num) return value.toDouble();
  return double.tryParse(value.toString().replaceAll(',', '')) ?? 0;
}

int asInt(dynamic value) {
  if (value == null) return 0;
  if (value is int) return value;
  if (value is num) return value.toInt();
  return int.tryParse(value.toString()) ?? 0;
}
