import 'package:flutter/material.dart';

import '../theme.dart';
import '../widgets/common.dart';

/// Tampil sebentar saat aplikasi memeriksa token tersimpan.
class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            AppLogo(size: 64),
            SizedBox(height: 24),
            CircularProgressIndicator(),
          ],
        ),
      ),
    );
  }
}

/// Tampil jika token ada tetapi server tidak bisa dihubungi saat aplikasi dibuka.
class ConnectionErrorScreen extends StatelessWidget {
  const ConnectionErrorScreen({super.key, required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(32),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.cloud_off_rounded, size: 56, color: AppColors.muted),
                const SizedBox(height: 16),
                Text(
                  'Tidak bisa terhubung',
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 8),
                Text(message, textAlign: TextAlign.center, style: const TextStyle(color: AppColors.muted)),
                const SizedBox(height: 24),
                FilledButton(onPressed: onRetry, child: const Text('Coba lagi')),
              ],
            ),
          ),
        ),
      ),
    );
  }
}