import 'package:flutter/material.dart';

import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'screens/splash_screen.dart';
import 'services/api_client.dart';
import 'state/auth_state.dart';
import 'theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final auth = AuthState(ApiClient());
  auth.restore();
  runApp(RutinkuApp(auth: auth));
}

class RutinkuApp extends StatelessWidget {
  const RutinkuApp({super.key, required this.auth});

  final AuthState auth;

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
          AuthStatus.authenticated => HomeShell(auth: auth),
        },
      ),
    );
  }
}