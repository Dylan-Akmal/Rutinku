import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../models/today.dart';
import '../services/api_client.dart';
import '../state/auth_state.dart';
import '../theme.dart';
import '../utils/format.dart';
import '../widgets/common.dart';

const _track = Color(0xFFF1F5F9);
const _streakColor = Color(0xFFEA580C);

class TodayScreen extends StatefulWidget {
  const TodayScreen({super.key, required this.auth});

  final AuthState auth;

  @override
  State<TodayScreen> createState() => _TodayScreenState();
}

class _TodayScreenState extends State<TodayScreen> {
  TodayData? _data;
  bool _loading = true;
  String? _error;
  final Set<int> _busy = {};

  ApiClient get _api => widget.auth.api;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final json = await _api.get('/today') as Map<String, dynamic>;
      if (mounted) {
        setState(() {
          _data = TodayData.fromJson(json);
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _setCount(TodayHabit habit, int count) async {
    final path = '/habits/${habit.id}/check-ins/${_data!.date}';
    setState(() {
      _busy.add(habit.id);
      _error = null;
    });

    try {
      if (count <= 0) {
        await _api.delete(path);
      } else {
        await _api.put(path, {'count': count});
      }
      // Muat ulang agar streak dan ringkasan ikut diperbarui dari server.
      await _load();
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _busy.remove(habit.id));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(16, 20, 16, 24),
            children: [
              Text(
                data == null ? ' ' : longDate(data.date),
                style: const TextStyle(color: AppColors.muted, fontWeight: FontWeight.w500),
              ),
              const SizedBox(height: 4),
              Text(
                'Halo, ${widget.auth.user?.name ?? 'teman'} 👋',
                style: textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              if (_error != null) ...[
                ErrorBanner(message: _error!),
                const SizedBox(height: 16),
              ],
              if (_loading && data == null)
                const Padding(
                  padding: EdgeInsets.only(top: 48),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (data != null) ...[
                _SummaryCard(data: data),
                const SizedBox(height: 16),
                if (data.habits.isEmpty)
                  const _EmptyState()
                else
                  for (final habit in data.habits)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _HabitCard(
                        habit: habit,
                        busy: _busy.contains(habit.id),
                        onSetCount: (count) => _setCount(habit, count),
                      ),
                    ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.data});

  final TodayData data;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Progres hari ini',
                        style: TextStyle(color: AppColors.muted, fontWeight: FontWeight.w600, fontSize: 13),
                      ),
                      const SizedBox(height: 4),
                      Text.rich(
                        TextSpan(
                          children: [
                            TextSpan(
                              text: '${data.done}',
                              style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800, color: AppColors.text),
                            ),
                            TextSpan(
                              text: ' dari ${data.total} selesai',
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: AppColors.muted),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                Text(
                  '${data.percent}%',
                  style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800, color: AppColors.brand),
                ),
              ],
            ),
            const SizedBox(height: 12),
            ClipRRect(
              borderRadius: BorderRadius.circular(99),
              child: LinearProgressIndicator(
                value: data.total == 0 ? 0 : data.done / data.total,
                minHeight: 10,
                backgroundColor: _track,
                color: AppColors.brand,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HabitCard extends StatelessWidget {
  const _HabitCard({required this.habit, required this.busy, required this.onSetCount});

  final TodayHabit habit;
  final bool busy;
  final ValueChanged<int> onSetCount;

  @override
  Widget build(BuildContext context) {
    final progress = habit.progress;
    final week = progress.thisWeek;
    final unit = habit.unit ?? '';

    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: progress.isDone ? AppColors.brand.withValues(alpha: 0.4) : AppColors.border),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 48,
                  height: 48,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: habit.color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Text(habit.emoji, style: const TextStyle(fontSize: 24)),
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
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        week == null ? habit.frequency : '${habit.frequency} · ${week.done} dari ${week.target} minggu ini',
                        style: const TextStyle(fontSize: 12, color: AppColors.muted),
                      ),
                      if (progress.currentStreak > 0 || (progress.isDone && !progress.isCompleted))
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Wrap(
                            spacing: 12,
                            children: [
                              if (progress.currentStreak > 0)
                                Text(
                                  '🔥 ${streakLabel(progress.currentStreak, progress.streakUnit)}',
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _streakColor),
                                ),
                              if (progress.isDone && !progress.isCompleted)
                                const Text(
                                  'Target minggu ini tercapai',
                                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brand),
                                ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
                if (!habit.isCount)
                  _CheckButton(
                    done: progress.isCompleted,
                    busy: busy,
                    onTap: () => onSetCount(progress.isCompleted ? 0 : 1),
                  ),
              ],
            ),
            if (habit.isCount) ...[
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      '${progress.count} / ${habit.targetCount} $unit',
                      style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.text),
                    ),
                  ),
                  if (progress.isCompleted)
                    const Text(
                      'Target tercapai',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brand),
                    ),
                ],
              ),
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(99),
                child: LinearProgressIndicator(
                  value: (progress.count / habit.targetCount).clamp(0.0, 1.0),
                  minHeight: 8,
                  backgroundColor: _track,
                  color: habit.color,
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  OutlinedButton(
                    onPressed: busy || progress.count == 0 ? null : () => onSetCount(progress.count - 1),
                    style: OutlinedButton.styleFrom(minimumSize: const Size(48, 44), padding: EdgeInsets.zero),
                    child: const Icon(Icons.remove_rounded),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: FilledButton(
                      onPressed: busy ? null : () => onSetCount(math.min(progress.count + 1, 999)),
                      style: FilledButton.styleFrom(
                        backgroundColor: AppColors.text,
                        minimumSize: const Size(64, 44),
                      ),
                      child: Text('+1 $unit'.trim()),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _CheckButton extends StatelessWidget {
  const _CheckButton({required this.done, required this.busy, required this.onTap});

  final bool done;
  final bool busy;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: done ? 'Batalkan check-in' : 'Tandai selesai',
      child: InkWell(
        onTap: busy ? null : onTap,
        customBorder: const CircleBorder(),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: done ? AppColors.brand : Colors.white,
            border: Border.all(color: done ? AppColors.brand : const Color(0xFFCBD5E1), width: 2),
          ),
          child: busy
              ? const Padding(
                  padding: EdgeInsets.all(10),
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : Icon(Icons.check_rounded, color: done ? Colors.white : Colors.transparent),
        ),
      ),
    );
  }
}

class _EmptyState extends StatelessWidget {
  const _EmptyState();

  @override
  Widget build(BuildContext context) {
    return const Card(
      child: Padding(
        padding: EdgeInsets.all(32),
        child: Text(
          'Tidak ada kebiasaan yang terjadwal hari ini. Nikmati harimu! 🌿',
          textAlign: TextAlign.center,
          style: TextStyle(color: AppColors.muted),
        ),
      ),
    );
  }
}