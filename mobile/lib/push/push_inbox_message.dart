import 'package:firebase_messaging/firebase_messaging.dart';

class PushInboxMessage {
  const PushInboxMessage({required this.title, required this.body});

  final String title;
  final String body;

  bool get hasContent => title.isNotEmpty || body.isNotEmpty;
}

/// Title/body for the on-device inbox (FCM notification block may be empty in background).
PushInboxMessage parsePushInboxMessage(RemoteMessage message) {
  final notification = message.notification;
  var title = (notification?.title ?? message.data['title']?.toString() ?? '').trim();
  var body = (notification?.body ?? message.data['body'] ?? message.data['description'] ?? '')
      .toString()
      .trim();

  if (title.isEmpty && body.isNotEmpty) {
    title = body.length > 100 ? '${body.substring(0, 97)}...' : body;
  }
  if (body.isEmpty && title.isNotEmpty && title != 'Notification') {
    // Title-only promos still show something in the list body.
    body = title;
  }

  return PushInboxMessage(title: title, body: body);
}