import 'dart:ui' show Color;

import '../utils/format.dart';

/// Isi respons GET /api/today.
class TodayData {
  const TodayData({required this.date, required this.done, required this.total, required this.habits});

  factory TodayData.fromJson(Map<String, dynamic> json) {
    final summary = json['summary'] as Map<String, dynamic>;
    return TodayData(
      date: json['date'] as String,
      done: summary['done'] as int,
      total: summary['total'] as int,
      habits: (json['data'] as List)
          .map((item) => TodayHabit.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }

  final String date;
  final int done;
  final int total;
  final List<TodayHabit> habits;

  int get percent => total == 0 ? 0 : (done * 100 / total).round();
}

class TodayHabit {
  const TodayHabit({
    required this.id,
    required this.name,
    required this.emoji,
    required this.color,
    required this.goalType,
    required this.targetCount,
    required this.unit,
    required this.frequencyType,
    required this.daysOfWeek,
    required this.timesPerWeek,
    required this.progress,
  });

  factory TodayHabit.fromJson(Map<String, dynamic> json) => TodayHabit(
        id: json['id'] as int,
        name: json['name'] as String,
        emoji: json['emoji'] as String,
        color: hexColor(json['color'] as String),
        goalType: json['goal_type'] as String,
        targetCount: json['target_count'] as int? ?? 1,
        unit: json['unit'] as String?,
        frequencyType: json['frequency_type'] as String,
        daysOfWeek: (json['days_of_week'] as List?)?.map((day) => day as int).toList() ?? const [],
        timesPerWeek: json['times_per_week'] as int?,
        progress: TodayProgress.fromJson(json['progress'] as Map<String, dynamic>),
      );

  final int id;
  final String name;
  final String emoji;
  final Color color;
  final String goalType;
  final int targetCount;
  final String? unit;
  final String frequencyType;
  final List<int> daysOfWeek;
  final int? timesPerWeek;
  final TodayProgress progress;

  bool get isCount => goalType == 'count';

  String get frequency => frequencyLabel(frequencyType, daysOfWeek, timesPerWeek);
}

class TodayProgress {
  const TodayProgress({
    required this.count,
    required this.isCompleted,
    required this.isDone,
    required this.currentStreak,
    required this.streakUnit,
    required this.thisWeek,
  });

  factory TodayProgress.fromJson(Map<String, dynamic> json) {
    final week = json['this_week'] as Map<String, dynamic>?;
    return TodayProgress(
      count: json['count'] as int? ?? 0,
      isCompleted: json['is_completed'] as bool? ?? false,
      isDone: json['is_done'] as bool? ?? false,
      currentStreak: json['current_streak'] as int? ?? 0,
      streakUnit: json['streak_unit'] as String? ?? 'day',
      thisWeek: week == null ? null : (done: week['done'] as int, target: week['target'] as int),
    );
  }

  /// Jumlah tercatat hari ini.
  final int count;

  /// Target hari ini tercapai.
  final bool isCompleted;

  /// Dianggap beres untuk hari ini (termasuk target mingguan yang sudah tercapai).
  final bool isDone;

  final int currentStreak;
  final String streakUnit;

  /// Hanya ada untuk kebiasaan "sekian kali seminggu".
  final ({int done, int target})? thisWeek;
}