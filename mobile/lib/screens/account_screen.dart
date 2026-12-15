import 'package:flutter/material.dart';

import '../config.dart';
import '../state/auth_state.dart';
import '../state/reminder_state.dart';
import '../theme.dart';
import '../utils/format.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key, required this.auth, required this.reminders});

  final AuthState auth;
  final ReminderState reminders;

  Future<void> _confirmLogout(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Keluar dari Rutinku?'),
        content: const Text('Kamu perlu masuk lagi untuk mencatat kebiasaan. Pengingat di HP ini juga dihapus.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Keluar')),
        ],
      ),
    );

    if (confirmed == true) {
      await auth.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = auth.user;

    return Scaffold(
      appBar: AppBar(title: const Text('Akun')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 28,
                    backgroundColor: AppColors.text,
                    child: Text(
                      initials(user?.name ?? ''),
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          user?.name ?? '-',
                          style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
                        ),
                        Text(user?.email ?? '-', style: const TextStyle(color: AppColors.muted)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          _ReminderCard(reminders: reminders),
          const SizedBox(height: 16),
          const Card(
            child: ListTile(
              leading: Icon(Icons.dns_outlined),
              title: Text('Server API'),
              subtitle: Text(AppConfig.apiBaseUrl),
            ),
          ),
          const SizedBox(height: 24),
          OutlinedButton.icon(
            onPressed: () => _confirmLogout(context),
            icon: const Icon(Icons.logout_rounded),
            label: const Text('Keluar'),
            style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
          ),
        ],
      ),
    );
  }
}

class _ReminderCard extends StatelessWidget {
  const _ReminderCard({required this.reminders});

  final ReminderState reminders;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: reminders,
      builder: (context, _) => Card(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SwitchListTile(
              value: reminders.enabled,
              onChanged: reminders.busy ? null : reminders.setEnabled,
              secondary: const Icon(Icons.notifications_active_outlined),
              title: const Text('Pengingat kebiasaan'),
              subtitle: const Text('Notifikasi sesuai jam pengingat setiap kebiasaan'),
            ),
            if (reminders.message != null)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                child: Text(
                  reminders.message!,
                  style: TextStyle(
                    fontSize: 13,
                    color: reminders.isError ? AppColors.danger : AppColors.muted,
                  ),
                ),
              ),
            if (reminders.enabled)
              Padding(
                padding: const EdgeInsets.fromLTRB(8, 0, 8, 8),
                child: Row(
                  children: [
                    TextButton.icon(
                      onPressed: reminders.busy ? null : reminders.sync,
                      icon: reminders.busy
                          ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
                          : const Icon(Icons.sync_rounded),
                      label: const Text('Sinkronkan'),
                    ),
                    TextButton.icon(
                      onPressed: reminders.sendTest,
                      icon: const Icon(Icons.notifications_outlined),
                      label: const Text('Kirim uji'),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}