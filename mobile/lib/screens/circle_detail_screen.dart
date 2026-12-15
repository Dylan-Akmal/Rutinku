import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../models/circle.dart';
import '../services/api_client.dart';
import '../state/auth_state.dart';
import '../theme.dart';
import '../utils/format.dart';
import '../widgets/common.dart';

class CircleDetailScreen extends StatefulWidget {
  const CircleDetailScreen({super.key, required this.auth, required this.circleId});

  final AuthState auth;
  final int circleId;

  @override
  State<CircleDetailScreen> createState() => _CircleDetailScreenState();
}

class _CircleDetailScreenState extends State<CircleDetailScreen> {
  CircleDetail? _circle;
  bool _loading = true;
  String? _error;

  ApiClient get _api => widget.auth.api;
  String get _path => '/circles/${widget.circleId}';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final json = await _api.get(_path) as Map<String, dynamic>;
      if (mounted) {
        setState(() {
          _circle = CircleDetail.fromJson(json['data'] as Map<String, dynamic>);
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.statusCode == 404 ? 'Lingkaran tidak ditemukan atau kamu bukan anggotanya.' : e.message;
        });
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _copyCode(String code) async {
    await Clipboard.setData(ClipboardData(text: code));
    if (mounted) {
      _snack('Kode undangan disalin.');
    }
  }

  /// Menjalankan aksi ke API, menampilkan pesannya, lalu memuat ulang.
  Future<void> _run(Future<dynamic> Function() action) async {
    try {
      final json = await action();
      if (!mounted) {
        return;
      }
      final message = json is Map<String, dynamic> ? json['message'] as String? : null;
      if (message != null) {
        _snack(message);
      }
      await _load();
    } on ApiException catch (e) {
      if (mounted) {
        _snack(e.message);
      }
    }
  }

  Future<void> _openShare() async {
    final List<({int id, String name, String emoji})> habits;
    try {
      final json = await _api.get('/habits', query: {'status': 'active'}) as Map<String, dynamic>;
      habits = (json['data'] as List)
          .map((item) => item as Map<String, dynamic>)
          .map((item) => (id: item['id'] as int, name: item['name'] as String, emoji: item['emoji'] as String))
          .toList();
    } on ApiException catch (e) {
      if (mounted) {
        _snack(e.message);
      }
      return;
    }

    final sharedIds = _circle?.me?.habits.map((habit) => habit.id).toSet() ?? const <int>{};
    final shareable = habits.where((habit) => !sharedIds.contains(habit.id)).toList();

    if (!mounted) {
      return;
    }

    final habitId = await showModalBottomSheet<int>(
      context: context,
      showDragHandle: true,
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'Bagikan kebiasaan',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              const Text(
                'Anggota lain hanya melihat nama, progres hari ini, streak, dan 7 hari terakhir.',
                style: TextStyle(color: AppColors.muted, fontSize: 13),
              ),
              const SizedBox(height: 12),
              if (shareable.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 16),
                  child: Text('Semua kebiasaan aktifmu sudah dibagikan ke lingkaran ini.'),
                )
              else
                Flexible(
                  child: ListView(
                    shrinkWrap: true,
                    children: [
                      for (final habit in shareable)
                        ListTile(
                          leading: Text(habit.emoji, style: const TextStyle(fontSize: 24)),
                          title: Text(habit.name),
                          trailing: const Text(
                            'Bagikan',
                            style: TextStyle(color: AppColors.brand, fontWeight: FontWeight.w700),
                          ),
                          onTap: () => Navigator.pop(context, habit.id),
                        ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );

    if (habitId != null) {
      await _run(() => _api.post('$_path/habits', {'habit_id': habitId}));
    }
  }

  Future<void> _leave() async {
    final circle = _circle;
    if (circle == null) {
      return;
    }

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Keluar dari lingkaran?'),
        content: Text(
          'Kebiasaanmu tidak lagi dibagikan ke "${circle.name}". Kamu bisa bergabung lagi dengan kode undangan.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    if (confirmed != true) {
      return;
    }

    try {
      await _api.post('$_path/leave');
      if (mounted) {
        Navigator.pop(context);
      }
    } on ApiException catch (e) {
      if (mounted) {
        _snack(e.message);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final circle = _circle;

    return Scaffold(
      appBar: AppBar(
        title: Text(circle?.name ?? 'Lingkaran'),
        actions: [
          if (circle != null && !circle.isOwner)
            TextButton(
              onPressed: _leave,
              style: TextButton.styleFrom(foregroundColor: AppColors.danger),
              child: const Text('Keluar'),
            ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
          children: [
            if (_error != null) ...[
              ErrorBanner(message: _error!),
              const SizedBox(height: 16),
            ],
            if (_loading)
              const Padding(
                padding: EdgeInsets.only(top: 48),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (circle != null) ...[
              Text(
                '👥 ${circle.memberCount}/${circle.maxMembers} anggota',
                style: const TextStyle(color: AppColors.muted),
              ),
              const SizedBox(height: 12),
              _InviteCard(
                code: circle.inviteCode,
                isOwner: circle.isOwner,
                onCopy: () => _copyCode(circle.inviteCode),
              ),
              const SizedBox(height: 16),
              for (final member in circle.members)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: _MemberCard(
                    member: member,
                    onShare: member.isMe ? _openShare : null,
                    onUnshare: member.isMe
                        ? (habit) => _run(() => _api.delete('$_path/habits/${habit.id}'))
                        : null,
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }
}

class _InviteCard extends StatelessWidget {
  const _InviteCard({required this.code, required this.isOwner, required this.onCopy});

  final String code;
  final bool isOwner;
  final VoidCallback onCopy;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.brandLight,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.brand.withValues(alpha: 0.2)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Kode undangan',
            style: TextStyle(color: AppColors.brandDark, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 4),
          Row(
            children: [
              Expanded(
                child: Text(
                  code,
                  style: const TextStyle(
                    fontFamily: 'monospace',
                    fontSize: 24,
                    letterSpacing: 6,
                    fontWeight: FontWeight.w800,
                    color: AppColors.text,
                  ),
                ),
              ),
              IconButton.filledTonal(
                onPressed: onCopy,
                tooltip: 'Salin kode',
                icon: const Icon(Icons.copy_rounded),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            isOwner
                ? 'Bagikan kode ini ke teman. Nama, anggota, dan kode lingkaran bisa dikelola lewat versi web.'
                : 'Bagikan kode ini ke teman yang ingin bergabung.',
            style: const TextStyle(fontSize: 12, color: AppColors.muted),
          ),
        ],
      ),
    );
  }
}

class _MemberCard extends StatelessWidget {
  const _MemberCard({required this.member, required this.onShare, required this.onUnshare});

  final CircleMember member;
  final VoidCallback? onShare;
  final ValueChanged<SharedHabit>? onUnshare;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 20,
                  backgroundColor: AppColors.text,
                  child: Text(
                    initials(member.name),
                    style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Wrap(
                    spacing: 6,
                    runSpacing: 4,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Text(member.name, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                      if (member.isMe) const _Chip(label: 'Kamu', background: Color(0xFFF1F5F9), color: AppColors.muted),
                      if (member.isOwner)
                        const _Chip(label: 'Pemilik', background: AppColors.brandLight, color: AppColors.brandDark),
                    ],
                  ),
                ),
                if (onShare != null)
                  TextButton.icon(
                    onPressed: onShare,
                    icon: const Icon(Icons.add_rounded, size: 18),
                    label: const Text('Bagikan'),
                  ),
              ],
            ),
            const SizedBox(height: 12),
            if (member.habits.isEmpty)
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(color: AppColors.background, borderRadius: BorderRadius.circular(12)),
                child: Text(
                  member.isMe ? 'Kamu belum membagikan kebiasaan ke lingkaran ini.' : 'Belum membagikan kebiasaan.',
                  style: const TextStyle(color: AppColors.muted, fontSize: 13),
                ),
              )
            else
              for (final habit in member.habits)
                _SharedHabitRow(
                  habit: habit,
                  onUnshare: onUnshare == null ? null : () => onUnshare!(habit),
                ),
          ],
        ),
      ),
    );
  }
}

class _SharedHabitRow extends StatelessWidget {
  const _SharedHabitRow({required this.habit, required this.onUnshare});

  final SharedHabit habit;
  final VoidCallback? onUnshare;

  static const _statusLabels = {
    'done': 'selesai',
    'partial': 'sebagian',
    'missed': 'terlewat',
    'rest': 'tidak terjadwal',
    'pending': 'belum selesai',
    'before_start': 'belum dimulai',
  };

  BoxDecoration _dot(String status) {
    switch (status) {
      case 'done':
        return BoxDecoration(color: habit.color, borderRadius: BorderRadius.circular(4));
      case 'partial':
        return BoxDecoration(color: habit.color.withValues(alpha: 0.4), borderRadius: BorderRadius.circular(4));
      case 'missed':
        return BoxDecoration(color: const Color(0xFFFECACA), borderRadius: BorderRadius.circular(4));
      case 'pending':
        return BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(4),
          border: Border.all(color: habit.color, width: 1.5),
        );
      case 'rest':
        return BoxDecoration(color: AppColors.border, borderRadius: BorderRadius.circular(4));
      default:
        return BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(4));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: habit.color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(habit.emoji, style: const TextStyle(fontSize: 20)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  habit.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                Text.rich(
                  TextSpan(
                    style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    children: [
                      const TextSpan(text: 'Hari ini: '),
                      TextSpan(
                        text: habit.todayLabel,
                        style: habit.todayCompleted
                            ? const TextStyle(color: AppColors.brand, fontWeight: FontWeight.w700)
                            : null,
                      ),
                      TextSpan(text: ' · 🔥 ${streakLabel(habit.currentStreak, habit.streakUnit)}'),
                    ],
                  ),
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    for (final day in habit.lastSevenDays)
                      Tooltip(
                        message: '${longDate(day.date)}: ${_statusLabels[day.status] ?? day.status}',
                        child: Container(
                          width: 14,
                          height: 14,
                          margin: const EdgeInsets.only(right: 4),
                          decoration: _dot(day.status),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          if (onUnshare != null)
            IconButton(
              onPressed: onUnshare,
              tooltip: 'Berhenti bagikan',
              icon: const Icon(Icons.close_rounded, color: AppColors.muted),
            ),
        ],
      ),
    );
  }
}

class _Chip extends StatelessWidget {
  const _Chip({required this.label, required this.background, required this.color});

  final String label;
  final Color background;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(color: background, borderRadius: BorderRadius.circular(99)),
      child: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
    );
  }
}