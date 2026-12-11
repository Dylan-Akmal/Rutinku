<?php

namespace App\Services;

use App\Models\Habit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menghitung streak dan statistik satu kebiasaan (aturan BR-STR-01 sampai BR-STR-07 di SRS).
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
            $from = $start->gt($week) ? $start : $week;
            $weekEnd = $week->addDays(6);
            $to = $today->lt($weekEnd) ? $today : $weekEnd;

            $done = 0;
            for ($day = $from; $day->lte($to); $day = $day->addDay()) {
                if (($counts[$day->toDateString()] ?? 0) >= $target) {
                    $done++;
                }
            }

            // Minggu pertama: target disesuaikan dengan sisa hari sejak tanggal mulai (BR-STR-04).
            $remainingDays = 8 - $from->dayOfWeekIso;
            $weekTarget = min($perWeek, $remainingDays);

            $achieved = $done >= $weekTarget;
            $isCurrent = $week->equalTo($currentWeek);

            if ($achieved) {
                $run++;
                $longest = max($longest, $run);
            } elseif (! $isCurrent) {
                $run = 0;
            }

            // Minggu berjalan hanya dihitung di persentase jika sudah tercapai.
            if ($week->gte($windowStart) && ($achieved || ! $isCurrent)) {
                $weeksCounted++;
                if ($achieved) {
                    $weeksAchieved++;
                }
            }

            if ($isCurrent) {
                $thisWeek = ['done' => $done, 'target' => $weekTarget];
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
     * @return array<string, int>
     */
    private function loadCounts(Habit $habit, CarbonImmutable $today): array
    {
        return $habit->checkIns()
            ->where('check_date', '<=', $today->toDateString())
            ->pluck('count', 'check_date')
            ->mapWithKeys(fn ($count, $date) => [substr((string) $date, 0, 10) => (int) $count])
            ->all();
    }
}