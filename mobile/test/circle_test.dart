import 'package:flutter_test/flutter_test.dart';
import 'package:rutinku/models/circle.dart';

void main() {
  Map<String, dynamic> habitJson({required String goalType, int count = 0, bool completed = false}) => {
        'id': 7,
        'name': 'Minum air',
        'emoji': '💧',
        'color': '#0EA5E9',
        'goal_type': goalType,
        'target_count': goalType == 'count' ? 8 : 1,
        'unit': goalType == 'count' ? 'gelas' : null,
        'today': {'count': count, 'is_completed': completed},
        'current_streak': 12,
        'streak_unit': 'day',
        'last_7_days': [
          {'date': '2026-12-14', 'status': 'done'},
          {'date': '2026-12-15', 'status': 'pending'},
        ],
      };

  test('CircleDetail.fromJson membaca anggota dan menemukan diri sendiri', () {
    final circle = CircleDetail.fromJson({
      'id': 1,
      'name': 'Teman Kos',
      'invite_code': 'K7MPQ2XR',
      'is_owner': true,
      'member_count': 2,
      'max_members': 10,
      'members': [
        {'id': 1, 'name': 'Leeah', 'is_owner': true, 'is_me': true, 'habits': [habitJson(goalType: 'count', count: 5)]},
        {'id': 2, 'name': 'Dylan', 'is_owner': false, 'is_me': false, 'habits': <Map<String, dynamic>>[]},
      ],
    });

    expect(circle.members, hasLength(2));
    expect(circle.me?.name, 'Leeah');
    expect(circle.me?.habits.first.lastSevenDays.last.status, 'pending');
  });

  test('SharedHabit.todayLabel sesuai jenis target', () {
    expect(SharedHabit.fromJson(habitJson(goalType: 'count', count: 5)).todayLabel, '5/8 gelas');
    expect(SharedHabit.fromJson(habitJson(goalType: 'check', completed: true)).todayLabel, 'Selesai');
    expect(SharedHabit.fromJson(habitJson(goalType: 'check')).todayLabel, 'Belum');
  });

  test('CircleSummary.fromJson memakai nilai bawaan jika kosong', () {
    final summary = CircleSummary.fromJson({'id': 3, 'name': 'Lab'});

    expect(summary.isOwner, isFalse);
    expect(summary.maxMembers, 10);
  });
}