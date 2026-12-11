<?php

namespace Tests\Unit\Services;

use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Kalender Desember 2026: Sel 1, Rab 2, Kam 3, Jum 4, Sab 5, Min 6,
 * Sen 7, Sel 8, Rab 9, Kam 10 (hari ini), Jum 11, Sab 12, Min 13, Sen 14.
 */
class StreakCalculatorTest extends TestCase
{
    private StreakCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new StreakCalculator;
    }

    /**
     * Kebiasaan tanpa database. Atribut ditulis mentah agar tidak memerlukan koneksi.
     */
    private function habit(array $attributes = []): Habit
    {
        $attributes = array_merge([
            'frequency_type' => Habit::FREQ_DAILY,
            'days_of_week' => null,
            'times_per_week' => null,
            'target_count' => 1,
            'start_date' => '2026-12-01',
        ], $attributes);

        if (is_array($attributes['days_of_week'])) {
            $attributes['days_of_week'] = json_encode($attributes['days_of_week']);
        }

        return (new Habit)->setRawAttributes($attributes);
    }

    /**
     * @return array<string, int>
     */
    private function done(array $dates, int $count = 1): array
    {
        return array_fill_keys($dates, $count);
    }

    private function calc(Habit $habit, array $counts, string $today = '2026-12-10'): array
    {
        return $this->calculator->calculate($habit, $counts, CarbonImmutable::parse($today));
    }

    public function test_daily_streak_skips_pending_today(): void
    {
        // Selesai 1-4, terlewat 5, selesai 6-9, hari ini belum.
        $stats = $this->calc($this->habit(), $this->done([
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04',
            '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09',
        ]));

        $this->assertSame('day', $stats['streak_unit']);
        $this->assertSame(4, $stats['current_streak']);
        $this->assertSame(4, $stats['longest_streak']);
        $this->assertSame(89, $stats['completion_rate']); // 8 dari 9 hari, hari ini belum dihitung
        $this->assertSame(8, $stats['total_completions']);
        $this->assertFalse($stats['today']['is_completed']);
    }

    public function test_daily_streak_includes_today_when_done(): void
    {
        $stats = $this->calc($this->habit(), $this->done([
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04',
            '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10',
        ]));

        $this->assertSame(5, $stats['current_streak']);
        $this->assertSame(5, $stats['longest_streak']);
        $this->assertSame(90, $stats['completion_rate']); // 9 dari 10 hari
        $this->assertTrue($stats['today']['is_completed']);
    }

    public function test_daily_streak_breaks_when_yesterday_was_missed(): void
    {
        // Selesai 7 dan 8, terlewat 9, hari ini belum.
        $stats = $this->calc($this->habit(), $this->done(['2026-12-07', '2026-12-08']));

        $this->assertSame(0, $stats['current_streak']);
        $this->assertSame(2, $stats['longest_streak']);
    }

    public function test_weekdays_streak_skips_unscheduled_days(): void
    {
        // Jadwal Sen, Rab, Jum. Terjadwal: Rab 2, Jum 4, Sen 7, Rab 9. Hari ini Kamis, tidak terjadwal.
        $habit = $this->habit(['frequency_type' => Habit::FREQ_WEEKDAYS, 'days_of_week' => [1, 3, 5]]);

        $stats = $this->calc($habit, $this->done(['2026-12-02', '2026-12-04', '2026-12-07', '2026-12-09']));

        $this->assertSame(4, $stats['current_streak']);
        $this->assertSame(4, $stats['longest_streak']);
        $this->assertSame(100, $stats['completion_rate']);
        $this->assertFalse($stats['today']['is_scheduled']);
    }

    public function test_extra_check_in_on_unscheduled_day_does_not_save_a_broken_streak(): void
    {
        // Sen 7 terlewat. Check-in Sel 8 (tidak terjadwal) tidak menyelamatkan streak, tapi tetap terhitung selesai.
        $habit = $this->habit(['frequency_type' => Habit::FREQ_WEEKDAYS, 'days_of_week' => [1, 3, 5]]);

        $stats = $this->calc($habit, $this->done(['2026-12-02', '2026-12-04', '2026-12-08', '2026-12-09']));

        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(2, $stats['longest_streak']);
        $this->assertSame(75, $stats['completion_rate']); // 3 dari 4 hari terjadwal
        $this->assertSame(4, $stats['total_completions']);
    }

    public function test_count_habit_below_target_breaks_streak(): void
    {
        // Target 8 gelas: tanggal 9 hanya 5 gelas.
        $habit = $this->habit(['target_count' => 8]);

        $stats = $this->calc($habit, ['2026-12-08' => 8, '2026-12-09' => 5, '2026-12-10' => 8]);

        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(2, $stats['total_completions']);
        $this->assertSame(8, $stats['today']['count']);
    }

    public function test_weekly_streak_counts_weeks_and_ignores_pending_current_week(): void
    {
        // 3 kali per minggu. Minggu 30 Nov - 6 Des: 1, 3, 5 (tercapai). Minggu ini: 7, 9 (2 dari 3, belum selesai).
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);

        $stats = $this->calc($habit, $this->done(['2026-12-01', '2026-12-03', '2026-12-05', '2026-12-07', '2026-12-09']));

        $this->assertSame('week', $stats['streak_unit']);
        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(1, $stats['longest_streak']);
        $this->assertSame(100, $stats['completion_rate']);
        $this->assertSame(['done' => 2, 'target' => 3], $stats['this_week']);
    }

    public function test_weekly_streak_includes_current_week_once_achieved(): void
    {
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);

        $stats = $this->calc($habit, $this->done([
            '2026-12-01', '2026-12-03', '2026-12-05',
            '2026-12-07', '2026-12-08', '2026-12-10',
        ]));

        $this->assertSame(2, $stats['current_streak']);
        $this->assertSame(['done' => 3, 'target' => 3], $stats['this_week']);
    }

    public function test_first_week_target_is_reduced_to_remaining_days(): void
    {
        // Mulai Sabtu 5 Desember: minggu pertama hanya tersisa 2 hari, jadi target 3 menjadi 2.
        $habit = $this->habit([
            'frequency_type' => Habit::FREQ_TIMES_PER_WEEK,
            'times_per_week' => 3,
            'start_date' => '2026-12-05',
        ]);

        $stats = $this->calc($habit, $this->done(['2026-12-05', '2026-12-06']));

        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(['done' => 0, 'target' => 3], $stats['this_week']);
    }

    public function test_weekly_failed_week_gives_zero_rate(): void
    {
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);

        $stats = $this->calc($habit, $this->done(['2026-12-01']));

        $this->assertSame(0, $stats['current_streak']);
        $this->assertSame(0, $stats['longest_streak']);
        $this->assertSame(0, $stats['completion_rate']);
    }

    public function test_weekly_streak_survives_until_sunday_and_breaks_on_monday(): void
    {
        // Minggu 7-13 hanya 2 dari 3. Pada Minggu 13 masih berjalan; pada Senin 14 minggu itu dinyatakan gagal.
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);
        $counts = $this->done(['2026-12-01', '2026-12-03', '2026-12-05', '2026-12-07', '2026-12-09']);

        $sunday = $this->calc($habit, $counts, '2026-12-13');
        $monday = $this->calc($habit, $counts, '2026-12-14');

        $this->assertSame(1, $sunday['current_streak']);
        $this->assertSame(0, $monday['current_streak']);
        $this->assertSame(1, $monday['longest_streak']);
        $this->assertSame(50, $monday['completion_rate']); // 1 dari 2 minggu yang sudah selesai
    }

    public function test_rate_is_null_when_nothing_is_due_yet(): void
    {
        // Dibuat hari ini dan belum check-in: belum ada hari yang bisa dinilai.
        $stats = $this->calc($this->habit(['start_date' => '2026-12-10']), []);

        $this->assertSame(0, $stats['current_streak']);
        $this->assertNull($stats['completion_rate']);
        $this->assertTrue($stats['today']['is_scheduled']);
    }

    public function test_days_before_start_date_are_ignored(): void
    {
        // Check-in sebelum tanggal mulai tidak dihitung dalam streak.
        $stats = $this->calc(
            $this->habit(['start_date' => '2026-12-09']),
            $this->done(['2026-12-07', '2026-12-08', '2026-12-09'])
        );

        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(1, $stats['longest_streak']);
        $this->assertSame(100, $stats['completion_rate']);
    }

    public function test_completion_rate_uses_only_the_last_thirty_days(): void
    {
        // Mulai 1 Okt. Semua hari di Oktober selesai, lalu tidak pernah check-in lagi.
        $dates = [];
        for ($day = CarbonImmutable::parse('2026-10-01'); $day->lte(CarbonImmutable::parse('2026-10-31')); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        $stats = $this->calc($this->habit(['start_date' => '2026-10-01']), $this->done($dates));

        $this->assertSame(0, $stats['current_streak']);
        $this->assertSame(31, $stats['longest_streak']);
        $this->assertSame(0, $stats['completion_rate']); // 11 Nov - 9 Des: tidak ada yang selesai
    }
    private function statuses(array $days): array
    {
        return array_column($days, 'status', 'date');
    }

    public function test_heatmap_statuses_for_weekdays_habit(): void
    {
        // Jadwal Sen, Rab, Jum, mulai Kamis 3. Selesai Jum 4 dan Sel 8 (tambahan di hari tidak terjadwal).
        $habit = $this->habit([
            'frequency_type' => Habit::FREQ_WEEKDAYS,
            'days_of_week' => [1, 3, 5],
            'start_date' => '2026-12-03',
        ]);

        $days = $this->calculator->heatmap(
            $habit,
            $this->done(['2026-12-04', '2026-12-08']),
            CarbonImmutable::parse('2026-12-01'),
            CarbonImmutable::parse('2026-12-12'),
            CarbonImmutable::parse('2026-12-10'),
        );

        $this->assertSame([
            '2026-12-01' => 'before_start',
            '2026-12-02' => 'before_start',
            '2026-12-03' => 'rest',
            '2026-12-04' => 'done',
            '2026-12-05' => 'rest',
            '2026-12-06' => 'rest',
            '2026-12-07' => 'missed',
            '2026-12-08' => 'done',
            '2026-12-09' => 'missed',
            '2026-12-10' => 'rest',
            '2026-12-11' => 'future',
            '2026-12-12' => 'future',
        ], $this->statuses($days));
    }

    public function test_heatmap_marks_partial_and_pending(): void
    {
        $days = $this->calculator->heatmap(
            $this->habit(['target_count' => 8]),
            ['2026-12-09' => 3],
            CarbonImmutable::parse('2026-12-08'),
            CarbonImmutable::parse('2026-12-11'),
            CarbonImmutable::parse('2026-12-10'),
        );

        $this->assertSame([
            '2026-12-08' => 'missed',
            '2026-12-09' => 'partial',
            '2026-12-10' => 'pending',
            '2026-12-11' => 'future',
        ], $this->statuses($days));
        $this->assertSame(3, $days[1]['count']);
    }

    public function test_heatmap_weekly_empty_days_are_rest(): void
    {
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);

        $days = $this->calculator->heatmap(
            $habit,
            $this->done(['2026-12-08']),
            CarbonImmutable::parse('2026-12-07'),
            CarbonImmutable::parse('2026-12-10'),
            CarbonImmutable::parse('2026-12-10'),
        );

        $this->assertSame([
            '2026-12-07' => 'rest',
            '2026-12-08' => 'done',
            '2026-12-09' => 'rest',
            '2026-12-10' => 'pending',
        ], $this->statuses($days));
    }

    public function test_period_for_daily_habit(): void
    {
        $period = $this->calculator->period(
            $this->habit(),
            $this->done([
                '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04',
                '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09',
            ]),
            CarbonImmutable::parse('2026-12-01'),
            CarbonImmutable::parse('2026-12-31'),
            CarbonImmutable::parse('2026-12-10'),
        );

        $this->assertSame([
            'unit' => 'day',
            'scheduled' => 9,
            'completed' => 8,
            'rate' => 89,
            'completed_days' => 8,
        ], $period);
    }

    public function test_period_for_weekly_habit_counts_weeks_by_their_monday(): void
    {
        // Minggu 30 Nov - 6 Des masuk November. Desember hanya memuat minggu Senin 7 (sedang berjalan, sudah tercapai).
        $habit = $this->habit(['frequency_type' => Habit::FREQ_TIMES_PER_WEEK, 'times_per_week' => 3]);

        $period = $this->calculator->period(
            $habit,
            $this->done(['2026-12-01', '2026-12-03', '2026-12-05', '2026-12-07', '2026-12-08', '2026-12-09']),
            CarbonImmutable::parse('2026-12-01'),
            CarbonImmutable::parse('2026-12-31'),
            CarbonImmutable::parse('2026-12-10'),
        );

        $this->assertSame([
            'unit' => 'week',
            'scheduled' => 1,
            'completed' => 1,
            'rate' => 100,
            'completed_days' => 6,
        ], $period);
    }
}