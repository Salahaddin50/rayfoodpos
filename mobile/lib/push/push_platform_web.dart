// ignore_for_file: avoid_web_libraries_in_flutter, deprecated_member_use

import 'dart:html' as html;

Future<void> showWebNotification({
  required String title,
  required String body,
  required void Function() onTap,
}) async {
  if (html.Notification.supported && html.Notification.permission == 'granted') {
    final notification = html.Notification(
      title,
      body: body,
      icon: 'icons/Icon-192.png',
    );
    notification.onClick.listen((_) {
      notification.close();
      onTap();
    });
  }
}

Future<void> playWebNotificationSound(String? url) async {
  final sources = <String>[
    'audio/notification.mp3',
    if (url != null && url.isNotEmpty) url,
  ];
  for (final source in sources) {
    try {
      final audio = html.AudioElement(source);
      await audio.play();
      return;
    } catch (_) {}
  }
}

void listenForWebNotificationClicks(void Function() onTap) {
  html.window.navigator.serviceWorker?.onMessage.listen((event) {
    final data = event.data;
    if (data is Map && data['type'] == 'OPEN_NOTIFICATIONS') {
      onTap();
    }
  });
}

Future<void> cacheWebFirebaseConfig(Map<String, String> config) async {
  final worker = html.window.navigator.serviceWorker;
  if (worker == null) return;
  try {
    final registration = await worker.register('firebase-messaging-sw.js');
    final payload = {'type': 'FIREBASE_CONFIG', 'config': config};
    registration.active?.postMessage(payload);
    registration.waiting?.postMessage(payload);
    registration.installing?.postMessage(payload);
    worker.controller?.postMessage(payload);
  } catch (_) {}
}
