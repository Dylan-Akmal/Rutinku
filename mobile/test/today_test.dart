import 'package:flutter_test/flutter_test.dart';
import 'package:rutinku/models/today.dart';
import 'package:rutinku/utils/format.dart';

void main() {
  test('TodayData.fromJson membaca ringkasan dan progres', () {
    final data = TodayData.fromJson({
      'date': '2026-12-14',
      'summary': {'done': 1, 'total': 3},
      'data': [
        {
          'id': 7,
          'name': 'Minum air',
          'emoji': '💧',
          'color': '#0EA5E9',
          'goal_type': 'count',
          'target_count': 8,
          'unit': 'gelas',
          'frequency_type': 'daily',
          'days_of_week': null,
          'times_per_week': null,
          'progress': {
            'count': 5,
            'is_completed': false,
            'is_done': false,
            'current_streak': 12,
            'streak_unit': 'day',
            'this_week': null,
          },
        },
        {
          'id': 10,
          'name': 'Meditasi',
          'emoji': '🧘',
          'color': '#14B8A6',
          'goal_type': 'check',
          'target_count': 1,
          'unit': null,
          'frequency_type': 'times_per_week',
          'days_of_week': null,
          'times_per_week': 3,
          'progress': {
            'count': 0,
            'is_completed': false,
            'is_done': false,
            'current_streak': 2,
            'streak_unit': 'week',
            'this_week': {'done': 1, 'target': 3},
          },
        },
      ],
    });

    expect(data.percent, 33);
    expect(data.habits.first.isCount, isTrue);
    expect(data.habits.first.progress.count, 5);
    expect(data.habits.first.color.toARGB32(), 0xFF0EA5E9);
    expect(data.habits.last.progress.thisWeek?.target, 3);
    expect(data.habits.last.frequency, '3× seminggu');
  });

  test('longDate memakai nama hari dan bulan Indonesia', () {
    expect(longDate('2026-12-14'), 'Senin, 14 Desember 2026');
  });

  test('frequencyLabel sama dengan versi web', () {
    expect(frequencyLabel('daily', const [], null), 'Setiap hari');
    expect(frequencyLabel('weekdays', const [1, 3, 5], null), 'Sen, Rab, Jum');
  });

  test('streakLabel membedakan hari dan minggu', () {
    expect(streakLabel(12, 'day'), '12 hari');
    expect(streakLabel(2, 'week'), '2 minggu');
  });
}