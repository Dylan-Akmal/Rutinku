<?php

namespace App\Services;

use App\Models\Habit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menghitung streak dan statistik satu kebiasaan (aturan BR-STR-01 sampai BR-STR-08 di SRS).
 */
class StreakCalculator
{
    public const RATE_WINDOW_DAYS = 30;
    public const RATE_WINDOW_WEEKS = 12;

    /**
     * Statistik lengkap satu kebiasaan, membaca check-in dari database.
     */
    public function summarize(Habit $habit, ?CarbonInterface $today = null): array
    {
        $today = $this->day($today ?? today());

        return $this->calculate($habit, $this->loadCounts($habit, $today), $today);
    }

    /**
     * Inti perhitungan tanpa database, supaya mudah diuji.
     *
     * @param  array<string, int>  $counts  jumlah check-in per tanggal, format 'Y-m-d' => jumlah
     */
    public function calculate(Habit $habit, array $counts, CarbonInterface $today): array
    {
        $today = $this->day($today);
        $start = $this->day($habit->start_date);
        $target = max(1, (int) $habit->target_count);

        $stats = $habit->frequency_type === Habit::FREQ_TIMES_PER_WEEK
            ? $this->weekly($habit, $counts, $target, $start, $today)
            : $this->daily($habit, $counts, $target, $start, $today);

        $todayKey = $today->toDateString();
        $todayCount = $counts[$todayKey] ?? 0;

        $totalCompletions = 0;
        foreach ($counts as $date => $count) {
            if ($date <= $todayKey && $count >= $target) {
                $totalCompletions++;
            }
        }

        return $stats + [
            'total_completions' => $totalCompletions,
            'today' => [
                'is_scheduled' => $this->isScheduled($habit, $start, $today),
                'count' => $todayCount,
                'is_completed' => $todayCount >= $target,
            ],
        ];
    }

    /**
     * Frekuensi setiap hari dan hari tertentu: streak dalam satuan hari.
     */
    private function daily(Habit $habit, array $counts, int $target, CarbonImmutable $start, CarbonImmutable $today): array
    {
        $run = 0;
        $longest = 0;
        $windowStart = $today->subDays(self::RATE_WINDOW_DAYS - 1);
        $scheduledInWindow = 0;
        $doneInWindow = 0;

        for ($day = $start; $day->lte($today); $day = $day->addDay()) {
            if (! $this->isScheduled($habit, $start, $day)) {
                continue; // hari tidak terjadwal dilewati, tidak memutus streak
            }

            $done = ($counts[$day->toDateString()] ?? 0) >= $target;
            $isToday = $day->equalTo($today);

            if ($done) {
                $run++;
                $longest = max($longest, $run);
            } elseif (! $isToday) {
                $run = 0; // hari terjadwal yang sudah lewat dan tidak selesai memutus streak
            }

            // Hari ini hanya dihitung di persentase jika sudah selesai.
            if ($day->gte($windowStart) && ($done || ! $isToday)) {
                $scheduledInWindow++;
                if ($done) {
                    $doneInWindow++;
                }
            }
        }

        return [
            'streak_unit' => 'day',
            'current_streak' => $run,
            'longest_streak' => $longest,
            'completion_rate' => $this->rate($doneInWindow, $scheduledInWindow),
            'rate_window' => self::RATE_WINDOW_DAYS.'_days',
            'this_week' => null,
        ];
    }

    /**
     * Frekuensi sekian kali per minggu: streak dalam satuan minggu (Senin sampai Minggu).
     */
    private function weekly(Habit $habit, array $counts, int $target, CarbonImmutable $start, CarbonImmutable $today): array
    {
        $perWeek = max(1, (int) $habit->times_per_week);
        $currentWeek = $today->startOfWeek(CarbonInterface::MONDAY);
        $windowStart = $currentWeek->subWeeks(self::RATE_WINDOW_WEEKS - 1);

        $run = 0;
        $longest = 0;
        $weeksCounted = 0;
        $weeksAchieved = 0;
        $thisWeek = ['done' => 0, 'target' => $perWeek];

        for ($week = $start->startOfWeek(CarbonInterface::MONDAY); $week->lte($currentWeek); $week = $week->addWeek()) {
            $result = $this->weekResult($counts, $target, $perWeek, $start, $today, $week);

            if ($result['achieved']) {
                $run++;
                $longest = max($longest, $run);
            } elseif (! $result['is_current']) {
                $run = 0;
            }

            // Minggu berjalan hanya dihitung di persentase jika sudah tercapai.
            if ($week->gte($windowStart) && ($result['achieved'] || ! $result['is_current'])) {
                $weeksCounted++;
                if ($result['achieved']) {
                    $weeksAchieved++;
                }
            }

            if ($result['is_current']) {
                $thisWeek = ['done' => $result['done'], 'target' => $result['target']];
            }
        }

        return [
            'streak_unit' => 'week',
            'current_streak' => $run,
            'longest_streak' => $longest,
            'completion_rate' => $this->rate($weeksAchieved, $weeksCounted),
            'rate_window' => self::RATE_WINDOW_WEEKS.'_weeks',
            'this_week' => $thisWeek,
        ];
    }

    /**
     * Hasil satu minggu (Senin sampai Minggu) untuk frekuensi sekian kali per minggu.
     */
    private function weekResult(array $counts, int $target, int $perWeek, CarbonImmutable $start, CarbonImmutable $today, CarbonImmutable $monday): array
    {
        $from = $start->gt($monday) ? $start : $monday;
        $sunday = $monday->addDays(6);
        $to = $today->lt($sunday) ? $today : $sunday;

        $done = 0;
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            if (($counts[$day->toDateString()] ?? 0) >= $target) {
                $done++;
            }
        }

        // Minggu pertama: target disesuaikan dengan sisa hari sejak tanggal mulai (BR-STR-04).
        $weekTarget = min($perWeek, 8 - $from->dayOfWeekIso);

        return [
            'done' => $done,
            'target' => $weekTarget,
            'achieved' => $done >= $weekTarget,
            'is_current' => $monday->equalTo($today->startOfWeek(CarbonInterface::MONDAY)),
        ];
    }

    /**
     * Status setiap tanggal untuk heatmap (BR-STR-08).
     *
     * @param  array<string, int>  $counts
     * @return list<array{date: string, count: int, status: string}>
     */
    public function heatmap(Habit $habit, array $counts, CarbonInterface $from, CarbonInterface $to, CarbonInterface $today): array
    {
        $from = $this->day($from);
        $to = $this->day($to);
        $today = $this->day($today);
        $start = $this->day($habit->start_date);
        $target = max(1, (int) $habit->target_count);
        $weekly = $habit->frequency_type === Habit::FREQ_TIMES_PER_WEEK;

        $days = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $key = $day->toDateString();
            $count = $counts[$key] ?? 0;

            $days[] = [
                'date' => $key,
                'count' => $count,
                'status' => $this->dayStatus($habit, $count, $target, $start, $day, $today, $weekly),
            ];
        }

        return $days;
    }

    private function dayStatus(Habit $habit, int $count, int $target, CarbonImmutable $start, CarbonImmutable $day, CarbonImmutable $today, bool $weekly): string
    {
        if ($day->lt($start)) {
            return 'before_start';
        }
        if ($day->gt($today)) {
            return 'future';
        }
        if ($count >= $target) {
            return 'done';
        }
        if ($count > 0) {
            return 'partial';
        }

        $scheduled = $this->isScheduled($habit, $start, $day);

        if ($day->equalTo($today)) {
            return $scheduled ? 'pending' : 'rest';
        }

        // Frekuensi mingguan tidak punya hari wajib, jadi hari kosong dianggap istirahat.
        return ($weekly || ! $scheduled) ? 'rest' : 'missed';
    }

    /**
     * Ringkasan satu periode (misalnya satu bulan) untuk laporan.
     * Untuk frekuensi mingguan, sebuah minggu masuk ke periode yang memuat hari Seninnya.
     *
     * @param  array<string, int>  $counts
     */
    public function period(Habit $habit, array $counts, CarbonInterface $from, CarbonInterface $to, CarbonInterface $today): array
    {
        $from = $this->day($from);
        $to = $this->day($to);
        $today = $this->day($today);
        $start = $this->day($habit->start_date);
        $target = max(1, (int) $habit->target_count);

        $first = $from->lt($start) ? $start : $from;
        $last = $to->lt($today) ? $to : $today;

        $completedDays = 0;
        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            if (($counts[$day->toDateString()] ?? 0) >= $target) {
                $completedDays++;
            }
        }

        $evaluated = 0;
        $completed = 0;

        if ($habit->frequency_type === Habit::FREQ_TIMES_PER_WEEK) {
            $perWeek = max(1, (int) $habit->times_per_week);

            for ($monday = $from->startOfWeek(CarbonInterface::MONDAY); $monday->lte($to); $monday = $monday->addWeek()) {
                if ($monday->lt($from) || $monday->gt($today) || $monday->addDays(6)->lt($start)) {
                    continue;
                }

                $result = $this->weekResult($counts, $target, $perWeek, $start, $today, $monday);

                if ($result['achieved'] || ! $result['is_current']) {
                    $evaluated++;
                    if ($result['achieved']) {
                        $completed++;
                    }
                }
            }

            $unit = 'week';
        } else {
            for ($day = $first; $day->lte($last); $day = $day->addDay()) {
                if (! $this->isScheduled($habit, $start, $day)) {
                    continue;
                }

                $done = ($counts[$day->toDateString()] ?? 0) >= $target;

                if ($done || ! $day->equalTo($today)) {
                    $evaluated++;
                    if ($done) {
                        $completed++;
                    }
                }
            }

            $unit = 'day';
        }

        return [
            'unit' => $unit,
            'scheduled' => $evaluated,
            'completed' => $completed,
            'rate' => $this->rate($completed, $evaluated),
            'completed_days' => $completedDays,
        ];
    }

    private function isScheduled(Habit $habit, CarbonImmutable $start, CarbonImmutable $day): bool
    {
        if ($day->lt($start)) {
            return false;
        }

        if ($habit->frequency_type === Habit::FREQ_WEEKDAYS) {
            return in_array($day->dayOfWeekIso, array_map('intval', $habit->days_of_week ?? []), true);
        }

        return true;
    }

    private function rate(int $done, int $total): ?int
    {
        return $total === 0 ? null : (int) round($done / $total * 100);
    }

    private function day(CarbonInterface|string $date): CarbonImmutable
    {
        $string = $date instanceof CarbonInterface ? $date->toDateString() : substr($date, 0, 10);

        return CarbonImmutable::parse($string)->startOfDay();
    }

    /**
     * Jumlah check-in per tanggal dari database, format 'Y-m-d' => jumlah.
     *
     * @return array<string, int>
     */
    public function loadCounts(Habit $habit, CarbonInterface $today, ?CarbonInterface $from = null): array
    {
        return $habit->checkIns()
            ->when($from, fn ($query) => $query->where('check_date', '>=', $from->toDateString()))
            ->where('check_date', '<=', $today->toDateString())
            ->pluck('count', 'check_date')
            ->mapWithKeys(fn ($count, $date) => [substr((string) $date, 0, 10) => (int) $count])
            ->all();
    }
}