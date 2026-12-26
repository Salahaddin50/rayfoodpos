import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';

import '../notifications/local_notification_store.dart';
import 'customer_push.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  WidgetsFlutterBinding.ensureInitialized();
  if (Firebase.apps.isEmpty) {
    try {
      await Firebase.initializeApp();
    } catch (_) {
      await CustomerPush.ensureFirebaseFromStorage();
    }
  }
  final topic = (message.data['topicName'] ?? message.data['topicname'] ?? '').toString();
  final url = (message.data['url'] ?? '').toString();
  if (topic == 'new-order-found' || topic == 'order-polling' || url.startsWith('/admin')) {
    return;
  }
  final title = message.notification?.title ?? message.data['title']?.toString() ?? '';
  final body = message.notification?.body ?? message.data['body']?.toString() ?? '';
  if (title.isNotEmpty || body.isNotEmpty) {
    await LocalNotificationStore.instance.append(
      title: title.isEmpty ? 'Notification' : title,
      description: body,
      kind: 'promo',
    );
  }
  if (kDebugMode) {
    debugPrint('Background promo message ${message.messageId ?? ''}');
  }
}
