import 'package:flutter/material.dart';

import '../state/auth_state.dart';
import '../state/reminder_state.dart';
import 'account_screen.dart';
import 'placeholder_screen.dart';
import 'today_screen.dart';

/// Kerangka utama setelah masuk: tiga tab dengan navigasi bawah.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key, required this.auth, required this.reminders});

  final AuthState auth;
  final ReminderState reminders;

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    // Jam pengingat bisa saja diubah dari web, jadi jadwal diperbarui setiap aplikasi dibuka.
    widget.reminders.sync();
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      TodayScreen(auth: widget.auth),
      const PlaceholderScreen(
        title: 'Lingkaran',
        icon: Icons.groups_rounded,
        message: 'Progres teman di lingkaranmu akan tampil di sini.',
      ),
      AccountScreen(auth: widget.auth, reminders: widget.reminders),
    ];

    return Scaffold(
      body: IndexedStack(index: _index, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (index) => setState(() => _index = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.today_outlined),
            selectedIcon: Icon(Icons.today_rounded),
            label: 'Hari Ini',
          ),
          NavigationDestination(
            icon: Icon(Icons.groups_outlined),
            selectedIcon: Icon(Icons.groups_rounded),
            label: 'Lingkaran',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Akun',
          ),
        ],
      ),
    );
  }
}