import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';
import '../notifications/local_notification_store.dart';
import 'push_inbox_message.dart';
import 'push_platform.dart';

const _optionsKey = 'fcm-firebase-options';
const _tokenKey = 'customer-push-token';
const _channelId = 'customer_promo';
const _channelName = 'Promo notifications';

class CustomerPush {
  CustomerPush._();

  static final CustomerPush instance = CustomerPush._();

  final FlutterLocalNotificationsPlugin _local = FlutterLocalNotificationsPlugin();

  ApiClient? _api;
  Map<String, dynamic> _setting = {};
  bool Function()? _isSignedIn;
  String Function()? _whatsapp;
  int? Function()? _branchId;
  Future<void> Function()? _onPromo;
  void Function()? _onOpenInbox;

  bool _started = false;
  bool _localReady = false;
  bool registered = false;
  bool needsEnable = false;
  String? lastError;

  /// Native app can receive promo push without customer sign-in; Flutter web matches PWA (sign-in required).
  bool get _allowsGuestRegistration => !kIsWeb;

  static Future<void> ensureFirebaseFromStorage() async {
    if (Firebase.apps.isNotEmpty) return;
    if (!kIsWeb) {
      try {
        await Firebase.initializeApp();
        return;
      } catch (_) {}
    }
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_optionsKey);
    if (raw == null) return;
    final parsed = jsonDecode(raw);
    if (parsed is! Map) return;
    final options = optionsFromMap(Map<String, dynamic>.from(parsed));
    if (options == null) return;
    await Firebase.initializeApp(options: options);
  }

  static FirebaseOptions? optionsFromSetting(Map<String, dynamic> setting) {
    return optionsFromMap({
      'apiKey': setting['notification_fcm_api_key'],
      'authDomain': setting['notification_fcm_auth_domain'],
      'projectId': setting['notification_fcm_project_id'],
      'storageBucket': setting['notification_fcm_storage_bucket'],
      'messagingSenderId': setting['notification_fcm_messaging_sender_id'],
      'appId': setting['notification_fcm_app_id'],
      'measurementId': setting['notification_fcm_measurement_id'],
    });
  }

  static FirebaseOptions? optionsFromMap(Map<String, dynamic> raw) {
    final apiKey = raw['apiKey']?.toString() ?? '';
    final appId = raw['appId']?.toString() ?? '';
    final projectId = raw['projectId']?.toString() ?? '';
    final senderFromAppId = appId.contains(':') ? appId.split(':')[1] : '';
    final senderId = senderFromAppId.isNotEmpty
        ? senderFromAppId
        : (raw['messagingSenderId']?.toString() ?? '');
    if (apiKey.isEmpty || appId.isEmpty || projectId.isEmpty || senderId.isEmpty) {
      return null;
    }
    return FirebaseOptions(
      apiKey: apiKey,
      appId: appId,
      messagingSenderId: senderId,
      projectId: projectId,
      authDomain: raw['authDomain']?.toString(),
      storageBucket: raw['storageBucket']?.toString(),
      measurementId: raw['measurementId']?.toString(),
    );
  }

  void attach({
    required ApiClient api,
    required bool Function() isSignedIn,
    required String Function() whatsapp,
    required int? Function() branchId,
    required Future<void> Function() onPromo,
    required void Function() onOpenInbox,
  }) {
    _api = api;
    _isSignedIn = isSignedIn;
    _whatsapp = whatsapp;
    _branchId = branchId;
    _onPromo = onPromo;
    _onOpenInbox = onOpenInbox;
  }

  Future<void> configure(Map<String, dynamic> setting) async {
    _setting = setting;
    final options = optionsFromSetting(setting);
    if (options == null) {
      lastError = 'Firebase settings missing in admin Notification settings';
      needsEnable = false;
      return;
    }
    try {
      await _saveOptions(options);
      if (Firebase.apps.isEmpty) {
        if (!kIsWeb) {
          try {
            await Firebase.initializeApp();
          } catch (_) {
            await Firebase.initializeApp(options: options);
          }
        } else {
          await Firebase.initializeApp(options: options);
        }
      }
      await _ensureLocalNotifications();
      if (kIsWeb) {
        listenForWebNotificationClicks(_openInbox);
        await cacheWebFirebaseConfig({
          'apiKey': options.apiKey,
          'authDomain': options.authDomain ?? '',
          'projectId': options.projectId,
          'storageBucket': options.storageBucket ?? '',
          'messagingSenderId': options.messagingSenderId,
          'appId': options.appId,
          'measurementId': options.measurementId ?? '',
        });
      }
      if (!_started) {
        _started = true;
        FirebaseMessaging.onMessage.listen(_onForeground);
        FirebaseMessaging.onMessageOpenedApp.listen((message) async {
          await _persistRemoteMessage(message);
          _openInbox();
        });
        // Keep onTokenRefresh(): the existing admin send path targets FCM
        // registration tokens, not Firebase Installation IDs from onRegistered.
        // ignore: deprecated_member_use
        FirebaseMessaging.instance.onTokenRefresh.listen((token) {
          _registerToken(token);
        });
        final initial = await FirebaseMessaging.instance.getInitialMessage();
        if (initial != null) {
          await _persistRemoteMessage(initial);
          _openInbox();
        }
      }
      await refreshEnableState();
    } catch (error) {
      lastError = error.toString();
    }
  }

  Future<void> registerIfReady({bool forcePermission = false}) async {
    if (_isSignedIn?.call() != true && !_allowsGuestRegistration) {
      registered = false;
      needsEnable = false;
      return;
    }
    if (optionsFromSetting(_setting) == null) {
      await refreshEnableState();
      return;
    }
    try {
      if (Firebase.apps.isEmpty) {
        await configure(_setting);
      }
      final supported = await FirebaseMessaging.instance.isSupported();
      if (!supported) {
        lastError = 'Firebase messaging not supported on this device';
        await refreshEnableState();
        return;
      }

      var settings = await FirebaseMessaging.instance.getNotificationSettings();
      if (settings.authorizationStatus == AuthorizationStatus.denied && !forcePermission) {
        await refreshEnableState();
        return;
      }
      if (forcePermission || settings.authorizationStatus == AuthorizationStatus.notDetermined) {
        if (!forcePermission && settings.authorizationStatus == AuthorizationStatus.notDetermined) {
          await refreshEnableState();
          return;
        }
        settings = await FirebaseMessaging.instance.requestPermission();
        if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
          await _local
              .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
              ?.requestNotificationsPermission();
        }
      }
      if (settings.authorizationStatus != AuthorizationStatus.authorized &&
          settings.authorizationStatus != AuthorizationStatus.provisional) {
        await refreshEnableState();
        return;
      }

      if (!kIsWeb && defaultTargetPlatform == TargetPlatform.iOS) {
        await FirebaseMessaging.instance.setForegroundNotificationPresentationOptions(
          alert: true,
          badge: true,
          sound: true,
        );
      }

      final vapid = (_setting['notification_fcm_public_vapid_key']?.toString() ?? '').replaceAll(RegExp(r'\s+'), '');
      // Keep getToken(): the existing admin send path targets FCM registration
      // tokens, not the newer Firebase Installation IDs from register().
      // ignore: deprecated_member_use
      final token = await FirebaseMessaging.instance.getToken(
        vapidKey: kIsWeb ? vapid : null,
        serviceWorkerScriptPath: kIsWeb ? 'firebase-messaging-sw.js' : null,
      );
      if (token == null || token.length < 20) {
        lastError = 'Firebase returned no token';
        await refreshEnableState();
        return;
      }
      await _registerToken(token);
    } catch (error) {
      lastError = error.toString();
      registered = false;
    }
    await refreshEnableState();
  }

  Future<void> refreshEnableState() async {
    if (_isSignedIn?.call() != true && !_allowsGuestRegistration) {
      needsEnable = false;
      return;
    }
    try {
      if (Firebase.apps.isEmpty) {
        needsEnable = optionsFromSetting(_setting) != null;
        return;
      }
      final settings = await FirebaseMessaging.instance.getNotificationSettings();
      needsEnable = !registered ||
          (settings.authorizationStatus != AuthorizationStatus.authorized &&
              settings.authorizationStatus != AuthorizationStatus.provisional);
    } catch (_) {
      needsEnable = !registered;
    }
  }

  Future<void> _registerToken(String token) async {
    if (_api == null) return;
    if (_isSignedIn?.call() != true && !_allowsGuestRegistration) return;
    final signedIn = _isSignedIn?.call() == true;
    await _api!.post('frontend/customer-device-token', {
      'token': token,
      'branch_id': _branchId?.call(),
      if (signedIn) 'whatsapp': _whatsapp?.call(),
      'platform': _platformName(),
    });
    registered = true;
    lastError = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
  }

  Future<void> _saveToInbox({
    required String title,
    required String body,
    String kind = 'general',
  }) async {
    await LocalNotificationStore.instance.append(title: title, description: body, kind: kind);
    await _onPromo?.call();
  }

  Future<void> notifyOrderUpdate({required String title, required String body}) async {
    await _saveToInbox(title: title, body: body, kind: 'order');
    if (kIsWeb) {
      await showWebNotification(title: title, body: body, onTap: _openInbox);
      await playWebNotificationSound(_setting['notification_audio']?.toString());
      return;
    }
    await _ensureLocalNotifications();
    await _local.show(
      id: DateTime.now().millisecondsSinceEpoch.remainder(100000),
      title: title,
      body: body,
      notificationDetails: NotificationDetails(
        android: AndroidNotificationDetails(
          _channelId,
          _channelName,
          channelDescription: 'Promo and push notifications from Rayyan\'s Corner',
          importance: Importance.high,
          priority: Priority.high,
          playSound: true,
          sound: const RawResourceAndroidNotificationSound('notification'),
          icon: '@mipmap/ic_launcher',
        ),
        iOS: const DarwinNotificationDetails(presentAlert: true, presentSound: true, presentBadge: true),
      ),
    );
  }

  Future<void> _persistRemoteMessage(RemoteMessage message) async {
    if (_isStaffAlert(message)) return;
    final parsed = parsePushInboxMessage(message);
    if (!parsed.hasContent) return;
    await _saveToInbox(title: parsed.title, body: parsed.body, kind: 'promo');
  }

  Future<void> _onForeground(RemoteMessage message) async {
    if (_isStaffAlert(message)) return;
    final parsed = parsePushInboxMessage(message);
    if (!parsed.hasContent) return;
    final title = parsed.title.isNotEmpty ? parsed.title : 'Rayyan\'s Corner';
    final body = parsed.body;
    await _saveToInbox(title: title, body: body, kind: 'promo');
    if (kIsWeb) {
      await showWebNotification(title: title, body: body, onTap: _openInbox);
      await playWebNotificationSound(_setting['notification_audio']?.toString());
    } else {
      await _ensureLocalNotifications();
      await _local.show(
        id: DateTime.now().millisecondsSinceEpoch.remainder(100000),
        title: title,
        body: body,
        notificationDetails: NotificationDetails(
          android: AndroidNotificationDetails(
            _channelId,
            _channelName,
            channelDescription: 'Promo and push notifications from Rayyan\'s Corner',
            importance: Importance.high,
            priority: Priority.high,
            playSound: true,
            sound: const RawResourceAndroidNotificationSound('notification'),
            icon: '@mipmap/ic_launcher',
          ),
          iOS: const DarwinNotificationDetails(presentAlert: true, presentSound: true, presentBadge: true),
        ),
        payload: 'notifications',
      );
    }
  }

  Future<void> _ensureLocalNotifications() async {
    if (_localReady || kIsWeb) return;
    const android = AndroidInitializationSettings('@mipmap/ic_launcher');
    const darwin = DarwinInitializationSettings(
      requestAlertPermission: false,
      requestSoundPermission: false,
      requestBadgePermission: false,
    );
    await _local.initialize(
      settings: const InitializationSettings(android: android, iOS: darwin),
      onDidReceiveNotificationResponse: (_) => _openInbox(),
    );
    await _local
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(
          const AndroidNotificationChannel(
            _channelId,
            _channelName,
            description: 'Promo and push notifications from Rayyan\'s Corner',
            importance: Importance.high,
            playSound: true,
            sound: RawResourceAndroidNotificationSound('notification'),
          ),
        );
    final launch = await _local.getNotificationAppLaunchDetails();
    if (launch?.didNotificationLaunchApp == true) {
      _openInbox();
    }
    _localReady = true;
  }

  Future<void> _saveOptions(FirebaseOptions options) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      _optionsKey,
      jsonEncode({
        'apiKey': options.apiKey,
        'appId': options.appId,
        'messagingSenderId': options.messagingSenderId,
        'projectId': options.projectId,
        'authDomain': options.authDomain,
        'storageBucket': options.storageBucket,
        'measurementId': options.measurementId,
      }),
    );
  }

  bool _isStaffAlert(RemoteMessage message) {
    final topic = (message.data['topicName'] ?? message.data['topicname'] ?? '').toString();
    final url = (message.data['url'] ?? '').toString();
    return topic == 'new-order-found' || topic == 'order-polling' || url.startsWith('/admin');
  }

  void _openInbox() {
    _onPromo?.call();
    _onOpenInbox?.call();
  }

  String _platformName() {
    if (kIsWeb) return 'flutter-web';
    switch (defaultTargetPlatform) {
      case TargetPlatform.iOS:
        return 'flutter-ios';
      case TargetPlatform.android:
        return 'flutter-android';
      default:
        return 'flutter';
    }
  }
}
