import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest_all.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;

import '../models/reminder_habit.dart';

/// Waktu berikutnya untuk jam tertentu: hari ini jika belum lewat, besok jika sudah.
tz.TZDateTime nextDaily(tz.TZDateTime now, int hour, int minute) {
  var date = tz.TZDateTime(now.location, now.year, now.month, now.day, hour, minute);
  if (!date.isAfter(now)) {
    date = tz.TZDateTime(now.location, now.year, now.month, now.day + 1, hour, minute);
  }
  return date;
}

/// Waktu berikutnya untuk hari tertentu (1 = Senin ... 7 = Minggu, sama dengan backend).
tz.TZDateTime nextWeekday(tz.TZDateTime now, int weekday, int hour, int minute) {
  var date = nextDaily(now, hour, minute);
  while (date.weekday != weekday) {
    date = tz.TZDateTime(date.location, date.year, date.month, date.day + 1, hour, minute);
  }
  return date;
}

class ReminderService {
  final _plugin = FlutterLocalNotificationsPlugin();
  bool _initialized = false;

  static const _details = NotificationDetails(
    android: AndroidNotificationDetails(
      'pengingat_kebiasaan',
      'Pengingat kebiasaan',
      channelDescription: 'Pengingat sesuai jam yang diatur di setiap kebiasaan',
      importance: Importance.high,
      priority: Priority.high,
    ),
  );

  AndroidFlutterLocalNotificationsPlugin? get _android =>
      _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();

  Future<void> init() async {
    if (_initialized) {
      return;
    }
    tzdata.initializeTimeZones();
    // Batas hari di Rutinku mengikuti zona waktu backend.
    tz.setLocalLocation(tz.getLocation('Asia/Jakarta'));
    await _plugin.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      ),
    );
    _initialized = true;
  }

  /// Android 13 ke atas meminta izin notifikasi; versi lama selalu diizinkan.
  Future<bool> requestPermission() async {
    await init();
    return await _android?.requestNotificationsPermission() ?? true;
  }

  /// Menghapus semua jadwal lama lalu menjadwalkan ulang. Mengembalikan jumlah jadwal.
  Future<int> schedule(List<ReminderHabit> habits) async {
    await init();
    await _plugin.cancelAll();

    final now = tz.TZDateTime.now(tz.local);
    var count = 0;

    for (final habit in habits) {
      final time = habit.reminderTime;
      if (time == null) {
        continue;
      }

      final weekdays = habit.frequencyType == 'weekdays' ? habit.daysOfWeek : const <int>[];

      if (weekdays.isEmpty) {
        // Setiap hari, termasuk kebiasaan "sekian kali seminggu".
        await _plugin.zonedSchedule(
          id: habit.id * 10,
          title: habit.title,
          body: habit.body,
          scheduledDate: nextDaily(now, time.hour, time.minute),
          notificationDetails: _details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          matchDateTimeComponents: DateTimeComponents.time,
        );
        count++;
        continue;
      }

      for (final day in weekdays) {
        await _plugin.zonedSchedule(
          id: habit.id * 10 + day,
          title: habit.title,
          body: habit.body,
          scheduledDate: nextWeekday(now, day, time.hour, time.minute),
          notificationDetails: _details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          matchDateTimeComponents: DateTimeComponents.dayOfWeekAndTime,
        );
        count++;
      }
    }

    return count;
  }

  Future<void> showTest() async {
    await init();
    await _plugin.show(
      id: 0,
      title: 'Pengingat Rutinku aktif',
      body: 'Notifikasi akan muncul sesuai jam pengingat kebiasaanmu.',
      notificationDetails: _details,
    );
  }

  Future<void> cancelAll() async {
    await init();
    await _plugin.cancelAll();
  }
}