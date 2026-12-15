import 'dart:ui' show Color;

import '../utils/format.dart';

/// Satu kartu di daftar lingkaran (GET /api/circles).
class CircleSummary {
  const CircleSummary({
    required this.id,
    required this.name,
    required this.isOwner,
    required this.memberCount,
    required this.maxMembers,
  });

  factory CircleSummary.fromJson(Map<String, dynamic> json) => CircleSummary(
        id: json['id'] as int,
        name: json['name'] as String,
        isOwner: json['is_owner'] as bool? ?? false,
        memberCount: json['member_count'] as int? ?? 0,
        maxMembers: json['max_members'] as int? ?? 10,
      );

  final int id;
  final String name;
  final bool isOwner;
  final int memberCount;
  final int maxMembers;
}

/// Isi GET /api/circles/{id}.
class CircleDetail {
  const CircleDetail({
    required this.id,
    required this.name,
    required this.inviteCode,
    required this.isOwner,
    required this.memberCount,
    required this.maxMembers,
    required this.members,
  });

  factory CircleDetail.fromJson(Map<String, dynamic> json) => CircleDetail(
        id: json['id'] as int,
        name: json['name'] as String,
        inviteCode: json['invite_code'] as String? ?? '',
        isOwner: json['is_owner'] as bool? ?? false,
        memberCount: json['member_count'] as int? ?? 0,
        maxMembers: json['max_members'] as int? ?? 10,
        members: (json['members'] as List? ?? const [])
            .map((item) => CircleMember.fromJson(item as Map<String, dynamic>))
            .toList(),
      );

  final int id;
  final String name;
  final String inviteCode;
  final bool isOwner;
  final int memberCount;
  final int maxMembers;
  final List<CircleMember> members;

  CircleMember? get me {
    for (final member in members) {
      if (member.isMe) {
        return member;
      }
    }
    return null;
  }
}

class CircleMember {
  const CircleMember({
    required this.id,
    required this.name,
    required this.isOwner,
    required this.isMe,
    required this.habits,
  });

  factory CircleMember.fromJson(Map<String, dynamic> json) => CircleMember(
        id: json['id'] as int,
        name: json['name'] as String,
        isOwner: json['is_owner'] as bool? ?? false,
        isMe: json['is_me'] as bool? ?? false,
        habits: (json['habits'] as List? ?? const [])
            .map((item) => SharedHabit.fromJson(item as Map<String, dynamic>))
            .toList(),
      );

  final int id;
  final String name;
  final bool isOwner;
  final bool isMe;
  final List<SharedHabit> habits;
}

/// Kebiasaan yang dibagikan anggota: hanya progres, tanpa catatan atau jam pengingat.
class SharedHabit {
  const SharedHabit({
    required this.id,
    required this.name,
    required this.emoji,
    required this.color,
    required this.goalType,
    required this.targetCount,
    required this.unit,
    required this.todayCount,
    required this.todayCompleted,
    required this.currentStreak,
    required this.streakUnit,
    required this.lastSevenDays,
  });

  factory SharedHabit.fromJson(Map<String, dynamic> json) {
    final today = json['today'] as Map<String, dynamic>? ?? const {};
    return SharedHabit(
      id: json['id'] as int,
      name: json['name'] as String,
      emoji: json['emoji'] as String,
      color: hexColor(json['color'] as String),
      goalType: json['goal_type'] as String,
      targetCount: json['target_count'] as int? ?? 1,
      unit: json['unit'] as String?,
      todayCount: today['count'] as int? ?? 0,
      todayCompleted: today['is_completed'] as bool? ?? false,
      currentStreak: json['current_streak'] as int? ?? 0,
      streakUnit: json['streak_unit'] as String? ?? 'day',
      lastSevenDays: (json['last_7_days'] as List? ?? const [])
          .map((day) => (
                date: (day as Map<String, dynamic>)['date'] as String,
                status: day['status'] as String,
              ))
          .toList(),
    );
  }

  final int id;
  final String name;
  final String emoji;
  final Color color;
  final String goalType;
  final int targetCount;
  final String? unit;
  final int todayCount;
  final bool todayCompleted;
  final int currentStreak;
  final String streakUnit;
  final List<({String date, String status})> lastSevenDays;

  String get todayLabel {
    if (goalType == 'count') {
      return '$todayCount/$targetCount${unit == null ? '' : ' $unit'}';
    }
    return todayCompleted ? 'Selesai' : 'Belum';
  }
}