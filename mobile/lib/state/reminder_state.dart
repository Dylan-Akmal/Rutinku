import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/reminder_habit.dart';
import '../services/api_client.dart';
import '../services/reminder_service.dart';

class ReminderState extends ChangeNotifier {
  ReminderState({required this.api, required this.service});

  static const _enabledKey = 'rutinku_reminders_enabled';

  final ApiClient api;
  final ReminderService service;

  bool enabled = false;
  bool busy = false;
  int scheduled = 0;
  String? message;
  bool isError = false;

  Future<void>? _loading;

  /// Membaca pilihan tersimpan sekali saja.
  Future<void> load() => _loading ??= _readPreference();

  Future<void> _readPreference() async {
    final prefs = await SharedPreferences.getInstance();
    enabled = prefs.getBool(_enabledKey) ?? false;
    notifyListeners();
  }

  Future<void> setEnabled(bool value) async {
    await load();

    if (value && !await service.requestPermission()) {
      _report('Izin notifikasi ditolak. Aktifkan lewat Pengaturan Android > Aplikasi > Rutinku.', error: true);
      return;
    }

    enabled = value;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_enabledKey, value);

    if (value) {
      await sync();
    } else {
      await service.cancelAll();
      scheduled = 0;
      _report('Pengingat dimatikan.');
    }
  }

  /// Mengambil kebiasaan aktif dari API lalu menjadwalkan ulang semua pengingat.
  Future<void> sync() async {
    await load();
    if (!enabled) {
      return;
    }

    busy = true;
    notifyListeners();

    try {
      final json = await api.get('/habits', query: {'status': 'active'}) as Map<String, dynamic>;
      final habits = (json['data'] as List)
          .map((item) => ReminderHabit.fromJson(item as Map<String, dynamic>))
          .toList();

      scheduled = await service.schedule(habits);
      _report(scheduled == 0
          ? 'Belum ada kebiasaan dengan jam pengingat. Atur jamnya di form kebiasaan lewat web.'
          : '$scheduled pengingat terjadwal.');
    } on ApiException catch (e) {
      _report(e.message, error: true);
    } on Exception catch (e) {
      _report('Gagal menjadwalkan pengingat: $e', error: true);
    } finally {
      busy = false;
      notifyListeners();
    }
  }

  Future<void> sendTest() => service.showTest();

  /// Dipanggil saat logout agar pengingat akun lama tidak muncul lagi.
  Future<void> clear() async {
    await service.cancelAll();
    scheduled = 0;
    message = null;
    notifyListeners();
  }

  void _report(String text, {bool error = false}) {
    message = text;
    isError = error;
    notifyListeners();
  }
}