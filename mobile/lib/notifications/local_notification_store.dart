import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';

/// On-device notification inbox (no server database).
class LocalNotificationStore {
  LocalNotificationStore._();

  static final LocalNotificationStore instance = LocalNotificationStore._();

  static const _storageKey = 'customer-inbox-notifications';
  static const _maxItems = 120;

  Future<List<Map<String, dynamic>>> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_storageKey);
    if (raw == null || raw.isEmpty) return [];
    try {
      final parsed = jsonDecode(raw);
      if (parsed is! List) return [];
      final items = parsed
          .whereType<Map>()
          .map((row) => Map<String, dynamic>.from(row))
          .toList();
      items.sort((a, b) => asInt(b['id']).compareTo(asInt(a['id'])));
      return items;
    } catch (_) {
      return [];
    }
  }

  Future<void> append({
    required String title,
    required String description,
    String kind = 'general',
  }) async {
    final trimmedTitle = title.trim();
    final trimmedBody = description.trim();
    if (trimmedTitle.isEmpty && trimmedBody.isEmpty) return;

    final items = await load();
    final id = DateTime.now().millisecondsSinceEpoch;
    items.insert(0, {
      'id': id,
      'title': trimmedTitle.isEmpty ? trimmedBody : trimmedTitle,
      'description': trimmedBody,
      'read': false,
      'kind': kind,
      'created_at': DateTime.now().toIso8601String(),
    });
    while (items.length > _maxItems) {
      items.removeLast();
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_storageKey, jsonEncode(items));
  }

  int unreadCount(Iterable<Map<String, dynamic>> items) {
    return items.where((item) => item['read'] != true).length;
  }

  Future<List<Map<String, dynamic>>> markRead({int? id}) async {
    final items = await load();
    for (final item in items) {
      if (id == null || asInt(item['id']) == id) {
        item['read'] = true;
      }
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_storageKey, jsonEncode(items));
    return load();
  }
}