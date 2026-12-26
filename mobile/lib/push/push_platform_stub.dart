Future<void> showWebNotification({
  required String title,
  required String body,
  required void Function() onTap,
}) async {}

Future<void> playWebNotificationSound(String? url) async {}

void listenForWebNotificationClicks(void Function() onTap) {}

Future<void> cacheWebFirebaseConfig(Map<String, String> config) async {}
