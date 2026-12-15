import 'package:flutter/material.dart';

import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'screens/splash_screen.dart';
import 'services/api_client.dart';
import 'services/reminder_service.dart';
import 'state/auth_state.dart';
import 'state/reminder_state.dart';
import 'theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();

  final auth = AuthState(ApiClient());
  final reminders = ReminderState(api: auth.api, service: ReminderService());

  var wasAuthenticated = false;
  auth.addListener(() {
    final isAuthenticated = auth.status == AuthStatus.authenticated;
    // Logout atau token dicabut: hapus pengingat akun sebelumnya.
    if (wasAuthenticated && !isAuthenticated) {
      reminders.clear();
    }
    wasAuthenticated = isAuthenticated;
  });

  reminders.load();
  auth.restore();
  runApp(RutinkuApp(auth: auth, reminders: reminders));
}

class RutinkuApp extends StatelessWidget {
  const RutinkuApp({super.key, required this.auth, required this.reminders});

  final AuthState auth;
  final ReminderState reminders;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Rutinku',
      debugShowCheckedModeBanner: false,
      theme: buildAppTheme(),
      // Layar berganti otomatis mengikuti status login.
      home: ListenableBuilder(
        listenable: auth,
        builder: (context, _) => switch (auth.status) {
          AuthStatus.unknown => const SplashScreen(),
          AuthStatus.unreachable => ConnectionErrorScreen(
              message: auth.error ?? '',
              onRetry: auth.restore,
            ),
          AuthStatus.guest => LoginScreen(auth: auth),
          AuthStatus.authenticated => HomeShell(auth: auth, reminders: reminders),
        },
      ),
    );
  }
}