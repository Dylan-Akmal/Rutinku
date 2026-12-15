/// Jam pengingat dari API, misalnya '22:30' atau '22:30:00'.
class ReminderTime {
  const ReminderTime(this.hour, this.minute);

  static ReminderTime? parse(String? value) {
    if (value == null || value.length < 5) {
      return null;
    }
    final hour = int.tryParse(value.substring(0, 2));
    final minute = int.tryParse(value.substring(3, 5));
    if (hour == null || minute == null || hour > 23 || minute > 59) {
      return null;
    }
    return ReminderTime(hour, minute);
  }

  final int hour;
  final int minute;

  String get label => '${hour.toString().padLeft(2, '0')}.${minute.toString().padLeft(2, '0')}';
}

/// Data kebiasaan aktif yang dibutuhkan untuk menjadwalkan pengingat.
class ReminderHabit {
  const ReminderHabit({
    required this.id,
    required this.name,
    required this.emoji,
    required this.goalType,
    required this.targetCount,
    required this.unit,
    required this.frequencyType,
    required this.daysOfWeek,
    required this.reminderTime,
  });

  factory ReminderHabit.fromJson(Map<String, dynamic> json) => ReminderHabit(
        id: json['id'] as int,
        name: json['name'] as String,
        emoji: json['emoji'] as String,
        goalType: json['goal_type'] as String,
        targetCount: json['target_count'] as int? ?? 1,
        unit: json['unit'] as String?,
        frequencyType: json['frequency_type'] as String,
        daysOfWeek: (json['days_of_week'] as List?)?.map((day) => day as int).toList() ?? const [],
        reminderTime: ReminderTime.parse(json['reminder_time'] as String?),
      );

  final int id;
  final String name;
  final String emoji;
  final String goalType;
  final int targetCount;
  final String? unit;
  final String frequencyType;
  final List<int> daysOfWeek;
  final ReminderTime? reminderTime;

  String get title => '$emoji $name';

  String get body => goalType == 'count'
      ? 'Target hari ini $targetCount${unit == null ? '' : ' $unit'}. Yuk dicicil!'
      : 'Sudah dikerjakan hari ini? Jangan lupa centang di Rutinku.';
}