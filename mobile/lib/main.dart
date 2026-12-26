import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import 'push/firebase_background.dart';
import 'screens/notifications_screen.dart';
import 'screens/screens.dart';
import 'state/app_state.dart';
import 'widgets/site_chrome.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  if (!kIsWeb) {
    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
  }
  runApp(const RayyanApp());
}

class RayyanApp extends StatefulWidget {
  const RayyanApp({super.key});

  @override
  State<RayyanApp> createState() => _RayyanAppState();
}

class _RayyanAppState extends State<RayyanApp> {
  final state = AppState();
  final navigatorKey = GlobalKey<NavigatorState>();
  int _handledNotificationOpen = 0;

  @override
  void initState() {
    super.initState();
    state.addListener(_openNotificationsIfRequested);
    state.boot();
  }

  @override
  void dispose() {
    state.removeListener(_openNotificationsIfRequested);
    super.dispose();
  }

  void _openNotificationsIfRequested() {
    if (state.notificationOpenNonce == 0 || state.notificationOpenNonce == _handledNotificationOpen) {
      return;
    }
    _handledNotificationOpen = state.notificationOpenNonce;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final nav = navigatorKey.currentState;
      if (nav == null) return;
      nav.push(MaterialPageRoute(builder: (_) => NotificationsScreen(state: state)));
    });
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = GoogleFonts.rubikTextTheme();
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) {
        return MaterialApp(
          navigatorKey: navigatorKey,
          title: "Rayyan's Corner",
          debugShowCheckedModeBanner: false,
          theme: ThemeData(
            useMaterial3: true,
            scaffoldBackgroundColor: Colors.white,
            colorScheme: ColorScheme.fromSeed(seedColor: brand, primary: brand),
            textTheme: textTheme.apply(bodyColor: paragraph, displayColor: heading),
            appBarTheme: const AppBarTheme(backgroundColor: Colors.white, foregroundColor: heading, elevation: 0),
          ),
          home: AppRoot(state: state),
        );
      },
    );
  }
}

class AppRoot extends StatelessWidget {
  const AppRoot({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    if (state.booting) {
      return const Scaffold(body: Center(child: CircularProgressIndicator(color: brand)));
    }
    if (state.bootError != null) {
      return Scaffold(
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(state.bootError!, textAlign: TextAlign.center),
                const SizedBox(height: 12),
                FilledButton(onPressed: state.boot, child: Text(state.strings.t('retry'))),
              ],
            ),
          ),
        ),
      );
    }
    return HomeScreen(state: state);
  }
}
