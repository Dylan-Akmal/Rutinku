import 'package:flutter_test/flutter_test.dart';
import 'package:rutinku/models/reminder_habit.dart';
import 'package:rutinku/services/reminder_service.dart';
import 'package:timezone/data/latest_all.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;

void main() {
  late tz.Location jakarta;

  setUpAll(() {
    tzdata.initializeTimeZones();
    jakarta = tz.getLocation('Asia/Jakarta');
  });

  test('nextDaily memakai hari ini jika jamnya belum lewat', () {
    final now = tz.TZDateTime(jakarta, 2026, 12, 15, 9, 0); // Selasa 09.00
    final next = nextDaily(now, 22, 30);

    expect(next.day, 15);
    expect(next.hour, 22);
    expect(next.minute, 30);
  });

  test('nextDaily pindah ke besok jika jamnya sudah lewat', () {
    final now = tz.TZDateTime(jakarta, 2026, 12, 31, 23, 0);
    final next = nextDaily(now, 22, 30);

    expect(next.year, 2027);
    expect(next.month, 1);
    expect(next.day, 1);
  });

  test('nextWeekday mencari hari terjadwal berikutnya', () {
    final now = tz.TZDateTime(jakarta, 2026, 12, 15, 9, 0); // Selasa

    expect(nextWeekday(now, DateTime.wednesday, 6, 0).day, 16);
    expect(nextWeekday(now, DateTime.monday, 6, 0).day, 21);
    // Selasa 06.00 sudah lewat, jadi pengingat berikutnya Selasa depan.
    expect(nextWeekday(now, DateTime.tuesday, 6, 0).day, 22);
  });

  test('ReminderTime.parse menerima HH:mm dan HH:mm:ss', () {
    expect(ReminderTime.parse('22:30')?.label, '22.30');
    expect(ReminderTime.parse('06:05:00')?.label, '06.05');
    expect(ReminderTime.parse(null), isNull);
    expect(ReminderTime.parse('25:00'), isNull);
  });

  test('ReminderHabit menyusun isi notifikasi sesuai jenis target', () {
    final water = ReminderHabit.fromJson({
      'id': 7,
      'name': 'Minum air',
      'emoji': '💧',
      'goal_type': 'count',
      'target_count': 8,
      'unit': 'gelas',
      'frequency_type': 'daily',
      'days_of_week': null,
      'reminder_time': '08:00',
    });

    expect(water.title, '💧 Minum air');
    expect(water.body, 'Target hari ini 8 gelas. Yuk dicicil!');
    expect(water.reminderTime?.hour, 8);
  });
} 